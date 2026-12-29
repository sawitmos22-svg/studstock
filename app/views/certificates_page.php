<?php if (!defined('APP_BOOTSTRAPPED')) { http_response_code(404); exit; } ?>
    <section class="page-head">
        <div>
            <p class="eyebrow">CERTIFICATES</p>
            <h1>ใบเซอร์ stud และ nut</h1>
            <p class="muted">เลือกไฟล์ใบเซอร์ทั้งเล่ม ระบบจะจับคู่ใบเซอร์ stud กับ nut ให้เอง แล้วแสดงให้ปริ้นเมื่อเลือกสินค้าที่จะเบิก</p>
        </div>
        <a class="btn btn-ghost" href="index.php#issue"><?= $icon('back') ?> ไปหน้าเบิกสินค้า</a>
    </section>

    <div class="grid gap-4">
        <section class="panel">
            <div class="panel-head"><div><h2>เพิ่มไฟล์ใบเซอร์</h2><p>ไฟล์ PDF จากผู้ผลิต เลือกได้หลายไฟล์พร้อมกัน</p></div></div>
            <input class="file-input w-full" id="certFiles" type="file" accept="application/pdf,.pdf" multiple aria-label="เลือกไฟล์ใบเซอร์ PDF">
            <div class="mt-3 grid gap-3" id="certPreview"></div>
            <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <span class="small-note" id="certMessage" role="status" aria-live="polite"></span>
                <button class="btn btn-primary" id="certSaveBtn" type="button" disabled>บันทึกใบเซอร์</button>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head"><div><h2>ใบเซอร์ในระบบ</h2><p>ปิดใช้งาน PO ที่ไม่ต้องการให้แสดงตอนเบิกได้ ไฟล์จะยังเก็บไว้</p></div></div>
            <?php if (!$certificateFiles): ?>
                <p class="muted">ยังไม่มีใบเซอร์</p>
            <?php else: ?>
                <div class="grid gap-2">
                    <?php foreach ($certificateFiles as $file): ?>
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-box border border-base-300 p-3">
                            <span>
                                <b class="block">PO <?= h($file['po_no']) ?></b>
                                <small class="text-xs text-base-content/60"><?= number_format((int) $file['items']) ?> รายการ · <?= number_format((int) $file['pairs']) ?> คู่ stud + nut · <?= h($file['uploaded_by']) ?> · <?= h($file['updated_at']) ?></small>
                            </span>
                            <span class="flex items-center gap-2">
                                <span class="badge <?= (int) $file['active'] === 1 ? 'badge-success' : '' ?>"><?= (int) $file['active'] === 1 ? 'ใช้งาน' : 'ปิดใช้งาน' ?></span>
                                <button class="btn btn-outline btn-sm" type="button" data-cert-po="<?= h($file['po_no']) ?>" data-cert-active="<?= (int) $file['active'] === 1 ? 0 : 1 ?>"><?= (int) $file['active'] === 1 ? 'ปิดใช้งาน' : 'เปิดใช้งาน' ?></button>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <?php $certAsset = static fn(string $path): string => h(APP_PUBLIC_BASE) . 'assets/' . $path . '?v=' . (int) filemtime(__DIR__ . '/../../public/assets/' . $path); ?>
    <script src="<?= $certAsset('vendor/pdfjs/pdf.min.js') ?>" defer></script>
    <script src="<?= $certAsset('vendor/pdf-lib/pdf-lib.min.js') ?>" defer></script>
    <script src="<?= $certAsset('cert-parser.js') ?>" defer></script>
    <script src="<?= $certAsset('cert-upload.js') ?>" defer data-csrf="<?= h($csrfToken) ?>" data-worker="<?= $certAsset('vendor/pdfjs/pdf.worker.min.js') ?>" id="certUploadScript"></script>
</main>
</div>
</div>
</body>
</html>
