@extends('auth.layout')

@section('title', 'Lupa Password - Lapaktifikasi')

@section('content')
<h1 class="auth-form-title">Lupa Password</h1>
<p class="auth-form-subtitle">Masukkan alamat email terdaftar untuk menerima tautan pemulihan kata sandi.</p>

@if(session()->has('status'))
    <div class="auth-alert auth-alert-success" role="alert">
        <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
        <span>{{ session()->get('status') }}</span>
    </div>
@endif

<form method="POST" action="{{ route('password.email') }}">
    @csrf

    <div class="auth-field" style="margin-bottom: 22px;">
        <label class="auth-label" for="email">Email Terdaftar</label>
        <div class="auth-input-group">
            <i class="bi bi-envelope auth-input-icon" aria-hidden="true"></i>
            <input id="email" type="email" class="auth-control @error('email') is-invalid @enderror" name="email"
                autocomplete="email" value="{{ old('email') }}" placeholder="email@contoh.com" required>
        </div>
        @error('email')
            <p class="auth-error" role="alert"><i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i> {{ ucfirst($message) }}</p>
        @enderror
    </div>

    <button type="submit" class="btn-auth-primary">
        <i class="bi bi-send-fill" aria-hidden="true"></i>
        <span>Kirim Link Reset</span>
    </button>
</form>

<div class="auth-footer-note">
    Ingat kata sandi Anda? <a href="{{ url('/login') }}" class="auth-link">Kembali Masuk</a>
</div>
@endsection
