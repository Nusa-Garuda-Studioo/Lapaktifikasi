@extends('layout')

@section('title', 'Dashboard Seller: ' . $toko->nama_toko)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/seller-dashboard.css') }}">
@endpush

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

@if($error = Session::get('error'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ title: "Gagal", text: @json($error), icon: "error" });
        }
    });
</script>
@endif

<x-page-header title="Dashboard {{ $toko->nama_toko }}" subtitle="Kelola statistik toko, penjualan, dan saldo mutasi toko Anda.">
    <x-slot:actions>
        <a href="{{ url('seller/profil') }}" class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] rounded-xl text-sm font-semibold text-gray-900 bg-white border border-gray-300 hover:bg-gray-50 transition-colors">
            <i class="bi bi-shop mr-1.5" aria-hidden="true"></i> Profil Toko
        </a>
        <a href="{{ route('seller.voucher.index') }}" class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] rounded-xl text-sm font-semibold text-white transition-colors" style="background: #5417d7;">
            <i class="bi bi-ticket-perforated mr-1.5" aria-hidden="true"></i> Voucher Toko
        </a>
    </x-slot:actions>
</x-page-header>

@php
    $sellerUser = Auth::user();
@endphp

@if($sellerUser && $sellerUser->telegram_blocked_at)
    <!-- Blocked Banner -->
    <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-900 flex flex-col sm:flex-row items-start gap-3">
        <i class="bi bi-exclamation-triangle-fill text-2xl text-red-700 mt-0.5 flex-shrink-0" aria-hidden="true"></i>
        <div class="flex-1 min-w-0">
            <h2 class="text-sm font-bold text-red-900 uppercase tracking-wider mb-1">Bot Telegram Diblokir</h2>
            <p class="text-sm text-red-800 leading-relaxed mb-3">
                Anda memblokir bot Telegram Lapaktifikasi pada {{ $sellerUser->telegram_blocked_at->translatedFormat('d M Y, H:i') }} WIB. Status bot yang terblokir menyebabkan toko dan produk Anda dinonaktifkan dari katalog publik. Harap segera buka blokir bot di aplikasi Telegram Anda.
            </p>
            <a href="{{ url('/seller/profil#telegram') }}" class="inline-flex items-center justify-center gap-1.5 px-4 min-h-[44px] bg-red-700 hover:bg-red-800 text-white text-sm font-bold rounded-xl transition-colors">
                <i class="bi bi-gear-fill" aria-hidden="true"></i> Kelola Tautan Telegram
            </a>
        </div>
    </div>
@elseif($sellerUser && !$sellerUser->hasTelegram())
    <!-- Unlinked / Grace Period Banner -->
    <div class="mb-6 p-4 rounded-2xl {{ $toko->status === 'nonaktif' ? 'bg-red-50 border-red-200 text-red-900' : 'bg-amber-50 border-amber-200 text-amber-900' }} border flex flex-col sm:flex-row items-start gap-3">
        <i class="bi {{ $toko->status === 'nonaktif' ? 'bi-shield-slash-fill text-red-700' : 'bi-info-circle-fill text-amber-800' }} text-2xl mt-0.5 flex-shrink-0" aria-hidden="true"></i>
        <div class="flex-1 min-w-0">
            <h2 class="text-sm font-bold {{ $toko->status === 'nonaktif' ? 'text-red-900' : 'text-amber-900' }} uppercase tracking-wider mb-1">
                {{ $toko->status === 'nonaktif' ? 'Wajib Menautkan Telegram untuk Mengaktifkan Toko' : 'Pengingat: Wajib Menautkan Akun Telegram Toko' }}
            </h2>
            <p class="text-sm leading-relaxed mb-3 {{ $toko->status === 'nonaktif' ? 'text-red-800' : 'text-amber-900' }}">
                @if($toko->status === 'nonaktif')
                    Toko Anda saat ini <strong>Nonaktif</strong> dan produk belum dapat tayang di katalog publik. Tautkan akun Telegram Anda sekarang untuk langsung mengaktifkan toko dan produk Anda.
                @else
                    Sesuai kebijakan keamanan platform, mitra seller wajib menautkan bot Telegram.
                    Batas masa tenggang Anda: <strong>{{ $toko->telegram_grace_due_at ? $toko->telegram_grace_due_at->translatedFormat('d F Y, H:i') : '14 hari' }}</strong>
                    ({{ $toko->telegram_grace_due_at ? ($toko->telegram_grace_due_at->isPast() ? 'Sudah lewat' : 'sisa ' . $toko->telegram_grace_due_at->diffForHumans(null, true)) : '' }}).
                    Setelah melewati batas ini, toko dan seluruh produk Anda otomatis dinonaktifkan.
                @endif
            </p>
            <div class="flex items-center gap-2 flex-wrap">
                <a href="{{ url('/seller/profil#telegram') }}" class="inline-flex items-center justify-center gap-1.5 px-4 min-h-[44px] {{ $toko->status === 'nonaktif' ? 'bg-red-700 hover:bg-red-800' : 'bg-amber-800 hover:bg-amber-900' }} text-white text-sm font-bold rounded-xl transition-colors">
                    <i class="bi bi-telegram" aria-hidden="true"></i> Tautkan Telegram Sekarang
                </a>
            </div>
        </div>
    </div>
