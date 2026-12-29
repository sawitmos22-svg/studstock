<?php
require dirname(__DIR__) . '/session_store.php';
require dirname(__DIR__) . '/config.php';
require dirname(__DIR__) . '/security.php';
require dirname(__DIR__) . '/security_headers.php';
require dirname(__DIR__) . '/awarded.php';
require dirname(__DIR__) . '/po_stock.php';
require dirname(__DIR__) . '/qr_settings.php';
require dirname(__DIR__) . '/certificates.php';
define('APP_BOOTSTRAPPED', true);

$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

if (isset($_GET['logout'])) {
    http_response_code(405);
    header('Allow: POST');
    exit('กรุณาออกจากระบบผ่านแบบฟอร์ม POST');
}

if (isset($_POST['logout'])) {
    $logoutToken = $_POST['csrf_token'] ?? '';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($logoutToken)
        || !hash_equals($_SESSION['csrf_token'], $logoutToken)) {
        http_response_code(403);
        exit('คำขอออกจากระบบไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่');
    }

    if (!empty($_SESSION['user'])) {
        $logoutUser = $_SESSION['user'];
        $userExists = db()->prepare('SELECT 1 FROM users WHERE id = ? LIMIT 1');
        $userExists->execute([$logoutUser['id']]);
        if ($userExists->fetchColumn()) {
            $log = db()->prepare(
                "INSERT INTO activity_logs (user_id, username, full_name, event_type, details)
                 VALUES (?, ?, ?, 'LOGOUT', ?)"
            );
            $log->execute([
                $logoutUser['id'],
                $logoutUser['username'],
                $logoutUser['full_name'],
                'ออกจากระบบ',
            ]);
        }
    }
    end_session();
    header('Location: index.php', true, 303);
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $loginName = is_string($_POST['username'] ?? null) ? substr(trim($_POST['username']), 0, 80) : '';
    $loginPassword = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $loginFailed = static function (string $reason) use ($loginName): void {
        $log = db()->prepare(
            "INSERT INTO activity_logs (username, event_type, details)
             VALUES (?, 'LOGIN_FAILED', ?)"
        );
        $log->execute([$loginName, $reason . ' · IP ' . client_ip()]);
    };

    if (!csrf_token_valid($_POST['csrf_token'] ?? null)) {
        $error = 'หน้าเข้าสู่ระบบหมดอายุ กรุณากดเข้าสู่ระบบอีกครั้ง';
    } elseif (login_is_locked(db(), $loginName)) {
        $loginFailed('ถูกระงับชั่วคราวเพราะใส่รหัสผิดหลายครั้ง');
        $error = 'ใส่รหัสผ่านผิดหลายครั้ง กรุณารอ ' . LOGIN_LOCK_MINUTES . ' นาทีแล้วลองใหม่';
    } else {
    $stmt = db()->prepare(
        'SELECT id, username, password_hash, full_name, role FROM users WHERE LOWER(username) = LOWER(?) AND active = 1 LIMIT 1'
    );
    $stmt->execute([$loginName]);
    $user = $stmt->fetch();
    $passwordOk = password_verify($loginPassword, $user ? $user['password_hash'] : LOGIN_DUMMY_HASH);

    if ($user && $passwordOk) {
        session_regenerate_id(true);
        $_SESSION['pw'] = password_fingerprint($user['password_hash']);
        $_SESSION['last_seen'] = time();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        harden_session_cookie();
        unset($user['password_hash']);
        $_SESSION['user'] = $user;
        $log = db()->prepare(
            "INSERT INTO activity_logs (user_id, username, full_name, event_type, details)
             VALUES (?, ?, ?, 'LOGIN', ?)"
        );
        $log->execute([$user['id'], $user['username'], $user['full_name'], 'เข้าสู่ระบบสำเร็จ']);
        $certAfterLogin = (int) ($_SESSION['cert_after_login'] ?? 0);
        unset($_SESSION['cert_after_login']);
        header('Location: index.php' . ($certAfterLogin > 0 && in_array($user['role'], ['manager', 'stock_staff'], true) ? '?cert=' . $certAfterLogin : ''));
        exit;
    }

    $loginFailed('เข้าสู่ระบบไม่สำเร็จ');
    $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
    }
}

if (empty($_SESSION['user'])) {
    // A certificate link from an email: open that certificate once the person has signed in
    if (is_string($_GET['cert'] ?? null) && ctype_digit($_GET['cert'])) {
        $_SESSION['cert_after_login'] = (int) $_GET['cert'];
    }
    require dirname(__DIR__) . '/views/login.php';
    exit;
}
require_login();
enforce_session(false);

$u = $_SESSION['user'];
$manager = $u['role'] === 'manager';
$stockStaff = $u['role'] === 'stock_staff';
$canViewStock = $manager || $stockStaff;
$page = $_GET['page'] ?? 'dashboard';

if (isset($_GET['cert'])) {
    if (!$canViewStock) {
        http_response_code(403);
        exit('ใบเซอร์ดูได้เฉพาะพนักงานคลังและผู้จัดการ');
    }
    streamCertificate(db(), $_GET['cert']);
}

if ($page === 'accounts' && !$manager) {
    http_response_code(403);
    exit('ไม่มีสิทธิ์เข้าถึง');
}
if ($page === 'product_edit' && !$manager) {
    http_response_code(403);
    exit('ไม่มีสิทธิ์เข้าถึง');
}
if ($page === 'certificates' && !$manager) {
    http_response_code(403);
    exit('ไม่มีสิทธิ์เข้าถึง');
}
if ($page === 'qr_settings' && !$manager) {
    http_response_code(403);
    exit('ไม่มีสิทธิ์เข้าถึง');
}
if (!in_array($page, ['dashboard', 'accounts', 'product_edit', 'qr_settings', 'certificates'], true)) {
    http_response_code(404);
    exit('ไม่พบหน้าที่ต้องการ');
}
$csrfToken = $_SESSION['csrf_token'];
ensurePoColumns(db());
$qrLabelSettings = $manager && in_array($page, ['dashboard', 'qr_settings'], true)
    ? loadQrLabelSettings(db())
    : defaultQrLabelSettings();
