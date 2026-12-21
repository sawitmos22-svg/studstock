/* StudBolt Stock - mobile navigation and simpler transaction form.
 * Loaded on every logged-in page (layout.php). Works alongside scripts.php
 * without changing its element ids or API calls. */
(function () {
    'use strict';

    var body = document.body;
    var page = body.getAttribute('data-page') || 'dashboard';
    var mobileQuery = window.matchMedia('(max-width: 900px)');
    var TABS = ['home', 'issue', 'inventory', 'history'];
    var HASH_TO_TAB = { home: 'home', lowStock: 'home', stockAside: 'home', issue: 'issue', inventory: 'inventory', history: 'history' };
    var defaultTab = body.getAttribute('data-default-tab') || 'issue';
    if (!document.getElementById('inventory') && defaultTab !== 'issue') defaultTab = 'issue';

    function tabFromHash(hash) {
        var key = (hash || '').replace(/^#/, '');
        var tab = HASH_TO_TAB[key];
        if (!tab || !document.getElementById(key === 'home' ? 'home' : key)) return null;
        return tab;
    }

    function markTabs(tab) {
        document.querySelectorAll('.mobile-tab[data-mobile-tab]').forEach(function (link) {
            var current = link.getAttribute('data-mobile-tab') === tab;
            if (current && link.hasAttribute('data-mobile-scan') && document.querySelector('.mobile-tab[data-mobile-search]')) current = false;
            if (page !== 'dashboard') current = false;
            link.classList.toggle('is-active', current);
            if (current) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        });
    }

    function showTab(tab, options) {
        options = options || {};
        if (page !== 'dashboard') return;
        if (TABS.indexOf(tab) === -1) tab = defaultTab;
        body.setAttribute('data-mobile-tab', tab);
        markTabs(tab);
        if (mobileQuery.matches && !options.keepScroll) {
            var anchor = options.anchor ? document.getElementById(options.anchor) : null;
            if (anchor && options.anchor !== 'home' && options.anchor !== tab) {
                anchor.scrollIntoView({ block: 'start' });
            } else {
                window.scrollTo(0, 0);
            }
        }
    }

    function goTo(hash, extra) {
        var key = hash.replace(/^#/, '');
        var tab = tabFromHash(hash) || defaultTab;
        if (window.location.hash !== '#' + key) {
            history.pushState(null, '', '#' + key);
        }
        showTab(tab, { anchor: key });
        if (extra) extra();
    }

    function startScan() {
        var button = document.getElementById('scanBtn');
        if (button && !button.disabled && !button.hidden) button.click();
    }

    function focusSearch() {
        var input = document.getElementById('search');
        if (input) input.focus();
    }

    /* ---------- tab bar and in-page links ---------- */
    if (page === 'dashboard') {
        showTab(tabFromHash(window.location.hash) || defaultTab, { keepScroll: !window.location.hash, anchor: window.location.hash.slice(1) });

        // Capture phase so the desktop smooth-scroll handler does not fight the tab switch on phones.
        document.addEventListener('click', function (event) {
            if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            var link = event.target.closest('a[href]');
            if (!link) return;
            var url = new URL(link.href, window.location.href);
            if (url.pathname !== window.location.pathname || url.search !== window.location.search || !url.hash) return;
            if (!tabFromHash(url.hash)) return;
            if (!mobileQuery.matches && !link.closest('.mobile-tabbar, .mobile-quick, .mobile-sheet')) return;
            event.preventDefault();
            event.stopPropagation();
            closeMenu();
            goTo(url.hash, link.hasAttribute('data-mobile-scan') ? startScan : (link.hasAttribute('data-mobile-search') ? focusSearch : null));
        }, true);

        window.addEventListener('hashchange', function () {
            var tab = tabFromHash(window.location.hash);
            if (tab) showTab(tab, { anchor: window.location.hash.slice(1) });
        });
        window.addEventListener('popstate', function () {
            showTab(tabFromHash(window.location.hash) || defaultTab, { anchor: window.location.hash.slice(1) });
        });

        // Picking a product in the stock list opens the transaction form.
        document.addEventListener('click', function (event) {
            if (!mobileQuery.matches) return;
            var row = event.target.closest('.stock-product-row[data-product-id]');
            if (!row || event.target.closest('button, input, form, a')) return;
            window.setTimeout(function () {
                if (window.location.hash !== '#issue') history.pushState(null, '', '#issue');
                showTab('issue', { keepScroll: true });
                var form = document.getElementById('txnForm');
                if (form) form.scrollIntoView({ block: 'start' });
            }, 0);
        });
    } else {
        markTabs(null);
    }

    /* ---------- "more" menu sheet ---------- */
    var menu = document.getElementById('mobileMenu');
    function closeMenu() {
        if (menu && menu.open) menu.close();
    }
    document.querySelectorAll('[data-mobile-menu-open]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!menu) return;
            if (typeof menu.showModal === 'function') menu.showModal();
            else menu.setAttribute('open', '');
        });
    });
    document.querySelectorAll('[data-mobile-menu-close]').forEach(function (button) {
        button.addEventListener('click', closeMenu);
    });
    if (menu) {
        menu.addEventListener('click', function (event) {
            if (event.target === menu) closeMenu();
        });
    }

    /* ---------- transaction type buttons, qty stepper, job ref rule ---------- */
    var typeSelect = document.getElementById('type');
    var qty = document.getElementById('qty');
    var jobRef = document.getElementById('jobRef');
    var typeButtons = Array.prototype.slice.call(document.querySelectorAll('[data-txn-type]'));

    function syncType() {
        if (!typeSelect) return;
        var value = typeSelect.value;
        typeButtons.forEach(function (button) {
            var on = button.getAttribute('data-txn-type') === value;
            button.classList.toggle('is-selected', on);
            button.setAttribute('aria-checked', on ? 'true' : 'false');
        });
        var form = document.getElementById('txnForm');
        if (form) form.setAttribute('data-txn-type', value);
        if (jobRef) {
            var needJob = value === 'OUT';
            jobRef.required = needJob;
            var mark = document.getElementById('jobRefRequiredMark');
            var hint = document.getElementById('jobRefHint');
            if (mark) mark.hidden = !needJob;
            if (hint) hint.textContent = needJob ? 'จำเป็นเมื่อเบิกออก' : 'ไม่บังคับสำหรับรายการนี้';
        }
        var submit = document.getElementById('txnSubmitBtn');
        if (submit && submit.dataset.baseLabel === undefined) submit.dataset.baseLabel = submit.textContent;
        if (submit && typeButtons.length > 1) {
            submit.textContent = value === 'IN' ? 'ยืนยันรับเข้า →' : (value === 'ADJUST' ? 'ยืนยันปรับยอด →' : 'ยืนยันเบิกออก →');
        }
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
            var next = Math.max(min, (Number(qty.value) || 0) + step);
            qty.value = String(next);
            qty.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });

    var txnForm = document.getElementById('txnForm');
    if (txnForm && jobRef) {
        // Runs before the main submit handler: stop an OUT without a job reference.
        txnForm.addEventListener('submit', function (event) {
            if (typeSelect && typeSelect.value === 'OUT' && jobRef.value.trim() === '') {
                event.preventDefault();
                event.stopImmediatePropagation();
                var msg = document.getElementById('txnMsg');
                if (msg) msg.textContent = 'กรุณากรอกเลขที่ใบงาน / โครงการ ก่อนเบิกออก';
                jobRef.focus();
            }
        }, true);
    }

    /* Show which product is selected right above the form when it changes. */
    var selected = document.getElementById('selectedProduct');
    if (selected && 'MutationObserver' in window) {
        new MutationObserver(function () {
            var has = !selected.querySelector('.empty-state');
            body.classList.toggle('has-selected-product', has);
        }).observe(selected, { childList: true });
    }
})();
