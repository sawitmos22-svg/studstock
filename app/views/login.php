<?php if (!defined('APP_BOOTSTRAPPED')) { http_response_code(404); exit; } ?>
<?php $loginUsername = isset($username) && is_string($username) ? $username : ''; ?>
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
    <script src="<?= h(APP_PUBLIC_BASE) ?>assets/theme.js?v=<?= (int) filemtime(__DIR__ . '/../../public/assets/theme.js') ?>"></script>
</head>
<body class="page-login min-h-dvh bg-shell lg:bg-base-200">
    <main class="grid min-h-dvh grid-rows-[auto_1fr] lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] lg:grid-rows-1">

        <!-- Brand panel: compact header on mobile, full left half on desktop -->
        <section class="login-hero relative overflow-hidden bg-shell text-shell-content">
            <div class="login-hero-pattern pointer-events-none absolute inset-0" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -right-24 -top-24 size-72 rounded-full bg-primary/40 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-32 -left-20 hidden size-96 rounded-full bg-accent/25 blur-3xl lg:block" aria-hidden="true"></div>

            <div class="relative flex h-full flex-col px-6 pb-12 pt-[max(2.5rem,env(safe-area-inset-top))] lg:px-14 lg:py-12">
                <div class="flex items-center gap-3">
                    <img class="size-12 rounded-xl bg-white object-contain p-1 shadow-lg lg:size-14" src="<?= h(APP_PUBLIC_BASE) ?>assets/studbolt-logo.png" alt="KNT">
                    <div class="leading-tight">
                        <p class="text-lg font-bold lg:text-xl">StudBolt <span class="text-accent">Stock</span></p>
                        <p class="text-xs text-shell-content/60 lg:text-sm">ระบบจัดการคลังสินค้า Stud Bolt</p>
                    </div>
                </div>

                <div class="mt-8 lg:my-auto lg:max-w-md">
                    <h1 class="text-2xl font-bold leading-snug lg:text-4xl">ทุกชิ้นในคลัง<br class="hidden lg:block"> อยู่ในมือคุณ</h1>
                    <p class="mt-2 text-sm text-shell-content/70 lg:mt-4 lg:text-base">สแกน เบิก และรับเข้าสินค้าได้จากมือถือ ยอดคงเหลืออัปเดตทันที</p>

                    <ul class="mt-10 hidden gap-5 lg:grid">
                        <li class="flex items-start gap-4">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-shell-content/10 text-accent ring-1 ring-shell-content/15"><i class="fa-solid fa-qrcode text-lg" aria-hidden="true"></i></span>
                            <span><b class="block font-semibold">สแกน QR หาสินค้า</b><span class="text-sm text-shell-content/60">ส่องกล้องที่ฉลาก ระบบเปิดรายการให้ทันที</span></span>
                        </li>
                        <li class="flex items-start gap-4">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-shell-content/10 text-accent ring-1 ring-shell-content/15"><i class="fa-solid fa-arrow-right-arrow-left text-lg" aria-hidden="true"></i></span>
                            <span><b class="block font-semibold">เบิก รับเข้า ปรับยอด</b><span class="text-sm text-shell-content/60">จบในไม่กี่แตะ พร้อมเลขที่ใบงาน</span></span>
                        </li>
                        <li class="flex items-start gap-4">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-shell-content/10 text-accent ring-1 ring-shell-content/15"><i class="fa-solid fa-clipboard-check text-lg" aria-hidden="true"></i></span>
                            <span><b class="block font-semibold">ผู้จัดการอนุมัติคำขอ</b><span class="text-sm text-shell-content/60">ทุกการเคลื่อนไหวมีประวัติย้อนหลัง</span></span>
                        </li>
                    </ul>
                </div>

                <p class="mt-10 hidden text-xs text-shell-content/40 lg:block">© <?= date('Y') ?> KNT · StudBolt Stock</p>
            </div>
        </section>

        <!-- Form: white sheet over the header on mobile, right half on desktop -->
        <section class="relative z-10 -mt-6 flex flex-col rounded-t-[1.75rem] bg-base-100 px-6 pb-[max(2rem,env(safe-area-inset-bottom))] pt-8 lg:mt-0 lg:items-center lg:justify-center lg:rounded-none lg:bg-base-200 lg:p-12">
            <div class="w-full max-w-sm lg:rounded-2xl lg:bg-base-100 lg:p-10 lg:shadow-xl lg:ring-1 lg:ring-base-300/70">
                <div class="mb-6">
                    <p class="text-sm font-medium text-primary">ยินดีต้อนรับกลับมา</p>
                    <h2 class="mt-1 text-2xl font-bold text-heading">เข้าสู่ระบบ</h2>
                    <p class="mt-1 text-sm text-base-content/60">ใช้ชื่อผู้ใช้และรหัสผ่านที่ได้รับจากผู้จัดการ</p>
                </div>

                <?php if (!empty($error)): ?>
                    <div role="alert" class="alert alert-error alert-soft mb-5 py-3 text-sm">
                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                        <span><?= h($error) ?></span>
                    </div>
                <?php endif; ?>

                <form method="post" class="grid gap-5" id="loginForm">
                    <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token'] ?? '') ?>">
                    <div class="grid gap-1.5">
                        <label class="text-sm font-semibold" for="loginUsername">ชื่อผู้ใช้</label>
                        <label class="input input-lg w-full rounded-xl bg-base-200/60 focus-within:bg-base-100">
                            <i class="fa-solid fa-user text-base-content/40" aria-hidden="true"></i>
                            <input class="grow" id="loginUsername" name="username" value="<?= h($loginUsername) ?>" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" required placeholder="ชื่อผู้ใช้ของคุณ" <?= $loginUsername === '' ? 'autofocus' : '' ?>>
                        </label>
                    </div>

                    <div class="grid gap-1.5">
                        <label class="text-sm font-semibold" for="loginPassword">รหัสผ่าน</label>
                        <label class="input input-lg w-full rounded-xl bg-base-200/60 pr-1 focus-within:bg-base-100">
                            <i class="fa-solid fa-lock text-base-content/40" aria-hidden="true"></i>
                            <input type="password" id="loginPassword" name="password" autocomplete="current-password" required placeholder="รหัสผ่าน" class="grow" <?= $loginUsername !== '' ? 'autofocus' : '' ?>>
                            <button id="toggleLoginPassword" type="button" class="btn btn-ghost btn-sm btn-square" aria-label="แสดงรหัสผ่าน" aria-pressed="false"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                        </label>
                        <p id="capsLockHint" class="hidden items-center gap-1.5 text-xs font-medium text-warning" role="status"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> เปิด Caps Lock อยู่</p>
                    </div>

                    <label class="flex w-fit cursor-pointer items-center gap-2.5 text-sm">
                        <input type="checkbox" id="rememberUsername" class="checkbox checkbox-primary checkbox-sm">
                        <span>จำชื่อผู้ใช้บนเครื่องนี้</span>
                    </label>

                    <button id="loginSubmit" name="login" value="1" class="btn btn-primary btn-lg btn-block rounded-xl shadow-md shadow-primary/30">
                        <span class="loading loading-spinner loading-sm hidden" aria-hidden="true"></span>
                        <span data-label>เข้าสู่ระบบ</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>

                <div class="mt-6 flex items-start gap-2.5 rounded-xl bg-base-200/70 p-3.5 text-xs text-base-content/70">
                    <i class="fa-solid fa-circle-info mt-0.5 text-info" aria-hidden="true"></i>
                    <span>ลืมรหัสผ่านหรือยังไม่มีบัญชี ติดต่อผู้จัดการคลังสินค้าเพื่อขอรหัสใหม่</span>
                </div>
            </div>

            <p class="mt-auto pt-8 text-center text-xs text-base-content/40 lg:hidden">© <?= date('Y') ?> KNT · StudBolt Stock</p>
        </section>
    </main>
    <script nonce="<?= h(APP_CSP_NONCE) ?>">
        (() => {
            const form = document.getElementById('loginForm');
            const username = document.getElementById('loginUsername');
            const password = document.getElementById('loginPassword');
            const toggle = document.getElementById('toggleLoginPassword');
            const remember = document.getElementById('rememberUsername');
            const capsHint = document.getElementById('capsLockHint');
            const submit = document.getElementById('loginSubmit');
            const KEY = 'studbolt.rememberedUsername';

            let saved = null;
            try { saved = localStorage.getItem(KEY); } catch (e) {}
            if (saved !== null) {
                remember.checked = true;
                if (!username.value) {
                    username.value = saved;
                    password.focus();
                }
            }

            toggle.addEventListener('click', () => {
                const revealed = password.type === 'password';
                password.type = revealed ? 'text' : 'password';
                toggle.querySelector('i').className = revealed ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
                toggle.setAttribute('aria-label', revealed ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน');
                toggle.setAttribute('aria-pressed', String(revealed));
                password.focus();
            });

            const showCaps = (on) => {
                capsHint.classList.toggle('hidden', !on);
                capsHint.classList.toggle('flex', on);
            };
            const updateCaps = (event) => {
                if (typeof event.getModifierState === 'function') showCaps(event.getModifierState('CapsLock'));
            };
            password.addEventListener('keydown', updateCaps);
            password.addEventListener('keyup', updateCaps);
            password.addEventListener('blur', () => showCaps(false));

            form.addEventListener('submit', () => {
                try {
                    if (remember.checked) localStorage.setItem(KEY, username.value.trim());
                    else localStorage.removeItem(KEY);
                } catch (e) {}
                submit.querySelector('.loading').classList.remove('hidden');
                submit.querySelector('.fa-arrow-right').classList.add('hidden');
                submit.querySelector('[data-label]').textContent = 'กำลังเข้าสู่ระบบ…';
                // disable only after the browser has collected the form data (keeps name=login in the POST)
                setTimeout(() => { submit.disabled = true; }, 0);
            });

            // returning with the back button restores the page from cache: reset the button
            window.addEventListener('pageshow', (event) => {
                if (!event.persisted) return;
                submit.disabled = false;
                submit.querySelector('.loading').classList.add('hidden');
                submit.querySelector('.fa-arrow-right').classList.remove('hidden');
                submit.querySelector('[data-label]').textContent = 'เข้าสู่ระบบ';
            });
        })();
    </script>
</body>
</html>
