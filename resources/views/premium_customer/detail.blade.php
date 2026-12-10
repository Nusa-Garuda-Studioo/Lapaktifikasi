@extends('layout')

@php
    $minPriceFormatted = number_format($minPrice, 0, ',', '.');
    $storeName = $toko ? $toko->nama_toko : 'Lapaktifikasi';
    $productCleanDesc = Str::limit(strip_tags($produk->deskripsi ?? 'Beli ' . $produk->nama_produk . ' dengan harga terbaik, garansi resmi, dan pengiriman otomatis instan di Lapaktifikasi.'), 155);
    $productImage = $produk->gambar ? asset('assets/img/produk_premium/' . $produk->gambar) : (isset($websiteSettings) && $websiteSettings->logo_path ? asset($websiteSettings->logo_path) : asset('assets/img/brand_ambassador.jpg'));
    $productInStock = $produk->tipe_produk === 'digital'
        || $produk->tipeLayanan->flatMap->varianLayanan->sum('stok_tersedia') > 0;
@endphp

@section('title', $produk->nama_produk . ' - ' . $storeName)
@section('meta_title', 'Jual ' . $produk->nama_produk . ' Murah & Bergaransi - ' . $storeName)
@section('meta_description', $productCleanDesc)
@section('meta_keywords', 'jual ' . strtolower($produk->nama_produk) . ', beli ' . strtolower($produk->nama_produk) . ', ' . strtolower($produk->nama_produk) . ' murah, akun premium, produk digital, software aplikasi, ' . strtolower($storeName))
@section('og_type', 'product')
@section('og_image', $productImage)
@section('canonical_url', $produk->url_publik)

@section('og_extra')
<meta property="product:price:amount" content="{{ $minPrice }}">
<meta property="product:price:currency" content="IDR">
<meta property="product:availability" content="{{ $productInStock ? 'in stock' : 'out of stock' }}">
<meta property="product:retailer_item_id" content="{{ $produk->id_produk }}">
@endsection

@push('schema')
<!-- Schema.org Product Structured Data (Google Rich Results / Shopee Standard) -->
<script type="application/ld+json">
{
  "@@context": "https://schema.org/",
  "@type": "Product",
  "name": {!! json_encode($produk->nama_produk) !!},
  "image": [
    {!! json_encode($productImage) !!}
  ],
  "description": {!! json_encode(Str::limit(strip_tags($produk->deskripsi ?? $produk->nama_produk), 350)) !!},
  "sku": "PROD-{{ $produk->id_produk }}",
  "mpn": "{{ $produk->id_produk }}",
  "brand": {
    "@type": "Brand",
    "name": {!! json_encode($storeName) !!}
  },
  "offers": {
    "@type": "Offer",
    "url": "{{ $produk->url_publik }}",
    "priceCurrency": "IDR",
    "price": "{{ $minPrice }}",
    "itemCondition": "https://schema.org/NewCondition",
    "availability": "https://schema.org/{{ $productInStock ? 'InStock' : 'OutOfStock' }}",
    "seller": {
      "@type": "Organization",
      "name": {!! json_encode($storeName) !!}
    }
  }
}
</script>

<!-- BreadcrumbList Schema for Google Navigation Trail -->
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@type": "BreadcrumbList",
  "itemListElement": [
    {
      "@type": "ListItem",
      "position": 1,
      "name": "Beranda",
      "item": "{{ url('/') }}"
    },
    {
      "@type": "ListItem",
      "position": 2,
      "name": "Katalog Produk",
      "item": "{{ route('premium.katalog') }}"
    },
    {
      "@type": "ListItem",
      "position": 3,
      "name": {!! json_encode($produk->nama_produk) !!},
      "item": "{{ $produk->url_publik }}"
    }
  ]
}
</script>
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/customer-detail.css') }}?v={{ file_exists(public_path('css/pages/customer-detail.css')) ? filemtime(public_path('css/pages/customer-detail.css')) : 1 }}">
@endpush

@section('content')

@if($error = Session::get('error'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ title: "Gagal", text: @json($error), icon: "error" });
        }
    });
</script>
@endif

