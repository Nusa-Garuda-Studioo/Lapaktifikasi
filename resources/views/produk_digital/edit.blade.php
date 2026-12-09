@extends('layout')

@section('title', 'Update Produk Digital')

@section('content')

<div style="max-width: 780px;">
    <div class="dash-card">
        <div class="pb-3 mb-4 border-bottom">
            <h1 class="h4 font-weight-bold text-dark mb-1">Update Produk Digital</h1>
            <p class="text-muted small mb-0">Perbarui informasi atau gambar cover produk digital Anda.</p>
        </div>

        <form method="post" action="{{ route('menu_produk_digital.update', $data->id_produk) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="nama_produk" class="font-weight-bold small text-dark">Nama Produk Digital</label>
                <input type="text" class="form-control @error('nama_produk') is-invalid @enderror"
                    id="nama_produk" name="nama_produk" autocomplete="off"
                    value="{{ old('nama_produk', $data->nama_produk) }}" style="min-height: 44px; border-radius: 10px;">
                @error('nama_produk')
                <div class="invalid-feedback">{{ ucfirst($message) }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="deskripsi" class="font-weight-bold small text-dark">Deskripsi <span class="text-muted font-weight-normal">(opsional)</span></label>
                <input type="text" class="form-control @error('deskripsi') is-invalid @enderror"
                    id="deskripsi" name="deskripsi" autocomplete="off"
                    value="{{ old('deskripsi', $data->deskripsi) }}" style="min-height: 44px; border-radius: 10px;">
                @error('deskripsi')
                <div class="invalid-feedback">{{ ucfirst($message) }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="status" class="font-weight-bold small text-dark">Status</label>
                <select class="form-control" id="status" name="status" style="min-height: 44px; border-radius: 10px;">
                    <option value="aktif" @if(old('status', $data->status) == 'aktif') selected @endif>Aktif</option>
                    <option value="nonaktif" @if(old('status', $data->status) == 'nonaktif') selected @endif>Nonaktif</option>
                </select>
            </div>

            <div class="form-group">
                <label for="gambar" class="font-weight-bold small text-dark">Cover Image <span class="text-muted font-weight-normal">(kosongkan jika tidak ganti)</span></label>
                @if($data->gambar)
                <div class="mb-2">
                    <img src="{{ \App\Support\MediaUrl::optimized('assets/img/produk_premium/' . $data->gambar) }}"
                        alt="Cover saat ini" class="rounded border" style="max-height: 100px;">
                    <small class="d-block text-muted mt-1">Cover saat ini</small>
                </div>
                @endif
                <input type="file" class="form-control-file @error('gambar') is-invalid @enderror"
                    name="gambar" id="gambar" accept="image/jpeg,image/png,image/jpg,image/webp">
                @error('gambar')
                <div class="text-danger mt-1 small">{{ ucfirst($message) }}</div>
                @enderror
                <div id="gambar-preview" class="mt-2"></div>
            </div>

            <div class="pt-3 mt-4 border-top d-flex flex-column-reverse flex-sm-row justify-content-sm-end" style="gap: 10px;">
                <a href="{{ url('menu_produk_digital') }}" class="btn btn-outline-secondary font-weight-bold px-4" style="min-height: 46px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center;">Batal</a>
                <button type="submit" class="btn font-weight-bold text-white px-4" style="min-height: 46px; border-radius: 10px; background: #5417d7;">
                    <i class="bi bi-check2-circle mr-1" aria-hidden="true"></i> Simpan Perubahan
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
                preview.innerHTML = `<img src="${e.target.result}" style="max-height:120px;border-radius:8px;border:1px solid #cbd5e1;" alt="Preview gambar baru">`;
            };
            reader.readAsDataURL(this.files[0]);
        }
    });
</script>

@endsection
