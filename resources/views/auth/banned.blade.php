@extends('auth.layout')

@section('title', 'Akun Dibanned - Lapaktifikasi')

@section('content')
<h1 class="auth-form-title" style="color: #B91C1C;">Akun Dinonaktifkan</h1>
<p class="auth-form-subtitle">Maaf, akun Anda sementara tidak dapat mengakses layanan Lapaktifikasi.</p>

<div class="auth-alert auth-alert-danger" role="alert" style="flex-direction: column;">
    <strong>Status Penangguhan</strong>
    @if(session('banned_reason'))
        <span>Alasan: {{ session('banned_reason') }}</span>
    @else
        <span>Akun Anda telah dinonaktifkan oleh administrator karena pelanggaran ketentuan layanan.</span>
    @endif
</div>

<a href="{{ url('/') }}" class="btn-auth-primary">
    <i class="bi bi-house-door-fill" aria-hidden="true"></i>
    <span>Kembali ke Halaman Utama</span>
</a>
@endsection
