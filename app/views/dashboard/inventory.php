<?php if (!defined('APP_BOOTSTRAPPED')) { http_response_code(404); exit; } ?>
<?php if ($canViewStock): ?>
    <?php
     $hiddenExcelDetailFields = ['no', 'no.', 'washer type / spec', 'washer qty', 'short description', 'ordered lot', 'ordered lot 1', 'ordered lot 2'];
    $preferredExcelDetailFields = [
        'jde', 'part number', 'size', 'stud material', 'coating', 'thread',
        'nut qty', 'nut material', 'diameter (in)', 'length (in)',
        'diameter (mm)', 'length (mm)', 'nut type', 'uom', 'unit of measure',
        'internal sku', 'review notes', 'source row', 'original description',
    ];
    ?>
                <section id="inventory" class="dash-section" data-tab-inventory aria-labelledby="inventoryTitle">
                    <div class="page-head">
                        <div>
                            <p class="eyebrow">สต๊อกสินค้า</p>
                            <h1 id="inventoryTitle"><?= $awardedCatalogAvailable ? 'รายการ Stud Bolt' : 'รายการสินค้าในสต๊อก' ?></h1>
                            <small id="stockLiveUpdated" class="text-xs text-base-content/55" aria-live="polite">กำลังเชื่อมข้อมูลสต๊อกล่าสุด...</small>
                            <?php if (!$awardedCatalogAvailable): ?>
                                <p class="text-sm text-warning" role="status">ไม่พบไฟล์ Master CSV · แสดงเฉพาะสินค้าที่เพิ่มในฐานข้อมูล</p>
                            <?php endif; ?>
                        </div>
                        <?php if ($manager): ?>
                            <div class="inventory-header-actions flex flex-wrap items-center gap-2">
                                <button class="btn btn-primary" id="newProductBtn" type="button"><?= $icon('plus') ?> เพิ่มสินค้า</button>
                                <div class="dropdown dropdown-end">
                                    <div tabindex="0" role="button" class="btn btn-outline"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i> เครื่องมือ <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i></div>
                                    <ul tabindex="0" class="dropdown-content menu z-20 mt-1 w-72 rounded-box border border-base-300 bg-base-100 p-2 shadow-lg">
                                        <?php if ($awardedCatalogAvailable): ?>
                                            <li><a href="?export=awarded_items"><?= $icon('download') ?> ส่งออกรายการ Excel</a></li>
                                        <?php endif; ?>
                                        <li><a href="?export=products"><?= $icon('download') ?> ส่งออกสินค้าสต๊อก (CSV)</a></li>
                                        <li><button id="importProductsBtn" type="button"><?= $icon('upload') ?> นำเข้า / ซิงก์รายการ Excel</button></li>
                                        <li><button id="importPoBtn" type="button"><?= $icon('upload') ?> นำเข้าจำนวนตาม PO (Excel)</button></li>
                                        <li class="menu-title">ล้างข้อมูล</li>
                                        <li><button class="text-error" id="clearStockBtn" type="button"><?= $icon('alert') ?> ล้างยอดสต๊อกระบบ</button></li>
                                    </ul>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="panel">
                        <form class="inventory-search flex w-full flex-wrap items-center gap-2" method="get" action="index.php#inventory">
                            <label class="input min-w-0 flex-1 basis-64">
                                <?= $icon('search', 'size-5 opacity-50') ?>
                                <input class="grow" id="inventorySearch" name="product_search" type="search" value="<?= h($productSearch) ?>" placeholder="ค้นหา No., Size, JDE, Material, Coating" aria-label="ค้นหาสินค้าทุกฟิลด์">
                            </label>
                            <?php foreach ($inventoryFilterQueryNames as $filterKey => $queryName): ?>
                                <?php if ($inventoryFilters[$filterKey] !== ''): ?>
                                    <input type="hidden" name="<?= h($queryName) ?>" value="<?= h($inventoryFilters[$filterKey]) ?>">
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <button class="btn btn-secondary" type="submit">ค้นหา</button>
                            <button class="btn btn-outline inventory-filter-trigger" id="openInventoryFilterBtn" type="button" aria-haspopup="dialog" aria-controls="inventoryFilterDialog">
                                <?= $icon('filter', 'size-4') ?> ตัวกรอง<?php if ($inventoryActiveFilterCount > 0): ?> <span class="badge badge-sm badge-primary"><?= $inventoryActiveFilterCount ?></span><?php endif; ?>
                            </button>
                            <p id="inventorySearchNote" class="flex w-full flex-wrap items-center gap-2 text-sm" role="status" hidden>
                                <span id="inventorySearchCount"></span>
                                <button class="btn btn-outline btn-sm" type="submit">ค้นหาทุกหน้า</button>
                            </p>
                        </form>

                        <?php if ($manager): ?>
                            <div class="mt-3 flex flex-wrap items-center gap-2 rounded-field bg-base-200 px-3 py-2 text-sm">
                                <label class="flex cursor-pointer items-center gap-2">
                                    <input id="selectAllQrProducts" class="checkbox checkbox-sm checkbox-primary" type="checkbox" aria-label="เลือกสินค้าทั้งหมดในหน้านี้สำหรับพิมพ์ QR">
                                    <span>เลือกทั้งหน้า</span>
                                </label>
                                <button class="btn btn-ghost btn-xs" id="selectAllQrPagesBtn" type="button">เลือกทุกหน้าที่ค้นหา</button>
                                <button class="btn btn-ghost btn-xs" id="clearQrSelectionBtn" type="button">ล้างที่เลือก</button>
                                <button class="btn btn-primary btn-sm ml-auto" id="printSelectedQrBtn" type="button" disabled><?= $icon('printer', 'size-4') ?> พิมพ์ QR ที่เลือก (0)</button>
                            </div>
                        <?php endif; ?>

                        <div class="mt-4 grid gap-3" id="stockTable" role="list">
                                <?php foreach ($visibleAwardedItems as $rowIndex => $entry): ?>
                                    <?php
                                    $item = $entry['item'];
                                    $product = $entry['product'];
                                    $qty = $product ? (int) $product['qty'] : null;
                                    $minQty = $product ? (int) $product['min_qty'] : null;
                                    $canPrintQr = $manager && $product;
                                    $detailsRowId = 'inventoryExcelDetails' . ($inventoryOffset + $rowIndex);
                                    $partNumber = (string) $entry['part_number'];
                                    $unitLabel = $entry['unit_label'];
                                    $stateClass = $product === null ? 'border-base-300' : ($qty <= 0 ? 'border-l-error' : ($minQty > 0 && $qty <= $minQty ? 'border-l-warning' : 'border-l-success'));
                                    ?>
                                    <div role="listitem" class="stock-product-row group rounded-box border border-base-300 border-l-4 <?= $stateClass ?> bg-base-100 transition hover:shadow-md <?= $product ? 'cursor-pointer' : '' ?> [&.is-linked-product]:ring-2 [&.is-linked-product]:ring-primary" <?= $product ? 'data-product-id="' . (int) $product['id'] . '"' : '' ?> data-diameter-mm="<?= h($entry['diameter_mm'] === null ? '' : (string) $entry['diameter_mm']) ?>" data-length-mm="<?= h($entry['length_mm'] === null ? '' : (string) $entry['length_mm']) ?>" data-short-description="<?= h($entry['short_description']) ?>" data-no="<?= h($entry['excel_no']) ?>" data-search="<?= h($entry['search_text']) ?>">
                                        <div class="flex gap-3 p-4">
                                            <?php if ($canPrintQr): ?>
                                                <div class="shrink-0 pt-1">
                                                    <input class="select-qr-product checkbox checkbox-primary" type="checkbox" value="<?= (int) $product['id'] ?>" aria-label="เลือกรหัส <?= h($entry['sku']) ?> เพื่อพิมพ์ QR">
                                                </div>
                                            <?php endif; ?>
                                            <div class="flex min-w-0 flex-1 flex-col gap-3 sm:flex-row">
                                            <div class="inventory-item-main min-w-0 flex-1">
                                                <strong class="inventory-item-size"><?= h($entry['display_size'] ?: '-') ?></strong>
                                                <span class="inventory-item-material"><?= h($entry['material_line'] ?: '-') ?></span>
                                                <div class="inventory-item-tags">
                                                    <?php if ($entry['coating_label'] !== ''): ?>
                                                        <span class="coating-tag <?= h($entry['coating_class']) ?>"><?= h($entry['coating_label']) ?></span>
                                                    <?php endif; ?>
                                                    <?php if ($entry['thread'] !== ''): ?>
                                                        <span class="item-spec-tag"><?= h($entry['thread']) ?></span>
                                                    <?php endif; ?>
                                                    <?php if ($entry['nut_display'] !== ''): ?>
                                                        <span class="item-spec-tag"><?= h($entry['nut_display']) ?></span>
                                                    <?php endif; ?>
                                                    <?php if ($entry['washer_display'] !== ''): ?>
                                                        <span class="item-spec-tag"><?= h($entry['washer_display']) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="flex flex-wrap gap-x-4 gap-y-0.5 text-xs text-base-content/60">
                                                    <span>Part Number <b class="text-base-content"><?= h($partNumber !== '' && $partNumber !== $entry['jde'] ? $partNumber : '-') ?></b></span>
                                                    <span>JDE <b class="text-base-content"><?= h($entry['jde'] ?: '-') ?></b></span>
                                                    <span>No. <b class="text-base-content"><?= h($entry['excel_no'] !== '' ? $entry['excel_no'] : '-') ?></b></span>
                                                    <span>ตำแหน่ง <b class="text-base-content"><?= h($entry['shelf_location'] ?: '-') ?></b></span>
                                                </div>
                                            </div>
                                            <div class="flex shrink-0 items-center justify-between gap-4 border-t border-base-300 pt-3 sm:w-48 sm:flex-col sm:items-end sm:justify-start sm:border-t-0 sm:border-l sm:pt-0 sm:pl-4">
                                                <div class="sm:text-right">
                                                    <small class="block text-xs text-base-content/55">คงเหลือ (<?= h($unitLabel) ?>)</small>
                                                    <span data-stock-qty class="text-2xl font-bold tabular-nums text-heading"><?= $qty === null ? '<span class="text-sm font-normal text-base-content/50">ยังไม่ซิงก์</span>' : '<strong>' . number_format($qty) . '</strong>' ?></span>
                                                </div>
                                                <div data-stock-status class="stock-inventory-status">
                                                    <?php if ($product === null): ?>
                                                        <span class="badge badge-ghost">ไม่มี SKU</span>
                                                    <?php elseif ($qty <= 0): ?>
                                                        <span class="badge badge-error">หมดสต๊อก</span>
                                                    <?php elseif ($minQty > 0 && $qty <= $minQty): ?>
                                                        <span class="badge badge-warning">ใกล้หมด</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-success">ปกติ</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-xs text-base-content/60 sm:text-right">
                                                    <span class="mr-1">จุดเตือน</span>
                                                    <?php if ($manager && $product): ?>
                                                        <button type="button" class="min-stock-btn btn btn-sm mt-1 gap-1.5 <?= $minQty > 0 ? 'btn-outline' : 'btn-ghost border-dashed border-base-content/30' ?>"
                                                            data-product-id="<?= (int) $product['id'] ?>"
                                                            data-sku="<?= h($entry['sku']) ?>"
                                                            data-no="<?= h((string) $entry['excel_no']) ?>"
                                                            data-size="<?= h($entry['display_size'] ?: '-') ?>"
                                                            data-material="<?= h($entry['material_line'] ?: '') ?>"
                                                            data-qty="<?= (int) $qty ?>"
                                                            data-min="<?= (int) $minQty ?>"
                                                            data-unit="<?= h($unitLabel) ?>"
                                                            aria-label="ตั้งจุดเตือน No. <?= h($entry['sku']) ?>">
                                                            <i class="fa-solid fa-bell text-xs" aria-hidden="true"></i>
                                                            <?= $minQty > 0 ? number_format($minQty) : 'ตั้งจุดเตือน' ?>
                                                        </button>
                                                    <?php elseif ($minQty === null): ?>
                                                        <b>-</b>
                                                    <?php else: ?>
                                                        <b class="text-base-content"><?= number_format($minQty) ?></b>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            </div>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2 border-t border-base-300 px-4 py-2">
                                            <button class="inventory-excel-toggle btn btn-ghost btn-sm" type="button" aria-expanded="false" aria-controls="<?= h($detailsRowId) ?>">รายละเอียด</button>
                                            <?php if ($manager && $product): ?>
                                                <button class="generate-qr-btn btn btn-ghost btn-sm" type="button" data-qr-id="<?= (int) $product['id'] ?>"><?= $icon('qr', 'size-4') ?> QR</button>
                                                <a class="btn btn-ghost btn-sm" href="index.php?page=product_edit&amp;id=<?= (int) $product['id'] ?>"><?= $icon('edit', 'size-4') ?> แก้ไข</a>
                                            <?php endif; ?>
                                            <?php if ($product): ?>
                                                <span class="ml-auto hidden text-xs text-primary sm:inline">แตะการ์ดเพื่อทำรายการ <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="inventory-excel-details-row border-t border-base-300 bg-base-200/60 px-4 py-3" id="<?= h($detailsRowId) ?>" hidden>
                                            <dl class="inventory-excel-grid grid grid-cols-2 gap-x-4 gap-y-2 text-sm sm:grid-cols-3 lg:grid-cols-4">
                                                <?php
                                                $excelDetailColumns = [];
                                                foreach ($awardedHeaders as $index => $header) {
                                                    $normalizedHeader = strtolower(preg_replace('/\s+/', ' ', trim((string) $header)) ?? '');
                                                    if ($normalizedHeader === '' || in_array($normalizedHeader, $hiddenExcelDetailFields, true)) {
                                                        continue;
                                                    }
                                                    $excelDetailColumns[$normalizedHeader] = ['index' => $index, 'header' => (string) $header];
                                                }
                                                $orderedExcelDetailColumns = [];
                                                foreach ($preferredExcelDetailFields as $field) {
                                                    if (isset($excelDetailColumns[$field])) {
                                                        $orderedExcelDetailColumns[$field] = $excelDetailColumns[$field];
                                                        unset($excelDetailColumns[$field]);
                                                    }
                                                }
                                                $orderedExcelDetailColumns = array_merge($orderedExcelDetailColumns, $excelDetailColumns);
                                                foreach ($orderedExcelDetailColumns as $column):
                                                    $index = $column['index'];
                                                    $header = $column['header'];
                                                    $headerLabel = trim($header);
                                                    $value = (string) ($item[$index] ?? '');
                                                    ?>
                                                    <div class="min-w-0">
                                                        <dt class="text-xs text-base-content/55"><?= h($headerLabel === 'Unit of Measure' ? 'UOM' : $headerLabel) ?></dt>
                                                        <dd class="font-medium break-words"><?= $value !== '' ? nl2br(h($value)) : '<span class="muted">-</span>' ?></dd>
                                                    </div>
                                                <?php endforeach; ?>
                                            </dl>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                <?php if (!$visibleAwardedItems): ?>
                                    <p class="rounded-box border border-dashed border-base-300 p-8 text-center text-base-content/55">ไม่พบสินค้า</p>
                                <?php endif; ?>
                        </div>

                        <div class="inventory-pagination mt-4 flex flex-col items-center justify-between gap-2 text-sm sm:flex-row">
                            <p class="inventory-result-count text-base-content/60">แสดง <?= number_format($inventoryStart) ?>–<?= number_format($inventoryEnd) ?> จาก <?= number_format($inventoryTotal) ?> รายการ</p>
                            <?php if ($inventoryPages > 1): ?>
                                <nav class="join" aria-label="หน้ารายการสินค้า">
                                    <?php if ($inventoryPage > 1): ?>
                                        <?php $previousInventoryQuery = $inventoryQueryParams; $previousInventoryQuery['inventory_page'] = $inventoryPage - 1; ?>
                                        <a class="btn join-item" href="index.php?<?= h(http_build_query($previousInventoryQuery)) ?>#inventory"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i> ก่อนหน้า</a>
                                    <?php endif; ?>
                                    <span class="btn join-item pointer-events-none btn-ghost">หน้า <?= number_format($inventoryPage) ?> / <?= number_format($inventoryPages) ?></span>
                                    <?php if ($inventoryPage < $inventoryPages): ?>
                                        <?php $nextInventoryQuery = $inventoryQueryParams; $nextInventoryQuery['inventory_page'] = $inventoryPage + 1; ?>
                                        <a class="btn join-item" href="index.php?<?= h(http_build_query($nextInventoryQuery)) ?>#inventory">ถัดไป <i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
                                    <?php endif; ?>
                                </nav>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>

                <aside id="stockAside" class="dash-section mt-4" data-tab-home>
                    <section id="lowStock" class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>สินค้าใกล้หมด</h2>
                                <p>ถึงจุดเตือน หรือหมดสต๊อกแต่ยังไม่ได้ตั้งจุดเตือน</p>
                            </div>
                            <span id="lowStockCount" class="badge badge-warning badge-soft"><?= count($low) ?> รายการ</span>
                        </div>

                        <div id="lowStockList" class="low-list">
                            <?php if (!$low): ?>
                                <p class="muted">ไม่มีสินค้าใกล้หมดในขณะนี้</p>
                            <?php else: ?>
                                <?php foreach ($low as $p): ?>
                                    <div class="low-item">
                                        <span class="warning-icon"><i class="fa-solid fa-triangle-exclamation text-sm" aria-hidden="true"></i></span>
                                        <div>
                                            <b class="sku-no"<?= sku_no_attr((string) $p['sku']) ?>><?= h($p['sku']) ?></b>
                                            <small><?= h($p['size_mm']) ?> · <?= h($p['grade']) ?></small>
                                        </div>
                                        <strong><?= number_format($p['qty']) ?> ชิ้น</strong>
                                        <?php if ((int) $p['min_qty'] > 0): ?>
                                            <span class="badge badge-warning badge-outline">ขั้นต่ำ <?= number_format($p['min_qty']) ?></span>
                                        <?php else: ?>
                                            <span class="badge badge-error badge-outline">ยังไม่ตั้งจุดเตือน</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </section>
                </aside>
            <?php endif; ?>