<div class="shopee-detail-container">
    <!-- Breadcrumb Nav (Toko > Kategori > Nama Produk) -->
    <div class="shopee-breadcrumb">
        @if($toko)
            <a href="{{ route('premium.katalog', ['toko' => $toko->slug ?: $toko->id_toko]) }}"><i class="bi bi-shop mr-1"></i> {{ $toko->nama_toko }}</a>
            <span class="mx-2">&gt;</span>
        @else
            <a href="{{ route('premium.katalog') }}"><i class="bi bi-shop mr-1"></i> Toko</a>
            <span class="mx-2">&gt;</span>
        @endif
        
        <a href="{{ route('premium.katalog', ['kategori' => $produk->kategori ?? $produk->tipe_produk]) }}">
            {{ $produk->kategori ?? ($produk->tipe_produk === 'digital' ? 'Produk Digital' : 'Akun Premium') }}
        </a>
        <span class="mx-2">&gt;</span>
        <span class="text-dark font-weight-bold">{{ $produk->nama_produk }}</span>
    </div>

    <!-- MAIN PRODUCT CARD (2 KOLOM DESKTOP, 1 KOLOM MOBILE) -->
    <div class="shopee-main-card">
        <div class="row">
            <!-- KOLOM KIRI: GALERI GAMBAR -->
            <div class="col-12 col-lg-5 mb-4 mb-lg-0">
                @php
                    $firstGalleryRel = count($gallery) > 0 ? ltrim(str_replace(url('/') . '/', '', $gallery[0]), '/') : null;
                    $hasGalleryImg = $firstGalleryRel && \App\Support\MediaUrl::exists($firstGalleryRel);
                    $hasMainImg = $produk->gambar && \App\Support\MediaUrl::exists('assets/img/produk_premium/' . $produk->gambar);
                @endphp
                <div class="shopee-gallery-main">
                    @if($hasGalleryImg)
                        <img id="mainProductImg" src="{{ \App\Support\MediaUrl::optimized($firstGalleryRel) }}" alt="{{ $produk->nama_produk }}" width="600" height="450" loading="eager" fetchpriority="high" decoding="async">
                    @elseif($hasMainImg)
                        <img id="mainProductImg" src="{{ \App\Support\MediaUrl::optimized('assets/img/produk_premium/' . $produk->gambar) }}" alt="{{ $produk->nama_produk }}" width="600" height="450" loading="eager" fetchpriority="high" decoding="async">
                    @else
                        <div class="d-flex flex-column align-items-center justify-content-center text-muted" style="height:100%;">
                            <i class="bi bi-box-seam" style="font-size: 3.5rem;" aria-hidden="true"></i>
                            <span class="mt-2 font-weight-semibold" style="font-size: 0.85rem;">{{ $produk->nama_produk }}</span>
                        </div>
                    @endif
                </div>

                @if(count($gallery) > 1)
                <!-- BARIS THUMBNAIL MULTI GAMBAR -->
                <div class="shopee-gallery-thumbs">
                    @foreach($gallery as $idx => $imgUrl)
                        <button type="button" class="shopee-thumb-btn {{ $idx === 0 ? 'shopee-thumb-active' : '' }}" onclick="changeMainImage('{{ $imgUrl }}', this)">
                            <img src="{{ $imgUrl }}" alt="Thumb {{ $idx + 1 }}">
                        </button>
                    @endforeach
                </div>
                @endif
            </div>

            <!-- KOLOM KANAN: INFORMASI PRODUK & VARIAN -->
            <div class="col-12 col-lg-7">
                <!-- 1. Nama Produk -->
                <h1 class="shopee-title">{{ $produk->nama_produk }}</h1>

                <!-- 2. Toko & Badge Reputasi -->
                <div class="shopee-store-row">
                    @if($produk->tipe_produk === 'digital')
                        <span class="badge badge-info p-2" style="font-size:0.75rem; font-weight:700;"><i class="bi bi-file-earmark-code"></i> Produk Digital</span>
                    @else
                        <span class="badge badge-dark p-2" style="font-size:0.75rem; font-weight:700;"><i class="bi bi-shield-check"></i> Akun Premium</span>
                    @endif

                    @if($toko)
                        <a href="{{ route('premium.katalog', ['toko' => $toko->slug ?: $toko->id_toko]) }}" class="shopee-store-badge">
                            <i class="bi bi-shop"></i> {{ $toko->nama_toko }}
                        </a>

                        @if($toko->badges && $toko->badges->isNotEmpty())
                            @foreach($toko->badges as $b)
                            <span class="dash-badge" data-toggle="tooltip" title="{{ $b->nama_badge }}: {{ $b->deskripsi }}" style="background: #f3eeff; border: 1px solid #ddd6fe; color: #4312ad; cursor: pointer;">
                                <i class="bi bi-patch-check-fill mr-1" aria-hidden="true"></i> {{ $b->nama_badge }}
                            </span>
                            @endforeach
                        @endif
                    @endif
                </div>

                <!-- 3. Rating & Review Summary -->
                <div class="shopee-rating-summary">
                    @php
                        $avgRating = $toko ? (float) $toko->rating_rata_rata : 5.0;
                        $countReviews = $toko ? (int) $toko->jumlah_review : 0;
                        $fullStars = floor($avgRating);
                        $halfStar = ($avgRating - $fullStars) >= 0.5 ? 1 : 0;
                        $emptyStars = 5 - $fullStars - $halfStar;
                    @endphp
                    <span class="shopee-rating-score">{{ number_format($avgRating, 1) }}</span>
                    <div class="text-warning" style="font-size: 1.05rem;">
                        {!! str_repeat('<i class="bi bi-star-fill"></i>', $fullStars) !!}
                        {!! $halfStar ? '<i class="bi bi-star-half"></i>' : '' !!}
                        {!! str_repeat('<i class="bi bi-star"></i>', $emptyStars) !!}
                    </div>
                    <span class="text-muted">|</span>
                    <span><strong class="text-dark">{{ $countReviews }}</strong> Ulasan Pembeli</span>
                </div>

                {{-- 
                    ================================================================
                    LIVEWIRE MIGRATION SECTION (ProductVariantSelector)
                    Untuk mengaktifkan Livewire Component dan membandingkan hasilnya,
                    cukup un-comment baris di bawah dan comment-out blok Vanilla JS (section 4 s/d 8).
                    ================================================================
                    <livewire:product-variant-selector :product="$produk" />
                --}}

                <!-- 4. Price Box (Range / Single Price + Event Promo Info) -->
                <div class="shopee-price-box flex-column align-items-start" style="gap: 6px;">
                    <div id="detail-event-badges" class="d-none flex-wrap align-items-center" style="gap: 8px;">
                        <a id="detail-event-link" href="#" class="badge px-2 py-1 text-decoration-none" style="background: #EDE9FE; color: #4312AD; font-weight: 700; font-size: 0.78rem; border-radius: 6px;">
                            <i class="bi bi-lightning-charge-fill mr-1" aria-hidden="true"></i><span id="detail-event-name"></span>
                        </a>
                        <span id="detail-event-discount" class="badge px-2 py-1" style="background: #FEF2F2; color: #B91C1C; font-weight: 700; font-size: 0.78rem; border-radius: 6px;"></span>
                    </div>

                    <div class="d-flex flex-wrap align-items-baseline" style="gap: 10px;">
                        <span class="shopee-price-label">Harga:</span>
                        <span class="shopee-price-val" id="selected-price-display">
                            @if($minPrice == $maxPrice)
                                Rp {{ number_format($minPrice, 0, ',', '.') }}
                            @else
                                Rp {{ number_format($minPrice, 0, ',', '.') }} - Rp {{ number_format($maxPrice, 0, ',', '.') }}
                            @endif
                        </span>
                        <span id="selected-normal-price" class="d-none" style="color: #4B5563; text-decoration: line-through; font-size: 0.95rem; font-weight: 600;"></span>
                    </div>

                    <div id="detail-event-quota-wrap" class="d-none w-100 mt-1" style="max-width: 360px;">
                        <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 0.78rem; color: #4B5563; font-weight: 600;">
                            <span id="detail-event-quota-text"></span>
                            <span id="detail-event-max-text"></span>
                        </div>
                        <div style="height: 6px; border-radius: 999px; background: #E5E7EB; overflow: hidden;">
                            <div id="detail-event-quota-bar" style="height: 100%; width: 0%; background: #5417D7; border-radius: 999px;"></div>
                        </div>
                        <div id="detail-event-no-stack" class="d-none mt-2" style="font-size: 0.78rem; color: #92400E; font-weight: 600;">
                            <i class="bi bi-info-circle mr-1" aria-hidden="true"></i>Harga promo Event tidak dapat digabung dengan kode voucher tambahan.
                        </div>
                    </div>
                </div>

                <!-- FORM CHECKOUT FORM [LEGACY BLADE + VANILLA JS] -->
                <form action="{{ url('/proses_checkout_premium') }}" method="POST" id="checkout-form">
                    @csrf
                    <input type="hidden" name="id_varian" id="input_id_varian" value="">
                    <input type="hidden" name="expected_price" id="input_expected_price" value="">

                    @if(config('features.checkout_breakdown') && $customer)
                    <div class="my-3" id="checkout-vouchers">
                        <label for="checkout-voucher-code" class="font-weight-bold">Kode voucher (opsional)</label>
                        <input class="form-control mb-2" id="checkout-voucher-code" name="kode_voucher" maxlength="50" autocomplete="off" placeholder="Masukkan kode voucher atau pilih di bawah">
                        <div class="font-weight-bold mb-2">Voucher tersedia</div>
                        @forelse($checkoutVouchers as $voucher)
                        @php
                            $isPercent = in_array(strtolower((string) ($voucher->tipe_diskon ?? '')), ['persen', 'persentase'], true);
                            $diskonText = isset($voucher->nilai_diskon)
                                ? ($isPercent
                                    ? 'Diskon ' . rtrim(rtrim(number_format((float) $voucher->nilai_diskon, 2, ',', '.'), '0'), ',') . '%' . ($voucher->maksimal_potongan ? ' (maks. Rp ' . number_format((float) $voucher->maksimal_potongan, 0, ',', '.') . ')' : '')
                                    : 'Potongan Rp ' . number_format((float) $voucher->nilai_diskon, 0, ',', '.'))
                                : '';
                        @endphp
                        <div class="border rounded p-2 mb-2 d-flex justify-content-between align-items-center checkout-voucher" data-minimum="{{ $voucher->minimal_transaksi }}">
                            <span>
                                <strong>{{ $voucher->kode }}</strong>
                                @if($diskonText)
                                    <span class="text-primary font-weight-bold ml-1">{{ $diskonText }}</span>
                                @endif
                                <br>
                                <small class="voucher-reason text-muted">Pilih varian untuk melihat syarat</small>
                            </span>
                            <button type="button" class="btn btn-sm btn-outline-primary voucher-use min-h-[44px] px-3" data-code="{{ $voucher->kode }}" disabled>Pakai</button>
                        </div>
                        @empty
                        <p class="text-muted text-sm">Tidak ada voucher tersedia saat ini.</p>
                        @endforelse
                    </div>
                    @endif

                    <!-- 5. Pilihan Varian (Interactive Pill Buttons) -->
                    @forelse($produk->tipeLayanan as $tipeIndex => $tipe)
                    <div class="shopee-variant-group">
                        <span class="shopee-variant-label">
                            <i class="bi bi-layers-fill mr-1"></i> {{ $tipe->nama_tipe }}
                        </span>
                        <div class="shopee-pills-wrap">
                            @foreach($tipe->varianLayanan as $vIndex => $varian)
                            @php
                                $evItem = ($eventPromoMap ?? [])[(int) $varian->id_varian] ?? null;
                                $effectivePrice = $evItem ? (float) $evItem->harga_promo : (float) $varian->harga;
                                $evPayload = $evItem ? [
                                    'event_name' => $evItem->event?->nama_event ?? 'Event Promo',
                                    'event_url' => $evItem->event?->slug ? route('event.show', ['slug' => $evItem->event->slug]) : route('event.index'),
                                    'discount_percent' => $evItem->discountPercent(),
                                    'harga_normal_formatted' => 'Rp ' . number_format((float) $varian->harga, 0, ',', '.'),
                                    'remaining_quota' => $evItem->remainingQuota(),
                                    'kuota_promo' => (int) $evItem->kuota_promo,
                                    'progress_percent' => $evItem->soldProgressPercent(),
                                    'max_per_customer' => (int) ($evItem->max_per_customer ?: 1),
                                    'allow_voucher_stacking' => (bool) ($evItem->event?->allow_voucher_stacking ?? false),
                                ] : null;
                            @endphp
                            <button type="button" 
                                    class="shopee-pill-btn {{ $varian->stok_tersedia <= 0 ? 'shopee-pill-disabled' : '' }}" 
                                    data-id="{{ $varian->id_varian }}"
                                    data-harga="{{ $effectivePrice }}"
                                    data-harga-formatted="Rp {{ number_format($effectivePrice, 0, ',', '.') }}"
                                    data-stok="{{ $varian->stok_tersedia }}"
                                    data-nama="{{ $varian->nama_varian }}"
                                    @if($evPayload) data-event-promo="{{ json_encode($evPayload) }}" @endif
                                    onclick="selectVarian(this)"
                                    {{ $varian->stok_tersedia <= 0 ? 'disabled' : '' }}>
                                <i class="bi bi-check2-circle"></i>
                                {{ $varian->nama_varian }}
                                @if($varian->durasi_hari)
                                    <small class="opacity-75">({{ $varian->durasi_hari }} Hari)</small>
                                @endif
                                @if($evPayload && $evPayload['discount_percent'] > 0)
                                    <span class="badge ml-1" style="background: #FEF2F2; color: #B91C1C; font-size: 0.7rem; font-weight: 800;">-{{ $evPayload['discount_percent'] }}%</span>
                                @endif
                            </button>
                            @endforeach
                        </div>
                    </div>
                    @empty
                    <div class="alert alert-secondary py-2 font-weight-bold mb-3" style="font-size:0.85rem;">
                        Belum ada varian layanan yang dikonfigurasi untuk produk ini.
                    </div>
                    @endforelse

                    @if($produk->tipe_produk === 'digital')
                    <!-- Informasi Tambahan Produk Digital -->
                    <div class="alert alert-info py-2 font-weight-bold mb-3" style="font-size:0.85rem; border-radius:8px;">
                        <i class="bi bi-info-circle-fill mr-1"></i> Produk ini dikirim dalam format akses digital langsung setelah pembayaran.
                    </div>
                    @endif

                    <!-- 6. Status Stok Real-time -->
                    <div class="d-flex align-items-center mb-4" style="gap:12px;">
                        <span class="shopee-variant-label mb-0">Status Stok:</span>
                        <span id="stok-status-badge" class="shopee-stock-badge bg-light text-muted border">
                            Silakan pilih varian layanan di atas
                        </span>
                    </div>

                    <!-- 7. Tombol Aksi Utama (Desktop Layout, 1 transaksi = 1 akun/akses digital) -->
                    <div class="shopee-action-row">
                        <button type="submit" class="shopee-btn-buy" id="btn-buy-desktop">
                            <i class="bi bi-bag-check-fill" style="font-size: 1.15rem;" aria-hidden="true"></i> Beli Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- SECTION BAWAH 1: DESKRIPSI LENGKAP PRODUK -->
    <div class="shopee-section-card">
        <h3 class="shopee-section-header">Deskripsi Lengkap Produk</h3>
        <div class="text-dark" style="line-height: 1.7; font-size: 0.95rem; white-space: pre-line;">
            {{ $produk->deskripsi ?? 'Tidak ada deskripsi tambahan untuk produk ini.' }}
        </div>
    </div>

    <!-- SECTION BAWAH 2: ULASAN PEMBELI -->
    @if($toko && $reviews)
    <div class="shopee-section-card">
        <h3 class="shopee-section-header">Penilaian & Ulasan Pembeli</h3>

        <!-- Rating Breakdown Summary -->
        <div class="shopee-rating-box">
            <div class="row align-items-center">
                <div class="col-lg-3 text-center pb-4 mb-4 border-b border-gray-200 lg:pb-0 lg:mb-0 lg:border-b-0 lg:border-r">
                    <div class="font-display font-bold text-[#111827] leading-none mb-1" style="font-size: 2.75rem;">{{ number_format($avgRating, 1) }}</div>
                    <div class="text-warning my-1" style="font-size: 1.15rem;">
                        {!! str_repeat('<i class="bi bi-star-fill"></i>', $fullStars) !!}
                        {!! $halfStar ? '<i class="bi bi-star-half"></i>' : '' !!}
                        {!! str_repeat('<i class="bi bi-star"></i>', $emptyStars) !!}
                    </div>
                    <span class="text-muted font-weight-bold" style="font-size: 0.85rem;">{{ $countReviews }} total ulasan</span>
                </div>

                <div class="col-lg-9 pl-lg-4">
                    <div style="font-size: 0.82rem;">
                        @for($star = 5; $star >= 1; $star--)
                            @php
                                $count = $ratingDistribution[$star] ?? 0;
                                $percent = $countReviews > 0 ? ($count / $countReviews) * 100 : 0;
                            @endphp
                            <div class="d-flex align-items-center mb-1">
                                <span class="mr-2 font-weight-bold" style="width: 14px;">{{ $star }}</span>
                                <i class="bi bi-star-fill text-warning mr-2" style="font-size: 0.75rem;"></i>
                                <div class="progress flex-grow-1" style="height: 8px; border-radius: 4px; background-color: #e2e8f0;">
                                    <div class="progress-bar bg-dark" style="width: {{ $percent }}%; border-radius: 4px;"></div>
                                </div>
                                <span class="ml-3 text-muted font-weight-bold" style="width: 35px; text-align: right;">{{ $count }}</span>
                            </div>
                        @endfor
                    </div>
                </div>
            </div>
        </div>

        <!-- Review List -->
        <div class="shopee-reviews-list">
            @forelse($reviews as $rev)
                <div class="card border mb-3" style="border-radius: 12px; background: #ffffff; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start flex-wrap mb-2" style="gap: 8px;">
                            <div>
                                @php
                                    $name = $rev->customer->user->name ?? 'Pelanggan';
                                    $parts = explode(' ', trim($name));
                                    $maskedName = $parts[0];
                                    if (count($parts) > 1) {
                                        $maskedName .= ' ' . substr($parts[1], 0, 1) . '.';
                                    }
                                @endphp
                                <strong class="text-dark" style="font-size: 0.95rem;">{{ $maskedName }}</strong>
                                <div class="text-warning mt-1" style="font-size: 0.88rem;">
                                    {!! str_repeat('<i class="bi bi-star-fill"></i>', $rev->rating) !!}
                                    {!! str_repeat('<i class="bi bi-star"></i>', 5 - $rev->rating) !!}
                                </div>
                            </div>
                            <small class="text-muted">{{ $rev->created_at->format('d M Y H:i') }} WIB</small>
                        </div>
                        
                        @if($rev->komentar)
                            <p class="text-dark mb-0 mt-2" style="font-size: 0.92rem; line-height: 1.5;">
                                {!! nl2br(e($rev->komentar)) !!}
                            </p>
                        @else
                            <p class="text-muted mb-0 mt-2 font-italic" style="font-size: 0.88rem;">
                                Pembeli tidak menuliskan komentar ulasan.
                            </p>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-4 border rounded bg-white" style="border-radius: 12px;">
                    <i class="bi bi-chat-left-dots text-muted" style="font-size: 3rem;"></i>
                    <h5 class="text-muted mt-3">Belum ada ulasan untuk toko ini.</h5>
                </div>
            @endforelse

            <div class="d-flex justify-content-center mt-4">
                {{ $reviews->links() }}
            </div>
        </div>
    </div>
    @endif
