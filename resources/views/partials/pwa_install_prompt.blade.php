<link rel="preload" href="{{ asset('css/pwa-prompt.css') }}?v={{ file_exists(public_path('css/pwa-prompt.css')) ? filemtime(public_path('css/pwa-prompt.css')) : 1 }}" as="style" onload="this.onload=null;this.rel='stylesheet'">
<noscript><link rel="stylesheet" href="{{ asset('css/pwa-prompt.css') }}"></noscript>

<!-- 1. Notification Permission Prompt Bar -->
<div id="lp-pwa-notif-bar" role="region" aria-label="Notifikasi pesanan">
    <div class="lp-notif-icon-wrap" aria-hidden="true">
        <i class="bi bi-bell-fill"></i>
    </div>
    <div class="lp-notif-content">
        <div class="lp-notif-title">Aktifkan Notifikasi Pesanan?</div>
        <div class="lp-notif-desc">Terima update status transaksi dan promo di perangkat Anda.</div>
    </div>
    <div class="lp-notif-actions">
        <button type="button" id="lp-notif-grant-btn" class="lp-btn-notif-grant">Aktifkan</button>
        <button type="button" id="lp-notif-dismiss-btn" class="lp-btn-close" aria-label="Tutup pengingat notifikasi">&times;</button>
    </div>
</div>

<!-- 2. Install Banner -->
<div id="lp-pwa-install-banner" role="region" aria-label="Pasang aplikasi">
    <img src="{{ asset('assets/img/pwa/icon-96x96.png') }}" class="lp-banner-icon" width="40" height="40" loading="lazy" decoding="async" alt="Lapaktifikasi">
    <div class="lp-banner-content">
        <div class="lp-banner-title">Pasang Lapaktifikasi</div>
        <div class="lp-banner-desc">Akses cepat dan ringan dari layar beranda HP.</div>
    </div>
    <div class="lp-banner-actions">
        <button type="button" id="lp-install-btn" class="lp-btn-install">Instal</button>
        <button type="button" id="lp-close-btn" class="lp-btn-close" aria-label="Tutup banner instalasi">&times;</button>
    </div>
</div>

<!-- 3. iOS Safari Manual Modal -->
<div id="lp-pwa-ios-modal" role="dialog" aria-modal="true" aria-labelledby="lp-ios-title">
    <div class="lp-ios-card">
        <button type="button" id="lp-ios-close" class="lp-ios-close-x" aria-label="Tutup panduan">&times;</button>
        <img src="{{ asset('assets/img/pwa/icon-96x96.png') }}" width="56" height="56" loading="lazy" decoding="async" style="width: 56px; height: 56px; border-radius: 14px; margin: 0 auto;" alt="Lapaktifikasi">
        <h3 id="lp-ios-title">Pasang di iPhone / iPad</h3>
        <p id="lp-ios-modal-desc">Tambahkan Lapaktifikasi ke layar beranda untuk akses lebih cepat dan dukungan notifikasi.</p>
        <div class="lp-ios-steps">
            <div class="lp-ios-step">
                <span class="lp-ios-badge">1</span>
                <span>Ketuk tombol <strong>Bagikan (Share)</strong> di bilah bawah Safari.</span>
            </div>
            <div class="lp-ios-step">
                <span class="lp-ios-badge">2</span>
                <span>Gulir dan pilih <strong>Tambahkan ke Layar Utama</strong>.</span>
            </div>
            <div class="lp-ios-step">
                <span class="lp-ios-badge">3</span>
                <span>Ketuk <strong>Tambah</strong> di sudut kanan atas, lalu buka dari layar utama.</span>
            </div>
        </div>
        <button type="button" id="lp-ios-done" class="lp-ios-btn-done">Mengerti</button>
    </div>
</div>

<!-- 4. Welcome Modal on First PWA Launch -->
<div id="lp-pwa-welcome-modal" role="dialog" aria-modal="true" aria-labelledby="lp-welcome-title">
    <div class="lp-welcome-card">
        <button type="button" id="lp-welcome-close" class="lp-ios-close-x" aria-label="Tutup">&times;</button>
        <div class="lp-notif-icon-wrap" style="margin: 0 auto 10px; width: 48px; height: 48px;" aria-hidden="true">
            <i class="bi bi-check2-circle"></i>
        </div>
        <h3 id="lp-welcome-title">Aplikasi Lapaktifikasi Siap Digunakan</h3>
        <p>Aktifkan notifikasi agar Anda langsung menerima info status pembayaran dan kredensial akun.</p>
        <div style="display: flex; flex-direction: column; gap: 10px;">
            <button type="button" id="lp-welcome-notif-btn" class="lp-ios-btn-done">
                <i class="bi bi-bell-fill"></i> Aktifkan Notifikasi
            </button>
            <button type="button" id="lp-welcome-btn" class="lp-welcome-secondary">
                Lanjut Belanja
            </button>
        </div>
    </div>
</div>

<!-- Minimal Toast -->
<div id="lp-pwa-toast" role="status" aria-live="polite">
    <span id="lp-toast-msg"></span>
</div>

<script src="{{ asset('js/pwa-prompt.js') }}?v={{ file_exists(public_path('js/pwa-prompt.js')) ? filemtime(public_path('js/pwa-prompt.js')) : 1 }}" defer></script>
