<?php if (!defined('APP_BOOTSTRAPPED')) { http_response_code(404); exit; } ?>
    <script nonce="<?= h(APP_CSP_NONCE) ?>">
        const products = <?= json_encode(
            array_map(function ($p) {
                return [
                    'id' => (int) $p['id'],
                    'sku' => $p['sku'],
                    'size_mm' => $p['size_mm'],
                    'length_mm' => (float) $p['length_mm'],
                    'grade' => $p['grade'],
                    'standard_name' => $p['standard_name'],
                    'description' => $p['description'],
                    'qty' => (int) $p['qty'],
                    'min_qty' => (int) $p['min_qty'],
                    'location_code' => $p['location_code'],
                ];
            }, $products),
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
        ) ?>;
        let selected = null;
        let cameraStream = null;
        let scanFrame = null;
        let lastScanAt = 0;
        const $ = (id) => document.getElementById(id);
        const parseApiResponse = async (response, fallbackMessage) => {
            const body = await response.text();
            let result;
            try {
                result = body ? JSON.parse(body) : null;
            } catch {
                throw new Error(`เซิร์ฟเวอร์ตอบกลับไม่ถูกต้อง (HTTP ${response.status})`);
            }
            if (!response.ok) {
                throw new Error(result?.error || `${fallbackMessage} (HTTP ${response.status})`);
            }
            if (!result || typeof result !== 'object' || Array.isArray(result)) {
                throw new Error(`เซิร์ฟเวอร์ไม่ส่งผลการทำรายการกลับมา (HTTP ${response.status}) กรุณาตรวจสอบการเชื่อมต่อฐานข้อมูลก่อนลองซ้ำ`);
            }
            return result;
        };

        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        let menuScrollFrame = null;
        let menuScrollInstantActive = false;
        const restoreScrollBehavior = () => {
            if (!menuScrollInstantActive) return;
            document.documentElement.classList.remove('menu-scroll-instant');
            menuScrollInstantActive = false;
        };
        const cancelMenuScroll = () => {
            if (menuScrollFrame !== null) cancelAnimationFrame(menuScrollFrame);
            menuScrollFrame = null;
            restoreScrollBehavior();
        };
        const scrollToMenuTarget = (target, onComplete) => {
            cancelMenuScroll();
            const startY = window.scrollY;
            const scrollPadding = parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop) || 0;
            const targetY = Math.max(0, target.getBoundingClientRect().top + startY - scrollPadding);
            const distance = targetY - startY;
            if (Math.abs(distance) < 1) {
                onComplete();
                return;
            }

            document.documentElement.classList.add('menu-scroll-instant');
            menuScrollInstantActive = true;
            const duration = 650;
            let startTime = null;
            const step = (time) => {
                if (startTime === null) startTime = time;
                const progress = Math.min((time - startTime) / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 3);
                window.scrollTo(0, startY + distance * eased);
                if (progress < 1) {
                    menuScrollFrame = requestAnimationFrame(step);
                } else {
                    menuScrollFrame = null;
                    restoreScrollBehavior();
                    onComplete();
                }
            };
            menuScrollFrame = requestAnimationFrame(step);
        };
        window.addEventListener('wheel', cancelMenuScroll, { passive: true });
        window.addEventListener('touchstart', cancelMenuScroll, { passive: true });
        window.addEventListener('pointerdown', cancelMenuScroll, { passive: true });
        window.addEventListener('keydown', (event) => {
            if (['ArrowDown', 'ArrowUp', 'PageDown', 'PageUp', 'Home', 'End', ' '].includes(event.key)) {
                cancelMenuScroll();
            }
        });
        const syncSmoothMenuState = (currentHash = window.location.hash) => {
            document.querySelectorAll('[data-smooth-menu]').forEach((link) => {
                const isCurrent = link.hash !== '' && link.hash === currentHash;
                link.classList.toggle('is-current', isCurrent);
                if (isCurrent) {
                    link.setAttribute('aria-current', 'location');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        };
        document.addEventListener('click', (event) => {
            if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            const link = event.target.closest('a[data-smooth-menu]');
            if (!link) return;

            const destination = new URL(link.href, window.location.href);
            const target = destination.hash ? document.getElementById(decodeURIComponent(destination.hash.slice(1))) : null;
            if (destination.origin !== window.location.origin || destination.pathname !== window.location.pathname || !target) return;

            event.preventDefault();
            syncSmoothMenuState(destination.hash);
            scrollToMenuTarget(target, () => {
                if (window.location.hash !== destination.hash) {
                    history.pushState(null, '', destination.hash);
                }
                syncSmoothMenuState();
            });
        });
        window.addEventListener('hashchange', syncSmoothMenuState);
        window.addEventListener('popstate', syncSmoothMenuState);
        syncSmoothMenuState();

        const backToTopButton = $('backToTop');
        const updateBackToTopButton = () => {
            backToTopButton.hidden = window.scrollY < 120;
        };
        window.addEventListener('scroll', updateBackToTopButton, { passive: true });
        updateBackToTopButton();
        backToTopButton.addEventListener('click', () => {
            window.scrollTo({
                top: 0,
                behavior: prefersReducedMotion.matches ? 'auto' : 'smooth'
            });
        });

        function esc(v) {
            return String(v ?? '').replace(/[&<>"']/g, (c) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            }[c]));
        }

        function syncInventoryRows(query = '', product = null) {
            const rows = document.querySelectorAll('.stock-product-row');
            const needle = String(query || '').toLocaleLowerCase().trim();
            rows.forEach((row) => {
                const rowText = (row.dataset.search || row.textContent).toLocaleLowerCase();
                const matchedProduct = product && Number(row.dataset.productId) === product.id;
                row.hidden = Boolean(needle) && !rowText.includes(needle);
                row.classList.toggle('is-linked-product', Boolean(matchedProduct));
            });
        }

        let stockPollBusy = false;
        const stockCsrfToken = <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

        function applyStockSnapshot(snapshot) {
            const nextProducts = (snapshot.products || []).map((item) => ({
                ...item,
                id: Number(item.id),
                qty: Number(item.qty),
                min_qty: Number(item.min_qty)
            }));
            const currentIds = products.map((item) => item.id).sort((a, b) => a - b);
            const nextIds = nextProducts.map((item) => item.id).sort((a, b) => a - b);
            if (currentIds.length !== nextIds.length ||
                currentIds.some((id, index) => id !== nextIds[index])) {
                location.reload();
                return;
            }

            nextProducts.forEach((fresh) => {
                const product = products.find((item) => item.id === fresh.id);
                if (!product) return;
                product.qty = fresh.qty;
                product.min_qty = fresh.min_qty;
                document.querySelectorAll('.stock-product-row[data-product-id="' + fresh.id + '"]').forEach((row) => {
                    const quantity = row.querySelector('[data-stock-qty]');
                    if (quantity) {
                        const strong = document.createElement('strong');
                        strong.textContent = fresh.qty.toLocaleString('en-US');
                        quantity.replaceChildren(strong);
                    }
                    const status = row.lastElementChild;
                    if (status) {
                        const badge = document.createElement('span');
                        badge.className = fresh.qty <= 0
                            ? 'badge badge-error'
                            : (fresh.min_qty > 0 && fresh.qty <= fresh.min_qty
                                ? 'badge badge-warning'
                                : (fresh.min_qty === 0 ? 'badge badge-outline' : 'badge badge-success'));
                        badge.textContent = fresh.qty <= 0
                            ? 'หมดสต๊อก'
                            : (fresh.min_qty > 0 && fresh.qty <= fresh.min_qty
                                ? 'ใกล้หมด'
                                : (fresh.min_qty === 0 ? 'ตั้งจุดเตือน' : 'ปกติ'));
                        status.replaceChildren(badge);
                    }
                });
            });
            renderResults($('search')?.value || '');
            const selectedQty = $('selectedProduct')?.querySelector('.stock-number strong');
            if (selected && selectedQty) selectedQty.textContent = selected.qty.toLocaleString('en-US');
            const totalPieces = nextProducts.reduce((sum, item) => sum + item.qty, 0);
            const lowProducts = nextProducts.filter((item) => item.qty <= 0 || (item.min_qty > 0 && item.qty <= item.min_qty));
            const skuStat = document.querySelector('[data-live-stat="skus"]');
            const piecesStat = document.querySelector('[data-live-stat="pieces"]');
            const lowStat = document.querySelector('[data-live-stat="low"]');
            if (skuStat) skuStat.textContent = nextProducts.length.toLocaleString('en-US');
            if (piecesStat) piecesStat.textContent = totalPieces.toLocaleString('en-US');
            if (lowStat) lowStat.textContent = lowProducts.length.toLocaleString('en-US');
            const lowCount = document.getElementById('lowStockCount');
            const lowList = document.getElementById('lowStockList');
            if (lowCount) lowCount.textContent = lowProducts.length.toLocaleString('en-US') + ' รายการ';
            if (lowList) {
                lowList.replaceChildren();
                if (!lowProducts.length) {
                    const empty = document.createElement('p');
                    empty.className = 'muted';
                    empty.textContent = 'ไม่มีสินค้าใกล้หมดหรือหมดสต๊อก';
                    lowList.append(empty);
                } else {
                    lowProducts.slice(0, 10).forEach((item) => {
                        const row = document.createElement('div'); row.className = 'low-item';
                        const icon = document.createElement('span'); icon.className = 'warning-icon'; icon.textContent = '!';
                        const details = document.createElement('div');
                        const sku = document.createElement('b'); sku.textContent = item.sku; details.append(sku);
                        const desc = document.createElement('small'); desc.textContent = (item.size_mm || '') + ' · ' + (item.grade || ''); details.append(desc);
                        const quantity = document.createElement('strong'); quantity.textContent = item.qty.toLocaleString('en-US') + ' ชิ้น';
                        const minimum = document.createElement('span');
                        minimum.className = item.min_qty > 0 ? 'badge badge-warning badge-outline' : 'badge badge-error badge-outline';
                        minimum.textContent = item.min_qty > 0
                            ? 'ขั้นต่ำ ' + item.min_qty.toLocaleString('en-US')
                            : 'ยังไม่ตั้งจุดเตือน';
                        row.append(icon, details, quantity, minimum); lowList.append(row);
                    });
                }
            }
            const updatedAt = document.getElementById('stockLiveUpdated');
            if (updatedAt) updatedAt.textContent = 'อัปเดต ' + new Date().toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' });
        }

        async function refreshStockSnapshot() {
            if (stockPollBusy || document.hidden) return;
            stockPollBusy = true;
            try {
                const response = await fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'inventory_snapshot', csrf_token: stockCsrfToken }),
                    cache: 'no-store'
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.error || 'โหลดสต๊อกล่าสุดไม่สำเร็จ');
                applyStockSnapshot(result);
            } catch (error) {
                // Retry on the next interval if the connection is temporarily unavailable.
            } finally {
                stockPollBusy = false;
            }
        }

        window.setInterval(refreshStockSnapshot, 5000);
        window.addEventListener('focus', refreshStockSnapshot);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) refreshStockSnapshot();
        });

        function renderResults(q = '') {
            const box = $('productResults');
            if (!box) return;

            const search = q.toLowerCase().trim();
            const matches = products
                .filter((p) => (p.sku + ' ' + p.size_mm + ' ' + p.grade + ' ' + p.length_mm + ' ' + p.standard_name + ' ' + p.description).toLowerCase().includes(search))
                .slice(0, 12);

            box.innerHTML = matches.map((p) => `
                <button type="button" class="result-item" data-id="${p.id}">
                    <span>
                        <b>${esc(p.sku)}</b>
                        <small>${esc(p.size_mm)} · ${esc(p.grade)}</small>
                    </span>
                    <strong class="${p.qty <= 0 || (p.min_qty > 0 && p.qty <= p.min_qty) ? 'qty-low' : ''}">${p.qty.toLocaleString('en-US')} ชิ้น</strong>
                </button>
            `).join('') || '<p class="muted">ไม่พบสินค้า</p>';

            box.querySelectorAll('[data-id]').forEach((button) => {
                button.onclick = () => choose(+button.dataset.id);
            });
        }

        function choose(id) {
            selected = products.find((p) => p.id === id);
            if (!selected) return;

            $('product_id').value = id;
            $('selectedProduct').innerHTML = `
                <div>
                    <span class="eyebrow">SELECTED ITEM</span>
                    <h3>${esc(selected.sku)}</h3>
                    <p>${esc(selected.size_mm)} · ${esc(selected.grade)}${selected.standard_name ? ' · ' + esc(selected.standard_name) : ''}</p>
                    <small>ตำแหน่ง ${esc(selected.location_code || '-')}</small>
                </div>
                <div class="stock-number">
                    <small>คงเหลือ</small>
                    <strong>${selected.qty.toLocaleString('en-US')}</strong>
                    <small>ชิ้น</small>
                </div>
            `;
            $('txnMsg').textContent = '';
            if ($('search')) $('search').value = selected.sku;
            if ($('inventorySearch')) $('inventorySearch').value = selected.sku;
            renderResults(selected.sku);
            syncInventoryRows(selected.sku, selected);
        }

        $('search')?.addEventListener('input', (e) => {
            if ($('inventorySearch')) $('inventorySearch').value = e.target.value;
            renderResults(e.target.value);
            syncInventoryRows(e.target.value);
        });
        $('inventorySearch')?.addEventListener('input', (e) => {
            if ($('search')) $('search').value = e.target.value;
            renderResults(e.target.value);
            syncInventoryRows(e.target.value);
        });
        document.querySelectorAll('.stock-product-row').forEach((row) => {
            row.addEventListener('click', (event) => {
                if (event.target.closest('button, input, form')) return;
                const productId = Number(row.dataset.productId);
                if (!productId) {
                    $('scanMsg').textContent = 'รายการนี้ยังไม่มี Part Number/JDE สำหรับทำรายการสต๊อก';
                    return;
                }
                choose(productId);
                $('scanMsg').textContent = 'เลือก ' + (selected?.sku || '') + ' จากตารางสินค้าแล้ว';
                $('txnForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        });
        renderResults();
        syncInventoryRows($('inventorySearch')?.value || '');

        const transactionSummary = $('transactionSummary');
        const transactionRows = $('transactionRows');
        const transactionLiveStatus = $('transactionLiveStatus');
        const transactionPagination = $('transactionPagination');
        let refreshingTransactions = false;
        const transactionCell = (value) => {
            const cell = document.createElement('td');
            cell.textContent = value == null ? '' : String(value);
            return cell;
        };
        const transactionSubcell = (parent, value) => {
            const subcell = document.createElement('small');
            subcell.className = 'subcell';
            subcell.textContent = value;
            parent.append(subcell);
        };
        const renderTransactions = (rows, manager) => {
            if (!rows.length) {
                const row = document.createElement('tr');
                const cell = transactionCell('ยังไม่มีประวัติรายการ');
                cell.colSpan = manager ? 8 : 7;
                cell.className = 'muted';
                row.append(cell);
                transactionRows.replaceChildren(row);
                return;
            }

            transactionRows.replaceChildren(...rows.map((transaction) => {
                const row = document.createElement('tr');
                row.dataset.transactionId = transaction.id;
                if (manager) {
                    const selection = transactionCell('');
                    const checkbox = document.createElement('input');
                    checkbox.className = 'select-log-row';
                    checkbox.type = 'checkbox';
                    checkbox.value = transaction.id;
                    checkbox.setAttribute('aria-label', 'เลือก log ประวัติรับเข้าและเบิกออก');
                    selection.append(checkbox);
                    row.append(selection);
                }

                row.append(transactionCell(transaction.created_at));
                const typeCell = transactionCell('');
                const badge = document.createElement('span');
                badge.className = `badge ${transaction.txn_type === 'OUT' ? 'badge-warning' : 'badge-success'} badge-outline`;
                badge.textContent = transaction.txn_type === 'OUT' ? 'เบิกออก' : (transaction.txn_type === 'IN' ? 'รับเข้า' : 'ปรับยอด');
                typeCell.append(badge);
                row.append(typeCell);
                row.append(transactionCell(transaction.sku));

                const quantity = transactionCell(Number(transaction.qty).toLocaleString('en-US'));
                if (transaction.note) transactionSubcell(quantity, transaction.note);
                row.append(quantity);
                row.append(transactionCell(Number(transaction.balance_after).toLocaleString('en-US')));

                const user = transactionCell(transaction.full_name);
                transactionSubcell(user, transaction.username);
                row.append(user);
                row.append(transactionCell(transaction.job_ref));
                return row;
            }));
        };
        const renderTransactionPagination = (page, pageCount) => {
            transactionPagination.hidden = pageCount <= 1;
            transactionPagination.replaceChildren();
            if (page > 1) {
                const previous = document.createElement('a');
                previous.className = 'btn btn-outline btn-sm';
                previous.href = `index.php?txn_page=${page - 1}#history`;
                previous.textContent = '‹ ก่อนหน้า';
                transactionPagination.append(previous);
            }
            const label = document.createElement('span');
            label.textContent = `หน้า ${page.toLocaleString('en-US')} จาก ${pageCount.toLocaleString('en-US')}`;
            transactionPagination.append(label);
            if (page < pageCount) {
                const next = document.createElement('a');
                next.className = 'btn btn-outline btn-sm';
                next.href = `index.php?txn_page=${page + 1}#history`;
                next.textContent = 'ถัดไป ›';
                transactionPagination.append(next);
            }
        };
        const refreshTransactions = async () => {
            if (!transactionRows || refreshingTransactions || document.hidden
                || transactionRows.querySelector('.select-log-row:checked')) return;
            refreshingTransactions = true;
            try {
                const response = await fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'live_transactions',
                        page: transactionSummary.dataset.page,
                        csrf_token: $('txnForm').querySelector('[name="csrf_token"]').value
                    })
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.error || 'โหลดประวัติรายการไม่สำเร็จ');

                const existingIds = [...transactionRows.querySelectorAll('tr[data-transaction-id]')].map((row) => row.dataset.transactionId);
                const incomingIds = result.transactions.map((transaction) => String(transaction.id));
                if (JSON.stringify(existingIds) !== JSON.stringify(incomingIds)) {
                    renderTransactions(result.transactions, transactionSummary.dataset.manager === '1');
                }
                transactionSummary.dataset.page = result.page;
                $('transactionPageInfo').textContent =
                    `หน้า ${Number(result.page).toLocaleString('en-US')} / ${Number(result.page_count).toLocaleString('en-US')} · เลือกรายการในหน้านี้เพื่อลบ`;
                $('transactionTotalCount')?.replaceChildren(document.createTextNode(Number(result.total).toLocaleString('en-US')));
                renderTransactionPagination(result.page, result.page_count);
                transactionLiveStatus.textContent = `อัปเดต ${new Date().toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' })}`;
            } catch (error) {
                transactionLiveStatus.textContent = 'อัปเดตไม่สำเร็จ: ' + error.message;
            } finally {
                refreshingTransactions = false;
            }
        };
        if (transactionRows) {
            refreshTransactions();
            window.setInterval(refreshTransactions, 10000);
        }

        const pendingRequestBadge = $('pendingStockRequestCount');
        let refreshingPendingRequestCount = false;
        const refreshPendingRequestCount = async () => {
            if (!pendingRequestBadge || refreshingPendingRequestCount || document.hidden) return;
            refreshingPendingRequestCount = true;
            try {
                const response = await fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'pending_stock_request_count',
                        csrf_token: $('txnForm').querySelector('[name="csrf_token"]').value
                    })
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.error || 'โหลดจำนวนคำขอไม่สำเร็จ');
                pendingRequestBadge.textContent = Number(result.count).toLocaleString('en-US');
            } catch (error) {
                transactionLiveStatus.textContent = 'ตรวจสอบคำขอสต๊อกไม่สำเร็จ: ' + error.message;
            } finally {
                refreshingPendingRequestCount = false;
            }
        };
        if (pendingRequestBadge) {
            refreshPendingRequestCount();
            window.setInterval(refreshPendingRequestCount, 10000);
        }

        $('type').addEventListener('change', () => {
            const isAdjust = $('type').value === 'ADJUST';
            $('qty').min = isAdjust ? '0' : '1';
            $('qtyLabel').textContent = isAdjust ? 'ยอดคงเหลือใหม่ (ชิ้น)' : 'จำนวน (ชิ้น)';
            if (!isAdjust && Number($('qty').value) < 1) $('qty').value = '1';
        });

        $('txnForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!selected) {
                $('txnMsg').textContent = 'กรุณาเลือกสินค้าก่อน';
                return;
            }

            const data = Object.fromEntries(new FormData(e.target).entries());
            data.action = 'transaction';
            $('txnMsg').textContent = 'กำลังบันทึก...';

            try {
                const response = await fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });

                const json = await parseApiResponse(response, 'ทำรายการไม่สำเร็จ');

                if (json.status === 'PENDING') {
                    $('txnMsg').textContent = `ส่งคำขอสำเร็จ เลขที่คำขอ #${json.request_id} · รอผู้จัดการอนุมัติก่อนเปลี่ยนยอดสต๊อก`;
                    $('txnForm').querySelector('button[type="submit"]').disabled = true;
                    setTimeout(() => location.reload(), 1800);
                    return;
                }

                $('txnMsg').textContent = 'บันทึกสำเร็จ เลขที่รายการ #' + json.id + ' · คงเหลือ ' + json.balance_after + ' ชิ้น';
                setTimeout(() => location.reload(), 1000);
            } catch (error) {
                $('txnMsg').textContent = error.message;
            }
        });

        function stopCameraScan() {
            if (scanFrame !== null) {
                cancelAnimationFrame(scanFrame);
                scanFrame = null;
            }
            if (cameraStream) {
                cameraStream.getTracks().forEach((track) => track.stop());
                cameraStream = null;
            }

            const video = $('reader').querySelector('video');
            if (video) video.srcObject = null;
            $('reader').replaceChildren();
            $('stopScanBtn').hidden = true;
            $('scanBtn').disabled = false;
        }

        function cameraErrorMessage(error) {
            if (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError') {
                return 'ไม่ได้รับอนุญาตให้ใช้กล้อง โปรดอนุญาต Camera ในการตั้งค่าเว็บไซต์แล้วลองอีกครั้ง';
            }
            if (error.name === 'NotFoundError' || error.name === 'DevicesNotFoundError') {
                return 'ไม่พบกล้องที่ใช้งานได้บนอุปกรณ์นี้';
            }
            if (error.name === 'NotReadableError' || error.name === 'TrackStartError') {
                return 'กล้องกำลังถูกใช้งานโดยแอปอื่น โปรดปิดแอปที่ใช้กล้องแล้วลองใหม่';
            }
            if (error.name === 'OverconstrainedError' || error.name === 'ConstraintNot satisfied') {
                return 'เปิดกล้องหลังไม่ได้ โปรดลองใช้กล้องอีกตัวหรือค้นหาสินค้าด้วย SKU';
            }
            return 'เปิดกล้องไม่สำเร็จ: ' + (error.message || 'โปรดตรวจสอบสิทธิ์และการตั้งค่ากล้อง');
        }

        function scanQrFrame(video, canvas, context) {
            if (!cameraStream || video.readyState < HTMLMediaElement.HAVE_CURRENT_DATA) {
                scanFrame = requestAnimationFrame(() => scanQrFrame(video, canvas, context));
                return;
            }

            const now = performance.now();
            if (now - lastScanAt >= 120) {
                lastScanAt = now;
                const scale = Math.min(1, 640 / video.videoWidth);
                canvas.width = Math.round(video.videoWidth * scale);
                canvas.height = Math.round(video.videoHeight * scale);

                try {
                    context.drawImage(video, 0, 0, canvas.width, canvas.height);
                    const image = context.getImageData(0, 0, canvas.width, canvas.height);
                    const result = window.jsQR(image.data, image.width, image.height, {
                        inversionAttempts: 'attemptBoth'
                    });

                    if (result?.data) {
                        const value = result.data.trim();
                        stopCameraScan();
                        $('scanMsg').textContent = 'สแกนได้: ' + value;

                        const product = products.find((item) =>
                            item.sku.toLowerCase() === value.toLowerCase() || value.includes(item.sku)
                        );
                        if (product) {
                            choose(product.id);
                            const actionLabel = $('type').value === 'IN'
                                ? 'กรอกจำนวนรับเข้า'
                                : ($('type').value === 'ADJUST' ? 'กรอกยอดคงเหลือใหม่' : 'กรอกจำนวนเพื่อเบิก');
                            $('scanMsg').textContent = 'เลือก ' + product.sku + ' แล้ว · ' + actionLabel;
                            requestAnimationFrame(() => {
                                $('txnForm').scrollIntoView({
                                    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                                    block: 'center'
                                });
                            });
                        } else {
                            $('search').value = value;
                            renderResults(value);
                            syncInventoryRows(value);
                            $('scanMsg').textContent = 'สแกนแล้ว กรุณาเลือกสินค้าที่ตรงกัน';
                        }
                        return;
                    }
                } catch (error) {
                    stopCameraScan();
                    $('scanMsg').textContent = 'อ่านภาพจากกล้องไม่สำเร็จ: ' + error.message;
                    return;
                }
            }

            scanFrame = requestAnimationFrame(() => scanQrFrame(video, canvas, context));
        }

        $('scanBtn')?.addEventListener('click', async () => {
            const message = $('scanMsg');
            const button = $('scanBtn');
            button.disabled = true;

            if (!window.isSecureContext) {
                message.textContent = 'เบราว์เซอร์บล็อกกล้องในที่อยู่นี้ โปรดเปิดเว็บผ่าน HTTPS (localhost ใช้ได้เฉพาะบนเครื่องที่รันเว็บ ไม่ใช่ localhost บนมือถือ)';
                button.disabled = false;
                return;
            }
            if (!navigator.mediaDevices?.getUserMedia) {
                message.textContent = 'เบราว์เซอร์นี้ไม่รองรับการเปิดกล้อง กรุณาใช้ Chrome/Safari รุ่นล่าสุดหรือค้นหาด้วย SKU';
                button.disabled = false;
                return;
            }
            if (typeof window.jsQR !== 'function') {
                message.textContent = 'โหลดตัวอ่าน QR ไม่สำเร็จ โปรดตรวจสอบอินเทอร์เน็ตแล้วรีเฟรชหน้า หรือค้นหาด้วย SKU';
                button.disabled = false;
                return;
            }

            message.textContent = 'กำลังขออนุญาตใช้กล้อง...';
            try {
                cameraStream = await navigator.mediaDevices.getUserMedia({
                    audio: false,
                    video: {
                        facingMode: { ideal: 'environment' },
                        width: { ideal: 1280 },
                        height: { ideal: 720 }
                    }
                });

                const video = document.createElement('video');
                video.setAttribute('playsinline', '');
                video.muted = true;
                video.autoplay = true;
                video.srcObject = cameraStream;
                video.className = 'scan-video';
                $('reader').replaceChildren(video);
                await video.play();

                const canvas = document.createElement('canvas');
                const context = canvas.getContext('2d', { willReadFrequently: true });
                if (!context) throw new Error('เบราว์เซอร์ไม่สามารถอ่านภาพจากกล้องได้');

                lastScanAt = 0;
                $('stopScanBtn').hidden = false;
                message.textContent = 'กำลังสแกน... จ่อกล้องไปที่ QR Code';
                scanFrame = requestAnimationFrame(() => scanQrFrame(video, canvas, context));
            } catch (error) {
                stopCameraScan();
                message.textContent = error.name === 'Error'
                    ? error.message
                    : cameraErrorMessage(error);
            }
        });

        $('stopScanBtn')?.addEventListener('click', () => {
            stopCameraScan();
            $('scanMsg').textContent = 'หยุดสแกนแล้ว';
        });

        <?php if ($manager): ?>
            $('clearStockBtn').onclick = () => $('clearStockDialog').showModal();
            $('closeClearStockDialog').onclick = () => $('clearStockDialog').close();
            $('confirmClearStock').addEventListener('change', (e) => {
                $('confirmClearStockBtn').disabled = !e.target.checked;
            });
            $('clearStockDialog').addEventListener('close', () => {
                $('clearStockForm').reset();
                $('confirmClearStockBtn').disabled = true;
                $('clearStockMsg').textContent = '';
            });
            $('clearStockForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                if (!$('confirmClearStock').checked) return;

                const button = $('confirmClearStockBtn');
                const message = $('clearStockMsg');
                button.disabled = true;
                message.textContent = 'กำลังเคลียร์สต๊อก...';
                try {
                    const response = await fetch('api.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            action: 'clear_all_stock',
                            csrf_token: <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>
                        })
                    });
                    const json = await response.json();
                    if (!response.ok) throw new Error(json.error || 'เคลียร์สต๊อกไม่สำเร็จ');

                    message.textContent = json.cleared
                        ? `เคลียร์สต๊อกสำเร็จ ${json.cleared.toLocaleString('en-US')} SKU รวม ${json.units.toLocaleString('en-US')} ชิ้น`
                        : 'ไม่มีสินค้าคงเหลือให้เคลียร์';
                    setTimeout(() => location.reload(), 1200);
                } catch (error) {
                    message.textContent = error.message;
                    button.disabled = !$('confirmClearStock').checked;
                }
            });

            $('importProductsBtn').onclick = () => $('importDialog').showModal();
            $('closeImportDialog').onclick = () => $('importDialog').close();
            $('importForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                const formData = new FormData(e.target);
                formData.append('action', 'import_products');
                const message = $('importMsg');
                message.textContent = 'กำลังตรวจสอบและนำเข้า...';

                try {
                    const response = await fetch('api.php', { method: 'POST', body: formData });
                    const json = await response.json();
                    if (!response.ok) {
                        const details = Array.isArray(json.errors) ? '\n' + json.errors.join('\n') : '';
                        throw new Error((json.error || 'นำเข้าไม่สำเร็จ') + details);
                    }

                    message.textContent = `ซิงก์สำเร็จ ${json.imported} รายการ · ซ่อนรายการเดิม ${json.archived || 0} รายการ โดยเก็บยอดและประวัติไว้`;
                    setTimeout(() => location.reload(), 1200);
                } catch (error) {
                    message.textContent = error.message;
                }
            });

            $('newProductBtn').onclick = () => $('productDialog').showModal();
            $('closeProductDialog').onclick = () => $('productDialog').close();
            $('closeQrLabelDialog').onclick = () => $('qrLabelDialog').close();

            const printSelectedQrButton = $('printSelectedQrBtn');
            const selectAllQrProducts = $('selectAllQrProducts');
            const updateQrSelection = () => {
                const checkboxes = [...document.querySelectorAll('.select-qr-product')];
                const selectedCount = checkboxes.filter((checkbox) => checkbox.checked).length;
                printSelectedQrButton.disabled = selectedCount === 0;
                printSelectedQrButton.textContent = `พิมพ์ QR ที่เลือก (${selectedCount.toLocaleString('en-US')})`;
                selectAllQrProducts.checked = checkboxes.length > 0 && selectedCount === checkboxes.length;
                selectAllQrProducts.indeterminate = selectedCount > 0 && selectedCount < checkboxes.length;
            };
            selectAllQrProducts.addEventListener('change', () => {
                document.querySelectorAll('.select-qr-product').forEach((checkbox) => {
                    checkbox.checked = selectAllQrProducts.checked;
                });
                updateQrSelection();
            });
            document.querySelectorAll('.select-qr-product').forEach((checkbox) => {
                checkbox.addEventListener('change', updateQrSelection);
            });
            printSelectedQrButton.addEventListener('click', () => {
                const ids = [...document.querySelectorAll('.select-qr-product:checked')]
                    .map((checkbox) => Number(checkbox.value));
                openQrLabels(ids);
            });

            document.querySelectorAll('.min-stock-form').forEach((form) => {
                form.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const button = form.querySelector('button[type="submit"]');
                    const minQty = Number(form.elements.min_qty.value);
                    button.disabled = true;
                    try {
                        const response = await fetch('api.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                action: 'update_min_qty',
                                product_id: Number(form.dataset.productId),
                                min_qty: minQty,
                                csrf_token: form.elements.csrf_token.value
                            })
                        });
                        const json = await response.json();
                        if (!response.ok) throw new Error(json.error || 'บันทึกจุดเตือนไม่สำเร็จ');
                        location.reload();
                    } catch (error) {
                        button.disabled = false;
                        window.alert(error.message);
                    }
                });
            });

            function openQrLabels(productIds) {
                const message = $('qrLabelMsg');
                const labelList = $('qrLabelList');
                labelList.replaceChildren();
                message.textContent = '';

                if (typeof window.QRCode !== 'function') {
                    message.textContent = 'โหลดตัวสร้าง QR ไม่สำเร็จ โปรดตรวจสอบอินเทอร์เน็ตแล้วรีเฟรชหน้า';
                    $('qrLabelDialog').showModal();
                    return;
                }

                try {
                    productIds.forEach((productId) => {
                        const product = products.find((item) => item.id === productId);
                        if (!product) {
                            throw new Error('ไม่พบข้อมูลสินค้า ID ' + productId);
                        }

                        const label = document.createElement('div');
                        label.className = 'qr-label';
                        const info = document.createElement('div');
                        info.className = 'qr-label-info';
                        const sku = document.createElement('strong');
                        sku.textContent = product.sku;
                        const description = document.createElement('span');
                        description.textContent = `${product.size_mm} × ${product.length_mm} mm · ${product.grade}${product.standard_name ? ' · ' + product.standard_name : ''}`;
                        const location = document.createElement('span');
                        location.textContent = 'ตำแหน่ง: ' + (product.location_code || '-');
                        const code = document.createElement('div');
                        code.className = 'qr-code';
                        code.setAttribute('aria-label', 'QR Code ของ ' + product.sku);
                        info.append(sku, description, location);
                        label.append(info, code);
                        labelList.append(label);
                        new window.QRCode(code, {
                            text: product.sku,
                            width: 240,
                            height: 240,
                            colorDark: '#102a43',
                            colorLight: '#ffffff',
                            correctLevel: window.QRCode.CorrectLevel.M
                        });
                    });
                    $('qrLabelNote').textContent = 'QR นี้บันทึก SKU เพื่อใช้ค้นหาสินค้าในระบบ · ' + productIds.length.toLocaleString('en-US') + ' รายการ';
                    $('qrLabelDialog').showModal();
                } catch (error) {
                    labelList.replaceChildren();
                    message.textContent = 'สร้าง QR ไม่สำเร็จ: ' + error.message;
                    $('qrLabelDialog').showModal();
                }
            }

            document.querySelectorAll('.generate-qr-btn').forEach((button) => {
                button.addEventListener('click', () => {
                    openQrLabels([Number(button.dataset.qrId)]);
                });
            });
            document.addEventListener('DOMContentLoaded', () => {
                if (products.length && typeof window.QRCode === 'function' && $('shelfQrCode')) {
                    new window.QRCode($('shelfQrCode'), {
                        text: products[0].sku,
                        width: 150,
                        height: 150,
                        colorDark: '#102a43',
                        colorLight: '#ffffff',
                        correctLevel: window.QRCode.CorrectLevel.M
                    });
                }
            }, { once: true });
            $('printQrLabelBtn').onclick = () => window.print();
            $('productForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                const data = Object.fromEntries(new FormData(e.target).entries());
                data.action = 'create_product';

                try {
                    const response = await fetch('api.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(data)
                    });

                    const json = await response.json();
                    if (!response.ok) throw new Error(json.error || 'บันทึกไม่สำเร็จ');

                    $('productMsg').textContent = 'บันทึกแล้ว';
                    location.reload();
                } catch (error) {
                    $('productMsg').textContent = error.message;
                }
            });
        <?php endif; ?>
    </script>
    <?php if ($manager) require __DIR__ . '/log_scripts.php'; ?>
</body>
</html>