$pendingStockRequestCount = $manager
    ? (int) db()->query("SELECT COUNT(*) FROM stock_requests WHERE status = 'PENDING'")->fetchColumn()
    : 0;

if (isset($_GET['export']) && !$manager) {
    http_response_code(403);
    exit('ไม่มีสิทธิ์ส่งออกข้อมูล');
}

if (isset($_GET['export']) && $_GET['export'] === 'template' && $manager) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="studbolt_products_template.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['sku', 'size_mm', 'diameter_mm', 'length_mm', 'grade', 'standard_name', 'description', 'qty', 'min_qty', 'location_code', 'jde', 'short_description', 'coating', 'shelf_location']);
    fclose($out);
    exit;
}

$csvSafeText = static function ($value): string {
    $value = (string) $value;
    return preg_match('/^[\x00-\x20]*[=+\-@]/', $value) ? "'" . $value : $value;
};

if (isset($_GET['export']) && $_GET['export'] === 'awarded_template' && $manager) {
    [$headers] = loadAwardedItems();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="studbolt_awarded_items_template.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, array_map($csvSafeText, $headers));
    fclose($out);
    exit;
}

if (isset($_GET['export']) && $_GET['export'] === 'awarded_items' && $manager) {
    [$headers, $items] = loadAwardedItems();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="studbolt_awarded_items_' . date('Ymd_His') . '.csv"');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, array_map($csvSafeText, $headers));
    foreach ($items as $item) {
        fputcsv($out, array_map($csvSafeText, $item));
    }
    fclose($out);
    exit;
}

if (isset($_GET['export']) && $_GET['export'] === 'selected' && $manager) {
    if (!class_exists(ZipArchive::class)) {
        throw new RuntimeException('PHP ยังไม่ได้เปิดใช้งาน ZipArchive จึงรวมไฟล์ส่งออกไม่ได้');
    }

    $datasetNames = ['products', 'accounts', 'activity', 'transactions'];
    $requestedDatasets = $_GET['datasets'] ?? [];
    if (!is_array($requestedDatasets)) {
        http_response_code(422);
        exit('รูปแบบชุดข้อมูลที่เลือกไม่ถูกต้อง');
    }
    foreach ($requestedDatasets as $requestedDataset) {
        if (!is_string($requestedDataset)) {
            http_response_code(422);
            exit('รูปแบบชุดข้อมูลที่เลือกไม่ถูกต้อง');
        }
    }
    $selectedDatasets = array_values(array_unique(array_intersect($datasetNames, $requestedDatasets)));
    if (!$selectedDatasets) {
        http_response_code(422);
        exit('กรุณาเลือกข้อมูลที่ต้องการส่งออกอย่างน้อยหนึ่งชุด');
    }

    $eventLabels = [
        'LOGIN' => 'เข้าสู่ระบบ',
        'LOGIN_FAILED' => 'เข้าสู่ระบบไม่สำเร็จ',
        'LOGOUT' => 'ออกจากระบบ',
        'IMPORT' => 'นำเข้าสินค้า',
        'USER_CREATE' => 'สร้างบัญชีผู้ใช้',
        'USER_DELETE' => 'ลบบัญชีผู้ใช้',
        'USER_STATUS' => 'เปลี่ยนสถานะบัญชี',
        'PASSWORD_CHANGE' => 'เปลี่ยนรหัสผ่าน',
        'LOG_CLEAR' => 'ล้างประวัติ log',
        'STOCK_REQUEST' => 'ส่งคำขอสต๊อก',
        'STOCK_REQUEST_REVIEW' => 'ตรวจสอบคำขอสต๊อก',
    ];
    $makeCsv = static function (array $headers, array $rows, callable $formatRow): string {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new RuntimeException('เตรียมข้อมูล CSV ไม่สำเร็จ');
        }
        if (fwrite($stream, "\xEF\xBB\xBF") === false || fputcsv($stream, $headers) === false) {
            fclose($stream);
            throw new RuntimeException('เขียนข้อมูล CSV ไม่สำเร็จ');
        }
        foreach ($rows as $row) {
            if (fputcsv($stream, $formatRow($row)) === false) {
                fclose($stream);
                throw new RuntimeException('เขียนข้อมูล CSV ไม่สำเร็จ');
            }
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        if ($csv === false) {
            throw new RuntimeException('อ่านข้อมูล CSV ไม่สำเร็จ');
        }
        return $csv;
    };

    $csvFiles = [];
    foreach ($selectedDatasets as $dataset) {
        if ($dataset === 'products') {
            $rows = db()->query(
                'SELECT sku, size_mm, diameter_mm, length_mm, grade, standard_name, description, jde, short_description, coating, qty, min_qty, location_code, shelf_location, active, created_at, updated_at
                 FROM products
                 ORDER BY id'
            )->fetchAll();
            $csvFiles['products.csv'] = $makeCsv(
                ['SKU', 'ขนาด', 'เส้นผ่านศูนย์กลาง mm', 'ความยาว mm', 'เกรด', 'มาตรฐาน', 'รายละเอียดต้นฉบับ', 'JDE', 'Short Description', 'Coating', 'คงเหลือ', 'จำนวนขั้นต่ำ', 'Lot Name', 'ตำแหน่งคลัง', 'สถานะ', 'สร้างเมื่อ', 'แก้ไขล่าสุด'],
                $rows,
                static fn(array $row): array => [
                    $csvSafeText($row['sku']), $csvSafeText($row['size_mm']), $row['diameter_mm'], $row['length_mm'],
                    $csvSafeText($row['grade']), $csvSafeText($row['standard_name']), $csvSafeText($row['description']),
                    $csvSafeText($row['jde']), $csvSafeText($row['short_description']), $csvSafeText($row['coating']),
                    $row['qty'], $row['min_qty'], $csvSafeText($row['location_code']), $csvSafeText($row['shelf_location']),
                    (int) $row['active'] === 1 ? 'ใช้งาน' : 'ปิดใช้งาน', $row['created_at'], $row['updated_at'],
                ]
            );
        } elseif ($dataset === 'accounts') {
            $rows = db()->query(
                'SELECT username, full_name, role, active, created_at
                 FROM users
                 ORDER BY id'
            )->fetchAll();
            $csvFiles['accounts.csv'] = $makeCsv(
                ['ชื่อ-นามสกุล', 'ชื่อผู้ใช้', 'สิทธิ์', 'สถานะ', 'สร้างเมื่อ'],
                $rows,
                static fn(array $row): array => [
                    $csvSafeText($row['full_name']),
                    $csvSafeText($row['username']),
                    $row['role'] === 'manager' ? 'ผู้จัดการ' : ($row['role'] === 'stock_staff' ? 'พนักงานคลัง' : 'พนักงานเบิกสินค้า'),
                    (int) $row['active'] === 1 ? 'ใช้งาน' : 'ปิดใช้งาน',
                    $row['created_at'],
                ]
            );
        } elseif ($dataset === 'activity') {
            $rows = db()->query(
                'SELECT username, full_name, event_type, details, created_at
                 FROM activity_logs
                 ORDER BY id'
            )->fetchAll();
            $csvFiles['activity_logs.csv'] = $makeCsv(
                ['วันเวลา', 'กิจกรรม', 'ชื่อ-นามสกุล', 'บัญชีผู้ใช้', 'รายละเอียด'],
                $rows,
                static fn(array $row): array => [
                    $row['created_at'],
                    $eventLabels[$row['event_type']] ?? $row['event_type'],
                    $csvSafeText($row['full_name'] ?: 'ไม่พบข้อมูลผู้ใช้'),
                    $csvSafeText($row['username']),
                    $csvSafeText($row['details']),
                ]
            );
        } else {
            $rows = db()->query(
                'SELECT t.id, t.created_at, t.txn_type, p.sku, p.size_mm, p.length_mm, p.grade, t.qty, t.balance_after, t.user_full_name AS full_name, t.user_username AS username, t.job_ref, t.po_no, t.note
                 FROM transactions t
                 JOIN products p ON p.id = t.product_id
                 ORDER BY t.id'
            )->fetchAll();
            $csvFiles['transactions.csv'] = $makeCsv(
                ['เลขที่', 'วันเวลา', 'ประเภท', 'SKU', 'ขนาด', 'ความยาว mm', 'เกรด', 'จำนวน', 'คงเหลือหลังทำรายการ', 'ผู้ทำรายการ', 'ชื่อผู้ใช้', 'เลขที่งาน', 'PO', 'หมายเหตุ'],
                $rows,
                static fn(array $row): array => [
                    $row['id'], $row['created_at'], $row['txn_type'], $csvSafeText($row['sku']),
                    $csvSafeText($row['size_mm']), $row['length_mm'], $csvSafeText($row['grade']),
                    $row['qty'], $row['balance_after'], $csvSafeText($row['full_name']),
                    $csvSafeText($row['username']), $csvSafeText($row['job_ref']), $csvSafeText($row['po_no']), $csvSafeText($row['note']),
                ]
            );
        }
    }

    $archivePath = tempnam(sys_get_temp_dir(), 'studbolt_export_');
    if ($archivePath === false) {
        throw new RuntimeException('เตรียมไฟล์ส่งออกไม่สำเร็จ');
    }
    $archive = new ZipArchive();
    if ($archive->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        unlink($archivePath);
        throw new RuntimeException('สร้างไฟล์ ZIP สำหรับส่งออกไม่สำเร็จ');
    }
    foreach ($csvFiles as $filename => $contents) {
        if (!$archive->addFromString($filename, $contents)) {
            $archive->close();
            unlink($archivePath);
            throw new RuntimeException('เพิ่มข้อมูลลงไฟล์ ZIP ไม่สำเร็จ');
        }
    }
    if (!$archive->close()) {
        unlink($archivePath);
        throw new RuntimeException('บันทึกไฟล์ ZIP สำหรับส่งออกไม่สำเร็จ');
    }

    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="studbolt_selected_export_' . date('Ymd_His') . '.zip"');
    header('Content-Length: ' . filesize($archivePath));
    readfile($archivePath);
    unlink($archivePath);
    exit;
}

