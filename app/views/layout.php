<?php if (!defined('APP_BOOTSTRAPPED')) { http_response_code(404); exit; } ?>
<?php
$roleKey = $manager ? 'manager' : ($stockStaff ? 'stock-staff' : 'employee');
$roleLabel = $manager ? 'ผู้จัดการคลัง' : ($stockStaff ? 'พนักงานคลัง' : 'พนักงานเบิกสินค้า');
$roleBadge = $manager ? 'MANAGER' : ($stockStaff ? 'STOCK STAFF' : 'EMPLOYEE');
$userInitial = function_exists('mb_substr') ? mb_substr((string) $u['full_name'], 0, 1) : 'U';
$pageTitles = [
    'dashboard' => 'StudBolt Stock',
    'accounts' => 'บัญชีผู้ใช้และคำขออนุมัติ',
    'product_edit' => 'แก้ไขรายการสินค้า',
    'qr_settings' => 'ตั้งค่าฉลาก QR',
    'certificates' => 'ใบเซอร์ stud และ nut',
];
$icon = static function (string $name, string $class = 'size-5'): string {
    // Font Awesome Free 7 (solid), served from public/assets/vendor/fontawesome
    $names = [
        'home' => 'house',
        'box' => 'boxes-stacked',
        'scan' => 'qrcode',
        'camera' => 'camera',
        'history' => 'clock-rotate-left',
        'menu' => 'bars',
        'search' => 'magnifying-glass',
        'alert' => 'triangle-exclamation',
        'check' => 'clipboard-check',
        'edit' => 'pen-to-square',
        'qr' => 'qrcode',
        'tags' => 'tags',
        'users' => 'users',
        'download' => 'download',
        'upload' => 'upload',
        'logout' => 'right-from-bracket',
        'plus' => 'plus',
        'minus' => 'minus',
        'filter' => 'filter',
        'printer' => 'print',
        'back' => 'arrow-left',
        'next' => 'arrow-right',
        'down' => 'chevron-down',
        'close' => 'xmark',
        'refresh' => 'rotate',
        'trash' => 'trash-can',
        'gear' => 'gear',
        'theme' => 'palette',
        'export' => 'file-export',
        'warehouse' => 'warehouse',
    ];
    return '<i class="fa-solid fa-' . ($names[$name] ?? $name) . ' fa-icon ' . $class . '" aria-hidden="true"></i>';
};
?>
<!doctype html>
<html lang="th" data-theme="studbolt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="theme-color" content="#092b50">
    <title><?= h($pageTitles[$page] ?? 'StudBolt Stock') ?></title>
    <link rel="icon" type="image/png" href="<?= h(APP_PUBLIC_BASE) ?>assets/studbolt-logo.png">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap">
    <link rel="stylesheet" href="<?= h(APP_PUBLIC_BASE) ?>assets/vendor/fontawesome/css/all.min.css?v=7.3.1">
    <link rel="stylesheet" href="<?= h(APP_PUBLIC_BASE) ?>assets/app.css?v=<?= (int) filemtime(__DIR__ . '/../../public/assets/app.css') ?>">
    <script src="<?= h(APP_PUBLIC_BASE) ?>assets/theme.js?v=<?= (int) filemtime(__DIR__ . '/../../public/assets/theme.js') ?>"></script>
    <script src="<?= h(APP_PUBLIC_BASE) ?>assets/session-guard.js?v=<?= (int) filemtime(__DIR__ . '/../../public/assets/session-guard.js') ?>"></script>
    <script src="<?= h(APP_PUBLIC_BASE) ?>assets/vendor/jsqr/jsQR.js" integrity="sha384-b5Ya4Bq3qCyz39m2ISh+4DxjAIljdeFwK/BsXLuj9gugaNwAcj/ia15fxNZL9Nlx" defer></script>
    <?php if ($canViewStock): ?>
        <script src="<?= h(APP_PUBLIC_BASE) ?>assets/vendor/qrcodejs/qrcode.min.js" integrity="sha384-3zSEDfvllQohrq0PHL1fOXJuC/jSOO34H46t6UQfobFOmxE5BpjjaIJY5F2/bMnU" defer></script>
    <?php endif; ?>
    <script src="<?= h(APP_PUBLIC_BASE) ?>assets/app.js?v=<?= (int) filemtime(__DIR__ . '/../../public/assets/app.js') ?>" defer></script>
    <?php if ($page === 'dashboard' && $canViewStock): ?>
        <script src="<?= h(APP_PUBLIC_BASE) ?>assets/cert-issue.js?v=<?= (int) filemtime(__DIR__ . '/../../public/assets/cert-issue.js') ?>" defer></script>
    <?php endif; ?>
