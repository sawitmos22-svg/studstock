<?php

function awardedHeaderKey(string $header): string
{
    $header = strtolower(trim($header));
    $header = str_replace('/', '', $header);
    return preg_replace('/\s+/u', '', $header) ?? $header;
}

function awardedCatalogSku(string $partNumber, string $jde): string
{
    $normalizeIdentifier = static function (string $value): string {
        $value = trim($value);
        return preg_replace('/^(\d+)\.0+$/', '$1', $value) ?? $value;
    };
    $partNumber = $normalizeIdentifier($partNumber);
    $jde = $normalizeIdentifier($jde);
    if ($partNumber !== '' && strcasecmp($partNumber, 'SEE ITEM NOTE') !== 0) {
        return $partNumber;
    }
    return $jde;
}

function awardedInchValue(string $value): ?float
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }
    if (preg_match('/^(\d+)\s+(\d+)\/(\d+)$/', $value, $match)) {
        return (float) $match[1] + ((float) $match[2] / (float) $match[3]);
    }
    if (preg_match('/^(\d+)-(\d+)\/(\d+)$/', $value, $match)) {
        return (float) $match[1] + ((float) $match[2] / (float) $match[3]);
    }
    if (preg_match('/^(\d+)\/(\d+)$/', $value, $match)) {
        return (float) $match[1] / (float) $match[2];
    }
    if (is_numeric($value)) {
        return (float) $value;
    }
    return null;
}

function awardedParseSize(string $size): array
{
    $normalized = preg_replace('/DIA|IN(?:CHES?)?|LG|["″]/iu', '', trim($size)) ?? trim($size);
    $dimensions = preg_split('/\s*[x×]\s*/iu', $normalized);
    if (!is_array($dimensions) || count($dimensions) !== 2) {
        return [null, null];
    }
    $diameterIn = awardedInchValue(trim($dimensions[0]));
    $lengthIn = awardedInchValue(trim($dimensions[1]));
    if ($diameterIn === null || $lengthIn === null || $diameterIn < 0 || $lengthIn <= 0) {
        return [null, null];
    }
    return [round($diameterIn * 25.4, 4), round($lengthIn * 25.4, 4)];
}

function awardedDisplaySize(string $size): string
{
    $normalized = preg_replace('/^\s*DIA\s*/iu', '', trim($size)) ?? trim($size);
    $normalized = preg_replace('/IN(?:CHES?)?|LG|["″]/iu', '', $normalized) ?? $normalized;
    $dimensions = preg_split('/\s*[x×]\s*/iu', trim($normalized));
    if (!is_array($dimensions) || count($dimensions) !== 2) {
        return trim($size);
    }

    return trim($dimensions[0]) . '" × ' . trim($dimensions[1]) . '"';
}

function awardedNormalizeCoating(string $coating, string $studMaterial): string
{
    if (preg_match('/ZINC.*PTFE|PTFE.*ZINC/i', $coating) === 1) {
        return $coating;
    }
    if (preg_match('/PTFE/i', $coating) !== 1) {
        return $coating;
    }
    if (preg_match('/A193\s*(?:GR\.?\s*)?B7\b/i', $studMaterial) === 1) {
        return 'Xylan 1424 Blue';
    }
    if (preg_match('/A320\s*(?:GR\.?\s*)?L7\b/i', $studMaterial) === 1) {
        return 'Xylan 1424 Black';
    }
    return $coating;
}

function awardedNutMaterial(array $cells, array $indexes): string
{
    $material = awardedCellAt($cells, $indexes, 'nutmaterial');
    if ($material !== '') {
        return $material;
    }

    $description = awardedCellAt($cells, $indexes, 'originaldescription');
    if ($description === '') {
        $description = awardedCellAt($cells, $indexes, 'awardedlineitemname');
    }
    if (preg_match('/\bA194\s*(?:GR\.?\s*)?([A-Z0-9]+)/i', $description, $match)) {
        return 'ASTM A194 ' . strtoupper($match[1]);
    }

    return '';
}