@endif

<!-- Time Range Selector Form -->
<div class="seller-filter-card mb-6">
    <form action="{{ url('seller/dashboard') }}" method="GET" class="seller-filter-form">
        <div class="seller-filter-group">
            <label for="filter_range" class="font-bold text-gray-900 text-sm mb-0 whitespace-nowrap">Rentang Waktu:</label>
            <select name="filter_range" id="filter_range" class="seller-filter-input font-medium" onchange="toggleCustomDates(this.value)">
                <option value="today" {{ request('filter_range') == 'today' ? 'selected' : '' }}>Hari Ini</option>
                <option value="7_days" {{ request('filter_range', 'today') == '7_days' ? 'selected' : '' }}>7 Hari Terakhir</option>
                <option value="this_month" {{ request('filter_range') == 'this_month' ? 'selected' : '' }}>Bulan Ini</option>
                <option value="custom" {{ request('filter_range') == 'custom' ? 'selected' : '' }}>Rentang Custom</option>
            </select>
        </div>

        <div id="custom-date-inputs" class="seller-custom-dates" style="display: {{ request('filter_range') == 'custom' ? 'flex' : 'none' }};">
            <input type="date" class="seller-filter-input" name="start_date" aria-label="Tanggal Mulai" value="{{ request('start_date') }}">
            <span class="text-xs font-semibold text-gray-600 text-center">s/d</span>
            <input type="date" class="seller-filter-input" name="end_date" aria-label="Tanggal Selesai" value="{{ request('end_date') }}">
        </div>

        <button type="submit" class="seller-filter-submit">
            Terapkan Filter
        </button>
    </form>
</div>

<script>
    function toggleCustomDates(val) {
        var el = document.getElementById('custom-date-inputs');
        if (el) {
            el.style.display = val === 'custom' ? 'flex' : 'none';
        }
    }
</script>

<!-- Stat Cards Grid -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-6 mb-6">
    <x-stat-card
        title="{{ $range === 'today' ? 'Order Sukses Hari Ini' : 'Order Sukses' }}"
        value="{{ $total_order }}"
        icon="bi bi-cart-check"
        iconBg="bg-emerald-700"
        badgeText="Berhasil"
        badgeClass="text-emerald-800 bg-emerald-50"
    />

    <x-stat-card
        title="{{ $range === 'today' ? 'Omzet Hari Ini' : 'Omzet Toko' }}"
        value="Rp {{ is_numeric($total_penjualan) ? number_format($total_penjualan, 0, ',', '.') : $total_penjualan }}"
        icon="bi bi-cash-stack"
        iconBg="bg-gray-900"
        badgeText="Pendapatan"
        badgeClass="text-gray-800 bg-gray-100"
    />

    <x-stat-card
        title="Saldo Toko Saat Ini"
        value="Rp {{ number_format($saldo_toko, 0, ',', '.') }}"
        icon="bi bi-wallet2"
        iconBg="bg-violet-700"
        badgeText="Saldo"
        badgeClass="text-violet-800 bg-violet-50"
    />

    <x-stat-card
        title="Total Produk Terjual"
        value="{{ $total_produk_terjual }}"
        icon="bi bi-box-seam"
        iconBg="bg-amber-700"
        badgeText="Unit"
        badgeClass="text-amber-900 bg-amber-50"
    />
</div>

