<div>
    <!-- 1. Price Display Box (Livewire Reactive) -->
    <div class="shopee-price-box flex-column align-items-start" wire:loading.class="opacity-75" style="transition: opacity 0.2s ease; gap: 6px;">
        @if($selectedEventPromo)
            <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                <a href="{{ route('event.show', ['slug' => $selectedEventPromo['event_slug']]) }}"
                   class="badge px-2 py-1 text-decoration-none"
                   style="background: #EDE9FE; color: #4312AD; font-weight: 700; font-size: 0.78rem; border-radius: 6px;">
                    <i class="bi bi-lightning-charge-fill mr-1" aria-hidden="true"></i>{{ $selectedEventPromo['event_name'] }}
                </a>
                @if($selectedEventPromo['discount_percent'] > 0)
                    <span class="badge px-2 py-1" style="background: #FEF2F2; color: #B91C1C; font-weight: 700; font-size: 0.78rem; border-radius: 6px;">
                        Hemat {{ $selectedEventPromo['discount_percent'] }}%
                    </span>
                @endif
            </div>
        @endif

        <div class="d-flex flex-wrap align-items-baseline" style="gap: 10px;">
            <span class="shopee-price-label">Harga:</span>
            <span class="shopee-price-val" id="livewire-price-val">
                @if($selectedVariantId && $formattedPrice)
                    {{ $formattedPrice }}
                @else
                    {{ $priceRange['formatted'] ?? 'Rp 0' }}
                @endif
            </span>
            @if($selectedEventPromo && $formattedNormalPrice)
                <span class="text-muted" style="text-decoration: line-through; font-size: 0.95rem; font-weight: 600;">
                    {{ $formattedNormalPrice }}
                </span>
            @endif
        </div>

        @if($selectedEventPromo)
            <div class="w-100 mt-1" style="max-width: 340px;">
                <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 0.78rem; color: #4B5563; font-weight: 600;">
                    <span>Kuota Flash Sale tersisa {{ $selectedEventPromo['remaining_quota'] }} dari {{ $selectedEventPromo['kuota_promo'] }}</span>
                    <span>Maks. {{ $selectedEventPromo['max_per_customer'] }}/akun</span>
                </div>
                <div style="height: 6px; border-radius: 999px; background: #E5E7EB; overflow: hidden;">
                    <div style="height: 100%; width: {{ min(100, max(6, $selectedEventPromo['progress_percent'])) }}%; background: #5417D7; border-radius: 999px;"></div>
                </div>
                @if(!$selectedEventPromo['allow_voucher_stacking'])
                    <div class="mt-2" style="font-size: 0.78rem; color: #92400E;">
                        <i class="bi bi-info-circle mr-1" aria-hidden="true"></i>Harga promo Event tidak dapat digabung dengan kode voucher tambahan.
                    </div>
                @endif
            </div>
        @endif
    </div>

    <!-- 2. Form Checkout & Variant Selector -->
    <form action="{{ url('/proses_checkout_premium') }}" method="POST" id="livewire-checkout-form">
        @csrf
        <!-- Pastikan input hidden selalu sinkron dengan state aktif Livewire -->
        <input type="hidden" name="id_varian" id="livewire_input_id_varian" value="{{ $selectedVariantId }}">
        <input type="hidden" name="qty" value="{{ $qty }}">

        <!-- Pilihan Varian Berdasarkan Tipe Layanan -->
        @forelse($product->tipeLayanan as $tipe)
            <div class="shopee-variant-group">
                <span class="shopee-variant-label">
                    <i class="bi bi-layers-fill mr-1"></i> {{ $tipe->nama_tipe }}
                </span>
                <div class="shopee-pills-wrap">
                    @foreach($tipe->varianLayanan as $varian)
                        @php
                            $stok = $stockMap[$varian->id_varian] ?? 0;
                            $isSelected = ($selectedVariantId === $varian->id_varian);
                            $isDisabled = ($stok <= 0);
                        @endphp
                        <button type="button"
                                wire:click="selectVariant({{ $varian->id_varian }})"
                                wire:key="variant-btn-{{ $varian->id_varian }}"
                                wire:loading.attr="disabled"
                                class="shopee-pill-btn {{ $isSelected ? 'shopee-pill-active' : '' }} {{ $isDisabled ? 'shopee-pill-disabled' : '' }}"
                                {{ $isDisabled ? 'disabled' : '' }}>
                            <i class="bi {{ $isSelected ? 'bi-check-circle-fill' : 'bi-check2-circle' }}"></i>
                            {{ $varian->nama_varian }}
                            @if($varian->durasi_hari)
                                <small class="opacity-75">({{ $varian->durasi_hari }} Hari)</small>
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

        @if($product->tipe_produk === 'digital')
            <!-- Informasi Tambahan Produk Digital -->
            <div class="alert alert-info py-2 font-weight-bold mb-3" style="font-size:0.85rem; border-radius:8px;">
                <i class="bi bi-info-circle-fill mr-1"></i> Produk ini dikirim dalam format akses digital langsung setelah pembayaran.
            </div>
        @endif

        <!-- 3. Status Stok Real-time (UX Indication Only) -->
        <div class="d-flex align-items-center mb-4" style="gap:12px;">
            <span class="shopee-variant-label mb-0">Status Stok:</span>
            @if(!$selectedVariantId)
                <span class="shopee-stock-badge bg-light text-muted border">
                    Silakan pilih varian layanan di atas
                </span>
            @elseif($isAvailable)
                <span class="shopee-stock-badge bg-success text-white">
                    <i class="bi bi-check-circle-fill"></i>
                    {{ $product->tipe_produk === 'digital' ? 'Akses Digital Tersedia' : 'Stok Tersedia (Stok: ' . $selectedStock . ')' }}
                </span>
            @else
                <span class="shopee-stock-badge bg-danger text-white">
                    <i class="bi bi-x-circle-fill"></i> Stok Habis
                </span>
            @endif
        </div>

        <!-- 4. Tombol Aksi (Desktop Layout, 1 transaksi = 1 akun/akses digital) -->
        <!-- Mencegah Race Condition dengan wire:loading.attr="disabled" -->
        <div class="shopee-action-row">
            <button type="submit" 
                    class="shopee-btn-buy" 
                    id="livewire-btn-buy"
                    wire:loading.attr="disabled"
                    wire:target="selectVariant, selectTipe, incrementQty, decrementQty"
                    {{ (!$selectedVariantId || !$isAvailable) ? 'disabled' : '' }}>
                <span wire:loading wire:target="selectVariant, selectTipe, incrementQty, decrementQty" class="spinner-border spinner-border-sm mr-1" role="status"></span>
                <i wire:loading.remove wire:target="selectVariant, selectTipe, incrementQty, decrementQty" class="bi bi-bag-check-fill mr-1" style="font-size: 1.15rem;"></i> 
                Beli Sekarang
            </button>
        </div>
    </form>
</div>
