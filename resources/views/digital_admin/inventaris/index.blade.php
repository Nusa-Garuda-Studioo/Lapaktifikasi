@extends('layout')

@section('title', 'Kelola Inventaris & Aset Digital')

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
        flex: 1 1 180px;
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

@if($error = Session::get('error'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ title: "Gagal", text: @json($error), icon: "error" });
        }
    });
</script>
@endif

@php
    $activeTab = request()->query('tab', 'tipe');
@endphp

<div class="dash-card">
    <div class="pb-3 mb-3 border-bottom">
        <h1 class="h4 font-weight-bold text-dark mb-1">Kelola Inventaris &amp; Aset Produk Digital</h1>
        <p class="text-muted small mb-0">Atur kategori tipe layanan dan unggah file digital yang akan diunduh pembeli.</p>
    </div>

    <ul class="nav nav-pills inv-pills mb-4" id="inventarisTab" role="tablist">
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'tipe' ? 'active' : '' }}" id="tipe-tab" data-toggle="tab" href="#tipe" role="tab" aria-controls="tipe" aria-selected="{{ $activeTab == 'tipe' ? 'true' : 'false' }}">
                <i class="bi bi-tags-fill" aria-hidden="true"></i> Kategori / Tipe Layanan
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'varian' ? 'active' : '' }}" id="varian-tab" data-toggle="tab" href="#varian" role="tab" aria-controls="varian" aria-selected="{{ $activeTab == 'varian' ? 'true' : 'false' }}">
                <i class="bi bi-file-earmark-zip-fill" aria-hidden="true"></i> Varian &amp; File Digital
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
                <h2 class="h5 font-weight-bold text-dark mb-0">Daftar Varian / Paket Digital</h2>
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
                            <span class="mobile-data-card-label">File Digital</span>
                            <span class="mobile-data-card-value">
                                @if($item->file_path)
                                    <span class="dash-badge dash-badge-info"><i class="bi bi-file-earmark" aria-hidden="true"></i> {{ \Illuminate\Support\Str::limit($item->file_path, 20) }}</span>
                                @else
                                    <span class="dash-badge dash-badge-warning">Belum ada file</span>
                                @endif
                            </span>
                        </div>
                        <div class="mobile-data-card-actions">
                            <button type="button" class="btn btn-outline-primary font-weight-bold" style="border-radius: 10px;" data-toggle="modal" data-target="#editVarianModal{{ $item->id_varian }}">
                                <i class="bi bi-pencil-square" aria-hidden="true"></i> Edit Varian
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-4">Belum ada data varian layanan digital.</div>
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
                            <th>File Digital</th>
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
                            <td>
                                @if($item->file_path)
                                    <span class="dash-badge dash-badge-info"><i class="bi bi-file-earmark" aria-hidden="true"></i> {{ \Illuminate\Support\Str::limit($item->file_path, 20) }}</span>
                                @else
                                    <span class="dash-badge dash-badge-warning">Belum ada file</span>
                                @endif
                            </td>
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
                            <td colspan="8" class="text-center text-muted py-4">Belum ada data varian layanan digital.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<!-- ======================================================= -->
<!-- BAGIAN MODAL GLOBAL (TAMBAH & EDIT DATA)                -->
<!-- ======================================================= -->

<!-- Edit Modal Tipe -->
@foreach($tipeSemua as $item)
<div class="modal fade" id="editTipeModal{{ $item->id_tipe }}" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px;">
            <form action="{{ route('digital.tipe.update', $item->id_tipe) }}" method="POST">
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
            <form action="{{ route('digital.varian.update', $item->id_varian) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Edit Varian Layanan Digital</h5>
                    <button type="button" class="close tap-target" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold small">Pilih Tipe Layanan</label>
                        <select class="dash-select" name="id_tipe" style="min-height: 44px;" required>
                            @foreach($tipeAktif as $t)
                            <option value="{{ $t->id_tipe }}" {{ $t->id_tipe == $item->id_tipe ? 'selected' : '' }}>
                                {{ $t->produk->nama_produk ?? '-' }} - {{ $t->nama_tipe }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Nama Varian</label>
                        <input type="text" class="form-control" name="nama_varian" value="{{ $item->nama_varian }}" style="min-height: 44px;" required>
                    </div>
                    <input type="hidden" name="durasi_hari" value="0">
                    <div class="form-group">
                        <label class="font-weight-bold small">File Digital (Opsional)</label>
                        <input type="file" class="form-control-file" name="file_digital" accept=".zip,.rar,.7z,.tar,.gz,.pdf,.epub,.mobi,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.mp3,.mp4,.wav" data-max-size-mb="{{ $limit_mb ?? 250 }}">
                        <small class="form-text text-muted">Upload file baru jika ingin mengganti file lama. Maksimal {{ $limit_mb ?? 250 }}MB.</small>
                        @if($item->file_path)
                            <small class="form-text" style="color: #0369a1;">File saat ini: {{ $item->file_path }}</small>
                        @endif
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
            <form action="{{ route('digital.tipe.store') }}" method="POST">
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
                            <option value="">-- Pilih Produk Digital --</option>
                            @foreach($produk as $p)
                                <option value="{{ $p->id_produk }}">{{ $p->nama_produk }}</option>
                            @endforeach
                        </select>
                        @if($produk->isEmpty())
                            <small class="form-text text-danger">Belum ada produk digital. Silakan buat produk digital terlebih dahulu di <strong>Menu Produk Digital</strong>.</small>
                        @endif
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Nama Tipe / Kategori</label>
                        <input type="text" class="form-control" name="nama_tipe" placeholder="Contoh: ZIP Download, Full Source Code" style="min-height: 44px;" required>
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
                    <button type="submit" class="btn font-weight-bold text-white" style="background: #5417d7;" {{ $produk->isEmpty() ? 'disabled' : '' }}>Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah Varian -->
<div class="modal fade" id="addVarianModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content" style="border-radius: 16px;">
            <form action="{{ route('digital.varian.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Tambah Varian / Paket Digital</h5>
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
                        @if($tipeAktif->isEmpty())
                            <small class="form-text text-danger">Belum ada tipe layanan aktif. Silakan buat Tipe Layanan terlebih dahulu.</small>
                        @endif
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Nama Varian (Paket)</label>
                        <input type="text" class="form-control" name="nama_varian" placeholder="Contoh: Versi 1.0, Source Code Full" style="min-height: 44px;" required>
                    </div>
                    <input type="hidden" name="durasi_hari" value="0">
                    <div class="form-group">
                        <label class="font-weight-bold small">File Digital (ZIP, PDF, Image, Txt)</label>
                        <input type="file" class="form-control-file" name="file_digital" accept=".zip,.rar,.7z,.tar,.gz,.pdf,.epub,.mobi,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.mp3,.mp4,.wav" data-max-size-mb="{{ $limit_mb ?? 250 }}" required>
                        <small class="form-text text-muted">File ini yang akan diunduh oleh pembeli. Maksimal {{ $limit_mb ?? 250 }}MB.</small>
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
                    <button type="submit" class="btn font-weight-bold text-white" style="background: #5417d7;" {{ $tipeAktif->isEmpty() ? 'disabled' : '' }}>Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
