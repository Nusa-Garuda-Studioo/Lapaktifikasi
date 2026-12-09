@extends('layout')

@section('title', 'Status Pembayaran')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/customer-status.css') }}">
@endpush

@section('content')
@php
    $orderId = $orderId ?? ($order->order_id ?? '');
    $statusText = '';
    $statusClass = '';
    $iconClass = '';
    $colorClass = '';
    $descText = '';

    if ($status === 'success') {
        $statusText = 'Pembayaran Berhasil';
        $statusClass = 'border-success';
        $iconClass = 'bi-check-circle-fill text-success';
        $colorClass = 'text-success';
        $descText = $type === 'premium'
            ? 'Terima kasih! Pembayaran Anda telah kami terima dan kredensial akun atau akses digital Anda sudah siap. Anda akan dialihkan ke riwayat pesanan.'
            : 'Terima kasih! Pembayaran Anda telah kami terima dan produk Anda siap diunduh.';
    } elseif ($status === 'pending') {
        $statusText = 'Pembayaran Menunggu';
        $statusClass = 'border-warning';
        $iconClass = 'bi-clock-fill text-warning';
        $colorClass = 'text-warning';
        $descText = 'Pembayaran Anda belum terkonfirmasi lunas. Jika belum membayar, klik Lanjutkan Pembayaran; jika sudah membayar, tunggu beberapa detik lalu tekan Perbarui Status.';
    } elseif ($status === 'expired' || $status === 'cancelled') {
        $statusText = 'Transaksi Dibatalkan';
        $statusClass = 'border-secondary';
        $iconClass = 'bi-exclamation-triangle-fill text-secondary';
        $colorClass = 'text-secondary';
        $descText = 'Batas waktu pembayaran untuk transaksi ini telah habis atau pesanan dibatalkan. Silakan buat pesanan baru.';
    } else {
        $statusText = 'Pembayaran Gagal';
        $statusClass = 'border-danger';
        $iconClass = 'bi-x-circle-fill text-danger';
        $colorClass = 'text-danger';
        $descText = 'Pembayaran Anda gagal diproses. Anda dapat kembali ke katalog dan mencoba metode pembayaran lain.';
    }
@endphp

<div class="status-container my-2 text-center" id="status-card-container" data-order-id="{{ $orderId }}" data-status="{{ $status }}">
    <div class="status-card">
        <div class="status-icon-wrapper">
            <i class="bi {{ $iconClass }}" aria-hidden="true"></i>
        </div>

        <h1 class="status-title">{{ $statusText }}</h1>
        <p class="status-desc">{{ $descText }}</p>

        <div class="order-details-box">
            <h2 class="order-details-title">Rincian Transaksi</h2>

            <div class="detail-row">
                <span class="detail-label">Order ID</span>
                <span class="detail-value text-monospace">{{ $orderId }}</span>
            </div>

            @if($type === 'premium')
                @php
                    $varian = $order->varianLayanan;
                    $tipe = $varian?->tipeLayanan;
                    $produk = $tipe?->produk;
                @endphp
                <div class="detail-row">
                    <span class="detail-label">Produk</span>
                    <span class="detail-value">{{ $produk?->nama_produk ?? 'Akun Premium' }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Varian</span>
                    <span class="detail-value">{{ $tipe?->nama_tipe ?? '' }} ({{ $varian?->nama_varian ?? '' }})</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Total Pembayaran</span>
                    <span class="detail-value text-monospace">Rp {{ number_format((float) $order->harga_saat_beli, 0, ',', '.') }}</span>
                </div>
            @else
                <div class="detail-row">
                    <span class="detail-label">Produk</span>
                    <span class="detail-value">{{ $order->produk->nama_produk ?? 'Produk' }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Total Pembayaran</span>
                    <span class="detail-value text-monospace">Rp {{ number_format((float) $order->harga_beli, 0, ',', '.') }}</span>
                </div>
            @endif

            <div class="detail-row">
                <span class="detail-label">Status</span>
                <span class="detail-value {{ $colorClass }}">
                    @if(in_array($status, ['expired', 'cancelled']))
                        TRANSAKSI DIBATALKAN
                    @else
                        {{ strtoupper($status) }}
                    @endif
                </span>
            </div>
        </div>

        <div class="btn-action-group">
            @if($status === 'pending' && $type === 'premium')
                <a href="{{ route('metode_pembayaran', ['order_id' => $orderId]) }}" class="btn-mono btn-mono-primary">
                    <i class="bi bi-credit-card-fill" aria-hidden="true"></i> Lanjutkan Pembayaran
                </a>
                <a href="{{ request()->fullUrlWithQuery(['refresh' => 1]) }}" class="btn-mono btn-mono-secondary">
                    <i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Perbarui Status
                </a>
            @elseif($status === 'success')
                <a href="{{ route('premium.riwayat') }}" class="btn-mono btn-mono-primary">
                    <i class="bi {{ $type === 'premium' ? 'bi-key-fill' : 'bi-cloud-arrow-down-fill' }}" aria-hidden="true"></i>
                    {{ $type === 'premium' ? 'Lihat Detail Akun' : 'Unduh Produk' }}
                </a>
            @else
                <a href="{{ route('premium.katalog') }}" class="btn-mono btn-mono-primary">
                    <i class="bi bi-cart3" aria-hidden="true"></i> Kembali Belanja
                </a>
                <a href="{{ route('premium.riwayat') }}" class="btn-mono btn-mono-secondary">
                    <i class="bi bi-clock-history" aria-hidden="true"></i> Riwayat Pembelian
                </a>
            @endif
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('status-card-container');
    if (!container) return;

    const orderId = container.getAttribute('data-order-id');
    let currentStatus = container.getAttribute('data-status');

    @if($status === 'success' && $type === 'premium')
    setTimeout(function() {
        window.location.href = @json(route('premium.riwayat'));
    }, 2500);
    @endif

    if (currentStatus === 'pending') {
        const fetchUrl = @json(isset($is_db_only) && $is_db_only ? route('checkout.status_api', $orderId) : route('bukti_pembayaran.status_api', $orderId));
        let pollingInterval = setInterval(checkStatus, 6000);

        function checkStatus() {
            if (document.hidden) return;
            fetch(fetchUrl, { headers: { 'Accept': 'application/json' } })
                .then(response => {
                    if (!response.ok) throw new Error('Network response was not ok');
                    return response.json();
                })
                .then(data => {
                    if (data.status && data.status !== currentStatus) {
                        currentStatus = data.status;
                        clearInterval(pollingInterval);
                        window.location.reload();
                    }
                })
                .catch(() => {});
        }

        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible') {
                checkStatus();
            }
        });

        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                checkStatus();
            }
        });
    }
});
</script>
@endsection
