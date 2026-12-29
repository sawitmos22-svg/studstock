<?php if (!defined('APP_BOOTSTRAPPED')) { http_response_code(404); exit; } ?>
<?php if ($product): ?>
    <section class="page-head">
        <div>
            <p class="eyebrow">PRODUCT EDITOR</p>
            <h1>แก้ไขรายการสินค้า</h1>
            <p class="muted">SKU <?= h($product['sku']) ?> · แก้ไขข้อมูลสินค้า ตำแหน่งคลัง และสต๊อก</p>
        </div>
        <a class="btn btn-ghost" href="index.php?page=product_edit"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> กลับไปรายการ</a>
    </section>

    <section class="product-editor-edit-panel">
        <form id="productEditForm" class="product-editor-form grid gap-4">
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <div class="grid gap-4 lg:grid-cols-2">
                <section class="panel lg:col-span-2">
                    <div class="mb-4">
                        <div class="flex items-start gap-3">
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-primary/10 text-sm font-bold text-primary">01</span>
                            <div>
                                <h2 class="text-lg font-bold">ข้อมูลสินค้า</h2>
                                <p class="text-sm text-base-content/60">รหัสและรายละเอียดสำหรับค้นหาและระบุตัวสินค้า</p>
                            </div>
                        </div>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <label class="field-label" for="editSku">Part Number (SKU) *</label>
                            <input class="input w-full" id="editSku" name="sku" maxlength="80" required value="<?= h($product['sku']) ?>">
                        </div>
                        <div>
                            <label class="field-label" for="editJde">JDE</label>
                            <input class="input w-full" id="editJde" name="jde" maxlength="80" value="<?= h($product['jde']) ?>">
                        </div>
                        <div>
                            <label class="field-label" for="editSize">SIZE *</label>
                            <input class="input w-full" id="editSize" name="size_mm" maxlength="30" required value="<?= h($product['size_mm']) ?>">
                        </div>
                        <div>
                            <label class="field-label" for="editGrade">Stud Material *</label>
                            <input class="input w-full" id="editGrade" name="grade" maxlength="80" required value="<?= h($product['grade']) ?>">
                        </div>
                        <div>
                            <label class="field-label" for="editStandard">Thread / Standard</label>
                            <input class="input w-full" id="editStandard" name="standard_name" maxlength="80" value="<?= h($product['standard_name']) ?>">
                        </div>
                        <div>
                            <label class="field-label" for="editCoating">Coating</label>
                            <input class="input w-full" id="editCoating" name="coating" maxlength="120" value="<?= h($product['coating']) ?>">
                        </div>
                        <div class="sm:col-span-2 lg:col-span-3">
                            <label class="field-label" for="editShortDescription">Short Description</label>
                            <textarea class="textarea w-full" id="editShortDescription" name="short_description" maxlength="500" rows="2"><?= h($product['short_description']) ?></textarea>
                        </div>
                        <div class="sm:col-span-2 lg:col-span-3">
                            <label class="field-label" for="editDescription">รายละเอียดต้นฉบับ</label>
                            <textarea class="textarea w-full" id="editDescription" name="description" maxlength="500" rows="2"><?= h($product['description']) ?></textarea>
                        </div>
                    </div>
                </section>

                <section class="panel">
                    <div class="mb-4">
                        <div class="flex items-start gap-3">
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-primary/10 text-sm font-bold text-primary">02</span>
                            <div>
                                <h2 class="text-lg font-bold">ขนาดและสต๊อก</h2>
                                <p class="text-sm text-base-content/60">จำนวนคงเหลือจะลงประวัติปรับสต๊อกเมื่อมีการเปลี่ยนแปลง</p>
                            </div>
                        </div>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="field-label" for="editDiameter">เส้นผ่านศูนย์กลาง (mm)</label>
                            <input class="input w-full" id="editDiameter" name="diameter_mm" type="number" min="0" max="999999.99" step="0.0001" value="<?= h($product['diameter_mm'] === null ? '' : $product['diameter_mm']) ?>">
                        </div>
                        <div>
                            <label class="field-label" for="editLength">ความยาว (mm) *</label>
                            <input class="input w-full" id="editLength" name="length_mm" type="number" min="0.0001" max="999999.99" step="0.0001" required value="<?= h($product['length_mm']) ?>">
                        </div>
                        <div>
                            <label class="field-label" for="editQty">จำนวนคงเหลือ (ชิ้น)</label>
                            <input class="input w-full" id="editQty" name="qty" type="number" min="0" max="2147483647" step="1" required value="<?= (int) $product['qty'] ?>">
                        </div>
                        <div>
                            <label class="field-label" for="editMinQty">จุดเตือนขั้นต่ำ (ชิ้น)</label>
                            <input class="input w-full" id="editMinQty" name="min_qty" type="number" min="0" max="2147483647" step="1" required value="<?= (int) $product['min_qty'] ?>">
                        </div>
                    </div>
                </section>

                <section class="panel">
                    <div class="mb-4">
                        <div class="flex items-start gap-3">
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-primary/10 text-sm font-bold text-primary">03</span>
                            <div>
                                <h2 class="text-lg font-bold">ตำแหน่งและสถานะ</h2>
                                <p class="text-sm text-base-content/60">ระบุตำแหน่งชั้นวางและการแสดงสินค้าในระบบ</p>
                            </div>
                        </div>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="field-label" for="editLotName">Lot Name (Master)</label>
                            <input class="input w-full" id="editLotName" name="location_code" maxlength="80" value="<?= h($product['location_code']) ?>">
                        </div>
                        <div>
                            <label class="field-label" for="editShelfLocation">ตำแหน่งคลัง</label>
                            <input class="input w-full" id="editShelfLocation" name="shelf_location" maxlength="80" value="<?= h($product['shelf_location']) ?>">
                        </div>
                        <div>
                            <label class="field-label" for="editActive">สถานะสินค้า</label>
                            <select class="select w-full" id="editActive" name="active">
                                <option value="1" <?= (int) $product['active'] === 1 ? 'selected' : '' ?>>ใช้งาน</option>
                                <option value="0" <?= (int) $product['active'] !== 1 ? 'selected' : '' ?>>ปิดใช้งาน</option>
                            </select>
                        </div>
                    </div>
                </section>
            </div>
            <div class="product-editor-actions sticky bottom-[calc(4.75rem+env(safe-area-inset-bottom))] z-10 flex flex-col gap-3 rounded-box border border-base-300 bg-base-100/95 p-3 shadow-lg backdrop-blur sm:flex-row sm:items-center sm:justify-between lg:bottom-4">
                <span id="productEditMsg" class="text-sm font-medium text-heading" role="status" aria-live="polite"></span>
                <div class="flex gap-2">
                    <a class="btn btn-ghost" href="index.php?page=product_edit">ยกเลิก</a>
                    <button class="btn btn-primary flex-1 sm:flex-none" id="saveProductEditBtn" type="submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> บันทึกการแก้ไข</button>
                </div>
            </div>
        </form>
    </section>

    <script nonce="<?= h(APP_CSP_NONCE) ?>">
        document.getElementById('productEditForm').addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const button = document.getElementById('saveProductEditBtn');
            const message = document.getElementById('productEditMsg');
            const data = Object.fromEntries(new FormData(form).entries());
            data.action = 'update_product';
            button.disabled = true;
            message.textContent = 'กำลังบันทึก...';

            try {
                const response = await fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.error || 'บันทึกการแก้ไขไม่สำเร็จ');
                message.textContent = 'บันทึกการแก้ไขแล้ว';
            } catch (error) {
                message.textContent = error.message;
            } finally {
                button.disabled = false;
            }
        });
    </script>
