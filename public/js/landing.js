/**
 * Core Interactive Scripts for Lapaktifikasi Landing / Public Pages
 * Optimized: 0 Forced Reflow, Escape key support (R-26/R-32), click-to-load Maps facade.
 */

(function () {
    'use strict';

    // MOBILE MENU DRAWER
    window.toggleMobileMenu = function () {
        var menu = document.getElementById('mobileMenu');
        var overlay = document.getElementById('mobileMenuOverlay');
        var toggleBtn = document.getElementById('navToggle');
        if (!menu || !overlay) return;
        var isOpen = menu.classList.contains('open');
        if (isOpen) {
            window.closeMobileMenu();
        } else {
            menu.classList.add('open');
            overlay.classList.add('open');
            menu.setAttribute('aria-hidden', 'false');
            if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
            document.body.style.overflow = 'hidden';
        }
    };

    window.closeMobileMenu = function () {
        var menu = document.getElementById('mobileMenu');
        var overlay = document.getElementById('mobileMenuOverlay');
        var toggleBtn = document.getElementById('navToggle');
        if (menu) {
            menu.classList.remove('open');
            menu.setAttribute('aria-hidden', 'true');
        }
        if (overlay) overlay.classList.remove('open');
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    };

    // SINGLE rAF BATCHED SCROLL HANDLER
    var lastScrollY = 0;
    var ticking = false;
    var navbarEl = null;
    var backToTopEl = null;

    function updateScrollState() {
        if (navbarEl) {
            navbarEl.classList.toggle('scrolled', lastScrollY > 24);
        }
        if (backToTopEl) {
            backToTopEl.classList.toggle('visible', lastScrollY > 300);
        }
        ticking = false;
    }

    function onWindowScroll() {
        lastScrollY = window.scrollY || window.pageYOffset;
        if (!ticking) {
            window.requestAnimationFrame(updateScrollState);
            ticking = true;
        }
    }

    // AUTH LOGIN MODAL
    var tabLabels = {
        customer: 'Email Pelanggan',
        admin: 'Email Admin / Seller'
    };

    window.switchModalTab = function (btn, role) {
        document.querySelectorAll('.login-tab').forEach(function (t) {
            t.classList.remove('active');
            t.setAttribute('aria-selected', 'false');
        });
        if (btn) {
            btn.classList.add('active');
            btn.setAttribute('aria-selected', 'true');
        }

        var label = document.getElementById('modal-username-label');
        var emailInput = document.getElementById('modal-email');
        if (label && tabLabels[role]) {
            label.textContent = tabLabels[role];
        }
        if (emailInput && tabLabels[role]) {
            emailInput.placeholder = 'Masukkan ' + tabLabels[role].toLowerCase();
        }
    };

    window.openModal = function (role) {
        var modal = document.getElementById('login-modal');
        if (!modal) return;
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';

        if (role) {
            var targetBtn = document.querySelector('.login-tab[data-role="' + role + '"]');
            if (targetBtn) {
                window.switchModalTab(targetBtn, role);
            }
        }

        setTimeout(function () {
            var emailInput = document.getElementById('modal-email');
            if (emailInput) emailInput.focus();
        }, 80);
    };

    window.closeModal = function () {
        var modal = document.getElementById('login-modal');
        if (modal) {
            modal.classList.remove('open');
            modal.setAttribute('aria-hidden', 'true');
        }
        document.body.style.overflow = '';
    };

    window.closeModalOverlay = function (e) {
        if (e && e.target && e.target.id === 'login-modal') {
            window.closeModal();
        }
    };

    window.togglePassword = function () {
        var pass = document.getElementById('modal-password');
        if (pass) {
            pass.type = pass.type === 'password' ? 'text' : 'password';
        }
    };

    // FAQ ACCORDION (with aria-expanded)
    window.toggleFaq = function (btn) {
        if (!btn) return;
        var answer = btn.nextElementSibling;
        if (!answer) return;
        var isOpen = answer.classList.contains('open');

        document.querySelectorAll('.faq-answer').forEach(function (a) {
            a.classList.remove('open');
        });
        document.querySelectorAll('.faq-question').forEach(function (q) {
            q.classList.remove('open');
            q.setAttribute('aria-expanded', 'false');
        });

        if (!isOpen) {
            answer.classList.add('open');
            btn.classList.add('open');
            btn.setAttribute('aria-expanded', 'true');
        }
    };

    // CLICK-TO-LOAD GOOGLE MAPS FACADE (Saves ~500KB on mobile load)
    window.loadFooterMap = function (btn) {
        if (!btn) return;
        var src = btn.getAttribute('data-map-src');
        var title = btn.getAttribute('data-map-title') || 'Peta Lokasi';
        var wrap = btn.parentElement;
        if (!src || !wrap) return;
        var iframe = document.createElement('iframe');
        iframe.src = src;
        iframe.width = '100%';
        iframe.height = '130';
        iframe.style.border = '0';
        iframe.style.display = 'block';
        iframe.loading = 'lazy';
        iframe.referrerPolicy = 'no-referrer-when-downgrade';
        iframe.title = title;
        wrap.innerHTML = '';
        wrap.appendChild(iframe);
    };

    // SCROLL REVEAL OBSERVER
    function initScrollReveal() {
        var reveals = document.querySelectorAll('.reveal');
        if (!reveals.length) return;
        var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (prefersReduced || !('IntersectionObserver' in window)) {
            reveals.forEach(function (r) { r.classList.add('visible'); });
            return;
        }

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting) {
                    e.target.classList.add('visible');
                    observer.unobserve(e.target);
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -20px 0px' });

        reveals.forEach(function (r) {
            observer.observe(r);
        });
    }

    // SMOOTH SCROLL FOR IN-PAGE HASH LINKS
    function initSmoothScroll() {
        document.querySelectorAll('a[href^="#"]').forEach(function (a) {
            a.addEventListener('click', function (e) {
                var href = this.getAttribute('href');
                if (!href || href === '#') return;
                var target = document.querySelector(href);
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });
    }

    // KEYBOARD ESCAPE FOR DRAWER & MODAL (R-26, R-32)
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            var menu = document.getElementById('mobileMenu');
            if (menu && menu.classList.contains('open')) {
                window.closeMobileMenu();
            }
            var modal = document.getElementById('login-modal');
            if (modal && modal.classList.contains('open')) {
                window.closeModal();
            }
        }
    });

    function init() {
        navbarEl = document.getElementById('navbar');
        backToTopEl = document.querySelector('.back-to-top');

        if (backToTopEl) {
            backToTopEl.addEventListener('click', function () {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        }

        window.addEventListener('scroll', onWindowScroll, { passive: true });
        onWindowScroll();
        initScrollReveal();

        if ('requestIdleCallback' in window) {
            window.requestIdleCallback(initSmoothScroll);
        } else {
            setTimeout(initSmoothScroll, 200);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