if (isset($_GET['export']) && $_GET['export'] === 'accounts' && $manager) {
    $rows = db()->query(
        'SELECT username, full_name, role, active, created_at
         FROM users
         ORDER BY active DESC, full_name'
    )->fetchAll();

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="studbolt_accounts_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['ชื่อ-นามสกุล', 'ชื่อผู้ใช้', 'สิทธิ์', 'สถานะ', 'สร้างเมื่อ']);
    foreach ($rows as $row) {
        fputcsv($out, [
            $csvSafeText($row['full_name']),
            $csvSafeText($row['username']),
            $row['role'] === 'manager' ? 'ผู้จัดการ' : ($row['role'] === 'stock_staff' ? 'พนักงานคลัง' : 'พนักงาน'),
            (int) $row['active'] === 1 ? 'ใช้งาน' : 'ปิดใช้งาน',
            $row['created_at'],
        ]);
    }
    fclose($out);
    exit;
}

if (isset($_GET['export']) && $_GET['export'] === 'activity' && $manager) {
    $rows = db()->query(
        'SELECT username, full_name, event_type, details, created_at
         FROM activity_logs
         ORDER BY id DESC'
    )->fetchAll();

    $eventLabels = [
        'LOGIN' => 'เข้าสู่ระบบ',
        'LOGIN_FAILED' => 'เข้าสู่ระบบไม่สำเร็จ',
        'LOGOUT' => 'ออกจากระบบ',
        'IMPORT' => 'นำเข้าสินค้า',
        'USER_CREATE' => 'สร้างบัญชีผู้ใช้',
        'USER_DELETE' => 'ลบบัญชีผู้ใช้',
        'USER_STATUS' => 'เปลี่ยนสถานะบัญชี',
        'PASSWORD_CHANGE' => 'เปลี่ยนรหัสผ่าน',
        'LOG_CLEAR' => 'ล้างประวัติ log',
        'STOCK_REQUEST' => 'ส่งคำขอสต๊อก',
        'STOCK_REQUEST_REVIEW' => 'ตรวจสอบคำขอสต๊อก',
    ];
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="studbolt_login_history_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['วันเวลา', 'กิจกรรม', 'ชื่อ-นามสกุล', 'บัญชีผู้ใช้', 'รายละเอียด']);
    foreach ($rows as $row) {
        fputcsv($out, [
            $row['created_at'],
            $eventLabels[$row['event_type']] ?? $row['event_type'],
            $csvSafeText($row['full_name'] ?: 'ไม่พบข้อมูลผู้ใช้'),
            $csvSafeText($row['username']),
            $csvSafeText($row['details']),
        ]);
    }
    fclose($out);
    exit;
}

