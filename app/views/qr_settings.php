<?php if (!defined('APP_BOOTSTRAPPED')) { http_response_code(404); exit; } ?>
    <section class="page-head qr-settings-heading">
        <div>
            <p class="eyebrow">QR LABEL SETTINGS</p>
            <h1>ตั้งค่าฉลาก QR Code</h1>
            <p class="muted">ค่าที่บันทึกจะใช้ร่วมกันสำหรับการสร้างและพิมพ์ฉลาก QR ทั้งระบบ</p>
        </div>
        <a class="btn btn-outline" href="index.php#inventory">← กลับไปหน้าสต๊อก</a>
    </section>

    <section class="panel qr-settings-panel">
        <div class="panel-title">
            <div>
                <h2>รูปแบบฉลากและ QR Code</h2>
                <p>ปรับขนาด ข้อมูล สี และกระดาษที่ใช้พิมพ์</p>
            </div>
            <span class="badge badge-primary">ผู้จัดการ</span>
        </div>
        <form id="qrSettingsForm">
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <div class="qr-settings-grid">
                <div>
                    <label for="qrSettingsQrSize">ขนาด QR Code</label>
                    <select class="select select-bordered" id="qrSettingsQrSize" name="qr_size_mm">
                        <?php foreach ([20, 25, 30, 35, 40] as $qrSize): ?>
                            <option value="<?= $qrSize ?>" <?= $qrLabelSettings['qr_size_mm'] === $qrSize ? 'selected' : '' ?>><?= $qrSize ?> mm</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="qrSettingsLabelSize">ขนาดฉลาก</label>
                    <select class="select select-bordered" id="qrSettingsLabelSize" name="label_size">
                        <?php foreach (['50x30' => '50 × 30 mm', '60x40' => '60 × 40 mm', '70x50' => '70 × 50 mm'] as $labelSize => $labelText): ?>
                            <option value="<?= h($labelSize) ?>" <?= $qrLabelSettings['label_size'] === $labelSize ? 'selected' : '' ?>><?= h($labelText) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="qrSettingsLayout">การจัดวางฉลาก</label>
                    <select class="select select-bordered" id="qrSettingsLayout" name="layout">
                        <option value="horizontal" <?= $qrLabelSettings['layout'] === 'horizontal' ? 'selected' : '' ?>>แนวนอน · ข้อมูลซ้าย QR ขวา</option>
                        <option value="vertical" <?= $qrLabelSettings['layout'] === 'vertical' ? 'selected' : '' ?>>แนวตั้ง · ข้อมูลด้านบน QR ด้านล่าง</option>
                    </select>
                </div>
                <div>
                    <label for="qrSettingsPaper">ขนาดกระดาษ</label>
                    <select class="select select-bordered" id="qrSettingsPaper" name="paper_size">
                        <?php foreach (['A4' => 'A4', 'A5' => 'A5', 'Letter' => 'Letter'] as $paperSize => $paperText): ?>
                            <option value="<?= h($paperSize) ?>" <?= $qrLabelSettings['paper_size'] === $paperSize ? 'selected' : '' ?>><?= h($paperText) ?> · แนวตั้ง</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="qrSettingsDarkColor">สี QR (ลาย)</label>
                    <div class="qr-color-control">
                        <input class="input input-bordered" id="qrSettingsDarkColor" name="color_dark" type="color" value="<?= h($qrLabelSettings['color_dark']) ?>">
                        <span>สีลาย QR Code</span>
                    </div>
                </div>
                <div>
                    <label for="qrSettingsLightColor">สี QR (พื้นหลัง)</label>
                    <div class="qr-color-control">
                        <input class="input input-bordered" id="qrSettingsLightColor" name="color_light" type="color" value="<?= h($qrLabelSettings['color_light']) ?>">
                        <span>สีพื้น QR Code</span>
                    </div>
                </div>
                <fieldset class="qr-settings-fields">
                    <legend>ข้อมูลสินค้าที่แสดงบนฉลาก</legend>
                    <p class="qr-settings-fields-hint">Part Number (SKU) จะแสดงเป็นบรรทัดแรกเสมอ เลือกข้อมูลและใช้ปุ่ม ↑/↓ เพื่อกำหนดลำดับพิมพ์</p>
                    <?php
                    $qrFieldLabels = qrLabelFieldOptions();
                    $qrFieldOrder = array_merge(
                        $qrLabelSettings['fields'],
                        array_values(array_diff(array_keys($qrFieldLabels), $qrLabelSettings['fields']))
                    );
                    $qrFieldPreviewValues = [
                        'size' => '3/4" × 5-1/2"',
                        'diameter' => '19.05 mm',
                        'length' => '139.7 mm',
                        'material' => 'A193 B7 / ASTM A194 2H',
                        'thread' => '10 UNC FULL THREAD',
                        'coating' => 'Zinc Plated',
                        'nuts' => '2 Nuts',
                        'washers' => '2 Flat Washers',
                        'jde' => '48949',
                        'location' => 'A-01-02',
                    ];
                    ?>
                    <div class="qr-settings-field-list" id="qrSettingsFieldList" aria-label="ลำดับข้อมูลบนฉลาก">
                    <?php foreach ($qrFieldOrder as $fieldKey): ?>
                        <?php $fieldLabel = $qrFieldLabels[$fieldKey]; ?>
                        <div class="qr-settings-field-option" data-qr-field-option data-field="<?= h($fieldKey) ?>">
                            <label class="qr-setting-check">
                                <input type="checkbox" name="settings_field" value="<?= h($fieldKey) ?>" <?= in_array($fieldKey, $qrLabelSettings['fields'], true) ? 'checked' : '' ?>>
                                <span><?= h($fieldLabel) ?></span>
                            </label>
                            <div class="qr-settings-field-order">
                                <span class="qr-settings-field-position" aria-hidden="true"></span>
                                <button class="btn btn-ghost" type="button" data-move="up" aria-label="เลื่อน <?= h($fieldLabel) ?> ขึ้น">↑</button>
                                <button class="btn btn-ghost" type="button" data-move="down" aria-label="เลื่อน <?= h($fieldLabel) ?> ลง">↓</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    </div>
                </fieldset>
                <label class="qr-setting-check qr-settings-logo">
                    <input type="checkbox" id="qrSettingsShowLogo" name="show_logo" <?= $qrLabelSettings['show_logo'] ? 'checked' : '' ?>>
                    <span>แสดงโลโก้ StudBolt บนฉลาก</span>
                </label>
            </div>
            <div class="qr-settings-actions">
                <button class="btn btn-ghost" id="qrSettingsResetBtn" type="button">คืนค่าเริ่มต้น</button>
                <span id="qrSettingsMessage" role="status" aria-live="polite"></span>
                <button class="btn btn-primary" type="submit">บันทึกและใช้ร่วมกันทั้งระบบ</button>
            </div>
        </form>
    </section>

    <section class="panel qr-settings-preview-panel">
        <div class="panel-title">
            <div>
                <h2>ตัวอย่างฉลาก</h2>
                <p>ตัวอย่างเปลี่ยนตามค่าที่เลือกก่อนบันทึก</p>
            </div>
        </div>
        <div class="qr-preview-stage">
            <div class="qr-label qr-settings-preview" id="qrSettingsPreview" data-layout="<?= h($qrLabelSettings['layout']) ?>" data-label-size="<?= h($qrLabelSettings['label_size']) ?>">
                <div class="qr-label-info">
                    <img class="qr-label-logo" id="qrSettingsPreviewLogo" src="<?= h(APP_PUBLIC_BASE) ?>assets/studbolt-logo.png" alt="StudBolt" <?= $qrLabelSettings['show_logo'] ? '' : 'hidden' ?>>
                    <strong>Part Number: 1000020294</strong>
                    <div id="qrSettingsPreviewDetails" class="qr-settings-preview-details"></div>
                </div>
                <div class="qr-code qr-settings-preview-code" id="qrSettingsPreviewCode" aria-label="ตัวอย่าง QR Code"></div>
            </div>
        </div>
    </section>

    <script nonce="<?= h(APP_CSP_NONCE) ?>">
        const qrSettingsDefaults = <?= json_encode(defaultQrLabelSettings(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const qrSettingsCsrfToken = <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const qrSettingsForm = document.getElementById('qrSettingsForm');
        const qrSettingsMessage = document.getElementById('qrSettingsMessage');
        const qrSettingsPreview = document.getElementById('qrSettingsPreview');
        const qrSettingsPreviewLogo = document.getElementById('qrSettingsPreviewLogo');
        const qrSettingsPreviewDetails = document.getElementById('qrSettingsPreviewDetails');
        const qrSettingsPreviewCode = document.getElementById('qrSettingsPreviewCode');
        const qrSettingsFieldList = document.getElementById('qrSettingsFieldList');
        const qrSettingsFieldLabels = <?= json_encode($qrFieldLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const qrSettingsFieldPreviewValues = <?= json_encode($qrFieldPreviewValues, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const updateQrSettingsFieldOrderButtons = () => {
            const rows = [...qrSettingsFieldList.children];
            const selectedRows = rows.filter((row) => row.querySelector('[name="settings_field"]').checked);
            rows.forEach((row) => {
                const position = row.querySelector('.qr-settings-field-position');
                const moveUp = row.querySelector('[data-move="up"]');
                const moveDown = row.querySelector('[data-move="down"]');
                const index = selectedRows.indexOf(row);
                position.textContent = index === -1 ? '' : String(index + 1);
                moveUp.disabled = index <= 0;
                moveDown.disabled = index === -1 || index === selectedRows.length - 1;
            });
        };
        const orderQrSettingsFields = (preferredOrder = null) => {
            const rows = [...qrSettingsFieldList.children];
            const rowByField = new Map(rows.map((row) => [row.dataset.field, row]));
            const selectedRows = preferredOrder
                ? preferredOrder.map((field) => rowByField.get(field)).filter((row) => row && row.querySelector('[name="settings_field"]').checked)
                : rows.filter((row) => row.querySelector('[name="settings_field"]').checked);
            const unselectedRows = rows.filter((row) => !row.querySelector('[name="settings_field"]').checked);
            qrSettingsFieldList.replaceChildren(...selectedRows, ...unselectedRows);
            updateQrSettingsFieldOrderButtons();
        };
        const readQrSettingsForm = () => ({
            qr_size_mm: Number(qrSettingsForm.elements.qr_size_mm.value),
            label_size: qrSettingsForm.elements.label_size.value,
            fields: [...qrSettingsForm.querySelectorAll('[name="settings_field"]:checked')].map((field) => field.value),
            layout: qrSettingsForm.elements.layout.value,
            color_dark: qrSettingsForm.elements.color_dark.value,
            color_light: qrSettingsForm.elements.color_light.value,
            show_logo: qrSettingsForm.elements.show_logo.checked,
            paper_size: qrSettingsForm.elements.paper_size.value
        });
        const renderQrSettingsPreview = () => {
            const settings = readQrSettingsForm();
            qrSettingsPreview.dataset.layout = settings.layout;
            qrSettingsPreview.dataset.labelSize = settings.label_size;
            qrSettingsPreviewLogo.hidden = !settings.show_logo;
            qrSettingsPreviewCode.className = `qr-code qr-settings-preview-code qr-size-${settings.qr_size_mm}`;
            qrSettingsPreviewDetails.replaceChildren(...settings.fields.map((field) => {
                const detail = document.createElement('span');
                detail.textContent = `${qrSettingsFieldLabels[field]}: ${qrSettingsFieldPreviewValues[field]}`;
                return detail;
            }));

            qrSettingsPreviewCode.replaceChildren();
            if (typeof window.QRCode === 'function') {
                new window.QRCode(qrSettingsPreviewCode, {
                    text: 'STUD-BOLT-SKU',
                    width: 240,
                    height: 240,
                    colorDark: settings.color_dark,
                    colorLight: settings.color_light,
                    correctLevel: window.QRCode.CorrectLevel.M
                });
            }
        };
        const setQrSettingsForm = (settings) => {
            qrSettingsForm.elements.qr_size_mm.value = String(settings.qr_size_mm);
            qrSettingsForm.elements.label_size.value = settings.label_size;
            qrSettingsForm.elements.layout.value = settings.layout;
            qrSettingsForm.elements.paper_size.value = settings.paper_size;
            qrSettingsForm.elements.color_dark.value = settings.color_dark;
            qrSettingsForm.elements.color_light.value = settings.color_light;
            qrSettingsForm.elements.show_logo.checked = settings.show_logo;
            qrSettingsForm.querySelectorAll('[name="settings_field"]').forEach((field) => {
                field.checked = settings.fields.includes(field.value);
            });
            orderQrSettingsFields(settings.fields);
            renderQrSettingsPreview();
        };
        qrSettingsFieldList.addEventListener('change', (event) => {
            if (event.target.matches('[name="settings_field"]')) {
                orderQrSettingsFields();
            }
        });
        qrSettingsFieldList.addEventListener('click', (event) => {
            const button = event.target.closest('[data-move]');
            if (!button) return;
            const row = button.closest('[data-qr-field-option]');
            const selectedRows = [...qrSettingsFieldList.children]
                .filter((item) => item.querySelector('[name="settings_field"]').checked);
            const index = selectedRows.indexOf(row);
            if (button.dataset.move === 'up' && index > 0) {
                qrSettingsFieldList.insertBefore(row, selectedRows[index - 1]);
            } else if (button.dataset.move === 'down' && index !== -1 && index < selectedRows.length - 1) {
                qrSettingsFieldList.insertBefore(selectedRows[index + 1], row);
            }
            updateQrSettingsFieldOrderButtons();
            renderQrSettingsPreview();
        });
        updateQrSettingsFieldOrderButtons();
        qrSettingsForm.addEventListener('input', renderQrSettingsPreview);
        qrSettingsForm.addEventListener('change', renderQrSettingsPreview);
        qrSettingsForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const saveButton = qrSettingsForm.querySelector('button[type="submit"]');
            saveButton.disabled = true;
            qrSettingsMessage.textContent = 'กำลังบันทึก...';
            try {
                const response = await fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'save_qr_label_settings',
                        csrf_token: qrSettingsCsrfToken,
                        settings: readQrSettingsForm()
                    })
                });
                const body = await response.text();
                let result;
                try {
                    result = body ? JSON.parse(body) : null;
                } catch {
                    throw new Error(`เซิร์ฟเวอร์ตอบกลับไม่ถูกต้อง (HTTP ${response.status})`);
                }
                if (!response.ok) {
                    throw new Error(result?.error || `บันทึกการตั้งค่าไม่สำเร็จ (HTTP ${response.status})`);
                }
                qrSettingsMessage.textContent = 'บันทึกแล้ว การสร้างฉลาก QR จะใช้การตั้งค่านี้';
            } catch (error) {
                qrSettingsMessage.textContent = error.message;
            } finally {
                saveButton.disabled = false;
            }
        });
        document.getElementById('qrSettingsResetBtn').addEventListener('click', () => {
            setQrSettingsForm(qrSettingsDefaults);
            qrSettingsMessage.textContent = 'คืนค่าเริ่มต้นแล้ว กดบันทึกเพื่อใช้ค่าเริ่มต้นทั้งระบบ';
        });
        document.addEventListener('DOMContentLoaded', renderQrSettingsPreview, { once: true });
    </script>
</main>
</div>
</body>
</html>
