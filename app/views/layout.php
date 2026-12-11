<?php if (!defined('APP_BOOTSTRAPPED')) { http_response_code(404); exit; } ?>
<!doctype html>
<html lang="th" data-theme="corporate">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>StudBolt Stock</title>
    <link rel="icon" type="image/png" href="<?= h(APP_PUBLIC_BASE) ?>assets/studbolt-logo.png">
    <link rel="stylesheet" href="<?= h(APP_PUBLIC_BASE) ?>assets/framework.css?v=<?= (int) filemtime(__DIR__ . '/../../public/assets/framework.css') ?>">
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js" integrity="sha384-b5Ya4Bq3qCyz39m2ISh+4DxjAIljdeFwK/BsXLuj9gugaNwAcj/ia15fxNZL9Nlx" crossorigin="anonymous" defer></script>
    <?php if ($canViewStock): ?>
        <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js" integrity="sha384-3zSEDfvllQohrq0PHL1fOXJuC/jSOO34H46t6UQfobFOmxE5BpjjaIJY5F2/bMnU" crossorigin="anonymous" defer></script>
    <?php endif; ?>
    <link rel="stylesheet" href="<?= h(APP_PUBLIC_BASE) ?>assets/style.css?v=<?= (int) filemtime(__DIR__ . '/../../public/assets/style.css') ?>">
</head>
<body>
    <header class="navbar topbar">
        <div class="brand">
            <img class="topbar-brand-logo" src="<?= h(APP_PUBLIC_BASE) ?>assets/studbolt-logo.png" alt="">
            <div>
                <b>Stud Bolt <span class="brand-full">Stock Management System</span><span class="brand-short">Stock</span></b>
                <small>ระบบคลังสินค้า Stud Bolt&nbsp;&nbsp; | &nbsp;&nbsp;ควบคุมสต๊อก เบิกจ่าย ตรวจสอบได้</small>
            </div>
        </div>

        <nav class="top-navigation" aria-label="เมนูด่วน">
            <?php if ($canViewStock): ?>
                <a data-smooth-menu href="index.php#inventory">▦ <span><?= $manager ? 'จัดการสต๊อกทั้งหมด' : 'ดูสต๊อกสินค้า' ?></span></a>
            <?php endif; ?>
            <a data-smooth-menu href="index.php#issue">▣ <span>ระบบเบิกสินค้า</span></a>
            <a data-smooth-menu href="index.php#history">▤ <span><?= $manager ? 'ประวัติและส่งออก Excel' : 'ประวัติการทำรายการ' ?></span></a>
            <?php if ($canViewStock): ?>
                <a data-smooth-menu href="index.php#lowStock">⚠ <span>แจ้งเตือนสต๊อกต่ำ</span></a>
            <?php endif; ?>
        </nav>

        <div class="userbox">
            <span class="badge badge-primary role-pill"><?= $manager ? 'MANAGER' : ($stockStaff ? 'STOCK STAFF' : 'EMPLOYEE') ?></span>
            <span class="user-name"><?= h($u['full_name']) ?> (<?= h($u['username']) ?>)</span>
            <form class="logout-form" action="index.php" method="post">
                <input type="hidden" name="logout" value="1">
                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                <button class="btn btn-ghost btn-sm logout-link" type="submit">ออกจากระบบ ↗</button>
            </form>
        </div>
    </header>

    <div class="app <?= $manager ? 'manager-view' : ($stockStaff ? 'stock-staff-view' : 'employee-view') ?>">
        <aside class="sidebar">
            <div class="sidebar-brand">
                <!-- <div class="sidebar-brand-icon">⚙</div> -->
                <!-- <div><b>StudBolt</b><small>Warehouse System</small></div> -->
            </div>
            <div class="side-caption">เมนูหลัก</div>
            <ul class="menu sidebar-menu">
                <li><a class="<?= $page === 'dashboard' ? 'active' : '' ?>" href="index.php">⌂ &nbsp;หน้าหลัก<?= $manager ? ' (ผู้จัดการ)' : '' ?></a></li>
            <?php if ($canViewStock): ?>
                <li><a data-smooth-menu href="index.php#inventory">▤ &nbsp;สต๊อกสินค้า</a></li>
            <?php endif; ?>
            <?php if ($manager): ?>
                <li><a class="<?= $page === 'product_edit' ? 'active' : '' ?>" href="index.php?page=product_edit">✎ &nbsp;แก้ไขรายการสินค้า</a></li>
                <li><a class="<?= $page === 'qr_settings' ? 'active' : '' ?>" href="index.php?page=qr_settings">▦ &nbsp;ตั้งค่าฉลาก QR</a></li>
            <?php endif; ?>
                <li><a data-smooth-menu href="index.php#issue">▣ &nbsp;รับเข้า / เบิกออก</a></li>
                <li><a data-smooth-menu href="index.php#history">◷ &nbsp;ประวัติการทำรายการ</a></li>
            <?php if ($manager): ?>
                <li><a id="approvalNavLink" class="<?= $page === 'accounts' ? 'active' : '' ?>" href="index.php?page=accounts#stock-requests" aria-label="คำขออนุมัติ <?= number_format($pendingStockRequestCount) ?> รายการรอดำเนินการ"><span aria-hidden="true">♙</span> คำขออนุมัติ <span id="pendingStockRequestCount" class="badge badge-sm" aria-hidden="true"><?= number_format($pendingStockRequestCount) ?></span></a></li>
            <?php endif; ?>
            <?php if ($canViewStock): ?>
                <li><a data-smooth-menu href="index.php#lowStock">⚠ &nbsp;แจ้งเตือนสต๊อกต่ำ</a></li>
            <?php endif; ?>
            <?php if ($manager): ?>
                <li><a href="?export=products">⇩ &nbsp;ส่งออกสินค้าทั้งหมด CSV</a></li>
            <?php endif; ?>
            </ul>
            <div class="sidebar-account">
                <span class="account-avatar">♙</span>
                <span><b><?= h($u['full_name']) ?></b><small><?= h($u['username']) ?> · <?= $manager ? 'ผู้จัดการคลัง' : ($stockStaff ? 'พนักงานคลัง' : 'พนักงานเบิกสินค้า') ?></small></span>
            </div>
            <div class="sidebar-bottom"><span class="dot"></span> ฐานข้อมูลคลังสินค้าออนไลน์</div>
        </aside>

        <main class="content <?= $page === 'accounts' ? 'accounts-page' : ($page === 'product_edit' ? 'product-edit-page' : ($page === 'qr_settings' ? 'qr-settings-page' : '')) ?>">