if (isset($_GET['export']) && $_GET['export'] === 'products' && $manager) {
    $rows = db()->query(
        'SELECT sku, size_mm, diameter_mm, length_mm, grade, standard_name, description, jde, short_description, coating, qty, min_qty, location_code, shelf_location
         FROM products
         WHERE active = 1
         ORDER BY size_mm + 0, length_mm, grade'
    )->fetchAll();

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="studbolt_products_' . date('Ymd_His') . '.csv"');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['SKU', 'ขนาด', 'เส้นผ่านศูนย์กลาง mm', 'ความยาว mm', 'เกรด', 'มาตรฐาน', 'รายละเอียดต้นฉบับ', 'JDE', 'Short Description', 'Coating', 'คงเหลือ', 'จำนวนขั้นต่ำ', 'Lot Name', 'ตำแหน่งคลัง']);

    foreach ($rows as $r) {
        fputcsv($out, [
            $csvSafeText($r['sku']),
            $csvSafeText($r['size_mm']),
            $r['diameter_mm'],
            $r['length_mm'],
            $csvSafeText($r['grade']),
            $csvSafeText($r['standard_name']),
            $csvSafeText($r['description']),
            $csvSafeText($r['jde']),
            $csvSafeText($r['short_description']),
            $csvSafeText($r['coating']),
            $r['qty'],
            $r['min_qty'],
            $csvSafeText($r['location_code']),
            $csvSafeText($r['shelf_location']),
        ]);
    }

    fclose($out);
    exit;
}

if (isset($_GET['export']) && in_array($_GET['export'], ['1', 'transactions'], true) && $manager) {
    $rows = db()->query(
        'SELECT t.id, t.created_at, t.txn_type, p.sku, p.size_mm, p.length_mm, p.grade, t.qty, t.balance_after, t.user_full_name AS full_name, t.user_username AS username, t.job_ref, t.po_no, t.note
         FROM transactions t
         JOIN products p ON p.id = t.product_id
         ORDER BY t.id DESC'
    )->fetchAll();

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="studbolt_transactions_' . date('Ymd_His') . '.csv"');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['เลขที่', 'วันเวลา', 'ประเภท', 'SKU', 'ขนาด', 'ความยาว mm', 'เกรด', 'จำนวน', 'คงเหลือหลังทำรายการ', 'ผู้ทำรายการ', 'ชื่อผู้ใช้', 'เลขที่งาน', 'PO', 'หมายเหตุ']);

    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'],
            $r['created_at'],
            $csvSafeText($r['txn_type']),
            $csvSafeText($r['sku']),
            $csvSafeText($r['size_mm']),
            $r['length_mm'],
            $csvSafeText($r['grade']),
            $r['qty'],
            $r['balance_after'],
            $csvSafeText($r['full_name']),
            $csvSafeText($r['username']),
            $csvSafeText($r['job_ref']),
            $csvSafeText($r['po_no']),
            $csvSafeText($r['note']),
        ]);
    }

    fclose($out);
    exit;
}

if ($page === 'accounts') {
    $stockRequests = db()->query(
        "SELECT r.id, r.requester_username, r.requester_full_name, r.request_type, r.qty,
                r.job_ref, r.po_no, r.note, r.created_at, p.sku, p.description, p.size_mm, p.length_mm,
                p.grade, p.qty AS current_qty
         FROM stock_requests r
         JOIN products p ON p.id = r.product_id
         WHERE r.status = 'PENDING'
         ORDER BY r.created_at, r.id"
    )->fetchAll();
    $activityTotal = (int) db()->query('SELECT COUNT(*) FROM activity_logs')->fetchColumn();
    $activityPages = max(1, (int) ceil($activityTotal / 10));
    $activityPage = filter_var($_GET['activity_page'] ?? 1, FILTER_VALIDATE_INT);
    $activityPage = $activityPage === false ? 1 : max(1, min($activityPages, $activityPage));
    $activityOffset = ($activityPage - 1) * 10;
    $activityLogs = db()->query(
        'SELECT id, username, full_name, event_type, details, created_at
         FROM activity_logs
         ORDER BY id DESC
         LIMIT 10 OFFSET ' . $activityOffset
    )->fetchAll();
    $accounts = db()->query(
        'SELECT id, username, full_name, role, active, created_at
         FROM users
         ORDER BY active DESC, full_name'
    )->fetchAll();

    require dirname(__DIR__) . '/views/layout.php';
    require dirname(__DIR__) . '/views/accounts_page.php';
    require dirname(__DIR__) . '/views/accounts_scripts.php';
    exit;
}

