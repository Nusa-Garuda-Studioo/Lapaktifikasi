@extends('layout')

@section('title', 'Beri Review Toko')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/customer-review.css') }}">
@endpush

@section('content')

<div class="review-container">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">
            <div class="mono-card">
                <h1 class="form-title">Tulis Review untuk Toko</h1>

                <!-- Info Produk & Toko -->
                <div class="mb-4 p-3 rounded border" style="background: #f8fafc; border-color: #e5e7eb !important;">
                    <div class="row">
                        <div class="col-12 col-sm-6 mb-3 mb-sm-0">
                            <span class="text-muted d-block small text-uppercase font-weight-bold">Toko</span>
                            <strong class="text-dark" style="word-break: break-word;">{{ $pembelian->varianLayanan->tipeLayanan->produk->toko->nama_toko }}</strong>
                        </div>
                        <div class="col-12 col-sm-6">
                            <span class="text-muted d-block small text-uppercase font-weight-bold">Produk / Paket</span>
                            <strong class="text-dark" style="word-break: break-word;">{{ $pembelian->varianLayanan->tipeLayanan->produk->nama_produk }}</strong>
                            <span class="text-muted d-block small" style="word-break: break-word;">{{ $pembelian->varianLayanan->tipeLayanan->nama_tipe }} ({{ $pembelian->varianLayanan->nama_varian }})</span>
                        </div>
                    </div>
                </div>

                <form action="{{ route('premium.review.store', $pembelian->order_id) }}" method="POST">
                    @csrf

                    <!-- Rating Selector -->
                    <fieldset class="form-group mb-4">
                        <legend class="font-weight-bold text-dark mb-2" style="font-size: 0.95rem;">
                            Berikan Rating <span class="text-danger">*</span>
                        </legend>
                        <div class="star-rating">
                            <input type="radio" id="star5" name="rating" value="5" {{ old('rating') == 5 ? 'checked' : '' }} required />
                            <label for="star5" title="5 Bintang - Sangat Baik" aria-label="5 Bintang - Sangat Baik"><i class="bi bi-star-fill" aria-hidden="true"></i></label>

                            <input type="radio" id="star4" name="rating" value="4" {{ old('rating') == 4 ? 'checked' : '' }} />
                            <label for="star4" title="4 Bintang - Baik" aria-label="4 Bintang - Baik"><i class="bi bi-star-fill" aria-hidden="true"></i></label>

                            <input type="radio" id="star3" name="rating" value="3" {{ old('rating') == 3 ? 'checked' : '' }} />
                            <label for="star3" title="3 Bintang - Cukup" aria-label="3 Bintang - Cukup"><i class="bi bi-star-fill" aria-hidden="true"></i></label>

                            <input type="radio" id="star2" name="rating" value="2" {{ old('rating') == 2 ? 'checked' : '' }} />
                            <label for="star2" title="2 Bintang - Buruk" aria-label="2 Bintang - Buruk"><i class="bi bi-star-fill" aria-hidden="true"></i></label>

                            <input type="radio" id="star1" name="rating" value="1" {{ old('rating') == 1 ? 'checked' : '' }} />
                            <label for="star1" title="1 Bintang - Sangat Buruk" aria-label="1 Bintang - Sangat Buruk"><i class="bi bi-star-fill" aria-hidden="true"></i></label>
                        </div>
                        @error('rating')
                            <small class="text-danger d-block mt-1">{{ $message }}</small>
                        @enderror
                    </fieldset>

                    <!-- Komentar -->
                    <div class="form-group mb-4">
                        <label for="komentar" class="font-weight-bold text-dark mb-1">
                            Komentar / Ulasan <span class="text-muted font-weight-normal">(Opsional)</span>
                        </label>
                        <textarea class="form-control @error('komentar') is-invalid @enderror" id="komentar" name="komentar" rows="5" placeholder="Tuliskan ulasan pengalaman belanja Anda...">{{ old('komentar') }}</textarea>
                        <small class="text-muted d-block mt-1">Maksimal 1000 karakter.</small>
                        @error('komentar')
                            <small class="text-danger d-block mt-1">{{ $message }}</small>
                        @enderror
                    </div>

                    <!-- Buttons -->
                    <div class="review-actions pt-2 border-top">
                        <a href="{{ route('premium.riwayat') }}" class="mono-btn-secondary">
                            <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali
                        </a>
                        <button type="submit" class="mono-btn-primary">
                            <i class="bi bi-send-fill" aria-hidden="true"></i> Kirim Review
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection
