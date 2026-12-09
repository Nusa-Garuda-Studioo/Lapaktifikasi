const STATIC_CACHE = 'lapaktifikasi-static-v4';
const OFFLINE_URL = '/offline';

// Pre-cache minimal aset inti agar halaman offline selalu siap tanpa membebani kunjungan pertama
const PRECACHE_ASSETS = [
    OFFLINE_URL,
    '/assets/img/favicon.png',
    '/assets/img/pwa/icon-192x192.png'
];

// Daftar prefix rute privat, autentikasi, transaksi & dinamis yang TIDAK BOLEH di-cache
const NEVER_CACHE_PREFIXES = [
    '/api/',
    '/webpush/',
    '/livewire/',
    '/login',
    '/pendaftaran',
    '/logout',
    '/lupa_password',
    '/reset_password',
    '/auth/',
    '/redirect',
    '/dashboard',
    '/admin',
    '/seller',
    '/premium',
    '/digital',
    '/metode_pembayaran',
    '/checkout',
    '/bukti_pembayaran',
    '/download_bukti_pembayaran',
    '/proses_checkout_premium',
    '/profile_customer',
    '/ganti_password',
    '/kelola_seller',
    '/kelola_customer',
    '/setting_komisi',
    '/setting_website',
    '/saldo_toko',
    '/menu_produk',
    '/produk_terjual',
    '/telegram',
    '/banned'
];

function isNeverCachePath(pathname) {
    return NEVER_CACHE_PREFIXES.some((prefix) => pathname === prefix || pathname.startsWith(prefix + '/') || pathname.startsWith(prefix));
}

function buildOfflineFallbackResponse() {
    return caches.match(OFFLINE_URL).then((cached) => {
        if (cached) {
            return cached;
        }
        return new Response(
            '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Koneksi Terputus - Lapaktifikasi</title></head><body style="font-family:sans-serif;padding:24px;text-align:center;"><h1>Koneksi Terputus</h1><p>Perangkat Anda sedang offline. Periksa koneksi internet lalu muat ulang halaman.</p><button onclick="location.reload()" style="padding:12px 20px;border-radius:10px;background:#5417D7;color:#fff;border:0;font-weight:700;">Muat Ulang</button></body></html>',
            {
                status: 503,
                headers: { 'Content-Type': 'text/html; charset=utf-8' }
            }
        );
    });
}

// 1. Install Event: Pre-cache aset offline secara individual agar 1 kegagalan tidak menggagalkan seluruh install
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE).then(async (cache) => {
            await Promise.all(
                PRECACHE_ASSETS.map((assetUrl) =>
                    fetch(assetUrl, { cache: 'no-store' })
                        .then((res) => {
                            if (res && res.ok) {
                                return cache.put(assetUrl, res);
                            }
                        })
                        .catch(() => {})
                )
            );
        }).then(() => self.skipWaiting())
    );
});

// 2. Activate Event: Bersihkan seluruh cache versi lama (termasuk v1/v2/v3 yang sempat meng-cache HTML privat)
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((cacheName) => {
                    if (cacheName !== STATIC_CACHE) {
                        return caches.delete(cacheName);
                    }
                })
            );
        }).then(() => self.clients.claim())
    );
});