if ($page === 'product_edit') {
    $product = null;
    if (isset($_GET['id']) && $_GET['id'] !== '') {
        $productId = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        if ($productId === false || $productId < 1) {
            http_response_code(404);
            exit('ไม่พบสินค้า');
        }
        $findProduct = db()->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
        $findProduct->execute([$productId]);
        $product = $findProduct->fetch();
        if (!$product) {
            http_response_code(404);
            exit('ไม่พบสินค้า');
        }
    } else {
        $productSearch = isset($_GET['product_search']) && is_string($_GET['product_search'])
            ? trim($_GET['product_search'])
            : '';
        $productEditorFilterColumns = [
            'size' => ['column' => 'size_mm', 'label' => 'SIZE'],
            'material' => ['column' => 'grade', 'label' => 'Stud Material'],
            'thread' => ['column' => 'standard_name', 'label' => 'Thread / Standard'],
            'coating' => ['column' => 'coating', 'label' => 'Coating'],
            'location' => ['column' => 'shelf_location', 'label' => 'ตำแหน่งคลัง'],
        ];
        $productEditorFilterOptions = [];
        foreach ($productEditorFilterColumns as $filterKey => $filter) {
            $column = $filter['column'];
            $listOptions = db()->query(
                "SELECT DISTINCT `$column` FROM products WHERE TRIM(COALESCE(`$column`, '')) <> '' ORDER BY `$column`"
            );
            $productEditorFilterOptions[$filterKey] = $listOptions->fetchAll(PDO::FETCH_COLUMN);
        }
        $productEditorFilters = [];
        foreach ($productEditorFilterColumns as $filterKey => $filter) {
            $requestedValue = isset($_GET['product_filter_' . $filterKey]) && is_string($_GET['product_filter_' . $filterKey])
                ? $_GET['product_filter_' . $filterKey]
                : '';
            $productEditorFilters[$filterKey] = in_array($requestedValue, $productEditorFilterOptions[$filterKey], true)
                ? $requestedValue
                : '';
        }
        $requestedActiveFilter = isset($_GET['product_filter_active']) && is_string($_GET['product_filter_active'])
            ? $_GET['product_filter_active']
            : '';
        $productEditorFilters['active'] = in_array($requestedActiveFilter, ['0', '1'], true)
            ? $requestedActiveFilter
            : '';

        $productPageSize = 20;
        $productPage = filter_var($_GET['product_page'] ?? 1, FILTER_VALIDATE_INT);
        $productPage = $productPage === false ? 1 : max(1, $productPage);
        $productEditorConditions = [];
        $productEditorParams = [];
        if ($productSearch !== '') {
            $searchPattern = '%' . $productSearch . '%';
            $searchColumns = [
                'sku', 'jde', 'size_mm', 'diameter_mm', 'length_mm', 'grade',
                'standard_name', 'coating', 'description', 'short_description',
                'location_code', 'shelf_location',
            ];
            $searchParts = [];
            if (search_no($productSearch) === '') {
                $searchParts = array_map(static fn(string $column): string => "`$column` LIKE ?", $searchColumns);
                $productEditorParams = array_fill(0, count($searchColumns), $searchPattern);
            }
            // "No." is in the catalog file, not in the products table.
            $skusWithNo = array_map('strval', array_keys(array_filter(
                awardedNoBySku(),
                static fn(string $no): bool => search_is_no($productSearch, $no)
            )));
            if ($skusWithNo !== []) {
                $searchParts[] = 'LOWER(sku) IN (' . implode(', ', array_fill(0, count($skusWithNo), '?')) . ')';
                array_push($productEditorParams, ...$skusWithNo);
            }
            $productEditorConditions[] = $searchParts !== [] ? '(' . implode(' OR ', $searchParts) . ')' : '0 = 1';
        }
        foreach ($productEditorFilterColumns as $filterKey => $filter) {
            if ($productEditorFilters[$filterKey] === '') {
                continue;
            }
            $productEditorConditions[] = '`' . $filter['column'] . '` = ?';
            $productEditorParams[] = $productEditorFilters[$filterKey];
        }
        if ($productEditorFilters['active'] !== '') {
            $productEditorConditions[] = 'active = ?';
            $productEditorParams[] = (int) $productEditorFilters['active'];
        }
        $productWhereSql = $productEditorConditions !== [] ? ' WHERE ' . implode(' AND ', $productEditorConditions) : '';
        $countProducts = db()->prepare('SELECT COUNT(*) FROM products' . $productWhereSql);
        $countProducts->execute($productEditorParams);
        $productTotal = (int) $countProducts->fetchColumn();
        $productPages = max(1, (int) ceil($productTotal / $productPageSize));
        $productPage = min($productPages, $productPage);
        $productOffset = ($productPage - 1) * $productPageSize;
        $productQuery = 'SELECT id, sku, size_mm, grade, jde, shelf_location, qty, min_qty, active
                         FROM products'
            . $productWhereSql
            . ' ORDER BY active DESC, sku';
        $listProducts = db()->prepare($productQuery);
        $listProducts->execute($productEditorParams);
        // Sort like the stock list: by "No." from the catalog, items without one last.
        $productNoBySku = awardedNoBySku();
        $productRows = $listProducts->fetchAll();
        $productNoKey = static function (array $row) use ($productNoBySku): float {
            $no = $productNoBySku[strtolower((string) $row['sku'])] ?? '';
            return is_numeric($no) ? (float) $no : INF;
        };
        $isSearchedNo = static fn(array $row): bool => $productSearch !== ''
            && search_is_no($productSearch, $productNoBySku[strtolower((string) $row['sku'])] ?? '');
        usort($productRows, static fn(array $a, array $b): int =>
            [$isSearchedNo($b), (int) $b['active'], $productNoKey($a), (string) $a['sku']]
            <=> [$isSearchedNo($a), (int) $a['active'], $productNoKey($b), (string) $b['sku']]);
        $productRows = array_slice($productRows, $productOffset, $productPageSize);
        $productEditorQueryParams = [];
        if ($productSearch !== '') {
            $productEditorQueryParams['product_search'] = $productSearch;
        }
        foreach ($productEditorFilterColumns as $filterKey => $filter) {
            if ($productEditorFilters[$filterKey] !== '') {
                $productEditorQueryParams['product_filter_' . $filterKey] = $productEditorFilters[$filterKey];
            }
        }
        if ($productEditorFilters['active'] !== '') {
            $productEditorQueryParams['product_filter_active'] = $productEditorFilters['active'];
        }
    }

    require dirname(__DIR__) . '/views/layout.php';
    require dirname(__DIR__) . '/views/product_edit.php';
    exit;
}

