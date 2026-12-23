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
        showPageLoader();
    });
    // Also covers location.reload() after saving.
    window.addEventListener('beforeunload', showPageLoader);
    // Back button: the page can come back from memory with the spinner still on.
    window.addEventListener('pageshow', function (event) { if (event.persisted) hideLoader(); });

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
