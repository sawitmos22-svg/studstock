<?php
declare(strict_types=1);

/*
 * Purchase order (PO) number on stock movements, and the "quantities per PO" import.
 * The Excel master list has one quantity column per PO; every PO becomes its own IN row in
 * `transactions`, so the log keeps where each quantity came from.
 */

/** Adds po_no to an existing database the first time it is needed. Must run outside a transaction. */
function ensurePoColumns(PDO $pdo): void
{
    foreach (['transactions', 'stock_requests'] as $table) {
        if ($pdo->query("SHOW COLUMNS FROM {$table} LIKE 'po_no'")->fetch() !== false) {
            continue;
        }
        try {
            $pdo->exec("ALTER TABLE {$table} ADD COLUMN po_no VARCHAR(60) NOT NULL DEFAULT '' AFTER job_ref");
        } catch (PDOException $exception) {
            // 1060: another request added the column at the same moment
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1060) {
                throw $exception;
            }
        }
    }
}

/** "PO-KT 2608055", "kt2608055" and "PO KT-2608055" are the same order: KT2608055. */
function normalizePoNo(string $value): string
{
    $compact = strtoupper(preg_replace('/\s+/u', '', $value) ?? '');
    $compact = preg_replace('/^P\.?O\.?[-.:#]*(?=.)/', '', $compact) ?? $compact;
    return preg_replace('/^([A-Z]+)-(\d+)$/', '$1$2', $compact) ?? $compact;
}

/** PO number in a column heading such as "สั่งล๊อตที่ 1 PO-KT 2608055", otherwise ''. */
function poNoFromHeader(string $header): string
{
    $compact = strtoupper(preg_replace('/\s+/u', '', $header) ?? '');
    return preg_match('/PO[-.:#]*([A-Z]{0,6}-?\d{4,})/', $compact, $match) ? normalizePoNo($match[1]) : '';
}

/**
 * Reads the master list: PO columns and, per item, the quantity of each PO.
 * @return array{pos: list<string>, items: list<array>, notes: list<string>, errors: list<string>}
 */
function poQuantitiesFromRows(array $rows): array
{
    $result = ['pos' => [], 'items' => [], 'notes' => [], 'errors' => []];
    $header = awardedCells($rows[0] ?? ['cells' => []]);
    $indexes = awardedHeaderIndexes($header);
    if (!isset($indexes['no.'], $indexes['jde'], $indexes['partnumber'])) {
        $result['errors'][] = 'ไม่พบคอลัมน์ No., JDE และ Part Number ในแถวแรกของไฟล์';
        return $result;
    }

    $poColumns = [];
    foreach ($header as $index => $text) {
        $po = poNoFromHeader((string) $text);
        if ($po === '') {
            continue;
        }
        if (in_array($po, $poColumns, true)) {
            $result['errors'][] = 'พบคอลัมน์ PO ซ้ำ: ' . $po;
        }
        $poColumns[(int) $index] = $po;
    }
    if (!$poColumns) {
        $result['errors'][] = 'ไม่พบคอลัมน์จำนวนที่มีเลข PO ในหัวตาราง เช่น "สั่งล๊อตที่ 1 PO-KT2608055"';
        return $result;
    }
    $result['pos'] = array_values($poColumns);

    $seen = [];
    foreach (array_slice($rows, 1) as $row) {
        $cells = awardedCells($row);
        $sku = awardedCatalogSku(awardedCellAt($cells, $indexes, 'partnumber'), awardedCellAt($cells, $indexes, 'jde'));
        $no = awardedCellAt($cells, $indexes, 'no.');
        if ($sku === '') {
            foreach ($poColumns as $index => $po) {
                if ($no !== '' && ($cells[$index] ?? '') !== '') {
                    $result['errors'][] = "No. {$no}: มีจำนวนแต่ไม่มี Part Number หรือ JDE";
                }
            }
            continue;
        }
        $key = strtolower($sku);
        if (isset($seen[$key])) {
            $result['errors'][] = "No. {$no}: SKU {$sku} ซ้ำกับ No. {$seen[$key]}";
            continue;
        }
        $seen[$key] = $no;

        $quantities = [];
        foreach ($poColumns as $index => $po) {
            $value = trim((string) ($cells[$index] ?? ''));
            if ($value === '') {
                continue;
            }
            $number = str_replace(',', '', $value);
            if (!is_numeric($number)) {
                $result['notes'][] = "No. {$no} · {$sku}: {$po} เป็นข้อความ \"{$value}\" จึงไม่นำเข้าจำนวน";
                continue;
            }
            if ((float) $number < 0 || (float) $number > 100000000 || floor((float) $number) !== (float) $number) {
                $result['errors'][] = "No. {$no} · {$sku}: จำนวนของ {$po} ต้องเป็นจำนวนเต็มตั้งแต่ 0 ขึ้นไป ({$value})";
                continue;
            }
            if ((int) $number > 0) {
                $quantities[$po] = (int) $number;
            }
        }
        $result['items'][] = ['no' => $no, 'sku' => $sku, 'quantities' => $quantities];
    }
    if (!$result['items']) {
        $result['errors'][] = 'ไม่พบรายการสินค้าในไฟล์';
    }
    return $result;
}