function awardedShortDescription(array $cells, array $indexes): string
{
    $shortDescription = awardedCellAt($cells, $indexes, 'shortdescription');
    if ($shortDescription !== '') {
        return $shortDescription;
    }

    $size = awardedDisplaySize(awardedCellAt($cells, $indexes, 'size'));
    $studMaterial = awardedCellAt($cells, $indexes, 'studmaterial');
    $coating = awardedCellAt($cells, $indexes, 'coating');
    $thread = awardedCellAt($cells, $indexes, 'thread');
    $nutQty = awardedCellAt($cells, $indexes, 'nutqty');
    $nutMaterial = awardedNutMaterial($cells, $indexes);
    $parts = ['STUD BOLT ' . $size, $studMaterial, $coating, $thread];
    if ($nutQty !== '') {
        $parts[] = $nutQty . ' Nuts';
    }
    if ($nutMaterial !== '') {
        $parts[] = $nutMaterial;
    }

    $washerQty = awardedCellAt($cells, $indexes, 'washerqty');
    $washerSpec = awardedCellAt($cells, $indexes, 'washertypespec');
    if ($washerSpec !== '') {
        $parts[] = trim($washerQty . ' ' . $washerSpec);
    }

    return implode(' | ', array_values(array_filter($parts, static fn(string $part): bool => trim($part) !== '')));
}

function awardedClip(string $value, int $max): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $max);
    }
    return substr($value, 0, $max);
}

function awardedCells(array $row, int $width = 22): array
{
    $cells = $row['cells'] ?? $row;
    $width = max($width, count($cells));
    $padded = array_fill(0, $width, '');
    foreach ($cells as $index => $value) {
        if (!is_int($index) && !ctype_digit((string) $index)) {
            continue;
        }
        $index = (int) $index;
        if ($index >= 0 && $index < $width) {
            $padded[$index] = trim((string) ($value ?? ''));
        }
    }
    return $padded;
}

function awardedIsMasterHeader(array $cells): bool
{
    $keys = array_map('awardedHeaderKey', $cells);
    return in_array('no.', $keys, true)
        && in_array('partnumber', $keys, true)
        && in_array('size', $keys, true)
        && in_array('studmaterial', $keys, true);
}

function awardedHeaderIndexes(array $cells): array
{
    $indexes = [];
    foreach ($cells as $index => $header) {
        $key = awardedHeaderKey((string) $header);
        if ($key !== '' && !isset($indexes[$key])) {
            $indexes[$key] = (int) $index;
        }
    }
    return $indexes;
}

function awardedCellAt(array $cells, array $indexes, string $key): string
{
    if (!isset($indexes[$key])) {
        return '';
    }
    return trim((string) ($cells[$indexes[$key]] ?? ''));
}

