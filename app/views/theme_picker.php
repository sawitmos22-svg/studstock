<?php if (!defined('APP_BOOTSTRAPPED')) { http_response_code(404); exit; } ?>
<?php
// Names must match the theme list in resources/css/app.css.
$themeGroups = [
    'ธีมของบริษัท' => ['studbolt'],
    'โทนสว่าง' => [
        'light', 'cupcake', 'bumblebee', 'emerald', 'corporate', 'retro', 'cyberpunk', 'valentine', 'garden',
        'lofi', 'pastel', 'fantasy', 'wireframe', 'cmyk', 'autumn', 'acid', 'lemonade', 'winter', 'nord',
        'caramellatte', 'silk',
    ],
    'โทนมืด' => [
        'dark', 'synthwave', 'halloween', 'forest', 'aqua', 'black', 'luxury', 'dracula', 'business', 'night',
        'coffee', 'dim', 'sunset', 'abyss',
    ],
];
$themeLabels = ['studbolt' => 'StudBolt', 'lofi' => 'Lo-Fi', 'cmyk' => 'CMYK', 'caramellatte' => 'Caramel Latte'];
?>
<dialog id="themePicker" class="modal modal-bottom sm:modal-middle" aria-labelledby="themePickerTitle">
    <div class="modal-box flex max-h-[85dvh] flex-col p-0 sm:max-w-3xl">
        <div class="flex items-start justify-between gap-3 border-b border-base-300 px-5 py-4">
            <div>
                <h2 id="themePickerTitle" class="text-lg font-bold">เลือกธีมสี</h2>
                <p class="text-sm text-base-content/70">แตะเพื่อเปลี่ยนทันที ระบบจำธีมไว้เฉพาะเครื่องนี้</p>
            </div>
            <form method="dialog"><button class="btn btn-ghost btn-square btn-sm" aria-label="ปิด"><?= $icon('close') ?></button></form>
        </div>
        <div class="grid gap-5 overflow-y-auto overscroll-contain px-5 pt-4 pb-[max(1.25rem,env(safe-area-inset-bottom))]">
            <?php foreach ($themeGroups as $groupLabel => $themes): ?>
                <section>
                    <h3 class="mb-2 text-sm font-semibold text-base-content/70"><?= h($groupLabel) ?></h3>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-4">
                        <?php foreach ($themes as $theme): ?>
                            <button type="button" class="theme-option" data-theme="<?= h($theme) ?>" data-set-theme="<?= h($theme) ?>" aria-pressed="false">
                                <span class="flex items-center justify-between gap-2">
                                    <b class="truncate text-sm font-semibold"><?= h($themeLabels[$theme] ?? ucfirst($theme)) ?></b>
                                    <?= $icon('circle-check', 'size-4 theme-option-check') ?>
                                </span>
                                <span class="flex gap-1" aria-hidden="true">
                                    <span class="h-4 flex-1 rounded-sm bg-primary"></span>
                                    <span class="h-4 flex-1 rounded-sm bg-secondary"></span>
                                    <span class="h-4 flex-1 rounded-sm bg-accent"></span>
                                    <span class="h-4 flex-1 rounded-sm bg-neutral"></span>
                                </span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    </div>
    <form method="dialog" class="modal-backdrop"><button aria-label="ปิด">ปิด</button></form>
</dialog>
