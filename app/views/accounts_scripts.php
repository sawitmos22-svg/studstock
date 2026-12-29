<?php if (!defined('APP_BOOTSTRAPPED')) { http_response_code(404); exit; } ?>
    <script nonce="<?= h(APP_CSP_NONCE) ?>">
        const accountCsrfToken = <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const requestAccountApi = async (payload) => {
            const response = await fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ...payload, csrf_token: accountCsrfToken })
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.error || 'ดำเนินการไม่สำเร็จ');
            return result;
        };

        const stockRequestPanel = document.getElementById('stock-requests');
        const stockRequestRows = document.getElementById('stockRequestRows');
        const stockRequestMessage = document.getElementById('stockRequestMsg');
        const refreshStockRequestsButton = document.getElementById('refreshStockRequestsBtn');
        let stockRequestFingerprint = '';
        let refreshingStockRequests = false;
        let reviewingStockRequest = false;

        const requestCell = (value) => {
            const cell = document.createElement('td');
            cell.textContent = value == null ? '' : String(value);
            return cell;
        };
        const requestSubcell = (parent, value) => {
            const subcell = document.createElement('small');
            subcell.className = 'subcell';
            subcell.textContent = value;
            parent.append(subcell);
        };
        const renderStockRequests = (requests) => {
            if (!requests.length) {
                const row = document.createElement('tr');
                const cell = requestCell('ไม่มีคำขอที่รออนุมัติ');
                cell.colSpan = 8;
                cell.className = 'muted';
                row.append(cell);
                stockRequestRows.replaceChildren(row);
                return;
            }

            const rows = requests.map((request) => {
                const row = document.createElement('tr');
                row.dataset.requestId = request.id;

                row.append(requestCell(request.created_at));
                const requester = requestCell(request.requester_full_name);
                requestSubcell(requester, request.requester_username);
                row.append(requester);

                const type = request.request_type === 'OUT' ? 'เบิกออก' : (request.request_type === 'IN' ? 'รับเข้า' : 'ปรับยอด');
                row.append(requestCell(type));

                const product = requestCell('');
                const productSku = document.createElement('b'); productSku.className = 'sku-no'; if (request.no) productSku.dataset.no = request.no; productSku.textContent = request.sku;
                product.append(productSku);
                requestSubcell(product, request.description || `${request.size_mm} × ${request.length_mm} mm · ${request.grade}`);
                row.append(product);

                row.append(requestCell(`${Number(request.qty).toLocaleString('en-US')} ชิ้น`));
                row.append(requestCell(`${Number(request.current_qty).toLocaleString('en-US')} ชิ้น`));

                const details = requestCell('');
                details.classList.add('request-detail');
                if (request.po_no) {
                    const po = document.createElement('small');
                    po.className = 'subcell';
                    const poValue = document.createElement('b');
                    poValue.textContent = request.po_no;
                    po.append('PO: ', poValue);
                    details.append(po);
                }
                if (request.job_ref) {
                    const jobRef = document.createElement('small');
                    jobRef.className = 'subcell';
                    const jobRefValue = document.createElement('b');
                    jobRefValue.textContent = request.job_ref;
                    jobRef.append('ใบงาน: ', jobRefValue);
                    details.append(jobRef);
                }
                const note = document.createElement('b');
                note.className = 'request-note';
                note.textContent = request.note || '-';
                details.append(note);
                row.append(details);

                const actions = document.createElement('td');
                const actionGroup = document.createElement('div');
                actionGroup.className = 'stock-request-actions';
                for (const [decision, label, buttonClass] of [
                    ['approve', 'อนุมัติ', 'btn btn-primary btn-sm review-stock-request-btn'],
                    ['reject', 'ปฏิเสธ', 'btn btn-error btn-sm review-stock-request-btn']
                ]) {
                    const button = document.createElement('button');
                    button.className = buttonClass;
                    button.type = 'button';
                    button.dataset.requestId = request.id;
                    button.dataset.decision = decision;
                    const glyph = document.createElement('i');
                    glyph.className = decision === 'approve' ? 'fa-solid fa-check' : 'fa-solid fa-xmark';
                    glyph.setAttribute('aria-hidden', 'true');
                    button.append(glyph, ' ' + label);
                    actionGroup.append(button);
                }
                actions.append(actionGroup);
                row.append(actions);
                return row;
            });
            stockRequestRows.replaceChildren(...rows);
        };

        const refreshStockRequests = async (showErrors = true) => {
            if (refreshingStockRequests || reviewingStockRequest || document.hidden) return;
            refreshingStockRequests = true;
            const message = document.getElementById('stockRequestMsg');
            try {
                const result = await requestAccountApi({ action: 'pending_stock_request_count', include_requests: true });
                const fingerprint = JSON.stringify(result.requests);
                if (fingerprint !== stockRequestFingerprint) {
                    renderStockRequests(result.requests);
                    stockRequestFingerprint = fingerprint;
                }
                stockRequestPanel.dataset.pendingCount = result.count;
                document.getElementById('pendingStockRequestCount').textContent = result.count.toLocaleString('en-US');
                document.getElementById('approvalNavLink').setAttribute(
                    'aria-label',
                    `คำขออนุมัติ ${result.count.toLocaleString('en-US')} รายการรอดำเนินการ`
                );
                document.getElementById('stockRequestSummary').textContent =
                    `มี ${result.count.toLocaleString('en-US')} รายการรอการยืนยัน · อนุมัติแล้วระบบจึงเปลี่ยนยอดคงเหลือ`;
                if (showErrors) message.textContent = '';
            } catch (error) {
                if (showErrors) message.textContent = 'ตรวจสอบคำขอใหม่ไม่สำเร็จ: ' + error.message;
            } finally {
                refreshingStockRequests = false;
            }
        };
        stockRequestFingerprint = JSON.stringify([...stockRequestRows.querySelectorAll('tr[data-request-id]')].map((row) => row.dataset.requestId));
        refreshStockRequestsButton.addEventListener('click', () => refreshStockRequests());
        refreshStockRequests();
        window.setInterval(refreshStockRequests, 10000);
        window.addEventListener('focus', refreshStockRequests);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) refreshStockRequests();
        });

        stockRequestRows.addEventListener('click', async (event) => {
            const button = event.target.closest('.review-stock-request-btn');
            if (!button || !stockRequestRows.contains(button)) return;
            const approve = button.dataset.decision === 'approve';
            // Hold the 10-second refresh so the row being checked cannot change under the window.
            reviewingStockRequest = true;
            const confirmed = await window.appConfirm({
                title: `${approve ? 'ยืนยันอนุมัติ' : 'ยืนยันปฏิเสธ'}คำขอ #${button.dataset.requestId} ใช่ไหม`,
                message: approve ? 'อนุมัติแล้วยอดคงเหลือจะเปลี่ยนทันที' : 'ปฏิเสธแล้วยอดคงเหลือจะไม่เปลี่ยน',
                details: window.appRowDetails(button.closest('tr')),
                okText: approve ? 'อนุมัติ' : 'ปฏิเสธ',
                tone: approve ? 'success' : 'error',
                icon: approve ? 'fa-circle-check' : 'fa-circle-xmark'
            });
            if (!confirmed) {
                reviewingStockRequest = false;
                return;
            }

            stockRequestRows.querySelectorAll('.review-stock-request-btn').forEach((item) => { item.disabled = true; });
            stockRequestMessage.textContent = approve ? 'กำลังอนุมัติคำขอ...' : 'กำลังปฏิเสธคำขอ...';
            try {
                const result = await requestAccountApi({
                    action: 'review_stock_request',
                    request_id: button.dataset.requestId,
                    decision: button.dataset.decision
                });
                stockRequestMessage.textContent = approve
                    ? `อนุมัติคำขอแล้ว คงเหลือใหม่ ${Number(result.balance_after).toLocaleString('en-US')} ชิ้น`
                    : 'ปฏิเสธคำขอแล้ว';
                reviewingStockRequest = false;
                stockRequestFingerprint = '';
                await refreshStockRequests();
            } catch (error) {
                stockRequestMessage.textContent = error.message;
            } finally {
                reviewingStockRequest = false;
                stockRequestRows.querySelectorAll('.review-stock-request-btn').forEach((item) => { item.disabled = false; });
            }
        });

        document.querySelectorAll('.toggle-password-visibility-btn').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.passwordTarget);
                const isRevealed = input.type === 'text';
                input.type = isRevealed ? 'password' : 'text';
                button.textContent = isRevealed ? 'แสดงรหัสผ่าน' : 'ซ่อนรหัสผ่าน';
                button.setAttribute('aria-label', button.textContent);
                button.setAttribute('aria-pressed', String(!isRevealed));
            });
        });

        const resetPasswordVisibility = (container) => {
            container.querySelectorAll('.toggle-password-visibility-btn').forEach((button) => {
                document.getElementById(button.dataset.passwordTarget).type = 'password';
                button.textContent = 'แสดงรหัสผ่าน';
                button.setAttribute('aria-label', 'แสดงรหัสผ่าน');
                button.setAttribute('aria-pressed', 'false');
            });
        };

        const changePasswordDialog = document.getElementById('changeUserPasswordDialog');
        const changePasswordForm = document.getElementById('changeUserPasswordForm');
        document.querySelectorAll('.change-user-password-btn').forEach((button) => {
            button.addEventListener('click', () => {
                resetPasswordVisibility(changePasswordForm);
                changePasswordForm.reset();
                document.getElementById('changePasswordUserId').value = button.dataset.userId;
                document.getElementById('changePasswordUserName').textContent = button.dataset.userName;
                document.getElementById('changeUserPasswordMsg').textContent = '';
                changePasswordDialog.showModal();
            });
        });
        document.getElementById('closeChangePasswordDialog').addEventListener('click', () => changePasswordDialog.close());
        changePasswordDialog.addEventListener('close', () => {
            resetPasswordVisibility(changePasswordForm);
            changePasswordForm.reset();
            document.getElementById('changeUserPasswordMsg').textContent = '';
        });
        changePasswordForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const password = document.getElementById('newUserPassword').value;
            const confirmPassword = document.getElementById('confirmUserPassword').value;
            const message = document.getElementById('changeUserPasswordMsg');
            const button = document.getElementById('changeUserPasswordSubmit');
            if (password !== confirmPassword) {
                message.textContent = 'รหัสผ่านใหม่และยืนยันรหัสผ่านไม่ตรงกัน';
                return;
            }

            button.disabled = true;
            message.textContent = 'กำลังเปลี่ยนรหัสผ่าน...';
            try {
                await requestAccountApi({
                    action: 'change_user_password',
                    user_id: document.getElementById('changePasswordUserId').value,
                    password,
                    confirm_password: confirmPassword
                });
                message.textContent = 'เปลี่ยนรหัสผ่านสำเร็จ';
                setTimeout(() => location.reload(), 900);
            } catch (error) {
                message.textContent = error.message;
                button.disabled = false;
            }
        });

        document.querySelectorAll('.set-user-active-btn').forEach((button) => {
            button.addEventListener('click', async () => {
                const active = button.dataset.active !== '1';
                const action = active ? 'เปิดใช้งาน' : 'ระงับ';
                const confirmed = await window.appConfirm({
                    title: `ยืนยัน${action}บัญชีนี้ใช่ไหม`,
                    message: 'ประวัติรายการเดิมจะยังคงอยู่',
                    details: [['บัญชี', button.dataset.userName]],
                    okText: action,
                    tone: active ? 'success' : 'error',
                    icon: active ? 'fa-user-check' : 'fa-user-slash'
                });
                if (!confirmed) return;

                button.disabled = true;
                button.textContent = active ? 'กำลังเปิดใช้งาน...' : 'กำลังระงับ...';
                try {
                    await requestAccountApi({
                        action: 'set_user_active',
                        user_id: Number(button.dataset.userId),
                        active: active ? 1 : 0
                    });
                    location.reload();
                } catch (error) {
                    window.appAlert(error.message);
                    button.disabled = false;
                    button.textContent = active ? 'เปิดใช้งาน' : 'ระงับบัญชี';
                }
            });
        });

        document.querySelectorAll('.delete-user-btn').forEach((button) => {
            button.addEventListener('click', async () => {
                const confirmed = await window.appConfirm({
                    title: 'ยืนยันลบบัญชีนี้อย่างถาวรใช่ไหม',
                    message: 'ผู้ใช้จะเข้าสู่ระบบไม่ได้ แต่ประวัติการทำรายการจะยังคงอยู่',
                    details: [['ชื่อผู้ใช้', button.dataset.username], ['ชื่อ', button.dataset.userName]],
                    okText: 'ลบบัญชี',
                    tone: 'error',
                    icon: 'fa-trash-can'
                });
                if (!confirmed) return;

                button.disabled = true;
                button.textContent = 'กำลังลบ...';
                try {
                    await requestAccountApi({
                        action: 'delete_user',
                        user_id: Number(button.dataset.userId)
                    });
                    location.reload();
                } catch (error) {
                    window.appAlert(error.message);
                    button.disabled = false;
                    button.textContent = 'ลบบัญชี';
                }
            });
        });

        document.getElementById('userForm').addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const data = Object.fromEntries(new FormData(form).entries());
            data.action = 'create_user';
            const message = document.getElementById('userMsg');
            message.textContent = 'กำลังสร้างบัญชี...';

            try {
                const response = await fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ ...data, csrf_token: accountCsrfToken })
                });
                const json = await response.json();
                if (!response.ok) throw new Error(json.error || 'สร้างบัญชีไม่สำเร็จ');

                message.textContent = 'สร้างบัญชีสำเร็จ';
                setTimeout(() => location.reload(), 800);
            } catch (error) {
                message.textContent = error.message;
            }
        });
    </script>
    <?php require __DIR__ . '/log_scripts.php'; ?>
</body>
</html>
