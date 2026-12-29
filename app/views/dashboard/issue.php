<?php if (!defined('APP_BOOTSTRAPPED')) { http_response_code(404); exit; } ?>
            <section id="issue" class="dash-section" data-tab-issue aria-labelledby="issueTitle">
                <div class="page-head">
                    <div>
                        <p class="eyebrow"><?= $canViewStock ? 'รับเข้า · เบิกออก · ปรับยอด' : 'เบิกสินค้า' ?></p>
                        <h1 id="issueTitle">สแกน / ค้นหาสินค้า</h1>
                    </div>
                    <span class="badge badge-soft badge-primary issue-mode-label"><?= $manager ? 'ผู้จัดการ · บันทึกทันที' : ($stockStaff ? 'ส่งคำขอให้ผู้จัดการอนุมัติ' : 'ส่งคำขอเบิก') ?></span>
                </div>

                <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
                    <!-- Step 1: find the product -->
                    <div class="panel">
                        <div class="mb-3 flex items-center gap-2">
                            <span class="grid size-7 place-items-center rounded-full bg-primary text-sm font-bold text-primary-content">1</span>
                            <h2 class="text-lg font-bold">เลือกสินค้า</h2>
                        </div>

                        <div class="scan-box">
                            <button class="btn btn-primary btn-lg btn-block h-16 text-lg" id="scanBtn" type="button"><?= $icon('camera', 'size-6') ?> เปิดกล้องสแกน QR</button>
                            <button class="btn btn-outline btn-error btn-block mt-2" id="stopScanBtn" type="button" hidden><i class="fa-solid fa-stop" aria-hidden="true"></i> หยุดสแกน</button>
                            <div id="reader" class="reader"></div>
                            <div id="scanMsg" class="small-note mt-2 empty:hidden" role="status" aria-live="polite"></div>
                        </div>

                        <div class="divider my-3 text-xs text-base-content/50">หรือพิมพ์ค้นหา</div>

                        <div class="search-box">
                            <label class="input input-lg w-full">
                                <?= $icon('search', 'size-5 opacity-50') ?>
                                <input class="grow" id="search" type="search" enterkeyhint="search" autocomplete="off" placeholder="No., SKU, JDE, ขนาด" aria-label="ค้นหา No. / SKU / JDE / ขนาด / เกรด">
                            </label>
                            <div class="product-results" id="productResults"></div>
                        </div>
                    </div>

                    <!-- Step 2: what to do with it -->
                    <div class="grid gap-4 lg:sticky lg:top-20">
                        <form id="txnForm" class="txn-form panel" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                            <input type="hidden" name="product_id" id="product_id">

                            <div class="mb-3 flex items-center gap-2">
                                <span class="grid size-7 place-items-center rounded-full bg-primary text-sm font-bold text-primary-content">2</span>
                                <h2 class="text-lg font-bold"><?= $canViewStock ? 'ทำรายการ' : 'กรอกรายละเอียดการเบิก' ?></h2>
                            </div>

                            <div class="selected-product" id="selectedProduct">
                                <span class="empty-state">ยังไม่ได้เลือกสินค้า · สแกน QR หรือแตะสินค้าจากผลค้นหา</span>
                            </div>

                            <?php if ($canViewStock): ?>
                            <div class="mt-3" id="certPanel" data-csrf="<?= h($csrfToken) ?>" hidden>
                                <b class="mb-2 block">ใบเซอร์ stud และ nut</b>
                                <div class="grid gap-2" id="certList" aria-live="polite"></div>
                            </div>
                            <?php endif; ?>

                            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                                <div class="txn-type-field sm:col-span-2 <?= $canViewStock ? '' : 'hidden' ?>">
                                    <span class="field-label" id="txnTypeLabel">ต้องการทำอะไร</span>
                                    <div class="grid grid-cols-3 gap-2" role="radiogroup" aria-labelledby="txnTypeLabel">
                                        <button type="button" class="txn-type-option is-out is-selected" role="radio" data-txn-type="OUT" aria-checked="true"><i class="fa-solid fa-arrow-up-from-bracket text-lg" aria-hidden="true"></i><b>เบิกออก</b><small>นำของออก</small></button>
                                        <?php if ($canViewStock): ?>
                                            <button type="button" class="txn-type-option is-in" role="radio" data-txn-type="IN" aria-checked="false"><i class="fa-solid fa-truck-ramp-box text-lg" aria-hidden="true"></i><b>รับเข้า</b><small>เพิ่มของเข้า</small></button>
                                            <button type="button" class="txn-type-option is-adjust" role="radio" data-txn-type="ADJUST" aria-checked="false"><i class="fa-solid fa-calculator text-lg" aria-hidden="true"></i><b>ปรับยอด</b><small>ใส่ยอดที่นับได้</small></button>
                                        <?php endif; ?>
                                    </div>
                                    <select class="sr-only" name="type" id="type" tabindex="-1" aria-hidden="true">
                                        <option value="OUT">เบิกออก</option>
                                        <?php if ($canViewStock): ?>
                                            <option value="IN">รับเข้า</option>
                                            <option value="ADJUST">ปรับยอดคงเหลือ</option>
                                        <?php endif; ?>
                                    </select>
                                </div>

                                <div class="sm:col-span-2">
                                    <label class="field-label" id="qtyLabel" for="qty">จำนวน (ชิ้น)</label>
                                    <div class="join w-full">
                                        <button type="button" class="btn btn-lg join-item w-16 text-2xl" data-qty-step="-1" aria-label="ลดจำนวน"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
                                        <input class="input input-lg join-item w-full text-center text-xl font-bold tabular-nums" name="qty" type="number" id="qty" min="1" value="1" inputmode="numeric" required>
                                        <button type="button" class="btn btn-lg join-item w-16 text-2xl" data-qty-step="1" aria-label="เพิ่มจำนวน"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
                                    </div>
                                </div>

                                <?php if ($canViewStock): ?>
                                <div class="sm:col-span-2" id="poNoField" hidden>
                                    <label class="field-label" for="poNo">เลข PO</label>
                                    <input class="input w-full" id="poNo" name="po_no" maxlength="60" placeholder="เช่น KT2608055" autocomplete="off">
                                    <small class="mt-1 block text-xs text-base-content/55">ถ้ารับหลาย PO ให้บันทึกทีละ PO เพื่อแยกประวัติ</small>
                                </div>
                                <?php endif; ?>
                                <div>
                                    <label class="field-label" for="jobRef">เลขที่ใบงาน / โครงการ <span class="text-error" id="jobRefRequiredMark">*</span></label>
                                    <input class="input w-full" id="jobRef" name="job_ref" maxlength="120" placeholder="เช่น WO-2026-001" autocomplete="off">
                                    <small class="mt-1 block text-xs text-base-content/55" id="jobRefHint">จำเป็นเมื่อเบิกออก</small>
                                </div>
                                <div>
                                    <label class="field-label" for="txnNote">หมายเหตุ</label>
                                    <input class="input w-full" id="txnNote" name="note" maxlength="255" placeholder="ถ้ามี">
                                </div>
                            </div>

                            <div class="txn-submit-bar -mx-4 mt-4 border-t border-base-300 bg-base-100/95 px-4 pt-3 pb-1 backdrop-blur sm:-mx-6 sm:px-6 lg:mx-0 lg:border-0 lg:p-0">
                                <button class="btn btn-primary btn-lg btn-block" id="txnSubmitBtn" type="submit">ยืนยัน<?= $canViewStock ? 'รายการ' : 'การเบิกสินค้า' ?></button>
                            </div>
                            <div id="txnMsg" role="status" aria-live="polite"></div>
                        </form>

                        <?php if ($manager): ?>
                            <form id="productLocationForm" class="product-location-form panel">
                                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                <input type="hidden" name="product_id" id="locationProductId">
                                <details class="group">
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-2">
                                        <span>
                                            <b class="block">ตำแหน่งและสถานะสินค้า</b>
                                            <small class="text-xs text-base-content/60">แก้ตำแหน่งคลังหรือปิดใช้งานสินค้าที่เลือก</small>
                                        </span>
                                        <span class="text-base-content/50 transition group-open:rotate-90" aria-hidden="true"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></span>
                                    </summary>
                                    <div class="mt-4 grid gap-3 sm:grid-cols-3">
                                        <div>
                                            <label class="field-label" for="locationCode">Lot Name (Master)</label>
                                            <input class="input w-full" id="locationCode" name="location_code" maxlength="80" disabled>
                                        </div>
                                        <div>
                                            <label class="field-label" for="shelfLocation">ตำแหน่งคลัง</label>
                                            <input class="input w-full" id="shelfLocation" name="shelf_location" maxlength="80" disabled>
                                        </div>
                                        <div>
                                            <label class="field-label" for="productActive">สถานะสินค้า</label>
                                            <select class="select w-full" id="productActive" name="active" disabled>
                                                <option value="1">ใช้งาน</option>
                                                <option value="0">ปิดใช้งาน</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                        <span id="productLocationMsg" class="text-sm text-base-content/60" role="status" aria-live="polite">เลือกสินค้าก่อนเพื่อเปิดการแก้ไข</span>
                                        <button class="btn btn-outline" id="saveProductLocationBtn" type="submit" disabled>บันทึกตำแหน่งและสถานะ</button>
                                    </div>
                                </details>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <!-- Step 3: check everything once more before it is saved -->
            <dialog id="txnConfirmDialog" class="modal modal-bottom sm:modal-middle" aria-labelledby="txnConfirmTitle">
                <div class="modal-box txn-confirm flex max-h-[92dvh] w-full max-w-lg flex-col p-0">
                    <div class="txn-confirm-head">
                        <i class="fa-solid text-xl" id="txnConfirmIcon" aria-hidden="true"></i>
                        <div class="min-w-0">
                            <h2 id="txnConfirmTitle" class="text-lg font-bold"></h2>
                            <p class="text-sm">ตรวจสอบข้อมูลให้ถูกต้องก่อนยืนยัน</p>
                        </div>
                    </div>
                    <div class="min-h-0 flex-1 overflow-y-auto px-5 py-4">
                        <div class="txn-confirm-balance">
                            <div><small>คงเหลือตอนนี้</small><strong id="txnConfirmBefore"></strong></div>
                            <div class="is-change"><small id="txnConfirmChangeLabel"></small><strong id="txnConfirmChange"></strong></div>
                            <div><small id="txnConfirmAfterLabel"></small><strong id="txnConfirmAfter"></strong></div>
                        </div>
                        <p id="txnConfirmWarning" class="alert alert-soft mt-3 text-sm" role="alert" hidden></p>
                        <dl id="txnConfirmDetails" class="txn-confirm-details"></dl>
                    </div>
                    <div class="grid grid-cols-2 gap-2 border-t border-base-300 px-5 py-4">
                        <button class="btn btn-lg" id="txnConfirmBack" type="button" autofocus>กลับไปแก้ไข</button>
                        <button class="btn btn-lg btn-primary" id="txnConfirmOk" type="button"></button>
                    </div>
                </div>
                <form method="dialog" class="modal-backdrop"><button aria-label="ปิด">ปิด</button></form>
            </dialog>
