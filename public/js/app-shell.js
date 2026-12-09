/**
 * Lapaktifikasi App Shell Interactions (Drawer, Mobile Search, Keyboard Escape)
 * Lightweight vanilla JS, zero jQuery dependency, 0 double-binding.
 */
(function () {
    'use strict';

    function initAppShell() {
        var drawer = document.getElementById('mobile-drawer');
        var overlay = document.getElementById('mobile-drawer-overlay');
        var closeBtn = document.getElementById('mobile-drawer-close');
        var openBtns = document.querySelectorAll('[data-drawer-open]');
        var lastTrigger = null;

        function openDrawer(trigger) {
            if (!drawer || !overlay) return;
            lastTrigger = trigger || document.activeElement;
            overlay.classList.add('is-open');
            drawer.classList.add('is-open');
            drawer.setAttribute('aria-hidden', 'false');
            overlay.setAttribute('aria-hidden', 'false');
            openBtns.forEach(function (b) { b.setAttribute('aria-expanded', 'true'); });
            document.body.style.overflow = 'hidden';
            if (closeBtn) {
                setTimeout(function () { closeBtn.focus(); }, 60);
            }
        }

        function closeDrawer() {
            if (!drawer || !overlay) return;
            drawer.classList.remove('is-open');
            overlay.classList.remove('is-open');
            drawer.setAttribute('aria-hidden', 'true');
            overlay.setAttribute('aria-hidden', 'true');
            openBtns.forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
            document.body.style.overflow = '';
            if (lastTrigger && typeof lastTrigger.focus === 'function') {
                lastTrigger.focus();
            }
        }

        openBtns.forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                openDrawer(btn);
            });
        });

        if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
        if (overlay) overlay.addEventListener('click', closeDrawer);

        if (drawer) {
            drawer.querySelectorAll('a[href]').forEach(function (link) {
                link.addEventListener('click', function () {
                    closeDrawer();
                });
            });
        }

        // Mobile search toggle
        var searchToggle = document.getElementById('mobile-search-toggle');
        var searchPanel = document.getElementById('mobile-search-panel');
        var searchInput = document.getElementById('mobile-search-input');

        if (searchToggle && searchPanel) {
            searchToggle.addEventListener('click', function () {
                var isOpen = searchPanel.classList.toggle('is-open');
                searchToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                if (isOpen && searchInput) {
                    setTimeout(function () { searchInput.focus(); }, 50);
                }
            });
        }

        // Escape key closes drawer or search panel (R-26, R-32)
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                if (drawer && drawer.classList.contains('is-open')) {
                    closeDrawer();
                } else if (searchPanel && searchPanel.classList.contains('is-open')) {
                    searchPanel.classList.remove('is-open');
                    if (searchToggle) {
                        searchToggle.setAttribute('aria-expanded', 'false');
                        searchToggle.focus();
                    }
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAppShell);
    } else {
        initAppShell();
    }
})();
