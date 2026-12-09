@php
    $activeVariants = $item->tipeLayanan->flatMap->varianLayanan->where('status', 'aktif');
    if ($activeVariants->isEmpty()) {
        $activeVariants = $item->tipeLayanan->flatMap->varianLayanan;
    }
    $minPrice = $activeVariants->min('harga');
    if ($minPrice === null || $minPrice <= 0) {
        $minPrice = $item->harga ?? 0;
    }

    $minDuration = $activeVariants->where('durasi_hari', '>', 0)->min('durasi_hari');
    $ratingToko = (float) ($item->toko->rating_rata_rata ?? 0);
    $ratingDisplay = number_format($ratingToko, 1);
    $eventPromo = $eventPromo ?? null;
@endphp

<a href="{{ $item->url_publik }}" class="katalog-card-link">
    <article class="katalog-card">
        <div class="katalog-thumbnail-wrapper">
            @if($item->gambar && \App\Support\MediaUrl::exists('assets/img/produk_premium/' . $item->gambar))
                <img src="{{ \App\Support\MediaUrl::optimized('assets/img/produk_premium/' . $item->gambar) }}"
                     alt="{{ $item->nama_produk }}"
                     width="400"
                     height="250"
                     class="katalog-thumbnail-img"
                     loading="lazy"
                     decoding="async">
            @else
                <div class="katalog-thumbnail-placeholder">
                    <i class="bi bi-box-seam text-2xl" aria-hidden="true"></i>
                    <span class="placeholder-label">Tanpa Gambar</span>
                </div>
            @endif

            <div class="katalog-badge-top-left" style="display: flex; flex-wrap: wrap; gap: 6px;">
                <span class="badge-type-pill">{{ $item->tipe_produk === 'digital' ? 'FILE DIGITAL' : 'AKUN' }}</span>
                @if($eventPromo && ($eventPromo['discount_percent'] ?? 0) > 0)
                    <span style="padding: 3px 8px; border-radius: 6px; background: #B91C1C; color: #FFFFFF; font-size: 0.7rem; font-weight: 800; letter-spacing: 0.02em;">
                        PROMO -{{ $eventPromo['discount_percent'] }}%
                    </span>
                @endif
            </div>

            @if($minDuration)
                <div class="katalog-badge-bottom-right">
                    <span class="badge-duration-pill">
                        <i class="bi bi-shield-check" aria-hidden="true"></i> {{ $minDuration }} Hari
                    </span>
                </div>
            @endif
        </div>

        <div class="katalog-card-body">
            <div class="katalog-store-name" title="{{ $item->toko->nama_toko ?? 'Official Store' }}">
                {{ $item->toko->nama_toko ?? 'Official Store' }}
            </div>

            <h2 class="katalog-product-title" title="{{ $item->nama_produk }}">
                {{ $item->nama_produk }}
            </h2>

            <div class="katalog-card-footer">
                <div class="katalog-price-block">
                    @if($eventPromo)
                        <span class="katalog-price-label" style="color: #4312AD; font-weight: 700;">Harga Event</span>
                        <div class="katalog-price-value" style="color: #4312AD;">
                            Rp {{ number_format($eventPromo['harga_promo'], 0, ',', '.') }}
                        </div>
                        <div style="font-size: 0.72rem; color: #4B5563; text-decoration: line-through;">
                            Rp {{ number_format($eventPromo['harga_normal'], 0, ',', '.') }}
                        </div>
                    @else
                        <span class="katalog-price-label">Mulai</span>
                        <div class="katalog-price-value">
                            Rp {{ number_format($minPrice, 0, ',', '.') }}
                        </div>
                    @endif
                </div>

                @if($ratingToko > 0)
                    <div class="katalog-rating-pill" title="Rating toko {{ $ratingDisplay }}">
                        <i class="bi bi-star-fill" aria-hidden="true"></i>
                        <span>{{ $ratingDisplay }}</span>
                    </div>
                @endif
            </div>
        </div>
    </article>
</a>
