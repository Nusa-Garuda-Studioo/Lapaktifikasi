/**
 * Lapaktifikasi War Arena 12.12 Engine
 * - Sinkronisasi jam server akurat (tahan clock-skew device)
 * - Transisi 00:00:00 langsung aktifkan tombol TANPA window.location.reload() (anti thundering herd)
 * - Alur 1-klik: Turnstile -> Signed Drop Token -> Atomic Claim Gate
 * - Modal hasil in-place (Menang Rp 0 / Reservasi 5 Menit / Kalah Transparan + CTA Promo Diskon 90%)
 */
(function () {
    'use strict';

    var cfg = window.LP_WAR_CONFIG || null;
    if (!cfg) return;

    var serverOffsetMs = (typeof cfg.serverNowMs === 'number' && cfg.serverNowMs > 0)
        ? (cfg.serverNowMs - Date.now())
        : 0;
    var activeClaimLock = false;
    var turnstileWidgetId = null;
    var turnstileTokenCache = '';
    var statusSyncedAfterZero = false;

    function serverNow() {
        return Date.now() + serverOffsetMs;
    }

    function syncServerClock(serverNowMs) {
        if (typeof serverNowMs === 'number' && serverNowMs > 0) {
            serverOffsetMs = serverNowMs - Date.now();
        }
    }

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : (cfg.csrfToken || '');
    }

    function injectWarStyles() {
        if (document.getElementById('lp-war-styles')) return;
        var style = document.createElement('style');
        style.id = 'lp-war-styles';
        style.textContent =
            '.lp-war-backdrop{position:fixed;inset:0;z-index:10900;background:rgba(17,24,39,.56);display:flex;align-items:center;justify-content:center;padding:16px;}' +
            '.lp-war-modal{width:100%;max-width:440px;background:#FFFFFF;color:#111827;border:1px solid #E5E7EB;border-radius:16px;padding:24px;box-shadow:0 20px 50px rgba(17,24,39,.24);font-family:"Plus Jakarta Sans",system-ui,sans-serif;}' +
            '.lp-war-badge{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:999px;font-size:12px;font-weight:700;margin-bottom:12px;}' +
            '.lp-war-badge--won{background:#DCFCE7;color:#15803D;}' +
            '.lp-war-badge--reserved{background:#EDE9FE;color:#4312AD;}' +
            '.lp-war-badge--sold{background:#FEF3C7;color:#92400E;}' +
            '.lp-war-badge--error{background:#FEE2E2;color:#B91C1C;}' +
            '.lp-war-title{font-family:"Space Grotesk",system-ui,sans-serif;font-size:1.3rem;font-weight:800;line-height:1.25;margin:0 0 8px;color:#111827;}' +
            '.lp-war-desc{font-size:0.93rem;line-height:1.55;color:#4B5563;margin:0 0 16px;}' +
            '.lp-war-stat{background:#F8FAFC;border:1px solid #E5E7EB;border-radius:12px;padding:12px 14px;margin-bottom:18px;font-size:0.88rem;color:#111827;}' +
            '.lp-war-stat strong{color:#4312AD;}' +
            '.lp-war-actions{display:flex;flex-wrap:wrap;gap:10px;}' +
            '.lp-war-btn{flex:1 1 auto;min-height:46px;padding:10px 16px;border-radius:10px;font-weight:700;font-size:0.92rem;text-decoration:none;border:0;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:8px;}' +
            '.lp-war-btn--primary{background:#5417D7;color:#FFFFFF;}' +
            '.lp-war-btn--primary:hover{background:#4312AD;color:#FFFFFF;text-decoration:none;}' +
            '.lp-war-btn--ghost{background:#F8FAFC;color:#111827;border:1px solid #D1D5DB;}' +
            '.lp-war-btn--ghost:hover{background:#F1F5F9;color:#111827;text-decoration:none;}';
        document.head.appendChild(style);
    }

    function escapeHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function closeWarModal() {
        var existing = document.getElementById('lp-war-modal-backdrop');
        if (existing && existing.parentNode) {
            existing.parentNode.removeChild(existing);
        }
    }

    function showWarModal(opts) {
        injectWarStyles();
        closeWarModal();

        var backdrop = document.createElement('div');
        backdrop.id = 'lp-war-modal-backdrop';
        backdrop.className = 'lp-war-backdrop';
        backdrop.setAttribute('role', 'dialog');
        backdrop.setAttribute('aria-modal', 'true');

        var badgeClass = 'lp-war-badge--' + (opts.variant || 'sold');
        var statHtml = opts.statHtml ? ('<div class="lp-war-stat">' + opts.statHtml + '</div>') : '';

        var primaryBtnHtml = '';
        if (opts.primaryHref) {
            primaryBtnHtml = '<a href="' + escapeHtml(opts.primaryHref) + '" class="lp-war-btn lp-war-btn--primary" id="lp-war-primary-cta">' + escapeHtml(opts.primaryLabel || 'Lanjutkan') + '</a>';
        } else if (opts.primaryScrollTo) {
            primaryBtnHtml = '<button type="button" class="lp-war-btn lp-war-btn--primary" id="lp-war-scroll-cta">' + escapeHtml(opts.primaryLabel || 'Lihat Promo Lainnya') + '</button>';
        }

        backdrop.innerHTML =
            '<div class="lp-war-modal">' +
                '<span class="lp-war-badge ' + badgeClass + '">' + escapeHtml(opts.badge || 'Info War 12.12') + '</span>' +
                '<h3 class="lp-war-title">' + escapeHtml(opts.title || '') + '</h3>' +
                '<p class="lp-war-desc">' + escapeHtml(opts.message || '') + '</p>' +
                statHtml +
                '<div class="lp-war-actions">' +
                    primaryBtnHtml +
                    '<button type="button" class="lp-war-btn lp-war-btn--ghost" id="lp-war-close-btn">Tutup</button>' +
                '</div>' +
            '</div>';

        document.body.appendChild(backdrop);

        var closeBtn = document.getElementById('lp-war-close-btn');
        if (closeBtn) closeBtn.addEventListener('click', closeWarModal);

        var scrollBtn = document.getElementById('lp-war-scroll-cta');
        if (scrollBtn && opts.primaryScrollTo) {
            scrollBtn.addEventListener('click', function () {
                closeWarModal();
                var target = document.querySelector(opts.primaryScrollTo);
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        }

        backdrop.addEventListener('click', function (e) {
            if (e.target === backdrop) closeWarModal();
        });
    }

    function initTurnstile() {
        if (!cfg.turnstileEnabled || !cfg.turnstileSiteKey) return;
        var container = document.getElementById('lp-war-turnstile');
        if (!container) return;

        function mountWidget() {
            if (!window.turnstile || turnstileWidgetId !== null) return;
            try {
                turnstileWidgetId = window.turnstile.render(container, {
                    sitekey: cfg.turnstileSiteKey,
                    theme: 'light',
                    callback: function (token) {
                        turnstileTokenCache = token || '';
                    },
                    'expired-callback': function () {
                        turnstileTokenCache = '';
                    },
                    'error-callback': function () {
                        turnstileTokenCache = '';
                    },
                });
            } catch (e) {}
        }

        if (window.turnstile) {
            mountWidget();
        } else {
            var retries = 0;
            var iv = setInterval(function () {
                retries++;
                if (window.turnstile) {
                    clearInterval(iv);
                    mountWidget();
                } else if (retries > 40) {
                    clearInterval(iv);
                }
            }, 250);
        }
    }

    function getTurnstileToken() {
        if (!cfg.turnstileEnabled) return '';
        if (turnstileTokenCache) return turnstileTokenCache;
        if (window.turnstile && turnstileWidgetId !== null) {
            try {
                return window.turnstile.getResponse(turnstileWidgetId) || '';
            } catch (e) {}
        }
        return '';
    }

    function resetTurnstile() {
        turnstileTokenCache = '';
        if (window.turnstile && turnstileWidgetId !== null) {
            try {
                window.turnstile.reset(turnstileWidgetId);
            } catch (e) {}
        }
    }

    function markItemSoldOutInDom(itemId, snapshot) {
        var btns = document.querySelectorAll('[data-war-claim-btn][data-item-id="' + itemId + '"]');
        btns.forEach(function (btn) {
            btn.disabled = true;
            btn.setAttribute('data-war-state', 'sold_out');
            btn.textContent = 'Kuota Drop Habis';
        });

        var remEl = document.querySelector('[data-war-remaining="' + itemId + '"]');
        if (remEl) {
            remEl.textContent = 'Kuota Habis (0 tersisa)';
        }

        var winnerEl = document.querySelector('[data-war-winner-banner="' + itemId + '"]');
        if (winnerEl && snapshot && snapshot.winner_display_name) {
            var secText = snapshot.elapsed_seconds != null ? (' dalam ' + String(snapshot.elapsed_seconds).replace('.', ',') + ' detik') : '';
            winnerEl.textContent = 'Dimenangkan oleh ' + snapshot.winner_display_name + secText;
            winnerEl.hidden = false;
        }
    }

    function updateWarButtonsByServerClock() {
        var now = serverNow();
        var startsAt = typeof cfg.startsAtMs === 'number' ? cfg.startsAtMs : 0;
        var endsAt = typeof cfg.endsAtMs === 'number' ? cfg.endsAtMs : 0;

        document.querySelectorAll('[data-war-claim-btn]').forEach(function (btn) {
            var state = btn.getAttribute('data-war-state');
            if (state === 'sold_out' || state === 'won' || state === 'ended') {
                btn.disabled = true;
                return;
            }

            if (endsAt > 0 && now > endsAt) {
                btn.disabled = true;
                btn.setAttribute('data-war-state', 'ended');
                btn.textContent = 'Sesi War Berakhir';
                return;
            }

            if (startsAt > 0 && now < startsAt) {
                btn.disabled = true;
                var secLeft = Math.max(1, Math.ceil((startsAt - now) / 1000));
                if (secLeft <= 60) {
                    btn.textContent = 'Dibuka dalam ' + secLeft + ' detik...';
                } else {
                    btn.textContent = btn.getAttribute('data-label-locked') || 'Terkunci Hingga Jam Drop';
                }
            } else {
                if (!activeClaimLock) {
                    btn.disabled = false;
                }
                btn.setAttribute('data-war-state', 'live');
                if (!activeClaimLock) {
                    btn.textContent = btn.getAttribute('data-label-live') || 'Klaim Sekarang';
                }
            }
        });

        // Sinkron status ringan sekali saat baru melewati 00:00:00 (dengan jitter acak, TANPA reload halaman)
        if (startsAt > 0 && now >= startsAt && !statusSyncedAfterZero && cfg.statusUrl) {
            statusSyncedAfterZero = true;
            var jitterMs = 400 + Math.floor(Math.random() * 1100);
            setTimeout(fetchWarStatus, jitterMs);
        }
    }

    function fetchWarStatus() {
        if (!cfg.statusUrl) return;
        fetch(cfg.statusUrl, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
        })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data || !data.ok) return;
                syncServerClock(data.server_now_ms);
                if (data.event && data.event.mulai_pada_ms) {
                    cfg.startsAtMs = data.event.mulai_pada_ms;
                }
                if (data.event && data.event.selesai_pada_ms) {
                    cfg.endsAtMs = data.event.selesai_pada_ms;
                }
                if (data.items) {
                    Object.keys(data.items).forEach(function (id) {
                        var it = data.items[id];
                        var remEl = document.querySelector('[data-war-remaining="' + id + '"]');
                        if (remEl) {
                            remEl.textContent = it.remaining > 0
                                ? ('Tersisa ' + it.remaining + ' / ' + it.kuota_promo + ' slot')
                                : 'Kuota Habis (0 tersisa)';
                        }
                        if (it.status === 'sold_out' || it.remaining <= 0) {
                            markItemSoldOutInDom(id, it);
                        }
                    });
                }
                updateWarButtonsByServerClock();
            })
            .catch(function () {});
    }

    function showSoldOutModal(data, itemId) {
        markItemSoldOutInDom(itemId, data);
        var winner = data.winner_display_name || null;
        var sec = data.elapsed_seconds != null ? String(data.elapsed_seconds).replace('.', ',') : null;
        var kuota = data.kuota_promo || 1;
        var statHtml = '';
        if (winner && sec) {
            statHtml = 'Kuota <strong>' + kuota + '/' + kuota + '</strong> sudah dimenangkan dalam <strong>' + escapeHtml(sec) + ' detik</strong> oleh <strong>' + escapeHtml(winner) + '</strong>.';
        } else if (winner) {
            statHtml = 'Kuota <strong>' + kuota + '/' + kuota + '</strong> sudah dimenangkan oleh <strong>' + escapeHtml(winner) + '</strong>.';
        } else {
            statHtml = 'Seluruh kuota <strong>' + kuota + '/' + kuota + '</strong> sesi ini sudah diamankan peserta tercepat.';
        }

        var fallbackAnchor = document.querySelector('#diskon-app') ? '#diskon-app' : '#flash-sale-list';

        showWarModal({
            variant: 'sold',
            badge: 'Kuota Drop Habis',
            title: 'Jangan kecewa, promo lainnya masih terbuka!',
            message: 'Persaingan drop kali ini sangat cepat. Anda masih bisa mengamankan promo Diskon hingga 90% lainnya di bawah.',
            statHtml: statHtml,
            primaryScrollTo: data.redirect_promo_anchor && document.querySelector(data.redirect_promo_anchor)
                ? data.redirect_promo_anchor
                : fallbackAnchor,
            primaryLabel: 'Lihat Promo Diskon 90%',
        });
    }

    function handleClaimClick(btn) {
        if (activeClaimLock || btn.disabled) return;

        if (!cfg.isAuthenticated) {
            window.location.href = cfg.loginUrl || '/login';
            return;
        }

        if (!cfg.isCustomer) {
            showWarModal({
                variant: 'error',
                badge: 'Khusus Akun Pelanggan',
                title: 'Gunakan akun Pelanggan untuk ikut War',
                message: 'Sesi klaim War 12.12 hanya tersedia untuk akun Pelanggan.',
            });
            return;
        }

        var itemId = btn.getAttribute('data-item-id');
        if (!itemId) return;

        var tsToken = getTurnstileToken();
        if (cfg.turnstileEnabled && !tsToken) {
            showWarModal({
                variant: 'error',
                badge: 'Verifikasi Keamanan',
                title: 'Selesaikan verifikasi Cloudflare dulu',
                message: 'Centang atau tunggu verifikasi keamanan Cloudflare selesai di dekat tombol Klaim, lalu klik lagi.',
            });
            return;
        }

        activeClaimLock = true;
        var originalText = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Memproses klaim...';

        var headers = {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        };

        var tokenUrl = (cfg.tokenUrlTemplate || '/api/war/token/__ID__').replace('__ID__', itemId);
        var claimUrl = (cfg.claimUrlTemplate || '/api/war/claim/__ID__').replace('__ID__', itemId);

        fetch(tokenUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: headers,
            body: JSON.stringify({}),
        })
            .then(function (r) {
                return r.json().then(function (body) { return { httpStatus: r.status, body: body }; });
            })
            .then(function (tokRes) {
                var body = tokRes.body || {};
                syncServerClock(body.server_now_ms);

                if (body.status === 'sold_out') {
                    showSoldOutModal(body, itemId);
                    return null;
                }

                if (!body.ok || !body.drop_token) {
                    showWarModal({
                        variant: 'error',
                        badge: tokRes.httpStatus === 425 ? 'Belum Dibuka' : 'Belum Dapat Diproses',
                        title: tokRes.httpStatus === 425 ? 'Sesi War belum dimulai' : 'Klaim belum berhasil',
                        message: body.message || 'Gagal meminta token sesi drop. Coba klik sekali lagi.',
                    });
                    return null;
                }

                return fetch(claimUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: headers,
                    body: JSON.stringify({
                        drop_token: body.drop_token,
                        turnstile_token: tsToken,
                    }),
                }).then(function (r) {
                    return r.json().then(function (claimBody) { return { httpStatus: r.status, body: claimBody }; });
                });
            })
            .then(function (claimRes) {
                if (!claimRes) return;
                var data = claimRes.body || {};
                syncServerClock(data.server_now_ms);
                resetTurnstile();

                if (data.status === 'won') {
                    btn.setAttribute('data-war-state', 'won');
                    btn.textContent = 'Berhasil Dimenangkan!';
                    var secText = data.elapsed_seconds != null ? (String(data.elapsed_seconds).replace('.', ',') + ' detik') : 'kurang dari 1 detik';
                    showWarModal({
                        variant: 'won',
                        badge: 'Pemenang Main Prize Rp 0',
                        title: 'Selamat! Anda memenangkan drop ini!',
                        message: data.message || 'Pesanan Rp 0 Anda langsung lunas otomatis.',
                        statHtml: 'Kode Pesanan: <strong>' + escapeHtml(data.order_id || '-') + '</strong><br>Kecepatan klaim: <strong>' + escapeHtml(secText) + '</strong>',
                        primaryHref: data.credential_url || data.order_url || '/premium/riwayat',
                        primaryLabel: 'Lihat Akun & Pesanan Saya',
                    });
                    return;
                }

                if (data.status === 'reserved') {
                    btn.setAttribute('data-war-state', 'won');
                    btn.textContent = 'Slot Diamankan!';
                    var ttl = data.payment_ttl_minutes || 5;
                    showWarModal({
                        variant: 'reserved',
                        badge: 'Slot Promo Diamankan',
                        title: 'Segera selesaikan pembayaran!',
                        message: data.message || ('Selesaikan pembayaran dalam ' + ttl + ' menit sebelum slot dilepas kembali.'),
                        statHtml: 'Kode Pesanan: <strong>' + escapeHtml(data.order_id || '-') + '</strong><br>Batas waktu bayar: <strong>' + escapeHtml(ttl) + ' menit</strong>',
                        primaryHref: data.payment_url || '/premium/riwayat',
                        primaryLabel: 'Bayar Sekarang',
                    });
                    if (data.payment_url) {
                        setTimeout(function () {
                            window.location.href = data.payment_url;
                        }, 1600);
                    }
                    return;
                }

                if (data.status === 'sold_out') {
                    showSoldOutModal(data, itemId);
                    return;
                }

                showWarModal({
                    variant: 'error',
                    badge: data.status === 'limit_reached' ? 'Batas Tercapai' : 'Info Klaim',
                    title: data.status === 'limit_reached' ? 'Anda sudah mengikuti drop ini' : 'Klaim belum berhasil',
                    message: data.message || 'Terjadi kendala sementara. Silakan coba lagi.',
                });
            })
            .catch(function () {
                resetTurnstile();
                showWarModal({
                    variant: 'error',
                    badge: 'Koneksi Sibuk',
                    title: 'Jaringan sedang sangat padat',
                    message: 'Permintaan Anda belum sempat terproses. Periksa koneksi lalu klik sekali lagi.',
                });
            })
            .finally(function () {
                activeClaimLock = false;
                var state = btn.getAttribute('data-war-state');
                if (state !== 'sold_out' && state !== 'won' && state !== 'ended') {
                    btn.disabled = false;
                    btn.textContent = originalText;
                }
                updateWarButtonsByServerClock();
            });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initTurnstile();
        updateWarButtonsByServerClock();

        document.querySelectorAll('[data-war-claim-btn]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                handleClaimClick(btn);
            });
        });

        setInterval(updateWarButtonsByServerClock, 500);

        // Resync status ringan tiap 12 detik (di-cache 2 detik di server) hanya jika tab aktif
        if (cfg.statusUrl) {
            setInterval(function () {
                if (!document.hidden) {
                    fetchWarStatus();
                }
            }, 12000);
        }
    });

    window.LpWar = {
        serverNow: serverNow,
        refreshStatus: fetchWarStatus,
    };
})();
