@extends('layout')

@section('title', 'Kelola Inventaris & Aset')
@section('use_datatables', true)

@push('styles')
<style>
    .inv-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        background: #f8fafc;
        padding: 6px;
        border-radius: 12px;
        border: 1px solid #e5e7eb;
    }
    .inv-pills .nav-item {
        flex: 1 1 160px;
    }
    .inv-pills .nav-link {
        min-height: 44px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        border-radius: 10px;
        font-weight: 700;
        font-size: 0.875rem;
        color: #4b5563;
        text-align: center;
    }
    .inv-pills .nav-link:hover {
        background: #eef2ff;
        color: #111827;
    }
    .inv-pills .nav-link.active {
        background: #5417d7 !important;
        color: #ffffff !important;
    }
</style>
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

@php
    $activeTab = request()->query('tab', 'tipe');
@endphp

<div class="dash-card">
    <div class="pb-3 mb-3 border-bottom">
        <h1 class="h4 font-weight-bold text-dark mb-1">Kelola Inventaris &amp; Aset Produk</h1>
        <p class="text-muted small mb-0">Atur kategori tipe layanan, paket varian harga, dan stok kredensial produk premium.</p>
    </div>

    <ul class="nav nav-pills inv-pills mb-4" id="inventarisTab" role="tablist">
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'tipe' ? 'active' : '' }}" id="tipe-tab" data-toggle="tab" href="#tipe" role="tab" aria-controls="tipe" aria-selected="{{ $activeTab == 'tipe' ? 'true' : 'false' }}">
                <i class="bi bi-tags-fill" aria-hidden="true"></i> Tipe Layanan
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'varian' ? 'active' : '' }}" id="varian-tab" data-toggle="tab" href="#varian" role="tab" aria-controls="varian" aria-selected="{{ $activeTab == 'varian' ? 'true' : 'false' }}">
                <i class="bi bi-layers-fill" aria-hidden="true"></i> Varian &amp; Paket
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'stok' ? 'active' : '' }}" id="stok-tab" data-toggle="tab" href="#stok" role="tab" aria-controls="stok" aria-selected="{{ $activeTab == 'stok' ? 'true' : 'false' }}">
                <i class="bi bi-box-seam-fill" aria-hidden="true"></i> Stok &amp; File Aset
            </a>
        </li>
    </ul>

    <div class="tab-content" id="inventarisTabContent">

        <!-- ============================================== -->
        <!-- TAB 1: TIPE LAYANAN                            -->
        <!-- ============================================== -->
        <div class="tab-pane fade {{ $activeTab == 'tipe' ? 'show active' : '' }}" id="tipe" role="tabpanel" aria-labelledby="tipe-tab">
            <div class="d-flex justify-content-between align-items-start align-items-sm-center flex-wrap mb-3" style="gap: 10px;">
                <h2 class="h5 font-weight-bold text-dark mb-0">Daftar Tipe Layanan</h2>
                <button type="button" class="btn font-weight-bold text-white w-100 w-sm-auto px-4" style="min-height: 44px; border-radius: 10px; background: #5417d7;" data-toggle="modal" data-target="#addTipeModal">
                    <i class="bi bi-plus-lg mr-1" aria-hidden="true"></i> Tambah Tipe Layanan
                </button>
            </div>

            <!-- Mobile Card List (< 768px) -->
            <div class="d-md-none mobile-card-list">
                @forelse($tipeSemua as $item)
                    <div class="mobile-data-card">
                        <div class="mobile-data-card-head">
                            <div style="min-width: 0;">
                                <div class="font-weight-bold text-dark">{{ $item->nama_tipe }}</div>
                                <small class="text-muted">{{ $item->produk->nama_produk ?? '-' }}</small>
                            </div>
                            <span class="dash-badge {{ $item->status == 'aktif' ? 'dash-badge-success' : 'dash-badge-danger' }} flex-shrink-0">
                                {{ ucfirst($item->status) }}
                            </span>
                        </div>
                        <div class="mobile-data-card-actions">
                            <button type="button" class="btn btn-outline-primary font-weight-bold" style="border-radius: 10px;" data-toggle="modal" data-target="#editTipeModal{{ $item->id_tipe }}">
                                <i class="bi bi-pencil-square" aria-hidden="true"></i> Edit Tipe
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-4">Belum ada data tipe layanan.</div>
                @endforelse
            </div>

            <!-- Desktop Table (>= 768px) -->
            <div class="d-none d-md-block dash-table-wrapper">
                <table class="dash-table" id="table-tipe">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Produk</th>
                            <th>Nama Tipe Layanan</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tipeSemua as $index => $item)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $item->produk->nama_produk ?? '-' }}</td>
                                <td><strong class="text-dark">{{ $item->nama_tipe }}</strong></td>
                                <td>
                                    <span class="dash-badge {{ $item->status == 'aktif' ? 'dash-badge-success' : 'dash-badge-danger' }}">
                                        {{ ucfirst($item->status) }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold" data-toggle="modal" data-target="#editTipeModal{{ $item->id_tipe }}">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i> Edit
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Belum ada data tipe layanan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- TAB 2: VARIAN LAYANAN                          -->
        <!-- ============================================== -->
        <div class="tab-pane fade {{ $activeTab == 'varian' ? 'show active' : '' }}" id="varian" role="tabpanel" aria-labelledby="varian-tab">
            <div class="d-flex justify-content-between align-items-start align-items-sm-center flex-wrap mb-3" style="gap: 10px;">
                <h2 class="h5 font-weight-bold text-dark mb-0">Daftar Varian / Paket</h2>
                <button type="button" class="btn font-weight-bold text-white w-100 w-sm-auto px-4" style="min-height: 44px; border-radius: 10px; background: #5417d7;" data-toggle="modal" data-target="#addVarianModal">
                    <i class="bi bi-plus-lg mr-1" aria-hidden="true"></i> Tambah Varian
                </button>
            </div>

            <!-- Mobile Card List (< 768px) -->
            <div class="d-md-none mobile-card-list">
                @forelse($varianSemua as $item)
                    <div class="mobile-data-card">
                        <div class="mobile-data-card-head">
                            <div style="min-width: 0;">
                                <div class="font-weight-bold text-dark">{{ $item->nama_varian }}</div>
                                <small class="text-muted">{{ $item->tipeLayanan?->produk?->nama_produk ?? '-' }} - {{ $item->tipeLayanan?->nama_tipe ?? '-' }}</small>
                            </div>
                            <span class="dash-badge {{ $item->status == 'aktif' ? 'dash-badge-success' : 'dash-badge-danger' }} flex-shrink-0">
                                {{ ucfirst($item->status) }}
                            </span>
                        </div>
                        <div class="mobile-data-card-row">
                            <span class="mobile-data-card-label">Harga</span>
                            <span class="mobile-data-card-value" style="color: #4312ad;">Rp {{ number_format($item->harga, 0, ',', '.') }}</span>
                        </div>
                        <div class="mobile-data-card-row">
                            <span class="mobile-data-card-label">Durasi</span>
                            <span class="mobile-data-card-value">{{ $item->durasi_hari }} Hari</span>
                        </div>
                        @if($item->deskripsi)
                            <div class="small text-muted">{{ \Illuminate\Support\Str::limit($item->deskripsi, 90) }}</div>
                        @endif
                        <div class="mobile-data-card-actions">
                            <button type="button" class="btn btn-outline-primary font-weight-bold" style="border-radius: 10px;" data-toggle="modal" data-target="#editVarianModal{{ $item->id_varian }}">
                                <i class="bi bi-pencil-square" aria-hidden="true"></i> Edit Varian
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-4">Belum ada data varian layanan.</div>
                @endforelse
            </div>

            <!-- Desktop Table (>= 768px) -->
            <div class="d-none d-md-block dash-table-wrapper">
                <table class="dash-table" id="table-varian">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Layanan / Tipe</th>
                            <th>Nama Varian</th>
                            <th>Durasi (Hari)</th>
                            <th>Harga</th>
                            <th>Deskripsi</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($varianSemua as $index => $item)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $item->tipeLayanan?->produk?->nama_produk ?? '-' }} - {{ $item->tipeLayanan?->nama_tipe ?? '-' }}</td>
                            <td><strong class="text-dark">{{ $item->nama_varian }}</strong></td>
                            <td class="text-nowrap">{{ $item->durasi_hari }} Hari</td>
                            <td class="font-weight-bold text-nowrap">Rp {{ number_format($item->harga, 0, ',', '.') }}</td>
                            <td>{{ $item->deskripsi ?? '-' }}</td>
                            <td>
                                <span class="dash-badge {{ $item->status == 'aktif' ? 'dash-badge-success' : 'dash-badge-danger' }}">
                                    {{ ucfirst($item->status) }}
                                </span>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold" data-toggle="modal" data-target="#editVarianModal{{ $item->id_varian }}">
                                    <i class="bi bi-pencil-square" aria-hidden="true"></i> Edit
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Belum ada data varian layanan.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- TAB 3: STOK AKUN / ASET                        -->
        <!-- ============================================== -->
        <div class="tab-pane fade {{ $activeTab == 'stok' ? 'show active' : '' }}" id="stok" role="tabpanel" aria-labelledby="stok-tab">
            <div class="d-flex justify-content-between align-items-start align-items-sm-center flex-wrap mb-3" style="gap: 10px;">
                <h2 class="h5 font-weight-bold text-dark mb-0">Daftar Stok Aset</h2>
                <div class="d-flex flex-wrap w-100 w-sm-auto" style="gap: 8px;">
                    <button type="button" class="btn btn-outline-primary font-weight-bold flex-grow-1 flex-sm-grow-0 px-3" style="min-height: 44px; border-radius: 10px;" data-toggle="modal" data-target="#bulkStokModal">
                        <i class="bi bi-stack mr-1" aria-hidden="true"></i> Bulk Add Stok
                    </button>
                    <button type="button" class="btn font-weight-bold text-white flex-grow-1 flex-sm-grow-0 px-3" style="min-height: 44px; border-radius: 10px; background: #5417d7;" data-toggle="modal" data-target="#addStokModal">
                        <i class="bi bi-plus-lg mr-1" aria-hidden="true"></i> Tambah Stok
                    </button>
                </div>
            </div>

            <!-- Mobile Card List (< 768px) -->
            <div class="d-md-none mobile-card-list">
                @forelse($stok as $item)
                    <div class="mobile-data-card">
                        <div class="mobile-data-card-head">
                            <div style="min-width: 0;">
                                <div class="font-weight-bold text-dark small" style="word-break: break-word;">
                                    {{ $item->varianLayanan?->tipeLayanan?->produk?->nama_produk ?? '-' }} - {{ $item->varianLayanan?->tipeLayanan?->nama_tipe ?? '-' }} ({{ $item->varianLayanan?->nama_varian ?? '-' }})
                                </div>
                                <code class="small" style="word-break: break-all; color: #4312ad;">{{ $item->email_username }}</code>
                            </div>
                            <div class="flex-shrink-0">
                                @if($item->status->value == 'tersedia')
                                    <span class="dash-badge dash-badge-success">Tersedia</span>
                                @elseif($item->status->value == 'reserved')
                                    <span class="dash-badge dash-badge-warning">Reserved</span>
                                @else
                                    <span class="dash-badge" style="background: #f1f5f9; color: #475569;">Terjual</span>
                                @endif
                            </div>
                        </div>

                        @if($item->catatan)
                            <div class="small text-muted" style="word-break: break-word;">{{ $item->catatan }}</div>
                        @endif

                        <div class="mobile-data-card-actions">
                            <button type="button" class="btn btn-outline-primary font-weight-bold" style="border-radius: 10px;" onclick="viewCredentials({{ $item->id_stok }})">
                                <i class="bi bi-eye" aria-hidden="true"></i> Detail
                            </button>
                            @if($item->status === \App\Enums\StokStatus::TERSEDIA)
                            <form action="{{ route('premium.stok.destroy', $item->id_stok) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus stok ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger font-weight-bold" style="border-radius: 10px;">
                                    <i class="bi bi-trash" aria-hidden="true"></i> Hapus
                                </button>
                            </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-4">Belum ada data stok aset premium.</div>
                @endforelse
            </div>

            <!-- Desktop Table (>= 768px) -->
            <div class="d-none d-md-block dash-table-wrapper">
                <table class="dash-table" id="table-stok">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Paket Layanan</th>
                            <th>Identitas / Kredensial Utama</th>
                            <th>Kredensial Sekunder</th>
                            <th>Catatan Tambahan</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($stok as $index => $item)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $item->varianLayanan?->tipeLayanan?->produk?->nama_produk ?? '-' }} - {{ $item->varianLayanan?->tipeLayanan?->nama_tipe ?? '-' }} ({{ $item->varianLayanan?->nama_varian ?? '-' }})</td>
                            <td><code>{{ $item->email_username }}</code></td>
                            <td>
                                <span class="badge badge-light border text-dark">••••••••</span>
                            </td>
                            <td>{{ $item->catatan ?? '-' }}</td>
                            <td>
                                @if($item->status->value == 'tersedia')
                                    <span class="dash-badge dash-badge-success">Tersedia</span>
                                @elseif($item->status->value == 'reserved')
                                    <span class="dash-badge dash-badge-warning">Reserved</span>
                                @else
                                    <span class="dash-badge" style="background: #f1f5f9; color: #475569;">Terjual</span>
                                @endif
                            </td>
                            <td class="text-center text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold mr-1" onclick="viewCredentials({{ $item->id_stok }})">
                                    <i class="bi bi-eye" aria-hidden="true"></i> Detail
                                </button>
                                @if($item->status === \App\Enums\StokStatus::TERSEDIA)
                                <form action="{{ route('premium.stok.destroy', $item->id_stok) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus stok ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger font-weight-bold">
                                        <i class="bi bi-trash" aria-hidden="true"></i> Hapus
                                    </button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Belum ada data stok aset premium.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<!-- ======================================================= -->
