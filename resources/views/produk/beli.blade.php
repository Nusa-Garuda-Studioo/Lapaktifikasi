@extends('layout')

@section('title', 'Checkout Pesanan')

@section('content')

@if($error = Session::get('error'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: "top-end",
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                icon: "error",
                title: @json($error)
            });
        }
    });
</script>
@endif

<div class="row justify-content-center">
    <div class="col-12 col-lg-9">
        <div class="dash-card">
            <h1 class="h4 mb-3 pb-3 border-bottom font-weight-bold text-dark">Checkout Pesanan</h1>

            <form method="post" action="{{ url('proses_checkout') }}">
                @csrf

                @if($user->nomor_telepon == '' || $user->user->name == '')
                <div class="p-3 rounded mb-4" style="background: #fffbeb; border: 1px solid #fde68a; color: #92400e;" role="alert">
                    <div class="d-flex align-items-start" style="gap: 10px;">
                        <i class="bi bi-exclamation-triangle-fill mt-1" style="font-size: 1.15rem; color: #b45309;" aria-hidden="true"></i>
                        <div>
                            <strong>Profil Belum Lengkap!</strong> Lengkapi data profil Anda untuk membeli produk.
                            @if(Auth::check())
                                <a href="{{ url('profile_customer/' . Auth::user()->id) }}" class="font-weight-bold d-block mt-1" style="color: #78350f; text-decoration: underline;">
                                    <i class="bi bi-person-gear mr-1" aria-hidden="true"></i> Lengkapi Profil Sekarang
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
                @endif

                @if($errors->any())
                <div class="alert alert-danger mb-4" role="alert">
                    <strong class="d-block mb-1">Terjadi kesalahan pada formulir:</strong>
                    <ul class="mb-0 pl-3">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                {{-- Hidden inputs untuk menjaga payload POST tetap identik --}}
                <input type="hidden" name="id" value="{{ $produk->id_produk }}">
                <input type="hidden" name="nama_produk" value="{{ $produk->nama_produk }}">
                <input type="hidden" name="deskripsi" value="{{ $produk->deskripsi }}">
                <input type="hidden" name="qty" value="1">
                <input type="hidden" name="harga" value="{{ number_format($produk->harga, 0, ',', '.') }}">

                @error('id') <div class="invalid-feedback d-block mb-2">{{ $message }}</div> @enderror
                @error('nama_produk') <div class="invalid-feedback d-block mb-2">{{ $message }}</div> @enderror
                @error('deskripsi') <div class="invalid-feedback d-block mb-2">{{ $message }}</div> @enderror
                @error('qty') <div class="invalid-feedback d-block mb-2">{{ $message }}</div> @enderror
                @error('harga') <div class="invalid-feedback d-block mb-2">{{ $message }}</div> @enderror

                {{-- Kartu Ringkasan Pesanan --}}
                <div class="rounded border mb-4" style="background: #f8fafc; border-color: #e5e7eb !important; border-radius: 14px !important; overflow: hidden;">
                    <div class="bg-white border-bottom px-3 px-md-4 py-3">
                        <h2 class="mb-0 font-weight-bold text-dark h6">
                            <i class="bi bi-receipt mr-1" style="color: #5417d7;" aria-hidden="true"></i> Ringkasan Pesanan
                        </h2>
                    </div>
                    <div class="p-3 p-md-4">
                        <div class="row mb-3">
                            <div class="col-12 col-md-4 text-muted font-weight-bold small mb-1 mb-md-0">Nama Produk</div>
                            <div class="col-12 col-md-8 font-weight-bold text-dark">{{ $produk->nama_produk }}</div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-12 col-md-4 text-muted font-weight-bold small mb-1 mb-md-0">Deskripsi</div>
                            <div class="col-12 col-md-8 text-muted" style="word-break: break-word;">{{ $produk->deskripsi ?: '-' }}</div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-12 col-md-4 text-muted font-weight-bold small mb-1 mb-md-0">Jumlah (Qty)</div>
                            <div class="col-12 col-md-8">
                                <span class="dash-badge dash-badge-info">1 item</span>
                            </div>
                        </div>

                        <hr class="my-3">

                        <div class="row align-items-center">
                            <div class="col-12 col-md-4 text-muted font-weight-bold small mb-1 mb-md-0">Total Pembayaran</div>
                            <div class="col-12 col-md-8">
                                <span class="h4 font-weight-bold mb-0" style="color: #4312ad; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($produk->harga, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Tombol Aksi & Petunjuk --}}
                <div class="pt-3 border-top">
                    <div class="d-flex flex-column-reverse flex-sm-row justify-content-sm-between align-items-stretch align-items-sm-center" style="gap: 12px;">
                        <a href="{{ url()->previous() && url()->previous() !== url()->current() ? url()->previous() : url('/menu_produk') }}"
                           class="btn btn-outline-secondary font-weight-bold px-4"
                           style="min-height: 46px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
                            <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali
                        </a>

                        @if($user->nomor_telepon != '' && $user->user->name != '')
                            <button type="submit" name="proses_checkout" class="btn font-weight-bold text-white px-4" style="min-height: 46px; border-radius: 10px; background: #5417d7;">
                                Checkout Sekarang <i class="bi bi-arrow-right ml-1" aria-hidden="true"></i>
                            </button>
                        @else
                            <button type="button" class="btn font-weight-bold text-white px-4" style="min-height: 46px; border-radius: 10px; background: #94a3b8; cursor: not-allowed;" disabled title="Lengkapi profil Anda untuk melanjutkan">
                                Checkout Sekarang <i class="bi bi-arrow-right ml-1" aria-hidden="true"></i>
                            </button>
                        @endif
                    </div>

                    <small class="text-muted d-block mt-3 text-sm-right">
                        <i class="bi bi-clock-history mr-1" aria-hidden="true"></i> Stok produk diamankan selama 15 menit setelah checkout.
                    </small>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