<!-- Support Tickets Section -->
<div class="mb-6">
    <x-card title="Tiket Kendala & Garansi Pelanggan" subtitle="Laporan masalah dari customer terkait pesanan produk toko Anda">
        <!-- Mobile Card List (< 768px) -->
        <div class="md:hidden mobile-card-list">
            @forelse($tiket_kendala ?? [] as $t)
                <div class="mobile-data-card">
                    <div class="mobile-data-card-head">
                        <div class="min-w-0">
                            <div class="text-xs font-bold" style="color: #4312ad;">#{{ str_pad($t->id, 5, '0', STR_PAD_LEFT) }}</div>
                            <div class="font-bold text-gray-900 text-sm break-words">{{ $t->judul }}</div>
                        </div>
                        <div class="flex-shrink-0">
                            @if($t->status === 'pending')
                                <span class="dash-badge dash-badge-warning">Pending</span>
                            @elseif($t->status === 'proses')
                                <span class="dash-badge dash-badge-info">Diproses</span>
                            @else
                                <span class="dash-badge dash-badge-success">Selesai</span>
                            @endif
                        </div>
                    </div>
                    <div class="mobile-data-card-row">
                        <span class="mobile-data-card-label">Customer</span>
                        <span class="mobile-data-card-value">{{ $t->user?->name ?: 'Customer' }}</span>
                    </div>
                    <div class="mobile-data-card-row">
                        <span class="mobile-data-card-label">Waktu Masuk</span>
                        <span class="mobile-data-card-value">{{ $t->created_at->format('d M Y H:i') }}</span>
                    </div>
                    <div class="mobile-data-card-actions">
                        <a href="{{ route('laporan.show', $t->id) }}" class="rounded-xl text-sm font-bold text-white px-4" style="background: #5417d7;">
                            <i class="bi bi-chat-dots-fill" aria-hidden="true"></i> Buka Thread
                            @if($t->pesan && $t->pesan->count() > 0)
                                <span class="ml-1 px-1.5 py-0.5 bg-white text-gray-900 rounded-full text-xs font-bold">{{ $t->pesan->count() }}</span>
                            @endif
                        </a>
                    </div>
                </div>
            @empty
                <div class="text-center text-gray-600 py-6 text-sm">Belum ada laporan kendala customer untuk toko Anda.</div>
            @endforelse
        </div>

        <!-- Desktop Table (>= 768px) -->
        <div class="hidden md:block dash-table-wrapper">
            <table class="table dash-table table-hover w-full">
                <thead>
                    <tr>
                        <th>No Tiket</th>
                        <th>Customer</th>
                        <th>Judul Kendala</th>
                        <th>Waktu Masuk</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tiket_kendala ?? [] as $t)
                    <tr>
                        <td class="font-bold text-gray-900">#{{ str_pad($t->id, 5, '0', STR_PAD_LEFT) }}</td>
                        <td class="text-xs text-gray-800 font-medium">
                            {{ $t->user?->name ?: 'Customer' }}
                            <small class="text-gray-600 block">{{ $t->user?->email ?? '-' }}</small>
                        </td>
                        <td class="text-xs font-semibold text-gray-900">{{ \Illuminate\Support\Str::limit($t->judul, 40) }}</td>
                        <td class="text-xs text-gray-600 whitespace-nowrap">{{ $t->created_at->format('d M Y H:i') }}</td>
                        <td>
                            @if($t->status === 'pending')
                                <span class="dash-badge dash-badge-warning">Pending</span>
                            @elseif($t->status === 'proses')
                                <span class="dash-badge dash-badge-info">Diproses</span>
                            @else
                                <span class="dash-badge dash-badge-success">Selesai</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('laporan.show', $t->id) }}" class="px-3 py-2 text-white rounded-lg text-xs font-semibold inline-flex items-center gap-1 transition-colors" style="background: #5417d7;">
                                <i class="bi bi-chat-dots-fill" aria-hidden="true"></i> Buka Thread
                                @if($t->pesan && $t->pesan->count() > 0)
                                    <span class="ml-1 px-1.5 py-0.5 bg-white text-gray-900 rounded-full text-xs font-bold">{{ $t->pesan->count() }}</span>
                                @endif
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center text-gray-600 py-6">Belum ada laporan kendala customer untuk toko Anda.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</div>