if ($page === 'certificates') {
    $certificateFiles = certificateFiles(db());
    require dirname(__DIR__) . '/views/layout.php';
    require dirname(__DIR__) . '/views/certificates_page.php';
    exit;
}

if ($page === 'qr_settings') {
    require dirname(__DIR__) . '/views/layout.php';
    require dirname(__DIR__) . '/views/qr_settings.php';
    exit;
}

$databaseProducts = db()->query(
    'SELECT * FROM products WHERE active = 1 ORDER BY diameter_mm, length_mm, grade'
)->fetchAll();
$productsBySku = [];
foreach ($databaseProducts as $product) {
    $productsBySku[strtolower((string) $product['sku'])] = $product;
}

$awardedCatalogAvailable = is_file(dirname(__DIR__) . '/data/awarded_items.csv');
[$awardedHeaders, $awardedItems] = loadAwardedItems();
$awardedColumnIndexes = awardedHeaderIndexes($awardedHeaders);
$catalogValue = static function (array $item, string $key) use ($awardedColumnIndexes): string {
    $index = $awardedColumnIndexes[$key] ?? null;
    return $index === null ? '' : trim((string) ($item[$index] ?? ''));
};
$makeCatalogEntry = static function (array $item, string $sku, ?array $product) use ($catalogValue, $awardedColumnIndexes): array {
    $size = $catalogValue($item, 'size');
    $excelNo = $catalogValue($item, 'no.');
    [$diameterMm, $lengthMm] = awardedParseSize($size);
    $masterDiameterMm = $catalogValue($item, 'diameter(mm)');
    $masterLengthMm = $catalogValue($item, 'length(mm)');
    if ($masterDiameterMm !== '' && is_numeric($masterDiameterMm)) {
        $diameterMm = (float) $masterDiameterMm;
    }
    if ($masterLengthMm !== '' && is_numeric($masterLengthMm)) {
        $lengthMm = (float) $masterLengthMm;
    }
    $coating = $catalogValue($item, 'coating');
    $studMaterial = $catalogValue($item, 'studmaterial');
    $nutMaterial = awardedNutMaterial($item, $awardedColumnIndexes);
    $thread = $catalogValue($item, 'thread');
    $nutQty = $catalogValue($item, 'nutqty');
    $washerQty = $catalogValue($item, 'washerqty');
    $washerSpec = $catalogValue($item, 'washertypespec');
    $unitLabel = $catalogValue($item, 'unitofmeasure') ?: $catalogValue($item, 'uom');

    if ($product !== null) {
        $size = $size !== '' ? $size : (string) $product['size_mm'];
        $diameterMm = $product['diameter_mm'] !== null ? (float) $product['diameter_mm'] : $diameterMm;
        $lengthMm = (float) $product['length_mm'];
        $coating = $coating !== '' ? $coating : (string) ($product['coating'] ?? '');
        $studMaterial = $studMaterial !== '' ? $studMaterial : (string) $product['grade'];
        $thread = $thread !== '' ? $thread : (string) $product['standard_name'];
    }
    $coating = awardedNormalizeCoating($coating, $studMaterial);

    $materialLine = implode(' / ', array_values(array_filter(
        [$studMaterial, $nutMaterial],
        static fn(string $value): bool => trim($value) !== ''
    )));
    $coatingLabel = $coating;
    $coatingConflict = preg_match('/ZINC.*PTFE|PTFE.*ZINC/i', $coating) === 1;
    if ($coatingConflict) {
        $coatingClass = 'coating-conflict';
    } elseif (preg_match('/XYLAN\s*1424.*BLUE/i', $coating)) {
        $coatingLabel = 'Xylan 1424 Blue';
    } elseif (preg_match('/XYLAN\s*1424.*BLACK/i', $coating)) {
        $coatingLabel = 'Xylan 1424 Black';
    } elseif (preg_match('/WHITFORD\s*XYLAN\s*1014/i', $coating)) {
        $coatingLabel = 'Xylan 1014';
    } elseif (preg_match('/HOT\s*DIP\s*GALVANIZED/i', $coating)) {
        $coatingLabel = 'Hot Dip Galvanized';
    } elseif (preg_match('/ZINC\s*PLATED/i', $coating)) {
        $coatingLabel = 'Zinc Plated';
    } elseif (preg_match('/NO\s*COAT|UNCOATED|NO\s*COATING/i', $coating)) {
        $coatingLabel = 'No Coating';
    } elseif (preg_match('/PTFE/i', $coating)) {
        $coatingLabel = 'PTFE Coated';
    }

    if (!$coatingConflict) {
        $coatingClass = 'coating-other';
    }
    if (!$coatingConflict && stripos($coatingLabel, 'Xylan 1424 Blue') !== false) {
        $coatingClass = 'coating-blue';
    } elseif (!$coatingConflict && stripos($coatingLabel, 'Xylan 1424 Black') !== false) {
        $coatingClass = 'coating-black';
    } elseif (!$coatingConflict && stripos($coatingLabel, 'Xylan 1014') !== false) {
        $coatingClass = 'coating-green';
    } elseif (!$coatingConflict && stripos($coatingLabel, 'Hot Dip Galvanized') !== false) {
        $coatingClass = 'coating-pink';
    } elseif (!$coatingConflict && stripos($coatingLabel, 'PTFE') !== false) {
        $coatingClass = 'coating-ptfe';
    } elseif (!$coatingConflict && stripos($coatingLabel, 'Zinc') !== false) {
        $coatingClass = 'coating-zinc';
    } elseif (!$coatingConflict && stripos($coatingLabel, 'No Coating') !== false) {
        $coatingClass = 'coating-none';
    }

    $shortDescription = $catalogValue($item, 'shortdescription');
    if ($shortDescription === '') {
        $shortDescription = $product !== null ? (string) ($product['short_description'] ?? '') : '';
        if ($shortDescription === '') {
            $shortDescription = awardedShortDescription($item, $awardedColumnIndexes);
        }
    }
    if (stripos($coating, 'Xylan 1424 Blue') !== false) {
        $shortDescription = preg_replace('/\bPTFE\s+Coated\b/i', 'Xylan 1424 Blue', $shortDescription) ?? $shortDescription;
    } elseif (stripos($coating, 'Xylan 1424 Black') !== false) {
        $shortDescription = preg_replace('/\bPTFE\s+Coated\b/i', 'Xylan 1424 Black', $shortDescription) ?? $shortDescription;
    }
    $partNumber = $catalogValue($item, 'partnumber');
    if ($partNumber === '' && $product !== null) {
        $partNumber = (string) $product['sku'];
    }
    $jde = $catalogValue($item, 'jde');
    if ($jde === '' && $product !== null) {
        $jde = (string) ($product['jde'] ?? '');
    }
    $nutDisplay = $nutQty !== '' ? $nutQty . ' ' . ($catalogValue($item, 'nuttype') ?: 'Nuts') : '';
    $washerDisplay = $washerSpec !== '' ? trim($washerQty . ' ' . $washerSpec) : '';
    $shelfLocation = $product === null ? '' : (string) ($product['shelf_location'] ?? '');
    if ($shelfLocation === '') {
        $shelfLocation = $catalogValue($item, 'shelflocation') ?: $catalogValue($item, 'location');
    }

    $searchText = implode(' ', array_merge(
        array_map('strval', $item),
        array_map('strval', [
            $sku,
            $jde,
            $partNumber,
            $size,
            $studMaterial,
            $coating,
            $thread,
            $nutMaterial,
            $shortDescription,
            $diameterMm,
            $lengthMm,
            $nutDisplay,
            $washerDisplay,
            $shelfLocation,
            $product['qty'] ?? '',
            $product['min_qty'] ?? '',
            $product['location_code'] ?? '',
            $product['description'] ?? '',
        ])
    ));

    return [
        'item' => $item,
        'sku' => $sku,
        'excel_no' => $excelNo,
        'product' => $product,
        'search_text' => $searchText,
        'display_size' => awardedDisplaySize($size),
        'diameter_mm' => $diameterMm,
        'length_mm' => $lengthMm,
        'short_description' => $shortDescription,
        'jde' => $jde,
        'part_number' => $partNumber,
        'stud_material' => $studMaterial,
        'material_line' => $materialLine,
        'coating_label' => $coatingLabel,
        'coating_class' => $coatingClass,
        'thread' => $thread,
        'nut_display' => $nutDisplay,
        'washer_display' => $washerDisplay,
        'unit_label' => $unitLabel !== '' ? $unitLabel : 'ชิ้น',
        'shelf_location' => $shelfLocation,
    ];
};
$awardedCatalog = [];
$catalogSkus = [];
$masterItemsWithoutSku = 0;
foreach ($awardedItems as $item) {
    $sku = awardedCatalogSku($catalogValue($item, 'partnumber'), $catalogValue($item, 'jde'));
    $product = $sku !== '' ? ($productsBySku[strtolower($sku)] ?? null) : null;
    if ($sku !== '') {
        $catalogSkus[strtolower($sku)] = true;
    } else {
        $masterItemsWithoutSku++;
    }
    $awardedCatalog[] = $makeCatalogEntry($item, $sku, $product);
}

