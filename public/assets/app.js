/* StudBolt Stock - page navigation and transaction form helpers.
 * Loaded on every signed-in page (layout.php). It keeps scripts.php's element ids
 * and API calls as they are and only adds the tab view and form controls. */
(function () {
    'use strict';

    var body = document.body;
    var page = body.getAttribute('data-page') || 'dashboard';
    var TABS = ['home', 'issue', 'inventory', 'history'];
    // Hash -> [tab, element to scroll to]
    var HASHES = {
        home: ['home', null],
        lowStock: ['home', 'lowStock'],
        stockAside: ['home', 'lowStock'],
        issue: ['issue', null],
        inventory: ['inventory', null],
        history: ['history', null]
    };
    var defaultTab = body.getAttribute('data-default-tab') || 'issue';
    if (!document.getElementById('home') && defaultTab === 'home') defaultTab = 'issue';

    function route(hash) {
        var key = String(hash || '').replace(/^#/, '');
        var hit = HASHES[key];
        if (!hit || !document.getElementById(hit[0] === 'home' ? 'home' : hit[0])) return null;
        return { key: key, tab: hit[0], anchor: hit[1] };
    }

    function markNav(tab, key) {
        document.querySelectorAll('[data-nav-tab]').forEach(function (link) {
            if (!link.closest('#appMenu, .dock')) return;
            var target = link.getAttribute('data-nav-tab');
            var on = page === 'dashboard' && (target === key || (target === tab && key !== 'lowStock'));
            if (link.hasAttribute('data-nav-scan') && document.querySelector('.dock [data-nav-search]')) on = false;
            link.classList.toggle('is-active', on);
            link.classList.toggle('dock-active', on && !!link.closest('.dock') && !link.hasAttribute('data-nav-scan'));
            if (on) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        });
    }

    function show(r, keepScroll) {
        if (page !== 'dashboard') return;
        var tab = r ? r.tab : defaultTab;
        if (TABS.indexOf(tab) === -1) tab = defaultTab;
        body.setAttribute('data-tab', tab);
        markNav(tab, r ? r.key : tab);
        if (keepScroll) return;
        var anchor = r && r.anchor ? document.getElementById(r.anchor) : null;
        if (anchor) anchor.scrollIntoView({ block: 'start' });
        else window.scrollTo(0, 0);
    }

    /* ---------- loading animation: bar + spinner, brief on tab changes, until arrival when another page loads ---------- */
    var loader = document.createElement('div');
    loader.className = 'page-loader';
    loader.setAttribute('role', 'status');
    loader.innerHTML = '<span class="page-loader-bar" aria-hidden="true"></span>'
        + '<span class="page-loader-box"><span class="loading loading-spinner loading-lg" aria-hidden="true"></span><span class="page-loader-text"></span></span>';
    body.appendChild(loader);
    var loaderTimer = 0;
    var downloadUntil = 0;
    var ARRIVING = 'studbolt.pageLoading';

    function hideLoader() {
        window.clearTimeout(loaderTimer);
        loader.classList.remove('is-tab', 'is-page');
        loader.querySelector('.page-loader-text').textContent = '';
    }

    function showTabLoader() {
        if (loader.classList.contains('is-page')) return;
        hideLoader();
        void loader.offsetWidth; // restart the animation when tabs are tapped quickly
        loader.classList.add('is-tab');
        loader.querySelector('.page-loader-text').textContent = 'กำลังโหลด…';
        loaderTimer = window.setTimeout(hideLoader, 500);
    }

    function showPageLoader() {
        if (Date.now() < downloadUntil || loader.classList.contains('is-page')) return;
        hideLoader();
        loader.classList.add('is-page');
        loader.querySelector('.page-loader-text').textContent = 'กำลังโหลด…';
        try { sessionStorage.setItem(ARRIVING, '1'); } catch (e) {}
        // The page never left (stopped or offline): do not leave the spinner on screen.
        loaderTimer = window.setTimeout(hideLoader, 15000);
    }

    // Arriving from another page: let the spinner fade out here, so it is visible on fast connections too.
    try {
        if (sessionStorage.getItem(ARRIVING)) {
            sessionStorage.removeItem(ARRIVING);
            showTabLoader();
        }
    } catch (e) {}

    // CSV / Excel exports download a file and stay on this page.
    function isDownload(url) {
        return url.searchParams.has('export');
    }

    // Bubble phase on window: links and forms already handled by a script have defaultPrevented set.
    window.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        var link = event.target.closest && event.target.closest('a[href]');
        if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
        var url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin) return;
        if (isDownload(url)) { downloadUntil = Date.now() + 3000; return; }
        if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;
        showPageLoader();
    });
    window.addEventListener('submit', function (event) {
        var form = event.target;
        if (event.defaultPrevented || form.getAttribute('method') === 'dialog') return;
        if (form.querySelector('[name="export"]')) { downloadUntil = Date.now() + 3000; return; }
        // Same search again: the address only differs by #..., so the browser would load nothing
        // and leave the spinner on. Load the results again instead.
        if (form.method === 'get') {
            var target = new URL(form.action, window.location.href);
            target.search = new URLSearchParams(new FormData(form)).toString();
            if (target.hash && target.pathname === window.location.pathname
                && target.search === new URL('?' + new URLSearchParams(window.location.search), target).search) {
                event.preventDefault();
                if (window.location.hash !== target.hash) history.replaceState(null, '', target.hash);
                showPageLoader();
                window.location.reload();
                return;
            }
        }
        showPageLoader();
    });
    // Also covers location.reload() after saving.
    window.addEventListener('beforeunload', showPageLoader);
    // Back button: the page can come back from memory with the spinner still on.
    window.addEventListener('pageshow', function (event) { if (event.persisted) hideLoader(); });

    /* ---------- the site's own confirm and message windows, instead of the browser's ---------- */
    var askDialog = document.createElement('dialog');
    askDialog.className = 'modal modal-bottom sm:modal-middle';
    askDialog.id = 'appAskDialog';
    askDialog.setAttribute('aria-labelledby', 'appAskTitle');
    askDialog.innerHTML = '<div class="modal-box txn-confirm flex max-h-[92dvh] w-full max-w-lg flex-col p-0">'
        + '<div class="txn-confirm-head"><i data-ask="icon" aria-hidden="true"></i><h2 id="appAskTitle" class="min-w-0 text-lg font-bold"></h2></div>'
        + '<div class="min-h-0 flex-1 overflow-y-auto px-5 py-4"><p data-ask="message" class="leading-relaxed"></p>'
        + '<dl data-ask="details" class="txn-confirm-details"></dl><ul data-ask="list" class="txn-confirm-list"></ul></div>'
        + '<div class="flex gap-2 border-t border-base-300 px-5 py-4">'
        + '<button class="btn btn-lg flex-1" data-ask="cancel" type="button" autofocus>ยกเลิก</button>'
        + '<button class="btn btn-lg flex-1" data-ask="ok" type="button"></button></div></div>'
        + '<form method="dialog" class="modal-backdrop"><button aria-label="ปิด">ปิด</button></form>';
    body.appendChild(askDialog);
    var askDone = null;

    // Full class names: the CSS build only keeps classes it can find in the source.
    var askButtons = { error: 'btn-error', success: 'btn-success', primary: 'btn-primary' };

    function askPart(name) { return askDialog.querySelector('[data-ask="' + name + '"]'); }

    // options: title, message, okText, tone (error | success | primary), icon, details [[label, value]], list [text]
    function ask(options, messageOnly) {
        if (askDialog.open) return Promise.resolve(false);
        var tone = options.tone || 'primary';
        askDialog.setAttribute('data-tone', tone);
        askPart('icon').className = 'fa-solid text-xl ' + (options.icon || 'fa-circle-question');
        document.getElementById('appAskTitle').textContent = options.title;
        askPart('message').textContent = options.message || '';
        askPart('details').replaceChildren.apply(askPart('details'), (options.details || []).map(function (pair) {
            var row = document.createElement('div');
            var term = document.createElement('dt');
            var detail = document.createElement('dd');
            term.textContent = pair[0];
            detail.textContent = pair[1] || '-';
            row.append(term, detail);
            return row;
        }));
        askPart('list').replaceChildren.apply(askPart('list'), (options.list || []).map(function (text) {
            var item = document.createElement('li');
            item.textContent = text;
            return item;
        }));
        askPart('cancel').hidden = !!messageOnly;
        askPart('ok').textContent = options.okText || 'ตกลง';
        askPart('ok').className = 'btn btn-lg flex-1 ' + askButtons[tone];
        return new Promise(function (resolve) {
            askDone = resolve;
            askDialog.showModal();
            if (messageOnly) askPart('ok').focus();
        });
    }
    function askFinish(answer) {
        var done = askDone;
        askDone = null;
        if (askDialog.open) askDialog.close();
        if (done) done(answer);
    }
    askPart('ok').addEventListener('click', function () { askFinish(true); });
    askPart('cancel').addEventListener('click', function () { askFinish(false); });
    askDialog.addEventListener('close', function () { askFinish(false); }); // Esc or a tap outside

    window.appConfirm = function (options) { return ask(options, false); };
    window.appAlert = function (message) {
        return ask({ title: 'ทำรายการไม่สำเร็จ', message: message, tone: 'error', icon: 'fa-circle-exclamation' }, true);
    };
    // [[column title, cell text]] of a table row, without the checkbox and button columns.
    window.appRowDetails = function (row) {
        var titles = row.closest('table').querySelectorAll('thead th');
        return Array.prototype.reduce.call(row.children, function (result, cell, index) {
            var title = titles[index] ? titles[index].textContent.trim() : '';
            if (!title || cell.querySelector('button, input')) return result;
            var parts = Array.prototype.map.call(cell.childNodes, function (node) { return node.textContent.replace(/\s+/g, ' ').trim(); });
            result.push([title, parts.filter(Boolean).join(' · ')]);
            return result;
        }, []);
    };

    function closeDrawer() {
        var toggle = document.getElementById('appDrawer');
        if (toggle) toggle.checked = false;
    }

    function startScan() {
        var button = document.getElementById('scanBtn');
        if (button && !button.disabled && !button.hidden) button.click();
    }

    function focusSearch() {
        var input = document.getElementById('search');
        if (input) input.focus();
    }

    if (page === 'dashboard') {
        var initial = route(window.location.hash);
        show(initial, !initial);
        // The browser jumps to #issue etc. on load; with one tab per screen the top of the page is the right place.
        window.addEventListener('load', function () {
            var r = route(window.location.hash);
            if (r && !r.anchor) window.scrollTo(0, 0);
        });

        // Capture phase: runs before the older smooth-scroll handler in scripts.php.
        document.addEventListener('click', function (event) {
            if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            var link = event.target.closest('a[href]');
            if (!link) return;
            var url = new URL(link.href, window.location.href);
            if (url.pathname !== window.location.pathname || url.search !== window.location.search) return;
            var r = route(url.hash);
            if (!r) return;
            event.preventDefault();
            event.stopPropagation();
            closeDrawer();
            if (window.location.hash !== url.hash) history.pushState(null, '', url.hash);
            showTabLoader();
            show(r);
            if (link.hasAttribute('data-nav-scan')) startScan();
            else if (link.hasAttribute('data-nav-search')) focusSearch();
        }, true);

        window.addEventListener('popstate', function () { showTabLoader(); show(route(window.location.hash)); });
        window.addEventListener('hashchange', function () { show(route(window.location.hash)); });

        // Tapping a product card in the stock list opens the transaction form.
        document.addEventListener('click', function (event) {
            var row = event.target.closest('.stock-product-row[data-product-id]');
            if (!row || event.target.closest('button, input, form, a')) return;
            window.setTimeout(function () {
                if (window.location.hash !== '#issue') history.pushState(null, '', '#issue');
                showTabLoader();
                show(route('#issue'), true);
                var form = document.getElementById('txnForm');
                if (form) form.scrollIntoView({ block: 'start' });
            }, 0);
        });
    } else {
        markNav(null, null);
    }

    document.querySelectorAll('#appMenu a').forEach(function (link) {
        link.addEventListener('click', closeDrawer);
    });

    /* ---------- tables that turn into cards on phones: copy each column title onto its cells ---------- */
    function labelTable(table) {
        var titles = Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) {
            return th.querySelector('input') ? '' : th.textContent.trim();
        });
        table.querySelectorAll('tbody tr').forEach(function (row) {
            Array.prototype.forEach.call(row.children, function (cell, index) {
                if (cell.hasAttribute('colspan')) return;
                cell.setAttribute('data-label', titles[index] || '');
            });
        });
    }
    document.querySelectorAll('table.auto-label').forEach(function (table) {
        labelTable(table);
        var tbody = table.querySelector('tbody');
        if (tbody && 'MutationObserver' in window) {
            new MutationObserver(function () { labelTable(table); }).observe(tbody, { childList: true });
        }
    });

    /* ---------- transaction form: type buttons, qty stepper, job ref ---------- */
    var typeSelect = document.getElementById('type');
    var qty = document.getElementById('qty');
    var jobRef = document.getElementById('jobRef');
    var txnForm = document.getElementById('txnForm');
    var typeButtons = Array.prototype.slice.call(document.querySelectorAll('[data-txn-type]'));
    var submitLabels = { OUT: 'ยืนยันเบิกออก', IN: 'ยืนยันรับเข้า', ADJUST: 'ยืนยันปรับยอด' };

    function syncType() {
        if (!typeSelect) return;
        var value = typeSelect.value;
        typeButtons.forEach(function (button) {
            var on = button.getAttribute('data-txn-type') === value;
            button.classList.toggle('is-selected', on);
            button.setAttribute('aria-checked', on ? 'true' : 'false');
        });
        if (txnForm) txnForm.setAttribute('data-txn-type', value);
        if (jobRef) {
            var needJob = value === 'OUT';
            var mark = document.getElementById('jobRefRequiredMark');
            var hint = document.getElementById('jobRefHint');
            if (mark) mark.hidden = !needJob;
            if (hint) hint.textContent = needJob ? 'จำเป็นเมื่อเบิกออก' : 'ไม่บังคับ';
        }
        var poField = document.getElementById('poNoField');
        if (poField) poField.hidden = value !== 'IN';
        var submit = document.getElementById('txnSubmitBtn');
        if (submit && typeButtons.length > 1) submit.textContent = submitLabels[value] || submit.textContent;
    }

    typeButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            if (!typeSelect) return;
            typeSelect.value = button.getAttribute('data-txn-type');
            typeSelect.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });
    if (typeSelect) {
        typeSelect.addEventListener('change', syncType);
        syncType();
    }

    document.querySelectorAll('[data-qty-step]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!qty) return;
            var step = Number(button.getAttribute('data-qty-step')) || 0;
            var min = Number(qty.min || 0);
            qty.value = String(Math.max(min, (Number(qty.value) || 0) + step));
            qty.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });

    if (txnForm) {
        // Capture phase: checked before scripts.php sends the form.
        txnForm.addEventListener('submit', function (event) {
            var msg = document.getElementById('txnMsg');
            var problem = '';
            if (!document.getElementById('product_id').value) problem = 'กรุณาเลือกสินค้าก่อน (สแกน QR หรือค้นหา)';
            else if (qty && (qty.value === '' || Number(qty.value) < Number(qty.min || 0))) problem = 'กรุณาใส่จำนวนให้ถูกต้อง';
            else if (typeSelect && typeSelect.value === 'OUT' && jobRef && jobRef.value.trim() === '') problem = 'กรุณากรอกเลขที่ใบงาน / โครงการ ก่อนเบิกออก';
            if (!problem) return;
            event.preventDefault();
            event.stopImmediatePropagation();
            if (msg) msg.textContent = problem;
            if (problem.indexOf('ใบงาน') !== -1 && jobRef) jobRef.focus();
            else if (problem.indexOf('จำนวน') !== -1 && qty) qty.focus();
        }, true);
    }
})();
