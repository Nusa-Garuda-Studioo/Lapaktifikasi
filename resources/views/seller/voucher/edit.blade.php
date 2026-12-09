@extends('layout')

@section('title', 'Edit Voucher Toko')

@section('content')
<div style="max-width: 820px;">
    <div class="mb-4">
        <h1 class="h3 font-weight-bold text-dark mb-1">Edit Voucher {{ $voucher->kode }}</h1>
        <p class="text-muted small mb-0">Perbarui ketentuan potongan, kuota, dan masa berlaku voucher toko.</p>
    </div>

    @if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0 pl-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="dash-card">
        <form action="{{ route('seller.voucher.update', $voucher->id_voucher) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-group mb-3">
                <label for="kode" class="font-weight-bold small text-dark">Kode Voucher Toko</label>
                <input id="kode" type="text" name="kode" class="form-control text-uppercase" value="{{ old('kode', $voucher->kode) }}" style="min-height: 44px; border-radius: 10px;" required>
            </div>

            <div class="row">
                <div class="col-12 col-md-6 form-group mb-3">
                    <label for="tipe_diskon" class="font-weight-bold small text-dark">Tipe Diskon</label>
                    <select id="tipe_diskon" name="tipe_diskon" class="form-control" style="min-height: 44px; border-radius: 10px;" required>
                        <option value="persen" {{ old('tipe_diskon', $voucher->tipe_diskon) == 'persen' ? 'selected' : '' }}>Persentase (%)</option>
                        <option value="nominal" {{ old('tipe_diskon', $voucher->tipe_diskon) == 'nominal' ? 'selected' : '' }}>Nominal (Rp)</option>
                    </select>
                </div>

                <div class="col-12 col-md-6 form-group mb-3">
                    <label for="nilai_diskon" class="font-weight-bold small text-dark">Nilai Diskon</label>
                    <input id="nilai_diskon" type="number" step="0.01" name="nilai_diskon" class="form-control" value="{{ old('nilai_diskon', (float)$voucher->nilai_diskon) }}" style="min-height: 44px; border-radius: 10px;" required>
                </div>
            </div>

            <div class="row">
                <div class="col-12 col-md-6 form-group mb-3">
                    <label for="maksimal_potongan" class="font-weight-bold small text-dark">Maksimal Potongan (Rp) <span class="text-muted font-weight-normal">(Khusus Persen)</span></label>
                    <input id="maksimal_potongan" type="number" step="0.01" name="maksimal_potongan" class="form-control" value="{{ old('maksimal_potongan', $voucher->maksimal_potongan !== null ? (float)$voucher->maksimal_potongan : '') }}" style="min-height: 44px; border-radius: 10px;">
                </div>

                <div class="col-12 col-md-6 form-group mb-3">
                    <label for="minimal_transaksi" class="font-weight-bold small text-dark">Minimal Transaksi (Rp)</label>
                    <input id="minimal_transaksi" type="number" step="0.01" name="minimal_transaksi" class="form-control" value="{{ old('minimal_transaksi', (float)$voucher->minimal_transaksi) }}" style="min-height: 44px; border-radius: 10px;" required>
                </div>
            </div>

            <div class="row">
                <div class="col-12 col-md-4 form-group mb-3">
                    <label for="kuota_total" class="font-weight-bold small text-dark">Kuota Total</label>
                    <input id="kuota_total" type="number" name="kuota_total" class="form-control" value="{{ old('kuota_total', $voucher->kuota_total) }}" style="min-height: 44px; border-radius: 10px;">
                </div>

                <div class="col-12 col-md-4 form-group mb-3">
                    <label for="berlaku_dari" class="font-weight-bold small text-dark">Berlaku Dari</label>
                    <input id="berlaku_dari" type="date" name="berlaku_dari" class="form-control" value="{{ old('berlaku_dari', $voucher->berlaku_dari ? $voucher->berlaku_dari->format('Y-m-d') : '') }}" style="min-height: 44px; border-radius: 10px;">
                </div>

                <div class="col-12 col-md-4 form-group mb-3">
                    <label for="berlaku_sampai" class="font-weight-bold small text-dark">Berlaku Sampai</label>
                    <input id="berlaku_sampai" type="date" name="berlaku_sampai" class="form-control" value="{{ old('berlaku_sampai', $voucher->berlaku_sampai ? $voucher->berlaku_sampai->format('Y-m-d') : '') }}" style="min-height: 44px; border-radius: 10px;">
                </div>
            </div>

            <div class="mt-4 pt-3 border-top d-flex flex-column-reverse flex-sm-row justify-content-sm-end" style="gap: 10px;">
                <a href="{{ route('seller.voucher.index') }}" class="btn btn-outline-secondary font-weight-bold px-4" style="min-height: 46px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center;">Batal</a>
                <button type="submit" class="btn font-weight-bold text-white px-4" style="min-height: 46px; border-radius: 10px; background: #5417d7;">Update Voucher Toko</button>
            </div>
        </form>
    </div>
</div>
@endsection
