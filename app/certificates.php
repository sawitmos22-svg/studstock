<?php
declare(strict_types=1);

/*
 * Stud + nut certificates (MTC). Each row of `certificates` is one two-page PDF (stud page, nut page);
 * `certificate_items` lists the stud lengths that page covers. Files live in app/data/certs, which
 * .htaccess closes to the web: they are only served through index.php?cert=<id> to signed-in users.
 */

const CERT_MAX_PDF_BYTES = 8 * 1024 * 1024;

function certificateDir(): string
{
    return __DIR__ . '/data/certs';
}

function ensureCertificateTables(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS certificates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            po_no VARCHAR(60) NOT NULL,
            source_name VARCHAR(190) NOT NULL DEFAULT '',
            stud_cert_no VARCHAR(60) NOT NULL,
            nut_cert_no VARCHAR(60) NOT NULL,
            stud_heat VARCHAR(60) NOT NULL DEFAULT '',
            nut_heat VARCHAR(60) NOT NULL DEFAULT '',
            stud_grade VARCHAR(20) NOT NULL,
            nut_grade VARCHAR(20) NOT NULL DEFAULT '',
            coating VARCHAR(60) NOT NULL DEFAULT '',
            diameter_in DECIMAL(8,4) NOT NULL,
            size_text VARCHAR(20) NOT NULL DEFAULT '',
            file_name VARCHAR(190) NOT NULL,
            active TINYINT(1) NOT NULL DEFAULT 1,
            uploaded_by VARCHAR(160) NOT NULL DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_certificates_pair (stud_cert_no, nut_cert_no),
            INDEX idx_certificates_match (stud_grade, diameter_in)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS certificate_items (
            certificate_id INT NOT NULL,
            item_no INT NOT NULL,
            length_in DECIMAL(8,4) NOT NULL,
            length_text VARCHAR(20) NOT NULL DEFAULT '',
            qty INT NOT NULL DEFAULT 0,
            PRIMARY KEY (certificate_id, item_no),
            CONSTRAINT fk_certificate_items_certificate FOREIGN KEY (certificate_id)
                REFERENCES certificates(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

/** The tables are made by the first upload, so a site without any certificate has none yet. */
function certificateTablesExist(PDO $pdo): bool
{
    return $pdo->query("SHOW TABLES LIKE 'certificate_items'")->fetchColumn() !== false;
}

/** "ASTM A193 GR.B7" / "A193 B7" / "B7" -> "B7" */
function certificateGrade(string $text): string
{
    return preg_match('/(?:^|[^A-Z0-9]|A193|A320)(B8MA?|B8|B7M?|B16|L7M?)(?![A-Z0-9])/i', $text, $m) === 1
        ? strtoupper($m[1])
        : '';
}

/** "... A194 GR.2H ..." -> "2H" */
function certificateNutGrade(string $text): string
{
    return preg_match('/A194\s*[-\/]?\s*(?:GR(?:ADE)?\.?\s*)?(2HM?|8MA?|8|7M?L?|4L?)(?![A-Z0-9])/i', $text, $m) === 1
        ? strtoupper($m[1])
        : '';
}

/** blue | black | green | zinc | none, or '' when the text does not say (then a person has to check). */
function certificateCoating(string $text, string $grade = ''): string
{
    $text = awardedNormalizeCoating($text, $grade);
    if (preg_match('/ZINC.*PTFE|PTFE.*ZINC/i', $text) === 1) {
        return '';
    }
    if (preg_match('/XYLAN.*BLUE/i', $text) === 1) {
        return 'blue';
    }
    if (preg_match('/XYLAN.*BLACK/i', $text) === 1) {
        return 'black';
    }
    if (preg_match('/XYLAN\s*1014/i', $text) === 1) {
        return 'green';
    }
    if (preg_match('/ZINC/i', $text) === 1) {
        return 'zinc';
    }
    if (preg_match('/NO\s*COAT|UNCOATED/i', $text) === 1) {
        return 'none';
    }
    return '';
}

/** Certificates whose size, length, stud grade and coating fit the product, newest PO first. */
function certificatesForProduct(PDO $pdo, array $product): array
{
    if (!certificateTablesExist($pdo)) {
        return [];
    }
    $words = $product['short_description'] . ' ' . $product['description'];
    // Some items carry no usable grade ("UNSPECIFIED"): their description still names it
    $grade = certificateGrade((string) $product['grade']) ?: certificateGrade($words);
    $diameterMm = $product['diameter_mm'];
    [$sizeDiameterMm] = awardedParseSize((string) $product['size_mm']);
    $diameterMm = $diameterMm !== null ? (float) $diameterMm : $sizeDiameterMm;
    if ($grade === '' || $diameterMm === null || (float) $product['length_mm'] <= 0) {
        return [];
    }
    $statement = $pdo->prepare(
        'SELECT c.id, c.po_no, c.stud_cert_no, c.nut_cert_no, c.stud_heat, c.nut_heat, c.stud_grade,
                c.nut_grade, c.coating, c.size_text, c.file_name, i.item_no, i.length_text
         FROM certificates c
         JOIN certificate_items i ON i.certificate_id = c.id
         WHERE c.active = 1 AND c.stud_grade = ?
           AND ABS(c.diameter_in - ?) < 0.02 AND ABS(i.length_in - ?) < 0.02
         ORDER BY c.po_no DESC, i.item_no'
    );
    $statement->execute([$grade, $diameterMm / 25.4, (float) $product['length_mm'] / 25.4]);

    $coating = certificateCoating((string) $product['coating'], (string) $product['grade'])
        ?: certificateCoating($words, (string) $product['grade']);
    $nutGrade = certificateNutGrade($words);
    $matches = [];
    foreach ($statement->fetchAll() as $row) {
        $certCoating = certificateCoating((string) $row['coating']);
        if ($coating !== '' && $certCoating !== '' && $coating !== $certCoating) {
            continue;
        }
        if (isset($matches[$row['id']])) {
            $matches[$row['id']]['item_no'] .= ', ' . $row['item_no'];
            continue;
        }
        $notes = [];
        if ($coating === '' || $certCoating === '') {
            $notes[] = 'ตรวจสีเคลือบก่อนใช้ ใบเซอร์ระบุ ' . ($row['coating'] ?: 'ไม่ชัดเจน');
        }
        if ($nutGrade !== '' && $nutGrade !== $row['nut_grade']) {
            $notes[] = 'เกรด nut ในใบเซอร์เป็น ' . $row['nut_grade'] . ' แต่รายการสินค้าระบุ ' . $nutGrade;
        }
        $row['id'] = (int) $row['id'];
        $row['item_no'] = (string) $row['item_no'];
        $row['notes'] = $notes;
        $matches[$row['id']] = $row;
    }
    return array_values($matches);
}

/** Checks one stud + nut group sent by the upload page. */
function normalizeCertificateMeta($meta): array
{
    $fail = static function (): never {
        throw new InvalidArgumentException('ข้อมูลใบเซอร์ไม่ถูกต้อง');
    };
    if (!is_array($meta)) {
        $fail();
    }
    $clean = [];
    foreach (['po_no' => 60, 'source_name' => 190, 'stud_cert_no' => 60, 'nut_cert_no' => 60, 'stud_heat' => 60,
              'nut_heat' => 60, 'stud_grade' => 20, 'nut_grade' => 20, 'coating' => 60, 'size_text' => 20] as $key => $max) {
        $value = $meta[$key] ?? '';
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            $fail();
        }
        $clean[$key] = mb_substr(trim($value), 0, $max);
    }
    foreach (['stud_cert_no', 'nut_cert_no'] as $key) {
        if (preg_match('/^[A-Z0-9][A-Z0-9-]{3,59}$/iD', $clean[$key]) !== 1) {
            $fail();
        }
    }
    $clean['stud_grade'] = certificateGrade($clean['stud_grade']);
    $diameter = $meta['diameter_in'] ?? null;
    $items = $meta['items'] ?? null;
    if ($clean['po_no'] === '' || $clean['stud_grade'] === '' || !is_numeric($diameter) || $diameter <= 0 || $diameter > 20
        || !is_array($items) || !$items || count($items) > 500) {
        $fail();
    }
    $clean['diameter_in'] = (float) $diameter;
    $clean['items'] = [];
    foreach ($items as $item) {
        if (!is_array($item) || !is_int($item['no'] ?? null) || !is_numeric($item['length'] ?? null)
            || $item['length'] <= 0 || $item['length'] > 200 || !is_string($item['length_text'] ?? null)) {
            $fail();
        }
        $clean['items'][$item['no']] = [
            'length' => (float) $item['length'],
            'length_text' => mb_substr($item['length_text'], 0, 20),
            'qty' => max(0, (int) ($item['qty'] ?? 0)),
        ];
    }
    return $clean;
}

/** Saves the PDF and its index. The same pair uploaded again replaces the earlier copy. */
function saveCertificate(PDO $pdo, array $meta, string $uploadedPath, string $uploader): int
{
    if (filesize($uploadedPath) > CERT_MAX_PDF_BYTES || file_get_contents($uploadedPath, false, null, 0, 5) !== '%PDF-') {
        throw new RuntimeException('ไฟล์ใบเซอร์ไม่ใช่ PDF หรือมีขนาดใหญ่เกินไป');
    }
    $directory = certificateDir();
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('สร้างที่เก็บใบเซอร์ไม่สำเร็จ');
    }
    ensureCertificateTables($pdo);
    $fileName = $meta['stud_cert_no'] . '_' . $meta['nut_cert_no'] . '.pdf';

    $pdo->beginTransaction();
    $pdo->prepare(
        'INSERT INTO certificates (po_no, source_name, stud_cert_no, nut_cert_no, stud_heat, nut_heat, stud_grade,
                                   nut_grade, coating, diameter_in, size_text, file_name, uploaded_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), po_no = VALUES(po_no), source_name = VALUES(source_name),
            stud_heat = VALUES(stud_heat), nut_heat = VALUES(nut_heat), stud_grade = VALUES(stud_grade),
            nut_grade = VALUES(nut_grade), coating = VALUES(coating), diameter_in = VALUES(diameter_in),
            size_text = VALUES(size_text), file_name = VALUES(file_name), uploaded_by = VALUES(uploaded_by), active = 1'
    )->execute([
        $meta['po_no'], $meta['source_name'], $meta['stud_cert_no'], $meta['nut_cert_no'], $meta['stud_heat'],
        $meta['nut_heat'], $meta['stud_grade'], $meta['nut_grade'], $meta['coating'], $meta['diameter_in'],
        $meta['size_text'], $fileName, mb_substr($uploader, 0, 160),
    ]);
    $id = (int) $pdo->lastInsertId();
    $pdo->prepare('DELETE FROM certificate_items WHERE certificate_id = ?')->execute([$id]);
    $insert = $pdo->prepare(
        'INSERT INTO certificate_items (certificate_id, item_no, length_in, length_text, qty) VALUES (?, ?, ?, ?, ?)'
    );
    foreach ($meta['items'] as $no => $item) {
        $insert->execute([$id, $no, $item['length'], $item['length_text'], $item['qty']]);
    }
    if (!move_uploaded_file($uploadedPath, $directory . '/' . $fileName)) {
        throw new RuntimeException('บันทึกไฟล์ใบเซอร์ไม่สำเร็จ');
    }
    $pdo->commit();
    return $id;
}

