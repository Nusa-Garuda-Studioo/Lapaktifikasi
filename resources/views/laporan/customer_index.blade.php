@extends('layout')

@section('title', 'Laporan Masalah')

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
    $currentUser = Auth::user();
    $userPhone = $currentUser->customer->first()?->nomor_telepon;
@endphp

<div class="row">
    <!-- Kolom Kiri: Integrasi Telegram & Form Laporan -->
    <div class="col-12 col-lg-5 mb-4 mb-lg-0">
        <!-- Card Integrasi Telegram & Saluran Notifikasi -->
        <div class="dash-card mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap pb-3 mb-3 border-bottom" style="gap: 8px;">
                <h2 class="h6 mb-0 font-weight-bold text-dark">
                    <i class="bi bi-telegram mr-1" style="color: #006699;" aria-hidden="true"></i> Integrasi Telegram
                </h2>
                <div>
                    @if($currentUser->hasTelegram())
                        <span class="dash-badge dash-badge-success"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Terhubung</span>
                    @elseif($currentUser->telegram_blocked_at)
                        <span class="dash-badge dash-badge-danger"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> Bot Diblokir</span>
                    @else
                        <span class="dash-badge" style="background: #f3f4f6; color: #374151;"><i class="bi bi-dash-circle" aria-hidden="true"></i> Belum Terhubung</span>
                    @endif
                </div>
            </div>

            <p class="text-muted small mb-3" style="line-height: 1.5;">
                Dapatkan notifikasi instan untuk status laporan dan tiket garansi Anda. <em>(Opsional, bukan syarat membuat laporan)</em>.
            </p>

            @if($currentUser->hasTelegram())
                <div class="p-2 px-3 rounded border d-flex justify-content-between align-items-center flex-wrap mb-3" style="background: #f0fdf4; border-color: #bbf7d0 !important; gap: 8px;">
                    <small class="font-weight-bold" style="color: #166534;">
                        <i class="bi bi-person-check-fill mr-1" aria-hidden="true"></i>
                        {{ $currentUser->telegram_username ? '@' . $currentUser->telegram_username : 'ID ' . substr((string)$currentUser->telegram_chat_id, 0, 4) . '***' }}
                    </small>
                    <form method="POST" action="{{ route('telegram.unlink') }}" onsubmit="return confirm('Putuskan tautan Telegram Anda?')">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm font-weight-bold" style="min-height: 38px;">
                            Putuskan
                        </button>
                    </form>
                </div>
            @else
                <div class="mb-3">
                    <button type="button" class="btn btn-outline-primary btn-block font-weight-bold" style="min-height: 44px; border-radius: 10px;" onclick="generateLaporanTelegramLink()" id="btn-laporan-telegram">
                        <i class="bi bi-link-45deg mr-1" aria-hidden="true"></i> Hubungkan Telegram
                    </button>
                </div>
                <div id="laporan-telegram-result" style="display: none;" class="alert alert-info py-2 px-3 small mb-3">
                    <div class="mb-2"><strong>Tautan Siap (Berlaku 15 Menit):</strong></div>
                    <a href="#" id="laporan-telegram-open-btn" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm font-weight-bold" style="min-height: 40px; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="bi bi-telegram" aria-hidden="true"></i> Buka Bot Telegram
                    </a>
                </div>
            @endif

            <!-- Pilihan Saluran Notifikasi -->
            <form method="POST" action="{{ route('telegram.channel_preference') }}">
                @csrf
                <label for="notif_channel_laporan" class="small font-weight-bold text-dark mb-1 d-block">Saluran Notifikasi Tiket</label>
                <div class="d-flex flex-column flex-sm-row" style="gap: 8px;">
                    <select id="notif_channel_laporan" name="notif_channel_laporan" class="custom-select" style="min-height: 44px; border-radius: 10px;">
                        <option value="auto" {{ $currentUser->notif_channel_laporan === 'auto' ? 'selected' : '' }}>Otomatis (Telegram / WhatsApp)</option>
                        <option value="telegram" {{ $currentUser->notif_channel_laporan === 'telegram' ? 'selected' : '' }}>Telegram Saja</option>
                        <option value="whatsapp" {{ $currentUser->notif_channel_laporan === 'whatsapp' ? 'selected' : '' }}>WhatsApp Saja</option>
                    </select>
                    <button class="btn font-weight-bold text-white flex-shrink-0" type="submit" style="min-height: 44px; border-radius: 10px; background: #111827; padding: 0 18px;">
                        Simpan
                    </button>
                </div>
            </form>
        </div>

        <!-- Form Buat Laporan Baru -->
        <div class="dash-card">
            <h1 class="h5 font-weight-bold text-dark pb-3 mb-3 border-bottom">Buat Laporan Baru</h1>

            <form action="{{ route('customer.laporan.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="form-group">
                    <label for="order_id" class="font-weight-bold small text-dark">Order ID</label>
                    <input class="form-control @error('order_id') is-invalid @enderror" id="order_id" name="order_id" value="{{ old('order_id') }}" maxlength="30" placeholder="Contoh: ORD-XXXXX" style="min-height: 44px; border-radius: 10px;" required>
                    @error('order_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="nomor_telepon" class="font-weight-bold small text-dark">Nomor WhatsApp Terdaftar</label>
                    <input type="text" class="form-control {{ empty($userPhone) ? 'is-invalid border-danger' : '' }}" id="nomor_telepon" value="{{ $userPhone ?? 'Belum diisi' }}" style="min-height: 44px; border-radius: 10px;" readonly disabled>
                    @if(empty($userPhone))
                        <div class="invalid-feedback d-block mt-1">
                            <i class="bi bi-exclamation-circle-fill mr-1" aria-hidden="true"></i> Anda belum mengisi nomor telepon. Silakan <a href="{{ url('profile_customer/' . Auth::user()->id) }}" class="font-weight-bold" style="text-decoration: underline;">isi di profil Anda</a> terlebih dahulu agar admin dapat menghubungi Anda.
                        </div>
                    @else
                        <small class="form-text text-muted">Admin akan menghubungi Anda via WhatsApp ke nomor ini. Jika salah, silakan perbarui di profil Anda.</small>
                    @endif
                </div>

                <div class="form-group">
                    <label for="judul" class="font-weight-bold small text-dark">Judul Laporan</label>
                    <input type="text" class="form-control @error('judul') is-invalid @enderror" id="judul" name="judul" value="{{ old('judul') }}" placeholder="Contoh: Akun tidak bisa login" style="min-height: 44px; border-radius: 10px;" required>
                    @error('judul')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="deskripsi" class="font-weight-bold small text-dark">Deskripsi Masalah</label>
                    <textarea class="form-control @error('deskripsi') is-invalid @enderror" id="deskripsi" name="deskripsi" rows="4" placeholder="Jelaskan detail kendala Anda..." style="height: auto; border-radius: 10px;" required>{{ old('deskripsi') }}</textarea>
                    @error('deskripsi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="gambar" class="font-weight-bold small text-dark">Upload Screenshot / Gambar (Opsional)</label>
                    <input type="file" class="form-control-file @error('gambar') is-invalid @enderror" id="gambar" name="gambar" accept="image/jpeg,image/png,image/gif,image/webp" data-max-size-mb="5" data-allowed-ext="jpg,jpeg,png,gif,webp">
                    <small class="form-text text-muted">Format: JPG, JPEG, PNG, GIF, atau WebP. Maksimal 5MB.</small>
                    @error('gambar')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-end mt-3">
                    <button type="submit" class="btn font-weight-bold text-white w-100 w-sm-auto" style="min-height: 46px; border-radius: 10px; background: #5417d7; padding: 0 24px;">
                        <i class="bi bi-send-fill mr-1" aria-hidden="true"></i> Kirim Laporan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Kolom Kanan: Riwayat Laporan -->
    <div class="col-12 col-lg-7">
        <div class="dash-card">
            <div class="d-flex justify-content-between align-items-center flex-wrap pb-3 mb-3 border-bottom" style="gap: 8px;">
                <h2 class="h5 mb-0 font-weight-bold text-dark">Riwayat Laporan Masalah</h2>
                <span class="dash-badge dash-badge-info">{{ $laporan->count() }} Tiket</span>
            </div>

            <!-- Mobile Card-List Reflow (< 768px) -->
            <div class="d-md-none mobile-card-list">
                @forelse($laporan as $item)
                    <div class="mobile-data-card">
                        <div class="mobile-data-card-head">
                            <div style="min-width: 0;">
                                <div class="font-weight-bold text-dark" style="word-break: break-word;">{{ $item->judul }}</div>
                                <small class="text-muted">{{ $item->created_at->format('d/m/Y H:i') }} WIB</small>
                            </div>
                            <div class="flex-shrink-0">
                                @if($item->status == 'pending')
                                    <span class="dash-badge dash-badge-warning">Pending</span>
                                @elseif($item->status == 'proses')
                                    <span class="dash-badge dash-badge-info">Diproses</span>
                                @else
                                    <span class="dash-badge dash-badge-success">Selesai</span>
                                @endif
                            </div>
                        </div>

                        @if($item->gambar)
                            <div class="mobile-data-card-row">
                                <span class="mobile-data-card-label">Lampiran</span>
                                <a href="{{ asset('assets/img/laporan/' . $item->gambar) }}" target="_blank" rel="noopener noreferrer" class="font-weight-bold" style="color: #5417d7;">
                                    Lihat Gambar <i class="bi bi-box-arrow-up-right ml-1" aria-hidden="true"></i>
                                </a>
                            </div>
                        @endif

                        <div class="mobile-data-card-actions">
                            <button type="button" class="btn btn-outline-secondary font-weight-bold" style="border-radius: 10px;" data-laporan="{{ json_encode($item) }}" onclick="viewDetailLaporanFromEl(this)">
                                <i class="bi bi-eye" aria-hidden="true"></i> Detail
                            </button>
                            <a href="{{ route('laporan.show', $item->id) }}" class="btn font-weight-bold text-white" style="border-radius: 10px; background: #5417d7;">
                                <i class="bi bi-chat-dots-fill" aria-hidden="true"></i> Thread
                                @if($item->pesan && $item->pesan->count() > 0)
                                    <span class="badge badge-light text-dark ml-1">{{ $item->pesan->count() }}</span>
                                @endif
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-inbox d-block mb-2" style="font-size: 2rem;" aria-hidden="true"></i>
                        Belum ada riwayat laporan masalah.
                    </div>
                @endforelse
            </div>

            <!-- Desktop Table (>= 768px) -->
            <div class="d-none d-md-block dash-table-wrapper">
                <table class="dash-table" id="table-1">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Judul</th>
                            <th>Tanggal</th>
                            <th>Gambar</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($laporan as $index => $item)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td><strong class="text-dark">{{ $item->judul }}</strong></td>
                            <td class="text-nowrap">{{ $item->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                @if($item->gambar)
                                <a href="{{ asset('assets/img/laporan/' . $item->gambar) }}" target="_blank" rel="noopener noreferrer">
                                    <img src="{{ asset('assets/img/laporan/' . $item->gambar) }}" alt="Lampiran laporan" class="rounded border" style="height: 40px; width: 40px; object-fit: cover;" loading="lazy">
                                </a>
                                @else
                                <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                @if($item->status == 'pending')
                                    <span class="dash-badge dash-badge-warning">Pending</span>
                                @elseif($item->status == 'proses')
                                    <span class="dash-badge dash-badge-info">Diproses</span>
                                @else
                                    <span class="dash-badge dash-badge-success">Selesai</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex align-items-center" style="gap: 6px;">
                                    <button type="button" class="btn btn-sm btn-outline-secondary font-weight-bold" data-laporan="{{ json_encode($item) }}" onclick="viewDetailLaporanFromEl(this)">Detail</button>
                                    <a href="{{ route('laporan.show', $item->id) }}" class="btn btn-sm font-weight-bold text-white" style="background: #5417d7;" title="Buka Thread Percakapan">
                                        <i class="bi bi-chat-dots-fill" aria-hidden="true"></i> Thread
                                        @if($item->pesan && $item->pesan->count() > 0)
                                            <span class="badge badge-light text-dark ml-1">{{ $item->pesan->count() }}</span>
                                        @endif
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Belum ada riwayat laporan masalah.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail Laporan -->
<div class="modal fade" id="detailLaporanModal" tabindex="-1" role="dialog" aria-labelledby="modal-judul" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px;">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="modal-judul">Detail Laporan</h5>
                <button type="button" class="close tap-target" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="font-weight-bold small text-muted">Status Laporan</label>
                    <div id="modal-status-badge"></div>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold small text-muted">Judul</label>
                    <p id="modal-judul-text" class="font-weight-bold text-dark mb-0"></p>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold small text-muted">Deskripsi Masalah</label>
                    <p id="modal-deskripsi-text" class="border p-3 bg-light rounded text-dark mb-0" style="white-space: pre-wrap; word-break: break-word;"></p>
                </div>
                <div class="form-group mb-0" id="modal-gambar-group">
                    <label class="font-weight-bold small text-muted">Lampiran Gambar</label>
                    <div>
                        <a id="modal-gambar-link" href="#" target="_blank" rel="noopener noreferrer">
                            <img id="modal-gambar-img" src="" alt="Lampiran laporan" class="img-fluid rounded border" style="max-height: 250px;">
                        </a>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary font-weight-bold" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    function viewDetailLaporanFromEl(btn) {
        try {
            const payload = JSON.parse(btn.getAttribute('data-laporan') || '{}');
            viewDetailLaporan(payload);
        } catch (e) {
            // ignore malformed JSON
        }
    }

    function viewDetailLaporan(laporan) {
        document.getElementById('modal-judul-text').innerText = laporan.judul || '-';
        document.getElementById('modal-deskripsi-text').innerText = laporan.deskripsi || '-';

        const badgeContainer = document.getElementById('modal-status-badge');
        badgeContainer.innerHTML = '';
        if (laporan.status === 'pending') {
            badgeContainer.innerHTML = '<span class="dash-badge dash-badge-warning">Pending</span>';
        } else if (laporan.status === 'proses') {
            badgeContainer.innerHTML = '<span class="dash-badge dash-badge-info">Diproses</span>';
        } else {
            badgeContainer.innerHTML = '<span class="dash-badge dash-badge-success">Selesai</span>';
        }

        const gambarGroup = document.getElementById('modal-gambar-group');
        if (laporan.gambar) {
            gambarGroup.style.display = 'block';
            document.getElementById('modal-gambar-link').href = "{{ asset('assets/img/laporan') }}/" + laporan.gambar;
            document.getElementById('modal-gambar-img').src = "{{ asset('assets/img/laporan') }}/" + laporan.gambar;
        } else {
            gambarGroup.style.display = 'none';
        }

        if (typeof jQuery !== 'undefined') {
            jQuery('#detailLaporanModal').modal('show');
        }
    }

    function generateLaporanTelegramLink() {
        const btn = document.getElementById('btn-laporan-telegram');
        if (btn) btn.disabled = true;

        fetch("{{ route('telegram.link_token') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": "{{ csrf_token() }}",
                "Accept": "application/json"
            }
        })
        .then(res => res.json())
        .then(data => {
            if (btn) btn.disabled = false;
            if (data.status === 'success') {
                document.getElementById('laporan-telegram-open-btn').href = data.url;
                document.getElementById('laporan-telegram-result').style.display = 'block';
                window.open(data.url, '_blank');
            } else {
                alert(data.message || 'Gagal membuat tautan Telegram.');
            }
        })
        .catch(() => {
            if (btn) btn.disabled = false;
            alert('Koneksi gagal. Coba kembali.');
        });
    }
</script>

@endsection