</div>

<!-- STICKY BOTTOM ACTION BAR UNTUK TABLET & MOBILE -->
<div class="shopee-mobile-sticky-bar">
    <div class="shopee-sticky-price">
        <small>Harga Terpilih</small>
        <strong id="mobile-sticky-price-display">
            @if($minPrice == $maxPrice)
                Rp {{ number_format($minPrice, 0, ',', '.') }}
            @else
                Rp {{ number_format($minPrice, 0, ',', '.') }}+
            @endif
        </strong>
    </div>
    <button type="button" class="btn-mobile-buy" id="btn-buy-mobile" onclick="triggerMobileBuy()">
        <i class="bi bi-bag-check-fill" aria-hidden="true"></i> Beli Sekarang
    </button>
</div>

<script>
    // 1. Pergantian Gambar Utama Galeri (dengan Transisi Fade Halus)
    function changeMainImage(src, element) {
        const mainImg = document.getElementById('mainProductImg');
        if (!mainImg) return;

        mainImg.style.opacity = '0';

        setTimeout(function() {
            mainImg.src = src;
            mainImg.style.opacity = '1';
        }, 150);

        document.querySelectorAll('.shopee-thumb-btn').forEach(btn => {
            btn.classList.remove('shopee-thumb-active');
        });
        element.classList.add('shopee-thumb-active');
    }

    // 2. Pemilihan Varian (Interactive Pill Buttons)
    let selectedVarianId = null;
    let selectedVarianStok = 0;

    function selectVarian(button) {
        let evPromo = null;
        const rawEvPromo = button.getAttribute('data-event-promo');
        if (rawEvPromo) {
            try { evPromo = JSON.parse(rawEvPromo); } catch (e) { evPromo = null; }
        }

        const voucherCodeInput = document.getElementById('checkout-voucher-code');
        const blockVouchers = Boolean(evPromo && !evPromo.allow_voucher_stacking);
        if (voucherCodeInput) {
            voucherCodeInput.disabled = blockVouchers;
            if (blockVouchers) {
                voucherCodeInput.value = '';
                voucherCodeInput.placeholder = 'Voucher nonaktif saat harga promo Event aktif';
            } else {
                voucherCodeInput.placeholder = 'Masukkan kode voucher atau pilih di bawah';
            }
        }

        document.querySelectorAll('.checkout-voucher').forEach(function (item) {
            if (blockVouchers) {
                item.style.opacity = '0.5';
                item.querySelector('.voucher-reason').textContent = 'Tidak dapat digabung dengan harga promo Event';
                item.querySelector('.voucher-use').disabled = true;
                return;
            }
            const missing = Math.max(0, Number(item.dataset.minimum) - Number(button.dataset.harga));
            item.style.opacity = missing > 0 ? '0.55' : '1';
            item.querySelector('.voucher-reason').textContent = missing > 0 ? 'Kurang Rp ' + new Intl.NumberFormat('id-ID').format(missing) : 'Memenuhi minimum belanja';
            item.querySelector('.voucher-use').disabled = missing > 0;
        });

        // Update Event Promo Badges, Normal Price Strikethrough, & Quota Bar
        const evBadges = document.getElementById('detail-event-badges');
        const evLink = document.getElementById('detail-event-link');
        const evName = document.getElementById('detail-event-name');
        const evDiscount = document.getElementById('detail-event-discount');
        const normalPriceEl = document.getElementById('selected-normal-price');
        const quotaWrap = document.getElementById('detail-event-quota-wrap');
        const quotaText = document.getElementById('detail-event-quota-text');
        const maxText = document.getElementById('detail-event-max-text');
        const quotaBar = document.getElementById('detail-event-quota-bar');
        const noStackEl = document.getElementById('detail-event-no-stack');

        if (evPromo) {
            if (evBadges) { evBadges.classList.remove('d-none'); evBadges.classList.add('d-flex'); }
            if (evLink) evLink.href = evPromo.event_url || '#';
            if (evName) evName.textContent = evPromo.event_name || 'Event Promo';
            if (evDiscount) {
                evDiscount.textContent = evPromo.discount_percent > 0 ? ('Hemat ' + evPromo.discount_percent + '%') : 'Harga Promo';
            }
            if (normalPriceEl) {
                normalPriceEl.textContent = evPromo.harga_normal_formatted || '';
                normalPriceEl.classList.remove('d-none');
            }
            if (quotaWrap) quotaWrap.classList.remove('d-none');
            if (quotaText) quotaText.textContent = 'Kuota Flash Sale tersisa ' + evPromo.remaining_quota + ' dari ' + evPromo.kuota_promo;
            if (maxText) maxText.textContent = 'Maks. ' + evPromo.max_per_customer + '/akun';
            if (quotaBar) quotaBar.style.width = Math.min(100, Math.max(6, Number(evPromo.progress_percent || 0))) + '%';
            if (noStackEl) {
                if (blockVouchers) noStackEl.classList.remove('d-none');
                else noStackEl.classList.add('d-none');
            }
        } else {
            if (evBadges) { evBadges.classList.add('d-none'); evBadges.classList.remove('d-flex'); }
            if (normalPriceEl) normalPriceEl.classList.add('d-none');
            if (quotaWrap) quotaWrap.classList.add('d-none');
            if (noStackEl) noStackEl.classList.add('d-none');
        }
        document.querySelectorAll('.shopee-pill-btn').forEach(btn => {
            btn.classList.remove('shopee-pill-active');
        });

        button.classList.add('shopee-pill-active');

        selectedVarianId = button.getAttribute('data-id');
        selectedVarianStok = parseInt(button.getAttribute('data-stok')) || 0;
        const hargaFormatted = button.getAttribute('data-harga-formatted');

        // Update Hidden Input Form (termasuk expected_price untuk cegah perubahan harga diam-diam)
        document.getElementById('input_id_varian').value = selectedVarianId;
        const expectedPriceInput = document.getElementById('input_expected_price');
        if (expectedPriceInput) {
            expectedPriceInput.value = button.getAttribute('data-harga') || '';
        }

        // Update Dynamic Price Display (Desktop & Mobile Sticky Bar)
        const priceDisplay = document.getElementById('selected-price-display');
        const mobilePriceDisplay = document.getElementById('mobile-sticky-price-display');
        if (mobilePriceDisplay) {
            mobilePriceDisplay.innerText = hargaFormatted;
        }
        if (priceDisplay) {
            priceDisplay.style.opacity = '0';
            setTimeout(function() {
                priceDisplay.innerText = hargaFormatted;
                priceDisplay.style.opacity = '1';
            }, 100);
        }

        // Update Stock Badge & Button States
        const stokBadge = document.getElementById('stok-status-badge');
        const buyDesktop = document.getElementById('btn-buy-desktop');
        const buyMobile = document.getElementById('btn-buy-mobile');

        if (selectedVarianStok > 0) {
            if (stokBadge) {
                stokBadge.className = 'shopee-stock-badge bg-success text-white';
                const isDigitalProduct = {{ $produk->tipe_produk === 'digital' ? 'true' : 'false' }};
                stokBadge.innerHTML = isDigitalProduct
                    ? '<i class="bi bi-check-circle-fill"></i> Akses Digital Tersedia'
                    : '<i class="bi bi-check-circle-fill"></i> Stok Tersedia (Stok: ' + selectedVarianStok + ')';
            }
            if (buyDesktop) buyDesktop.disabled = false;
            if (buyMobile) buyMobile.disabled = false;
        } else {
            if (stokBadge) {
                stokBadge.className = 'shopee-stock-badge bg-danger text-white';
                stokBadge.innerHTML = '<i class="bi bi-x-circle-fill"></i> Stok Habis';
            }
            if (buyDesktop) buyDesktop.disabled = true;
            if (buyMobile) buyMobile.disabled = true;
        }
    }

    // Auto-select first available variant on load
    document.addEventListener('DOMContentLoaded', function() {
        const firstAvailablePill = document.querySelector('.shopee-pill-btn:not(.shopee-pill-disabled)');
        if (firstAvailablePill) {
            selectVarian(firstAvailablePill);
        }
    });

    // 3. Trigger Beli dari Sticky Bottom Bar di Mobile (Mendukung Legacy & Livewire)
    let isSubmittingCheckout = false;
    function lockCheckoutButtons() {
        isSubmittingCheckout = true;
        const buyDesktop = document.getElementById('btn-buy-desktop');
        const buyMobile = document.getElementById('btn-buy-mobile');
        if (buyDesktop) {
            buyDesktop.disabled = true;
            buyDesktop.innerHTML = '<span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span> Memproses pesanan...';
        }
        if (buyMobile) {
            buyMobile.disabled = true;
            buyMobile.innerHTML = '<span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span> Memproses...';
        }
    }

    function triggerMobileBuy() {
        if (isSubmittingCheckout) return;

        const isUserAuth = {{ auth()->check() ? 'true' : 'false' }};
        if (!isUserAuth) {
            Swal.fire({
                title: "Perlu Login",
                text: "Silakan masuk ke akun Anda terlebih dahulu untuk melanjutkan proses pembelian.",
                icon: "info",
                showCancelButton: true,
                confirmButtonText: "Login Sekarang",
                cancelButtonText: "Nanti Saja",
                confirmButtonColor: "#5417D7"
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = "{{ route('login') }}?redirect=" + encodeURIComponent(window.location.href);
                }
            });
            return;
        }

        const livewireForm = document.getElementById('livewire-checkout-form');
        if (livewireForm) {
            const hiddenInput = document.getElementById('livewire_input_id_varian');
            if (!hiddenInput || !hiddenInput.value) {
                Swal.fire({
                    title: "Pilih Varian",
                    text: "Silakan pilih salah satu varian produk terlebih dahulu.",
                    icon: "warning"
                });
                return;
            }
            lockCheckoutButtons();
            livewireForm.submit();
            return;
        }

        const legacyForm = document.getElementById('checkout-form');
        if (legacyForm) {
            if (!selectedVarianId) {
                Swal.fire({
                    title: "Pilih Varian",
                    text: "Silakan pilih salah satu varian produk terlebih dahulu.",
                    icon: "warning"
                });
                return;
            }
            if (selectedVarianStok <= 0) {
                Swal.fire({
                    title: "Stok Habis",
                    text: "Maaf, stok untuk varian ini sedang habis.",
                    icon: "error"
                });
                return;
            }
            lockCheckoutButtons();
            legacyForm.submit();
        }
    }

    // Listener Event Livewire Variant Changed (Sinkronisasi Mobile Bar & State JS)
    window.addEventListener('variant-changed', function(event) {
        const data = event.detail && event.detail[0] ? event.detail[0] : (event.detail || {});
        selectedVarianId = data.id_varian;
        selectedVarianStok = data.stok || 0;

        const buyMobile = document.getElementById('btn-buy-mobile');
        if (buyMobile) buyMobile.disabled = !data.is_available;
    });

    // 4. Submit Form Validation & Anti Double-Click
    document.querySelectorAll('.voucher-use').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = document.getElementById('checkout-voucher-code');
            if (input) input.value = button.dataset.code;
        });
    });
    document.getElementById('checkout-form').addEventListener('submit', function(e) {
        if (isSubmittingCheckout) {
            e.preventDefault();
            return;
        }

        const isUserAuth = {{ auth()->check() ? 'true' : 'false' }};
        if (!isUserAuth) {
            e.preventDefault();
            Swal.fire({
                title: "Perlu Login",
                text: "Silakan masuk ke akun Anda terlebih dahulu untuk melanjutkan pembelian.",
                icon: "info",
                showCancelButton: true,
                confirmButtonText: "Login Sekarang",
                cancelButtonText: "Nanti Saja",
                confirmButtonColor: "#5417D7"
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = "{{ route('login') }}?redirect=" + encodeURIComponent(window.location.href);
                }
            });
            return;
        }

        if (!selectedVarianId) {
            e.preventDefault();
            Swal.fire({
                title: "Pilih Varian",
                text: "Silakan pilih salah satu varian produk sebelum melanjutkan pembelian.",
                icon: "warning"
            });
        } else if (selectedVarianStok <= 0) {
            e.preventDefault();
            Swal.fire({
                title: "Stok Habis",
                text: "Maaf, stok untuk varian ini sedang habis.",
                icon: "error"
            });
        } else {
            lockCheckoutButtons();
        }
    });

    // Reset state tombol saat user menekan tombol Back (bfcache recovery)
    window.addEventListener('pageshow', function () {
        isSubmittingCheckout = false;
        const buyDesktop = document.getElementById('btn-buy-desktop');
        const buyMobile = document.getElementById('btn-buy-mobile');
        if (buyDesktop && buyDesktop.dataset.origLabel) {
            buyDesktop.innerHTML = buyDesktop.dataset.origLabel;
            buyDesktop.disabled = selectedVarianStok <= 0;
        }
        if (buyMobile && buyMobile.dataset.origLabel) {
            buyMobile.innerHTML = buyMobile.dataset.origLabel;
            buyMobile.disabled = selectedVarianStok <= 0;
        }
    });

    // Live polling stok & kuota Flash Sale varian tanpa refresh
    document.addEventListener('DOMContentLoaded', function () {
        const buyDesktop = document.getElementById('btn-buy-desktop');
        const buyMobile = document.getElementById('btn-buy-mobile');
        if (buyDesktop) buyDesktop.dataset.origLabel = buyDesktop.innerHTML;
        if (buyMobile) buyMobile.dataset.origLabel = buyMobile.innerHTML;

        if (!window.LpLive) return;
        let lastProdHash = null;
        window.LpLive.poll({
            id: 'product_detail_stock',
            url: @json(route('live.produk', $produk->id_produk)),
            intervalMs: 10000,
            maxIntervalMs: 25000,
            pauseWhenModalOpen: true,
            pauseWhenTyping: true,
            onData: function (data) {
                if (!data || !data.variants) return false;
                if (lastProdHash === data.hash) return false;
                const isFirst = lastProdHash === null;
                lastProdHash = data.hash;

                Object.keys(data.variants).forEach(function (vid) {
                    const vInfo = data.variants[vid];
                    const pill = document.querySelector('.shopee-pill-btn[data-id="' + vid + '"]');
                    if (!pill) return;

                    pill.setAttribute('data-stok', String(vInfo.stok));
                    pill.setAttribute('data-harga', String(vInfo.harga_efektif));
                    pill.setAttribute('data-harga-formatted', window.LpLive.formatRupiah(vInfo.harga_efektif));

                    if (vInfo.stok <= 0) {
                        pill.classList.add('shopee-pill-disabled');
                    } else {
                        pill.classList.remove('shopee-pill-disabled');
                    }

                    if (String(selectedVarianId) === String(vid)) {
                        const prevStok = selectedVarianStok;
                        selectedVarianStok = vInfo.stok;
                        const expectedEl = document.getElementById('input_expected_price');
                        if (expectedEl) expectedEl.value = String(vInfo.harga_efektif);

                        const stokBadge = document.getElementById('stok-status-badge');
                        if (vInfo.stok > 0) {
                            if (stokBadge) {
                                stokBadge.className = 'shopee-stock-badge bg-success text-white';
                                stokBadge.innerHTML = vInfo.is_digital
                                    ? '<i class="bi bi-check-circle-fill"></i> Akses Digital Tersedia'
                                    : '<i class="bi bi-check-circle-fill"></i> Stok Tersedia (Stok: ' + vInfo.stok + ')';
                            }
                            if (buyDesktop && !isSubmittingCheckout) buyDesktop.disabled = false;
                            if (buyMobile && !isSubmittingCheckout) buyMobile.disabled = false;
                        } else {
                            if (stokBadge) {
                                stokBadge.className = 'shopee-stock-badge bg-danger text-white';
                                stokBadge.innerHTML = '<i class="bi bi-x-circle-fill"></i> Stok Habis';
                            }
                            if (buyDesktop) buyDesktop.disabled = true;
                            if (buyMobile) buyMobile.disabled = true;
                            if (!isFirst && prevStok > 0) {
                                window.LpLive.toast('Stok varian yang dipilih baru saja habis.', 'warning');
                            }
                        }
                    }
                });
                return !isFirst;
            }
        });
    });
</script>

@endsection
