(function () {
    'use strict';

    var rootEl = document.getElementById('lp-pwa-root');
    var isAuthenticated = rootEl ? rootEl.getAttribute('data-pwa-auth') === '1' : false;
    var currentUserId = rootEl ? (rootEl.getAttribute('data-pwa-user-id') || '') : '';

    var toastTimer = null;
    function showLpToast(msg, durationMs) {
        var toast = document.getElementById('lp-pwa-toast');
        var toastMsg = document.getElementById('lp-toast-msg');
        if (!toast || !toastMsg) return;
        toastMsg.textContent = msg;
        toast.classList.add('lp-show');
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            toast.classList.remove('lp-show');
        }, durationMs || 4000);
    }

    function getCsrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function urlBase64ToUint8Array(base64String) {
        var padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        var base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        var rawData = window.atob(base64);
        var outputArray = new Uint8Array(rawData.length);
        for (var i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    function isIos() {
        return /iphone|ipad|ipod/.test(window.navigator.userAgent.toLowerCase());
    }

    function isInAppWebView() {
        var ua = window.navigator.userAgent || '';
        return /FBAN|FBAV|Instagram|Line\/|TikTok|BytedanceWebview|WhatsApp|Telegram|wv\)/i.test(ua);
    }

    function isInStandalone() {
        return ('standalone' in window.navigator && window.navigator.standalone) ||
            window.matchMedia('(display-mode: standalone)').matches ||
            window.location.search.indexOf('source=pwa') !== -1 ||
            document.referrer.indexOf('android-app://') !== -1;
    }

    // Registrasi Service Worker segera tanpa menunda agar kriteria instalabilitas PWA terpenuhi cepat
    function registerServiceWorker() {
        if (!('serviceWorker' in navigator)) return;
        if (!window.isSecureContext && window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1') {
            return;
        }

        navigator.serviceWorker.register('/sw.js', { scope: '/' })
            .then(function (registration) {
                if (registration.waiting) {
                    registration.waiting.postMessage({ type: 'SKIP_WAITING' });
                }

                // Jika user sudah login dan izin notifikasi sudah granted, sinkronkan subscription perangkat dengan user_id saat ini
                if (isAuthenticated && 'Notification' in window && Notification.permission === 'granted') {
                    var syncedKey = 'lp_pwa_push_synced_uid';
                    navigator.serviceWorker.ready.then(function (reg) {
                        if (!reg || !reg.pushManager) return;
                        reg.pushManager.getSubscription().then(function (sub) {
                            if (!sub) {
                                window.LapaktifikasiPWA.requestPush(true);
                            } else if (sessionStorage.getItem(syncedKey) !== currentUserId) {
                                syncExistingSubscription(sub).then(function (ok) {
                                    if (ok) sessionStorage.setItem(syncedKey, currentUserId);
                                });
                            }
                        }).catch(function () {});
                    }).catch(function () {});
                }
            })
            .catch(function (err) {
                if (console && console.warn) {
                    console.warn('[PWA] Registrasi Service Worker gagal:', err && err.message ? err.message : err);
                }
            });
    }

    async function syncExistingSubscription(subscription) {
        if (!isAuthenticated || !subscription) return false;
        try {
            var subJson = subscription.toJSON();
            if (!subJson || !subJson.endpoint || !subJson.keys) return false;
            var res = await fetch('/webpush/subscribe', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    endpoint: subJson.endpoint,
                    keys: subJson.keys,
                    contentEncoding: 'aes128gcm'
                })
            });
            return res.ok;
        } catch (e) {
            return false;
        }
    }

    // Bersihkan cache dinamis Service Worker saat logout
    document.addEventListener('submit', function (e) {
        if (e.target && e.target.id === 'lp-logout-form') {
            try { sessionStorage.removeItem('lp_pwa_push_synced_uid'); } catch (err) {}
            if ('serviceWorker' in navigator && navigator.serviceWorker.controller) {
                navigator.serviceWorker.controller.postMessage({ type: 'CLEAR_DYNAMIC_CACHE' });
            }
        }
    });

    var notifBar = document.getElementById('lp-pwa-notif-bar');
    var notifGrantBtn = document.getElementById('lp-notif-grant-btn');
    var notifDismissBtn = document.getElementById('lp-notif-dismiss-btn');
    var NOTIF_DISMISS_KEY = 'lp_pwa_notif_dismissed_v1';

    function checkNotificationBar() {
        if (!isAuthenticated || !notifBar) return;
        if (!('Notification' in window) || !('PushManager' in window)) return;
        if (Notification.permission === 'granted' || Notification.permission === 'denied') return;
        var dismissedAt = localStorage.getItem(NOTIF_DISMISS_KEY);
        if (dismissedAt && (Date.now() - parseInt(dismissedAt, 10)) < (3 * 24 * 60 * 60 * 1000)) {
            return;
        }
        setTimeout(function () {
            if (notifBar) notifBar.classList.add('lp-show');
        }, 2500);
    }

    if (notifGrantBtn) {
        notifGrantBtn.addEventListener('click', async function () {
            if (notifBar) notifBar.classList.remove('lp-show');
            await window.LapaktifikasiPWA.requestPush(false);
        });
    }

    if (notifDismissBtn) {
        notifDismissBtn.addEventListener('click', function () {
            if (notifBar) notifBar.classList.remove('lp-show');
            localStorage.setItem(NOTIF_DISMISS_KEY, Date.now().toString());
        });
    }

    // Ambil prompt yang sudah tertangkap lebih awal di <head>
    var deferredPrompt = window.__lpDeferredPrompt || null;
    var banner = document.getElementById('lp-pwa-install-banner');
    var installBtn = document.getElementById('lp-install-btn');
    var closeBtn = document.getElementById('lp-close-btn');
    var INSTALL_DISMISS_KEY = 'lp_pwa_install_dismissed_v2';

    function scheduleInstallBanner() {
        if (!banner || !deferredPrompt || isInStandalone()) return;
        var t = localStorage.getItem(INSTALL_DISMISS_KEY);
        var isDismissed = t && ((Date.now() - parseInt(t, 10)) < (7 * 24 * 60 * 60 * 1000));
        if (!isDismissed) {
            setTimeout(function () {
                if (deferredPrompt && (!notifBar || !notifBar.classList.contains('lp-show'))) {
                    banner.classList.add('lp-show');
                }
            }, 3500);
        }
    }

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredPrompt = e;
        window.__lpDeferredPrompt = e;
        scheduleInstallBanner();
    });

    async function triggerDeferredPrompt() {
        if (!deferredPrompt) return false;
        var promptEvent = deferredPrompt;
        deferredPrompt = null;
        window.__lpDeferredPrompt = null;
        if (banner) banner.classList.remove('lp-show');
        try {
            promptEvent.prompt();
            var choice = await promptEvent.userChoice;
            if (choice && choice.outcome === 'accepted') {
                showLpToast('Sedang memasang aplikasi Lapaktifikasi...');
            }
            return true;
        } catch (err) {
            return false;
        }
    }

    if (installBtn) {
        installBtn.addEventListener('click', function () {
            triggerDeferredPrompt();
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            if (banner) banner.classList.remove('lp-show');
            localStorage.setItem(INSTALL_DISMISS_KEY, Date.now().toString());
        });
    }

    window.addEventListener('appinstalled', function () {
        if (banner) banner.classList.remove('lp-show');
        deferredPrompt = null;
        window.__lpDeferredPrompt = null;
        showLpToast('Aplikasi Lapaktifikasi berhasil dipasang.');
    });

    var iosModal = document.getElementById('lp-pwa-ios-modal');
    var iosClose = document.getElementById('lp-ios-close');
    var iosDone = document.getElementById('lp-ios-done');

    function openGuideModal(title, desc, stepsHtml) {
        var titleEl = document.getElementById('lp-ios-title');
        var descEl = document.getElementById('lp-ios-modal-desc');
        var stepsEl = document.getElementById('lp-ios-steps');
        if (titleEl && title) titleEl.textContent = title;
        if (descEl && desc) descEl.textContent = desc;
        if (stepsEl && stepsHtml) stepsEl.innerHTML = stepsHtml;
        if (iosModal) iosModal.classList.add('lp-show');
    }

    function openIosModal(customDesc) {
        var steps = '<div class="lp-ios-step"><span class="lp-ios-badge">1</span><span>Ketuk tombol <strong>Bagikan (Share)</strong> di bilah bawah Safari.</span></div>' +
            '<div class="lp-ios-step"><span class="lp-ios-badge">2</span><span>Gulir lalu pilih <strong>Tambahkan ke Layar Utama</strong>.</span></div>' +
            '<div class="lp-ios-step"><span class="lp-ios-badge">3</span><span>Ketuk <strong>Tambah</strong> di kanan atas, lalu buka aplikasi dari layar utama.</span></div>';
        openGuideModal(
            'Pasang di iPhone / iPad',
            customDesc || 'Tambahkan Lapaktifikasi ke layar utama untuk akses cepat ke katalog dan notifikasi pesanan.',
            steps
        );
    }

    function openWebViewGuideModal() {
        var steps = '<div class="lp-ios-step"><span class="lp-ios-badge">1</span><span>Ketuk ikon menu <strong>titik tiga</strong> di sudut kanan atas layar.</span></div>' +
            '<div class="lp-ios-step"><span class="lp-ios-badge">2</span><span>Pilih <strong>Buka di Chrome</strong> (Android) atau <strong>Buka di Safari</strong> (iPhone).</span></div>' +
            '<div class="lp-ios-step"><span class="lp-ios-badge">3</span><span>Setelah terbuka di browser utama, ketuk tombol <strong>Instal Aplikasi</strong>.</span></div>';
        openGuideModal(
            'Buka di Browser Utama',
            'Browser bawaan aplikasi (WhatsApp, Instagram, TikTok, Telegram) belum mendukung pemasangan aplikasi secara langsung.',
            steps
        );
    }

    function openManualBrowserGuideModal() {
        var steps = '<div class="lp-ios-step"><span class="lp-ios-badge">1</span><span>Ketuk menu browser (ikon <strong>titik tiga</strong> di pojok kanan atas atau ikon <strong>Instal</strong> di bilah alamat).</span></div>' +
            '<div class="lp-ios-step"><span class="lp-ios-badge">2</span><span>Pilih <strong>Instal Aplikasi</strong> atau <strong>Tambahkan ke Layar Utama</strong>.</span></div>' +
            '<div class="lp-ios-step"><span class="lp-ios-badge">3</span><span>Konfirmasi pemasangan untuk membuka Lapaktifikasi langsung dari layar utama.</span></div>';
        openGuideModal(
            'Cara Pasang Aplikasi',
            'Browser Anda belum menampilkan jendela instal otomatis saat ini. Ikuti langkah singkat berikut untuk memasang Lapaktifikasi:',
            steps
        );
    }

    function closeIosModal() {
        if (iosModal) iosModal.classList.remove('lp-show');
    }

    if (iosClose) iosClose.addEventListener('click', closeIosModal);
    if (iosDone) iosDone.addEventListener('click', closeIosModal);
    if (iosModal) {
        iosModal.addEventListener('click', function (e) {
            if (e.target === iosModal) closeIosModal();
        });
    }

    var welcomeModal = document.getElementById('lp-pwa-welcome-modal');
    var welcomeBtn = document.getElementById('lp-welcome-btn');
    var welcomeClose = document.getElementById('lp-welcome-close');
    var welcomeNotifBtn = document.getElementById('lp-welcome-notif-btn');

    function closeWelcomeModal() {
        if (welcomeModal) welcomeModal.classList.remove('lp-show');
    }

    if (welcomeBtn) welcomeBtn.addEventListener('click', closeWelcomeModal);
    if (welcomeClose) welcomeClose.addEventListener('click', closeWelcomeModal);
    if (welcomeModal) {
        welcomeModal.addEventListener('click', function (e) {
            if (e.target === welcomeModal) closeWelcomeModal();
        });
    }

    if (welcomeNotifBtn) {
        welcomeNotifBtn.addEventListener('click', async function () {
            closeWelcomeModal();
            await window.LapaktifikasiPWA.requestPush(false);
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeIosModal();
            closeWelcomeModal();
        }
    });

    function checkFirstTimePwaLaunch() {
        var WELCOME_KEY = 'lp_pwa_first_install_greeted_v2';
        if (isInStandalone() && !localStorage.getItem(WELCOME_KEY)) {
            localStorage.setItem(WELCOME_KEY, Date.now().toString());
            setTimeout(function () {
                if (welcomeModal) welcomeModal.classList.add('lp-show');
            }, 800);
        } else {
            checkNotificationBar();
        }
    }

    window.LapaktifikasiPWA = {
        install: function () {
            if (isInStandalone()) {
                showLpToast('Aplikasi Lapaktifikasi sudah aktif di perangkat Anda.');
                return;
            }
            if (deferredPrompt) {
                triggerDeferredPrompt();
                return;
            }
            if (isInAppWebView()) {
                openWebViewGuideModal();
                return;
            }
            if (isIos()) {
                openIosModal();
                return;
            }
            openManualBrowserGuideModal();
        },

        requestPush: async function (silent) {
            silent = Boolean(silent);

            if (!isAuthenticated) {
                if (!silent) {
                    showLpToast('Silakan masuk ke akun Anda terlebih dahulu untuk mengaktifkan notifikasi pesanan.');
                }
                return false;
            }

            if (!('Notification' in window) || !('PushManager' in window) || !('serviceWorker' in navigator)) {
                if (isIos()) {
                    if (!isInStandalone()) {
                        if (!silent) {
                            openIosModal('Pada iPhone/iPad (iOS), tambahkan Lapaktifikasi ke Layar Utama terlebih dahulu agar notifikasi pesanan dapat aktif.');
                        }
                    } else if (!silent) {
                        showLpToast('Notifikasi Web Push di iOS memerlukan iOS 16.4 atau lebih baru.');
                    }
                } else if (!silent) {
                    showLpToast('Browser ini belum mendukung Web Push Notification.');
                }
                return false;
            }

            var permission = Notification.permission;
            if (permission !== 'granted') {
                permission = await Notification.requestPermission();
            }

            if (permission !== 'granted') {
                if (!silent) {
                    showLpToast('Izin notifikasi belum diberikan. Anda bisa mengaktifkannya lewat pengaturan browser.');
                }
                return false;
            }

            try {
                var reg = await navigator.serviceWorker.ready;
                if (!reg || !reg.pushManager) {
                    throw new Error('Layanan notifikasi perangkat belum siap.');
                }

                var keyRes = await fetch('/webpush/key', { headers: { 'Accept': 'application/json' } });
                if (!keyRes.ok) {
                    throw new Error('Gagal mengambil kunci notifikasi server.');
                }
                var keyData = await keyRes.json();
                if (!keyData.publicKey) {
                    throw new Error('Konfigurasi notifikasi server belum lengkap.');
                }

                var appServerKey = urlBase64ToUint8Array(keyData.publicKey);
                var subscription = await reg.pushManager.getSubscription();
                if (!subscription) {
                    subscription = await reg.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: appServerKey
                    });
                }

                var subJson = subscription.toJSON();
                var saveRes = await fetch('/webpush/subscribe', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        endpoint: subJson.endpoint,
                        keys: subJson.keys,
                        contentEncoding: 'aes128gcm'
                    })
                });

                if (saveRes.status === 401 || saveRes.status === 419) {
                    throw new Error('Sesi login kedaluwarsa. Muat ulang halaman lalu coba lagi.');
                }

                var saveResult = await saveRes.json().catch(function () { return {}; });
                if (saveRes.ok && saveResult.status === 'success') {
                    if (notifBar) notifBar.classList.remove('lp-show');
                    try { sessionStorage.setItem('lp_pwa_push_synced_uid', currentUserId); } catch (e) {}
                    if (!silent) {
                        showLpToast('Notifikasi pesanan berhasil diaktifkan.');
                        try {
                            await reg.showNotification('Notifikasi Lapaktifikasi Aktif', {
                                body: 'Perangkat ini siap menerima info status pembayaran dan kredensial akun.',
                                icon: '/assets/img/pwa/icon-192x192.png',
                                badge: '/assets/img/pwa/icon-96x96.png',
                                data: { url: '/katalog' }
                            });
                        } catch (e) {}
                    }
                    return true;
                }
                throw new Error(saveResult.message || 'Gagal menyimpan data notifikasi perangkat.');
            } catch (err) {
                if (!silent) {
                    var errMsg = (err && err.message) ? err.message : 'Terjadi kendala saat mengaktifkan notifikasi.';
                    showLpToast(errMsg, 5000);
                }
                return false;
            }
        },

        testPush: async function () {
            if (!isAuthenticated) {
                showLpToast('Silakan masuk terlebih dahulu untuk menguji notifikasi.');
                return;
            }
            if (!('serviceWorker' in navigator)) return;
            var reg = await navigator.serviceWorker.ready;
            if (!reg || !reg.pushManager) {
                await this.requestPush(false);
                return;
            }
            var sub = await reg.pushManager.getSubscription();
            if (!sub) {
                var ok = await this.requestPush(false);
                if (!ok) return;
                sub = await reg.pushManager.getSubscription();
            }
            if (!sub) return;
            var subJson = sub.toJSON();
            try {
                var res = await fetch('/webpush/test', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        endpoint: subJson.endpoint,
                        keys: subJson.keys
                    })
                });
                var data = await res.json().catch(function () { return {}; });
                if (res.ok && data.status === 'success') {
                    showLpToast('Notifikasi percobaan berhasil dikirim.');
                } else {
                    showLpToast(data.message || 'Gagal mengirim notifikasi percobaan.', 5000);
                }
            } catch (err) {
                showLpToast('Koneksi terputus saat menguji notifikasi.', 5000);
            }
        }
    };

    window.installLapaktifikasiPWA = window.LapaktifikasiPWA.install;

    // Jalankan inisialisasi segera
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            registerServiceWorker();
            scheduleInstallBanner();
            checkFirstTimePwaLaunch();
        });
    } else {
        registerServiceWorker();
        scheduleInstallBanner();
        checkFirstTimePwaLaunch();
    }
})();
