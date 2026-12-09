@extends('layout')

@section('title', 'Menu Produk Digital')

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
            Swal.fire({ title: "Informasi", text: @json($error), icon: "info" });
        }
    });
</script>
@endif

<div class="dash-card">
    <div class="d-flex justify-content-between align-items-start align-items-sm-center flex-wrap pb-3 mb-3 border-bottom" style="gap: 12px;">
        <div>
            <h1 class="h4 font-weight-bold text-dark mb-1">Menu Produk Digital</h1>
            <p class="text-muted small mb-0">Kelola produk file digital, source code, template, atau e-book toko Anda.</p>
        </div>
        @if(Auth::user()->role_id == 3)
            <a href="{{ route('menu_produk_digital.create') }}" class="btn font-weight-bold text-white w-100 w-sm-auto px-4" style="min-height: 44px; border-radius: 10px; background: #5417d7; display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
                <i class="bi bi-plus-circle-fill" aria-hidden="true"></i> Tambah Produk Digital
            </a>
        @endif
    </div>

    @if(Auth::user()->role_id == 3 && $semuaProduk->isEmpty())
    <div class="p-3 rounded mb-4 d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between" style="background: #f3eeff; border: 1px solid #ddd6fe; color: #312e81; gap: 12px;">
        <div class="small">
            <i class="bi bi-lightbulb-fill mr-1" style="color: #5417d7;" aria-hidden="true"></i>
            <strong>Tips:</strong> Tambah produk (contoh: <em>Source Code Aplikasi, E-Book</em>), lalu atur
            <a href="{{ route('digital.inventaris.index', ['tab' => 'tipe']) }}" class="font-weight-bold" style="color: #4312ad; text-decoration: underline;">Tipe Layanan</a> &amp; file digital.
        </div>
        <a href="{{ route('menu_produk_digital.create') }}" class="btn btn-sm font-weight-bold text-white flex-shrink-0" style="min-height: 40px; border-radius: 8px; background: #5417d7; display: inline-flex; align-items: center; gap: 6px;">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Produk
        </a>
    </div>
    @endif

    <!-- Mobile Card List (< 768px) -->
    <div class="d-md-none mobile-card-list">
        @forelse($semuaProduk as $item)
            <div class="mobile-data-card">
                <div class="mobile-data-card-head">
                    <div class="d-flex align-items-center" style="gap: 10px; min-width: 0;">
                        @if($item->gambar)
                            <img src="{{ \App\Support\MediaUrl::optimized('assets/img/produk_premium/' . $item->gambar) }}"
                                alt="{{ $item->nama_produk }}" class="rounded border flex-shrink-0" style="width: 44px; height: 44px; object-fit: cover;" loading="lazy">
                        @endif
                        <div style="min-width: 0;">
                            <div class="font-weight-bold text-dark" style="word-break: break-word;">{{ $item->nama_produk }}</div>
                            @if(Auth::user()->role_id == 1)
                                <small class="text-muted">{{ $item->toko ? $item->toko->nama_toko : 'Tanpa Toko' }}</small>
                            @endif
                        </div>
                    </div>
                    <span class="dash-badge {{ $item->status == 'aktif' ? 'dash-badge-success' : 'dash-badge-danger' }} flex-shrink-0">
                        {{ $item->status == 'aktif' ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>

                @if($item->deskripsi)
                    <div class="small text-muted" style="line-height: 1.45; word-break: break-word;">
                        {{ \Illuminate\Support\Str::limit($item->deskripsi, 100) }}
                    </div>
                @endif

                <div class="mobile-data-card-row">
                    <span class="mobile-data-card-label">Diperbarui</span>
                    <span class="mobile-data-card-value font-weight-normal text-muted">{{ $item->updated_at->format('d/m/Y H:i') }}</span>
                </div>

                @if(Auth::user()->role_id == 3)
                <div class="mobile-data-card-actions">
                    <a href="{{ route('menu_produk_digital.edit', $item->id_produk) }}" class="btn btn-outline-primary font-weight-bold" style="border-radius: 10px;">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i> Update
                    </a>
                    <form action="{{ route('menu_produk_digital.destroy', $item->id_produk) }}" method="post">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger font-weight-bold" style="border-radius: 10px;"
                            onclick="return confirm('Hapus produk {{ json_encode($item->nama_produk) }}?')">
                            <i class="bi bi-trash-fill" aria-hidden="true"></i> Hapus
                        </button>
                    </form>
                </div>
                @endif
            </div>
        @empty
            <div class="text-center text-muted py-5">
                <i class="bi bi-box-seam d-block mb-2" style="font-size: 2rem;" aria-hidden="true"></i>
                Belum ada produk digital.
                @if(Auth::user()->role_id == 3)
                    <div class="mt-2">
                        <a href="{{ route('menu_produk_digital.create') }}" class="font-weight-bold" style="color: #5417d7;">Tambah produk digital pertama Anda</a>
                    </div>
                @endif
            </div>
        @endforelse
    </div>

    <!-- Desktop Table (>= 768px) -->
    <div class="d-none d-md-block dash-table-wrapper">
        <table class="dash-table" id="table-1">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Produk</th>
                    <th>Deskripsi</th>
                    @if(Auth::user()->role_id == 1)
                        <th>Nama Toko</th>
                    @endif
                    <th>Status</th>
                    <th>Tanggal Buat</th>
                    <th>Tanggal Ubah</th>
                    @if(Auth::user()->role_id == 3)
                        <th class="text-center">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @php $no = 1; @endphp
                @forelse($semuaProduk as $item)
                <tr>
                    <td>{{ $no++ }}</td>
                    <td>
                        <div class="d-flex align-items-center" style="gap: 10px;">
                            @if($item->gambar)
                                <img src="{{ \App\Support\MediaUrl::optimized('assets/img/produk_premium/' . $item->gambar) }}"
                                    alt="{{ $item->nama_produk }}" class="rounded border flex-shrink-0" style="width: 38px; height: 38px; object-fit: cover;" loading="lazy">
                            @endif
                            <strong class="text-dark">{{ $item->nama_produk }}</strong>
                        </div>
                    </td>
                    <td style="max-width: 240px;">{{ $item->deskripsi ?? '-' }}</td>

                    @if(Auth::user()->role_id == 1)
                        <td>{{ $item->toko ? $item->toko->nama_toko : 'Tanpa Toko' }}</td>
                    @endif

                    <td>
                        <span class="dash-badge {{ $item->status == 'aktif' ? 'dash-badge-success' : 'dash-badge-danger' }}">
                            {{ $item->status == 'aktif' ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td class="text-nowrap small text-muted">{{ $item->created_at->format('d-m-Y H:i') }}</td>
                    <td class="text-nowrap small text-muted">{{ $item->updated_at->format('d-m-Y H:i') }}</td>

                    @if(Auth::user()->role_id == 3)
                    <td class="text-center text-nowrap">
                        <a href="{{ route('menu_produk_digital.edit', $item->id_produk) }}"
                            class="btn btn-sm btn-outline-primary font-weight-bold mr-1">
                            <i class="bi bi-pencil-square" aria-hidden="true"></i> Update
                        </a>
                        <form action="{{ route('menu_produk_digital.destroy', $item->id_produk) }}" method="post" class="d-inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger font-weight-bold"
                                onclick="return confirm('Hapus produk {{ json_encode($item->nama_produk) }}?')">
                                <i class="bi bi-trash-fill" aria-hidden="true"></i> Hapus
                            </button>
                        </form>
                    </td>
                    @endif
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center text-muted py-5">
                        <i class="bi bi-box-seam d-block mb-2" style="font-size: 2rem;" aria-hidden="true"></i>
                        Belum ada produk digital.
                        @if(Auth::user()->role_id == 3)
                            <a href="{{ route('menu_produk_digital.create') }}" class="font-weight-bold" style="color: #5417d7;">Tambah produk pertama Anda</a>
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