/**
 * Works out what the import would do. A PO already received for an item is never added twice.
 * 'restart' marks items that still hold a balance from before their first PO import.
 */
function planPoImport(PDO $pdo, array $parsed, bool $lock = false): array
{
    $products = [];
    foreach ($pdo->query('SELECT id, sku, qty, active FROM products ORDER BY id' . ($lock ? ' FOR UPDATE' : '')) as $product) {
        $products[strtolower($product['sku'])] = $product;
    }
    $received = [];
    foreach ($pdo->query("SELECT product_id, po_no, SUM(qty) AS qty FROM transactions WHERE txn_type = 'IN' AND po_no <> '' GROUP BY product_id, po_no") as $row) {
        $received[(int) $row['product_id']][$row['po_no']] = (int) $row['qty'];
    }

    $plan = ['items' => [], 'unchanged' => 0, 'missing' => [], 'already' => [], 'extra' => [], 'totals' => array_fill_keys($parsed['pos'], ['items' => 0, 'qty' => 0])];
    $inFile = [];
    foreach ($parsed['items'] as $item) {
        $inFile[strtolower($item['sku'])] = true;
        $product = $products[strtolower($item['sku'])] ?? null;
        if ($product === null || (int) $product['active'] !== 1) {
            $plan['missing'][] = ['no' => $item['no'], 'sku' => $item['sku']];
            continue;
        }
        $id = (int) $product['id'];
        $add = [];
        foreach ($item['quantities'] as $po => $qty) {
            $po = (string) $po;
            if (isset($received[$id][$po])) {
                $plan['already'][] = ['no' => $item['no'], 'sku' => $product['sku'], 'po' => $po, 'received' => $received[$id][$po], 'file' => $qty];
                continue;
            }
            $add[$po] = $qty;
            $plan['totals'][$po]['items']++;
            $plan['totals'][$po]['qty'] += $qty;
        }
        if (!$add) {
            $plan['unchanged']++;
            continue;
        }
        $current = (int) $product['qty'];
        $plan['items'][] = [
            'id' => $id,
            'no' => $item['no'],
            'sku' => $product['sku'],
            'current' => $current,
            'restart' => $current !== 0 && empty($received[$id]),
            'add' => $add,
        ];
    }
    foreach ($products as $key => $product) {
        if ((int) $product['active'] === 1 && !isset($inFile[$key])) {
            $plan['extra'][] = ['sku' => $product['sku'], 'qty' => (int) $product['qty']];
        }
    }
    return $plan;
}

/**
 * Saves the plan inside the caller's transaction. With $restart, a balance from before the first PO
 * import is first set to 0 with its own ADJUST row, so the new balance equals the POs in the file.
 */
function applyPoImport(PDO $pdo, array $plan, array $user, bool $restart): array
{
    $update = $pdo->prepare('UPDATE products SET qty = ? WHERE id = ?');
    $insert = $pdo->prepare(
        'INSERT INTO transactions (product_id, user_id, user_username, user_full_name, txn_type, qty, balance_after, po_no, note)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $who = [$user['id'], $user['username'], $user['full_name']];
    $rows = 0;
    $units = 0;
    // The log lists the newest row first: saving from the last item up puts No. 1 at the top.
    foreach (array_reverse($plan['items']) as $item) {
        $balance = $item['current'];
        if ($restart && $item['restart']) {
            $insert->execute([$item['id'], ...$who, 'ADJUST', 0, 0, '',
                'เริ่มยอดใหม่ตาม Excel แยก PO · ยอดเดิม ' . number_format($balance) . ' ชิ้น']);
            $balance = 0;
        }
        foreach ($item['add'] as $po => $qty) {
            $balance += $qty;
            $insert->execute([$item['id'], ...$who, 'IN', $qty, $balance, (string) $po, 'นำเข้าจาก Excel']);
            $rows++;
            $units += $qty;
        }
        $update->execute([$balance, $item['id']]);
    }
    return ['items' => count($plan['items']), 'rows' => $rows, 'units' => $units];
}
