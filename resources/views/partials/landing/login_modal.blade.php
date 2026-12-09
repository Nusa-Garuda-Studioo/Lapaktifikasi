@php
    $siteName = isset($websiteSettings) && $websiteSettings->site_name ? $websiteSettings->site_name : 'Lapaktifikasi';
@endphp

<!-- LOGIN MODAL -->
<div class="modal-overlay" id="login-modal" onclick="closeModalOverlay(event)" role="dialog" aria-modal="true" aria-labelledby="login-modal-title" aria-hidden="true">
    <div class="modal-box">
        <button type="button" class="modal-close" onclick="closeModal()" aria-label="Tutup dialog masuk">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
        <div class="modal-header-content">
            <div class="modal-logo" aria-hidden="true">L</div>
            <div class="modal-title" id="login-modal-title">Masuk ke {{ $siteName }}</div>
            <div class="modal-subtitle">Masuk untuk mengakses akun dan produk digital Anda</div>
        </div>
        <div class="login-tabs" role="tablist" aria-label="Pilih tipe akun">
            <button type="button" role="tab" aria-selected="true" class="login-tab active" data-role="customer" onclick="switchModalTab(this, 'customer')">Pelanggan</button>
            <button type="button" role="tab" aria-selected="false" class="login-tab" data-role="admin" onclick="switchModalTab(this, 'admin')">Admin / Seller</button>
        </div>
        <form action="{{ url('/proses_login') }}" method="POST">
            @csrf
            <div class="form-group">
                <label class="form-label" id="modal-username-label" for="modal-email">Email Pelanggan</label>
                <div class="form-input-wrap">
                    <i class="bi bi-person form-icon" aria-hidden="true"></i>
                    <input class="form-input" type="email" id="modal-email" name="email"
                        placeholder="email@contoh.com" required autocomplete="username">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="modal-password">Kata Sandi</label>
                <div class="form-input-wrap">
                    <i class="bi bi-lock form-icon" aria-hidden="true"></i>
                    <input class="form-input" type="password" id="modal-password" name="password"
                        placeholder="Masukkan kata sandi" required autocomplete="current-password">
                </div>
            </div>
            <label class="form-check-row">
                <input type="checkbox" id="modal-show-password" onclick="togglePassword()"> Tampilkan kata sandi
            </label>
            <button class="btn-modal-submit" type="submit">
                <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Masuk Sekarang
            </button>
        </form>
        <div class="modal-register-hint">
            Belum punya akun? <a href="{{ url('/pendaftaran') }}">Daftar gratis sekarang</a>
        </div>
    </div>
</div>
