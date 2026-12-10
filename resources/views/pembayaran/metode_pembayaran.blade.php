@extends('layout')

@section('title', 'Metode Pembayaran')

@push('styles')
<style>
    .pay-card-option {
        position: relative;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        width: 100%;
        min-height: 64px;
        padding: 14px;
        border-radius: 14px;
        border: 1.5px solid #CBD5E1;
        background: #FFFFFF;
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease;
        text-align: left;
    }
    .pay-card-option:hover:not(.is-disabled) {
        border-color: #5417D7;
        background: #F8FAFC;
    }
    .pay-card-option.is-selected {
        border-color: #5417D7;
        background: #F5F3FF;
        box-shadow: 0 0 0 1px #5417D7;
    }
    .pay-card-option.is-disabled {
        background: #F8FAFC;
        border-color: #E5E7EB;
        cursor: not-allowed;
    }
    .pay-card-option:focus-within {
        outline: 2px solid #5417D7;
        outline-offset: 2px;
    }
    .pay-radio-input {
        width: 20px;
        height: 20px;
        margin-top: 2px;
        accent-color: #5417D7;
        flex-shrink: 0;
        cursor: pointer;
    }
    .pay-card-option.is-disabled .pay-radio-input {
        cursor: not-allowed;
    }
    .pay-method-icon {
        width: 44px;
        height: 30px;
        object-fit: contain;
        border-radius: 6px;
        background: #FFFFFF;
        border: 1px solid #E5E7EB;
        padding: 3px;
        flex-shrink: 0;
    }
    .pay-btn-primary {
        min-height: 48px;
        padding: 12px 22px;
        border-radius: 14px;
        background: #5417D7;
        color: #FFFFFF;
        font-weight: 700;
        font-size: 0.9375rem;
        border: 0;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: background-color 0.15s ease;
    }
    .pay-btn-primary:hover:not(:disabled) { background: #4312AD; color: #FFFFFF; }
    .pay-btn-primary:disabled { opacity: 0.55; cursor: not-allowed; }
    .pay-btn-primary:focus-visible,
    .pay-btn-secondary:focus-visible,
    .pay-btn-danger:focus-visible {
        outline: 2px solid #5417D7;
        outline-offset: 2px;
    }
    .pay-btn-secondary {
        min-height: 46px;
        padding: 10px 18px;
        border-radius: 12px;
        background: #FFFFFF;
        color: #111827;
        font-weight: 700;
        font-size: 0.875rem;
        border: 1.5px solid #94A3B8;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        text-decoration: none;
        transition: background-color 0.15s ease;
    }
    .pay-btn-secondary:hover:not(:disabled) { background: #F1F5F9; color: #111827; text-decoration: none; }
    .pay-btn-danger {
        min-height: 46px;
        padding: 10px 18px;
        border-radius: 12px;
        background: #FFFFFF;
        color: #B91C1C;
        font-weight: 700;
        font-size: 0.875rem;
        border: 1.5px solid #DC2626;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        text-decoration: none;
        transition: background-color 0.15s ease;
    }
    .pay-btn-danger:hover:not(:disabled) { background: #FEF2F2; color: #991B1B; text-decoration: none; }
</style>
@endpush

@section('content')
@php
    $isPremiumOrder = isset($pembelian);
    $orderAmount = $isPremiumOrder ? (int) round((float) $pembelian->harga_saat_beli) : (int) round((float) ($produk->harga ?? 0));
    $diskonPesanan = $isPremiumOrder ? (int) round((float) ($pembelian->nominal_diskon ?? 0)) : 0;
    $hargaNormal = $orderAmount + $diskonPesanan;

    if ($isPremiumOrder && (!isset($hasActiveTransaction) || !$hasActiveTransaction)) {
        $paymentCatalog = $paymentCatalog ?? app(\App\Services\PaymentChannelCatalogService::class)
            ->buildForOrder($orderAmount, null, $tripayChannels ?? []);
    } else {
        $paymentCatalog = $paymentCatalog ?? [
            'active_gateways' => \App\Models\SettingWebsite::getActiveGateways(),
            'categories' => [],
            'options' => [],
            'recommended' => null,
            'min_supported_amount' => 1000,
            'tripay_channels_loaded' => false,
        ];
    }

    $activeGateways = $paymentCatalog['active_gateways'] ?? [];
    $recommendedOption = $paymentCatalog['recommended'] ?? null;
    $allOptions = $paymentCatalog['options'] ?? [];
    $hasIneligibleMethods = collect($allOptions)->contains(fn ($o) => empty($o['eligible']));
    $shouldLoadMidtransSnap = (isset($snapToken) && !$isPremiumOrder)
        || (in_array('midtrans', $activeGateways, true) && (!isset($hasActiveTransaction) || !$hasActiveTransaction));
    $midtransClientKey = (string) config('midtrans.client_key', '');
    $midtransSnapUrl = (string) config('midtrans.snap_url', 'https://app.sandbox.midtrans.com/snap/snap.js');
@endphp

<div class="max-w-3xl mx-auto pb-6">

    @if($success = Session::get('success'))
    <div class="rounded-2xl border border-green-300 bg-[#F0FDF4] text-[#15803D] p-4 mb-4 flex items-start gap-3" role="status">
        <i class="bi bi-check-circle-fill text-lg flex-shrink-0 mt-0.5" aria-hidden="true"></i>
        <div class="text-sm font-semibold">{{ $success }}</div>
    </div>
    @endif

    @if($errorFlash = Session::get('error'))
    <div class="rounded-2xl border border-red-300 bg-[#FEF2F2] text-[#B91C1C] p-4 mb-4 flex items-start gap-3" role="alert">
        <i class="bi bi-exclamation-octagon-fill text-lg flex-shrink-0 mt-0.5" aria-hidden="true"></i>
        <div class="text-sm font-semibold">{{ $errorFlash }}</div>
    </div>
    @endif

    <div class="bg-white border border-[#E5E7EB] rounded-2xl overflow-hidden">
        <!-- Header & Countdown -->
        <div class="p-4 sm:p-6 border-b border-[#E5E7EB] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="font-display font-bold text-[#111827] text-xl sm:text-2xl m-0">Metode Pembayaran</h1>
                @if($isPremiumOrder)
                    <p class="text-xs sm:text-sm text-[#4B5563] mt-1 mb-0">
                        Order ID: <span class="font-mono font-semibold text-[#111827]">{{ $pembelian->order_id }}</span>
                    </p>
                @endif
            </div>

            @if(isset($reserved_expired_at))
            <div id="countdown-box" class="rounded-xl border border-amber-300 bg-[#FEF3C7] px-4 py-2.5 text-left sm:text-right flex-shrink-0" aria-live="polite">
                <div class="text-xs font-semibold text-[#92400E] flex items-center sm:justify-end gap-1.5">
                    <i class="bi bi-clock-history" aria-hidden="true"></i>
                    <span>Sisa Waktu Bayar</span>
                </div>
                <div id="countdown-timer" class="font-display font-bold text-[#92400E] text-xl leading-tight mt-0.5">--:--</div>
            </div>
            @endif
        </div>

        <div class="p-4 sm:p-6 space-y-5">
            <!-- Ringkasan Pesanan & Rincian Biaya -->
            @if($isPremiumOrder)
            @php
                $tripayRincian = $tripayActiveDetail['raw_response'] ?? [];
                $activeFee = isset($tripayRincian['fee_customer']) && is_numeric($tripayRincian['fee_customer'])
                    ? (int) $tripayRincian['fee_customer']
                    : null;
                $activeTotal = isset($tripayRincian['amount']) && is_numeric($tripayRincian['amount'])
                    ? (int) $tripayRincian['amount']
                    : null;
                $initialEstimatedFee = $activeFee ?? ($recommendedOption['estimated_fee'] ?? null);
                $initialEstimatedTotal = $activeTotal ?? ($initialEstimatedFee !== null ? ($orderAmount + $initialEstimatedFee) : null);
            @endphp
            <div class="rounded-2xl border border-[#E5E7EB] bg-[#F8FAFC] p-4" aria-label="Rincian pesanan dan biaya">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2 pb-3 border-b border-[#E5E7EB]">
                    <div class="min-w-0">
                        <div class="text-xs font-semibold text-[#4B5563]">Produk yang Dibeli</div>
                        <div class="font-display font-bold text-[#111827] text-base mt-0.5">
                            {{ $produk->nama_produk ?? 'Layanan' }}
                        </div>
                        <div class="text-sm text-[#4B5563]">
                            {{ $varian->tipeLayanan->nama_tipe ?? '' }} &middot; {{ $varian->nama_varian ?? '' }}
                        </div>
                    </div>
                    <div class="sm:text-right flex-shrink-0">
                        <div class="text-xs font-semibold text-[#4B5563]">Tagihan Pesanan</div>
                        <div class="font-display font-bold text-[#111827] text-lg">
                            Rp {{ number_format($orderAmount, 0, ',', '.') }}
                        </div>
                    </div>
                </div>

                @if(config('features.checkout_breakdown'))
                <div class="pt-3 space-y-1.5 text-sm">
                    <div class="flex items-center justify-between text-[#4B5563]">
                        <span>Harga varian saat checkout</span>
                        <span class="font-semibold text-[#111827]">Rp {{ number_format($hargaNormal, 0, ',', '.') }}</span>
                    </div>
                    @if($diskonPesanan > 0)
                    <div class="flex items-center justify-between text-[#15803D]">
                        <span>Diskon voucher</span>
                        <span class="font-semibold">- Rp {{ number_format($diskonPesanan, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    <div class="flex items-center justify-between text-[#4B5563]">
                        <span>Biaya admin metode bayar</span>
                        <span id="breakdown-fee" class="font-semibold text-[#111827]">
                            @if($initialEstimatedFee !== null)
                                Rp {{ number_format($initialEstimatedFee, 0, ',', '.') }}
                            @else
                                Dihitung sesuai metode pilihan
                            @endif
                        </span>
                    </div>
                    <div class="flex items-center justify-between pt-2 mt-1 border-t border-[#E5E7EB]">
                        <span class="font-bold text-[#111827]">Total yang Harus Dibayar</span>
                        <span id="breakdown-total" class="font-display font-bold text-[#5417D7] text-lg">
                            @if($initialEstimatedTotal !== null)
                                Rp {{ number_format($initialEstimatedTotal, 0, ',', '.') }}
                            @else
                                Rp {{ number_format($orderAmount, 0, ',', '.') }}
                            @endif
                        </span>
                    </div>
                </div>
                @endif
            </div>
            @endif

            <!-- Banner Error Terklasifikasi (Dynamic JS Target) -->
            <div id="payment-error-box" class="hidden rounded-2xl border p-4" role="alert" aria-live="assertive">
                <div class="flex items-start gap-3">
                    <i id="payment-error-icon" class="bi bi-exclamation-triangle-fill text-xl flex-shrink-0 mt-0.5" aria-hidden="true"></i>
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span id="payment-error-badge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold"></span>
                            <h2 id="payment-error-title" class="font-display font-bold text-base m-0"></h2>
                        </div>
                        <p id="payment-error-message" class="text-sm mb-1.5 leading-relaxed"></p>
                        <p id="payment-error-suggestion" class="text-xs font-semibold mb-3 hidden"></p>
                        <div id="payment-error-actions" class="flex flex-wrap gap-2"></div>
                    </div>
                </div>
            </div>

            <!-- STATE A: TRANSAKSI AKTIF PAKASIR -->
            @if(isset($hasActiveTransaction) && $hasActiveTransaction && $pembelian->payment_gateway === 'pakasir')
                <div class="rounded-2xl border border-[#CBD5E1] bg-white p-5 text-center space-y-4">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#FEF3C7] text-[#92400E] text-xs font-bold">
                        <i class="bi bi-clock-history" aria-hidden="true"></i>
                        <span>Menunggu Pembayaran (QRIS Pakasir)</span>
                    </div>
                    <div>
                        <h2 class="font-display font-bold text-[#111827] text-lg mb-1">Selesaikan Pembayaran QRIS Anda</h2>
                        <p class="text-sm text-[#4B5563] mb-0">
                            Tagihan aktif sebesar <strong>Rp {{ number_format($orderAmount, 0, ',', '.') }}</strong>. Halaman ini memeriksa status pembayaran secara otomatis.
                        </p>
                    </div>

                    @if(!empty($pakasirRedirectUrl))
                        <div class="pt-1">
                            <a href="{{ $pakasirRedirectUrl }}" class="pay-btn-primary w-full sm:w-auto">
                                <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                                <span>Buka Halaman Pembayaran QRIS</span>
                            </a>
                        </div>
                    @else
                        <div class="rounded-xl border border-red-300 bg-[#FEF2F2] text-[#B91C1C] p-3 text-sm font-semibold">
                            Tautan pembayaran Pakasir tidak dapat dibuat karena konfigurasi server belum lengkap. Silakan gunakan tombol Ganti Metode di bawah.
                        </div>
                    @endif

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-2.5 pt-3 border-t border-[#E5E7EB]">
                        <button type="button" id="btn-check-status-now" data-action-group="payment-actions" class="pay-btn-secondary">
                            <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                            <span>Cek Status Sekarang</span>
                        </button>
                        <button type="button" id="btn-switch-method" data-action-group="payment-actions" class="pay-btn-secondary">
                            <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                            <span>Ganti Metode Pembayaran</span>
                        </button>
                        <button type="button" id="btn-cancel-order" data-action-group="payment-actions" class="pay-btn-danger">
                            <i class="bi bi-x-circle" aria-hidden="true"></i>
                            <span>Batalkan Pesanan</span>
                        </button>
                    </div>
                </div>

            <!-- STATE B: TRANSAKSI AKTIF TRIPAY -->
            @elseif(isset($hasActiveTransaction) && $hasActiveTransaction && $pembelian->payment_gateway === 'tripay')
                @php
                    $rawTripay = $tripayActiveDetail['raw_response'] ?? [];
                    $payCode = $rawTripay['pay_code'] ?? null;
                    $qrUrl = $rawTripay['qr_url'] ?? null;
                    $qrString = $rawTripay['qr_string'] ?? null;
                    $checkoutUrl = $rawTripay['checkout_url'] ?? null;
                    $paymentName = $rawTripay['payment_name'] ?? ($tripayActiveDetail['payment_type'] ?? 'Metode Pembayaran');
                    $instructions = is_array($rawTripay['instructions'] ?? null) ? $rawTripay['instructions'] : [];
                    $payableAmount = isset($rawTripay['amount']) && is_numeric($rawTripay['amount'])
                        ? (int) $rawTripay['amount']
                        : $orderAmount;
                    $feeCustomerActual = isset($rawTripay['fee_customer']) && is_numeric($rawTripay['fee_customer'])
                        ? (int) $rawTripay['fee_customer']
                        : max(0, $payableAmount - $orderAmount);
                @endphp

                <div class="rounded-2xl border border-[#CBD5E1] bg-white p-4 sm:p-6 space-y-5">
                    @if(!empty($tripayDetailLoadError) && !$payCode && !$qrUrl && !$qrString && !$checkoutUrl)
                        <div class="rounded-xl border border-amber-300 bg-[#FEF3C7] text-[#92400E] p-4 text-left">
                            <div class="font-bold text-sm mb-1 flex items-center gap-2">
                                <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                                <span>Detail Tagihan Belum Termuat dari Gateway</span>
                            </div>
                            <p class="text-sm mb-3">
                                Koneksi ke server TriPay sempat terganggu saat memuat nomor bayar/QRIS. Anda bisa menekan <strong>Muat Ulang</strong> atau langsung <strong>Ganti Metode Pembayaran</strong>.
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" onclick="window.location.href='{{ route('metode_pembayaran', ['order_id' => $pembelian->order_id, 'refresh' => 1]) }}'" class="pay-btn-primary">
                                    <i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Muat Ulang Tagihan
                                </button>
                                <button type="button" id="btn-switch-method" class="pay-btn-secondary">
                                    <i class="bi bi-arrow-left-right" aria-hidden="true"></i> Ganti Metode
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="text-center space-y-2">
                            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#FEF3C7] text-[#92400E] text-xs font-bold">
                                <i class="bi bi-clock-history" aria-hidden="true"></i>
                                <span>Menunggu Pembayaran</span>
                            </div>
                            <h2 class="font-display font-bold text-[#111827] text-lg m-0">{{ $paymentName }}</h2>
                            <div class="font-display font-bold text-[#5417D7] text-2xl sm:text-3xl">
                                Rp {{ number_format($payableAmount, 0, ',', '.') }}
                            </div>
                            @if($feeCustomerActual > 0)
                                <p class="text-xs text-[#4B5563] m-0">
                                    Sudah termasuk biaya admin metode sebesar Rp {{ number_format($feeCustomerActual, 0, ',', '.') }}. Transfer tepat sesuai nominal di atas.
                                </p>
                            @endif
                        </div>

                        @if($qrUrl)
                            <div class="text-center py-2">
                                <p class="text-sm text-[#4B5563] mb-3">Scan kode QRIS di bawah ini menggunakan aplikasi e-wallet atau mobile banking Anda:</p>
                                <img src="{{ $qrUrl }}" alt="Kode QRIS Pembayaran" class="mx-auto rounded-xl border border-[#E5E7EB] p-2 bg-white" style="max-width: 240px; width: 100%;">
                            </div>
                        @elseif($qrString)
                            <div class="text-center py-2">
                                <p class="text-sm text-[#4B5563] mb-3">Scan kode QRIS di bawah ini menggunakan aplikasi e-wallet atau mobile banking Anda:</p>
                                <div class="inline-block p-3 bg-white rounded-xl border border-[#E5E7EB]">
                                    {!! SimpleSoftwareIO\QrCode\Facades\QrCode::size(220)->generate($qrString) !!}
                                </div>
                            </div>
                        @endif

                        @if($payCode)
                            <div class="rounded-xl border border-[#CBD5E1] bg-[#F8FAFC] p-4 max-w-md mx-auto text-center">
                                <div class="text-xs font-bold text-[#4B5563] uppercase">Nomor Virtual Account / Kode Bayar</div>
                                <div class="font-mono font-bold text-[#111827] text-2xl my-2 break-all" id="tripay-pay-code">{{ $payCode }}</div>
                                <button type="button" id="btn-copy-code" class="pay-btn-secondary w-full sm:w-auto" onclick="copyTripayCode()">
                                    <i class="bi bi-clipboard" aria-hidden="true"></i>
                                    <span id="copy-code-label">Salin Kode Bayar</span>
                                </button>
                            </div>
                        @endif

                        @if($checkoutUrl)
                            <div class="text-center">
                                <a href="{{ $checkoutUrl }}" class="pay-btn-primary w-full sm:w-auto">
                                    <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                                    <span>Buka Halaman Pembayaran</span>
                                </a>
                            </div>
                        @endif

                        @if(!empty($instructions))
                            <div class="pt-2">
                                <h3 class="font-display font-bold text-[#111827] text-base mb-2">Panduan Cara Pembayaran</h3>
                                <div class="space-y-2" id="tripayInstructionsAccordion">
                                    @foreach($instructions as $idx => $instr)
                                        <details class="rounded-xl border border-[#E5E7EB] bg-[#F8FAFC] p-3" {{ $idx === 0 ? 'open' : '' }}>
                                            <summary class="font-bold text-sm text-[#111827] cursor-pointer min-h-[32px] flex items-center justify-between">
                                                <span>{{ $instr['title'] ?? ('Instruksi ' . ($idx + 1)) }}</span>
                                                <i class="bi bi-chevron-down text-[#4B5563]" aria-hidden="true"></i>
                                            </summary>
                                            <ol class="pl-5 mt-2 mb-0 space-y-1 text-sm text-[#4B5563] list-decimal">
                                                @foreach($instr['steps'] ?? [] as $step)
                                                    <li>{!! strip_tags((string) $step, '<strong><b><em><code><br>') !!}</li>
                                                @endforeach
                                            </ol>
                                        </details>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2.5 pt-4 border-t border-[#E5E7EB]">
                            <button type="button" id="btn-check-status-now" data-action-group="payment-actions" class="pay-btn-secondary">
                                <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                                <span>Cek Status Sekarang</span>
                            </button>
                            <div class="flex flex-col sm:flex-row gap-2.5">
                                <button type="button" id="btn-switch-method" data-action-group="payment-actions" class="pay-btn-secondary">
                                    <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                                    <span>Ganti Metode</span>
                                </button>
                                <button type="button" id="btn-cancel-order" data-action-group="payment-actions" class="pay-btn-danger">
                                    <i class="bi bi-x-circle" aria-hidden="true"></i>
                                    <span>Batalkan Pesanan</span>
                                </button>
                            </div>
                        </div>
                    @endif
                </div>

            <!-- STATE B2: TRANSAKSI AKTIF MIDTRANS SNAP (AUTO-POLLING TANPA REFRESH) -->
            @elseif(isset($hasActiveTransaction) && $hasActiveTransaction && $pembelian->payment_gateway === 'midtrans')
                <div class="rounded-2xl border border-[#CBD5E1] bg-white p-5 sm:p-6 text-center space-y-4">
                    <div class="w-12 h-12 rounded-2xl bg-[#EEF2FF] text-[#5417D7] flex items-center justify-center mx-auto text-2xl">
                        <i class="bi bi-credit-card-2-front" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#FEF3C7] text-[#92400E] text-xs font-bold mb-2">
                            <i class="bi bi-clock-history" aria-hidden="true"></i>
                            <span>Menunggu Pembayaran Midtrans</span>
                        </div>
                        <h2 class="font-display font-bold text-[#111827] text-lg mb-1">Tagihan Midtrans Sedang Aktif</h2>
                        <p class="text-sm text-[#4B5563] mb-0">
                            Tagihan sebesar <strong>Rp {{ number_format($orderAmount, 0, ',', '.') }}</strong> sedang menunggu pembayaran. Halaman ini memeriksa status pembayaran secara otomatis tanpa perlu refresh.
                        </p>
                    </div>
                    @if(!empty($midtransSnapToken))
                        <div class="pt-1">
                            <button type="button" id="btn-reopen-midtrans" data-snap-token="{{ $midtransSnapToken }}" data-action-group="payment-actions" class="pay-btn-primary w-full sm:w-auto">
                                <i class="bi bi-window-stack" aria-hidden="true"></i>
                                <span>Buka Kembali Jendela Pembayaran</span>
                            </button>
                        </div>
                    @endif
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-2.5 pt-3 border-t border-[#E5E7EB]">
                        <button type="button" id="btn-check-status-now" data-action-group="payment-actions" class="pay-btn-secondary">
                            <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                            <span>Cek Status Sekarang</span>
                        </button>
                        <button type="button" id="btn-switch-method" data-action-group="payment-actions" class="pay-btn-secondary">
                            <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                            <span>Ganti Metode Pembayaran</span>
                        </button>
                        <button type="button" id="btn-cancel-order" data-action-group="payment-actions" class="pay-btn-danger">
                            <i class="bi bi-x-circle" aria-hidden="true"></i>
                            <span>Batalkan Pesanan</span>
                        </button>
                    </div>
                </div>

            <!-- STATE C: PILIH METODE PEMBAYARAN (SMART PAYMENT SELECTOR) -->
            @else
                @if(empty($activeGateways))
                    <div class="rounded-2xl border border-red-300 bg-[#FEF2F2] text-[#B91C1C] p-5 text-center" role="alert">
                        <i class="bi bi-exclamation-octagon-fill text-2xl mb-2 block" aria-hidden="true"></i>
                        <h2 class="font-display font-bold text-base mb-1">Metode Pembayaran Belum Tersedia</h2>
                        <p class="text-sm mb-3">Saat ini seluruh layanan pembayaran sedang dinonaktifkan sementara oleh admin. Silakan hubungi tim bantuan.</p>
                        <a href="{{ route('premium.katalog') }}" class="pay-btn-secondary">Kembali ke Katalog</a>
                    </div>
                @elseif($isPremiumOrder)
                    <!-- Hidden sync fields (menjaga kompatibilitas form & test aktif gateway) -->
                    <input type="hidden" id="metode_pembayaran" name="gateway" value="{{ $recommendedOption['gateway'] ?? ($activeGateways[0] ?? '') }}">
                    <input type="hidden" id="tripay_channel" name="channel" value="{{ $recommendedOption['channel'] ?? 'QRIS' }}">

                    @if($hasIneligibleMethods && $recommendedOption)
                        <div class="rounded-xl border border-sky-300 bg-[#F0F9FF] text-[#0369A1] p-3.5 text-sm flex items-start gap-2.5">
                            <i class="bi bi-info-circle-fill text-base flex-shrink-0 mt-0.5" aria-hidden="true"></i>
                            <div>
                                Sebagian metode pembayaran (seperti Transfer Bank / Virtual Account atau Minimarket) memiliki batas minimal nominal tertentu sehingga otomatis dinonaktifkan untuk tagihan <strong>Rp {{ number_format($orderAmount, 0, ',', '.') }}</strong>.
                                Sistem merekomendasikan <strong>{{ $recommendedOption['name'] }}</strong> yang siap langsung dipakai.
                            </div>
                        </div>
                    @elseif(!$recommendedOption)
                        <div class="rounded-xl border border-amber-300 bg-[#FEF3C7] text-[#92400E] p-4 text-sm flex items-start gap-2.5" role="alert">
                            <i class="bi bi-exclamation-triangle-fill text-base flex-shrink-0 mt-0.5" aria-hidden="true"></i>
                            <div>
                                <strong>Nominal tagihan Rp {{ number_format($orderAmount, 0, ',', '.') }} tidak memenuhi batas minimal/maksimal seluruh metode pembayaran yang sedang aktif.</strong>
                                Silakan batalkan pesanan ini lalu pilih varian lain atau sesuaikan penggunaan voucher.
                            </div>
                        </div>
                    @endif

                    <div id="smart-payment-selector" class="space-y-5" role="radiogroup" aria-label="Pilihan metode pembayaran">
                        @foreach($paymentCatalog['categories'] as $category)
                            <section aria-labelledby="cat-{{ $category['key'] }}">
                                <div class="mb-2.5">
                                    <h2 id="cat-{{ $category['key'] }}" class="font-display font-bold text-[#111827] text-base m-0">
                                        {{ $category['label'] }}
                                    </h2>
                                    <p class="text-xs text-[#4B5563] mt-0.5 mb-0">{{ $category['description'] }}</p>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    @foreach($category['options'] as $opt)
                                        @php
                                            $isSelected = $recommendedOption && $recommendedOption['key'] === $opt['key'];
                                            $isDisabled = empty($opt['eligible']);
                                        @endphp
                                        <label class="pay-card-option {{ $isSelected ? 'is-selected' : '' }} {{ $isDisabled ? 'is-disabled' : '' }}"
                                               data-option-key="{{ $opt['key'] }}"
                                               data-gateway="{{ $opt['gateway'] }}"
                                               data-channel="{{ $opt['channel'] }}"
                                               data-name="{{ $opt['name'] }}"
                                               data-eligible="{{ $isDisabled ? '0' : '1' }}"
                                               data-fee="{{ $opt['estimated_fee'] !== null ? $opt['estimated_fee'] : '' }}"
                                               data-min="{{ $opt['min_amount'] }}"
                                               data-max="{{ $opt['max_amount'] }}">
                                            <input type="radio"
                                                   class="pay-radio-input"
                                                   name="payment_method_choice"
                                                   value="{{ $opt['gateway'] }}"
                                                   data-option-key="{{ $opt['key'] }}"
                                                   data-gateway="{{ $opt['gateway'] }}"
                                                   data-channel="{{ $opt['channel'] }}"
                                                   data-fee="{{ $opt['estimated_fee'] !== null ? $opt['estimated_fee'] : '' }}"
                                                   {{ $isSelected ? 'checked' : '' }}
                                                   {{ $isDisabled ? 'disabled' : '' }}>
                                            <div class="flex-1 min-w-0">
                                                <div class="flex items-start justify-between gap-2">
                                                    <span class="font-bold text-sm {{ $isDisabled ? 'text-[#4B5563]' : 'text-[#111827]' }} leading-snug">
                                                        {{ $opt['name'] }}
                                                    </span>
                                                    @if(!empty($opt['icon_url']))
                                                        <img src="{{ $opt['icon_url'] }}" alt="{{ $opt['name'] }}" class="pay-method-icon" loading="lazy" decoding="async">
                                                    @endif
                                                </div>

                                                @if(!empty($opt['is_recommended']) && !$isDisabled)
                                                    <div class="mt-1">
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#EDE9FE] text-[#4312AD]">
                                                            Direkomendasikan
                                                        </span>
                                                    </div>
                                                @endif

                                                @if($isDisabled)
                                                    <div class="mt-1.5 text-xs font-semibold text-[#92400E] flex items-start gap-1">
                                                        <i class="bi bi-lock-fill flex-shrink-0 mt-0.5" aria-hidden="true"></i>
                                                        <span>{{ $opt['ineligible_reason'] }}</span>
                                                    </div>
                                                @else
                                                    <div class="mt-1 text-xs text-[#4B5563]">
                                                        {{ $opt['subtitle'] }}
                                                    </div>
                                                @endif
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            </section>
                        @endforeach
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-3 pt-4 border-t border-[#E5E7EB]">
                        <div class="flex flex-col sm:flex-row gap-2">
                            <a href="{{ route('premium.katalog') }}" class="pay-btn-secondary">
                                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                                <span>Kembali</span>
                            </a>
                            <button type="button" id="btn-cancel-order" class="pay-btn-danger">
                                <i class="bi bi-x-circle" aria-hidden="true"></i>
                                <span>Batalkan</span>
                            </button>
                        </div>
                        <button type="button" id="pay-button" class="pay-btn-primary w-full sm:w-auto" {{ !$recommendedOption ? 'disabled' : '' }}>
                            <span id="pay-text">Lanjutkan Pembayaran</span>
                            <span id="pay-loading" class="hidden inline-flex items-center gap-2">
                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                <span>Menyiapkan tagihan...</span>
                            </span>
                        </button>
                    </div>
                @else
                    <!-- Legacy ZIP order fallback -->
                    <div class="flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-3 pt-4 border-t border-[#E5E7EB]">
                        <a href="{{ route('premium.katalog') }}" class="pay-btn-secondary">Kembali ke Katalog</a>
                        <button type="button" id="pay-button" class="pay-btn-primary">Lanjutkan Pembayaran</button>
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if($shouldLoadMidtransSnap && $midtransClientKey !== '')
<script src="{{ $midtransSnapUrl }}" data-client-key="{{ $midtransClientKey }}" onerror="window.__midtransSnapFailed = true;"></script>
@endif

<script>
(function () {
    'use strict';

    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
    const ORDER_AMOUNT = {{ (int) $orderAmount }};
    const CATALOG_URL = @json(route('premium.katalog'));
    const RIWAYAT_URL = @json(route('premium.riwayat'));
    const LOGIN_URL = @json(route('login'));

    function formatRupiah(num) {
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.max(0, Math.round(Number(num) || 0)));
    }

    function showToast(icon, title) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: icon,
                title: title,
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
        }
    }

    function showClassifiedError(payload) {
        const box = document.getElementById('payment-error-box');
        if (!box) return;

        const category = payload.error_category || 'system_gateway';
        const badge = document.getElementById('payment-error-badge');
        const icon = document.getElementById('payment-error-icon');
        const titleEl = document.getElementById('payment-error-title');
        const msgEl = document.getElementById('payment-error-message');
        const sugEl = document.getElementById('payment-error-suggestion');
        const actionsEl = document.getElementById('payment-error-actions');

        box.className = 'rounded-2xl border p-4';
        if (category === 'payment_rule') {
            box.classList.add('border-amber-300', 'bg-[#FEF3C7]', 'text-[#92400E]');
            badge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-200 text-[#92400E]';
            badge.textContent = 'Aturan Pembayaran';
            icon.className = 'bi bi-exclamation-triangle-fill text-xl flex-shrink-0 mt-0.5 text-[#92400E]';
        } else if (category === 'session_network') {
            box.classList.add('border-sky-300', 'bg-[#F0F9FF]', 'text-[#0369A1]');
            badge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-sky-200 text-[#0369A1]';
            badge.textContent = 'Sesi atau Koneksi';
            icon.className = 'bi bi-wifi-off text-xl flex-shrink-0 mt-0.5 text-[#0369A1]';
        } else {
            box.classList.add('border-red-300', 'bg-[#FEF2F2]', 'text-[#B91C1C]');
            badge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-200 text-[#B91C1C]';
            badge.textContent = 'Gangguan Sistem Gateway';
            icon.className = 'bi bi-exclamation-octagon-fill text-xl flex-shrink-0 mt-0.5 text-[#B91C1C]';
        }

        titleEl.textContent = payload.title || 'Pembayaran Belum Dapat Diproses';
        msgEl.textContent = payload.error || payload.message || 'Silakan coba beberapa saat lagi atau pilih metode pembayaran lain.';

        if (payload.suggestion) {
            sugEl.textContent = payload.suggestion;
            sugEl.classList.remove('hidden');
        } else {
            sugEl.classList.add('hidden');
        }

        actionsEl.innerHTML = '';

        if (payload.recommended_option && payload.recommended_option.key) {
            const altBtn = document.createElement('button');
            altBtn.type = 'button';
            altBtn.className = 'pay-btn-primary';
            altBtn.textContent = 'Pindah ke ' + (payload.recommended_option.name || 'Metode Alternatif');
            altBtn.addEventListener('click', function () {
                selectOptionByKey(payload.recommended_option.key);
                hideClassifiedError();
                const payBtn = document.getElementById('pay-button');
                if (payBtn) payBtn.focus();
            });
            actionsEl.appendChild(altBtn);
        }

        if (payload.redirect_url) {
            const navBtn = document.createElement('a');
            navBtn.href = payload.redirect_url;
            navBtn.className = 'pay-btn-secondary';
            navBtn.textContent = payload.redirect_label || 'Lanjutkan';
            actionsEl.appendChild(navBtn);
        } else if (category === 'session_network') {
            const reloadBtn = document.createElement('button');
            reloadBtn.type = 'button';
            reloadBtn.className = 'pay-btn-secondary';
            reloadBtn.textContent = 'Muat Ulang Halaman';
            reloadBtn.addEventListener('click', function () { window.location.reload(); });
            actionsEl.appendChild(reloadBtn);
        } else {
            const retryBtn = document.createElement('button');
            retryBtn.type = 'button';
            retryBtn.className = 'pay-btn-secondary';
            retryBtn.textContent = 'Tutup Pesan';
            retryBtn.addEventListener('click', hideClassifiedError);
            actionsEl.appendChild(retryBtn);
        }

        box.classList.remove('hidden');
        box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function hideClassifiedError() {
        const box = document.getElementById('payment-error-box');
        if (box) box.classList.add('hidden');
    }

    function selectOptionByKey(optionKey) {
        const card = document.querySelector('.pay-card-option[data-option-key="' + optionKey + '"][data-eligible="1"]');
        if (!card) return false;
        const radio = card.querySelector('.pay-radio-input');
        if (radio && !radio.disabled) {
            radio.checked = true;
            syncSelectionFromRadio(radio);
            card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            return true;
        }
        return false;
    }

    function findFirstEligibleAlternative(currentGateway) {
        const cards = Array.from(document.querySelectorAll('.pay-card-option[data-eligible="1"]'));
        const diffGateway = cards.find(c => c.dataset.gateway !== currentGateway);
        const picked = diffGateway || cards[0];
        if (!picked) return null;
        return {
            key: picked.dataset.optionKey,
            gateway: picked.dataset.gateway,
            channel: picked.dataset.channel,
            name: picked.dataset.name
        };
    }

    let feeRequestSeq = 0;
    function syncSelectionFromRadio(radio) {
        if (!radio) return;
        document.querySelectorAll('.pay-card-option').forEach(c => c.classList.remove('is-selected'));
        const card = radio.closest('.pay-card-option');
        if (card) card.classList.add('is-selected');

        const gatewayInput = document.getElementById('metode_pembayaran');
        const channelInput = document.getElementById('tripay_channel');
        if (gatewayInput) gatewayInput.value = radio.dataset.gateway || '';
        if (channelInput) channelInput.value = radio.dataset.channel || 'QRIS';

        const payBtn = document.getElementById('pay-button');
        if (payBtn) payBtn.disabled = false;

        updateFeeBreakdown(radio.dataset.gateway, radio.dataset.channel, radio.dataset.fee);
    }

    function updateFeeBreakdown(gateway, channel, estimatedFeeStr) {
        const feeText = document.getElementById('breakdown-fee');
        const totalText = document.getElementById('breakdown-total');
        if (!feeText || !totalText) return;

        const hasEstimated = estimatedFeeStr !== '' && estimatedFeeStr !== undefined && !isNaN(Number(estimatedFeeStr));
        if (hasEstimated) {
            const estFee = Number(estimatedFeeStr);
            feeText.textContent = formatRupiah(estFee);
            totalText.textContent = formatRupiah(ORDER_AMOUNT + estFee);
        } else if (gateway === 'midtrans') {
            feeText.textContent = 'Sesuai metode di jendela Midtrans';
            totalText.textContent = formatRupiah(ORDER_AMOUNT);
        } else if (gateway === 'pakasir') {
            feeText.textContent = 'Dihitung di halaman QRIS Pakasir';
            totalText.textContent = formatRupiah(ORDER_AMOUNT);
        } else {
            feeText.textContent = 'Menghitung biaya admin...';
            totalText.textContent = formatRupiah(ORDER_AMOUNT);
        }

        @if($isPremiumOrder && config('features.checkout_breakdown'))
        if (gateway === 'tripay' && channel) {
            const seq = ++feeRequestSeq;
            const url = new URL(@json(route('metode_pembayaran.fee', $pembelian->order_id)));
            url.searchParams.set('channel', channel);

            fetch(url.toString(), { headers: { 'Accept': 'application/json' } })
                .then(async response => {
                    const data = await response.json().catch(() => ({}));
                    if (seq !== feeRequestSeq) return;
                    if (response.ok && typeof data.fee === 'number') {
                        feeText.textContent = formatRupiah(data.fee);
                        totalText.textContent = formatRupiah(data.total);
                    } else if (response.status === 422 && data.error) {
                        showClassifiedError(data);
                    }
                })
                .catch(() => {});
        }
        @endif
    }

    // Bind Smart Payment Selector radio cards
    const radios = document.querySelectorAll('.pay-radio-input');
    radios.forEach(radio => {
        radio.addEventListener('change', function () {
            hideClassifiedError();
            syncSelectionFromRadio(this);
        });
    });
    const initiallyChecked = document.querySelector('.pay-radio-input:checked');
    if (initiallyChecked) {
        syncSelectionFromRadio(initiallyChecked);
    }

    // Countdown Timer (tersinkron dengan waktu server, tanpa selisih jam perangkat)
    let activePoller = null;
    let countdownInterval = null;
    const serverOffsetMs = ({{ now()->timestamp }} * 1000) - Date.now();
    const STATUS_API_URL = @json($isPremiumOrder ? route('bukti_pembayaran.status_api', $pembelian->order_id) : null);

    // Render Kartu Sukses In-Place (tanpa reload halaman!)
    function renderInPlaceSuccess(data) {
        if (activePoller) activePoller.stop();
        if (countdownInterval) clearInterval(countdownInterval);
        const timerEl = document.getElementById('countdown-timer');
        if (timerEl) timerEl.textContent = 'LUNAS';

        const errorBox = document.getElementById('payment-classified-error');
        if (errorBox) errorBox.classList.add('hidden');

        // Sembunyikan area pembayaran aktif / pilihan metode
        const payBody = document.querySelector('.rounded-2xl.border.bg-white, #smart-payment-selector');
        const mainCardBody = document.querySelector('#metode-pembayaran-body') || (payBody ? payBody.parentElement : null);

        let successContainer = document.getElementById('lp-inplace-success-card');
        if (!successContainer) {
            successContainer = document.createElement('div');
            successContainer.id = 'lp-inplace-success-card';
            if (mainCardBody) {
                Array.from(mainCardBody.children).forEach(function (ch) {
                    if (ch.id !== 'payment-classified-error') ch.classList.add('hidden');
                });
                mainCardBody.appendChild(successContainer);
            }
        }

        let primaryActionHtml = '';
        let statusTitle = 'Pembayaran Berhasil Dikonfirmasi!';
        let statusDesc = 'Pesanan Anda sudah aktif dan siap langsung digunakan tanpa perlu memuat ulang halaman.';
        let badgeHtml = '<div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#DCFCE7] text-[#15803D] text-xs font-bold mb-2"><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Lunas &amp; Aktif</span></div>';

        if (data.awaiting_stock) {
            statusTitle = 'Pembayaran Diterima, Stok Sedang Disiapkan';
            statusDesc = 'Pelunasan Anda sudah tercatat aman. Karena stok varian sedang diisi ulang, sistem otomatis membuatkan tiket prioritas ke Seller & Admin.';
            badgeHtml = '<div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#FEF3C7] text-[#92400E] text-xs font-bold mb-2"><i class="bi bi-hourglass-split" aria-hidden="true"></i><span>Menunggu Pengisian Stok</span></div>';
            primaryActionHtml = '<a href="' + (data.laporan_url || RIWAYAT_URL) + '" class="pay-btn-primary w-full sm:w-auto"><i class="bi bi-chat-left-text-fill" aria-hidden="true"></i><span>Pantau Tiket Prioritas</span></a>';
        } else if (data.is_digital && data.download_url) {
            primaryActionHtml = '<a href="' + data.download_url + '" class="pay-btn-primary w-full sm:w-auto"><i class="bi bi-download" aria-hidden="true"></i><span>Download File Digital</span></a>';
        } else if (data.kredensial_url) {
            primaryActionHtml = '<button type="button" id="btn-inplace-view-kredensial" class="pay-btn-primary w-full sm:w-auto"><i class="bi bi-key-fill" aria-hidden="true"></i><span>Lihat Akun &amp; Password</span></button>';
        }

        const invoiceBtnHtml = data.invoice_url
            ? '<a href="' + data.invoice_url + '" target="_blank" class="pay-btn-secondary w-full sm:w-auto"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i><span>Unduh Invoice PDF</span></a>'
            : '';

        successContainer.innerHTML =
            '<div class="rounded-2xl border border-[#86EFAC] bg-white p-5 sm:p-7 text-center space-y-4">' +
                '<div class="w-14 h-14 rounded-2xl bg-[#DCFCE7] text-[#15803D] flex items-center justify-center mx-auto text-3xl">' +
                    '<i class="bi bi-check-lg" aria-hidden="true"></i>' +
                '</div>' +
                '<div>' + badgeHtml +
                    '<h2 class="font-display font-bold text-[#111827] text-xl mb-1">' + statusTitle + '</h2>' +
                    '<p class="text-sm text-[#4B5563] max-w-md mx-auto mb-0">' + statusDesc + '</p>' +
                '</div>' +
                '<div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-2.5 pt-2">' +
                    primaryActionHtml + invoiceBtnHtml +
                    '<a href="' + (data.riwayat_url || RIWAYAT_URL) + '" class="pay-btn-secondary w-full sm:w-auto"><i class="bi bi-receipt" aria-hidden="true"></i><span>Ke Riwayat Pesanan</span></a>' +
                '</div>' +
                '<div id="lp-inplace-kredensial-box" class="hidden text-left rounded-xl border border-[#E5E7EB] bg-[#F8FAFC] p-4 space-y-3 mt-3"></div>' +
            '</div>';

        const viewBtn = document.getElementById('btn-inplace-view-kredensial');
        if (viewBtn && data.kredensial_url) {
            viewBtn.addEventListener('click', function () {
                const runFn = window.LpGuard ? window.LpGuard.runLocked : function (_, __, fn) { return fn(); };
                runFn('inplace_kredensial', { button: viewBtn, loadingText: 'Memuat akun...' }, async function () {
                    const res = await fetch(data.kredensial_url, { headers: { 'Accept': 'application/json' } });
                    const kred = await res.json().catch(() => ({}));
                    const box = document.getElementById('lp-inplace-kredensial-box');
                    if (!box) return;
                    if (kred.awaiting_stock) {
                        box.innerHTML = '<div class="text-sm text-[#92400E] font-semibold">' + (window.LpLive ? window.LpLive.escapeHtml(kred.error) : kred.error) + '</div>';
                        box.classList.remove('hidden');
                        return;
                    }
                    if (!res.ok) {
                        showToast('error', kred.error || 'Gagal memuat kredensial akun.');
                        return;
                    }
                    const esc = window.LpLive ? window.LpLive.escapeHtml : function (s) { return s; };
                    box.innerHTML =
                        '<div class="text-xs font-bold text-[#15803D]">Kredensial Akun Anda (Simpan dengan aman):</div>' +
                        '<div><div class="text-xs text-[#4B5563] font-semibold">Email / Username</div><div class="font-mono text-sm font-bold text-[#111827] bg-white border border-[#E5E7EB] rounded-lg px-3 py-2 mt-1 select-all">' + esc(kred.email_username) + '</div></div>' +
                        '<div><div class="text-xs text-[#4B5563] font-semibold">Password</div><div class="font-mono text-sm font-bold text-[#111827] bg-white border border-[#E5E7EB] rounded-lg px-3 py-2 mt-1 select-all">' + esc(kred.password) + '</div></div>' +
                        (kred.catatan ? '<div><div class="text-xs text-[#4B5563] font-semibold">Catatan Akses</div><div class="text-sm text-[#111827] bg-white border border-[#E5E7EB] rounded-lg px-3 py-2 mt-1 whitespace-pre-line">' + esc(kred.catatan) + '</div></div>' : '');
                    box.classList.remove('hidden');
                });
            });
        }

        if (window.LpLive) window.LpLive.toast('Pembayaran berhasil dikonfirmasi!', 'success');
    }

    function hideActivePaymentWidgetsOnExpire() {
        document.querySelectorAll('#smart-payment-selector, #pay-button, #btn-reopen-midtrans').forEach(function (el) {
            el.disabled = true;
            el.classList.add('opacity-50', 'pointer-events-none');
        });
        document.querySelectorAll('img[alt*="QR"], #tripay-pay-code').forEach(function (el) {
            const box = el.closest('.rounded-xl, .rounded-2xl');
            if (box) box.classList.add('hidden');
        });
    }

    function handleStatusResponse(data) {
        if (!data || !data.status) return false;
        if (data.status === 'rotated' && data.redirect_url) {
            if (activePoller) activePoller.stop();
            window.location.href = data.redirect_url;
            return true;
        }
        if (data.status === 'success') {
            renderInPlaceSuccess(data);
            return true;
        }
        if (['expired', 'failed', 'cancelled'].includes(data.status)) {
            if (activePoller) activePoller.stop();
            if (countdownInterval) clearInterval(countdownInterval);
            hideActivePaymentWidgetsOnExpire();
            showClassifiedError({
                error_category: 'payment_rule',
                title: 'Status Transaksi Berubah',
                error: data.status === 'expired'
                    ? 'Tagihan pembayaran telah kedaluwarsa.'
                    : 'Transaksi pembayaran dibatalkan atau gagal diproses.',
                suggestion: 'Silakan periksa riwayat atau buat pesanan baru.',
                redirect_url: RIWAYAT_URL,
                redirect_label: 'Lihat Riwayat Pesanan'
            });
            return true;
        }
        return false;
    }

    function startPaymentPoller() {
        if (!STATUS_API_URL || !window.LpLive) return;
        if (activePoller) return;
        activePoller = window.LpLive.poll({
            id: 'payment_status_poll',
            url: STATUS_API_URL,
            intervalMs: 3500,
            maxIntervalMs: 8000,
            pauseWhenModalOpen: false,
            pauseWhenTyping: false,
            immediate: false,
            onData: function (data) {
                return handleStatusResponse(data);
            },
            shouldStop: function (data) {
                return data && ['success', 'expired', 'failed', 'cancelled', 'rotated'].includes(data.status);
            }
        });
    }

    @if(isset($reserved_expired_at))
    (function initCountdown() {
        const expiredTime = new Date(@json($reserved_expired_at->toIso8601String())).getTime();
        const timerEl = document.getElementById('countdown-timer');
        if (!timerEl) return;

        function renderTick() {
            const nowServerMs = Date.now() + serverOffsetMs;
            const distance = expiredTime - nowServerMs;
            if (distance <= 0) {
                clearInterval(countdownInterval);
                timerEl.textContent = 'MEMERIKSA...';
                hideActivePaymentWidgetsOnExpire();

                // Verifikasi terakhir ke backend sebelum menandai kedaluwarsa (cegah telat 1 detik dari pembayaran lunas)
                if (STATUS_API_URL) {
                    fetch(STATUS_API_URL, { headers: { 'Accept': 'application/json' } })
                        .then(r => (r.ok ? r.json() : null))
                        .then(data => {
                            if (data && handleStatusResponse(data)) return;
                            timerEl.textContent = 'HABIS';
                            showClassifiedError({
                                error_category: 'payment_rule',
                                title: 'Batas Waktu Pembayaran Habis',
                                error: 'Waktu pembayaran untuk pesanan ini sudah berakhir sehingga pesanan otomatis dibatalkan.',
                                suggestion: 'Silakan buat pesanan baru dari katalog produk.',
                                redirect_url: CATALOG_URL,
                                redirect_label: 'Kembali ke Katalog'
                            });
                        })
                        .catch(() => {
                            timerEl.textContent = 'HABIS';
                        });
                } else {
                    timerEl.textContent = 'HABIS';
                }
                return;
            }

            const totalSeconds = Math.floor(distance / 1000);
            const hours = Math.floor(totalSeconds / 3600);
            const minutes = Math.floor((totalSeconds % 3600) / 60);
            const seconds = totalSeconds % 60;
            const pad = n => (n < 10 ? '0' + n : '' + n);

            timerEl.textContent = hours > 0
                ? pad(hours) + ':' + pad(minutes) + ':' + pad(seconds)
                : pad(minutes) + ':' + pad(seconds);
        }

        renderTick();
        countdownInterval = setInterval(renderTick, 1000);
    })();
    @endif

    // Active Transaction Polling (berjalan untuk TriPay, Pakasir, DAN Midtrans Snap)
    @if($isPremiumOrder && isset($hasActiveTransaction) && $hasActiveTransaction)
    startPaymentPoller();
    @endif

    const checkNowBtn = document.getElementById('btn-check-status-now');
    if (checkNowBtn && STATUS_API_URL) {
        checkNowBtn.addEventListener('click', function () {
            const runFn = window.LpGuard ? window.LpGuard.runLocked : function (_, __, fn) { return fn(); };
            runFn('check_status_now', { group: 'payment-actions', button: checkNowBtn, loadingText: 'Memeriksa...' }, async function () {
                const res = await fetch(STATUS_API_URL, { headers: { 'Accept': 'application/json' } });
                const data = await res.json().catch(() => ({}));
                if (!handleStatusResponse(data) && window.LpLive) {
                    window.LpLive.toast('Pembayaran masih menunggu. Halaman akan otomatis terbarui begitu lunas.', 'info');
                }
            });
        });
    }

    const reopenMidtransBtn = document.getElementById('btn-reopen-midtrans');
    if (reopenMidtransBtn) {
        reopenMidtransBtn.addEventListener('click', function () {
            const token = reopenMidtransBtn.dataset.snapToken;
            if (!token || typeof window.snap === 'undefined') {
                showClassifiedError({
                    error_category: 'system_gateway',
                    title: 'Jendela Midtrans Belum Siap',
                    error: 'Script Midtrans belum termuat. Silakan coba muat ulang halaman atau klik Ganti Metode.'
                });
                return;
            }
            window.snap.pay(token, {
                onSuccess: function () {
                    if (activePoller) activePoller.triggerNow();
                    else startPaymentPoller();
                },
                onPending: function () {
                    startPaymentPoller();
                },
                onClose: function () {
                    if (activePoller) activePoller.triggerNow();
                }
            });
        });
    }

    // Copy VA / Pay Code
    window.copyTripayCode = function () {
        const codeEl = document.getElementById('tripay-pay-code');
        const labelEl = document.getElementById('copy-code-label');
        if (!codeEl) return;
        const codeText = codeEl.innerText.trim();
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(codeText).then(() => {
                if (labelEl) {
                    labelEl.textContent = 'Kode Tersalin';
                    setTimeout(() => { labelEl.textContent = 'Salin Kode Bayar'; }, 2500);
                }
                showToast('success', 'Kode bayar berhasil disalin.');
            });
        }
    };

    // Tombol Ganti Metode & Batalkan Pesanan
    @if($isPremiumOrder)
    const switchBtn = document.getElementById('btn-switch-method');
    if (switchBtn) {
        switchBtn.addEventListener('click', async function () {
            switchBtn.disabled = true;
            try {
                const res = await fetch(@json(route('metode_pembayaran.switch', $pembelian->order_id)), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    }
                });
                const data = await res.json().catch(() => ({}));
                if (data.redirect_url) {
                    window.location.href = data.redirect_url;
                    return;
                }
                switchBtn.disabled = false;
                showClassifiedError({
                    error_category: 'system_gateway',
                    title: 'Gagal Mengganti Metode',
                    error: data.error || 'Tidak dapat mereset metode pembayaran saat ini.'
                });
            } catch (e) {
                switchBtn.disabled = false;
                showClassifiedError({
                    error_category: 'session_network',
                    title: 'Koneksi Terputus',
                    error: 'Periksa koneksi internet Anda lalu coba lagi.'
                });
            }
        });
    }

    const cancelBtn = document.getElementById('btn-cancel-order');
    if (cancelBtn) {
        cancelBtn.addEventListener('click', async function () {
            const proceed = typeof Swal !== 'undefined'
                ? (await Swal.fire({
                    title: 'Batalkan Pesanan?',
                    text: 'Stok akan langsung dikembalikan dan pesanan ini tidak dapat dibayar lagi.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Batalkan',
                    cancelButtonText: 'Kembali',
                    confirmButtonColor: '#B91C1C'
                })).isConfirmed
                : window.confirm('Batalkan pesanan ini? Stok akan langsung dikembalikan.');

            if (!proceed) return;

            cancelBtn.disabled = true;
            try {
                const res = await fetch(@json(route('metode_pembayaran.cancel', $pembelian->order_id)), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    }
                });
                const data = await res.json().catch(() => ({}));
                if (data.redirect_url) {
                    window.location.href = data.redirect_url;
                    return;
                }
                cancelBtn.disabled = false;
                showClassifiedError({
                    error_category: 'system_gateway',
                    title: 'Gagal Membatalkan Pesanan',
                    error: data.error || 'Tidak dapat membatalkan pesanan saat ini.'
                });
            } catch (e) {
                cancelBtn.disabled = false;
                showClassifiedError({
                    error_category: 'session_network',
                    title: 'Koneksi Terputus',
                    error: 'Periksa koneksi internet Anda lalu coba lagi.'
                });
            }
        });
    }
    @endif

    // Submit Pembayaran (Smart Error Handling + Midtrans snap.js Guard)
    @if($isPremiumOrder && (!isset($hasActiveTransaction) || !$hasActiveTransaction))
    const payButton = document.getElementById('pay-button');
    if (payButton) {
        payButton.addEventListener('click', async function () {
            hideClassifiedError();

            const gateway = document.getElementById('metode_pembayaran')?.value || '';
            const channel = document.getElementById('tripay_channel')?.value || 'QRIS';

            if (!gateway) {
                showClassifiedError({
                    error_category: 'payment_rule',
                    title: 'Pilih Metode Pembayaran',
                    error: 'Silakan pilih salah satu metode pembayaran yang tersedia di atas terlebih dahulu.'
                });
                return;
            }

            if (gateway === 'midtrans' && (typeof window.snap === 'undefined' || window.__midtransSnapFailed)) {
                const alt = findFirstEligibleAlternative('midtrans');
                showClassifiedError({
                    error_category: 'system_gateway',
                    title: 'Jendela Midtrans Gagal Dimuat',
                    error: 'Script pembayaran Midtrans tidak berhasil dimuat di browser Anda (bisa karena jaringan lambat, pemblokir iklan, atau konfigurasi client key).',
                    suggestion: alt
                        ? 'Pindah ke ' + alt.name + ' agar Anda bisa langsung menyelesaikan pembayaran tanpa menunggu.'
                        : 'Coba matikan pemblokir iklan atau muat ulang halaman.',
                    recommended_option: alt
                });
                return;
            }

            const btnText = document.getElementById('pay-text');
            const btnLoading = document.getElementById('pay-loading');
            payButton.disabled = true;
            if (btnText) btnText.classList.add('hidden');
            if (btnLoading) btnLoading.classList.remove('hidden');

            try {
                const response = await fetch(@json(route('metode_pembayaran.generate', $pembelian->order_id)), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    body: JSON.stringify({ gateway: gateway, channel: channel })
                });

                const contentType = response.headers.get('content-type') || '';
                const data = contentType.includes('application/json')
                    ? await response.json().catch(() => ({}))
                    : {};

                payButton.disabled = false;
                if (btnText) btnText.classList.remove('hidden');
                if (btnLoading) btnLoading.classList.add('hidden');

                if (response.status === 401) {
                    showClassifiedError({
                        error_category: 'session_network',
                        title: 'Sesi Login Berakhir',
                        error: 'Sesi Anda telah habis. Silakan masuk kembali untuk melanjutkan pembayaran pesanan ini.',
                        redirect_url: LOGIN_URL + '?redirect=' + encodeURIComponent(window.location.href),
                        redirect_label: 'Masuk Kembali'
                    });
                    return;
                }

                if (response.status === 419) {
                    showClassifiedError({
                        error_category: 'session_network',
                        title: 'Halaman Perlu Dimuat Ulang',
                        error: 'Token keamanan halaman sudah kedaluwarsa karena halaman terbuka terlalu lama.',
                        suggestion: 'Klik Muat Ulang Halaman lalu lanjutkan pembayaran kembali.'
                    });
                    return;
                }

                if (response.status === 429) {
                    showClassifiedError({
                        error_category: 'session_network',
                        title: 'Terlalu Banyak Percobaan',
                        error: 'Anda menekan tombol pembayaran terlalu cepat. Tunggu beberapa detik lalu coba lagi.'
                    });
                    return;
                }

                if (!response.ok || data.error || data.success === false) {
                    if (!data.recommended_option) {
                        data.recommended_option = findFirstEligibleAlternative(gateway);
                    }
                    showClassifiedError(data);
                    return;
                }

                if (gateway === 'midtrans' && data.snapToken) {
                    // Mulai polling otomatis untuk Midtrans Snap agar status lunas terdeteksi in-place walau popup ditutup
                    startPaymentPoller();
                    window.snap.pay(data.snapToken, {
                        onSuccess: function () {
                            if (activePoller) activePoller.triggerNow();
                            else startPaymentPoller();
                        },
                        onPending: function () {
                            showToast('info', 'Instruksi pembayaran telah dibuat. Halaman ini akan otomatis diperbarui begitu pembayaran lunas.');
                            startPaymentPoller();
                        },
                        onError: function (result) {
                            const alt = findFirstEligibleAlternative('midtrans');
                            const detail = (result && result.status_message) ? ' (' + result.status_message + ')' : '';
                            showClassifiedError({
                                error_category: 'payment_rule',
                                title: 'Pembayaran Midtrans Ditolak',
                                error: 'Pembayaran tidak dapat diselesaikan di jendela Midtrans' + detail + '.',
                                suggestion: alt
                                    ? 'Anda dapat mencoba lagi atau pindah ke ' + alt.name + '.'
                                    : 'Silakan periksa saldo/limit Anda lalu coba lagi.',
                                recommended_option: alt
                            });
                        },
                        onClose: function () {
                            showToast('info', 'Jendela pembayaran ditutup. Halaman tetap memantau status pembayaran Anda secara otomatis.');
                            if (activePoller) activePoller.triggerNow();
                        }
                    });
                } else if (gateway === 'pakasir' && data.success) {
                    payButton.disabled = true;
                    if (data.redirect_url) {
                        window.location.href = data.redirect_url;
                    } else {
                        window.location.reload();
                    }
                } else if (gateway === 'tripay' && data.success) {
                    payButton.disabled = true;
                    if (data.data && data.data.checkout_url && !data.data.pay_code && !data.data.qr_url && !data.data.qr_string) {
                        window.location.href = data.data.checkout_url;
                    } else {
                        window.location.reload();
                    }
                }
            } catch (err) {
                payButton.disabled = false;
                if (btnText) btnText.classList.remove('hidden');
                if (btnLoading) btnLoading.classList.add('hidden');
                showClassifiedError({
                    error_category: 'session_network',
                    title: 'Koneksi Jaringan Bermasalah',
                    error: 'Perangkat Anda gagal terhubung ke server Lapaktifikasi saat menyiapkan pembayaran.',
                    suggestion: 'Pastikan koneksi internet stabil lalu klik Lanjutkan Pembayaran kembali.'
                });
            }
        });
    }
    @elseif(isset($snapToken) && !$isPremiumOrder)
    const legacyPayBtn = document.getElementById('pay-button');
    if (legacyPayBtn) {
        legacyPayBtn.addEventListener('click', function () {
            if (typeof window.snap === 'undefined') {
                showClassifiedError({
                    error_category: 'system_gateway',
                    title: 'Jendela Midtrans Gagal Dimuat',
                    error: 'Script pembayaran Midtrans tidak tersedia. Muat ulang halaman atau nonaktifkan pemblokir iklan.'
                });
                return;
            }
            window.snap.pay(@json($snapToken), {
                onSuccess: function () {
                    showToast('success', 'Pembayaran berhasil.');
                    setTimeout(() => { window.location.href = RIWAYAT_URL; }, 900);
                },
                onPending: function () {
                    showToast('info', 'Pembayaran Anda menunggu penyelesaian.');
                },
                onError: function () {
                    showClassifiedError({
                        error_category: 'payment_rule',
                        title: 'Pembayaran Gagal',
                        error: 'Pembayaran Midtrans gagal diproses. Silakan coba lagi.'
                    });
                }
            });
        });
    }
    @endif
})();
</script>
@endpush