$manualCatalogItems = [];
foreach ($databaseProducts as $product) {
    if (isset($catalogSkus[strtolower((string) $product['sku'])])) {
        continue;
    }

    $item = array_fill(0, count($awardedHeaders), '');
    $manualValues = [
        'no.' => 'ระบบ',
        'lotname' => (string) $product['location_code'],
        'awardedlineitemname' => (string) ($product['short_description'] ?: $product['description'] ?: $product['sku']),
        'partnumber' => (string) $product['sku'],
        'jde' => (string) ($product['jde'] ?? ''),
        'size' => (string) $product['size_mm'],
        'thread' => (string) $product['standard_name'],
        'studmaterial' => (string) $product['grade'],
        'shortdescription' => (string) ($product['short_description'] ?? ''),
        'coating' => (string) ($product['coating'] ?? ''),
    ];
    foreach ($manualValues as $column => $value) {
        if (isset($awardedColumnIndexes[$column])) {
            $item[$awardedColumnIndexes[$column]] = $value;
        }
    }
    $manualCatalogItems[] = $makeCatalogEntry($item, (string) $product['sku'], $product);
}
$completeCatalog = array_merge($awardedCatalog, $manualCatalogItems);
usort($completeCatalog, static function (array $left, array $right): int {
    $leftNo = filter_var($left['excel_no'], FILTER_VALIDATE_INT);
    $rightNo = filter_var($right['excel_no'], FILTER_VALIDATE_INT);

    if ($leftNo !== false && $rightNo !== false && $leftNo !== $rightNo) {
        return $leftNo <=> $rightNo;
    }
    if ($leftNo !== false && $rightNo === false) {
        return -1;
    }
    if ($leftNo === false && $rightNo !== false) {
        return 1;
    }
    return strnatcasecmp((string) $left['sku'], (string) $right['sku']);
});
$products = [];
$seenProductIds = [];
foreach ($completeCatalog as $entry) {
    $product = $entry['product'];
    if ($product === null || isset($seenProductIds[(int) $product['id']])) {
        continue;
    }

    $products[] = $product;
    $seenProductIds[(int) $product['id']] = true;
}
$lowProducts = array_values(array_filter(
    $products,
    static fn(array $product): bool => (int) $product['qty'] <= 0
        || ((int) $product['min_qty'] > 0 && (int) $product['qty'] <= (int) $product['min_qty'])
));
$totals = [
    'skus' => count($products),
    'pieces' => array_sum(array_map(
        static fn(array $product): int => (int) $product['qty'],
        $products
    )),
    'low_count' => count($lowProducts),
];

$productSearch = isset($_GET['product_search']) && is_string($_GET['product_search'])
    ? trim($_GET['product_search'])
    : '';