// 3. Fetch Event: Network-Only untuk semua halaman HTML (mencegah CSRF 419 & kebocoran sesi), cache aman hanya untuk aset statis
self.addEventListener('fetch', (event) => {
    const request = event.request;

    // Hanya tangani GET
    if (request.method !== 'GET') {
        return;
    }

    let url;
    try {
        url = new URL(request.url);
    } catch (e) {
        return;
    }

    // Lewati semua request cross-origin (Midtrans, TriPay, Pakasir, CDN, Google Fonts, ekstensi)
    if (url.origin !== self.location.origin) {
        return;
    }

    // Jangan pernah intercept sw.js atau manifest.json
    if (url.pathname === '/sw.js' || url.pathname === '/manifest.json') {
        return;
    }

    // Lewati langsung endpoint dinamis/API/Livewire/WebPush (bukan navigasi)
    if (
        url.pathname.startsWith('/api/') ||
        url.pathname.startsWith('/webpush/') ||
        url.pathname.startsWith('/livewire/') ||
        url.pathname.startsWith('/varian/')
    ) {
        return;
    }

    // A. Navigasi HTML (Network-Only dengan Offline Fallback)
    // Tidak menyimpan HTML ke cache agar token CSRF, status login, dan data keranjang/riwayat tidak pernah basi
    const isNavigation = request.mode === 'navigate' ||
        (request.headers.get('accept') && request.headers.get('accept').includes('text/html'));

    if (isNavigation) {
        event.respondWith(
            fetch(request).catch(() => buildOfflineFallbackResponse())
        );
        return;
    }

    // Lewati rute privat/transaksi non-navigasi lainnya
    if (isNeverCachePath(url.pathname)) {
        return;
    }

    // B. Aset Vite ber-hash (/build/*): Cache-First dengan fallback aman
    if (url.pathname.startsWith('/build/')) {
        event.respondWith(
            caches.match(request).then((cachedResponse) => {
                if (cachedResponse) {
                    return cachedResponse;
                }
                return fetch(request)
                    .then((networkResponse) => {
                        if (networkResponse && networkResponse.ok && networkResponse.type === 'basic') {
                            const clone = networkResponse.clone();
                            caches.open(STATIC_CACHE).then((cache) => cache.put(request, clone)).catch(() => {});
                        }
                        return networkResponse;
                    })
                    .catch(() => new Response('', { status: 504, statusText: 'Offline' }));
            })
        );
        return;
    }

    // C. Aset Statis Lokal (/assets/*, /css/*, /js/*): Stale-While-Revalidate tanpa pernah mengembalikan undefined
    if (
        url.pathname.startsWith('/assets/') ||
        url.pathname.startsWith('/css/') ||
        url.pathname.startsWith('/js/') ||
        request.destination === 'style' ||
        request.destination === 'script' ||
        request.destination === 'font' ||
        request.destination === 'image'
    ) {
        event.respondWith(
            caches.match(request).then((cachedResponse) => {
                const networkPromise = fetch(request)
                    .then((networkResponse) => {
                        if (networkResponse && networkResponse.ok && networkResponse.type === 'basic') {
                            const clone = networkResponse.clone();
                            caches.open(STATIC_CACHE).then((cache) => cache.put(request, clone)).catch(() => {});
                        }
                        return networkResponse;
                    })
                    .catch(() => cachedResponse || new Response('', { status: 504, statusText: 'Offline' }));

                return cachedResponse || networkPromise;
            })
        );
        return;
    }
});

// 4. Message Event: Skip waiting & bersihkan cache bila diminta (mis. saat logout)
self.addEventListener('message', (event) => {
    if (!event.data) return;
    if (event.data.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
    if (event.data.type === 'CLEAR_DYNAMIC_CACHE') {
        event.waitUntil(
            caches.keys().then((names) =>
                Promise.all(names.map((name) => (name !== STATIC_CACHE ? caches.delete(name) : Promise.resolve())))
            )
        );
    }
});

// 5. Push Event: Tampilkan Web Push Notification
self.addEventListener('push', (event) => {
    let data = {
        title: 'Lapaktifikasi',
        body: 'Ada pembaruan penting untuk akun Anda.',
        icon: '/assets/img/pwa/icon-192x192.png',
        badge: '/assets/img/pwa/icon-96x96.png',
        url: '/katalog'
    };

    if (event.data) {
        try {
            const parsed = event.data.json();
            data = Object.assign(data, parsed);
        } catch (e) {
            data.body = event.data.text();
        }
    }

    const options = {
        body: data.body,
        icon: data.icon || '/assets/img/pwa/icon-192x192.png',
        badge: data.badge || '/assets/img/pwa/icon-96x96.png',
        vibrate: [100, 50, 100],
        data: {
            url: data.url || '/katalog'
        },
        actions: [
            { action: 'open', title: 'Buka' },
            { action: 'close', title: 'Tutup' }
        ]
    };

    event.waitUntil(
        self.registration.showNotification(data.title, options)
    );
});

// 6. Notification Click Event: Fokuskan tab yang cocok dengan resolusi URL absolut
self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    if (event.action === 'close') {
        return;
    }

    const rawUrl = (event.notification.data && event.notification.data.url)
        ? event.notification.data.url
        : '/katalog';

    let targetUrl;
    try {
        targetUrl = new URL(rawUrl, self.location.origin).href;
    } catch (e) {
        targetUrl = self.location.origin + '/katalog';
    }

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
            for (let client of windowClients) {
                if (client.url === targetUrl && 'focus' in client) {
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});
