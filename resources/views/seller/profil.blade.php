@extends('layout')

@section('title', 'Profil Toko Saya')

@section('content')

@if($success = Session::get('success'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ title: "Berhasil", text: @json($success), icon: "success" });
        }
    });
</script>
@endif

<div class="row">
    <!-- Left Column: Shop Overview -->
    <div class="col-12 col-lg-4 mb-4 mb-lg-0">
        <div class="dash-card text-center" style="border-top: 4px solid #5417d7;">
            <div class="mb-3">
                @if($toko->logo_toko && \App\Support\MediaUrl::exists('assets/img/logo_toko/' . $toko->logo_toko))
                    <img src="{{ \App\Support\MediaUrl::optimized('assets/img/logo_toko/' . $toko->logo_toko) }}" alt="Logo {{ $toko->nama_toko }}" class="rounded-circle border p-1 mx-auto" width="96" height="96" style="object-fit: cover; width: 96px; height: 96px;">
                @else
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center text-white" style="width: 96px; height: 96px; font-size: 2.25rem; background: #5417d7;">
                        <i class="bi bi-shop" aria-hidden="true"></i>
                    </div>
                @endif
            </div>
            <h1 class="h4 font-weight-bold text-dark mb-1">{{ $toko->nama_toko }}</h1>
            <div class="text-muted small mb-3">ID Toko: #{{ $toko->id_toko }}</div>

            <div class="border-top pt-3 text-left">
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <span class="small text-muted font-weight-bold">Status Toko</span>
                    <span class="dash-badge {{ $toko->status == 'aktif' ? 'dash-badge-success' : 'dash-badge-danger' }}">
                        {{ ucfirst($toko->status) }}
                    </span>
                </div>
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <span class="small text-muted font-weight-bold">Saldo Penjualan</span>
                    <span class="font-weight-bold" style="color: #15803d;">
                        Rp {{ number_format($toko->saldo, 0, ',', '.') }}
                    </span>
                </div>
                <div class="d-flex justify-content-between align-items-center pt-2">
                    <span class="small text-muted font-weight-bold">Skema Komisi</span>
                    @if($toko->komisi_override !== null)
                        <span class="dash-badge dash-badge-info">Override: {{ $toko->komisi_override }}%</span>
                    @else
                        <span class="text-muted small font-weight-bold">Global Default</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Edit Shop Information Form + Telegram -->
    <div class="col-12 col-lg-8">
        <div class="dash-card mb-4">
            <h2 class="h5 font-weight-bold text-dark pb-3 mb-4 border-bottom">Pengaturan Informasi Toko</h2>

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Gagal menyimpan perubahan:</strong>
                    <ul class="mb-0 mt-1 pl-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            <form action="{{ url('seller/profil/update') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="form-group">
                    <label for="nama_toko" class="font-weight-bold small text-dark">Nama Toko</label>
                    <input type="text" class="form-control @error('nama_toko') is-invalid @enderror" id="nama_toko" name="nama_toko" value="{{ old('nama_toko', $toko->nama_toko) }}" style="min-height: 44px; border-radius: 10px;" required>
                    @error('nama_toko')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row">
                    <div class="col-12 col-md-6">
                        <div class="form-group">
                            <label for="no_telp" class="font-weight-bold small text-dark">No. Telepon / WhatsApp Kontak</label>
                            <input type="tel" class="form-control @error('no_telp') is-invalid @enderror" id="no_telp" name="no_telp" value="{{ old('no_telp', $toko->no_telp) }}" style="min-height: 44px; border-radius: 10px;" required>
                            @error('no_telp')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-group">
                            <label for="akun_telegram" class="font-weight-bold small text-dark">Username Telegram</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text" style="border-radius: 10px 0 0 10px;">@</span>
                                </div>
                                <input type="text" class="form-control @error('akun_telegram') is-invalid @enderror" id="akun_telegram" name="akun_telegram" value="{{ old('akun_telegram', $toko->akun_telegram) }}" placeholder="username" style="min-height: 44px; border-radius: 0 10px 10px 0;" required>
                                @error('akun_telegram')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <small class="form-text text-muted">
                                Kontak telegram yang akan ditampilkan ke pembeli.
                            </small>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="logo_toko" class="font-weight-bold small text-dark">Unggah Logo Toko Baru (Opsional)</label>
                    <input type="file" class="form-control-file" id="logo_toko" name="logo_toko" accept="image/jpeg,image/png,image/webp">
                    <small class="form-text text-muted">
                        Ukuran maksimal 2MB. Format: jpeg, png, jpg, webp.
                    </small>
                </div>

                <div class="form-group">
                    <label for="informasi_toko" class="font-weight-bold small text-dark">Informasi Tambahan Toko</label>
                    <textarea class="form-control" id="informasi_toko" name="informasi_toko" rows="4" placeholder="Tuliskan deskripsi toko, jadwal operasional, kebijakan, dll..." style="border-radius: 10px;">{{ old('informasi_toko', $toko->informasi_toko) }}</textarea>
                </div>

                <div class="d-flex justify-content-end pt-2">
                    <button type="submit" class="btn font-weight-bold text-white w-100 w-sm-auto px-4" style="min-height: 46px; border-radius: 10px; background: #5417d7;">
                        <i class="bi bi-check2-circle mr-1" aria-hidden="true"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>

        <!-- Card 2: Hubungkan Akun Telegram Seller -->
        <x-telegram-link-card :user="auth()->user()" role="seller" card-id="telegram" />
    </div>
</div>

@endsection
