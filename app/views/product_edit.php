<?php if (!defined('APP_BOOTSTRAPPED')) { http_response_code(404); exit; } ?>
<?php if ($product): ?>
    <section class="page-head product-editor-heading">
        <div>
            <p class="eyebrow">PRODUCT EDITOR</p>
            <h1>แก้ไขรายการสินค้า</h1>
            <p class="muted">SKU <?= h($product['sku']) ?> · แก้ไขข้อมูลสินค้า ตำแหน่งคลัง และสต๊อก</p>
        </div>
        <a class="btn btn-outline" href="index.php?page=product_edit">← กลับไปตารางเลือกสินค้า</a>
    </section>

    <section class="panel card bg-base-100 shadow-sm product-editor-edit-panel">
        <form id="productEditForm" class="product-editor-form">
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <div class="product-editor-layout">
                <section class="product-editor-card product-editor-details">
                    <div class="product-editor-card-heading">
                        <div>
                            <span class="product-editor-step">01</span>
                            <div>
                                <h2>ข้อมูลสินค้า</h2>
                                <p>รหัสและรายละเอียดสำหรับค้นหาและระบุตัวสินค้า</p>
                            </div>
                        </div>
                    </div>
                    <div class="product-editor-fields product-editor-fields-three">
                        <div>
                            <label for="editSku">Part Number (SKU) *</label>
                            <input class="input input-bordered" id="editSku" name="sku" maxlength="80" required value="<?= h($product['sku']) ?>">
                        </div>
                        <div>
                            <label for="editJde">JDE</label>
                            <input class="input input-bordered" id="editJde" name="jde" maxlength="80" value="<?= h($product['jde']) ?>">
                        </div>
                        <div>
                            <label for="editSize">SIZE *</label>
                            <input class="input input-bordered" id="editSize" name="size_mm" maxlength="30" required value="<?= h($product['size_mm']) ?>">
                        </div>
                        <div>
                            <label for="editGrade">Stud Material *</label>
                            <input class="input input-bordered" id="editGrade" name="grade" maxlength="80" required value="<?= h($product['grade']) ?>">
                        </div>
                        <div>
                            <label for="editStandard">Thread / Standard</label>
                            <input class="input input-bordered" id="editStandard" name="standard_name" maxlength="80" value="<?= h($product['standard_name']) ?>">
                        </div>
                        <div>
                            <label for="editCoating">Coating</label>
                            <input class="input input-bordered" id="editCoating" name="coating" maxlength="120" value="<?= h($product['coating']) ?>">
                        </div>
                        <div class="product-editor-field-wide">
                            <label for="editShortDescription">Short Description</label>
                            <textarea class="textarea textarea-bordered" id="editShortDescription" name="short_description" maxlength="500" rows="2"><?= h($product['short_description']) ?></textarea>
                        </div>
                        <div class="product-editor-field-wide">
                            <label for="editDescription">รายละเอียดต้นฉบับ</label>
                            <textarea class="textarea textarea-bordered" id="editDescription" name="description" maxlength="500" rows="2"><?= h($product['description']) ?></textarea>
                        </div>
                    </div>
                </section>

                <section class="product-editor-card product-editor-stock">
                    <div class="product-editor-card-heading">
                        <div>
                            <span class="product-editor-step">02</span>
                            <div>
                                <h2>ขนาดและสต๊อก</h2>
                                <p>จำนวนคงเหลือจะลงประวัติปรับสต๊อกเมื่อมีการเปลี่ยนแปลง</p>
                            </div>
                        </div>
                    </div>
                    <div class="product-editor-fields">
                        <div>
                            <label for="editDiameter">เส้นผ่านศูนย์กลาง (mm)</label>
                            <input class="input input-bordered" id="editDiameter" name="diameter_mm" type="number" min="0" max="999999.99" step="0.0001" value="<?= h($product['diameter_mm'] === null ? '' : $product['diameter_mm']) ?>">
                        </div>
                        <div>
                            <label for="editLength">ความยาว (mm) *</label>
                            <input class="input input-bordered" id="editLength" name="length_mm" type="number" min="0.0001" max="999999.99" step="0.0001" required value="<?= h($product['length_mm']) ?>">
                        </div>
                        <div>
                            <label for="editQty">จำนวนคงเหลือ (ชิ้น)</label>
                            <input class="input input-bordered" id="editQty" name="qty" type="number" min="0" max="2147483647" step="1" required value="<?= (int) $product['qty'] ?>">
                        </div>
                        <div>
                            <label for="editMinQty">จุดเตือนขั้นต่ำ (ชิ้น)</label>
                            <input class="input input-bordered" id="editMinQty" name="min_qty" type="number" min="0" max="2147483647" step="1" required value="<?= (int) $product['min_qty'] ?>">
                        </div>
                    </div>
                </section>

                <section class="product-editor-card product-editor-location">
                    <div class="product-editor-card-heading">
                        <div>
                            <span class="product-editor-step">03</span>
                            <div>
                                <h2>ตำแหน่งและสถานะ</h2>
                                <p>ระบุตำแหน่งชั้นวางและการแสดงสินค้าในระบบ</p>
                            </div>
                        </div>
                    </div>
                    <div class="product-editor-fields">
                        <div>
                            <label for="editLotName">Lot Name (Master)</label>
                            <input class="input input-bordered" id="editLotName" name="location_code" maxlength="80" value="<?= h($product['location_code']) ?>">
                        </div>
                        <div>
                            <label for="editShelfLocation">ตำแหน่งคลัง</label>
                            <input class="input input-bordered" id="editShelfLocation" name="shelf_location" maxlength="80" value="<?= h($product['shelf_location']) ?>">
                        </div>
                        <div>
                            <label for="editActive">สถานะสินค้า</label>
                            <select class="select select-bordered" id="editActive" name="active">
                                <option value="1" <?= (int) $product['active'] === 1 ? 'selected' : '' ?>>ใช้งาน</option>
                                <option value="0" <?= (int) $product['active'] !== 1 ? 'selected' : '' ?>>ปิดใช้งาน</option>
                            </select>
                        </div>
                    </div>
                </section>
            </div>
            <div class="product-editor-actions">
                <span id="productEditMsg" role="status" aria-live="polite"></span>
                <div class="product-editor-action-buttons">
                    <a class="btn btn-outline" href="index.php?page=product_edit">← กลับไปตารางเลือกสินค้า</a>
                    <button class="btn btn-primary" id="saveProductEditBtn" type="submit">บันทึกการแก้ไข</button>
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
    <section class="page-head product-editor-heading">
        <div>
            <p class="eyebrow">PRODUCT EDITOR</p>
            <h1>แก้ไขรายการสินค้า</h1>
            <p class="muted">ค้นหา ตรวจสอบ และแก้ไขข้อมูลสินค้าได้จากที่เดียว</p>
        </div>
        <a class="btn btn-outline" href="index.php#inventory">← กลับหน้าสต๊อก</a>
    </section>

    <section class="panel card bg-base-100 shadow-sm product-editor-list-panel">
        <div class="product-editor-list-heading">
            <div>
                <h2>รายการสินค้า</h2>
                <p>ทั้งหมด <?= number_format($productTotal) ?> รายการ · แสดงได้ทั้งสินค้าที่ใช้งานและปิดใช้งาน</p>
            </div>
            <span class="product-editor-total"><?= number_format($productTotal) ?><small>รายการ</small></span>
        </div>

        <div class="product-editor-toolbar">
            <form class="product-editor-search" method="get" action="index.php">
                <input type="hidden" name="page" value="product_edit">
                <input class="input input-bordered" name="product_search" value="<?= h($productSearch) ?>" placeholder="ค้นหา SKU, JDE, Size, Material หรือตำแหน่งคลัง" aria-label="ค้นหาสินค้าเพื่อแก้ไข">
                <button class="btn btn-primary" type="submit">ค้นหา</button>
                <?php if ($productSearch !== ''): ?>
                    <a class="btn btn-ghost" href="index.php?page=product_edit">ล้าง</a>
                <?php endif; ?>
            </form>
            <?php if ($manager): ?>
                <button class="btn btn-danger btn-sm" id="deleteAllProductsBtn" type="button" aria-haspopup="dialog">
                    ลบรายการทั้งหมด
                </button>
            <?php endif; ?>
            <span class="product-editor-page-count">หน้า <?= number_format($productPage) ?> / <?= number_format($productPages) ?></span>
        </div>

        <?php if ($manager): ?>
            <dialog id="deleteAllProductsDialog" class="modal">
                <div class="modal-box">
                    <div class="panel-title">
                        <div>
                            <h2>ลบข้อมูลสินค้าทั้งหมดถาวร?</h2>
                            <p>การดำเนินการนี้ไม่สามารถกู้คืนจากระบบได้</p>
                        </div>
                        <button class="btn btn-ghost btn-sm" id="closeDeleteAllProductsDialog" type="button" aria-label="ปิดหน้าต่าง">✕</button>
                    </div>
                    <div class="stock-clear-warning">
                        <strong>ข้อมูลที่จะถูกลบถาวร</strong>
                        <p>สินค้าทั้งหมด รวมถึงยอดคงเหลือ ประวัติรับเข้า-เบิกออก (transactions) และคำขออนุมัติ (stock requests)</p>
                        <p>บัญชีผู้ใช้และ Activity Logs จะยังคงอยู่ ระบบจะบันทึกเหตุการณ์การลบนี้ไว้ใน Activity Logs</p>
                    </div>
                    <label class="stock-clear-confirm">
                        <input id="confirmDeleteAllProducts" type="checkbox">
                        <span>ฉันเข้าใจว่าข้อมูลสินค้าและประวัติที่เกี่ยวข้องจะถูกลบถาวร</span>
                    </label>
                    <label for="deleteAllProductsPhrase">พิมพ์ “ลบทั้งหมด” เพื่อยืนยัน</label>
                    <input class="input input-bordered" id="deleteAllProductsPhrase" type="text" autocomplete="off">
                    <button class="btn btn-danger full" id="confirmDeleteAllProductsBtn" type="button" disabled>
                        ยืนยันลบรายการทั้งหมด
                    </button>
                    <div id="deleteAllProductsMsg" role="status" aria-live="polite"></div>
                </div>
            </dialog>
            <script nonce="<?= h(APP_CSP_NONCE) ?>">
                (() => {
                    const button = document.getElementById('deleteAllProductsBtn');
                    const dialog = document.getElementById('deleteAllProductsDialog');
                    const closeButton = document.getElementById('closeDeleteAllProductsDialog');
                    const confirmation = document.getElementById('confirmDeleteAllProducts');
                    const confirmationPhrase = document.getElementById('deleteAllProductsPhrase');
                    const confirmButton = document.getElementById('confirmDeleteAllProductsBtn');
                    const message = document.getElementById('deleteAllProductsMsg');
                    const csrfToken = <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

                    button.addEventListener('click', () => dialog.showModal());
                    closeButton.addEventListener('click', () => dialog.close());
                    const updateConfirmButton = () => {
                        confirmButton.disabled = !confirmation.checked || confirmationPhrase.value.trim() !== 'ลบทั้งหมด';
                    };
                    confirmation.addEventListener('change', updateConfirmButton);
                    confirmationPhrase.addEventListener('input', updateConfirmButton);
                    dialog.addEventListener('close', () => {
                        confirmation.checked = false;
                        confirmationPhrase.value = '';
                        confirmButton.disabled = true;
                        message.textContent = '';
                        button.disabled = false;
                    });
                    confirmButton.addEventListener('click', async () => {
                        if (!confirmation.checked || confirmationPhrase.value.trim() !== 'ลบทั้งหมด') return;

                        confirmButton.disabled = true;
                        button.disabled = true;
                        message.textContent = 'กำลังลบข้อมูลสินค้าและประวัติที่เกี่ยวข้อง...';
                        try {
                            const response = await fetch('api.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({
                                    action: 'delete_all_products',
                                    csrf_token: csrfToken,
                                    confirmation_text: confirmationPhrase.value.trim()
                                })
                            });
                            const result = await response.json();
                            if (!response.ok) throw new Error(result.error || 'ลบรายการสินค้าไม่สำเร็จ');

                            message.textContent = `ลบสินค้า ${result.products_deleted.toLocaleString('en-US')} รายการ, ประวัติ ${result.transactions_deleted.toLocaleString('en-US')} รายการ และคำขอ ${result.requests_deleted.toLocaleString('en-US')} รายการแล้ว`;
                            setTimeout(() => window.location.reload(), 1500);
                        } catch (error) {
                            message.textContent = error.message;
                            button.disabled = false;
                            updateConfirmButton();
                        }
                    });
                })();
            </script>
        <?php endif; ?>

        <div class="table-wrap product-editor-table-wrap">
            <table class="table table-zebra product-editor-table">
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
                            <td><strong class="product-editor-sku"><?= h($row['sku']) ?></strong></td>
                            <td><?= h($row['jde'] ?: '-') ?></td>
                            <td><strong><?= h($row['size_mm']) ?></strong><small><?= h($row['grade']) ?></small></td>
                            <td><?= h($row['shelf_location'] ?: '-') ?></td>
                            <td><strong><?= number_format((int) $row['qty']) ?></strong><small>จุดเตือน <?= number_format((int) $row['min_qty']) ?></small></td>
                            <td><span class="product-editor-status <?= (int) $row['active'] === 1 ? 'is-active' : 'is-inactive' ?>"><?= (int) $row['active'] === 1 ? 'ใช้งาน' : 'ปิดใช้งาน' ?></span></td>
                            <td><a class="btn btn-outline btn-sm product-editor-edit-link" href="index.php?page=product_edit&amp;id=<?= (int) $row['id'] ?>">แก้ไข <span aria-hidden="true">→</span></a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$productRows): ?>
                        <tr><td colspan="7" class="muted">ไม่พบสินค้า</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="inventory-pagination product-editor-pagination">
            <?php if ($productPages > 1): ?>
                <nav aria-label="หน้ารายการสินค้า">
                    <?php if ($productPage > 1): ?>
                        <a class="btn btn-outline btn-sm" href="index.php?page=product_edit&amp;product_page=<?= $productPage - 1 ?><?= $productSearch !== '' ? '&amp;product_search=' . rawurlencode($productSearch) : '' ?>">‹ ก่อนหน้า</a>
                    <?php endif; ?>
                    <?php if ($productPage < $productPages): ?>
                        <a class="btn btn-outline btn-sm" href="index.php?page=product_edit&amp;product_page=<?= $productPage + 1 ?><?= $productSearch !== '' ? '&amp;product_search=' . rawurlencode($productSearch) : '' ?>">ถัดไป ›</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
        </main>
    </div>
</body>
</html>
