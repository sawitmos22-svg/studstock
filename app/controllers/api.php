<?php
require dirname(__DIR__) . '/session_store.php';
require dirname(__DIR__) . '/config.php';
require dirname(__DIR__) . '/security.php';
require dirname(__DIR__) . '/security_headers.php';
require dirname(__DIR__) . '/awarded.php';
require dirname(__DIR__) . '/po_stock.php';
require dirname(__DIR__) . '/qr_settings.php';
require dirname(__DIR__) . '/certificates.php';
require dirname(__DIR__) . '/mailer.php';

header('Content-Type: application/json; charset=utf-8');
try {
    require_login();
    enforce_session(true);
} catch (PDOException $exception) {
    error_log('API authentication database failure (SQLSTATE ' . $exception->getCode() . ')');
    respond(['error' => 'ระบบฐานข้อมูลไม่พร้อมใช้งาน กรุณาติดต่อผู้ดูแลระบบ'], 503);
}

const MAX_IMPORT_PRODUCTS = 10000;

$u = $_SESSION['user'];
$isImportRequest = $_SERVER['REQUEST_METHOD'] === 'POST'
    && in_array($_POST['action'] ?? '', ['import_products', 'import_po_quantities', 'save_certificate'], true);
$data = $isImportRequest
    ? $_POST
    : (json_decode(file_get_contents('php://input'), true) ?? []);
if (!is_array($data)) {
    $data = [];
}
$pdo = null;

function respond(array $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function importError(string $message): never
{
    throw new RuntimeException($message);
}

function normalizeImportHeader(string $header): string
{
    $header = strtolower(trim($header));
    $header = preg_replace('/[\s_\-().\/]+/u', '', $header) ?? $header;

    $aliases = [
        'sku' => 'sku',
        'productsku' => 'sku',
        'partnumber' => 'sku',
        'part_number' => 'sku',
        'itemno' => 'sku',
        'itemnumber' => 'sku',
        'jde' => 'jde',
        'รหัสสินค้า' => 'sku',
        'size' => 'size_mm',
        'sizemm' => 'size_mm',
        'ขนาด' => 'size_mm',
        'diameter' => 'diameter_mm',
        'diametermm' => 'diameter_mm',
        'เส้นผ่านศูนย์กลางmm' => 'diameter_mm',
        'length' => 'length_mm',
        'lengthmm' => 'length_mm',
        'ความยาวmm' => 'length_mm',
        'grade' => 'grade',
        'studmaterial' => 'grade',
        'stud_material' => 'grade',
        'material' => 'grade',
        'เกรด' => 'grade',
        'standard' => 'standard_name',
        'standardname' => 'standard_name',
        'thread' => 'standard_name',
        'มาตรฐาน' => 'standard_name',
        'description' => 'description',
        'itemname' => 'description',
        'item_name' => 'description',
        'รายละเอียด' => 'description',
        'shortdescription' => 'short_description',
        'coating' => 'coating',
        'shelflocation' => 'shelf_location',
        'location' => 'shelf_location',
        'ตำแหน่งคลัง' => 'shelf_location',
        'locationcode' => 'location_code',
        'lotname' => 'location_code',
        'ตำแหน่ง' => 'shelf_location',
        'qty' => 'qty',
        'quantity' => 'qty',
        'poqty' => 'qty',
        'po1qty' => 'qty',
        'po2qty' => 'qty',
        'totalpoqty' => 'qty',
        'จำนวน' => 'qty',
        'minqty' => 'min_qty',
        'minimumqty' => 'min_qty',
        'จำนวนขั้นต่ำ' => 'min_qty',
    ];

    return $aliases[$header] ?? '';
}

function normalizeLegacyCatalogRows(array $rows): array
{
    if (count($rows) < 2) {
        return $rows;
    }

    $header = $rows[0]['cells'] ?? [];
    $headerMap = [];
    foreach ($header as $index => $name) {
        $key = normalizeImportHeader((string) $name);
        if ($key !== '') {
            $headerMap[$key] = (int) $index;
        }
    }

    $hasLegacyStudBoltImport = false;
    foreach ($header as $name) {
        $normalized = normalizeImportHeader((string) $name);
        if (in_array($normalized, ['sku', 'size_mm', 'grade', 'qty', 'location_code'], true)) {
            continue;
        }
        $lower = strtolower(trim((string) $name));
        if (strpos($lower, 'po1') !== false || strpos($lower, 'po2') !== false || strpos($lower, 'total_po') !== false
            || strpos($lower, 'lot_name') !== false || strpos($lower, 'part_number') !== false || strpos($lower, 'stud_material') !== false) {
            $hasLegacyStudBoltImport = true;
            break;
        }
    }

    if (!$hasLegacyStudBoltImport) {
        return $rows;
    }

    $cellValue = static function (array $cells, array $map, array $keys): string {
        foreach ($keys as $key) {
            $index = $map[$key] ?? null;
            if ($index === null) {
                continue;
            }
            $value = trim((string) ($cells[$index] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }
        return '';
    };

    $converted = [[
        'line' => 1,
        'cells' => ['sku', 'size_mm', 'diameter_mm', 'length_mm', 'grade', 'standard_name', 'description', 'qty', 'min_qty', 'location_code', 'jde', 'short_description', 'coating', 'shelf_location'],
    ]];

    foreach (array_slice($rows, 1) as $row) {
        $cells = $row['cells'] ?? [];
        $line = $row['line'] ?? count($converted) + 1;

        $sku = $cellValue($cells, $headerMap, ['sku', 'partnumber', 'part_number', 'itemno', 'itemnumber']);
        $jde = $cellValue($cells, $headerMap, ['jde']);
        if ($sku === '') {
            $sku = $jde;
        }
        $sku = awardedCatalogSku($sku, $jde);
        $jde = preg_replace('/^(\d+)\.0+$/', '$1', trim($jde)) ?? trim($jde);
        if ($sku === '') {
            continue;
        }

        $size = $cellValue($cells, $headerMap, ['size_mm', 'size']);
        [$diameterMm, $lengthMm] = $size !== '' ? awardedParseSize($size) : [null, null];
        if ($diameterMm !== null && $lengthMm !== null) {
            $diameterMm = (float) $diameterMm;
            $lengthMm = (float) $lengthMm;
        }

        $grade = $cellValue($cells, $headerMap, ['grade', 'studmaterial', 'stud_material', 'material']);
        if ($grade === '') {
            $grade = 'UNSPECIFIED';
        }

        $thread = $cellValue($cells, $headerMap, ['standard_name', 'thread']);
        $description = $cellValue($cells, $headerMap, ['description', 'item_name', 'itemname']);
        $sourceIndexes = awardedHeaderIndexes($header);
        $shortDescription = $cellValue($cells, $headerMap, ['short_description']);
        if ($shortDescription === '') {
            $shortDescription = awardedShortDescription($cells, $sourceIndexes);
        }
        $coating = $cellValue($cells, $headerMap, ['coating']);
        $qty = 0;
        $qtyText = $cellValue($cells, $headerMap, ['qty', 'quantity', 'poqty', 'po1qty', 'po2qty', 'totalpoqty']);
        if ($qtyText !== '') {
            $qty = (int) round((float) $qtyText);
        }
        if ($qty === 0) {
            foreach (['po1qty', 'po2qty', 'totalpoqty'] as $field) {
                $index = $headerMap[$field] ?? null;
                if ($index === null) {
                    continue;
                }
                $value = trim((string) ($cells[$index] ?? ''));
                if ($value !== '') {
                    $qty += (int) round((float) $value);
                }
            }
        }

        $location = $cellValue($cells, $headerMap, ['location_code', 'lotname']);
        $shelfLocation = $cellValue($cells, $headerMap, ['shelf_location']);

        $converted[] = [
            'line' => $line,
            'cells' => [
                $sku,
                $size !== '' ? awardedClip($size, 30) : $sku,
                $diameterMm === null ? '' : (string) $diameterMm,
                $lengthMm === null ? '' : (string) $lengthMm,
                awardedClip($grade, 80),
                awardedClip($thread, 80),
                awardedClip($description, 500),
                (string) $qty,
                '0',
                awardedClip($location, 80),
                awardedClip($jde, 80),
                awardedClip($shortDescription, 500),
                awardedClip($coating, 120),
                awardedClip($shelfLocation, 80),
            ],
        ];
    }

    return $converted;
}

function xmlText(SimpleXMLElement $element, string $namespace): string
{
    $text = '';
    foreach ($element->children($namespace) as $child) {
        if ($child->getName() === 't') {
            $text .= (string) $child;
        } else {
            $text .= xmlText($child, $namespace);
        }
    }
    return $text;
}

function parseSpreadsheetXml(string $xml): SimpleXMLElement
{
    $previousErrorMode = libxml_use_internal_errors(true);
    $result = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
    $errors = libxml_get_errors();
    libxml_clear_errors();
    libxml_use_internal_errors($previousErrorMode);

    if (!$result) {
        $detail = $errors ? trim($errors[0]->message) : 'รูปแบบ XML ไม่ถูกต้อง';
        importError('อ่านโครงสร้าง Excel ไม่สำเร็จ: ' . $detail);
    }
    return $result;
}

function xlsxRows(string $filePath): array
{
    if (!class_exists(ZipArchive::class)) {
        importError('PHP ยังไม่ได้เปิดใช้งาน ZipArchive จึงอ่านไฟล์ .xlsx ไม่ได้');
    }

    $zip = new ZipArchive();
    if ($zip->open($filePath) !== true) {
        importError('ไฟล์ Excel เสียหายหรือเปิดไม่ได้');
    }

    try {
        if ($zip->numFiles > 1000) {
            importError('ไฟล์ Excel มีองค์ประกอบมากเกินไป');
        }
        $uncompressedSize = 0;
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $entry = $zip->statIndex($index);
            if ($entry === false) {
                importError('อ่านรายการภายในไฟล์ Excel ไม่สำเร็จ');
            }
            $uncompressedSize += (int) $entry['size'];
            if ($uncompressedSize > 30 * 1024 * 1024) {
                importError('ขนาดข้อมูลภายในไฟล์ Excel ใหญ่เกินไป');
            }
        }

        $mainNamespace = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $relationshipNamespace = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $packageNamespace = 'http://schemas.openxmlformats.org/package/2006/relationships';

        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $relationsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($workbookXml === false || $relationsXml === false) {
            importError('ไฟล์นี้ไม่มีโครงสร้าง Excel .xlsx ที่ถูกต้อง');
        }

        $workbook = parseSpreadsheetXml($workbookXml);
        $relations = parseSpreadsheetXml($relationsXml);

        $workbook->registerXPathNamespace('x', $mainNamespace);
        $sheets = $workbook->xpath('/x:workbook/x:sheets/x:sheet') ?: [];
        $firstSheet = $sheets[0] ?? null;
        if (!$firstSheet) {
            importError('ไม่พบ worksheet ในไฟล์ Excel');
        }

        $relationshipId = (string) $firstSheet->attributes($relationshipNamespace)['id'];
        $target = '';
        $relations->registerXPathNamespace('p', $packageNamespace);
        foreach ($relations->xpath('/p:Relationships/p:Relationship') ?: [] as $relation) {
            $attributes = $relation->attributes();
            if ((string) $attributes['Id'] === $relationshipId) {
                $target = (string) $attributes['Target'];
                break;
            }
        }
        if ($target === '') {
            importError('ไม่พบ worksheet แรกในไฟล์ Excel');
        }

        $target = str_replace('\\', '/', $target);
        $parts = strpos($target, '/') === 0 ? [] : ['xl'];
        foreach (explode('/', trim($target, '/')) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                array_pop($parts);
                continue;
            }
            $parts[] = $part;
        }
        $target = implode('/', $parts);
        $worksheetXml = $zip->getFromName($target);
        if ($worksheetXml === false) {
            importError('เปิด worksheet แรกในไฟล์ Excel ไม่สำเร็จ');
        }

        $sharedStrings = [];
        $sharedStringsXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedStringsXml !== false) {
            $sharedXml = parseSpreadsheetXml($sharedStringsXml);
            $sharedXml->registerXPathNamespace('x', $mainNamespace);
            foreach ($sharedXml->xpath('/x:sst/x:si') ?: [] as $string) {
                $sharedStrings[] = xmlText($string, $mainNamespace);
            }
        }

        $worksheet = parseSpreadsheetXml($worksheetXml);
        $worksheet->registerXPathNamespace('x', $mainNamespace);

        $rows = [];
        foreach ($worksheet->xpath('/x:worksheet/x:sheetData/x:row') ?: [] as $row) {
            $row->registerXPathNamespace('x', $mainNamespace);
            $lineNumber = (int) $row['r'];
            $cells = [];
            foreach ($row->xpath('./x:c') ?: [] as $cell) {
                $reference = (string) $cell['r'];
                if (!preg_match('/^([A-Z]+)/i', $reference, $matches)) {
                    continue;
                }

                $column = 0;
                foreach (str_split(strtoupper($matches[1])) as $letter) {
                    $column = $column * 26 + ord($letter) - 64;
                }

                $value = '';
                $type = (string) $cell['t'];
                $cell->registerXPathNamespace('x', $mainNamespace);
                if ($type === 'inlineStr') {
                    $inlineStrings = $cell->xpath('./x:is') ?: [];
                    $value = isset($inlineStrings[0]) ? xmlText($inlineStrings[0], $mainNamespace) : '';
                } else {
                    $values = $cell->xpath('./x:v') ?: [];
                    if (isset($values[0])) {
                        $value = (string) $values[0];
                    }
                    if ($type === 's') {
                        $value = $sharedStrings[(int) $value] ?? '';
                    }
                }

                $cells[$column - 1] = $value;
            }

            if (count($rows) >= MAX_IMPORT_PRODUCTS + 1) {
                importError('นำเข้าได้ไม่เกิน 10,000 รายการต่อครั้ง');
            }
            $rows[] = ['line' => $lineNumber ?: count($rows) + 1, 'cells' => $cells];
        }

        return $rows;
    } finally {
        $zip->close();
    }
}