<?php else: ?>
    <section class="page-head">
        <div>
            <p class="eyebrow">PRODUCT EDITOR</p>
            <h1>แก้ไขรายการสินค้า</h1>
            <p class="muted">ค้นหา ตรวจสอบ และแก้ไขข้อมูลสินค้าได้จากที่เดียว</p>
        </div>
        <a class="btn btn-ghost" href="index.php#inventory"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> กลับหน้าสต๊อก</a>
    </section>

    <section class="panel product-editor-list-panel">
        <div class="panel-head">
            <div>
                <h2 class="text-lg font-bold">รายการสินค้า</h2>
                <p class="text-sm text-base-content/60">ทั้งหมด <?= number_format($productTotal) ?> รายการ · แสดงได้ทั้งสินค้าที่ใช้งานและปิดใช้งาน</p>
            </div>
            <span class="badge badge-lg badge-soft badge-primary"><?= number_format($productTotal) ?> รายการ</span>
        </div>

        <div class="product-editor-toolbar grid gap-2">
            <form class="product-editor-search flex flex-wrap items-center gap-2" method="get" action="index.php">
                <input type="hidden" name="page" value="product_edit">
                <input class="input min-w-0 flex-1 basis-64" type="search" name="product_search" value="<?= h($productSearch) ?>" placeholder="ค้นหา No., SKU, JDE, Size, Material, Thread, Coating หรือตำแหน่งคลัง" aria-label="ค้นหาสินค้าเพื่อแก้ไข">
                <button class="btn btn-primary" type="submit"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> ค้นหา</button>
                <?php if ($productEditorQueryParams !== []): ?>
                    <a class="btn btn-ghost" href="index.php?page=product_edit">ล้าง</a>
                <?php endif; ?>
                <div class="product-editor-filters grid w-full grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6">
                    <?php foreach ($productEditorFilterColumns as $filterKey => $filter): ?>
                        <label class="grid gap-1 text-xs text-base-content/60">
                            <span><?= h($filter['label']) ?></span>
                            <select class="select w-full" name="product_filter_<?= h($filterKey) ?>">
                                <option value="">ทั้งหมด</option>
                                <?php foreach ($productEditorFilterOptions[$filterKey] as $option): ?>
                                    <option value="<?= h($option) ?>" <?= $productEditorFilters[$filterKey] === $option ? 'selected' : '' ?>><?= h($option) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    <?php endforeach; ?>
                    <label class="grid gap-1 text-xs text-base-content/60">
                        <span>สถานะ</span>
                        <select class="select w-full" name="product_filter_active">
                            <option value="">ทั้งหมด</option>
                            <option value="1" <?= $productEditorFilters['active'] === '1' ? 'selected' : '' ?>>ใช้งาน</option>
                            <option value="0" <?= $productEditorFilters['active'] === '0' ? 'selected' : '' ?>>ปิดใช้งาน</option>
                        </select>
                    </label>
                </div>
            </form>
            <span class="product-editor-page-count text-xs text-base-content/55">หน้า <?= number_format($productPage) ?> / <?= number_format($productPages) ?></span>
        </div>

        <div class="mt-3 overflow-x-auto">
            <table class="table card-table auto-label product-editor-table">
                <thead>
                    <tr>
                        <th>Part Number (SKU)</th>
                        <th>JDE</th>
                        <th>SIZE / Material</th>
                        <th>ตำแหน่งคลัง</th>
                        <th>คงเหลือ</th>
                        <th>สถานะ</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productRows as $row): ?>
                        <tr>
                            <td><strong class="product-editor-sku sku-no"<?= sku_no_attr((string) $row['sku']) ?>><?= h($row['sku']) ?></strong></td>
                            <td><?= h($row['jde'] ?: '-') ?></td>
                            <td><span><strong><?= h($row['size_mm']) ?></strong><small class="subcell"><?= h($row['grade']) ?></small></span></td>
                            <td><?= h($row['shelf_location'] ?: '-') ?></td>
                            <td><span><strong><?= number_format((int) $row['qty']) ?></strong><small class="subcell">จุดเตือน <?= number_format((int) $row['min_qty']) ?></small></span></td>
                            <td><span class="badge badge-soft <?= (int) $row['active'] === 1 ? 'badge-success' : 'badge-ghost' ?>"><?= (int) $row['active'] === 1 ? 'ใช้งาน' : 'ปิดใช้งาน' ?></span></td>
                            <td><a class="btn btn-primary btn-outline btn-sm product-editor-edit-link" href="index.php?page=product_edit&amp;id=<?= (int) $row['id'] ?>">แก้ไข <i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$productRows): ?>
                        <tr><td colspan="7" class="muted">ไม่พบสินค้า</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="product-editor-pagination mt-4 flex justify-center">
            <?php if ($productPages > 1): ?>
                <nav class="join" aria-label="หน้ารายการสินค้า">
                    <?php if ($productPage > 1): ?>
                        <?php $previousProductQuery = $productEditorQueryParams; $previousProductQuery['page'] = 'product_edit'; $previousProductQuery['product_page'] = $productPage - 1; ?>
                        <a class="btn join-item" href="index.php?<?= h(http_build_query($previousProductQuery)) ?>"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i> ก่อนหน้า</a>
                    <?php endif; ?>
                    <?php if ($productPage < $productPages): ?>
                        <?php $nextProductQuery = $productEditorQueryParams; $nextProductQuery['page'] = 'product_edit'; $nextProductQuery['product_page'] = $productPage + 1; ?>
                        <a class="btn join-item" href="index.php?<?= h(http_build_query($nextProductQuery)) ?>">ถัดไป <i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
        </main>
    </div>
</div>
</body>
</html>
