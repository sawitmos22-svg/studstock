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
                <section id="inventory" class="panel card bg-base-100 shadow-sm border border-slate-200 rounded-2xl shadow-lg">
                    <div class="panel-title grid gap-4 border-b border-slate-200 pb-4">
                        <div>
                            <?php if ($awardedCatalogAvailable): ?>
                                <h2>รายการสินค้า Stud Bolt ตาม Excel</h2>
                                <p>ยอดคงเหลือและจุดเตือนมาจากสต๊อกในระบบ ไม่ใช่จำนวน PO · สี Coating ใช้แยกประเภทบนหน้าจอ ไม่ได้ระบุสีผิวจริง และแยกจากสีสถานะสต๊อก</p>
                            <?php else: ?>
                                <h2>รายการสินค้าในสต๊อก</h2>
                                <p class="muted" role="status">ไม่พบไฟล์ Master CSV · กำลังแสดงเฉพาะสินค้าที่เพิ่มในฐานข้อมูล</p>
                            <?php endif; ?>
                            <small id="stockLiveUpdated" class="muted" aria-live="polite">กำลังเชื่อมข้อมูลสต๊อกล่าสุด...</small>
                        </div>
                        <?php if ($manager): ?>
                            <div class="inventory-header-actions flex flex-wrap items-center gap-2">
                                <button class="btn btn-outline" id="printSelectedQrBtn" type="button" disabled>พิมพ์ QR ที่เลือก (0)</button>
                                <button class="btn btn-error" id="clearStockBtn" type="button">ล้างยอดสต๊อกระบบ</button>
                                <button class="btn btn-primary" id="newProductBtn" type="button">+ เพิ่มสินค้าในระบบ</button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="table-tools flex flex-col gap-3">
                        <form class="inventory-search flex w-full items-center gap-2" method="get" action="index.php">
                            <input class="input input-bordered min-w-0 flex-1 rounded-xl px-4 text-base" id="inventorySearch" name="product_search" value="<?= h($productSearch) ?>" placeholder="ค้นหา Size, JDE, Part Number, Material, Coating..." aria-label="ค้นหาสินค้าทุกฟิลด์">
                            <?php foreach ($inventoryFilterQueryNames as $filterKey => $queryName): ?>
                                <?php if ($inventoryFilters[$filterKey] !== ''): ?>
                                    <input type="hidden" name="<?= h($queryName) ?>" value="<?= h($inventoryFilters[$filterKey]) ?>">
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <button class="btn btn-outline min-w-24 rounded-xl font-semibold" type="submit">ค้นหา</button>
                            <button class="btn btn-outline inventory-filter-trigger" id="openInventoryFilterBtn" type="button" aria-haspopup="dialog" aria-controls="inventoryFilterDialog">
                                ☷ ตัวกรอง<?= $inventoryActiveFilterCount > 0 ? ' (' . $inventoryActiveFilterCount . ')' : '' ?>
                            </button>
                        </form>
                        <?php if ($manager): ?>
                            <div class="table-actions flex flex-wrap items-center gap-2 border-t border-slate-200 pt-3">
                                <?php if ($awardedCatalogAvailable): ?>
                                    <a class="btn btn-outline" href="?export=awarded_items">⇩ ส่งออกรายการ Excel</a>
                                <?php endif; ?>
                                <a class="btn btn-outline" href="?export=products">⇩ ส่งออกสินค้าสต๊อก</a>
                                <button class="btn btn-outline" id="importProductsBtn" type="button">นำเข้า / ซิงก์รายการ Excel</button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="table-wrap overflow-auto rounded-xl border border-slate-200">
                        <table class="table table-zebra stock-products-table awarded-items-table<?= $manager ? ' has-qr-selection' : '' ?>" id="stockTable">
                            <thead>
                                <tr>
                                    <?php if ($manager): ?>
                                        <th class="stock-qr-selection-column"><input id="selectAllQrProducts" type="checkbox" aria-label="เลือกสินค้าทั้งหมดในหน้านี้สำหรับพิมพ์ QR"></th>
                                    <?php endif; ?>
                                    <th class="stock-sku-column">สินค้า</th>
                                    <th class="stock-inventory-column">สต๊อก</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($visibleAwardedItems as $rowIndex => $entry): ?>
                                    <?php
                                    $item = $entry['item'];
                                    $product = $entry['product'];
                                    $qty = $product ? (int) $product['qty'] : null;
                                    $minQty = $product ? (int) $product['min_qty'] : null;
                                    $canPrintQr = $manager && $product;
                                    $detailsRowId = 'inventoryExcelDetails' . ($inventoryOffset + $rowIndex);
                                    $inventoryColumnCount = 2 + ($manager ? 1 : 0);
                                    $partNumber = (string) $entry['part_number'];
                                    $unitLabel = $entry['unit_label'];
                                    ?>
                                    <tr class="stock-product-row" <?= $product ? 'data-product-id="' . (int) $product['id'] . '"' : '' ?> data-diameter-mm="<?= h($entry['diameter_mm'] === null ? '' : (string) $entry['diameter_mm']) ?>" data-length-mm="<?= h($entry['length_mm'] === null ? '' : (string) $entry['length_mm']) ?>" data-short-description="<?= h($entry['short_description']) ?>" data-search="<?= h($entry['search_text']) ?>">
                                        <?php if ($manager): ?>
                                            <td class="stock-qr-selection-column">
                                                <?php if ($canPrintQr): ?>
                                                    <input class="select-qr-product" type="checkbox" value="<?= (int) $product['id'] ?>" aria-label="เลือกรหัส <?= h($entry['sku']) ?> เพื่อพิมพ์ QR">
                                                <?php else: ?>
                                                    <span class="muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endif; ?>
                                        <td class="stock-sku-column">
                                            <div class="inventory-item-card flex items-start justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                                                <div class="inventory-item-main">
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
                                                    <?php if ($entry['short_description'] !== ''): ?>
                                                        <small class="inventory-item-short-description"><?= h($entry['short_description']) ?></small>
                                                    <?php endif; ?>
                                                    <div class="inventory-item-identifiers">
                                                        <div class="inventory-item-jde"><small>JDE</small><strong><?= h($entry['jde'] ?: '-') ?></strong></div>
                                                        <div class="inventory-item-part-number"><small>Part Number</small><strong><?= h($partNumber !== '' ? $partNumber : ($entry['sku'] ?: '-')) ?></strong></div>
                                                    </div>
                                                    <div class="inventory-item-location">ตำแหน่งคลัง: <strong><?= h($entry['shelf_location'] ?: '-') ?></strong></div>
                                                </div>
                                                <div class="inventory-item-actions">
                                                    <?php if ($manager && $product): ?>
                                                        <a class="btn btn-outline btn-xs" href="index.php?page=product_edit&amp;id=<?= (int) $product['id'] ?>">แก้ไข</a>
                                                        <button class="qr-link generate-qr-btn" type="button" data-qr-id="<?= (int) $product['id'] ?>">▦ QR</button>
                                                    <?php endif; ?>
                                                    <button class="inventory-excel-toggle" type="button" aria-expanded="false" aria-controls="<?= h($detailsRowId) ?>">รายละเอียด</button>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="stock-inventory-column">
                                            <div class="stock-inventory-summary">
                                                <div>
                                                    <span class="stock-inventory-label">คงเหลือ (<?= h($unitLabel) ?>)</span>
                                                    <span data-stock-qty><?= $qty === null ? '<span class="muted">ยังไม่ซิงก์</span>' : '<strong>' . number_format($qty) . '</strong>' ?></span>
                                                </div>
                                                <div data-stock-status class="stock-inventory-status">
                                                    <?php if ($product === null): ?>
                                                        <span class="badge badge-outline">ไม่มี SKU</span>
                                                    <?php elseif ($qty <= 0): ?>
                                                        <span class="badge badge-error">หมดสต๊อก</span>
                                                    <?php elseif ($minQty > 0 && $qty <= $minQty): ?>
                                                        <span class="badge badge-warning">ใกล้หมด</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-success">ปกติ</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="stock-inventory-min">
                                                <span class="stock-inventory-label">จุดเตือน</span>
                                            <?php if ($manager && $product): ?>
                                                <form class="min-stock-form" data-product-id="<?= (int) $product['id'] ?>">
                                                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                                    <input class="input input-bordered input-xs" name="min_qty" type="number" min="0" value="<?= $minQty ?>" aria-label="จุดเตือน <?= h($entry['sku']) ?>">
                                                    <button class="btn btn-outline btn-xs" type="submit">บันทึก</button>
                                                </form>
                                            <?php elseif ($minQty === null): ?>
                                                <span class="muted">-</span>
                                            <?php else: ?>
                                                <?= number_format($minQty) ?>
                                            <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr class="inventory-excel-details-row" id="<?= h($detailsRowId) ?>" hidden>
                                        <td colspan="<?= $inventoryColumnCount ?>">
                                            <dl class="inventory-excel-grid">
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
                                                    <div>
                                                        <dt><?= h($headerLabel === 'Unit of Measure' ? 'UOM' : $headerLabel) ?></dt>
                                                        <dd><?= $value !== '' ? nl2br(h($value)) : '<span class="muted">-</span>' ?></dd>
                                                    </div>
                                                <?php endforeach; ?>
                                            </dl>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$visibleAwardedItems): ?>
                                    <tr>
                                        <td colspan="<?= 2 + ($manager ? 1 : 0) ?>" class="muted">ไม่พบสินค้า</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="inventory-pagination">
                        <p class="inventory-result-count">แสดง <?= number_format($inventoryStart) ?>–<?= number_format($inventoryEnd) ?> จาก <?= number_format($inventoryTotal) ?> รายการ (รวม Master Excel และสินค้าในระบบ)</p>
                        <?php if ($inventoryPages > 1): ?>
                            <nav aria-label="หน้ารายการสินค้า">
                                <?php if ($inventoryPage > 1): ?>
                                    <?php $previousInventoryQuery = $inventoryQueryParams; $previousInventoryQuery['inventory_page'] = $inventoryPage - 1; ?>
                                    <a class="btn btn-outline btn-sm" href="index.php?<?= h(http_build_query($previousInventoryQuery)) ?>#inventory">‹ ก่อนหน้า</a>
                                <?php endif; ?>
                                <span>หน้า <?= number_format($inventoryPage) ?> จาก <?= number_format($inventoryPages) ?></span>
                                <?php if ($inventoryPage < $inventoryPages): ?>
                                    <?php $nextInventoryQuery = $inventoryQueryParams; $nextInventoryQuery['inventory_page'] = $inventoryPage + 1; ?>
                                    <a class="btn btn-outline btn-sm" href="index.php?<?= h(http_build_query($nextInventoryQuery)) ?>#inventory">ถัดไป ›</a>
                                <?php endif; ?>
                            </nav>
                        <?php endif; ?>
                    </div>
                </section>

                <aside id="stockAside" class="stock-aside">
                <section id="lowStock" class="panel card bg-base-100 shadow-sm">
                    <div class="panel-title">
                        <div>
                            <h2>แจ้งเตือนสินค้าใกล้หมด</h2>
                            <p>แจ้งสินค้าที่ถึงจุดเตือน รวมถึงสินค้าหมดสต๊อกที่ยังไม่ได้ตั้งจุดเตือน</p>
                        </div>
                        <span id="lowStockCount" class="badge badge-warning badge-outline"><?= count($low) ?> รายการ</span>
                    </div>

                    <div id="lowStockList" class="low-list">
                        <?php if (!$low): ?>
                            <p class="muted">ไม่มีสินค้าใกล้หมดในขณะนี้</p>
                        <?php else: ?>
                            <?php foreach ($low as $p): ?>
                                <div class="low-item">
                                    <span class="warning-icon">!</span>
                                    <div>
                                        <b><?= h($p['sku']) ?></b>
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

                <?php if ($manager): ?>
                <?php $sampleQr = $products[0] ?? null; ?>
                <section id="qrShelfCard" class="qr-shelf-card card bg-base-100 shadow-sm">
                    <div class="qr-shelf-heading">
                        <div class="qr-shelf-mark">▦</div>
                        <div>
                            <h2>ตัวอย่างป้าย QR Code สินค้า</h2>
                            <p>QR เก็บ SKU เดียวกับช่องค้นหาและรายการสต๊อก</p>
                        </div>
                    </div>
                    <?php if ($sampleQr): ?>
                        <div class="qr-shelf-label">
                            <div class="qr-shelf-product">
                                <b><?= h($sampleQr['sku']) ?></b>
                                <span><?= h($sampleQr['size_mm']) ?> · <?= h($sampleQr['grade']) ?></span>
                                <span><?= h($sampleQr['description'] ?: $sampleQr['standard_name']) ?></span>
                                <small>รหัสนี้ใช้ค้นหาและบันทึกสต๊อก</small>
                            </div>
                            <div id="shelfQrCode" class="shelf-qr-code" aria-label="QR Code ตัวอย่าง"></div>
                        </div>
                        <button class="btn btn-outline full generate-qr-btn" type="button" data-qr-id="<?= (int) $sampleQr['id'] ?>">สร้าง / พิมพ์ฉลาก</button>
                    <?php else: ?>
                        <p class="muted">ยังไม่มีสินค้าในรายการสำหรับสร้าง QR</p>
                    <?php endif; ?>
                </section>
                <?php endif; ?>
                </aside>
            <?php endif; ?>