function awardedToProductImportRows(array $rows): array
{
    if ($rows === []) {
        return $rows;
    }

    $header = awardedCells($rows[0]);
    $indexes = awardedHeaderIndexes($header);
    $converted = [[
        'line' => 1,
        'cells' => ['sku', 'size_mm', 'diameter_mm', 'length_mm', 'grade', 'standard_name', 'description', 'qty', 'min_qty', 'location_code', 'jde', 'short_description', 'coating', 'shelf_location'],
    ]];

    foreach (array_slice($rows, 1) as $row) {
        $cells = awardedCells($row);
        if (count(array_filter($cells, static fn($value) => $value !== '')) === 0) {
            continue;
        }

        $partNumber = awardedCellAt($cells, $indexes, 'partnumber');
        $jde = awardedCellAt($cells, $indexes, 'jde');
        $sku = awardedCatalogSku($partNumber, $jde);
        $jde = preg_replace('/^(\d+)\.0+$/', '$1', trim($jde)) ?? trim($jde);
        if ($sku === '') {
            continue;
        }

        $size = awardedCellAt($cells, $indexes, 'size');
        [$parsedDiameterMm, $parsedLengthMm] = awardedParseSize($size);
        $diameterMm = awardedCellAt($cells, $indexes, 'diameter(mm)');
        $lengthMm = awardedCellAt($cells, $indexes, 'length(mm)');
        if ($diameterMm === '') {
            $diameterMm = $parsedDiameterMm === null ? '' : (string) $parsedDiameterMm;
        }
        if ($lengthMm === '') {
            $lengthMm = $parsedLengthMm === null ? '' : (string) $parsedLengthMm;
        }
        $grade = awardedCellAt($cells, $indexes, 'studmaterial');
        if ($grade === '') {
            $grade = 'UNSPECIFIED';
        }

        $name = awardedCellAt($cells, $indexes, 'originaldescription');
        if ($name === '') {
            $name = awardedCellAt($cells, $indexes, 'awardedlineitemname');
        }
        $description = $name;
        $shortDescription = awardedShortDescription($cells, $indexes);
        $coating = awardedCellAt($cells, $indexes, 'coating');
        $shelfLocation = awardedCellAt($cells, $indexes, 'shelflocation');
        if ($shelfLocation === '') {
            $shelfLocation = awardedCellAt($cells, $indexes, 'location');
        }

        $converted[] = [
            'line' => (int) ($row['line'] ?? count($converted) + 1),
            'cells' => [
                $sku,
                $size !== '' ? awardedClip($size, 30) : $sku,
                $diameterMm,
                $lengthMm,
                awardedClip($grade, 80),
                awardedClip(awardedCellAt($cells, $indexes, 'thread'), 80),
                awardedClip($description, 500),
                '0',
                '0',
                awardedClip(awardedCellAt($cells, $indexes, 'lotname'), 80),
                awardedClip($jde, 80),
                awardedClip($shortDescription, 500),
                awardedClip($coating, 120),
                awardedClip($shelfLocation, 80),
            ],
        ];
    }

    return $converted;
}

function awardedFallbackHeaders(): array
{
    return [
        'No.',
        'Lot Name',
        'AWARDED Line Item Name',
        'JDE',
        'Part Number',
        'AML Manufacturer',
        'Baseline Currency',
        'Unit of Measure',
        'SIZE',
        'Thread',
        'Nut Qty',
        'Nut Type',
        'Nut Material',
        'Coating',
        'Stud Material',
        'FORECAST Usage Quantity',
        'Award Quantity',
        'Total Quantity Received',
        'PO Lot 1',
        'PO Lot 2',
        '',
        'PO to Green Owner',
    ];
}

