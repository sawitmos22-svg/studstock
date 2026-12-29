<?php if (!defined('APP_BOOTSTRAPPED')) { http_response_code(404); exit; } ?>
<?php if ($canViewStock): ?>
        <dialog id="inventoryFilterDialog" class="modal modal-bottom sm:modal-middle">
            <form class="modal-box inventory-filter-box max-h-[92dvh] w-full max-w-2xl" method="get" action="index.php#inventory">
                <div class="panel-head">
                    <div>
                        <h2>ตัวกรองสินค้า</h2>
                        <p>เลือกจากข้อมูลสินค้าที่มีอยู่ในระบบ</p>
                    </div>
                    <button class="btn btn-ghost btn-sm" id="closeInventoryFilterDialog" type="button" aria-label="ปิดหน้าต่าง"><i class="fa-solid fa-xmark text-lg" aria-hidden="true"></i></button>
                </div>
                <?php if ($productSearch !== ''): ?>
                    <input type="hidden" name="product_search" value="<?= h($productSearch) ?>">
                <?php endif; ?>
                <div class="inventory-filter-grid grid gap-3 sm:grid-cols-2">
                    <?php
                    $inventoryFilterLabels = [
                        'size' => 'Size',
                        'diameter' => 'Diameter',
                        'material' => 'Stud Material',
                        'coating' => 'Coating',
                        'thread' => 'Thread',
                    ];
                    ?>
                    <?php foreach ($inventoryFilterQueryNames as $filterKey => $queryName): ?>
                        <div>
                            <label class="field-label" for="inventoryFilter<?= h(ucfirst($filterKey)) ?>"><?= h($inventoryFilterLabels[$filterKey]) ?></label>
                            <select class="select w-full" id="inventoryFilter<?= h(ucfirst($filterKey)) ?>" name="<?= h($queryName) ?>">
                                <option value="">ทั้งหมด</option>
                                <?php foreach ($inventoryFilterOptions[$filterKey] as $optionValue => $optionLabel): ?>
                                    <option value="<?= h((string) $optionValue) ?>" <?= $inventoryFilters[$filterKey] === (string) $optionValue ? 'selected' : '' ?>><?= h($optionLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="inventory-filter-actions modal-action">
                    <a class="btn btn-ghost" href="index.php<?= $productSearch !== '' ? '?product_search=' . rawurlencode($productSearch) : '' ?>#inventory">ล้างตัวกรอง</a>
                    <button class="btn btn-primary" type="submit"><i class="fa-solid fa-filter" aria-hidden="true"></i> ใช้ตัวกรอง</button>
                </div>
            </form>
            <form method="dialog" class="modal-backdrop"><button aria-label="ปิด">ปิด</button></form>
        </dialog>
<?php endif; ?>
<?php if ($manager): ?>
        <dialog id="qrPrintOptionsDialog" class="modal modal-bottom sm:modal-middle">
            <form id="qrPrintOptionsForm" class="modal-box inventory-filter-box qr-print-options-box max-h-[92dvh] w-full max-w-2xl">
                <div class="panel-head">
                    <div>
                        <h2>เลือกตัวเลือกพิมพ์ QR</h2>
                        <p id="qrPrintOptionsCount">เลือก QR ไว้ 0 รายการ</p>
                    </div>
                    <button class="btn btn-ghost btn-sm" id="closeQrPrintOptionsDialog" type="button" aria-label="ปิดหน้าต่าง"><i class="fa-solid fa-xmark text-lg" aria-hidden="true"></i></button>
                </div>
                <div class="inventory-filter-grid grid gap-3 sm:grid-cols-2">
                    <fieldset class="qr-print-fields fieldset rounded-box border border-base-300 p-3 sm:col-span-2">
                        <legend class="fieldset-legend">กรองรายการที่จะพิมพ์</legend>
                        <div class="inventory-filter-grid grid gap-3 sm:grid-cols-2">
                            <?php foreach ($inventoryFilterQueryNames as $filterKey => $queryName): ?>
                                <div>
                                    <label class="field-label" for="qrPrintFilter<?= h(ucfirst($filterKey)) ?>"><?= h($inventoryFilterLabels[$filterKey]) ?></label>
                                    <select class="select w-full" id="qrPrintFilter<?= h(ucfirst($filterKey)) ?>" name="qr_filter_<?= h($filterKey) ?>">
                                        <option value="">ทั้งหมด</option>
                                        <?php foreach ($inventoryFilterOptions[$filterKey] as $optionValue => $optionLabel): ?>
                                            <option value="<?= h((string) $optionValue) ?>"><?= h($optionLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                    <div>
                        <label class="field-label" for="qrPrintLabelSize">ขนาดฉลาก</label>
                        <select class="select w-full" id="qrPrintLabelSize" name="label_size">
                            <?php foreach (['50x30' => '50 × 30 mm', '60x40' => '60 × 40 mm', '70x50' => '70 × 50 mm'] as $labelSize => $labelText): ?>
                                <option value="<?= h($labelSize) ?>" <?= $qrLabelSettings['label_size'] === $labelSize ? 'selected' : '' ?>><?= h($labelText) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="field-label" for="qrPrintCodeSize">ขนาด QR Code</label>
                        <select class="select w-full" id="qrPrintCodeSize" name="qr_size_mm">
                            <?php foreach ([20, 25, 30, 35, 40] as $qrSize): ?>
                                <option value="<?= $qrSize ?>" <?= $qrLabelSettings['qr_size_mm'] === $qrSize ? 'selected' : '' ?>><?= $qrSize ?> mm</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="field-label" for="qrPrintLayout">การจัดวางฉลาก</label>
                        <select class="select w-full" id="qrPrintLayout" name="layout">
                            <option value="horizontal" <?= $qrLabelSettings['layout'] === 'horizontal' ? 'selected' : '' ?>>แนวนอน · ข้อมูลซ้าย QR ขวา</option>
                            <option value="vertical" <?= $qrLabelSettings['layout'] === 'vertical' ? 'selected' : '' ?>>แนวตั้ง · ข้อมูลด้านบน QR ด้านล่าง</option>
                        </select>
                    </div>
                    <div>
                        <label class="field-label" for="qrPrintPaperSize">ขนาดกระดาษ</label>
                        <select class="select w-full" id="qrPrintPaperSize" name="paper_size">
                            <?php foreach (['A4' => 'A4 · แนวตั้ง', 'A4-landscape' => 'A4 · แนวนอน', 'A5' => 'A5 · แนวตั้ง', 'Letter' => 'Letter · แนวตั้ง'] as $paperSize => $paperText): ?>
                                <option value="<?= h($paperSize) ?>" <?= $qrLabelSettings['paper_size'] === $paperSize ? 'selected' : '' ?>><?= h($paperText) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <fieldset class="qr-print-fields fieldset rounded-box border border-base-300 p-3 sm:col-span-2">
                        <legend class="fieldset-legend">ข้อมูลสินค้าที่แสดงบนฉลาก</legend>
                        <?php
                        $qrPrintFieldLabels = qrLabelFieldOptions();
                        $qrPrintFieldOrder = array_merge(
                            $qrLabelSettings['fields'],
                            array_values(array_diff(array_keys($qrPrintFieldLabels), $qrLabelSettings['fields']))
                        );
                        ?>
                        <div class="qr-print-field-grid grid grid-cols-2 gap-2">
                            <?php foreach ($qrPrintFieldOrder as $fieldKey): ?>
                                <label class="qr-print-field-option flex cursor-pointer items-center gap-2 text-sm">
                                    <input class="checkbox checkbox-sm checkbox-primary" type="checkbox" name="fields" value="<?= h($fieldKey) ?>" <?= in_array($fieldKey, $qrLabelSettings['fields'], true) ? 'checked' : '' ?>>
                                    <span><?= h($qrPrintFieldLabels[$fieldKey]) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                    <label class="qr-print-logo-option flex cursor-pointer items-center gap-2 text-sm sm:col-span-2">
                        <input class="checkbox checkbox-sm checkbox-primary" type="checkbox" name="show_logo" <?= $qrLabelSettings['show_logo'] ? 'checked' : '' ?>>
                        <span>แสดงโลโก้ StudBolt บนฉลาก</span>
                    </label>
                </div>
                <div class="inventory-filter-actions modal-action">
                    <button class="btn btn-ghost" id="cancelQrPrintOptionsBtn" type="button">ยกเลิก</button>
                    <button class="btn btn-primary" type="submit"><i class="fa-solid fa-eye" aria-hidden="true"></i> สร้างตัวอย่างฉลาก</button>
                </div>
            </form>
            <form method="dialog" class="modal-backdrop"><button aria-label="ปิด">ปิด</button></form>
        </dialog>

        <?php if ($manager): ?>
        <dialog id="minStockDialog" class="modal modal-bottom sm:modal-middle" aria-labelledby="minStockTitle">
            <form id="minStockForm" class="modal-box w-full max-w-md">
                <div class="panel-head">
                    <div>
                        <h2 id="minStockTitle"><i class="fa-solid fa-bell mr-1 text-warning" aria-hidden="true"></i> ตั้งจุดเตือน</h2>
                        <p>ระบบจะเตือน "ใกล้หมด" เมื่อคงเหลือเท่ากับหรือต่ำกว่าจุดนี้</p>
                    </div>
                    <button class="btn btn-ghost btn-sm" id="closeMinStockDialog" type="button" aria-label="ปิดหน้าต่าง"><i class="fa-solid fa-xmark text-lg" aria-hidden="true"></i></button>
                </div>

                <div class="my-3 rounded-box border border-base-300 bg-base-200/50 p-3">
                    <b class="sku-no block text-heading" id="minStockSku"></b>
                    <span class="block font-semibold" id="minStockSize"></span>
                    <small class="block text-base-content/60" id="minStockMaterial"></small>
                    <div class="mt-2 flex items-center justify-between text-sm">
                        <span class="text-base-content/70">คงเหลือตอนนี้</span>
                        <b class="tabular-nums" id="minStockQty"></b>
                    </div>
                </div>

                <label class="mb-1 block text-sm font-semibold" for="minStockInput">จุดเตือน (<span id="minStockUnit"></span>)</label>
                <div class="join w-full">
                    <button class="btn join-item" type="button" data-min-step="-1" aria-label="ลดจุดเตือน"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
                    <input id="minStockInput" class="input join-item w-full text-center text-lg tabular-nums" name="min_qty" type="number" min="0" step="1" inputmode="numeric" required>
                    <button class="btn join-item" type="button" data-min-step="1" aria-label="เพิ่มจุดเตือน"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
                </div>
                <div class="mt-2 flex flex-wrap gap-1.5" id="minStockPresets" aria-label="ค่าที่ใช้บ่อย">
                    <?php foreach ([0, 10, 20, 50, 100, 200, 500] as $preset): ?>
                        <button class="btn btn-xs btn-outline" type="button" data-min-preset="<?= $preset ?>"><?= $preset === 0 ? 'ไม่เตือน' : number_format($preset) ?></button>
                    <?php endforeach; ?>
                </div>

                <div class="mt-3 flex items-center gap-2 text-sm" role="status" aria-live="polite">
                    <span class="text-base-content/70">สถานะหลังบันทึก</span>
                    <span class="badge" id="minStockPreview"></span>
                </div>
                <div id="minStockMsg" class="mt-2 text-sm text-error empty:hidden" role="alert"></div>

                <div class="modal-action mt-4">
                    <button class="btn btn-ghost" type="button" id="cancelMinStock">ยกเลิก</button>
                    <button class="btn btn-primary" type="submit" id="saveMinStock"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> บันทึกจุดเตือน</button>
                </div>
            </form>
            <form method="dialog" class="modal-backdrop"><button aria-label="ปิด">ปิด</button></form>
        </dialog>
        <?php endif; ?>

        <dialog id="clearStockDialog" class="modal modal-bottom sm:modal-middle">
            <form id="clearStockForm" class="modal-box w-full max-w-lg">
                <div class="panel-head">
                    <div>
                        <h2>เคลียร์สต๊อกทั้งหมด</h2>
                        <p>ยืนยันการปรับยอดคงเหลือสินค้าเป็น 0</p>
                    </div>
                    <button class="btn btn-ghost btn-sm" id="closeClearStockDialog" type="button" aria-label="ปิดหน้าต่าง"><i class="fa-solid fa-xmark text-lg" aria-hidden="true"></i></button>
                </div>

                <div class="stock-clear-warning alert alert-warning alert-soft my-3 grid gap-1 text-sm">
                    <strong>การดำเนินการนี้มีผลกับยอดคงเหลือของสินค้าทุก SKU</strong>
                    <p>ระบบจะไม่ลบรายการสินค้าและไม่ลบประวัติเดิม โดยจะบันทึกประวัติปรับยอดสำหรับสินค้าที่มียอดคงเหลือ</p>
                </div>
                <label class="stock-clear-confirm my-2 flex cursor-pointer items-start gap-2 text-sm">
                    <input id="confirmClearStock" class="checkbox checkbox-error" type="checkbox" required>
                    <span>ฉันยืนยันให้ปรับยอดคงเหลือสินค้าทั้งหมดเป็น 0</span>
                </label>
                <button class="btn btn-error btn-block mt-2" id="confirmClearStockBtn" type="submit" disabled>ยืนยันเคลียร์สต๊อก</button>
                <div id="clearStockMsg" class="mt-2 text-sm empty:hidden" role="status" aria-live="polite"></div>
            </form>
            <form method="dialog" class="modal-backdrop"><button aria-label="ปิด">ปิด</button></form>
        </dialog>

        <dialog id="importDialog" class="modal modal-bottom sm:modal-middle">
            <form id="importForm" class="modal-box grid w-full max-w-xl gap-3">
                <div class="panel-head">
                    <div>
                        <h2>นำเข้า / ซิงก์รายการสินค้า Excel</h2>
                        <p>รองรับไฟล์ .csv และ .xlsx สูงสุด 5 MB (ไม่เกิน 10,000 รายการ)</p>
                    </div>
                    <button class="btn btn-ghost btn-sm" id="closeImportDialog" type="button" aria-label="ปิดหน้าต่าง"><i class="fa-solid fa-xmark text-lg" aria-hidden="true"></i></button>
                </div>

                <p class="muted text-sm">รองรับไฟล์ Master Awarded items (ชีตแรก) หรือเทมเพลต sku, size_mm, diameter_mm, length_mm, grade, standard_name, description, qty, min_qty, location_code</p>
                <p class="muted text-sm">สินค้าใหม่เริ่มที่คงเหลือ 0 และจุดเตือน 0 เพื่อไม่เดาจำนวนสต๊อกจากยอด PO; ตั้งยอดและจุดเตือนหลังตรวจนับได้ในตาราง · แถวที่ไม่มี Part Number/JDE จะแสดงในตาราง Excel แต่ยังไม่สร้าง SKU</p>
                <label class="stock-clear-confirm my-2 flex cursor-pointer items-start gap-2 text-sm">
                    <input class="checkbox checkbox-primary" type="checkbox" name="replace_catalog" value="1">
                    <span>ซิงก์กับ Excel: ซ่อนสินค้าเดิมที่ไม่อยู่ในไฟล์ (ไม่ลบยอดหรือประวัติ)</span>
                </label>
                <p class="muted text-sm">ถ้า SKU เดิมมีอยู่ ระบบจะอัปเดตรายละเอียดแต่คงยอดสต๊อกและจุดเตือนไว้</p>
                <label class="field-label mb-0" for="importFile">เลือกไฟล์</label>
                <input class="file-input w-full" id="importFile" name="file" type="file" accept=".csv,.xlsx" required>
                <button class="btn btn-primary btn-block" type="submit"><i class="fa-solid fa-file-import" aria-hidden="true"></i> ตรวจสอบและนำเข้า</button>
                <div id="importMsg" class="text-sm empty:hidden" role="status"></div>
            </form>
            <form method="dialog" class="modal-backdrop"><button aria-label="ปิด">ปิด</button></form>
        </dialog>

        <script src="<?= h(APP_PUBLIC_BASE) ?>assets/po-import.js?v=<?= (int) filemtime(__DIR__ . '/../../public/assets/po-import.js') ?>" defer></script>
        <dialog id="importPoDialog" class="modal modal-bottom sm:modal-middle" aria-labelledby="importPoTitle">
            <form id="importPoForm" class="modal-box grid max-h-[92dvh] w-full max-w-xl gap-3 overflow-y-auto">
                <div class="panel-head">
                    <div>
                        <h2 id="importPoTitle">นำเข้าจำนวนตาม PO</h2>
                        <p>แต่ละ PO จะเป็นประวัติรับเข้าคนละบรรทัด รายละเอียดสินค้าเดิมไม่เปลี่ยน</p>
                    </div>
                    <button class="btn btn-ghost btn-sm" id="closeImportPoDialog" type="button" aria-label="ปิดหน้าต่าง"><i class="fa-solid fa-xmark text-lg" aria-hidden="true"></i></button>
                </div>
                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                <label class="field-label mb-0" for="importPoFile">ไฟล์ Master ที่หัวคอลัมน์จำนวนมีเลข PO (.xlsx หรือ .csv)</label>
                <input class="file-input w-full" id="importPoFile" name="file" type="file" accept=".csv,.xlsx" required>
                <div id="importPoPreview" class="grid gap-2 text-sm empty:hidden" aria-live="polite"></div>
                <label class="flex cursor-pointer items-start gap-2 text-sm" id="importPoRestartRow" hidden>
                    <input class="checkbox checkbox-sm checkbox-primary" id="importPoRestart" type="checkbox">
                    <span id="importPoRestartText"></span>
                </label>
                <button class="btn btn-primary btn-block" id="importPoSubmit" type="submit">ตรวจสอบไฟล์</button>
                <div id="importPoMsg" class="text-sm empty:hidden" role="status"></div>
            </form>
            <form method="dialog" class="modal-backdrop"><button aria-label="ปิด">ปิด</button></form>
        </dialog>

        <dialog id="productDialog" class="modal modal-bottom sm:modal-middle">
            <form id="productForm" class="modal-box max-h-[92dvh] w-full max-w-3xl" method="dialog">
                <div class="panel-head">
                    <div>
                        <h2>เพิ่มสินค้า Stud Bolt</h2>
                        <p>แยก Part Number/JDE, Short Description และตำแหน่งคลังออกจากรายละเอียดต้นฉบับ</p>
                    </div>
                    <button class="btn btn-ghost btn-sm" id="closeProductDialog" type="button" aria-label="ปิดหน้าต่าง"><i class="fa-solid fa-xmark text-lg" aria-hidden="true"></i></button>
                </div>

                <div class="form-grid grid gap-3 sm:grid-cols-2">
                    <p class="product-form-section mt-2 text-sm font-semibold text-primary sm:col-span-2">ข้อมูลสินค้า — อิงตามคอลัมน์ในตาราง Master</p>
                    <div>
                        <label class="field-label">Lot Name (Master)</label>
                        <input class="input w-full" name="location_code" placeholder="4. STUD BOLT">
                    </div>
                    <div>
                        <label class="field-label">ตำแหน่งคลัง</label>
                        <input class="input w-full" name="shelf_location" placeholder="A-01-02">
                    </div>
                    <div>
                        <label class="field-label">รายละเอียดต้นฉบับ</label>
                        <input class="input w-full" name="description" placeholder="รายละเอียดสินค้า">
                    </div>
                    <div>
                        <label class="field-label">Short Description</label>
                        <input class="input w-full" name="short_description" placeholder="Size | Material | Coating | Thread | Nut & Washer">
                    </div>
                    <div>
                        <label class="field-label">Part Number (SKU) *</label>
                        <input class="input w-full" name="sku" required placeholder="1000020294">
                    </div>
                    <div>
                        <label class="field-label">JDE</label>
                        <input class="input w-full" name="jde" placeholder="48949">
                    </div>
                    <div>
                        <label class="field-label">SIZE *</label>
                        <input class="input w-full" name="size_mm" required placeholder="DIA 3/4 IN X 5-1/2 IN LG">
                        <small class="muted">บันทึกตามคอลัมน์ SIZE ใน Master (อาจเป็นหน่วย IN); ช่อง mm อยู่ด้านล่าง</small>
                    </div>
                    <div>
                        <label class="field-label">Thread</label>
                        <input class="input w-full" name="standard_name" placeholder="DIN 976">
                    </div>
                    <div>
                        <label class="field-label">Stud Material *</label>
                        <input class="input w-full" name="grade" required placeholder="A4-70">
                    </div>
                    <div>
                        <label class="field-label">Coating</label>
                        <input class="input w-full" name="coating" placeholder="PTFE Coated">
                    </div>
                    <p class="product-form-section mt-2 text-sm font-semibold text-primary sm:col-span-2">ข้อมูลสต๊อกระบบ — แยกจากคอลัมน์ยอด PO ใน Excel</p>
                    <div>
                        <label class="field-label">เส้นผ่านศูนย์กลาง (mm)</label>
                        <input class="input w-full" name="diameter_mm" type="number" min="0" max="999999.99" step="0.0001">
                    </div>
                    <div>
                        <label class="field-label">ความยาว (mm) *</label>
                        <input class="input w-full" name="length_mm" type="number" min="0.0001" max="999999.99" step="0.0001" required>
                    </div>
                    <div>
                        <label class="field-label">จำนวนตั้งต้นในสต๊อกระบบ (ชิ้น)</label>
                        <input class="input w-full" name="qty" type="number" min="0" value="0">
                    </div>
                    <div>
                        <label class="field-label">จุดเตือนสต๊อกขั้นต่ำ (ชิ้น)</label>
                        <input class="input w-full" name="min_qty" type="number" min="0" value="0">
                    </div>
                </div>
                <p class="muted text-sm">จำนวนตั้งต้นคือยอดตรวจนับจริงในสต๊อกระบบ ไม่ใช่ Forecast Usage หรือ Total Quantity received from PO placed</p>

                <button class="btn btn-primary btn-block mt-4" type="submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> บันทึกสินค้า</button>
                <div id="productMsg" class="mt-2 text-sm empty:hidden" role="status"></div>
            </form>
            <form method="dialog" class="modal-backdrop"><button aria-label="ปิด">ปิด</button></form>
        </dialog>

        <dialog id="qrLabelDialog" class="modal modal-bottom sm:modal-middle">
            <div class="modal-box qr-dialog-box max-h-[92dvh] w-full max-w-3xl">
                <div class="panel-head qr-dialog-heading">
                    <div>
                        <h2>ฉลาก QR สินค้า</h2>
                        <p>พิมพ์แล้วนำไปติดที่กล่องสินค้า</p>
                    </div>
                    <button class="btn btn-ghost btn-sm" id="closeQrLabelDialog" type="button" aria-label="ปิดหน้าต่าง"><i class="fa-solid fa-xmark text-lg" aria-hidden="true"></i></button>
                </div>

                <div class="qr-label-list" id="qrLabelList">
                </div>
                <p class="muted qr-dialog-note" id="qrLabelNote">QR นี้บันทึก SKU เพื่อใช้ค้นหาสินค้าในระบบ</p>
                <p id="qrLabelMsg" role="status" aria-live="polite"></p>
                <div class="qr-dialog-actions modal-action">
                    <a class="btn btn-outline" href="index.php?page=qr_settings"><i class="fa-solid fa-gear" aria-hidden="true"></i> ตั้งค่าฉลาก QR</a>
                    <button class="btn btn-primary" id="printQrLabelBtn" type="button"><i class="fa-solid fa-print" aria-hidden="true"></i> พิมพ์ฉลาก</button>
                </div>
            </div>
        </dialog>
    <?php endif; ?>
