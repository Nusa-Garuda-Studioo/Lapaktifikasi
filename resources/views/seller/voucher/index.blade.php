@extends('layout')

@section('title', 'Voucher Toko Saya')

@section('content')
<div>
    <div class="d-flex justify-content-between align-items-start align-items-sm-center flex-wrap mb-4" style="gap: 12px;">
        <div>
            <h1 class="h3 font-weight-bold mb-1 text-dark">Voucher Toko ({{ $toko->nama_toko }})</h1>
            <p class="text-muted small mb-0">Kelola kode diskon khusus untuk produk-produk di toko Anda.</p>
        </div>
        <a href="{{ route('seller.voucher.create') }}" class="btn font-weight-bold text-white w-100 w-sm-auto px-4" style="min-height: 44px; border-radius: 10px; background: #5417d7; display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Buat Voucher Toko
        </a>
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Tutup">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    @endif

    <div class="dash-card">
        <form method="GET" action="{{ route('seller.voucher.index') }}" class="mb-4">
            <div class="d-flex" style="max-width: 420px; gap: 8px;">
                <label for="voucher_search" class="sr-only">Cari kode voucher</label>
                <input id="voucher_search" type="text" name="search" class="form-control" placeholder="Cari kode voucher..." value="{{ request('search') }}" style="min-height: 44px; border-radius: 10px;">
                <button class="btn btn-outline-secondary font-weight-bold flex-shrink-0" type="submit" aria-label="Cari Voucher" style="min-height: 44px; min-width: 44px; border-radius: 10px;">
                    <i class="bi bi-search" aria-hidden="true"></i>
                </button>
            </div>
        </form>

        <!-- Desktop Table (>= 768px) -->
        <div class="d-none d-md-block dash-table-wrapper">
            <table class="dash-table mb-0">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Diskon</th>
                        <th>Min. Transaksi</th>
                        <th>Maks. Potongan</th>
                        <th>Kuota</th>
                        <th>Masa Berlaku</th>
                        <th>Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($vouchers as $v)
                    <tr>
                        <td><strong style="font-family: ui-monospace, monospace; font-size: 1rem; color: #4312ad;">{{ $v->kode }}</strong></td>
                        <td>
                            <span class="dash-badge dash-badge-info">{{ strtoupper($v->tipe_diskon) }}</span>
                            <span class="font-weight-bold ml-1 text-dark">
                                {{ $v->tipe_diskon === 'persen' ? (float)$v->nilai_diskon . '%' : 'Rp ' . number_format((float)$v->nilai_diskon, 0, ',', '.') }}
                            </span>
                        </td>
                        <td class="text-nowrap">Rp {{ number_format((float)$v->minimal_transaksi, 0, ',', '.') }}</td>
                        <td class="text-nowrap">{{ $v->maksimal_potongan ? 'Rp ' . number_format((float)$v->maksimal_potongan, 0, ',', '.') : '-' }}</td>
                        <td class="text-nowrap">
                            <strong class="text-dark">{{ $v->kuota_terpakai }}</strong> /
                            {{ $v->kuota_total !== null ? $v->kuota_total : 'Tanpa Batas' }}
                        </td>
                        <td class="small text-nowrap">
                            {{ $v->berlaku_dari ? $v->berlaku_dari->format('d/m/Y') : 'Sekarang' }} -
                            {{ $v->berlaku_sampai ? $v->berlaku_sampai->format('d/m/Y') : 'Selamanya' }}
                        </td>
                        <td>
                            @if($v->is_active)
                                <span class="dash-badge dash-badge-success">Aktif</span>
                            @else
                                <span class="dash-badge" style="background: #f1f5f9; color: #475569;">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="d-inline-flex align-items-center" style="gap: 6px;">
                                <a href="{{ route('seller.voucher.edit', $v->id_voucher) }}" class="btn btn-sm btn-outline-primary font-weight-bold" title="Edit Voucher" aria-label="Edit Voucher {{ $v->kode }}">
                                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                </a>
                                <form action="{{ route('seller.voucher.toggle_status', $v->id_voucher) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-sm {{ $v->is_active ? 'btn-outline-danger' : 'btn-outline-success' }} font-weight-bold" title="{{ $v->is_active ? 'Nonaktifkan' : 'Aktifkan' }}" aria-label="{{ $v->is_active ? 'Nonaktifkan' : 'Aktifkan' }} Voucher {{ $v->kode }}">
                                        <i class="bi {{ $v->is_active ? 'bi-power' : 'bi-check-circle' }}" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">Belum ada voucher toko yang dibuat.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Card List (< 768px) -->
        <div class="d-md-none mobile-card-list">
            @forelse($vouchers as $v)
            <div class="mobile-data-card">
                <div class="mobile-data-card-head">
                    <strong style="font-family: ui-monospace, monospace; font-size: 1.05rem; color: #4312ad; word-break: break-all;">{{ $v->kode }}</strong>
                    @if($v->is_active)
                        <span class="dash-badge dash-badge-success">Aktif</span>
                    @else
                        <span class="dash-badge" style="background: #f1f5f9; color: #475569;">Nonaktif</span>
                    @endif
                </div>

                <div class="mobile-data-card-row">
                    <span class="mobile-data-card-label">Diskon</span>
                    <span class="mobile-data-card-value">
                        {{ $v->tipe_diskon === 'persen' ? (float)$v->nilai_diskon . '%' : 'Rp ' . number_format((float)$v->nilai_diskon, 0, ',', '.') }}
                        <span class="text-muted font-weight-normal">({{ strtoupper($v->tipe_diskon) }})</span>
                    </span>
                </div>

                <div class="mobile-data-card-row">
                    <span class="mobile-data-card-label">Min. Transaksi</span>
                    <span class="mobile-data-card-value">Rp {{ number_format((float)$v->minimal_transaksi, 0, ',', '.') }}</span>
                </div>

                <div class="mobile-data-card-row">
                    <span class="mobile-data-card-label">Kuota / Berlaku</span>
                    <span class="mobile-data-card-value">
                        {{ $v->kuota_terpakai }}/{{ $v->kuota_total ?? '∞' }} &middot; {{ $v->berlaku_sampai ? $v->berlaku_sampai->format('d/m/Y') : 'Selamanya' }}
                    </span>
                </div>

                <div class="mobile-data-card-actions">
                    <a href="{{ route('seller.voucher.edit', $v->id_voucher) }}" class="btn btn-outline-primary font-weight-bold" style="border-radius: 10px;" aria-label="Edit Voucher {{ $v->kode }}">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i> Edit
                    </a>
                    <form action="{{ route('seller.voucher.toggle_status', $v->id_voucher) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn {{ $v->is_active ? 'btn-outline-danger' : 'btn-outline-success' }} font-weight-bold" style="border-radius: 10px;" aria-label="{{ $v->is_active ? 'Nonaktifkan' : 'Aktifkan' }} Voucher {{ $v->kode }}">
                            <i class="bi {{ $v->is_active ? 'bi-power' : 'bi-check-circle' }}" aria-hidden="true"></i> {{ $v->is_active ? 'Matikan' : 'Aktifkan' }}
                        </button>
                    </form>
                </div>
            </div>
            @empty
            <div class="text-center py-4 text-muted">Belum ada voucher toko yang dibuat.</div>
            @endforelse
        </div>

        <div class="mt-3">
            {{ $vouchers->links() }}
        </div>
    </div>
</div>
@endsection
