/**
 * Lapaktifikasi Smart Adaptive Polling & Live UI Engine
 * - Polling AJAX JSON ringan dengan auto-pause saat tab tidak aktif (visibilitychange)
 * - Auto-pause saat modal terbuka atau user sedang mengetik (configurable per poller)
 * - Single in-flight guard (AbortController) & backoff otomatis saat error jaringan
 * - Auto-stop saat status transaksi/tiket sudah final
 * - Subtle Toast Manager & Global Sidebar/Topbar Badge Updater
 */
(function () {
    'use strict';

    var pollers = {};
    var toastContainer = null;

    function injectLiveStyles() {
        if (document.getElementById('lp-live-styles')) return;
        var style = document.createElement('style');
        style.id = 'lp-live-styles';
        style.textContent =
            '#lp-toast-stack{position:fixed;top:70px;right:16px;z-index:10850;display:flex;flex-direction:column;gap:8px;max-width:340px;width:calc(100vw - 32px);pointer-events:none;}' +
            '.lp-toast{pointer-events:auto;display:flex;align-items:flex-start;gap:10px;padding:12px 14px;border-radius:12px;background:#FFFFFF;color:#111827;border:1px solid #E5E7EB;box-shadow:0 8px 24px rgba(17,24,39,.12);font-size:13px;line-height:1.45;font-weight:500;transition:opacity .15s ease,transform .15s ease;}' +
            '.lp-toast--success{border-left:4px solid #15803D;}' +
            '.lp-toast--info{border-left:4px solid #5417D7;}' +
            '.lp-toast--warning{border-left:4px solid #92400E;}' +
            '.lp-toast--danger{border-left:4px solid #B91C1C;}' +
            '.lp-toast-close{margin-left:auto;background:transparent;border:0;color:#4B5563;cursor:pointer;font-size:16px;line-height:1;padding:2px 4px;min-width:28px;min-height:28px;}' +
            '.lp-live-badge{display:inline-flex;align-items:center;justify-content:center;min-width:20px;height:20px;padding:0 6px;border-radius:9999px;font-size:11px;font-weight:700;line-height:1;background:#5417D7;color:#FFFFFF;margin-left:auto;}' +
            '.lp-live-badge--danger{background:#B91C1C;color:#FFFFFF;}' +
            '.lp-live-badge--warning{background:#92400E;color:#FFFFFF;}' +
            '.lp-live-badge.is-empty{display:none !important;}' +
            '.lp-flash-updated{animation:lpFlashBg 1.1s ease;}' +
            '@keyframes lpFlashBg{0%{background-color:rgba(84,23,215,.12);}100%{background-color:transparent;}}' +
            '@media (max-width:639px){#lp-toast-stack{top:64px;right:12px;left:12px;width:auto;max-width:none;}}';
        document.head.appendChild(style);
    }

    function ensureToastContainer() {
        injectLiveStyles();
        if (!toastContainer || !document.body.contains(toastContainer)) {
            toastContainer = document.createElement('div');
            toastContainer.id = 'lp-toast-stack';
            toastContainer.setAttribute('aria-live', 'polite');
            toastContainer.setAttribute('aria-atomic', 'false');
            document.body.appendChild(toastContainer);
        }
        return toastContainer;
    }

    function showToast(message, type, durationMs) {
        if (!message) return;
        var container = ensureToastContainer();
        var variant = type || 'info';
        var el = document.createElement('div');
        el.className = 'lp-toast lp-toast--' + variant;
        el.setAttribute('role', 'status');

        var textSpan = document.createElement('span');
        textSpan.textContent = message;
        el.appendChild(textSpan);

        var closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'lp-toast-close';
        closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
        closeBtn.innerHTML = '&times;';
        closeBtn.addEventListener('click', function () {
            if (el.parentNode) el.parentNode.removeChild(el);
        });
        el.appendChild(closeBtn);

        // Batasi maks 3 toast sekaligus
        while (container.children.length >= 3) {
            container.removeChild(container.firstChild);
        }
        container.appendChild(el);

        var ttl = typeof durationMs === 'number' ? durationMs : 4500;
        if (ttl > 0) {
            setTimeout(function () {
                el.style.opacity = '0';
                el.style.transform = 'translateY(-4px)';
                setTimeout(function () {
                    if (el.parentNode) el.parentNode.removeChild(el);
                }, 180);
            }, ttl);
        }
    }

    function isAnyModalOpen() {
        return !!document.querySelector('.modal.show, .swal2-container.swal2-shown');
    }

    function isUserTyping() {
        var active = document.activeElement;
        if (!active) return false;
        var tag = active.tagName;
        return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || active.isContentEditable;
    }

    function createPoller(config) {
        var id = config.id || ('poll_' + Math.random().toString(36).slice(2, 9));
        if (pollers[id]) {
            pollers[id].stop();
        }

        var baseInterval = Math.max(2000, config.intervalMs || 8000);
        var maxInterval = Math.max(baseInterval, config.maxIntervalMs || baseInterval * 3);
        var currentInterval = baseInterval;
        var timer = null;
        var inFlight = false;
        var stopped = false;
        var controller = null;
        var consecutiveErrors = 0;

        function scheduleNext() {
            if (stopped) return;
            clearTimeout(timer);
            timer = setTimeout(tick, currentInterval);
        }

        function shouldPauseNow() {
            if (document.hidden) return true;
            if (config.pauseWhenModalOpen !== false && isAnyModalOpen()) return true;
            if (config.pauseWhenTyping === true && isUserTyping()) return true;
            return false;
        }

        function tick(forceNow) {
            if (stopped) return;
            if (inFlight) {
                scheduleNext();
                return;
            }
            if (!forceNow && shouldPauseNow()) {
                scheduleNext();
                return;
            }

            var url = typeof config.url === 'function' ? config.url() : config.url;
            if (!url) {
                scheduleNext();
                return;
            }

            inFlight = true;
            if (typeof AbortController === 'function') {
                controller = new AbortController();
            }

            var fetchOpts = {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            };
            if (controller) fetchOpts.signal = controller.signal;

            fetch(url, fetchOpts)
                .then(function (res) {
                    if (res.status === 401 || res.status === 403) {
                        stopped = true;
                        return null;
                    }
                    if (!res.ok) {
                        var err = new Error('HTTP ' + res.status);
                        err.status = res.status;
                        throw err;
                    }
                    return res.json();
                })
                .then(function (data) {
                    if (!data || stopped) return;
                    consecutiveErrors = 0;

                    // Saat server mengaktifkan War Mode (paused: true), tahan poller non-esensial ke 60 detik
                    if (data.war_mode === true && data.paused === true) {
                        currentInterval = 60000;
                        return;
                    }

                    var changed = false;
                    if (typeof config.onData === 'function') {
                        changed = config.onData(data) === true;
                    }

                    if (typeof config.shouldStop === 'function' && config.shouldStop(data)) {
                        instance.stop();
                        return;
                    }

                    if (changed) {
                        currentInterval = baseInterval;
                    } else if (config.adaptive !== false) {
                        currentInterval = Math.min(maxInterval, Math.round(currentInterval * 1.25));
                    }
                })
                .catch(function (err) {
                    if (err && err.name === 'AbortError') return;
                    consecutiveErrors++;
                    currentInterval = Math.min(maxInterval * 2, baseInterval * Math.min(4, consecutiveErrors + 1));
                    if (typeof config.onError === 'function') {
                        config.onError(err);
                    }
                })
                .finally(function () {
                    inFlight = false;
                    controller = null;
                    if (!stopped) scheduleNext();
                });
        }

        function onVisibility() {
            if (!document.hidden && !stopped) {
                currentInterval = baseInterval;
                clearTimeout(timer);
                tick(false);
            }
        }

        document.addEventListener('visibilitychange', onVisibility);

        var instance = {
            id: id,
            triggerNow: function () {
                if (stopped) return;
                currentInterval = baseInterval;
                clearTimeout(timer);
                tick(true);
            },
            stop: function () {
                stopped = true;
                clearTimeout(timer);
                if (controller) {
                    try { controller.abort(); } catch (e) {}
                }
                document.removeEventListener('visibilitychange', onVisibility);
                delete pollers[id];
            },
        };

        pollers[id] = instance;

        if (config.immediate === true) {
            tick(true);
        } else {
            scheduleNext();
        }

        return instance;
    }

    function updateBadgeElements(badges) {
        if (!badges || typeof badges !== 'object') return;
        Object.keys(badges).forEach(function (key) {
            var val = parseInt(badges[key], 10) || 0;
            var els = document.querySelectorAll('[data-live-badge="' + key + '"]');
            els.forEach(function (el) {
                var prev = parseInt(el.dataset.lastVal || '0', 10);
                el.dataset.lastVal = String(val);
                el.textContent = val > 99 ? '99+' : String(val);
                if (val > 0) {
                    el.classList.remove('is-empty');
                } else {
                    el.classList.add('is-empty');
                }
                if (prev !== val && val > prev && el.dataset.toastOnIncrease) {
                    showToast(el.dataset.toastOnIncrease, 'info');
                }
            });
        });
    }

    function initGlobalBadgePoller() {
        injectLiveStyles();
        var badgeTargets = document.querySelectorAll('[data-live-badge]');
        if (!badgeTargets.length) return;

        var badgesUrl = document.body.dataset.liveBadgesUrl;
        if (!badgesUrl) return;

        var lastHash = null;
        createPoller({
            id: 'global_badges',
            url: badgesUrl,
            intervalMs: 15000,
            maxIntervalMs: 30000,
            pauseWhenModalOpen: true,
            pauseWhenTyping: false,
            immediate: true,
            onData: function (data) {
                if (!data || !data.badges) return false;
                updateBadgeElements(data.badges);
                var nextHash = data.hash || JSON.stringify(data.badges);
                var changed = lastHash !== null && lastHash !== nextHash;
                lastHash = nextHash;
                return changed;
            },
        });
    }

    window.LpLive = {
        poll: createPoller,
        stop: function (id) {
            if (pollers[id]) pollers[id].stop();
        },
        stopAll: function () {
            Object.keys(pollers).forEach(function (k) { pollers[k].stop(); });
        },
        toast: showToast,
        updateBadges: updateBadgeElements,
        formatRupiah: function (amount) {
            var n = Math.round(Number(amount) || 0);
            return 'Rp ' + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        },
        escapeHtml: function (str) {
            return String(str == null ? '' : str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        },
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initGlobalBadgePoller);
    } else {
        initGlobalBadgePoller();
    }
})();