/** One line per PO for the management page. */
function certificateFiles(PDO $pdo): array
{
    if (!certificateTablesExist($pdo)) {
        return [];
    }
    return $pdo->query(
        'SELECT c.po_no, MIN(c.active) AS active, COUNT(DISTINCT c.id) AS pairs, COUNT(i.item_no) AS items,
                MAX(c.updated_at) AS updated_at, MAX(c.uploaded_by) AS uploaded_by
         FROM certificates c
         LEFT JOIN certificate_items i ON i.certificate_id = c.id
         GROUP BY c.po_no
         ORDER BY updated_at DESC, c.po_no DESC'
    )->fetchAll();
}

/** Sends the two-page PDF to the browser. The page may be framed by this site only, for printing. */
function streamCertificate(PDO $pdo, $id): never
{
    $id = filter_var($id, FILTER_VALIDATE_INT);
    $row = false;
    if ($id !== false && $id > 0 && certificateTablesExist($pdo)) {
        $statement = $pdo->prepare('SELECT file_name FROM certificates WHERE id = ? LIMIT 1');
        $statement->execute([$id]);
        $row = $statement->fetch();
    }
    $path = $row ? certificateDir() . '/' . basename((string) $row['file_name']) : '';
    if ($path === '' || !is_file($path)) {
        http_response_code(404);
        exit('ไม่พบใบเซอร์');
    }
    header('X-Frame-Options: SAMEORIGIN');
    header("Content-Security-Policy: default-src 'none'; frame-ancestors 'self'; style-src 'unsafe-inline'; img-src 'self' data:; object-src 'self'");
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="cert_' . basename((string) $row['file_name']) . '"');
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, max-age=0, must-revalidate');
    readfile($path);
    exit;
}
