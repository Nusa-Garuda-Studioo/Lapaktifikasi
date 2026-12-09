@extends('layout')

@section('title', 'Toko Dibanned')

@section('content')
<div class="row justify-content-center py-3 py-md-4">
    <div class="col-12 col-md-9 col-lg-7">
        <div class="dash-card text-center p-4 p-md-5" style="border-top: 4px solid #b91c1c;">
            <div class="mb-3">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 64px; height: 64px; background: #fee2e2; color: #b91c1c; font-size: 1.75rem;">
                    <i class="bi bi-shop-window" aria-hidden="true"></i>
                </span>
            </div>
            <h1 class="h4 font-weight-bold mb-2" style="color: #b91c1c;">Toko Tidak Dapat Diakses</h1>
            <p class="text-muted mb-0" style="font-size: 0.95rem; line-height: 1.6;">
                Maaf, Anda tidak dapat mengakses toko <strong class="text-dark">{{ $nama_toko }}</strong> karena toko tersebut telah dibanned oleh administrator.
            </p>

            @if(isset($banned_reason) && $banned_reason)
                <div class="p-3 rounded text-left mt-4" style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 0.9rem;">
                    <strong>Alasan:</strong> {{ $banned_reason }}
                </div>
            @endif

            <div class="mt-4">
                <a href="{{ route('daftar_toko') }}" class="btn font-weight-bold text-white px-4 w-100 w-sm-auto" style="min-height: 46px; border-radius: 10px; background: #5417d7; display: inline-flex; align-items: center; justify-content: center; gap: 8px;">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Daftar Toko
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
