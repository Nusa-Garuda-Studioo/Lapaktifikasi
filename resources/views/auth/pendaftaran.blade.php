@extends('auth.layout')

@section('title', 'Pendaftaran - Lapaktifikasi')

@section('content')
<h1 class="auth-form-title">Buat Akun Baru</h1>
<p class="auth-form-subtitle">Lengkapi data di bawah ini untuk mulai bertransaksi di Lapaktifikasi.</p>

@if(request('ref') || (isset($ref) && $ref))
    <div class="auth-alert auth-alert-info" role="status">
        <i class="bi bi-gift-fill" aria-hidden="true"></i>
        <span>Kode Referral Aktif: <strong style="text-transform: uppercase;">{{ request('ref') ?? $ref }}</strong></span>
    </div>
@endif

<form method="POST" action="{{ url('proses_pendaftaran') }}">
    @csrf
    <input type="hidden" name="ref" value="{{ old('ref', request('ref') ?? ($ref ?? '')) }}">

    <div class="auth-field">
        <label class="auth-label" for="email">Email</label>
        <div class="auth-input-group">
            <i class="bi bi-envelope auth-input-icon" aria-hidden="true"></i>
            <input id="email" type="email" class="auth-control @error('email') is-invalid @enderror" name="email"
                autocomplete="email" value="{{ old('email') }}" placeholder="email@contoh.com" required>
        </div>
        @error('email')
            <p class="auth-error" role="alert"><i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i> {{ ucfirst($message) }}</p>
        @enderror
    </div>

    <div class="auth-field">
        <label class="auth-label" for="password">Password</label>
        <div class="auth-input-group">
            <i class="bi bi-lock auth-input-icon" aria-hidden="true"></i>
            <input id="password" type="password" class="auth-control has-toggle @error('password') is-invalid @enderror"
                name="password" autocomplete="new-password" placeholder="Minimal 10 karakter" required>
            <button type="button" class="btn-toggle-password" onclick="togglePasswordVisibility('password', this)" aria-label="Tampilkan atau sembunyikan password" aria-pressed="false">
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        </div>
        @error('password')
            <p class="auth-error" role="alert"><i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i> {{ ucfirst($message) }}</p>
        @enderror
    </div>

    <div class="auth-field" style="margin-bottom: 22px;">
        <label class="auth-label" for="kode_referral_input">Kode Referral <span style="font-weight: 500; color: #4B5563;">(Opsional)</span></label>
        <div class="auth-input-group">
            <i class="bi bi-ticket-perforated auth-input-icon" aria-hidden="true"></i>
            <input id="kode_referral_input" type="text" class="auth-control" style="text-transform: uppercase;"
                name="ref_display" placeholder="Masukkan kode referral"
                value="{{ old('ref', request('ref') ?? ($ref ?? '')) }}"
                oninput="document.querySelector('input[name=ref]').value = this.value.toUpperCase()">
        </div>
    </div>

    <button type="submit" class="btn-auth-primary">
        <span>Buat Akun Gratis</span>
    </button>

    <div class="auth-divider">
        <span>atau daftar dengan</span>
    </div>

    <a href="{{ url('redirect') . (request('ref') ? '?ref=' . request('ref') : '') }}" class="btn-auth-google" data-once-click>
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
            <path d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z" fill="#4285F4"/>
            <path d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.15C3.26 21.3 7.31 24 12 24z" fill="#34A853"/>
            <path d="M5.28 14.24A7.32 7.32 0 0 1 4.9 12c0-.83.14-1.63.38-2.24V6.61H1.29A11.97 11.97 0 0 0 0 12c0 1.92.46 3.74 1.29 5.39l3.99-3.15z" fill="#FBBC05"/>
            <path d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.61l3.99 3.15c.95-2.85 3.6-4.96 6.72-4.96z" fill="#EA4335"/>
        </svg>
        <span>Daftar dengan Google</span>
    </a>
</form>

<div class="auth-footer-note">
    Sudah memiliki akun? <a href="{{ url('/login') }}" class="auth-link">Masuk di Sini</a>
</div>
@endsection