function csvRows(string $filePath): array
{
    $contents = file_get_contents($filePath);
    if ($contents === false || $contents === '') {
        importError('ไฟล์ CSV ว่างหรืออ่านไม่ได้');
    }

    if (strncmp($contents, "\xEF\xBB\xBF", 3) === 0) {
        $contents = substr($contents, 3);
    }
    if (preg_match('//u', $contents) !== 1) {
        $contents = iconv('Windows-874', 'UTF-8', $contents);
        if ($contents === false) {
            importError('ไฟล์ CSV ต้องบันทึกเป็น UTF-8 หรือ Windows-874');
        }
    }

    $firstLine = strtok($contents, "\r\n") ?: '';
    $commaCount = count(str_getcsv($firstLine, ',', '"', ''));
    $semicolonCount = count(str_getcsv($firstLine, ';', '"', ''));
    $delimiter = $semicolonCount > $commaCount ? ';' : ',';
    $stream = fopen('php://temp', 'r+');
    fwrite($stream, $contents);
    rewind($stream);

    $rows = [];
    $line = 0;
    while (($cells = fgetcsv($stream, 0, $delimiter, '"', '')) !== false) {
        $line++;
        if ($line > MAX_IMPORT_PRODUCTS + 1) {
            fclose($stream);
            importError('นำเข้าได้ไม่เกิน 10,000 รายการต่อครั้ง');
        }
        $rows[] = ['line' => $line, 'cells' => $cells];
    }
    fclose($stream);
    return $rows;
}

function validatedImportProducts(array $rows): array
{
    if (count($rows) < 2) {
        importError('ไฟล์ต้องมีแถวหัวตารางและข้อมูลสินค้าอย่างน้อย 1 รายการ');
    }

    $headerCells = $rows[0]['cells'];
    $columns = [];
    foreach ($headerCells as $index => $header) {
        $field = normalizeImportHeader((string) $header);
        if ($field === '') {
            continue;
        }
        if (isset($columns[$field])) {
            importError('พบหัวคอลัมน์ซ้ำ: ' . $field);
        }
        $columns[$field] = $index;
    }

    foreach (['sku', 'size_mm', 'length_mm', 'grade'] as $required) {
        if (!isset($columns[$required])) {
            importError('ไม่พบคอลัมน์ที่จำเป็น: ' . $required);
        }
    }

    $products = [];
    $seenSkus = [];
    $errors = [];
    foreach (array_slice($rows, 1) as $row) {
        $values = [];
        foreach ($columns as $field => $index) {
            $values[$field] = trim((string) ($row['cells'][$index] ?? ''));
        }
        if (count(array_filter($values, static fn($value) => $value !== '')) === 0) {
            continue;
        }

        $line = $row['line'];
        $sku = $values['sku'] ?? '';
        $size = $values['size_mm'] ?? '';
        $grade = $values['grade'] ?? '';
        $lengthText = $values['length_mm'] ?? '';
        $qtyText = ($values['qty'] ?? '') === '' ? '0' : $values['qty'];
        $minQtyText = ($values['min_qty'] ?? '') === '' ? '0' : $values['min_qty'];
        $diameterText = $values['diameter_mm'] ?? '';

        if ($sku === '' || $size === '' || $grade === '' || !is_numeric($lengthText)
            || (float) $lengthText <= 0 || (float) $lengthText > 999999.99) {
            $errors[] = "แถว {$line}: ต้องระบุ sku, size_mm, grade และ length_mm ที่มากกว่า 0";
            continue;
        }
        if (strlen($sku) > 80 || strlen($size) > 30 || strlen($grade) > 80
            || strlen($values['standard_name'] ?? '') > 80 || strlen($values['description'] ?? '') > 500
            || strlen($values['location_code'] ?? '') > 80 || strlen($values['jde'] ?? '') > 80
            || strlen($values['short_description'] ?? '') > 500 || strlen($values['coating'] ?? '') > 120
            || strlen($values['shelf_location'] ?? '') > 80) {
            $errors[] = "แถว {$line}: ข้อมูลข้อความยาวเกินขนาดที่ระบบรองรับ";
            continue;
        }

        $qty = filter_var($qtyText, FILTER_VALIDATE_INT);
        $minQty = filter_var($minQtyText, FILTER_VALIDATE_INT);
        if ($qty === false || $qty < 0 || $qty > 2147483647
            || $minQty === false || $minQty < 0 || $minQty > 2147483647) {
            $errors[] = "แถว {$line}: qty และ min_qty ต้องเป็นจำนวนเต็มตั้งแต่ 0 ขึ้นไป";
            continue;
        }
        if ($diameterText !== '' && (!is_numeric($diameterText)
            || (float) $diameterText < 0 || (float) $diameterText > 999999.99)) {
            $errors[] = "แถว {$line}: diameter_mm ต้องเป็นตัวเลขตั้งแต่ 0 ขึ้นไป";
            continue;
        }

        $skuKey = strtolower($sku);
        if (isset($seenSkus[$skuKey])) {
            $errors[] = "แถว {$line}: SKU ซ้ำกับแถว {$seenSkus[$skuKey]} ({$sku})";
            continue;
        }
        $seenSkus[$skuKey] = $line;

        $products[] = [
            'sku' => $sku,
            'size_mm' => $size,
            'diameter_mm' => $diameterText === '' ? null : (float) $diameterText,
            'length_mm' => (float) $lengthText,
            'grade' => $grade,
            'standard_name' => $values['standard_name'] ?? '',
            'description' => $values['description'] ?? '',
            'jde' => $values['jde'] ?? '',
            'short_description' => $values['short_description'] ?? '',
            'coating' => $values['coating'] ?? '',
            'qty' => $qty,
            'min_qty' => $minQty,
            'location_code' => $values['location_code'] ?? '',
            'shelf_location' => $values['shelf_location'] ?? '',
        ];
    }

    if ($errors) {
        respond(['error' => 'ข้อมูลในไฟล์ไม่ถูกต้อง ไม่มีรายการใดถูกนำเข้า', 'errors' => array_slice($errors, 0, 20)], 422);
    }
    if (!$products) {
        importError('ไม่พบข้อมูลสินค้าในไฟล์');
    }
    return $products;
}

