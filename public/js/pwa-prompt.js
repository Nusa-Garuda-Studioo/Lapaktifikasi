(function () {
    'use strict';

    function runWhenIdle(callback) {
        if ('requestIdleCallback' in window) {
            window.requestIdleCallback(callback, { timeout: 3000 });
        } else {
            setTimeout(callback, 1500);
        }
    }

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            runWhenIdle(function () {
                navigator.serviceWorker.register('/sw.js')
                    .then(function () {
                        if ('Notification' in window && Notification.permission === 'granted') {
                            navigator.serviceWorker.ready.then(function (reg) {
                                reg.pushManager.getSubscription().then(function (sub) {
                                    if (!sub && window.LapaktifikasiPWA) {
                                        window.LapaktifikasiPWA.requestPush(true);
                                    }
                                });
                            });
                        }
                    })
                    .catch(function () {});
            });
        });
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

    function showLpToast(msg) {
        var toast = document.getElementById('lp-pwa-toast');
        var toastMsg = document.getElementById('lp-toast-msg');
        if (!toast || !toastMsg) return;
        toastMsg.textContent = msg;
        toast.classList.add('lp-show');
        setTimeout(function () {
            toast.classList.remove('lp-show');
        }, 3500);
    }

    function isIos() {
        return /iphone|ipad|ipod/.test(window.navigator.userAgent.toLowerCase());
    }

    function isInStandalone() {
        return ('standalone' in window.navigator && window.navigator.standalone) ||
            window.matchMedia('(display-mode: standalone)').matches ||
            window.location.search.includes('source=pwa') ||
            document.referrer.includes('android-app://');
    }

    var notifBar = document.getElementById('lp-pwa-notif-bar');
    var notifGrantBtn = document.getElementById('lp-notif-grant-btn');
    var notifDismissBtn = document.getElementById('lp-notif-dismiss-btn');
    var NOTIF_DISMISS_KEY = 'lp_pwa_notif_dismissed_v1';

    function checkNotificationBar() {
        if (!('Notification' in window)) return;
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

    var deferredPrompt = null;
    var banner = document.getElementById('lp-pwa-install-banner');
    var installBtn = document.getElementById('lp-install-btn');
    var closeBtn = document.getElementById('lp-close-btn');
    var INSTALL_DISMISS_KEY = 'lp_pwa_install_dismissed_v2';

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredPrompt = e;
        var t = localStorage.getItem(INSTALL_DISMISS_KEY);
        var isDismissed = t && ((Date.now() - parseInt(t, 10)) < (7 * 24 * 60 * 60 * 1000));
        if (banner && !isDismissed) {
            setTimeout(function () {
                if (!notifBar || !notifBar.classList.contains('lp-show')) {
                    banner.classList.add('lp-show');
                }
            }, 4000);
        }
    });

    if (installBtn) {
        installBtn.addEventListener('click', async function () {
            if (banner) banner.classList.remove('lp-show');
            if (deferredPrompt) {
                deferredPrompt.prompt();
                await deferredPrompt.userChoice;
                deferredPrompt = null;
            }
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
        showLpToast('Lapaktifikasi berhasil dipasang.');
    });

    var iosModal = document.getElementById('lp-pwa-ios-modal');
    var iosClose = document.getElementById('lp-ios-close');
    var iosDone = document.getElementById('lp-ios-done');

    function openIosModal(customDesc) {
        if (customDesc) {
            var descEl = document.getElementById('lp-ios-modal-desc');
            if (descEl) descEl.textContent = customDesc;
        }
        if (iosModal) iosModal.classList.add('lp-show');
    }

    function closeIosModal() {
        if (iosModal) iosModal.classList.remove('lp-show');
    }

    if (iosClose) iosClose.addEventListener('click', closeIosModal);
    if (iosDone) iosDone.addEventListener('click', closeIosModal);

    var welcomeModal = document.getElementById('lp-pwa-welcome-modal');
    var welcomeBtn = document.getElementById('lp-welcome-btn');
    var welcomeClose = document.getElementById('lp-welcome-close');
    var welcomeNotifBtn = document.getElementById('lp-welcome-notif-btn');

    function closeWelcomeModal() {
        if (welcomeModal) welcomeModal.classList.remove('lp-show');
    }

    if (welcomeBtn) welcomeBtn.addEventListener('click', closeWelcomeModal);
    if (welcomeClose) welcomeClose.addEventListener('click', closeWelcomeModal);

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

    window.addEventListener('load', function () {
        runWhenIdle(checkFirstTimePwaLaunch);
    });

    window.LapaktifikasiPWA = {
        install: function () {
            if (deferredPrompt) {
                deferredPrompt.prompt();
            } else if (isIos() && !isInStandalone()) {
                openIosModal();
            } else {
                showLpToast('Aplikasi sudah terpasang di perangkat Anda.');
            }
        },

        requestPush: async function (silent) {
            silent = Boolean(silent);
            if (!('Notification' in window) || !('PushManager' in window) || !('serviceWorker' in navigator)) {
                if (isIos()) {
                    if (!isInStandalone()) {
                        if (!silent) {
                            openIosModal('Pada iPhone/iPad (iOS), tambahkan Lapaktifikasi ke Layar Utama terlebih dahulu agar notifikasi Web Push dapat aktif.');
                        }
                    } else if (!silent) {
                        alert('Fitur Push Notifikasi di iOS membutuhkan iOS 16.4 atau lebih baru.');
                    }
                } else if (!silent) {
                    alert('Browser Anda belum mendukung Web Push Notifications.');
                }
                return false;
            }

            var permission = Notification.permission;
            if (permission !== 'granted') {
                permission = await Notification.requestPermission();
            }

            if (permission !== 'granted') {
                if (!silent) {
                    alert('Izin notifikasi belum diizinkan. Silakan aktifkan melalui pengaturan browser Anda.');
                }
                return false;
            }

            try {
                var reg = await navigator.serviceWorker.ready;
                if (!reg || !reg.pushManager) {
                    throw new Error('Service Worker Push Manager tidak tersedia.');
                }

                var keyRes = await fetch('/webpush/key');
                var keyData = await keyRes.json();
                if (!keyData.publicKey) throw new Error('Kunci VAPID publik tidak ditemukan');

                var appServerKey = urlBase64ToUint8Array(keyData.publicKey);
                var existingSub = await reg.pushManager.getSubscription();
                if (existingSub) {
                    try { await existingSub.unsubscribe(); } catch (e) {}
                }

                var subscription = await reg.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: appServerKey
                });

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

                var saveResult = await saveRes.json();
                if (saveResult.status === 'success') {
                    if (notifBar) notifBar.classList.remove('lp-show');
                    showLpToast('Notifikasi berhasil diaktifkan.');

                    if (!silent) {
                        try {
                            await reg.showNotification('Notifikasi Lapaktifikasi Aktif', {
                                body: 'Perangkat ini siap menerima info update pesanan dan promo.',
                                icon: '/assets/img/pwa/icon-192x192.png',
                                badge: '/assets/img/pwa/icon-96x96.png',
                                data: { url: '/katalog' }
                            });
                        } catch (e) {
                            fetch('/webpush/test', {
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
                            }).catch(function () {});
                        }
                    }
                    return true;
                }
                throw new Error(saveResult.message || 'Gagal menyimpan data perangkat');
            } catch (err) {
                if (!silent) {
                    var errMsg = (err && err.message) ? err.message : String(err);
                    alert('Gagal mengaktifkan notifikasi: ' + errMsg);
                }
                return false;
            }
        },

        testPush: async function () {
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
                var data = await res.json();
                if (data.status === 'success') {
                    showLpToast('Notifikasi percobaan berhasil dikirim.');
                } else {
                    alert(data.message || 'Gagal mengirim push notifikasi');
                }
            } catch (err) {
                alert('Terjadi kesalahan: ' + err.message);
            }
        }
    };

    window.installLapaktifikasiPWA = window.LapaktifikasiPWA.install;
})();
