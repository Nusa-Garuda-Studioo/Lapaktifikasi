@extends('auth.layout')

@section('title', 'Reset Password - Lapaktifikasi')

@section('content')
<h1 class="auth-form-title">Reset Password</h1>
<p class="auth-form-subtitle">Buat kata sandi baru minimal 10 karakter untuk mengamankan akun Anda.</p>

@if($errors->has('token') || $errors->has('email'))
    <div class="auth-alert auth-alert-danger" role="alert">
        <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
        <span>Proses reset password gagal atau tautan sudah kedaluwarsa.</span>
    </div>
@endif

<form method="POST" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ request()->token }}">
    <input type="hidden" name="email" value="{{ request()->email }}">

    <div class="auth-field">
        <label class="auth-label" for="password">Password Baru</label>
        <div class="auth-input-group">
            <i class="bi bi-lock auth-input-icon" aria-hidden="true"></i>
            <input id="password" type="password" class="auth-control has-toggle @error('password') is-invalid @enderror"
                name="password" autocomplete="new-password" placeholder="Minimal 10 karakter" required>
            <button type="button" class="btn-toggle-password" onclick="togglePasswordVisibility('password', this)" aria-label="Tampilkan atau sembunyikan password baru" aria-pressed="false">
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        </div>
        @error('password')
            <p class="auth-error" role="alert"><i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i> {{ ucfirst($message) }}</p>
        @enderror
    </div>

    <div class="auth-field" style="margin-bottom: 22px;">
        <label class="auth-label" for="password_confirmation">Konfirmasi Password Baru</label>
        <div class="auth-input-group">
            <i class="bi bi-lock-fill auth-input-icon" aria-hidden="true"></i>
            <input id="password_confirmation" type="password"
                class="auth-control has-toggle @error('password_confirmation') is-invalid @enderror"
                name="password_confirmation" autocomplete="new-password" placeholder="Ulangi password baru" required>
            <button type="button" class="btn-toggle-password" onclick="togglePasswordVisibility('password_confirmation', this)" aria-label="Tampilkan atau sembunyikan konfirmasi password" aria-pressed="false">
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        </div>
        @error('password_confirmation')
            <p class="auth-error" role="alert"><i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i> {{ ucfirst($message) }}</p>
        @enderror
    </div>

    <button type="submit" class="btn-auth-primary">
        <i class="bi bi-shield-lock-fill" aria-hidden="true"></i>
        <span>Simpan Password Baru</span>
    </button>
</form>

<div class="auth-footer-note">
    Batal reset password? <a href="{{ url('/login') }}" class="auth-link">Kembali Masuk</a>
</div>
@endsection