// Every action changes or reads private data: POST only, with this session's CSRF token.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['error' => 'คำสั่งนี้ต้องใช้ POST'], 405);
}
if (!csrf_token_valid($data['csrf_token'] ?? null)) {
    respond(['error' => 'คำขอหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่'], 403);
}

try {
    ensurePoColumns(db());

    if (($data['action'] ?? '') === 'delete_all_products') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['error' => 'คำสั่งนี้ต้องใช้ POST'], 405);
        }
        if ($u['role'] !== 'manager') {
            respond(['error' => 'เฉพาะผู้จัดการเท่านั้นที่ลบรายการสินค้าได้'], 403);
        }
        $csrfToken = $data['csrf_token'] ?? '';
        if (!is_string($csrfToken) || !isset($_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            respond(['error' => 'คำขอหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่'], 403);
        }
        if (($data['confirmation_text'] ?? '') !== 'ลบทั้งหมด') {
            respond(['error' => 'กรุณาพิมพ์คำยืนยันให้ถูกต้อง'], 422);
        }

        $pdo = db();
        $pdo->beginTransaction();
        $deleteTransactions = $pdo->prepare('DELETE FROM transactions');
        $deleteTransactions->execute();
        $transactionsDeleted = $deleteTransactions->rowCount();

        $deleteRequests = $pdo->prepare('DELETE FROM stock_requests');
        $deleteRequests->execute();
        $requestsDeleted = $deleteRequests->rowCount();

        $deleteProducts = $pdo->prepare('DELETE FROM products');
        $deleteProducts->execute();
        $productsDeleted = $deleteProducts->rowCount();

        $log = $pdo->prepare(
            "INSERT INTO activity_logs (user_id, username, full_name, event_type, details)
             VALUES (?, ?, ?, 'PRODUCTS_DELETE_ALL', ?)"
        );
        $log->execute([
            $u['id'],
            $u['username'],
            $u['full_name'],
            'ลบสินค้า ' . number_format($productsDeleted)
                . ' รายการ, transactions ' . number_format($transactionsDeleted)
                . ' รายการ, stock requests ' . number_format($requestsDeleted) . ' รายการ',
        ]);

        $pdo->commit();
        respond([
            'ok' => true,
            'products_deleted' => $productsDeleted,
            'transactions_deleted' => $transactionsDeleted,
            'requests_deleted' => $requestsDeleted,
        ]);
    }

    if (($data['action'] ?? '') === 'clear_all_stock') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['error' => 'คำสั่งนี้ต้องใช้ POST'], 405);
        }
        if ($u['role'] !== 'manager') {
            respond(['error' => 'เฉพาะผู้จัดการเท่านั้นที่เคลียร์สต๊อกได้'], 403);
        }
        $csrfToken = (string) ($data['csrf_token'] ?? '');
        if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            respond(['error' => 'คำขอหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่'], 403);
        }

        $pdo = db();
        $pdo->beginTransaction();
        $productsToClear = $pdo->query(
            'SELECT id, qty FROM products WHERE qty > 0 ORDER BY id FOR UPDATE'
        )->fetchAll();

        if (!$productsToClear) {
            $pdo->commit();
            respond(['ok' => true, 'cleared' => 0, 'units' => 0]);
        }

        $update = $pdo->prepare('UPDATE products SET qty = 0 WHERE id = ?');
        $insert = $pdo->prepare(
            "INSERT INTO transactions (product_id, user_id, user_username, user_full_name, txn_type, qty, balance_after, note)
             VALUES (?, ?, ?, ?, 'ADJUST', 0, 0, ?)"
        );
        $unitsCleared = 0;
        foreach ($productsToClear as $product) {
            $previousQty = (int) $product['qty'];
            $update->execute([$product['id']]);
            $insert->execute([
                $product['id'],
                $u['id'],
                $u['username'],
                $u['full_name'],
                'เคลียร์สต๊อกทั้งหมด ยอดเดิม ' . number_format($previousQty) . ' ชิ้น',
            ]);
            $unitsCleared += $previousQty;
        }

        $log = $pdo->prepare(
            "INSERT INTO activity_logs (user_id, username, full_name, event_type, details)
             VALUES (?, ?, ?, 'STOCK_CLEAR', ?)"
        );
        $log->execute([
            $u['id'],
            $u['username'],
            $u['full_name'],
            'เคลียร์สต๊อก ' . count($productsToClear) . ' SKU รวม ' . number_format($unitsCleared) . ' ชิ้น',
        ]);

        $pdo->commit();
        respond(['ok' => true, 'cleared' => count($productsToClear), 'units' => $unitsCleared]);
    }

    if (($data['action'] ?? '') === 'clear_logs') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['error' => 'คำสั่งนี้ต้องใช้ POST'], 405);
        }
        if ($u['role'] !== 'manager') {
            respond(['error' => 'เฉพาะผู้จัดการเท่านั้นที่เคลียร์ log ได้'], 403);
        }
        $csrfToken = (string) ($data['csrf_token'] ?? '');
        if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            respond(['error' => 'คำขอหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่'], 403);
        }
        $logType = $data['log_type'] ?? '';
        $tableByType = ['activity' => 'activity_logs', 'transactions' => 'transactions'];
        if (!is_string($logType) || !isset($tableByType[$logType])) {
            respond(['error' => 'ประเภท log ที่เลือกไม่ถูกต้อง'], 422);
        }
        $logIds = $data['log_ids'] ?? null;
        if (!is_array($logIds) || !$logIds || count($logIds) > 100) {
            respond(['error' => 'กรุณาเลือก log อย่างน้อยหนึ่งรายการ'], 422);
        }
        foreach ($logIds as $id) {
            if (!is_string($id) && !is_int($id)) {
                respond(['error' => 'รายการ log ที่เลือกไม่ถูกต้อง'], 422);
            }
            if (!preg_match('/^[1-9][0-9]{0,19}$/D', (string) $id)) {
                respond(['error' => 'รายการ log ที่เลือกไม่ถูกต้อง'], 422);
            }
        }
        $logIds = array_values(array_unique($logIds));

        $pdo = db();
        $pdo->beginTransaction();
        $placeholders = implode(', ', array_fill(0, count($logIds), '?'));
        $delete = $pdo->prepare('DELETE FROM ' . $tableByType[$logType] . ' WHERE id IN (' . $placeholders . ')');
        $delete->execute($logIds);
        $deletedCount = $delete->rowCount();
        $log = $pdo->prepare(
            "INSERT INTO activity_logs (user_id, username, full_name, event_type, details)
             VALUES (?, ?, ?, 'LOG_CLEAR', ?)"
        );
        $log->execute([
            $u['id'],
            $u['username'],
            $u['full_name'],
            'ลบ log ' . ($logType === 'activity' ? 'ประวัติการเข้าใช้งาน' : 'ประวัติรับเข้า-เบิกออก')
                . ' ที่เลือก ' . $deletedCount . ' รายการ',
        ]);
        $pdo->commit();
        respond(['ok' => true]);
    }

    if (($data['action'] ?? '') === 'import_products') {
        if ($u['role'] !== 'manager') {
            respond(['error' => 'เฉพาะผู้จัดการเท่านั้น'], 403);
        }
        if (!isset($_FILES['file'])) {
            respond(['error' => 'กรุณาเลือกไฟล์ CSV หรือ Excel'], 422);
        }

        $upload = $_FILES['file'];
        if ($upload['error'] !== UPLOAD_ERR_OK) {
            $message = $upload['error'] === UPLOAD_ERR_INI_SIZE || $upload['error'] === UPLOAD_ERR_FORM_SIZE
                ? 'ไฟล์มีขนาดใหญ่เกินไป (สูงสุด 5 MB)'
                : 'อัปโหลดไฟล์ไม่สำเร็จ';
            respond(['error' => $message], 422);
        }
        if ($upload['size'] > 5 * 1024 * 1024) {
            respond(['error' => 'ไฟล์มีขนาดใหญ่เกินไป (สูงสุด 5 MB)'], 422);
        }

        $extension = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['csv', 'xlsx'], true)) {
            respond(['error' => 'รองรับเฉพาะไฟล์ .csv และ .xlsx'], 422);
        }

        $rows = $extension === 'csv'
            ? csvRows($upload['tmp_name'])
            : xlsxRows($upload['tmp_name']);
        if (awardedIsMasterHeader(awardedCells($rows[0] ?? ['cells' => []]))) {
            $rows = awardedToProductImportRows($rows);
        } else {
            $rows = normalizeLegacyCatalogRows($rows);
        }
        $products = validatedImportProducts($rows);

        $pdo = db();
        $pdo->beginTransaction();
        $insert = $pdo->prepare(
            'INSERT INTO products (sku, size_mm, diameter_mm, length_mm, grade, standard_name, description, jde, short_description, coating, qty, min_qty, location_code, shelf_location)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $findExisting = $pdo->prepare('SELECT id FROM products WHERE sku = ? LIMIT 1 FOR UPDATE');
        $updateExisting = $pdo->prepare(
            'UPDATE products
             SET size_mm = ?, diameter_mm = ?, length_mm = ?, grade = ?, standard_name = ?, description = ?,
                 jde = CASE WHEN ? <> \'\' THEN ? ELSE jde END,
                 short_description = ?, coating = ?,
                 location_code = CASE WHEN ? <> \'\' THEN ? ELSE location_code END,
                 shelf_location = CASE WHEN ? <> \'\' THEN ? ELSE shelf_location END,
                 active = 1, updated_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );
        $initialStock = $pdo->prepare(
            "INSERT INTO transactions (product_id, user_id, user_username, user_full_name, txn_type, qty, balance_after, note)
             VALUES (?, ?, ?, ?, 'IN', ?, ?, ?)"
        );

        $archived = 0;
        if (($_POST['replace_catalog'] ?? '') === '1') {
            $skuList = array_column($products, 'sku');
            $placeholders = implode(',', array_fill(0, count($skuList), '?'));
            $archive = $pdo->prepare("UPDATE products SET active = 0, updated_at = CURRENT_TIMESTAMP WHERE active = 1 AND sku NOT IN ({$placeholders})");
            $archive->execute($skuList);
            $archived = $archive->rowCount();
        }

        foreach ($products as $product) {
            $findExisting->execute([$product['sku']]);
            $existingId = $findExisting->fetchColumn();
            if ($existingId !== false) {
                $productId = (int) $existingId;
                $updateExisting->execute([
                    $product['size_mm'],
                    $product['diameter_mm'],
                    $product['length_mm'],
                    $product['grade'],
                    $product['standard_name'],
                    $product['description'],
                    $product['jde'],
                    $product['jde'],
                    $product['short_description'],
                    $product['coating'],
                    $product['location_code'],
                    $product['location_code'],
                    $product['shelf_location'],
                    $product['shelf_location'],
                    $productId,
                ]);
            } else {
                $insert->execute([
                    $product['sku'],
                    $product['size_mm'],
                    $product['diameter_mm'],
                    $product['length_mm'],
                    $product['grade'],
                    $product['standard_name'],
                    $product['description'],
                    $product['jde'],
                    $product['short_description'],
                    $product['coating'],
                    $product['qty'],
                    $product['min_qty'],
                    $product['location_code'],
                    $product['shelf_location'],
                ]);
                $productId = (int) $pdo->lastInsertId();
            }
            if ($existingId === false && $product['qty'] > 0) {
                $initialStock->execute([
                    $productId,
                    $u['id'],
                    $u['username'],
                    $u['full_name'],
                    $product['qty'],
                    $product['qty'],
                    'ยอดตั้งต้นจากการนำเข้าไฟล์',
                ]);
            }
        }

        $log = $pdo->prepare(
            "INSERT INTO activity_logs (user_id, username, full_name, event_type, details)
             VALUES (?, ?, ?, 'IMPORT', ?)"
        );
        $log->execute([
            $u['id'],
            $u['username'],
            $u['full_name'],
            'นำเข้าสินค้า ' . count($products) . ' รายการ',
        ]);

        $pdo->commit();
        respond(['ok' => true, 'imported' => count($products), 'archived' => $archived]);
    }

    if (($data['action'] ?? '') === 'import_po_quantities') {
        if ($u['role'] !== 'manager') {
            respond(['error' => 'เฉพาะผู้จัดการเท่านั้น'], 403);
        }
        $upload = $_FILES['file'] ?? null;
        if (!is_array($upload) || $upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 5 * 1024 * 1024) {
            respond(['error' => 'กรุณาเลือกไฟล์ Excel หรือ CSV ขนาดไม่เกิน 5 MB'], 422);
        }
        $extension = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['csv', 'xlsx'], true)) {
            respond(['error' => 'รองรับเฉพาะไฟล์ .csv และ .xlsx'], 422);
        }
        $parsed = poQuantitiesFromRows($extension === 'csv' ? csvRows($upload['tmp_name']) : xlsxRows($upload['tmp_name']));
        if ($parsed['errors']) {
            respond(['error' => 'ข้อมูลในไฟล์ไม่ถูกต้อง ไม่มีรายการใดถูกนำเข้า', 'errors' => array_slice($parsed['errors'], 0, 20)], 422);
        }

        $pdo = db();
        if (($data['confirm'] ?? '') !== '1') {
            $plan = planPoImport($pdo, $parsed);
            respond(['ok' => true, 'pos' => $parsed['pos'], 'notes' => $parsed['notes'], 'plan' => $plan, 'fingerprint' => sha1(json_encode($plan))]);
        }

        $pdo->beginTransaction();
        $plan = planPoImport($pdo, $parsed, true);
        // Stock moved, or somebody else imported, after the preview: show the new figures first
        if (!hash_equals(sha1(json_encode($plan)), (string) ($data['fingerprint'] ?? ''))) {
            $pdo->rollBack();
            respond(['error' => 'ยอดในระบบเปลี่ยนไปหลังจากตรวจสอบไฟล์ กรุณากดตรวจสอบไฟล์อีกครั้ง'], 409);
        }
        $saved = applyPoImport($pdo, $plan, $u, ($data['restart'] ?? '') === '1');
        $log = $pdo->prepare(
            "INSERT INTO activity_logs (user_id, username, full_name, event_type, details)
             VALUES (?, ?, ?, 'IMPORT', ?)"
        );
        $log->execute([
            $u['id'],
            $u['username'],
            $u['full_name'],
            'นำเข้าจำนวนตาม PO ' . implode(', ', $parsed['pos']) . ' · ' . number_format($saved['items'])
                . ' SKU รวม ' . number_format($saved['units']) . ' ชิ้น',
        ]);
        $pdo->commit();
        respond(['ok' => true] + $saved);
    }

    if (($data['action'] ?? '') === 'inventory_snapshot') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['error' => 'คำสั่งนี้ต้องใช้ POST'], 405);
        }
        $csrfToken = $data['csrf_token'] ?? '';
        if (!is_string($csrfToken) || !isset($_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            respond(['error' => 'คำขอหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่'], 403);
        }

        $pdo = db();
        $products = $pdo->query(
            'SELECT id, sku, qty, min_qty, size_mm, grade, description FROM products WHERE active = 1 ORDER BY id'
        )->fetchAll();
        $requests = [];
        if ($u['role'] === 'manager') {
            $requests = $pdo->query(
                "SELECT r.id, r.requester_username, r.requester_full_name, r.request_type, r.qty,
                        r.job_ref, r.po_no, r.note, r.created_at, p.sku, p.description, p.size_mm,
                        p.length_mm, p.grade, p.qty AS current_qty
                 FROM stock_requests r
                 JOIN products p ON p.id = r.product_id
                 WHERE r.status = 'PENDING'
                 ORDER BY r.created_at, r.id"
            )->fetchAll();
        }
        respond(['ok' => true, 'products' => with_sku_no($products), 'requests' => with_sku_no($requests)]);
    }

    if (($data['action'] ?? '') === 'pending_stock_request_count') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['error' => 'คำสั่งนี้ต้องใช้ POST'], 405);
        }
        if ($u['role'] !== 'manager') {
            respond(['error' => 'เฉพาะผู้จัดการเท่านั้นที่ดูคำขอได้'], 403);
        }
        $csrfToken = $data['csrf_token'] ?? '';
        if (!is_string($csrfToken) || !isset($_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            respond(['error' => 'คำขอหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่'], 403);
        }
        if (empty($data['include_requests'])) {
            $count = (int) db()->query("SELECT COUNT(*) FROM stock_requests WHERE status = 'PENDING'")->fetchColumn();
            respond(['ok' => true, 'count' => $count]);
        }
        $requests = db()->query(
            "SELECT r.id, r.requester_username, r.requester_full_name, r.request_type, r.qty,
                    r.job_ref, r.po_no, r.note, r.created_at, p.sku, p.description, p.size_mm, p.length_mm,
                    p.grade, p.qty AS current_qty
             FROM stock_requests r
             JOIN products p ON p.id = r.product_id
             WHERE r.status = 'PENDING'
             ORDER BY r.created_at, r.id"
        )->fetchAll();
        respond(['ok' => true, 'count' => count($requests), 'requests' => with_sku_no($requests)]);
    }

    if (($data['action'] ?? '') === 'live_transactions') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['error' => 'คำสั่งนี้ต้องใช้ POST'], 405);
        }
        $csrfToken = $data['csrf_token'] ?? '';
        if (!is_string($csrfToken) || !isset($_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            respond(['error' => 'คำขอหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่'], 403);
        }
        $page = filter_var($data['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($page === false) {
            respond(['error' => 'หน้าประวัติไม่ถูกต้อง'], 422);
        }

        $pdo = db();
        $total = (int) $pdo->query('SELECT COUNT(*) FROM transactions')->fetchColumn();
        $pageCount = max(1, (int) ceil($total / 10));
        $page = min($page, $pageCount);
        $offset = ($page - 1) * 10;
        $statement = $pdo->query(
            'SELECT t.id, t.created_at, t.txn_type, p.sku, t.qty, t.balance_after,
                    t.user_full_name AS full_name, t.user_username AS username, t.job_ref, t.po_no, t.note
             FROM transactions t
             JOIN products p ON p.id = t.product_id
             ORDER BY t.id DESC
             LIMIT 10 OFFSET ' . (int) $offset
        );
        respond([
            'ok' => true,
            'page' => $page,
            'page_count' => $pageCount,
            'total' => $total,
            'transactions' => with_sku_no($statement->fetchAll()),
        ]);
    }

    if (($data['action'] ?? '') === 'review_stock_request') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['error' => 'คำสั่งนี้ต้องใช้ POST'], 405);
        }
        if ($u['role'] !== 'manager') {
            respond(['error' => 'เฉพาะผู้จัดการเท่านั้นที่ยืนยันคำขอได้'], 403);
        }
        $csrfToken = $data['csrf_token'] ?? '';
        if (!is_string($csrfToken) || !isset($_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            respond(['error' => 'คำขอหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่'], 403);
        }
        $requestId = filter_var($data['request_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $decision = $data['decision'] ?? '';
        if ($requestId === false || !in_array($decision, ['approve', 'reject'], true)) {
            respond(['error' => 'คำขอหรือการตัดสินใจไม่ถูกต้อง'], 422);
        }

        $pdo = db();
        $pdo->beginTransaction();
        $findRequest = $pdo->prepare(
            "SELECT id, product_id, requester_user_id, requester_username, requester_full_name,
                    request_type, qty, job_ref, po_no, note
             FROM stock_requests
             WHERE id = ? AND status = 'PENDING'
             FOR UPDATE"
        );
        $findRequest->execute([$requestId]);
        $request = $findRequest->fetch();
        if (!$request) {
            $pdo->rollBack();
            respond(['error' => 'ไม่พบคำขอที่รออนุมัติ อาจมีผู้จัดการดำเนินการไปแล้ว'], 404);
        }

        if ($decision === 'reject') {
            $review = $pdo->prepare(
                "UPDATE stock_requests
                 SET status = 'REJECTED', reviewer_user_id = ?, reviewer_username = ?, reviewer_full_name = ?, reviewed_at = NOW()
                 WHERE id = ? AND status = 'PENDING'"
            );
            $review->execute([$u['id'], $u['username'], $u['full_name'], $requestId]);
            $reviewText = 'ปฏิเสธคำขอ #' . $requestId . ' ' . $request['request_type'] . ' '
                . number_format((int) $request['qty']) . ' ชิ้น โดย ' . $request['requester_full_name']
                . ' (' . $request['requester_username'] . ')';
            $log = $pdo->prepare(
                "INSERT INTO activity_logs (user_id, username, full_name, event_type, details)
                 VALUES (?, ?, ?, 'STOCK_REQUEST_REVIEW', ?)"
            );
            $log->execute([$u['id'], $u['username'], $u['full_name'], $reviewText]);
            $pdo->commit();
            respond(['ok' => true, 'status' => 'REJECTED']);
        }

        $findProduct = $pdo->prepare('SELECT sku, qty, active FROM products WHERE id = ? FOR UPDATE');
        $findProduct->execute([$request['product_id']]);
        $product = $findProduct->fetch();
        if (!$product || (int) $product['active'] !== 1) {
            $pdo->rollBack();
            respond(['error' => 'สินค้านี้ไม่มีอยู่หรือถูกปิดใช้งานแล้ว จึงอนุมัติไม่ได้'], 422);
        }
        $currentQty = (int) $product['qty'];
        $requestQty = (int) $request['qty'];
        if ($request['request_type'] === 'OUT' && $currentQty < $requestQty) {
            $pdo->rollBack();
            respond(['error' => 'สต๊อกปัจจุบันไม่เพียงพอสำหรับคำขอนี้ คงเหลือ ' . number_format($currentQty) . ' ชิ้น'], 422);
        }
        if ($request['request_type'] === 'IN' && $currentQty > 2147483647 - $requestQty) {
            $pdo->rollBack();
            respond(['error' => 'จำนวนคงเหลือเกินขีดจำกัดที่ระบบรองรับ'], 422);
        }
        $balance = $request['request_type'] === 'OUT'
            ? $currentQty - $requestQty
            : ($request['request_type'] === 'IN' ? $currentQty + $requestQty : $requestQty);

        $updateProduct = $pdo->prepare('UPDATE products SET qty = ? WHERE id = ?');
        $updateProduct->execute([$balance, $request['product_id']]);
        $insertTransaction = $pdo->prepare(
            'INSERT INTO transactions (product_id, user_id, user_username, user_full_name, txn_type, qty, balance_after, job_ref, po_no, note)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insertTransaction->execute([
            $request['product_id'],
            $request['requester_user_id'],
            $request['requester_username'],
            $request['requester_full_name'],
            $request['request_type'],
            $requestQty,
            $balance,
            $request['job_ref'],
            $request['po_no'],
            $request['note'],
        ]);
        $review = $pdo->prepare(
            "UPDATE stock_requests
             SET status = 'APPROVED', reviewer_user_id = ?, reviewer_username = ?, reviewer_full_name = ?, reviewed_at = NOW()
             WHERE id = ? AND status = 'PENDING'"
        );
        $review->execute([$u['id'], $u['username'], $u['full_name'], $requestId]);
        $reviewText = 'อนุมัติคำขอ #' . $requestId . ' ' . $request['request_type'] . ' '
            . number_format($requestQty) . ' ชิ้น · ' . $product['sku'] . ' โดย '
            . $request['requester_full_name'] . ' (' . $request['requester_username'] . ')';
        $log = $pdo->prepare(
            "INSERT INTO activity_logs (user_id, username, full_name, event_type, details)
             VALUES (?, ?, ?, 'STOCK_REQUEST_REVIEW', ?)"
        );
        $log->execute([$u['id'], $u['username'], $u['full_name'], $reviewText]);
        $pdo->commit();
        respond(['ok' => true, 'status' => 'APPROVED', 'balance_after' => $balance]);
    }

    if (($data['action'] ?? '') === 'transaction') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['error' => 'คำสั่งนี้ต้องใช้ POST'], 405);
        }
        $csrfToken = $data['csrf_token'] ?? '';
        if (!is_string($csrfToken) || !isset($_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            respond(['error' => 'คำขอหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่'], 403);
        }
        $pid = (int) ($data['product_id'] ?? 0);
        $qty = filter_var($data['qty'] ?? null, FILTER_VALIDATE_INT);
        $type = $data['type'] ?? 'OUT';
        if (!in_array($type, ['OUT', 'IN', 'ADJUST'], true)) {
            respond(['error' => 'ประเภทไม่ถูกต้อง'], 422);
        }
        if ($pid < 1 || $qty === false || $qty > 2147483647
            || ($type === 'ADJUST' ? $qty < 0 : $qty < 1)) {
            respond(['error' => 'กรุณาเลือกสินค้าและระบุจำนวนที่ถูกต้อง'], 422);
        }
        if ($type === 'ADJUST' && !in_array($u['role'], ['manager', 'stock_staff'], true)) {
            respond(['error' => 'เฉพาะผู้จัดการและพนักงานคลังเท่านั้นที่ปรับยอดคงเหลือได้'], 403);
        }
        if ($type === 'IN' && !in_array($u['role'], ['manager', 'stock_staff'], true)) {
            respond(['error' => 'สิทธิ์นี้ทำได้เฉพาะรายการเบิกออก'], 403);
        }
        foreach (['job_ref' => 120, 'po_no' => 60, 'note' => 255] as $field => $maxLength) {
            $value = $data[$field] ?? '';
            if (!is_string($value) || mb_strlen(trim($value)) > $maxLength) {
                respond(['error' => 'เลขที่ใบงาน เลข PO หรือหมายเหตุยาวเกินไป'], 422);
            }
        }
        // A PO number belongs to goods coming in
        $poNo = $type === 'IN' ? normalizePoNo($data['po_no'] ?? '') : '';

        $pdo = db();
        try {
            $pdo->beginTransaction();
            $statement = $pdo->prepare('SELECT id, sku, qty, size_mm, grade FROM products WHERE id = ? AND active = 1 FOR UPDATE');
            $statement->execute([$pid]);
            $product = $statement->fetch();
            if (!$product) {
                $pdo->rollBack();
                respond(['error' => 'ไม่พบสินค้า'], 404);
            }
            if ($type === 'OUT' && (int) $product['qty'] < $qty) {
                $pdo->rollBack();
                respond(['error' => 'สต๊อกไม่เพียงพอ คงเหลือ ' . $product['qty'] . ' ชิ้น'], 422);
            }

            if ($u['role'] !== 'manager') {
                $insertRequest = $pdo->prepare(
                    "INSERT INTO stock_requests
                        (product_id, requester_user_id, requester_username, requester_full_name, request_type, qty, job_ref, po_no, note)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $insertRequest->execute([
                    $pid,
                    $u['id'],
                    $u['username'],
                    $u['full_name'],
                    $type,
                    $qty,
                    trim($data['job_ref'] ?? ''),
                    $poNo,
                    trim($data['note'] ?? ''),
                ]);
                $requestId = (int) $pdo->lastInsertId();
                $requestTypeLabel = $type === 'OUT' ? 'เบิกออก' : ($type === 'IN' ? 'รับเข้า' : 'ปรับยอด');
                $log = $pdo->prepare(
                    "INSERT INTO activity_logs (user_id, username, full_name, event_type, details)
                     VALUES (?, ?, ?, 'STOCK_REQUEST', ?)"
                );
                $log->execute([
                    $u['id'],
                    $u['username'],
                    $u['full_name'],
                    'ส่งคำขอ' . $requestTypeLabel . ' ' . number_format($qty) . ' ชิ้น · '
                        . $product['sku'] . ' รอผู้จัดการอนุมัติ',
                ]);
                $pdo->commit();
                try {
                    notify_stock_request($u, $product, [
                        'id' => $requestId,
                        'type' => $type,
                        'qty' => $qty,
                        'job_ref' => trim($data['job_ref'] ?? ''),
                        'po_no' => $poNo,
                        'note' => trim($data['note'] ?? ''),
                    ]);
                } catch (Throwable $mailException) {
                    error_log('Manager notification could not be queued: ' . $mailException->getMessage());
                }
                respond(['ok' => true, 'status' => 'PENDING', 'request_id' => $requestId]);
            }

            if ($type === 'OUT') {
                $balance = (int) $product['qty'] - $qty;
            } elseif ($type === 'IN') {
                $balance = (int) $product['qty'] + $qty;
            } else {
                $balance = $qty;
            }
            if ($balance > 2147483647) {
                $pdo->rollBack();
                respond(['error' => 'จำนวนคงเหลือเกินขีดจำกัดที่ระบบรองรับ'], 422);
            }

            $update = $pdo->prepare('UPDATE products SET qty = ? WHERE id = ?');
            $update->execute([$balance, $pid]);
            $insert = $pdo->prepare(
                'INSERT INTO transactions (product_id, user_id, user_username, user_full_name, txn_type, qty, balance_after, job_ref, po_no, note)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->execute([
                $pid,
                $u['id'],
                $u['username'],
                $u['full_name'],
                $type,
                $qty,
                $balance,
                trim($data['job_ref'] ?? ''),
                $poNo,
                trim($data['note'] ?? ''),
            ]);
            $id = (int) $pdo->lastInsertId();
            $pdo->commit();
            respond(['ok' => true, 'id' => $id, 'balance_after' => $balance]);
        } catch (PDOException $exception) {
            try {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
            } catch (PDOException $rollbackException) {
                error_log('Stock transaction rollback failed (SQLSTATE ' . $rollbackException->getCode() . ')');
            }
            error_log('Stock transaction database failure (SQLSTATE ' . $exception->getCode() . ')');
            respond(['error' => 'บันทึกรายการไม่สำเร็จเนื่องจากฐานข้อมูลขัดข้อง กรุณาลองอีกครั้งหรือติดต่อผู้ดูแลระบบ'], 500);
        }
    }

    if (($data['action'] ?? '') === 'create_product') {
        if ($u['role'] !== 'manager') {
            respond(['error' => 'เฉพาะผู้จัดการเท่านั้น'], 403);
        }
        $sku = trim($data['sku'] ?? '');
        $size = trim($data['size_mm'] ?? '');
        $lengthText = trim((string) ($data['length_mm'] ?? ''));
        $diameterText = trim((string) ($data['diameter_mm'] ?? ''));
        $length = is_numeric($lengthText) ? (float) $lengthText : 0;
        $diameter = null;
        if ($diameterText !== '') {
            if (!is_numeric($diameterText) || !is_finite((float) $diameterText)
                || (float) $diameterText < 0 || (float) $diameterText > 999999.99) {
                respond(['error' => 'เส้นผ่านศูนย์กลางต้องเป็นตัวเลขตั้งแต่ 0 ถึง 999999.99 mm'], 422);
            }
            $diameter = (float) $diameterText;
        }
        $grade = trim($data['grade'] ?? '');
        $jde = trim($data['jde'] ?? '');
        $shortDescription = trim($data['short_description'] ?? '');
        $coating = trim($data['coating'] ?? '');
        $shelfLocation = trim($data['shelf_location'] ?? '');
        $description = trim($data['description'] ?? '');
        $qty = (int) ($data['qty'] ?? 0);
        $min = (int) ($data['min_qty'] ?? 0);
        if (!$sku || !$size || !is_finite($length) || $length <= 0 || $length > 999999.99
            || !$grade || $qty < 0 || $min < 0 || strlen($jde) > 80 || strlen($shortDescription) > 500
            || strlen($coating) > 120 || strlen($shelfLocation) > 80 || strlen($description) > 500) {
            respond(['error' => 'กรุณากรอก SKU ขนาด ความยาว เกรด และจำนวนให้ถูกต้อง'], 422);
        }

        $pdo = db();
        $pdo->beginTransaction();
        $statement = $pdo->prepare(
            'INSERT INTO products (sku, size_mm, diameter_mm, length_mm, grade, standard_name, description, jde, short_description, coating, qty, min_qty, location_code, shelf_location)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $sku,
            $size,
            $diameter,
            $length,
            $grade,
            trim($data['standard_name'] ?? ''),
            $description,
            $jde,
            $shortDescription,
            $coating,
            $qty,
            $min,
            trim($data['location_code'] ?? ''),
            $shelfLocation,
        ]);
        $productId = (int) $pdo->lastInsertId();
        if ($qty > 0) {
            $initialStock = $pdo->prepare(
                "INSERT INTO transactions (product_id, user_id, user_username, user_full_name, txn_type, qty, balance_after, note)
                 VALUES (?, ?, ?, ?, 'IN', ?, ?, ?)"
            );
            $initialStock->execute([
                $productId,
                $u['id'],
                $u['username'],
                $u['full_name'],
                $qty,
                $qty,
                'ยอดตั้งต้นตอนเพิ่มสินค้า',
            ]);
        }
        $pdo->commit();
        respond(['ok' => true, 'id' => $productId]);
    }

    if (($data['action'] ?? '') === 'update_product') {
        if ($u['role'] !== 'manager') {
            respond(['error' => 'เฉพาะผู้จัดการเท่านั้น'], 403);
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['error' => 'คำสั่งนี้ต้องใช้ POST'], 405);
        }
        $csrfToken = $data['csrf_token'] ?? '';
        if (!is_string($csrfToken) || !isset($_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            respond(['error' => 'คำขอหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่'], 403);
        }
        $productId = filter_var($data['product_id'] ?? null, FILTER_VALIDATE_INT);
        if ($productId === false || $productId < 1) {
            respond(['error' => 'รหัสสินค้าที่เลือกไม่ถูกต้อง'], 422);
        }

        $textFields = [
            'sku' => 80,
            'size_mm' => 30,
            'grade' => 80,
            'standard_name' => 80,
            'description' => 500,
            'jde' => 80,
            'short_description' => 500,
            'coating' => 120,
            'location_code' => 80,
            'shelf_location' => 80,
        ];
        $values = [];
        foreach ($textFields as $field => $maxLength) {
            $value = $data[$field] ?? '';
            if (!is_string($value)) {
                respond(['error' => 'ข้อมูลสินค้าไม่ถูกต้อง'], 422);
            }
            $value = trim($value);
            $length = preg_match_all('/./us', $value);
            if ($length === false || $length > $maxLength) {
                respond(['error' => 'ข้อมูลสินค้าเกินความยาวที่กำหนด'], 422);
            }
            $values[$field] = $value;
        }
        if ($values['sku'] === '' || $values['size_mm'] === '' || $values['grade'] === '') {
            respond(['error' => 'กรุณากรอก SKU, SIZE และ Stud Material'], 422);
        }

        $lengthText = $data['length_mm'] ?? '';
        $diameterText = $data['diameter_mm'] ?? '';
        if (!is_string($lengthText) || !is_string($diameterText)) {
            respond(['error' => 'ข้อมูลขนาดสินค้าไม่ถูกต้อง'], 422);
        }
        $lengthText = trim($lengthText);
        $diameterText = trim($diameterText);
        $length = is_numeric($lengthText) ? (float) $lengthText : 0;
        if (!is_finite($length) || $length <= 0 || $length > 999999.99) {
            respond(['error' => 'ความยาวต้องเป็นตัวเลขตั้งแต่ 0.0001 ถึง 999999.99 mm'], 422);
        }
        $diameter = null;
        if ($diameterText !== '') {
            if (!is_numeric($diameterText) || !is_finite((float) $diameterText)
                || (float) $diameterText < 0 || (float) $diameterText > 999999.99) {
                respond(['error' => 'เส้นผ่านศูนย์กลางต้องเป็นตัวเลขตั้งแต่ 0 ถึง 999999.99 mm'], 422);
            }
            $diameter = (float) $diameterText;
        }
        $qty = filter_var($data['qty'] ?? null, FILTER_VALIDATE_INT);
        $minQty = filter_var($data['min_qty'] ?? null, FILTER_VALIDATE_INT);
        $active = filter_var($data['active'] ?? null, FILTER_VALIDATE_INT);
        if ($qty === false || $qty < 0 || $qty > 2147483647
            || $minQty === false || $minQty < 0 || $minQty > 2147483647
            || !in_array($active, [0, 1], true)) {
            respond(['error' => 'กรุณาระบุจำนวนสต๊อก จุดเตือน และสถานะให้ถูกต้อง'], 422);
        }

        $pdo = db();
        $pdo->beginTransaction();
        $findProduct = $pdo->prepare('SELECT sku, qty FROM products WHERE id = ? FOR UPDATE');
        $findProduct->execute([$productId]);
        $currentProduct = $findProduct->fetch();
        if (!$currentProduct) {
            $pdo->rollBack();
            respond(['error' => 'ไม่พบสินค้า'], 404);
        }

        $updateProduct = $pdo->prepare(
            'UPDATE products
             SET sku = ?, size_mm = ?, diameter_mm = ?, length_mm = ?, grade = ?, standard_name = ?,
                 description = ?, jde = ?, short_description = ?, coating = ?, location_code = ?,
                 shelf_location = ?, qty = ?, min_qty = ?, active = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );
        $updateProduct->execute([
            $values['sku'],
            $values['size_mm'],
            $diameter,
            $length,
            $values['grade'],
            $values['standard_name'],
            $values['description'],
            $values['jde'],
            $values['short_description'],
            $values['coating'],
            $values['location_code'],
            $values['shelf_location'],
            $qty,
            $minQty,
            $active,
            $productId,
        ]);

        $previousQty = (int) $currentProduct['qty'];
        if ($qty !== $previousQty) {
            $adjustment = $pdo->prepare(
                "INSERT INTO transactions (product_id, user_id, user_username, user_full_name, txn_type, qty, balance_after, note)
                 VALUES (?, ?, ?, ?, 'ADJUST', ?, ?, ?)"
            );
            $adjustment->execute([
                $productId,
                $u['id'],
                $u['username'],
                $u['full_name'],
                $qty,
                $qty,
                'แก้ไขข้อมูลสินค้า · ปรับยอดจาก ' . number_format($previousQty) . ' เป็น ' . number_format($qty) . ' ชิ้น',
            ]);
        }

        $log = $pdo->prepare(
            "INSERT INTO activity_logs (user_id, username, full_name, event_type, details)
             VALUES (?, ?, ?, 'PRODUCT_UPDATE', ?)"
        );
        $log->execute([
            $u['id'],
            $u['username'],
            $u['full_name'],
            'แก้ไขสินค้า ' . $currentProduct['sku'] . ' เป็น ' . $values['sku'],
        ]);
        $pdo->commit();
        respond(['ok' => true, 'id' => $productId]);
    }

    if (($data['action'] ?? '') === 'update_product_location') {
        if ($u['role'] !== 'manager') {
            respond(['error' => 'เฉพาะผู้จัดการเท่านั้น'], 403);
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['error' => 'คำสั่งนี้ต้องใช้ POST'], 405);
        }
        $csrfToken = $data['csrf_token'] ?? '';
        if (!is_string($csrfToken) || !isset($_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            respond(['error' => 'คำขอหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่'], 403);
        }
        $productId = filter_var($data['product_id'] ?? null, FILTER_VALIDATE_INT);
        if ($productId === false || $productId < 1) {
            respond(['error' => 'รหัสสินค้าที่เลือกไม่ถูกต้อง'], 422);
        }

        $values = [];
        foreach (['location_code' => 80, 'shelf_location' => 80] as $field => $maxLength) {
            $value = $data[$field] ?? '';
            if (!is_string($value)) {
                respond(['error' => 'ข้อมูลตำแหน่งสินค้าไม่ถูกต้อง'], 422);
            }
            $value = trim($value);
            $length = preg_match_all('/./us', $value);
            if ($length === false || $length > $maxLength) {
                respond(['error' => 'ข้อมูลตำแหน่งสินค้าเกินความยาวที่กำหนด'], 422);
            }
            $values[$field] = $value;
        }
        $active = filter_var($data['active'] ?? null, FILTER_VALIDATE_INT);
        if (!in_array($active, [0, 1], true)) {
            respond(['error' => 'กรุณาระบุสถานะสินค้าให้ถูกต้อง'], 422);
        }

        $pdo = db();
        $pdo->beginTransaction();
        $findProduct = $pdo->prepare(
            'SELECT sku, location_code, shelf_location, active FROM products WHERE id = ? FOR UPDATE'
        );
        $findProduct->execute([$productId]);
        $currentProduct = $findProduct->fetch();
        if (!$currentProduct) {
            $pdo->rollBack();
            respond(['error' => 'ไม่พบสินค้า'], 404);
        }

        $changes = [];
        foreach ([
            'location_code' => 'Lot Name',
            'shelf_location' => 'ตำแหน่งคลัง',
        ] as $field => $label) {
            if ((string) $currentProduct[$field] !== $values[$field]) {
                $changes[] = $label;
            }
        }
        $currentActive = (int) $currentProduct['active'];
        if ($currentActive !== $active) {
            $changes[] = 'สถานะ';
        }

        if ($changes) {
            $update = $pdo->prepare(
                'UPDATE products
                 SET location_code = ?, shelf_location = ?, active = ?, updated_at = CURRENT_TIMESTAMP
                 WHERE id = ?'
            );
            $update->execute([$values['location_code'], $values['shelf_location'], $active, $productId]);

            $log = $pdo->prepare(
                "INSERT INTO activity_logs (user_id, username, full_name, event_type, details)
                 VALUES (?, ?, ?, 'PRODUCT_UPDATE', ?)"
            );
            $log->execute([
                $u['id'],
                $u['username'],
                $u['full_name'],
                'แก้ไขตำแหน่งและสถานะสินค้า ' . $currentProduct['sku'] . ' · ปรับปรุง: ' . implode(', ', $changes),
            ]);
        }

        $pdo->commit();
        respond(['ok' => true, 'changed' => (bool) $changes]);
    }

    if (($data['action'] ?? '') === 'product_certificates') {
        if (!in_array($u['role'], ['manager', 'stock_staff'], true)) {
            respond(['error' => 'ใบเซอร์ดูได้เฉพาะพนักงานคลังและผู้จัดการ'], 403);
        }
        $productId = filter_var($data['product_id'] ?? null, FILTER_VALIDATE_INT);
        $findProduct = db()->prepare(
            'SELECT size_mm, diameter_mm, length_mm, grade, description, short_description, coating FROM products WHERE id = ? LIMIT 1'
        );
        $findProduct->execute([$productId === false ? 0 : $productId]);
        $product = $findProduct->fetch();
        if (!$product) {
            respond(['error' => 'ไม่พบสินค้า'], 404);
        }
        respond(['ok' => true, 'certificates' => certificatesForProduct(db(), $product)]);
    }

    if (($data['action'] ?? '') === 'save_certificate') {
        if ($u['role'] !== 'manager') {
            respond(['error' => 'เฉพาะผู้จัดการเท่านั้น'], 403);
        }
        $upload = $_FILES['file'] ?? null;
        if (!is_array($upload) || ($upload['error'] ?? null) !== UPLOAD_ERR_OK) {
            respond(['error' => 'อัปโหลดไฟล์ใบเซอร์ไม่สำเร็จ'], 422);
        }
        try {
            $meta = normalizeCertificateMeta(json_decode((string) ($data['meta'] ?? ''), true));
        } catch (InvalidArgumentException $exception) {
            respond(['error' => $exception->getMessage()], 422);
        }
        $pdo = db();
        respond(['ok' => true, 'id' => saveCertificate($pdo, $meta, $upload['tmp_name'], (string) $u['full_name'])]);
    }

    if (($data['action'] ?? '') === 'set_certificate_active') {
        if ($u['role'] !== 'manager') {
            respond(['error' => 'เฉพาะผู้จัดการเท่านั้น'], 403);
        }
        $poNo = $data['po_no'] ?? '';
        if (!is_string($poNo) || $poNo === '' || !certificateTablesExist(db())) {
            respond(['error' => 'ไม่พบใบเซอร์'], 422);
        }
        db()->prepare('UPDATE certificates SET active = ? WHERE po_no = ?')
            ->execute([(int) ($data['active'] ?? 0) === 1 ? 1 : 0, $poNo]);
        respond(['ok' => true]);
    }

    if (($data['action'] ?? '') === 'save_qr_label_settings') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['error' => 'คำสั่งนี้ต้องใช้ POST'], 405);
        }
        if ($u['role'] !== 'manager') {
            respond(['error' => 'เฉพาะผู้จัดการเท่านั้นที่ตั้งค่าฉลาก QR ได้'], 403);
        }
        $csrfToken = $data['csrf_token'] ?? '';
        if (!is_string($csrfToken) || !isset($_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            respond(['error' => 'คำขอหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่'], 403);
        }
        try {
            $settings = normalizeQrLabelSettings($data['settings'] ?? null);
        } catch (InvalidArgumentException $exception) {
            respond(['error' => $exception->getMessage()], 422);
        }

        $settingsJson = json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $saveSettings = db()->prepare(
            'INSERT INTO qr_label_settings (id, settings_json, updated_by)
             VALUES (1, ?, ?)
             ON DUPLICATE KEY UPDATE settings_json = VALUES(settings_json),
                                     updated_by = VALUES(updated_by),
                                     updated_at = CURRENT_TIMESTAMP'
        );
        $saveSettings->execute([$settingsJson, (int) $u['id']]);
        respond(['ok' => true, 'settings' => $settings]);
    }

    if (($data['action'] ?? '') === 'update_min_qty') {
        if ($u['role'] !== 'manager') {
            respond(['error' => 'เฉพาะผู้จัดการเท่านั้น'], 403);
        }
        $csrfToken = (string) ($data['csrf_token'] ?? '');
        if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            respond(['error' => 'คำขอหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่'], 403);
        }
        if (!isset($data['product_id']) || $data['product_id'] === '') {
            respond(['error' => 'กรุณาเลือกสินค้าก่อนบันทึกจุดเตือน'], 422);
        }
        $pid = filter_var($data['product_id'], FILTER_VALIDATE_INT);
        if ($pid === false || $pid < 1) {
            respond(['error' => 'รหัสสินค้าที่เลือกไม่ถูกต้อง'], 422);
        }
        $minQty = filter_var($data['min_qty'] ?? null, FILTER_VALIDATE_INT);
        if ($minQty === false || $minQty < 0 || $minQty > 2147483647) {
            respond(['error' => 'กรุณาระบุจุดเตือนเป็นจำนวนเต็มตั้งแต่ 0 ขึ้นไป'], 422);
        }
        $statement = db()->prepare('UPDATE products SET min_qty = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND active = 1');
        $statement->execute([$minQty, $pid]);
        if ($statement->rowCount() === 0) {
            $exists = db()->prepare('SELECT 1 FROM products WHERE id = ? AND active = 1');
            $exists->execute([$pid]);
            if ($exists->fetchColumn() === false) {
                respond(['error' => 'ไม่พบสินค้าที่ใช้งานอยู่'], 404);
            }
        }
        respond(['ok' => true, 'min_qty' => $minQty]);
    }

    if (($data['action'] ?? '') === 'create_user') {
        if ($u['role'] !== 'manager') {
            respond(['error' => 'เฉพาะผู้จัดการเท่านั้น'], 403);
        }

        $username = trim((string) ($data['username'] ?? ''));
        $fullName = trim((string) ($data['full_name'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $role = $data['role'] ?? 'employee';

        if (!preg_match('/^[A-Za-z0-9._-]{3,80}$/D', $username)) {
            respond(['error' => 'ชื่อผู้ใช้ต้องมี 3–80 ตัว และใช้ได้เฉพาะ a-z, 0-9, จุด, ขีดกลาง หรือขีดล่าง'], 422);
        }
        if ($fullName === '' || strlen($fullName) > 640) {
            respond(['error' => 'กรุณาระบุชื่อ-นามสกุลไม่เกิน 160 ตัวอักษร'], 422);
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            respond(['error' => 'รหัสผ่านต้องมีความยาว 8–72 ไบต์'], 422);
        }
        if (!in_array($role, ['manager', 'stock_staff', 'employee'], true)) {
            respond(['error' => 'ประเภทบัญชีไม่ถูกต้อง'], 422);
        }

        $pdo = db();
        $pdo->beginTransaction();
        $insert = $pdo->prepare(
            'INSERT INTO users (username, password_hash, full_name, role) VALUES (?, ?, ?, ?)'
        );
        $insert->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullName, $role]);

        $log = $pdo->prepare(
            "INSERT INTO activity_logs (user_id, username, full_name, event_type, details)
             VALUES (?, ?, ?, 'USER_CREATE', ?)"
        );
        $log->execute([
            $u['id'],
            $u['username'],
            $u['full_name'],
            'สร้างบัญชีผู้ใช้ ' . $username . ' (' . $fullName . ')',
        ]);

        $pdo->commit();
        respond(['ok' => true]);
    }

    if (($data['action'] ?? '') === 'change_user_password') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['error' => 'คำสั่งนี้ต้องใช้ POST'], 405);
        }
        if ($u['role'] !== 'manager') {
            respond(['error' => 'เฉพาะผู้จัดการเท่านั้นที่เปลี่ยนรหัสผ่านได้'], 403);
        }
        $csrfToken = $data['csrf_token'] ?? '';
        if (!is_string($csrfToken)) {
            respond(['error' => 'คำขอหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่'], 403);
        }
        if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            respond(['error' => 'คำขอหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่'], 403);
        }
        $userIdValue = $data['user_id'] ?? null;
        if (!is_string($userIdValue) && !is_int($userIdValue)) {
            respond(['error' => 'บัญชีผู้ใช้ที่เลือกไม่ถูกต้อง'], 422);
        }
        $userId = filter_var($userIdValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($userId === false) {
            respond(['error' => 'บัญชีผู้ใช้ที่เลือกไม่ถูกต้อง'], 422);
        }
        $password = $data['password'] ?? null;
        $confirmPassword = $data['confirm_password'] ?? null;
        if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
            respond(['error' => 'รหัสผ่านต้องมีความยาว 8–72 ไบต์'], 422);
        }
        if (!is_string($confirmPassword) || !hash_equals($password, $confirmPassword)) {
            respond(['error' => 'รหัสผ่านใหม่และยืนยันรหัสผ่านไม่ตรงกัน'], 422);
        }

        $pdo = db();
        $pdo->beginTransaction();
        $findUser = $pdo->prepare('SELECT username, full_name FROM users WHERE id = ? FOR UPDATE');
        $findUser->execute([$userId]);
        $targetUser = $findUser->fetch();
        if (!$targetUser) {
            $pdo->rollBack();
            respond(['error' => 'ไม่พบบัญชีผู้ใช้'], 404);
        }
        $updatePassword = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $updatePassword->execute([$newHash, $userId]);
        if ($userId === (int) $u['id']) {
            $_SESSION['pw'] = password_fingerprint($newHash); // keep this session; other sessions of the account sign out
        }
        $log = $pdo->prepare(
            "INSERT INTO activity_logs (user_id, username, full_name, event_type, details)
             VALUES (?, ?, ?, 'PASSWORD_CHANGE', ?)"
        );
        $log->execute([
            $u['id'],
            $u['username'],
            $u['full_name'],
            'เปลี่ยนรหัสผ่านบัญชี ' . $targetUser['username'] . ' (' . $targetUser['full_name'] . ')',
        ]);
        $pdo->commit();
        respond(['ok' => true]);
    }

    if (($data['action'] ?? '') === 'set_user_active') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['error' => 'คำสั่งนี้ต้องใช้ POST'], 405);
        }
        if ($u['role'] !== 'manager') {
            respond(['error' => 'เฉพาะผู้จัดการเท่านั้นที่เปลี่ยนสถานะบัญชีได้'], 403);
        }
        $csrfToken = (string) ($data['csrf_token'] ?? '');
        if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            respond(['error' => 'คำขอหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่'], 403);
        }
        $userId = filter_var($data['user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $active = filter_var($data['active'] ?? null, FILTER_VALIDATE_INT);
        if ($userId === false || !in_array($active, [0, 1], true)) {
            respond(['error' => 'บัญชีผู้ใช้ที่เลือกไม่ถูกต้อง'], 422);
        }
        if ($userId === (int) $u['id'] && $active === 0) {
            respond(['error' => 'ไม่สามารถระงับบัญชีของตัวเองได้'], 422);
        }

        $pdo = db();
        $pdo->beginTransaction();
        // Serialize account status changes so concurrent requests cannot disable every manager.
        $pdo->query(
            "SELECT id FROM users WHERE role = 'manager' ORDER BY id FOR UPDATE"
        )->fetchAll(PDO::FETCH_COLUMN);
        $findUser = $pdo->prepare('SELECT id, username, full_name, role, active FROM users WHERE id = ? FOR UPDATE');
        $findUser->execute([$userId]);
        $targetUser = $findUser->fetch();
        if (!$targetUser) {
            $pdo->rollBack();
            respond(['error' => 'ไม่พบบัญชีผู้ใช้ที่ต้องการเปลี่ยนสถานะ'], 404);
        }
        if ((int) $targetUser['active'] === $active) {
            $pdo->commit();
            respond(['ok' => true, 'active' => $active]);
        }
        if ($active === 0 && $targetUser['role'] === 'manager') {
            $otherManagers = $pdo->prepare(
                "SELECT COUNT(*) FROM users WHERE role = 'manager' AND active = 1 AND id <> ?"
            );
            $otherManagers->execute([$userId]);
            if ((int) $otherManagers->fetchColumn() === 0) {
                $pdo->rollBack();
                respond(['error' => 'ไม่สามารถระงับผู้จัดการคนสุดท้ายที่ยังใช้งานได้'], 422);
            }
        }

        $update = $pdo->prepare('UPDATE users SET active = ? WHERE id = ?');
        $update->execute([$active, $userId]);
        $log = $pdo->prepare(
            "INSERT INTO activity_logs (user_id, username, full_name, event_type, details)
             VALUES (?, ?, ?, 'USER_STATUS', ?)"
        );
        $log->execute([
            $u['id'],
            $u['username'],
            $u['full_name'],
            ($active === 0 ? 'ระงับ' : 'เปิดใช้งาน') . 'บัญชีผู้ใช้ '
                . $targetUser['username'] . ' (' . $targetUser['full_name'] . ')',
        ]);
        $pdo->commit();
        respond(['ok' => true, 'active' => $active]);
    }

    if (($data['action'] ?? '') === 'delete_user') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['error' => 'คำสั่งนี้ต้องใช้ POST'], 405);
        }
        if ($u['role'] !== 'manager') {
            respond(['error' => 'เฉพาะผู้จัดการเท่านั้นที่ลบบัญชีได้'], 403);
        }
        $csrfToken = $data['csrf_token'] ?? '';
        if (!is_string($csrfToken) || !isset($_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            respond(['error' => 'คำขอหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่'], 403);
        }
        $userId = filter_var($data['user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($userId === false) {
            respond(['error' => 'บัญชีผู้ใช้ที่เลือกไม่ถูกต้อง'], 422);
        }
        if ($userId === (int) $u['id']) {
            respond(['error' => 'ไม่สามารถลบบัญชีของตัวเองได้'], 422);
        }

        $pdo = db();
        $pdo->beginTransaction();
        $pdo->query(
            "SELECT id FROM users WHERE role = 'manager' ORDER BY id FOR UPDATE"
        )->fetchAll(PDO::FETCH_COLUMN);
        $findUser = $pdo->prepare('SELECT id, username, full_name, role FROM users WHERE id = ? FOR UPDATE');
        $findUser->execute([$userId]);
        $targetUser = $findUser->fetch();
        if (!$targetUser) {
            $pdo->rollBack();
            respond(['error' => 'ไม่พบบัญชีผู้ใช้ที่ต้องการลบ'], 404);
        }
        if ($targetUser['role'] === 'manager') {
            $otherActiveManagers = $pdo->prepare(
                "SELECT COUNT(*) FROM users WHERE role = 'manager' AND active = 1 AND id <> ?"
            );
            $otherActiveManagers->execute([$userId]);
            if ((int) $otherActiveManagers->fetchColumn() === 0) {
                $pdo->rollBack();
                respond(['error' => 'ต้องเหลือบัญชีผู้จัดการที่ใช้งานได้อย่างน้อย 1 บัญชี'], 422);
            }
        }

        $log = $pdo->prepare(
            "INSERT INTO activity_logs (user_id, username, full_name, event_type, details)
             VALUES (?, ?, ?, 'USER_DELETE', ?)"
        );
        $log->execute([
            $u['id'],
            $u['username'],
            $u['full_name'],
            'ลบบัญชีผู้ใช้ ' . $targetUser['username'],
        ]);
        $delete = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $delete->execute([$userId]);
        $pdo->commit();
        respond(['ok' => true]);
    }

    respond(['error' => 'ไม่รู้จักคำสั่ง'], 400);
} catch (PDOException $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ((string) $e->getCode() === '23000') {
        if (($data['action'] ?? '') === 'create_user') {
            respond(['error' => 'ชื่อผู้ใช้นี้มีอยู่แล้ว กรุณาใช้ชื่ออื่น'], 409);
        }
        if (($data['action'] ?? '') === 'create_product') {
            respond(['error' => 'SKU นี้มีอยู่ในระบบแล้ว'], 409);
        }
        if (($data['action'] ?? '') === 'update_product') {
            respond(['error' => 'SKU นี้มีอยู่ในสินค้าอื่นแล้ว'], 409);
        }
        if (($data['action'] ?? '') === 'delete_user') {
            respond(['error' => 'ลบบัญชีไม่ได้ กรุณาอัปเกรดฐานข้อมูลด้วย database/upgrade_user_deletion.sql ก่อน'], 409);
        }
        respond(['error' => 'SKU นี้มีอยู่แล้ว หรือพบ SKU ซ้ำในไฟล์ ระบบยกเลิกรายการทั้งหมด'], 409);
    }
    error_log($e->getMessage());
    respond(['error' => 'เกิดข้อผิดพลาดในฐานข้อมูล'], 500);
} catch (RuntimeException $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    respond(['error' => $e->getMessage()], 422);
} catch (Throwable $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    respond(['error' => 'เกิดข้อผิดพลาดในระบบ'], 500);
}
