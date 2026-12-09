@extends('layout')

@section('title', 'Tambah Produk Digital')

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
            <h1 class="h4 font-weight-bold text-dark mb-1">Tambah Produk Digital</h1>
            <p class="text-muted small mb-0">
                Contoh: <em>Source Code Aplikasi</em>, <em>E-Book Panduan</em>, <em>Template UI</em>. Setelah ini atur Tipe &amp; File Produk Digital pada Inventaris.
            </p>
        </div>

        <form method="post" action="{{ route('menu_produk_digital.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="form-group">
                <label for="nama_produk" class="font-weight-bold small text-dark">Nama Produk Digital</label>
                <input type="text" class="form-control @error('nama_produk') is-invalid @enderror"
                    id="nama_produk" name="nama_produk" autocomplete="off"
                    placeholder="Contoh: Source Code Laravel POS, E-Book Desain UI"
                    value="{{ old('nama_produk') }}" style="min-height: 44px; border-radius: 10px;">
                @error('nama_produk')
                <div class="invalid-feedback">{{ ucfirst($message) }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="deskripsi" class="font-weight-bold small text-dark">Deskripsi <span class="text-muted font-weight-normal">(opsional)</span></label>
                <input type="text" class="form-control @error('deskripsi') is-invalid @enderror"
                    id="deskripsi" name="deskripsi" autocomplete="off"
                    placeholder="Contoh: Lengkap dengan dokumentasi instalasi dan database"
                    value="{{ old('deskripsi') }}" style="min-height: 44px; border-radius: 10px;">
                @error('deskripsi')
                <div class="invalid-feedback">{{ ucfirst($message) }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="status" class="font-weight-bold small text-dark">Status</label>
                <select class="form-control @error('status') is-invalid @enderror" id="status" name="status" style="min-height: 44px; border-radius: 10px;">
                    <option value="">- Pilih Status -</option>
                    <option value="aktif" @if(old('status', 'aktif') == 'aktif') selected @endif>Aktif</option>
                    <option value="nonaktif" @if(old('status') == 'nonaktif') selected @endif>Nonaktif</option>
                </select>
                @error('status')
                <div class="invalid-feedback">{{ ucfirst($message) }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="gambar" class="font-weight-bold small text-dark">Cover Image <span class="text-muted font-weight-normal">(opsional, maks 2MB)</span></label>
                <input type="file" class="form-control-file @error('gambar') is-invalid @enderror"
                    name="gambar" id="gambar" accept="image/jpeg,image/png,image/jpg,image/webp">
                @error('gambar')
                <div class="text-danger mt-1 small">{{ ucfirst($message) }}</div>
                @enderror
                <div id="gambar-preview" class="mt-2"></div>
            </div>

            <div class="p-3 rounded mb-4 small" style="background: #f3eeff; border: 1px solid #ddd6fe; color: #312e81;">
                <i class="bi bi-info-circle-fill mr-1" style="color: #5417d7;" aria-hidden="true"></i>
                <strong>Langkah berikutnya:</strong> Setelah produk tersimpan, buka
                <a href="{{ route('digital.inventaris.index', ['tab' => 'tipe']) }}" class="font-weight-bold" style="color: #4312ad; text-decoration: underline;">Inventaris Produk Digital</a>
                untuk mengatur tipe layanan dan mengunggah file produk.
            </div>

            <div class="pt-3 border-top d-flex flex-column-reverse flex-sm-row justify-content-sm-end" style="gap: 10px;">
                <a href="{{ url('menu_produk_digital') }}" class="btn btn-outline-secondary font-weight-bold px-4" style="min-height: 46px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center;">Batal</a>
                <button type="submit" class="btn font-weight-bold text-white px-4" style="min-height: 46px; border-radius: 10px; background: #5417d7;">
                    <i class="bi bi-check2-circle mr-1" aria-hidden="true"></i> Simpan Produk
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    document.getElementById('gambar').addEventListener('change', function () {
        const preview = document.getElementById('gambar-preview');
        preview.innerHTML = '';
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = e => {
                preview.innerHTML = `<img src="${e.target.result}" style="max-height:120px;border-radius:8px;border:1px solid #cbd5e1;" alt="Preview gambar">`;
            };
            reader.readAsDataURL(this.files[0]);
        }
    });
</script>

@endsection
