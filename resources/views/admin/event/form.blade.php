@extends('layout')

@section('title', $event ? 'Edit Event Promo' : 'Buat Event Promo')

@section('content')
@php
    $isEdit = $event !== null;
    $val = function (string $field, $default = '') use ($event, $preset) {
        if (old($field) !== null) {
            return old($field);
        }
        if ($event) {
            $v = $event->{$field};
            if ($v instanceof \Carbon\CarbonInterface) {
                return $v->format('Y-m-d\TH:i');
            }
            return $v;
        }
        if ($preset && array_key_exists($field, $preset)) {
            return $preset[$field];
        }
        return $default;
    };
@endphp

<div class="dash-card" style="max-width: 860px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center pb-3 mb-4 border-bottom" style="gap: 10px;">
        <div>
            <h1 class="h4 font-weight-bold text-dark mb-1">{{ $isEdit ? 'Edit Event Promo' : 'Buat Event Promo Baru' }}</h1>
            <p class="text-muted small mb-0">Atur jadwal Teaser, periode Live, warna tema, dan kebijakan penggabungan voucher.</p>
        </div>
        <a href="{{ route('admin.event.index') }}" class="btn btn-outline-secondary font-weight-bold" style="min-height: 44px; border-radius: 10px; display: inline-flex; align-items: center;">
            <i class="bi bi-arrow-left mr-1" aria-hidden="true"></i> Kembali
        </a>
    </div>

    @if(!$isEdit)
        <div class="p-3 rounded-lg border mb-4" style="background: #F8FAFC;">
            <div class="small font-weight-bold text-dark mb-2">Isi Cepat dengan Preset Otomatis:</div>
            <div class="d-flex flex-wrap" style="gap: 8px;">
                <a href="{{ route('admin.event.create', ['preset' => 'tanggal_kembar']) }}" class="btn btn-sm btn-outline-primary font-weight-bold" style="min-height: 38px; display: inline-flex; align-items: center;">
                    Tanggal Kembar Terdekat (1.1-12.12)
                </a>
                <a href="{{ route('admin.event.create', ['preset' => 'payday']) }}" class="btn btn-sm btn-outline-secondary font-weight-bold" style="min-height: 38px; display: inline-flex; align-items: center;">
                    Payday Sale (Tgl 25-28)
                </a>
                <a href="{{ route('admin.event.create', ['preset' => 'flash_sale']) }}" class="btn btn-sm btn-outline-dark font-weight-bold" style="min-height: 38px; display: inline-flex; align-items: center;">
                    Flash Sale Kilat (2 Jam)
                </a>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger border-0 rounded-lg mb-4" role="alert" style="background: #FEF2F2; color: #B91C1C;">
            <div class="font-weight-bold mb-1">Periksa kembali input Anda:</div>
            <ul class="mb-0 pl-3 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $isEdit ? route('admin.event.update', $event->id_event) : route('admin.event.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        <div class="row">
            <div class="col-12 col-md-8 form-group">
                <label for="nama_event" class="font-weight-bold small text-dark">Nama Event <span class="text-danger">*</span></label>
                <input type="text" id="nama_event" name="nama_event" class="form-control" value="{{ $val('nama_event') }}" placeholder="Contoh: Promo Tanggal Kembar 12.12" style="min-height: 44px; border-radius: 10px;" required>
            </div>
            <div class="col-12 col-md-4 form-group">
                <label for="tipe_event" class="font-weight-bold small text-dark">Tipe Event <span class="text-danger">*</span></label>
                <select id="tipe_event" name="tipe_event" class="form-control" style="min-height: 44px; border-radius: 10px;" required>
                    @foreach(\App\Models\EventPromo::TIPE_LABELS as $key => $label)
                        <option value="{{ $key }}" {{ $val('tipe_event', 'tanggal_kembar') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="tagline" class="font-weight-bold small text-dark">Tagline Singkat (tampil di banner &amp; notifikasi)</label>
            <input type="text" id="tagline" name="tagline" class="form-control" value="{{ $val('tagline') }}" placeholder="Contoh: Flash Sale harga coret dan Voucher Drop spesial 12.12!" style="min-height: 44px; border-radius: 10px;">
        </div>

        <div class="form-group">
            <label for="deskripsi" class="font-weight-bold small text-dark">Deskripsi Event</label>
            <textarea id="deskripsi" name="deskripsi" rows="3" class="form-control" style="height: auto; border-radius: 10px;" placeholder="Jelaskan syarat dan keunggulan promo event ini...">{{ $val('deskripsi') }}</textarea>
        </div>

        <div class="row">
            <div class="col-12 col-md-4 form-group">
                <label for="teaser_mulai_pada" class="font-weight-bold small text-dark">Mulai Teaser (Opsional)</label>
                <input type="datetime-local" id="teaser_mulai_pada" name="teaser_mulai_pada" class="form-control" value="{{ $val('teaser_mulai_pada') }}" style="min-height: 44px; border-radius: 10px;">
                <small class="form-text text-muted">Menampilkan halaman "Akan Datang" &amp; tombol Ingatkan Saya.</small>
            </div>
            <div class="col-12 col-md-4 form-group">
                <label for="mulai_pada" class="font-weight-bold small text-dark">Waktu Mulai Live <span class="text-danger">*</span></label>
                <input type="datetime-local" id="mulai_pada" name="mulai_pada" class="form-control" value="{{ $val('mulai_pada') }}" style="min-height: 44px; border-radius: 10px;" required>
            </div>
            <div class="col-12 col-md-4 form-group">
                <label for="selesai_pada" class="font-weight-bold small text-dark">Waktu Selesai <span class="text-danger">*</span></label>
                <input type="datetime-local" id="selesai_pada" name="selesai_pada" class="form-control" value="{{ $val('selesai_pada') }}" style="min-height: 44px; border-radius: 10px;" required>
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-md-4 form-group">
                <label for="priority" class="font-weight-bold small text-dark">Prioritas Banner (makin besar makin utama)</label>
                <input type="number" id="priority" name="priority" min="1" max="999" class="form-control" value="{{ $val('priority', 20) }}" style="min-height: 44px; border-radius: 10px;">
            </div>
            <div class="col-12 col-md-4 form-group">
                <label for="default_max_per_customer" class="font-weight-bold small text-dark">Default Maks. Beli / Akun</label>
                <input type="number" id="default_max_per_customer" name="default_max_per_customer" min="1" max="20" class="form-control" value="{{ $val('default_max_per_customer', 1) }}" style="min-height: 44px; border-radius: 10px;">
            </div>
            <div class="col-12 col-md-4 form-group">
                <label for="accent_color" class="font-weight-bold small text-dark">Warna Aksen Banner</label>
                <input type="color" id="accent_color" name="accent_color" class="form-control p-1" value="{{ $val('accent_color', '#5417D7') }}" style="min-height: 44px; border-radius: 10px;">
            </div>
        </div>

        <div class="form-group">
            <label for="banner_image" class="font-weight-bold small text-dark">Gambar Banner Event (Opsional, JPG/PNG/WEBP maks. 3MB)</label>
            <input type="file" id="banner_image" name="banner_image" class="form-control-file" accept="image/jpeg,image/png,image/webp">
            @if($isEdit && $event->banner_image)
                <div class="mt-2">
                    <img src="{{ asset($event->banner_image) }}" alt="Banner {{ $event->nama_event }}" class="rounded border" style="max-height: 110px;">
                </div>
            @endif
        </div>

        <div class="p-3 rounded-lg border mb-4" style="background: #F8FAFC;">
            <div class="font-weight-bold text-dark small mb-2">Pengaturan Perlindungan War Traffic Tinggi (4.000+ User)</div>
            <div class="row mb-3">
                <div class="col-12 col-md-4 form-group mb-2 mb-md-0">
                    <label for="war_window_before_minutes" class="small text-muted mb-1">War Mode Otomatis Sebelum Mulai (menit)</label>
                    <input type="number" id="war_window_before_minutes" name="war_window_before_minutes" min="0" max="120" class="form-control" value="{{ $val('war_window_before_minutes', 10) }}" style="min-height: 44px; border-radius: 10px;">
                </div>
                <div class="col-12 col-md-4 form-group mb-2 mb-md-0">
                    <label for="war_window_after_minutes" class="small text-muted mb-1">War Mode Otomatis Setelah Mulai (menit)</label>
                    <input type="number" id="war_window_after_minutes" name="war_window_after_minutes" min="0" max="240" class="form-control" value="{{ $val('war_window_after_minutes', 20) }}" style="min-height: 44px; border-radius: 10px;">
                </div>
                <div class="col-12 col-md-4 form-group mb-0">
                    <label for="war_payment_ttl_minutes" class="small text-muted mb-1">Batas Bayar Item War Berbayar (menit)</label>
                    <input type="number" id="war_payment_ttl_minutes" name="war_payment_ttl_minutes" min="1" max="60" class="form-control" value="{{ $val('war_payment_ttl_minutes', 5) }}" style="min-height: 44px; border-radius: 10px;">
                </div>
            </div>
            <div class="custom-control custom-checkbox mb-2">
                <input type="checkbox" class="custom-control-input" id="war_mode_enabled" name="war_mode_enabled" value="1" {{ $val('war_mode_enabled', false) ? 'checked' : '' }}>
                <label class="custom-control-label font-weight-bold text-dark" for="war_mode_enabled">
                    Aktifkan War Mode secara manual sekarang (pause polling non-esensial &amp; aktifkan micro-cache)
                </label>
            </div>
            <div class="custom-control custom-checkbox mb-2">
                <input type="checkbox" class="custom-control-input" id="allow_voucher_stacking" name="allow_voucher_stacking" value="1" {{ $val('allow_voucher_stacking', false) ? 'checked' : '' }}>
                <label class="custom-control-label font-weight-bold text-dark" for="allow_voucher_stacking">
                    Izinkan penggabungan (stacking) kode voucher di atas harga promo Event
                </label>
                <small class="d-block text-muted">Disarankan tetap tidak dicentang agar margin Seller aman saat diskon Flash Sale aktif.</small>
            </div>
            <div class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" {{ $val('is_active', true) ? 'checked' : '' }}>
                <label class="custom-control-label font-weight-bold text-dark" for="is_active">
                    Aktifkan Event sesuai jadwal
                </label>
            </div>
        </div>

        <div class="d-flex justify-content-end" style="gap: 10px;">
            <a href="{{ route('admin.event.index') }}" class="btn btn-outline-secondary font-weight-bold px-4" style="min-height: 46px; border-radius: 10px; display: inline-flex; align-items: center;">Batal</a>
            <button type="submit" class="btn font-weight-bold text-white px-4" style="min-height: 46px; border-radius: 10px; background: #5417D7;">
                <i class="bi bi-check-lg mr-1" aria-hidden="true"></i> {{ $isEdit ? 'Simpan Perubahan' : 'Buat Event Promo' }}
            </button>
        </div>
    </form>
</div>
@endsection
