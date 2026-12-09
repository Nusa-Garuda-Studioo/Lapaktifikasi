@extends('layout')

@section('title', 'Histori Mutasi Saldo: ' . $toko->nama_toko)

@section('content')

<div class="dash-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap pb-3 mb-4 border-bottom" style="gap: 12px;">
        <div>
            <h1 class="h5 font-weight-bold text-dark mb-0">Semua Riwayat Mutasi Saldo</h1>
            <small class="text-muted">Catatan seluruh kredit penjualan, penarikan, dan penyesuaian saldo toko.</small>
        </div>
        <a href="{{ url('seller/dashboard') }}" class="btn btn-outline-secondary font-weight-bold" style="min-height: 44px; border-radius: 10px; display: inline-flex; align-items: center; gap: 6px;">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Dashboard
        </a>
    </div>

    <!-- Desktop Table (>= 768px) -->
    <div class="d-none d-md-block dash-table-wrapper">
        <table class="dash-table" id="table-1">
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
                @forelse($mutasi as $log)
                <tr>
                    <td class="text-nowrap">{{ $log->created_at ? $log->created_at->format('d M Y H:i') : '-' }}</td>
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
                    <td class="text-nowrap">
                        <span class="font-weight-bold" style="color: {{ $log->nominal > 0 ? '#15803d' : '#b91c1c' }};">
                            {{ $log->nominal > 0 ? '+' : '' }}Rp {{ number_format($log->nominal, 0, ',', '.') }}
                        </span>
                    </td>
                    <td class="font-weight-bold text-dark text-nowrap">Rp {{ number_format($log->saldo_akhir, 0, ',', '.') }}</td>
                    <td>{{ $log->keterangan ?? '-' }}</td>
                    <td>
                        @if($log->tipe == 'kredit_penjualan')
                            <small class="text-muted">Sistem</small>
                        @else
                            <small class="text-muted">{{ $log->dibuatOleh->name ?? 'Admin' }}</small>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">Belum ada riwayat mutasi saldo.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Mobile Card List (< 768px) -->
    <div class="d-md-none mobile-card-list">
        @forelse($mutasi as $log)
        <div class="mobile-data-card">
            <div class="mobile-data-card-head">
                <small class="text-muted font-weight-bold">{{ $log->created_at ? $log->created_at->format('d M Y H:i') : '-' }}</small>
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
            <div class="mobile-data-card-row">
                <span class="mobile-data-card-label">Nominal</span>
                <span class="mobile-data-card-value" style="color: {{ $log->nominal > 0 ? '#15803d' : '#b91c1c' }}; font-size: 0.95rem;">
                    {{ $log->nominal > 0 ? '+' : '' }}Rp {{ number_format($log->nominal, 0, ',', '.') }}
                </span>
            </div>
            <div class="mobile-data-card-row">
                <span class="mobile-data-card-label">Saldo Akhir</span>
                <span class="mobile-data-card-value">Rp {{ number_format($log->saldo_akhir, 0, ',', '.') }}</span>
            </div>
            <div class="mobile-data-card-row">
                <span class="mobile-data-card-label">Petugas</span>
                <span class="mobile-data-card-value font-weight-normal text-muted">{{ $log->tipe == 'kredit_penjualan' ? 'Sistem' : ($log->dibuatOleh->name ?? 'Admin') }}</span>
            </div>
            <div class="pt-2 border-top text-muted small">
                <i class="bi bi-info-circle mr-1" aria-hidden="true"></i> {{ $log->keterangan ?? '-' }}
            </div>
        </div>
        @empty
        <div class="text-center text-muted py-4">Belum ada riwayat mutasi saldo.</div>
        @endforelse
    </div>
</div>

@endsection