<!-- BAGIAN MODAL GLOBAL (EDIT, TAMBAH & DETAIL DATA)        -->
<!-- ======================================================= -->

<!-- Edit Modal Tipe (Moved outside tbody for valid HTML & mobile access) -->
@foreach($tipeSemua as $item)
<div class="modal fade" id="editTipeModal{{ $item->id_tipe }}" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px;">
            <form action="{{ route('premium.tipe.update', $item->id_tipe) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Edit Tipe Layanan</h5>
                    <button type="button" class="close tap-target" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold small">Pilih Produk</label>
                        <select class="dash-select" name="id_produk" style="min-height: 44px;" required>
                            @foreach($produk as $p)
                                <option value="{{ $p->id_produk }}" {{ $p->id_produk == $item->id_produk ? 'selected' : '' }}>
                                    {{ $p->nama_produk }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Nama Tipe Layanan</label>
                        <input type="text" class="form-control" name="nama_tipe" value="{{ $item->nama_tipe }}" style="min-height: 44px;" required>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold small">Status</label>
                        <select class="dash-select" name="status" style="min-height: 44px;">
                            <option value="aktif" {{ $item->status == 'aktif' ? 'selected' : '' }}>Aktif</option>
                            <option value="nonaktif" {{ $item->status == 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary font-weight-bold" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn font-weight-bold text-white" style="background: #5417d7;">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

<!-- Edit Modal Varian -->
@foreach($varianSemua as $item)
<div class="modal fade" id="editVarianModal{{ $item->id_varian }}" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content" style="border-radius: 16px;">
            <form action="{{ route('premium.varian.update', $item->id_varian) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Edit Varian Layanan</h5>
                    <button type="button" class="close tap-target" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold small">Pilih Tipe Layanan</label>
                        <select class="dash-select" name="id_tipe" style="min-height: 44px;" required>
                            @foreach($tipeAktif as $t)
                            <option value="{{ $t->id_tipe }}" {{ $t->id_tipe == $item->id_tipe ? 'selected' : '' }}>{{ $t->produk->nama_produk ?? '-' }} - {{ $t->nama_tipe }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Nama Varian</label>
                        <input type="text" class="form-control" name="nama_varian" value="{{ $item->nama_varian }}" style="min-height: 44px;" required>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Durasi (Hari)</label>
                        <input type="number" class="form-control" name="durasi_hari" value="{{ $item->durasi_hari }}" min="1" style="min-height: 44px;" required>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Harga (IDR)</label>
                        <input type="number" class="form-control" name="harga" value="{{ $item->harga }}" min="0" style="min-height: 44px;" required>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Deskripsi (Opsional)</label>
                        <textarea class="form-control" name="deskripsi" rows="3">{{ $item->deskripsi }}</textarea>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold small">Status</label>
                        <select class="dash-select" name="status" style="min-height: 44px;">
                            <option value="aktif" {{ $item->status == 'aktif' ? 'selected' : '' }}>Aktif</option>
                            <option value="nonaktif" {{ $item->status == 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary font-weight-bold" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn font-weight-bold text-white" style="background: #5417d7;">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

<!-- Modal Tambah Tipe -->
<div class="modal fade" id="addTipeModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px;">
            <form action="{{ route('premium.tipe.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Tambah Kategori / Tipe Layanan</h5>
                    <button type="button" class="close tap-target" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold small">Pilih Produk Induk</label>
                        <select class="dash-select" name="id_produk" style="min-height: 44px;" required>
                            <option value="">-- Pilih Produk --</option>
                            @foreach($produk as $p)
                                <option value="{{ $p->id_produk }}">{{ $p->nama_produk }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Nama Tipe / Kategori</label>
                        <input type="text" class="form-control" name="nama_tipe" placeholder="Contoh: Private, Sharing, ZIP Download" style="min-height: 44px;" required>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold small">Status</label>
                        <select class="dash-select" name="status" style="min-height: 44px;">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary font-weight-bold" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn font-weight-bold text-white" style="background: #5417d7;">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah Varian -->
<div class="modal fade" id="addVarianModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content" style="border-radius: 16px;">
            <form action="{{ route('premium.varian.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Tambah Varian / Paket</h5>
                    <button type="button" class="close tap-target" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold small">Pilih Tipe Layanan</label>
                        <select class="dash-select" name="id_tipe" style="min-height: 44px;" required>
                            <option value="">-- Pilih Tipe Layanan --</option>
                            @foreach($tipeAktif as $t)
                            <option value="{{ $t->id_tipe }}">{{ $t->produk->nama_produk ?? '-' }} - {{ $t->nama_tipe }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Nama Varian (Paket)</label>
                        <input type="text" class="form-control" name="nama_varian" placeholder="Contoh: 1 Bulan, Lifetime, Edisi Deluxe" style="min-height: 44px;" required>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Durasi Aktif (Hari)</label>
                        <input type="number" class="form-control" name="durasi_hari" placeholder="Contoh: 30, 9999 (untuk lifetime)" min="1" style="min-height: 44px;" required>
                        <small class="form-text text-muted">Untuk produk non-berlangganan seperti ZIP, isi dengan angka besar seperti 9999 atau 1.</small>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Harga (IDR)</label>
                        <input type="number" class="form-control" name="harga" placeholder="Contoh: 35000" min="0" style="min-height: 44px;" required>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Deskripsi Tambahan (Opsional)</label>
                        <textarea class="form-control" name="deskripsi" rows="3" placeholder="Informasi singkat paket ini..."></textarea>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold small">Status</label>
                        <select class="dash-select" name="status" style="min-height: 44px;">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary font-weight-bold" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn font-weight-bold text-white" style="background: #5417d7;">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah Stok -->
<div class="modal fade" id="addStokModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content" style="border-radius: 16px;">
            <form action="{{ route('premium.stok.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Tambah Stok Aset / Akun</h5>
                    <button type="button" class="close tap-target" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold small">Pilih Varian Paket</label>
                        <select class="dash-select" name="id_varian" style="min-height: 44px;" required>
                            <option value="">-- Pilih Paket Varian --</option>
                            @foreach($varianAktif as $v)
                            <option value="{{ $v->id_varian }}">{{ $v->tipeLayanan?->produk?->nama_produk ?? '-' }} - {{ $v->tipeLayanan?->nama_tipe ?? '-' }} ({{ $v->nama_varian }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Identitas Utama (Email / Username / Link ZIP)</label>
                        <input type="text" class="form-control" name="email_username" placeholder="Masukkan username, email, atau link file" style="min-height: 44px;" required>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Kredensial Sekunder (Password / PIN / Password ZIP)</label>
                        <input type="text" class="form-control" name="password" placeholder="Masukkan password (atau strip '-' jika tidak ada)" style="min-height: 44px;" required>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold small">Catatan (Opsional)</label>
                        <textarea class="form-control" name="catatan" rows="3" placeholder="Instruksi tambahan untuk pembeli..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary font-weight-bold" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn font-weight-bold text-white" style="background: #5417d7;">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bulk Add Modal Stok -->
<div class="modal fade" id="bulkStokModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content" style="border-radius: 16px;">
            <form action="{{ route('premium.stok.bulk_store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Bulk Upload Stok Aset</h5>
                    <button type="button" class="close tap-target" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold small">Pilih Varian Paket</label>
                        <select class="dash-select" name="id_varian" style="min-height: 44px;" required>
                            <option value="">-- Pilih Paket Varian --</option>
                            @foreach($varianAktif as $v)
                            <option value="{{ $v->id_varian }}">{{ $v->tipeLayanan?->produk?->nama_produk ?? '-' }} - {{ $v->tipeLayanan?->nama_tipe ?? '-' }} ({{ $v->nama_varian }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold small">Data Kredensial (Pemisah vertikal <code>|</code>)</label>
                        <textarea class="form-control" name="bulk_data" rows="7" placeholder="Format: identitas1|kredensial2|catatan (Opsional)&#10;Contoh:&#10;user1@mail.com|pass123|Catatan slot 1&#10;user2@mail.com|pass456|Catatan slot 2" required></textarea>
                        <small class="form-text text-muted">Gunakan satu baris untuk setiap aset/stok.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary font-weight-bold" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn font-weight-bold text-white" style="background: #5417d7;">Simpan Bulk</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detail Decrypt Stok -->
<div class="modal fade" id="detailStokModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px;">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold">Detail Kredensial Stok Aset</h5>
                <button type="button" class="close tap-target" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="font-weight-bold small">Identitas Utama</label>
                    <input type="text" class="form-control" id="detail-email" style="min-height: 44px;" readonly>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold small">Kredensial Sekunder (Decrypted On-Demand)</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="detail-password" style="min-height: 44px;" readonly>
                        <div class="input-group-append">
                            <button class="btn btn-outline-primary font-weight-bold" type="button" onclick="copyToClipboard('detail-password')">Salin</button>
                        </div>
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label class="font-weight-bold small">Catatan Tambahan</label>
                    <textarea class="form-control" id="detail-catatan" rows="3" readonly></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary font-weight-bold" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    function viewCredentials(id) {
        const runFn = window.LpGuard ? window.LpGuard.runLocked : function (_, __, fn) { return fn(); };
        runFn('admin_stok_decrypt_' + id, {}, async function () {
            const response = await fetch("{{ url('premium/stok/detail') }}/" + id, { headers: { 'Accept': 'application/json' } });
            const data = await response.json();
            document.getElementById('detail-email').value = data.email_username;
            document.getElementById('detail-password').value = data.password;
            document.getElementById('detail-catatan').value = data.catatan ? data.catatan : '-';
            if (typeof jQuery !== 'undefined') {
                jQuery('#detailStokModal').modal('show');
            }
        }).catch(() => {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ title: 'Error', text: 'Gagal memuat detail stok.', icon: 'error' });
            }
        });
    }

    // Live polling perubahan status stok (Tersedia -> Reserved -> Terjual) tanpa refresh
    document.addEventListener('DOMContentLoaded', function () {
        if (!window.LpLive) return;
        let lastInvHash = null;
        window.LpLive.poll({
            id: 'inventaris_stok_live',
            url: @json(route('live.inventaris')),
            intervalMs: 12000,
            maxIntervalMs: 30000,
            pauseWhenModalOpen: true,
            pauseWhenTyping: true,
            onData: function (data) {
                if (!data || lastInvHash === data.hash) return false;
                const isFirst = lastInvHash === null;
                lastInvHash = data.hash;
                if (!isFirst) {
                    window.LpLive.toast('Status stok inventaris baru saja berubah karena transaksi pembeli.', 'info');
                }
                return !isFirst;
            }
        });
    });

    function copyToClipboard(id) {
        const copyText = document.getElementById(id);
        if (!copyText) return;
        copyText.select();
        copyText.setSelectionRange(0, 99999);

        const done = () => {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: "top-end",
                    showConfirmButton: false,
                    timer: 1500,
                    icon: "success",
                    title: "Berhasil menyalin password!"
                });
            }
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(copyText.value).then(done).catch(() => {
                document.execCommand('copy');
                done();
            });
        } else {
            document.execCommand('copy');
            done();
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (window.jQuery && jQuery.fn.DataTable) {
            ['#table-tipe', '#table-varian', '#table-stok'].forEach(function(sel) {
                var tbl = jQuery(sel);
                if (tbl.length && tbl.find('tbody tr td[colspan]').length === 0) {
                    tbl.DataTable();
                }
            });
        }
    });
</script>

@endsection
