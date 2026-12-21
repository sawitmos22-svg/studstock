<?php if (!defined('APP_BOOTSTRAPPED')) { http_response_code(404); exit; } ?>
<!doctype html>
<html lang="th" data-theme="studbolt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="theme-color" content="#092b50">
    <title>StudBolt Stock | เข้าสู่ระบบ</title>
    <link rel="icon" type="image/png" href="<?= h(APP_PUBLIC_BASE) ?>assets/studbolt-logo.png">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap">
    <link rel="stylesheet" href="<?= h(APP_PUBLIC_BASE) ?>assets/vendor/fontawesome/css/all.min.css?v=7.3.1">
    <link rel="stylesheet" href="<?= h(APP_PUBLIC_BASE) ?>assets/app.css?v=<?= (int) filemtime(__DIR__ . '/../../public/assets/app.css') ?>">
</head>
<body class="min-h-dvh bg-secondary bg-[radial-gradient(circle_at_20%_0%,#1769e0_0,transparent_45%),radial-gradient(circle_at_100%_100%,#13a8c7_0,transparent_40%)]">
    <main class="flex min-h-dvh flex-col items-center justify-center px-4 py-10">
        <div class="mb-6 flex items-center gap-3 text-white">
            <img class="size-14 rounded-2xl bg-white object-contain p-1 shadow-lg" src="<?= h(APP_PUBLIC_BASE) ?>assets/studbolt-logo.png" alt="">
            <div class="leading-tight">
                <h1 class="text-2xl font-bold">StudBolt <span class="text-sky-300">Stock</span></h1>
                <p class="text-sm text-white/70">ระบบจัดการคลังสินค้า Stud Bolt</p>
            </div>
        </div>

        <div class="card w-full max-w-sm bg-base-100 shadow-2xl">
            <div class="card-body gap-4 p-6 sm:p-8">
                <div>
                    <h2 class="text-xl font-bold">เข้าสู่ระบบ</h2>
                    <p class="text-sm text-base-content/60">ใช้บัญชีของคุณเพื่อสแกน เบิก และรับเข้าสินค้า</p>
                </div>

                <?php if (!empty($error)): ?>
                    <div role="alert" class="alert alert-error alert-soft py-2.5 text-sm">
                        <span><?= h($error) ?></span>
                    </div>
                <?php endif; ?>

                <form method="post" class="grid gap-4">
                    <div class="grid gap-1.5">
                        <span class="text-sm font-semibold">ชื่อผู้ใช้</span>
                        <label class="input input-lg w-full"><i class="fa-solid fa-user opacity-40" aria-hidden="true"></i><input class="grow" name="username" autocomplete="username" autocapitalize="none" required placeholder="เช่น manager" autofocus aria-label="ชื่อผู้ใช้"></label>
                    </div>

                    <div class="grid gap-1.5">
                        <label class="text-sm font-semibold" for="loginPassword">รหัสผ่าน</label>
                        <label class="input input-lg w-full pr-1">
                            <i class="fa-solid fa-lock opacity-40" aria-hidden="true"></i>
                            <input type="password" id="loginPassword" name="password" autocomplete="current-password" required placeholder="••••••••" class="grow">
                            <button id="toggleLoginPassword" type="button" class="btn btn-ghost btn-sm" aria-label="แสดงรหัสผ่าน" aria-pressed="false"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                        </label>
                    </div>

                    <button name="login" value="1" class="btn btn-primary btn-lg btn-block mt-1"><i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> เข้าสู่ระบบ</button>
                </form>
            </div>
        </div>

        <p class="mt-6 text-xs text-white/50">KNT · StudBolt Stock</p>
    </main>
    <script nonce="<?= h(APP_CSP_NONCE) ?>">
        document.getElementById('toggleLoginPassword').addEventListener('click', (event) => {
            const button = event.currentTarget;
            const password = document.getElementById('loginPassword');
            const revealed = password.type === 'password';
            password.type = revealed ? 'text' : 'password';
            button.querySelector('i').className = revealed ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
            button.setAttribute('aria-label', revealed ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน');
            button.setAttribute('aria-pressed', String(revealed));
        });
    </script>
</body>
</html>