<!-- Mutation Logs Section -->
<x-card title="Riwayat Mutasi Saldo Terbaru" subtitle="Mutasi kredit dan debit saldo toko Anda">
    <x-slot:headerAction>
        <a href="{{ url('seller/mutasi') }}" class="px-4 min-h-[44px] text-white rounded-xl text-xs font-bold inline-flex items-center gap-1.5 transition-colors" style="background: #5417d7;">
            <i class="bi bi-list" aria-hidden="true"></i> Lihat Semua Mutasi
        </a>
    </x-slot:headerAction>

    <!-- Mobile Card List (< 768px) -->
    <div class="md:hidden mobile-card-list">
        @forelse($riwayat_mutasi as $log)
            <div class="mobile-data-card">
                <div class="mobile-data-card-head">
                    <span class="text-xs text-gray-600 font-medium">{{ $log->created_at ? $log->created_at->format('d M Y H:i') : '-' }}</span>
                    <div>
                        @if($log->tipe == 'kredit_penjualan')
                            <span class="dash-badge dash-badge-success">Kredit Penjualan</span>
                        @elseif($log->tipe == 'potong_withdraw')
                            <span class="dash-badge dash-badge-danger">Potong Withdraw</span>
                        @elseif($log->tipe == 'penyesuaian_admin')
                            <span class="dash-badge dash-badge-warning">Penyesuaian Admin</span>
                        @else
                            <span class="dash-badge dash-badge-info">{{ $log->tipe }}</span>
                        @endif
                    </div>
                </div>
                <div class="mobile-data-card-row">
                    <span class="mobile-data-card-label">Nominal</span>
                    <span class="mobile-data-card-value font-bold {{ $log->nominal > 0 ? 'text-emerald-700' : 'text-red-700' }}">
                        {{ $log->nominal > 0 ? '+' : '' }}Rp {{ number_format($log->nominal, 0, ',', '.') }}
                    </span>
                </div>
                <div class="mobile-data-card-row">
                    <span class="mobile-data-card-label">Saldo Akhir</span>
                    <span class="mobile-data-card-value">Rp {{ number_format($log->saldo_akhir, 0, ',', '.') }}</span>
                </div>
                <div class="mobile-data-card-row">
                    <span class="mobile-data-card-label">Keterangan</span>
                    <span class="mobile-data-card-value text-gray-700 font-normal">{{ $log->keterangan ?? '-' }}</span>
                </div>
            </div>
        @empty
            <div class="text-center text-gray-600 py-6 text-sm">Belum ada riwayat mutasi saldo.</div>
        @endforelse
    </div>

    <!-- Desktop Table (>= 768px) -->
    <div class="hidden md:block dash-table-wrapper">
        <table class="table dash-table table-hover w-full">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Tipe</th>
                    <th>Nominal</th>
                    <th>Saldo Akhir</th>
                    <th>Keterangan</th>
                    <th>Petugas</th>
                </tr>
            </thead>
            <tbody>
                @forelse($riwayat_mutasi as $log)
                <tr>
                    <td class="text-xs text-gray-600 font-medium whitespace-nowrap">{{ $log->created_at ? $log->created_at->format('d M Y H:i') : '-' }}</td>
                    <td>
                        @if($log->tipe == 'kredit_penjualan')
                            <span class="dash-badge dash-badge-success">Kredit Penjualan</span>
                        @elseif($log->tipe == 'potong_withdraw')
                            <span class="dash-badge dash-badge-danger">Potong Withdraw</span>
                        @elseif($log->tipe == 'penyesuaian_admin')
                            <span class="dash-badge dash-badge-warning">Penyesuaian Admin</span>
                        @else
                            <span class="dash-badge dash-badge-info">{{ $log->tipe }}</span>
                        @endif
                    </td>
                    <td class="font-bold whitespace-nowrap {{ $log->nominal > 0 ? 'text-emerald-700' : 'text-red-700' }}">
                        {{ $log->nominal > 0 ? '+' : '' }}Rp {{ number_format($log->nominal, 0, ',', '.') }}
                    </td>
                    <td class="font-semibold text-gray-900 whitespace-nowrap">Rp {{ number_format($log->saldo_akhir, 0, ',', '.') }}</td>
                    <td class="text-xs text-gray-700">{{ $log->keterangan ?? '-' }}</td>
                    <td class="text-xs text-gray-600">
                        @if($log->tipe == 'kredit_penjualan')
                            Sistem
                        @else
                            {{ $log->dibuatOleh->name ?? 'Admin' }}
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-gray-600 py-6">Belum ada riwayat mutasi saldo.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.LpLive) return;
    let lastDashHash = null;
    let prevOrderCount = null;
    let prevTicketCount = null;

    window.LpLive.poll({
        id: 'seller_dashboard_live',
        url: @json(route('live.seller.dashboard')),
        intervalMs: 12000,
        maxIntervalMs: 30000,
        pauseWhenModalOpen: true,
        pauseWhenTyping: true,
        onData: function (data) {
            if (!data || lastDashHash === data.hash) return false;
            const isFirst = lastDashHash === null;
            lastDashHash = data.hash;

            if (!isFirst) {
                if (prevOrderCount !== null && data.total_order_sukses > prevOrderCount) {
                    window.LpLive.toast('Ada penjualan baru sukses! Saldo toko: ' + window.LpLive.formatRupiah(data.saldo_toko), 'success');
                } else if (prevTicketCount !== null && data.active_tickets_count > prevTicketCount) {
                    window.LpLive.toast('Ada tiket kendala pelanggan baru yang membutuhkan respon.', 'warning');
                }
            }
            prevOrderCount = data.total_order_sukses;
            prevTicketCount = data.active_tickets_count;
            return !isFirst;
        }
    });
});
</script>
@endpush

@endsection