</head>
<body class="min-h-dvh bg-base-200 text-base-content page-<?= h($page) ?> role-<?= $roleKey ?> <?= $manager ? 'manager-view' : ($stockStaff ? 'stock-staff-view' : 'employee-view') ?>" data-page="<?= h($page) ?>" data-default-tab="<?= $canViewStock ? 'home' : 'issue' ?>">
<?php require __DIR__ . '/theme_picker.php'; ?>
<div class="drawer lg:drawer-open">
    <input id="appDrawer" type="checkbox" class="drawer-toggle" aria-label="เปิดหรือปิดเมนู">

    <div class="drawer-side z-50">
        <label for="appDrawer" class="drawer-overlay" aria-label="ปิดเมนู"></label>
        <aside class="flex min-h-full w-72 flex-col bg-shell text-shell-content">
            <a href="index.php" class="flex items-center gap-3 px-5 pt-5 pb-4">
                <img class="size-11 rounded-xl bg-white object-contain p-0.5" src="<?= h(APP_PUBLIC_BASE) ?>assets/studbolt-logo.png" alt="">
                <span class="leading-tight">
                    <b class="block text-lg">StudBolt <span class="text-shell-accent">Stock</span></b>
                    <small class="text-xs text-shell-content/60">ระบบคลังสินค้า Stud Bolt</small>
                </span>
            </a>

            <div class="mx-4 mb-3 flex items-center gap-3 rounded-box bg-shell-content/10 p-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-primary font-semibold text-primary-content"><?= h($userInitial) ?></span>
                <span class="min-w-0 leading-tight">
                    <b class="block truncate"><?= h($u['full_name']) ?></b>
                    <small class="text-xs text-shell-content/60"><?= h($u['username']) ?> · <?= h($roleLabel) ?></small>
                </span>
            </div>

            <ul class="menu w-full flex-1 gap-0.5 px-3 text-[15px] [&_a]:py-2.5" id="appMenu">
                <li class="menu-title text-xs text-shell-content/45">งานประจำวัน</li>
                <?php if ($canViewStock): ?>
                    <li><a href="index.php#home" data-nav-tab="home"><?= $icon('home') ?> หน้าหลัก</a></li>
                <?php endif; ?>
                <li><a href="index.php#issue" data-nav-tab="issue"><?= $icon('scan') ?> <?= $canViewStock ? 'สแกน / รับเข้า–เบิกออก' : 'สแกน / เบิกสินค้า' ?></a></li>
                <?php if ($canViewStock): ?>
                    <li><a href="index.php#inventory" data-nav-tab="inventory"><?= $icon('box') ?> สต๊อกสินค้า</a></li>
                    <li><a href="index.php#lowStock" data-nav-tab="lowStock"><?= $icon('alert') ?> สินค้าใกล้หมด</a></li>
                <?php endif; ?>
                <li><a href="index.php#history" data-nav-tab="history"><?= $icon('history') ?> ประวัติรับเข้า–เบิกออก</a></li>
                <?php if ($manager): ?>
                    <li class="menu-title mt-3 text-xs text-shell-content/45">ผู้จัดการ</li>
                    <li>
                        <a id="approvalNavLink" class="<?= $page === 'accounts' ? 'menu-active' : '' ?>" href="index.php?page=accounts#stock-requests" aria-label="คำขออนุมัติ <?= number_format($pendingStockRequestCount) ?> รายการรอดำเนินการ">
                            <?= $icon('check') ?> คำขออนุมัติ
                            <span id="pendingStockRequestCount" class="badge badge-sm badge-warning ml-auto" aria-hidden="true"><?= number_format($pendingStockRequestCount) ?></span>
                        </a>
                    </li>
                    <li><a href="index.php?page=accounts#accounts"><?= $icon('users') ?> บัญชีผู้ใช้และประวัติ</a></li>
                    <li><a class="<?= $page === 'product_edit' ? 'menu-active' : '' ?>" href="index.php?page=product_edit"><?= $icon('edit') ?> แก้ไขรายการสินค้า</a></li>
                    <li><a class="<?= $page === 'qr_settings' ? 'menu-active' : '' ?>" href="index.php?page=qr_settings"><?= $icon('tags') ?> ตั้งค่าฉลาก QR</a></li>
                    <li><a class="<?= $page === 'certificates' ? 'menu-active' : '' ?>" href="index.php?page=certificates"><?= $icon('certificate') ?> ใบเซอร์ stud และ nut</a></li>
                    <li><a href="?export=products"><?= $icon('download') ?> ส่งออกสินค้าทั้งหมด (CSV)</a></li>
                <?php endif; ?>
            </ul>

            <button class="btn mx-4 justify-between border-shell-content/20 bg-transparent text-shell-content shadow-none hover:bg-shell-content/10" type="button" data-open-theme-picker>
                <span class="flex items-center gap-2"><?= $icon('theme') ?> ธีมสี</span>
                <span class="text-xs font-normal text-shell-content/60" data-theme-current>StudBolt</span>
            </button>
            <form class="p-4 pb-[calc(1rem+env(safe-area-inset-bottom))]" action="index.php" method="post">
                <input type="hidden" name="logout" value="1">
                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                <button class="btn btn-block border-shell-content/20 bg-shell-content/10 text-shell-content shadow-none hover:bg-shell-content/20" type="submit"><?= $icon('logout') ?> ออกจากระบบ</button>
            </form>
        </aside>
    </div>

    <div class="drawer-content flex min-h-dvh min-w-0 flex-col">
        <header class="navbar sticky top-0 z-30 min-h-14 gap-2 bg-shell px-3 pt-[env(safe-area-inset-top)] text-shell-content shadow-md lg:min-h-16 lg:border-b lg:border-base-300 lg:bg-base-100 lg:px-8 lg:text-base-content lg:shadow-none">
            <a href="index.php" class="flex min-w-0 flex-1 items-center gap-2 lg:hidden">
                <img class="size-9 rounded-lg bg-white object-contain p-0.5" src="<?= h(APP_PUBLIC_BASE) ?>assets/studbolt-logo.png" alt="">
                <b class="truncate text-base">StudBolt <span class="text-shell-accent">Stock</span></b>
            </a>
            <div class="hidden min-w-0 flex-1 lg:block">
                <b class="text-lg"><?= h($pageTitles[$page] ?? 'StudBolt Stock') ?></b>
            </div>
            <span class="hidden text-sm text-base-content/60 lg:inline"><?= h($u['full_name']) ?></span>
            <span class="badge badge-sm border-shell-content/25 bg-shell-content/10 font-semibold tracking-wide text-shell-content lg:border-primary/20 lg:bg-primary/10 lg:text-primary"><?= $roleBadge ?></span>
            <button class="btn btn-ghost btn-square btn-sm text-inherit lg:btn-md" type="button" data-open-theme-picker aria-label="เลือกธีมสี" title="เลือกธีมสี"><?= $icon('theme') ?></button>
        </header>

        <nav class="dock dock-md z-40 border-t border-base-300 bg-base-100/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-6px_20px_rgb(9_43_80/0.08)] backdrop-blur lg:hidden" aria-label="เมนูหลัก">
            <?php if ($canViewStock): ?>
                <a href="index.php#home" data-nav-tab="home"><?= $icon('home', 'size-6') ?><span class="dock-label">หน้าหลัก</span></a>
                <a href="index.php#inventory" data-nav-tab="inventory"><?= $icon('box', 'size-6') ?><span class="dock-label">สต๊อก</span></a>
            <?php else: ?>
                <a href="index.php#issue" data-nav-tab="issue" data-nav-search><?= $icon('search', 'size-6') ?><span class="dock-label">ค้นหา</span></a>
            <?php endif; ?>
            <a href="index.php#issue" data-nav-tab="issue" data-nav-scan class="dock-scan">
                <span class="-mt-7 grid size-14 place-items-center rounded-full border-4 border-base-100 bg-primary text-primary-content shadow-lg shadow-primary/30"><?= $icon('scan', 'size-7') ?></span>
                <span class="dock-label font-semibold">สแกน</span>
            </a>
            <a href="index.php#history" data-nav-tab="history"><?= $icon('history', 'size-6') ?><span class="dock-label">ประวัติ</span></a>
            <label for="appDrawer" class="relative cursor-pointer">
                <?= $icon('menu', 'size-6') ?><span class="dock-label">เมนู</span>
                <?php if ($manager && $pendingStockRequestCount > 0): ?>
                    <span class="badge badge-error badge-xs absolute top-1 left-1/2 ml-2 h-4 min-w-4 px-1 text-[10px] font-bold"><?= number_format($pendingStockRequestCount) ?></span>
                <?php endif; ?>
            </label>
        </nav>

        <main class="content mx-auto w-full max-w-7xl flex-1 px-3 pt-4 pb-[calc(6rem+env(safe-area-inset-bottom))] sm:px-5 lg:px-8 lg:pt-6 lg:pb-10" id="appMain">