$formatDiameterFilter = static function ($value): string {
    if ($value === null || !is_numeric($value)) {
        return '';
    }

    return rtrim(rtrim(number_format((float) $value, 4, '.', ''), '0'), '.');
};
$inventoryFilterQueryNames = [
    'size' => 'filter_size',
    'diameter' => 'filter_diameter',
    'material' => 'filter_material',
    'coating' => 'filter_coating',
    'thread' => 'filter_thread',
];
$inventoryFilterFields = [
    'size' => 'display_size',
    'diameter' => 'diameter_mm',
    'material' => 'stud_material',
    'coating' => 'coating_label',
    'thread' => 'thread',
];
$inventoryFilterOptions = array_fill_keys(array_keys($inventoryFilterFields), []);
foreach ($completeCatalog as $entry) {
    foreach ($inventoryFilterFields as $filterKey => $entryField) {
        $value = $filterKey === 'diameter'
            ? $formatDiameterFilter($entry[$entryField])
            : trim((string) $entry[$entryField]);
        $optionKey = $value === '' ? '__empty__' : $value;
        $inventoryFilterOptions[$filterKey][$optionKey] = $value === ''
            ? 'ไม่ระบุ'
            : ($filterKey === 'diameter' ? $value . ' mm' : $value);
    }
}
uksort($inventoryFilterOptions['diameter'], static function (string $left, string $right): int {
    if ($left === $right) {
        return 0;
    }
    if ($left === '__empty__') {
        return 1;
    }
    if ($right === '__empty__') {
        return -1;
    }

    return (float) $left <=> (float) $right;
});
foreach (['size', 'material', 'coating', 'thread'] as $filterKey) {
    asort($inventoryFilterOptions[$filterKey], SORT_NATURAL | SORT_FLAG_CASE);
}
$inventoryFilters = [];
foreach ($inventoryFilterQueryNames as $filterKey => $queryName) {
    $requestedValue = isset($_GET[$queryName]) && is_string($_GET[$queryName])
        ? $_GET[$queryName]
        : '';
    $inventoryFilters[$filterKey] = array_key_exists($requestedValue, $inventoryFilterOptions[$filterKey])
        ? $requestedValue
        : '';
}
$inventoryActiveFilterCount = count(array_filter(
    $inventoryFilters,
    static fn(string $value): bool => $value !== ''
));
$filteredAwardedItems = array_values(array_filter(
    $completeCatalog,
    static function (array $entry) use ($productSearch, $inventoryFilters, $inventoryFilterFields, $formatDiameterFilter): bool {
        if ($productSearch !== '') {
            $found = search_no($productSearch) !== ''
                ? search_is_no($productSearch, (string) $entry['excel_no'])
                : stripos((string) $entry['search_text'], $productSearch) !== false;
            if (!$found) {
                return false;
            }
        }

        foreach ($inventoryFilterFields as $filterKey => $entryField) {
            $selectedValue = $inventoryFilters[$filterKey];
            if ($selectedValue === '') {
                continue;
            }

            $entryValue = $filterKey === 'diameter'
                ? $formatDiameterFilter($entry[$entryField])
                : trim((string) $entry[$entryField]);
            if ($selectedValue === '__empty__' ? $entryValue !== '' : $entryValue !== $selectedValue) {
                return false;
            }
        }

        return true;
    }
));
if ($productSearch !== '') {
    // The item with that list number comes first (sorting is stable, the rest keeps its order).
    usort($filteredAwardedItems, static fn(array $a, array $b): int =>
        search_is_no($productSearch, (string) $b['excel_no']) <=> search_is_no($productSearch, (string) $a['excel_no']));
}
$inventoryQueryParams = $productSearch !== '' ? ['product_search' => $productSearch] : [];
foreach ($inventoryFilterQueryNames as $filterKey => $queryName) {
    if ($inventoryFilters[$filterKey] !== '') {
        $inventoryQueryParams[$queryName] = $inventoryFilters[$filterKey];
    }
}
$inventoryTotal = count($filteredAwardedItems);
$inventoryPageSize = 10;
$inventoryPages = max(1, (int) ceil($inventoryTotal / $inventoryPageSize));
$inventoryPage = filter_var($_GET['inventory_page'] ?? 1, FILTER_VALIDATE_INT);
$inventoryPage = $inventoryPage === false ? 1 : max(1, min($inventoryPages, $inventoryPage));
$inventoryOffset = ($inventoryPage - 1) * $inventoryPageSize;
$inventoryStart = $inventoryTotal === 0 ? 0 : $inventoryOffset + 1;
$inventoryEnd = min($inventoryOffset + $inventoryPageSize, $inventoryTotal);
$visibleAwardedItems = array_slice($filteredAwardedItems, $inventoryOffset, $inventoryPageSize);

$transactionTotal = (int) db()->query('SELECT COUNT(*) FROM transactions')->fetchColumn();
$transactionPages = max(1, (int) ceil($transactionTotal / 10));
$transactionPage = filter_var($_GET['txn_page'] ?? 1, FILTER_VALIDATE_INT);
$transactionPage = $transactionPage === false ? 1 : max(1, min($transactionPages, $transactionPage));
$transactionOffset = ($transactionPage - 1) * 10;

$recent = db()->query(
    'SELECT t.*, p.sku, p.size_mm, p.length_mm, t.user_full_name AS full_name, t.user_username AS username
     FROM transactions t
     JOIN products p ON p.id = t.product_id
     ORDER BY t.id DESC
     LIMIT 10 OFFSET ' . $transactionOffset
)->fetchAll();

$low = array_slice($lowProducts, 0, 10);
require dirname(__DIR__) . '/views/layout.php';
require dirname(__DIR__) . '/views/dashboard/overview.php';
require dirname(__DIR__) . '/views/dashboard/issue.php';
require dirname(__DIR__) . '/views/dashboard/inventory.php';
require dirname(__DIR__) . '/views/dashboard/history.php';
require dirname(__DIR__) . '/views/dialogs.php';
require dirname(__DIR__) . '/views/scripts.php';