function loadAwardedItems(): array
{
    $filePath = __DIR__ . '/data/awarded_items.csv';
    if (!is_file($filePath)) {
        $headers = awardedFallbackHeaders();
        $headers[18] = 'สั่งรวมล็อตที่ 1 + 2';
        array_splice($headers, 19, 2);
        return [$headers, []];
    }

    $file = fopen($filePath, 'rb');
    if ($file === false) {
        throw new RuntimeException('เปิดรายการ Excel Awarded items ไม่สำเร็จ');
    }

    try {
        $headers = fgetcsv($file, null, ',', '"', '');
        if ($headers === false) {
            throw new RuntimeException('รูปแบบรายการ Excel Awarded items ไม่ถูกต้อง');
        }

        if (awardedIsMasterHeader($headers)) {
            $width = count($headers);
            $numberIndex = array_search('No.', $headers, true);
            $items = [];
            while (($row = fgetcsv($file, null, ',', '"', '')) !== false) {
                if ($row === [null]) {
                    continue;
                }
                if (count($row) > $width) {
                    throw new RuntimeException('พบแถวข้อมูล Item Master ที่มีคอลัมน์เกินหัวตาราง');
                }
                $row = array_pad($row, $width, '');
                if (count(array_filter($row, static fn($value): bool => trim((string) $value) !== '')) === 0) {
                    continue;
                }
                if (trim((string) ($row[$numberIndex] ?? '')) === '') {
                    throw new RuntimeException('พบแถวข้อมูล Item Master ที่ไม่มีหมายเลขรายการ');
                }
                $items[] = array_map(static fn($value): string => (string) ($value ?? ''), $row);
            }

            return [$headers, $items];
        }

        if (count($headers) !== 22 || $headers[0] !== 'No.') {
            throw new RuntimeException('รูปแบบรายการ Excel Awarded items ไม่ถูกต้อง');
        }

        $headers[18] = 'สั่งรวมล็อตที่ 1 + 2';
        array_splice($headers, 19, 2);
        $items = [];
        while (($row = fgetcsv($file, null, ',', '"', '')) !== false) {
            if ($row === [null]) {
                continue;
            }
            if (count($row) !== 22 || trim((string) $row[0]) === '') {
                throw new RuntimeException('พบแถวข้อมูล Awarded items ที่ไม่สมบูรณ์');
            }

            $lotOne = trim((string) $row[18]);
            $lotTwo = trim((string) $row[19]);
            $lotTotal = 0.0;
            $hasQuantity = false;
            $lotNotes = [];
            foreach ([$lotOne, $lotTwo] as $lotValue) {
                if ($lotValue === '') {
                    continue;
                }
                if (is_numeric($lotValue)) {
                    $lotTotal += (float) $lotValue;
                    $hasQuantity = true;
                } else {
                    $lotNotes[] = $lotValue;
                }
            }

            $combinedLot = $hasQuantity ? number_format($lotTotal, 0, '.', '') : '';
            if ($lotNotes) {
                $combinedLot .= ($combinedLot !== '' ? ' · ' : '') . implode(' · ', $lotNotes);
            }
            $row[18] = $combinedLot;
            array_splice($row, 19, 2);
            $items[] = array_map(static fn($value): string => (string) ($value ?? ''), $row);
        }

        return [$headers, $items];
    } finally {
        fclose($file);
    }
}

/**
 * "No." of each item in the stock list (awarded catalog), keyed by lower-case SKU.
 */
function awardedNoBySku(): array
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }
    $map = [];
    [$headers, $items] = loadAwardedItems();
    $indexes = awardedHeaderIndexes($headers);
    $value = static function (array $item, string $key) use ($indexes): string {
        $index = $indexes[$key] ?? null;
        return $index === null ? '' : trim((string) ($item[$index] ?? ''));
    };
    foreach ($items as $item) {
        $sku = strtolower(awardedCatalogSku($value($item, 'partnumber'), $value($item, 'jde')));
        $no = $value($item, 'no.');
        if ($sku !== '' && $no !== '' && !isset($map[$sku])) {
            $map[$sku] = $no;
        }
    }
    return $map;
}

/** "No. 10", "no10" or "No. 10 · <sku>" typed in a search box: the list number asked for, otherwise ''. */
function search_no(string $query): string
{
    return preg_match('/^no\.?\s*(\d+)(?:\s*·.*)?$/iu', trim($query), $match) ? $match[1] : '';
}

/** True when the query is the item's list number itself: "No. 10" or just "10". */
function search_is_no(string $query, string $no): bool
{
    $asked = search_no($query) ?: trim($query);
    return $no !== '' && $asked === trim($no);
}

/** data-no attribute for a .sku-no element, so it reads "No. 12 · <sku>". */
function sku_no_attr(string $sku): string
{
    $no = awardedNoBySku()[strtolower($sku)] ?? '';
    return $no === '' ? '' : ' data-no="' . htmlspecialchars($no, ENT_QUOTES, 'UTF-8') . '"';
}

/** Adds 'no' to rows that carry a 'sku' (API responses). */
function with_sku_no(array $rows): array
{
    $map = awardedNoBySku();
    foreach ($rows as &$row) {
        $row['no'] = $map[strtolower((string) ($row['sku'] ?? ''))] ?? '';
    }
    unset($row);
    return $rows;
}
