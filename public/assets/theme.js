/* StudBolt Stock - colour theme, remembered per device.
 * Loaded in <head> without defer so the saved theme is set before the page is painted. */
(function () {
    'use strict';

    var KEY = 'studbolt.theme';
    var DEFAULT = 'studbolt';
    var root = document.documentElement;

    function saved() {
        try { return localStorage.getItem(KEY) || DEFAULT; } catch (e) { return DEFAULT; }
    }

    function apply(theme) {
        root.setAttribute('data-theme', theme);
        var meta = document.querySelector('meta[name="theme-color"]');
        var shell = getComputedStyle(root).getPropertyValue('--shell').trim();
        if (meta && shell) meta.setAttribute('content', shell);
        markCurrent(theme);
    }

    function markCurrent(theme) {
        document.querySelectorAll('[data-set-theme]').forEach(function (button) {
            var on = button.getAttribute('data-set-theme') === theme;
            button.setAttribute('aria-pressed', String(on));
            if (!on) return;
            document.querySelectorAll('[data-theme-current]').forEach(function (label) {
                label.textContent = button.querySelector('b').textContent;
            });
        });
    }

    apply(saved());

    document.addEventListener('DOMContentLoaded', function () {
        markCurrent(root.getAttribute('data-theme'));
        var dialog = document.getElementById('themePicker');
        if (!dialog) return;

        document.querySelectorAll('[data-open-theme-picker]').forEach(function (button) {
            button.addEventListener('click', function () {
                var drawer = document.getElementById('appDrawer');
                if (drawer) drawer.checked = false;
                dialog.showModal();
                var current = dialog.querySelector('[aria-pressed="true"]');
                if (current) current.focus();
            });
        });

        dialog.addEventListener('click', function (event) {
            var button = event.target.closest('[data-set-theme]');
            if (!button) return;
            var theme = button.getAttribute('data-set-theme');
            try { localStorage.setItem(KEY, theme); } catch (e) {}
            apply(theme);
        });
    });

    // Keep other open tabs in step.
    window.addEventListener('storage', function (event) {
        if (event.key === KEY) apply(saved());
    });
})();
