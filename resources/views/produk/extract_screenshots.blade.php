@extends('layout')

@section('title', 'Extract Screenshots')

@section('content')

@if($success = Session::get('success'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ toast: true, position: "top-end", showConfirmButton: false, timer: 3000, timerProgressBar: true, icon: "success", title: @json($success) });
        }
    });
</script>
@elseif($error = Session::get('error'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ toast: true, position: "top-end", showConfirmButton: false, timer: 3000, timerProgressBar: true, icon: "error", title: @json($error) });
        }
    });
</script>
@endif

<div style="max-width: 780px;">
    <div class="dash-card">
        <div class="pb-3 mb-4 border-bottom">
            <h1 class="h4 font-weight-bold text-dark mb-1">Extract Screenshots</h1>
            <p class="text-muted small mb-0">Unggah arsip ZIP atau RAR berisi screenshot untuk ditampilkan pada halaman produk.</p>
        </div>

        <button type="button" class="btn font-weight-bold text-white mb-4 w-100 w-sm-auto px-4" style="min-height: 44px; border-radius: 10px; background: #5417d7;" data-toggle="modal" data-target="#pilihProduk">
            <i class="bi bi-box-seam mr-1" aria-hidden="true"></i> Pilih Produk
        </button>

        <form method="post" action="{{ url('proses_extract_screenshots') }}" enctype="multipart/form-data">
            @csrf

            <input type="hidden" name="produk_id" id="produk_id">

            <div class="form-group">
                <label for="nama_produk" class="font-weight-bold small text-dark">Nama Produk</label>
                <input type="text" class="form-control @error('nama_produk') is-invalid @enderror" id="nama_produk" name="nama_produk"
                    autocomplete="off" placeholder="Klik tombol Pilih Produk di atas" style="min-height: 44px; border-radius: 10px;" readonly>
                @error('nama_produk')
                    <div class="invalid-feedback d-block">{{ ucfirst($message) }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="file" class="font-weight-bold small text-dark">File ZIP / RAR berisi screenshots</label>
                <input type="file" class="form-control-file @error('file') is-invalid @enderror" id="file" name="file" accept=".zip,.rar">
                @error('file')
                    <div class="invalid-feedback d-block">{{ ucfirst($message) }}</div>
                @enderror
            </div>

            <p class="small text-muted mb-4">
                * Silakan pilih produk terlebih dahulu sebelum mengekstrak arsip screenshot.
            </p>

            <div class="pt-3 border-top d-flex justify-content-end">
                <button type="submit" name="extract" class="btn font-weight-bold text-white w-100 w-sm-auto px-4" style="min-height: 46px; border-radius: 10px; background: #15803d;">
                    <i class="bi bi-file-earmark-zip mr-1" aria-hidden="true"></i> Extract Screenshots
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Pilih Produk Modal -->
<div class="modal fade" id="pilihProduk" tabindex="-1" aria-labelledby="pilihProdukLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius: 16px;">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="pilihProdukLabel">Pilih Produk</h5>
                <button type="button" class="close tap-target" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- Mobile list -->
                <div class="d-md-none mobile-card-list">
                    @foreach($produk as $item)
                        <div class="mobile-data-card">
                            <div class="font-weight-bold text-dark">{{ $item->nama_produk }}</div>
                            @if($item->deskripsi)
                                <div class="small text-muted">{{ \Illuminate\Support\Str::limit($item->deskripsi, 90) }}</div>
                            @endif
                            <button type="button" class="btn btn-sm font-weight-bold text-white w-100" style="min-height: 42px; border-radius: 10px; background: #5417d7;"
                                onclick='btnPilih(@json($item->nama_produk), {{ $item->id_produk }})'
                                data-dismiss="modal">Pilih Produk Ini</button>
                        </div>
                    @endforeach
                </div>

                <!-- Desktop table -->
                <div class="d-none d-md-block dash-table-wrapper">
                    <table class="dash-table" id="table-1">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Produk</th>
                                <th>Deskripsi</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $no = 1; @endphp
                            @foreach($produk as $item)
                            <tr>
                                <td>{{ $no++ }}</td>
                                <td><strong class="text-dark">{{ $item->nama_produk }}</strong></td>
                                <td>{{ $item->deskripsi ?: '-' }}</td>
                                <td class="text-right">
                                    <button type="button" class="btn btn-sm font-weight-bold text-white" style="background: #5417d7;"
                                        onclick='btnPilih(@json($item->nama_produk), {{ $item->id_produk }})'
                                        data-dismiss="modal">Pilih</button>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary font-weight-bold" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    function btnPilih(nama, id) {
        var nameInput = document.getElementById('nama_produk');
        var idInput = document.getElementById('produk_id');
        if (nameInput) nameInput.value = nama;
        if (idInput) idInput.value = id;
    }
</script>

@endsection
