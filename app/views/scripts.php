<?php if (!defined('APP_BOOTSTRAPPED')) { http_response_code(404); exit; } ?>
<?php
$transactionProductDetails = [];
foreach ($completeCatalog as $entry) {
    if ($entry['product'] === null) {
        continue;
    }

    $productId = (int) $entry['product']['id'];
    if (isset($transactionProductDetails[$productId])) {
        continue;
    }

    $transactionProductDetails[$productId] = [
        'excel_no' => $entry['excel_no'],
        'display_size' => $entry['display_size'],
        'diameter_mm' => $entry['diameter_mm'],
        'length_mm' => $entry['length_mm'],
        'material_line' => $entry['material_line'],
        'coating_label' => $entry['coating_label'],
        'coating_class' => $entry['coating_class'],
        'thread' => $entry['thread'],
        'nut_display' => $entry['nut_display'],
        'washer_display' => $entry['washer_display'],
        'part_number' => $entry['part_number'],
        'jde' => $entry['jde'],
        'short_description' => $entry['short_description'],
        'shelf_location' => $entry['shelf_location'],
        'unit_label' => $entry['unit_label'],
    ];
}
?>
    <script nonce="<?= h(APP_CSP_NONCE) ?>">
        const products = <?= json_encode(
            array_map(function ($p) use ($transactionProductDetails) {
                return [
                    'id' => (int) $p['id'],
                    'sku' => $p['sku'],
                    'jde' => $p['jde'] ?? '',
                    'size_mm' => $p['size_mm'],
                    'diameter_mm' => $p['diameter_mm'] === null ? null : (float) $p['diameter_mm'],
                    'length_mm' => (float) $p['length_mm'],
                    'grade' => $p['grade'],
                    'standard_name' => $p['standard_name'],
                    'description' => $p['description'],
                    'short_description' => $p['short_description'] ?? '',
                    'coating' => $p['coating'] ?? '',
                    'qty' => (int) $p['qty'],
                    'min_qty' => (int) $p['min_qty'],
                    'location_code' => $p['location_code'] ?? '',
                    'shelf_location' => $p['shelf_location'] ?? '',
                    'active' => (int) $p['active'],
                    'catalog' => $transactionProductDetails[(int) $p['id']] ?? [],
                ];
            }, $products),
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
        ) ?>;
        const qrLabelSettings = <?= json_encode($qrLabelSettings, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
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

        // The list holds one page of the server's results, so typing narrows that page only
        // and the note below the box offers the search through every item.
        const inventoryQuery = ($('inventorySearch')?.defaultValue || '').trim();
        function filterInventoryPage(query) {
            const needle = query.toLocaleLowerCase().trim();
            const typing = needle !== '' && needle !== inventoryQuery.toLocaleLowerCase();
            const rows = [...document.querySelectorAll('.stock-product-row')];
            rows.forEach((row) => {
                row.hidden = typing && !matchesSearch(row.dataset.search || row.textContent, row.dataset.no, needle);
            });
            const note = $('inventorySearchNote');
            if (!note) return;
            note.hidden = !typing;
            $('inventorySearchCount').textContent = 'ในหน้านี้พบ ' + rows.filter((row) => !row.hidden).length + ' รายการ';
        }

        // Same rules as search_no() / search_is_no() in awarded.php.
        const searchNo = (query) => (/^no\.?\s*(\d+)(?:\s*·.*)?$/i.exec(query.trim()) || [])[1] || '';
        const isSearchedNo = (no, query) => Boolean(no) && String(no).trim() === (searchNo(query) || query.trim());
        function matchesSearch(text, no, query) {
            return searchNo(query)
                ? isSearchedNo(no, query)
                : text.toLocaleLowerCase().includes(query.toLocaleLowerCase().trim());
        }

        let stockPollBusy = false;
        const stockCsrfToken = <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

        function applyStockSnapshot(snapshot) {
            const catalogById = new Map(products.map((item) => [item.id, item.catalog]));
            const nextProducts = (snapshot.products || []).map((item) => ({
                ...item,
                catalog: item.catalog || catalogById.get(Number(item.id)) || (item.no ? { excel_no: item.no } : undefined),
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
                    const status = row.querySelector('[data-stock-status]');
                    if (status) {
                        const badge = document.createElement('span');
                        badge.className = fresh.qty <= 0
                            ? 'badge badge-error'
                            : (fresh.min_qty > 0 && fresh.qty <= fresh.min_qty
                                ? 'badge badge-warning'
                                : 'badge badge-success');
                        badge.textContent = fresh.qty <= 0
                            ? 'หมดสต๊อก'
                            : (fresh.min_qty > 0 && fresh.qty <= fresh.min_qty
                                ? 'ใกล้หมด'
                                : 'ปกติ');
                        status.replaceChildren(badge);
                    }
                });
            });
            renderResults($('search')?.value || '');
            const selectedQty = $('selectedProduct')?.querySelector('.stock-number strong');
            if (selected && selectedQty) selectedQty.textContent = selected.qty.toLocaleString('en-US');
            const selectedStatus = $('selectedProduct')?.querySelector('[data-selected-stock-status]');
            if (selectedStatus && selected) {
                selectedStatus.className = selected.qty <= 0
                    ? 'badge badge-error'
                    : (selected.min_qty > 0 && selected.qty <= selected.min_qty
                        ? 'badge badge-warning'
                        : 'badge badge-success');
                selectedStatus.textContent = selected.qty <= 0
                    ? 'หมดสต๊อก'
                    : (selected.min_qty > 0 && selected.qty <= selected.min_qty
                        ? 'ใกล้หมด'
                        : 'ปกติ');
            }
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
                        const icon = document.createElement('span'); icon.className = 'warning-icon'; const iconGlyph = document.createElement('i'); iconGlyph.className = 'fa-solid fa-triangle-exclamation text-sm'; iconGlyph.setAttribute('aria-hidden', 'true'); icon.append(iconGlyph);
                        const details = document.createElement('div');
                        const sku = document.createElement('b'); sku.className = 'sku-no'; if (item.catalog?.excel_no) sku.dataset.no = item.catalog.excel_no; sku.textContent = item.sku; details.append(sku);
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

            const matches = products
                .filter((p) => matchesSearch([
                    p.sku, p.jde, p.size_mm, p.grade, p.length_mm, p.standard_name, p.short_description, p.coating, p.description
                ].join(' '), p.catalog?.excel_no, q) || isSearchedNo(p.catalog?.excel_no, q))
                .sort((a, b) => isSearchedNo(b.catalog?.excel_no, q) - isSearchedNo(a.catalog?.excel_no, q))
                .slice(0, 12);

            box.innerHTML = matches.map((p) => {
                const catalog = p.catalog || {};
                const summary = [
                    catalog.display_size || p.size_mm,
                    catalog.material_line || p.grade,
                    catalog.coating_label,
                    catalog.jde || p.jde ? 'JDE ' + (catalog.jde || p.jde) : ''
                ].filter(Boolean).map(esc).join(' · ');
                return `
                    <button type="button" class="result-item" data-id="${p.id}">
                        <span>
                            <b class="sku-no"${p.catalog?.excel_no ? ` data-no="${esc(p.catalog.excel_no)}"` : ''}>${esc(p.sku)}</b>
                            <small>${summary}</small>
                        </span>
                        <strong class="${p.qty <= 0 || (p.min_qty > 0 && p.qty <= p.min_qty) ? 'qty-low' : ''}">${p.qty.toLocaleString('en-US')} ชิ้น</strong>
                    </button>
                `;
            }).join('') || '<p class="muted">ไม่พบสินค้า</p>';

            box.querySelectorAll('[data-id]').forEach((button) => {
                button.onclick = () => choose(+button.dataset.id);
            });
        }

        function choose(id) {
            selected = products.find((p) => p.id === id);
            if (!selected) return;

            const catalog = selected.catalog || {};
            const coatingTags = [
                catalog.coating_label
                    ? `<span class="coating-tag ${esc(catalog.coating_class || 'coating-other')}">${esc(catalog.coating_label)}</span>`
                    : '',
                catalog.thread ? `<span class="item-spec-tag">${esc(catalog.thread)}</span>` : '',
                catalog.nut_display ? `<span class="item-spec-tag">${esc(catalog.nut_display)}</span>` : '',
                catalog.washer_display ? `<span class="item-spec-tag">${esc(catalog.washer_display)}</span>` : ''
            ].filter(Boolean).join('');
            const selectedStatusClass = selected.qty <= 0
                ? 'badge-error'
                : (selected.min_qty > 0 && selected.qty <= selected.min_qty ? 'badge-warning' : 'badge-success');
            const selectedStatusText = selected.qty <= 0
                ? 'หมดสต๊อก'
                : (selected.min_qty > 0 && selected.qty <= selected.min_qty ? 'ใกล้หมด' : 'ปกติ');

            $('product_id').value = id;
            const productLocationForm = $('productLocationForm');
            if (productLocationForm) {
                $('locationProductId').value = String(id);
                $('locationCode').value = selected.location_code || '';
                $('shelfLocation').value = selected.shelf_location || '';
                $('productActive').value = String(selected.active);
                $('locationCode').disabled = false;
                $('shelfLocation').disabled = false;
                $('productActive').disabled = false;
                $('productLocationMsg').textContent = '';
                $('saveProductLocationBtn').disabled = false;
            }
            $('selectedProduct').innerHTML = `
                <div class="selected-item-details min-w-0 flex-1">
                    <span class="eyebrow">SELECTED ITEM · SKU ${esc(selected.sku)}</span>
                    <div class="inventory-item-main grid gap-2">
                        <strong class="inventory-item-size">${esc(catalog.display_size || selected.size_mm || '-')}</strong>
                        <span class="inventory-item-material">${esc(catalog.material_line || selected.grade || '-')}</span>
                        ${coatingTags ? `<div class="inventory-item-tags">${coatingTags}</div>` : ''}
                        ${(catalog.short_description || selected.short_description) ? `<small class="inventory-item-short-description">${esc(catalog.short_description || selected.short_description)}</small>` : ''}
                        <div class="inventory-item-identifiers">
                            <div class="inventory-item-jde">
                                <small>JDE</small>
                                <strong>${esc(catalog.jde || selected.jde || '-')}</strong>
                            </div>
                            <div class="inventory-item-part-number">
                                <small>No.</small>
                                <strong>${esc(catalog.excel_no || '-')}</strong>
                            </div>
                        </div>
                        <div class="inventory-item-location">ตำแหน่งคลัง: <strong>${esc(catalog.shelf_location || selected.shelf_location || '-')}</strong></div>
                    </div>
                </div>
                <div class="stock-number">
                    <small>คงเหลือ (${esc(catalog.unit_label || 'ชิ้น')})</small>
                    <strong data-selected-qty>${selected.qty.toLocaleString('en-US')}</strong>
                    <span class="badge ${selectedStatusClass}" data-selected-stock-status>${selectedStatusText}</span>
                </div>
            `;
            window.showCertificates?.(selected.id);
            $('txnMsg').textContent = '';
            if ($('search')) $('search').value = selected.sku;
            renderResults(selected.sku);
            document.querySelectorAll('.stock-product-row').forEach((row) => {
                row.classList.toggle('is-linked-product', Number(row.dataset.productId) === selected.id);
            });
        }

        $('search')?.addEventListener('input', (e) => renderResults(e.target.value));
        // After an item is chosen the box shows its SKU: start the next search from an empty box.
        const startNextSearch = () => {
            if (!selected || $('search').value !== selected.sku) return;
            $('search').value = '';
            renderResults();
        };
        $('search')?.addEventListener('focus', startNextSearch);
        $('search')?.addEventListener('click', startNextSearch);
        $('openInventoryFilterBtn')?.addEventListener('click', () => $('inventoryFilterDialog').showModal());
        $('closeInventoryFilterDialog')?.addEventListener('click', () => $('inventoryFilterDialog').close());
        $('inventorySearch')?.addEventListener('input', (e) => {
            filterInventoryPage(e.target.value);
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
                cell.colSpan = manager ? 9 : 8;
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
                badge.className = `badge ${transaction.txn_type === 'OUT' ? 'badge-warning' : (transaction.txn_type === 'IN' ? 'badge-success' : 'badge-info')} badge-soft`;
                badge.textContent = transaction.txn_type === 'OUT' ? 'เบิกออก' : (transaction.txn_type === 'IN' ? 'รับเข้า' : 'ปรับยอด');
                typeCell.append(badge);
                row.append(typeCell);
                const skuCell = transactionCell('');
                skuCell.className = 'font-semibold';
                const skuText = document.createElement('span'); skuText.className = 'sku-no'; if (transaction.no) skuText.dataset.no = transaction.no; skuText.textContent = transaction.sku;
                skuCell.append(skuText);
                row.append(skuCell);

                const poCell = transactionCell(transaction.po_no);
                poCell.className = 'log-po whitespace-nowrap font-semibold';
                row.append(poCell);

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
                previous.textContent = 'ก่อนหน้า';
                transactionPagination.append(previous);
            }
            const label = document.createElement('span');
            label.textContent = `หน้า ${page.toLocaleString('en-US')} จาก ${pageCount.toLocaleString('en-US')}`;
            transactionPagination.append(label);
            if (page < pageCount) {
                const next = document.createElement('a');
                next.className = 'btn btn-outline btn-sm';
                next.href = `index.php?txn_page=${page + 1}#history`;
                next.textContent = 'ถัดไป';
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

        $('productLocationForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!selected) {
                $('productLocationMsg').textContent = 'กรุณาเลือกสินค้าก่อน';
                return;
            }

            const form = e.currentTarget;
            const button = $('saveProductLocationBtn');
            const message = $('productLocationMsg');
            const data = Object.fromEntries(new FormData(form).entries());
            data.action = 'update_product_location';
            button.disabled = true;
            message.textContent = 'กำลังบันทึก...';
            let saved = false;

            try {
                const response = await fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                await parseApiResponse(response, 'บันทึกตำแหน่งและสถานะไม่สำเร็จ');
                message.textContent = 'บันทึกตำแหน่งและสถานะแล้ว';
                saved = true;
                window.setTimeout(() => location.reload(), 900);
            } catch (error) {
                message.textContent = error.message;
            } finally {
                if (!saved) button.disabled = false;
            }
        });

        const isManager = <?= $manager ? 'true' : 'false' ?>;
        const requesterName = <?= json_encode((string) $u['full_name'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const txnKinds = {
            OUT: { name: 'เบิกออก', icon: 'fa-arrow-up-from-bracket', change: 'จำนวนที่เบิก' },
            IN: { name: 'รับเข้า', icon: 'fa-truck-ramp-box', change: 'จำนวนที่รับ' },
            ADJUST: { name: 'ปรับยอด', icon: 'fa-calculator', change: 'ส่วนต่าง' }
        };
        const signed = (value) => (value > 0 ? '+' : (value < 0 ? '−' : '')) + Math.abs(value).toLocaleString('en-US');
        let pendingTxn = null;
        let savingTxn = false;

        // Fills the dialog from the exact data that will be sent.
        function showTxnConfirm(data, notice = '') {
            const kind = txnKinds[data.type];
            const catalog = selected.catalog || {};
            const unit = catalog.unit_label || 'ชิ้น';
            const qty = Number(data.qty);
            const before = selected.qty;
            const after = data.type === 'OUT' ? before - qty : (data.type === 'IN' ? before + qty : qty);
            const notEnough = data.type === 'OUT' && after < 0;
            pendingTxn = { data, before };

            $('txnConfirmDialog').dataset.txnType = data.type;
            $('txnConfirmIcon').className = `fa-solid ${kind.icon} text-xl`;
            $('txnConfirmTitle').textContent = isManager ? `ยืนยัน${kind.name}ใช่ไหม` : `ส่งคำขอ${kind.name}ใช่ไหม`;
            $('txnConfirmBefore').textContent = before.toLocaleString('en-US');
            $('txnConfirmChangeLabel').textContent = kind.change;
            $('txnConfirmChange').textContent = signed(after - before);
            $('txnConfirmAfterLabel').textContent = isManager ? 'คงเหลือหลังบันทึก' : 'คงเหลือหลังอนุมัติ';
            $('txnConfirmAfter').textContent = after.toLocaleString('en-US');
            $('txnConfirmOk').textContent = isManager ? `ยืนยัน${kind.name}` : 'ยืนยันส่งคำขอ';
            $('txnConfirmOk').disabled = notEnough;

            const warnings = [];
            if (notice) warnings.push(notice);
            if (notEnough) warnings.push(`สต๊อกไม่พอ คงเหลือ ${before.toLocaleString('en-US')} ${unit}`);
            else if (after === before) warnings.push('ยอดใหม่เท่ากับยอดเดิม');
            else if (after === 0) warnings.push('หลังทำรายการนี้สินค้าจะหมดสต๊อก');
            else if (data.type !== 'IN' && selected.min_qty > 0 && after <= selected.min_qty) {
                warnings.push(`ยอดจะเหลือไม่เกินจุดเตือน (${selected.min_qty.toLocaleString('en-US')} ${unit})`);
            }
            $('txnConfirmWarning').hidden = warnings.length === 0;
            $('txnConfirmWarning').className = `alert alert-soft ${notEnough ? 'alert-error' : 'alert-warning'} mt-3 text-sm`;
            $('txnConfirmWarning').textContent = warnings.join(' · ');

            const rows = [
                ['รายการ', kind.name],
                [data.type === 'ADJUST' ? 'ยอดที่นับได้' : 'จำนวน', `${qty.toLocaleString('en-US')} ${unit}`],
                ...(data.type === 'IN' ? [['เลข PO', data.po_no]] : []),
                ['เลขที่ใบงาน / โครงการ', data.job_ref],
                ['หมายเหตุ', data.note],
                ['SKU', selected.sku],
                ['ขนาด', catalog.display_size || selected.size_mm],
                ['วัสดุ / เกรด', catalog.material_line || selected.grade],
                ['เคลือบผิว', catalog.coating_label || selected.coating],
                ['เกลียว', catalog.thread],
                ['Nut', catalog.nut_display],
                ['Washer', catalog.washer_display],
                ['รายละเอียด', catalog.short_description || selected.short_description],
                ['JDE', catalog.jde || selected.jde],
                ['No.', catalog.excel_no],
                ['ตำแหน่งคลัง', catalog.shelf_location || selected.shelf_location],
                ['ผู้ทำรายการ', requesterName]
            ];
            $('txnConfirmDetails').replaceChildren(...rows.map(([label, value]) => {
                const row = document.createElement('div');
                const term = document.createElement('dt');
                const detail = document.createElement('dd');
                term.textContent = label;
                detail.textContent = value == null || String(value).trim() === '' ? '-' : String(value);
                row.append(term, detail);
                return row;
            }));
            if (!$('txnConfirmDialog').open) $('txnConfirmDialog').showModal();
        }

        $('txnForm').addEventListener('submit', (e) => {
            e.preventDefault();
            if (savingTxn) return;
            if (!selected) {
                $('txnMsg').textContent = 'กรุณาเลือกสินค้าก่อน';
                return;
            }

            const data = Object.fromEntries(new FormData(e.target).entries());
            if (!Number.isInteger(Number(data.qty))) {
                $('txnMsg').textContent = 'กรุณาใส่จำนวนเป็นเลขจำนวนเต็ม';
                return;
            }
            data.job_ref = data.job_ref.trim();
            data.note = data.note.trim();
            data.po_no = data.type === 'IN' ? (data.po_no || '').trim() : '';
            data.action = 'transaction';
            $('txnMsg').textContent = '';
            showTxnConfirm(data);
        });

        window.addEventListener('DOMContentLoaded', () => {
            const issued = Number(sessionStorage.getItem('studbolt.issuedProduct'));
            sessionStorage.removeItem('studbolt.issuedProduct');
            if (!issued || !products.some((p) => p.id === issued)) return;
            choose(issued);
            $('txnMsg').textContent = 'ทำรายการเบิกแล้ว<?= $canViewStock ? ' · ปริ้นใบเซอร์ของสินค้านี้ได้ด้านบน' : '' ?>';
        });

        $('txnConfirmBack').addEventListener('click', () => $('txnConfirmDialog').close());
        $('txnConfirmOk').addEventListener('click', async () => {
            if (savingTxn || !pendingTxn) return;
            const { data, before } = pendingTxn;
            // The stock figure refreshes in the background: never save against a figure the person did not see.
            if (selected.qty !== before) {
                showTxnConfirm(data, 'ยอดคงเหลือเพิ่งเปลี่ยน กรุณาตรวจสอบอีกครั้ง');
                return;
            }

            savingTxn = true;
            pendingTxn = null;
            $('txnConfirmDialog').close();
            $('txnSubmitBtn').disabled = true;
            $('txnMsg').textContent = 'กำลังบันทึก...';

            try {
                const response = await fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });

                const json = await parseApiResponse(response, 'ทำรายการไม่สำเร็จ');
                // The page reloads after saving: bring the item back so its certificates can still be printed
                if (data.type === 'OUT') sessionStorage.setItem('studbolt.issuedProduct', data.product_id);

                if (json.status === 'PENDING') {
                    $('txnMsg').textContent = `ส่งคำขอสำเร็จ เลขที่คำขอ #${json.request_id} · รอผู้จัดการอนุมัติก่อนเปลี่ยนยอดสต๊อก`;
                    setTimeout(() => location.reload(), 1800);
                    return;
                }

                $('txnMsg').textContent = 'บันทึกสำเร็จ เลขที่รายการ #' + json.id + ' · คงเหลือ ' + json.balance_after + ' ชิ้น';
                setTimeout(() => location.reload(), 1000);
            } catch (error) {
                savingTxn = false;
                $('txnSubmitBtn').disabled = false;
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
                formData.append('csrf_token', stockCsrfToken);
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
            const qrPrintOptionsDialog = $('qrPrintOptionsDialog');
            const qrPrintOptionsForm = $('qrPrintOptionsForm');
            let pendingQrProductIds = [];
            const qrSelectionStorageKey = 'studbolt.qrSelection';
            const inventoryFilterQueryNames = <?= json_encode(array_values($inventoryFilterQueryNames), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
            const filteredQrProductIds = <?= json_encode(array_values(array_map(
                static fn(array $entry): int => (int) $entry['product']['id'],
                array_filter($filteredAwardedItems, static fn(array $entry): bool => $entry['product'] !== null)
            ))) ?>.filter((id) => products.some((product) => product.id === id));
            const knownProductIds = new Set(products.map((product) => product.id));
            const qrSelection = new Set();
            try {
                const storedIds = JSON.parse(sessionStorage.getItem(qrSelectionStorageKey) || '[]');
                if (Array.isArray(storedIds)) {
                    storedIds.filter((id) => knownProductIds.has(id)).forEach((id) => qrSelection.add(id));
                }
            } catch {
                qrSelection.clear();
            }
            const saveQrSelection = () => {
                try {
                    sessionStorage.setItem(qrSelectionStorageKey, JSON.stringify([...qrSelection]));
                } catch {
                    // Selection still works for the current page when storage is unavailable.
                }
            };
            const updateQrSelection = () => {
                const checkboxes = [...document.querySelectorAll('.select-qr-product')];
                const pageSelectedCount = checkboxes.filter((checkbox) => checkbox.checked).length;
                printSelectedQrButton.disabled = qrSelection.size === 0 && filteredQrProductIds.length === 0;
                const printGlyph = document.createElement('i');
                printGlyph.className = 'fa-solid fa-print';
                printGlyph.setAttribute('aria-hidden', 'true');
                printSelectedQrButton.replaceChildren(printGlyph, ' ' + (qrSelection.size > 0
                    ? `พิมพ์ QR ที่เลือก (${qrSelection.size.toLocaleString('en-US')})`
                    : `พิมพ์ QR ทั้งหมดที่ค้นหา (${filteredQrProductIds.length.toLocaleString('en-US')})`));
                selectAllQrProducts.checked = checkboxes.length > 0 && pageSelectedCount === checkboxes.length;
                selectAllQrProducts.indeterminate = pageSelectedCount > 0 && pageSelectedCount < checkboxes.length;
            };
            const setQrProductSelected = (productId, isSelected) => {
                if (isSelected) {
                    qrSelection.add(productId);
                } else {
                    qrSelection.delete(productId);
                }
            };
            document.querySelectorAll('.select-qr-product').forEach((checkbox) => {
                checkbox.checked = qrSelection.has(Number(checkbox.value));
            });
            selectAllQrProducts.addEventListener('change', () => {
                document.querySelectorAll('.select-qr-product').forEach((checkbox) => {
                    checkbox.checked = selectAllQrProducts.checked;
                    setQrProductSelected(Number(checkbox.value), checkbox.checked);
                });
                saveQrSelection();
                updateQrSelection();
            });
            document.querySelectorAll('.select-qr-product').forEach((checkbox) => {
                checkbox.addEventListener('change', () => {
                    setQrProductSelected(Number(checkbox.value), checkbox.checked);
                    saveQrSelection();
                    updateQrSelection();
                });
            });
            const selectAllQrPagesButton = $('selectAllQrPagesBtn');
            selectAllQrPagesButton.textContent = `เลือกทุกหน้าที่ค้นหา (${filteredQrProductIds.length.toLocaleString('en-US')})`;
            selectAllQrPagesButton.disabled = filteredQrProductIds.length === 0;
            selectAllQrPagesButton.addEventListener('click', () => {
                filteredQrProductIds.forEach((id) => qrSelection.add(id));
                document.querySelectorAll('.select-qr-product').forEach((checkbox) => {
                    checkbox.checked = qrSelection.has(Number(checkbox.value));
                });
                saveQrSelection();
                updateQrSelection();
            });
            $('clearQrSelectionBtn').addEventListener('click', () => {
                qrSelection.clear();
                document.querySelectorAll('.select-qr-product').forEach((checkbox) => {
                    checkbox.checked = false;
                });
                saveQrSelection();
                const url = new URL(window.location.href);
                const hasActiveFilter = inventoryFilterQueryNames.some((name) => {
                    const value = url.searchParams.get(name);
                    return value !== null && value !== '';
                });
                if (hasActiveFilter) {
                    inventoryFilterQueryNames.forEach((name) => url.searchParams.delete(name));
                    url.searchParams.delete('inventory_page');
                    window.location.assign(url);
                    return;
                }
                updateQrSelection();
            });
            updateQrSelection();
            const qrFilterKeys = ['size', 'diameter', 'material', 'coating', 'thread'];
            const qrFilterData = <?php
                $qrFilterData = [];
                foreach ($completeCatalog as $entry) {
                    if ($entry['product'] === null) {
                        continue;
                    }
                    $filterValues = [];
                    foreach ($inventoryFilterFields as $filterKey => $entryField) {
                        $filterValue = $filterKey === 'diameter'
                            ? $formatDiameterFilter($entry[$entryField])
                            : trim((string) $entry[$entryField]);
                        $filterValues[$filterKey] = $filterValue === '' ? '__empty__' : $filterValue;
                    }
                    $qrFilterData[(int) $entry['product']['id']] = $filterValues;
                }
                echo json_encode($qrFilterData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_FORCE_OBJECT);
            ?>;
            const getQrPrintPool = () => qrSelection.size > 0 ? [...qrSelection] : filteredQrProductIds;
            const getQrPrintIds = () => {
                const activeFilters = qrFilterKeys
                    .map((key) => [key, qrPrintOptionsForm.elements[`qr_filter_${key}`].value])
                    .filter(([, value]) => value !== '');
                return getQrPrintPool().filter((id) => activeFilters.every(([key, value]) => qrFilterData[id]?.[key] === value));
            };
            const updateQrPrintCount = () => {
                const matchedCount = getQrPrintIds().length;
                const poolCount = getQrPrintPool().length;
                const source = qrSelection.size > 0 ? 'ที่เลือก' : 'ที่ค้นหา';
                $('qrPrintOptionsCount').textContent = `จะพิมพ์ ${matchedCount.toLocaleString('en-US')} จาก ${poolCount.toLocaleString('en-US')} รายการ${source}`;
                qrPrintOptionsForm.querySelector('button[type="submit"]').disabled = matchedCount === 0;
            };
            qrFilterKeys.forEach((key) => {
                qrPrintOptionsForm.elements[`qr_filter_${key}`].addEventListener('change', updateQrPrintCount);
            });
            printSelectedQrButton.addEventListener('click', () => {
                if (getQrPrintPool().length === 0) return;
                qrPrintOptionsForm.reset();
                updateQrPrintCount();
                qrPrintOptionsDialog.showModal();
            });
            $('closeQrPrintOptionsDialog').onclick = () => qrPrintOptionsDialog.close();
            $('cancelQrPrintOptionsBtn').onclick = () => qrPrintOptionsDialog.close();
            qrPrintOptionsForm.addEventListener('submit', (event) => {
                event.preventDefault();
                pendingQrProductIds = getQrPrintIds();
                if (pendingQrProductIds.length === 0) return;
                const formData = new FormData(qrPrintOptionsForm);
                const printSettings = {
                    ...qrLabelSettings,
                    label_size: formData.get('label_size'),
                    qr_size_mm: Number(formData.get('qr_size_mm')),
                    layout: formData.get('layout'),
                    paper_size: formData.get('paper_size'),
                    fields: formData.getAll('fields'),
                    show_logo: formData.has('show_logo')
                };
                qrPrintOptionsDialog.close();
                openQrLabels(pendingQrProductIds, printSettings);
            });

            const minStockDialog = $('minStockDialog');
            if (minStockDialog) {
                const minStockInput = $('minStockInput');
                const minStockPreview = $('minStockPreview');
                let minStockTarget = null;
                const updateMinPreview = () => {
                    const qty = Number(minStockTarget?.dataset.qty || 0);
                    const min = Math.max(0, Math.floor(Number(minStockInput.value) || 0));
                    const [cls, label] = qty <= 0 ? ['badge-error', 'หมดสต๊อก']
                        : (min > 0 && qty <= min ? ['badge-warning', 'ใกล้หมด'] : ['badge-success', min > 0 ? 'ปกติ' : 'ปกติ (ไม่ตั้งจุดเตือน)']);
                    minStockPreview.className = 'badge ' + cls;
                    minStockPreview.textContent = label;
                    document.querySelectorAll('[data-min-preset]').forEach((b) => b.classList.toggle('btn-active', Number(b.dataset.minPreset) === min && minStockInput.value !== ''));
                };
                document.querySelectorAll('.min-stock-btn').forEach((button) => {
                    button.addEventListener('click', () => {
                        minStockTarget = button;
                        const d = button.dataset;
                        $('minStockSku').textContent = d.sku;
                        if (d.no) $('minStockSku').dataset.no = d.no; else delete $('minStockSku').dataset.no;
                        $('minStockSize').textContent = d.size;
                        $('minStockMaterial').textContent = d.material;
                        $('minStockUnit').textContent = d.unit;
                        $('minStockQty').textContent = Number(d.qty).toLocaleString('en-US') + ' ' + d.unit;
                        $('minStockMsg').textContent = '';
                        minStockInput.value = d.min;
                        $('saveMinStock').disabled = false;
                        updateMinPreview();
                        minStockDialog.showModal();
                        minStockInput.select();
                    });
                });
                minStockInput.addEventListener('input', updateMinPreview);
                document.querySelectorAll('[data-min-step]').forEach((b) => b.addEventListener('click', () => {
                    minStockInput.value = Math.max(0, (Math.floor(Number(minStockInput.value) || 0)) + Number(b.dataset.minStep));
                    updateMinPreview();
                }));
                document.querySelectorAll('[data-min-preset]').forEach((b) => b.addEventListener('click', () => {
                    minStockInput.value = b.dataset.minPreset;
                    updateMinPreview();
                }));
                ['closeMinStockDialog', 'cancelMinStock'].forEach((id) => $(id).addEventListener('click', () => minStockDialog.close()));
                $('minStockForm').addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const minQty = Number(minStockInput.value);
                    if (!Number.isInteger(minQty) || minQty < 0) {
                        $('minStockMsg').textContent = 'กรุณาใส่จุดเตือนเป็นจำนวนเต็มตั้งแต่ 0 ขึ้นไป';
                        return;
                    }
                    const saveButton = $('saveMinStock');
                    saveButton.disabled = true;
                    try {
                        const response = await fetch('api.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                action: 'update_min_qty',
                                product_id: Number(minStockTarget.dataset.productId),
                                min_qty: minQty,
                                csrf_token: stockCsrfToken
                            })
                        });
                        const json = await response.json();
                        if (!response.ok) throw new Error(json.error || 'บันทึกจุดเตือนไม่สำเร็จ');
                        location.reload();
                    } catch (error) {
                        saveButton.disabled = false;
                        $('minStockMsg').textContent = error.message;
                    }
                });
            }

            function openQrLabels(productIds, labelSettings = qrLabelSettings) {
                const message = $('qrLabelMsg');
                const labelList = $('qrLabelList');
                const qrDialog = $('qrLabelDialog');
                labelList.replaceChildren();
                message.textContent = '';
                qrDialog.dataset.labelSize = labelSettings.label_size;
                qrDialog.dataset.qrSize = String(labelSettings.qr_size_mm);
                document.documentElement.dataset.qrPaperSize = labelSettings.paper_size;
                const printablePaper = {
                    'A4': [194, 281],
                    'A4-landscape': [281, 194],
                    'A5': [136, 198],
                    'Letter': [199.9, 263.4]
                }[labelSettings.paper_size] || [194, 281];
                const [labelWidthMm, labelHeightMm] = labelSettings.label_size.split('x').map(Number);
                const labelGapMm = 4;
                const labelColumns = Math.max(1, Math.floor((printablePaper[0] + labelGapMm) / (labelWidthMm + labelGapMm)));
                const labelRows = Math.max(1, Math.floor((printablePaper[1] + labelGapMm) / (labelHeightMm + labelGapMm)));
                const printRowHeightMm = (printablePaper[1] - (labelRows - 1) * labelGapMm) / labelRows - 0.5;
                qrDialog.style.setProperty('--qr-label-columns', String(labelColumns));
                qrDialog.style.setProperty('--qr-label-row-height', `${printRowHeightMm.toFixed(2)}mm`);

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
                        label.dataset.layout = labelSettings.layout;
                        const info = document.createElement('div');
                        info.className = 'qr-label-info';
                        const logo = document.createElement('img');
                        logo.className = 'qr-label-logo';
                        logo.src = <?= json_encode(APP_PUBLIC_BASE . 'assets/studbolt-logo.png', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
                        logo.alt = 'StudBolt';
                        logo.hidden = !labelSettings.show_logo;
                        const sku = document.createElement('strong');
                        const catalog = product.catalog || {};
                        sku.textContent = 'No.: ' + (catalog.excel_no || product.sku);
                        const formatDimension = (value) => value === null || value === undefined || value === '' ? '-' : `${value} mm`;
                        const availableDetails = {
                            size: ['Size', catalog.display_size || product.size_mm || '-'],
                            diameter: ['Diameter', formatDimension(catalog.diameter_mm ?? product.diameter_mm)],
                            length: ['Length', formatDimension(catalog.length_mm ?? product.length_mm)],
                            material: ['Material', catalog.material_line || product.grade || '-'],
                            thread: ['Thread', catalog.thread || product.standard_name || '-'],
                            coating: ['Coating', catalog.coating_label || product.coating || '-'],
                            nuts: ['Nuts', catalog.nut_display || '-'],
                            washers: ['Washers', catalog.washer_display || '-'],
                            jde: ['JDE', catalog.jde || product.jde || '-'],
                            location: ['Location', catalog.shelf_location || product.shelf_location || '-']
                        };
                        const details = labelSettings.fields.map((field) => {
                            const [label, value] = availableDetails[field];
                            const detail = document.createElement('span');
                            detail.className = 'qr-label-detail';
                            detail.dataset.qrField = field;
                            const heading = document.createElement('b');
                            heading.textContent = `${label}:`;
                            detail.append(heading);
                            if (field === 'coating' && catalog.coating_label) {
                                const dot = document.createElement('span');
                                dot.className = `qr-coating-dot ${catalog.coating_class || 'coating-other'}`;
                                dot.setAttribute('aria-hidden', 'true');
                                detail.append(dot, value);
                            } else {
                                detail.append(' ', value);
                            }
                            return detail;
                        });
                        const code = document.createElement('div');
                        code.className = 'qr-code';
                        code.classList.add(`qr-size-${labelSettings.qr_size_mm}`);
                        code.setAttribute('aria-label', 'QR Code ของ ' + product.sku);
                        info.append(logo, sku, ...details);
                        label.append(info, code);
                        labelList.append(label);
                        new window.QRCode(code, {
                            text: product.sku,
                            width: 240,
                            height: 240,
                            colorDark: labelSettings.color_dark,
                            colorLight: labelSettings.color_light,
                            correctLevel: window.QRCode.CorrectLevel.M
                        });
                    });
                    $('qrLabelNote').textContent = 'QR นี้บันทึก SKU เพื่อใช้ค้นหาสินค้าในระบบ · ' + productIds.length.toLocaleString('en-US') + ' รายการ';
                    qrDialog.dataset.printWidthMm = String((printablePaper[0] - (labelColumns - 1) * labelGapMm) / labelColumns);
                    qrDialog.dataset.printHeightMm = String(printRowHeightMm);
                    qrDialog.dataset.printLayout = labelSettings.layout;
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
            $('printQrLabelBtn').onclick = async () => {
                const message = $('qrLabelMsg');
                let materialMeasure;
                try {
                    await document.fonts.ready;
                    const dialog = $('qrLabelDialog');
                    const styles = getComputedStyle(dialog);
                    const headingSize = parseFloat(styles.getPropertyValue('--qr-print-heading-size'));
                    const detailSize = parseFloat(styles.getPropertyValue('--qr-print-detail-size'));
                    // Match the printed label padding, borders, gap and QR width.
                    const widthMm = Number(dialog.dataset.printWidthMm) - 4.5
                        - (dialog.dataset.printLayout === 'horizontal' ? Number(dialog.dataset.qrSize) + 2 : 0);
                    if (widthMm * 96 / 25.4 <= 4) {
                        throw new Error('พื้นที่ข้อความบนฉลากไม่เพียงพอ กรุณาลดขนาด QR หรือเลือกฉลากที่ใหญ่ขึ้น');
                    }
                    const context = document.createElement('canvas').getContext('2d');
                    if (!context) throw new Error('ไม่สามารถคำนวณขนาดข้อความบนฉลากได้');
                    const fontFamily = getComputedStyle(dialog).fontFamily;
                    const maxWidth = widthMm * 96 / 25.4 - 4;
                    materialMeasure = document.createElement('div');
                    Object.assign(materialMeasure.style, {
                        position: 'fixed',
                        left: '-10000px',
                        top: '0',
                        visibility: 'hidden',
                        width: `${maxWidth}px`,
                        fontFamily,
                        fontWeight: '400',
                        lineHeight: '1.1',
                        whiteSpace: 'normal',
                        overflowWrap: 'anywhere'
                    });
                    document.body.append(materialMeasure);
                    const materialLines = (name, value, size) => {
                        const heading = document.createElement('b');
                        heading.textContent = name;
                        materialMeasure.replaceChildren(heading, ' ', value);
                        materialMeasure.style.fontSize = `${size}pt`;
                        const lineHeight = parseFloat(getComputedStyle(materialMeasure).lineHeight);
                        return Math.round(materialMeasure.getBoundingClientRect().height / lineHeight);
                    };
                    let smallestFont = Infinity;
                    const fitLine = (element, size, bold, normal = '', hasDot = false) => {
                        const pixels = size * 96 / 72;
                        context.font = `700 ${pixels}px ${fontFamily}`;
                        const boldWidth = context.measureText(bold.replace(/\s+/g, ' ')).width;
                        context.font = `400 ${pixels}px ${fontFamily}`;
                        const normalWidth = context.measureText(normal.replace(/\s+/g, ' ')).width;
                        const dotWidth = hasDot ? pixels * 1.95 : 0;
                        const fittedSize = size * Math.min(1, maxWidth / (boldWidth + normalWidth + dotWidth));
                        return { element, size: fittedSize, lineHeight: hasDot ? 1.6 : 1.1 };
                    };
                    dialog.querySelectorAll('.qr-label-info').forEach((info) => {
                        const heading = info.querySelector(':scope > strong');
                        const headingLine = fitLine(heading, headingSize, heading.textContent);
                        const detailLines = [];
                        info.querySelectorAll(':scope > .qr-label-detail').forEach((detail) => {
                            const name = detail.querySelector('b').textContent;
                            const value = detail.lastChild.textContent;
                            if (detail.dataset.qrField === 'material') {
                                let size = detailSize;
                                if (materialLines(name, value, size) > 2) {
                                    let low = 0;
                                    let high = size;
                                    for (let i = 0; i < 12; i++) {
                                        const middle = (low + high) / 2;
                                        if (materialLines(name, value, middle) <= 2) low = middle;
                                        else high = middle;
                                    }
                                    size = Math.floor(low * 100) / 100;
                                }
                                detailLines.push({ element: detail, size, name, value });
                                return;
                            }
                            const hasDot = Boolean(detail.querySelector('.qr-coating-dot'));
                            detailLines.push(fitLine(detail, detailSize, name, hasDot ? value : ' ' + value, hasDot));
                        });
                        const commonDetailSize = detailLines.reduce((size, line) => Math.min(size, line.size), detailSize);
                        detailLines.forEach((line) => {
                            line.size = commonDetailSize;
                            if (line.element.dataset.qrField === 'material') {
                                line.lineHeight = 1.1 * materialLines(line.name, line.value, commonDetailSize);
                            }
                        });
                        const lines = [headingLine, ...detailLines];
                        const logoHeightMm = info.querySelector('.qr-label-logo').hidden ? 0 : 6;
                        const gapsMm = (lines.length - 1 + (logoHeightMm ? 1 : 0)) * 0.6;
                        const qrHeightMm = dialog.dataset.printLayout === 'vertical' ? Number(dialog.dataset.qrSize) + 2 : 0;
                        const availableHeight = (Number(dialog.dataset.printHeightMm) - 4.5 - logoHeightMm - gapsMm - qrHeightMm) * 96 / 25.4;
                        if (availableHeight <= 0) {
                            throw new Error('พื้นที่ข้อความบนฉลากไม่เพียงพอ กรุณาลดขนาด QR หรือเลือกฉลากที่ใหญ่ขึ้น');
                        }
                        const textHeight = lines.reduce((total, line) => total + line.size * 96 / 72 * line.lineHeight, 0);
                        const heightScale = Math.min(1, availableHeight / textHeight);
                        lines.forEach((line) => {
                            const fittedSize = line.size * heightScale;
                            smallestFont = Math.min(smallestFont, fittedSize);
                            line.element.style.setProperty('--qr-fitted-font-size', `${fittedSize.toFixed(2)}pt`);
                        });
                    });
                    if (smallestFont < 7) {
                        message.textContent = 'ข้อความบางรายการต้องย่อให้เล็กมากเพื่อให้พอดีฉลาก แนะนำให้ลดขนาด QR หรือเลือกฉลากที่ใหญ่ขึ้น';
                    } else {
                        message.textContent = '';
                    }
                    window.print();
                } catch (error) {
                    message.textContent = 'เตรียมฉลากสำหรับพิมพ์ไม่สำเร็จ: ' + error.message;
                } finally {
                    if (materialMeasure) materialMeasure.remove();
                }
            };
            $('productForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                const data = Object.fromEntries(new FormData(e.target).entries());
                data.action = 'create_product';
                data.csrf_token = stockCsrfToken;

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
    <script nonce="<?= h(APP_CSP_NONCE) ?>">
        document.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof Element)) return;
            const button = target.closest('.inventory-excel-toggle');
            if (!button) return;

            const detailsRow = document.getElementById(button.getAttribute('aria-controls') || '');
            if (!detailsRow) return;

            event.stopPropagation();
            const isExpanded = button.getAttribute('aria-expanded') === 'true';
            button.setAttribute('aria-expanded', String(!isExpanded));
            detailsRow.hidden = isExpanded;
            button.textContent = isExpanded ? 'รายละเอียด' : 'ซ่อนรายละเอียด';
            if (!isExpanded) {
                requestAnimationFrame(() => {
                    detailsRow.scrollIntoView({
                        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                        block: 'nearest',
                        inline: 'nearest'
                    });
                });
            }
        });
    </script>
</body>
</html>
