@extends('layout')

@section('title', 'Produk Terjual')

@section('content')

<div class="dash-card">
    <div class="pb-3 mb-4 border-bottom">
        <h1 class="h4 font-weight-bold text-dark mb-1">Produk Terjual</h1>
        <p class="text-muted small mb-0">Ringkasan total unit terjual untuk setiap produk di toko Anda.</p>
    </div>

    <!-- Mobile Card List (< 768px) -->
    <div class="d-md-none mobile-card-list">
        @forelse($produk as $item)
            <div class="mobile-data-card">
                <div class="mobile-data-card-head">
                    <strong class="text-dark" style="word-break: break-word;">{{ $item->nama_produk }}</strong>
                    <span class="dash-badge dash-badge-success flex-shrink-0">
                        {{ (int) $item->produk_terjual_sum_jumlah_terjual }} Terjual
                    </span>
                </div>
                <div class="small text-muted" style="word-break: break-word;">
                    {{ $item->deskripsi ?: '-' }}
                </div>
            </div>
        @empty
            <div class="text-center text-muted py-4">Belum ada data produk terjual.</div>
        @endforelse
    </div>

    <!-- Desktop Table (>= 768px) -->
    <div class="d-none d-md-block dash-table-wrapper">
        <table class="dash-table" id="table-1">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Produk</th>
                    <th>Deskripsi Produk</th>
                    <th class="text-right">Terjual</th>
                </tr>
            </thead>
            <tbody>
                @php $no = 1; @endphp
                @forelse ($produk as $item)
                <tr>
                    <td>{{ $no++ }}</td>
                    <td><strong class="text-dark">{{ $item->nama_produk }}</strong></td>
                    <td>{{ $item->deskripsi ?: '-' }}</td>
                    <td class="text-right">
                        <span class="dash-badge dash-badge-success">{{ (int) $item->produk_terjual_sum_jumlah_terjual }} Unit</span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="text-center text-muted py-4">Belum ada data produk terjual.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
