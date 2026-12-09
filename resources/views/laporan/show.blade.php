@extends('layout')

@section('title', 'Thread Tiket #' . str_pad($laporan->id, 5, '0', STR_PAD_LEFT))

@push('styles')
<style>
    .ticket-bubble {
        max-width: 94%;
        border-radius: 14px;
        background: #ffffff;
        border: 1px solid #e5e7eb;
        box-shadow: 0 1px 3px rgba(17, 24, 39, 0.05);
        overflow: hidden;
    }

    .ticket-bubble-me {
        border-color: #c4b5fd;
    }

    @media (min-width: 768px) {
        .ticket-bubble {
            max-width: 82%;
        }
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
    $currentUser = Auth::user();
    $ticketNumber = '#' . str_pad($laporan->id, 5, '0', STR_PAD_LEFT);
@endphp

<div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap: 10px;">
    <div>
        @if($currentUser->isAdmin())
            <a href="{{ route('admin.laporan') }}" class="btn btn-outline-secondary font-weight-bold" style="min-height: 44px; display: inline-flex; align-items: center; gap: 6px; border-radius: 10px;">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Daftar Laporan
            </a>
        @elseif($currentUser->isSeller())
            <a href="{{ route('seller.dashboard') }}" class="btn btn-outline-secondary font-weight-bold" style="min-height: 44px; display: inline-flex; align-items: center; gap: 6px; border-radius: 10px;">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Dashboard Seller
            </a>
        @else
            <a href="{{ route('customer.laporan') }}" class="btn btn-outline-secondary font-weight-bold" style="min-height: 44px; display: inline-flex; align-items: center; gap: 6px; border-radius: 10px;">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Riwayat Tiket
            </a>
        @endif
    </div>
    <div>
        @if($laporan->status === 'pending')
            <span class="dash-badge dash-badge-warning px-3 py-2" style="font-size: 0.85rem;">
                <i class="bi bi-clock-history mr-1" aria-hidden="true"></i> Menunggu Penanganan (Pending)
            </span>
        @elseif($laporan->status === 'proses')
            <span class="dash-badge dash-badge-info px-3 py-2" style="font-size: 0.85rem;">
                <i class="bi bi-gear-fill mr-1" aria-hidden="true"></i> Sedang Diproses
            </span>
        @else
            <span class="dash-badge dash-badge-success px-3 py-2" style="font-size: 0.85rem;">
                <i class="bi bi-check-circle-fill mr-1" aria-hidden="true"></i> Selesai
            </span>
        @endif
    </div>
</div>

<div class="row">
    <!-- Kolom Kiri: Informasi Tiket -->
    <div class="col-12 col-lg-4 mb-4">
        <div class="dash-card mb-4">
            <h1 class="h6 mb-3 pb-2 border-bottom font-weight-bold text-dark">
                <i class="bi bi-info-circle mr-1" style="color: #5417d7;" aria-hidden="true"></i> Informasi Tiket {{ $ticketNumber }}
            </h1>

            <div class="mb-3">
                <small class="text-muted d-block">Judul Kendala</small>
                <strong class="text-dark" style="word-break: break-word;">{{ $laporan->judul }}</strong>
            </div>

            <div class="mb-3">
                <small class="text-muted d-block">Pelapor (Customer)</small>
                <strong class="text-dark">{{ $laporan->user->name ?: 'Customer' }}</strong>
                <span class="text-muted small d-block" style="word-break: break-all;">{{ $laporan->user->email }}</span>
            </div>

            @if(!empty($context['order_id']))
            <div class="mb-3">
                <small class="text-muted d-block">Order ID Terkait</small>
                <code class="font-weight-bold px-2 py-1 rounded" style="background: #f3eeff; color: #4312ad;">{{ $context['order_id'] }}</code>
            </div>
            @endif

            @if(!empty($context['produk_nama']))
            <div class="mb-3">
                <small class="text-muted d-block">Produk</small>
                <span class="text-dark">{{ $context['produk_nama'] }}</span>
            </div>
            @endif

            @if(!empty($context['toko_nama']))
            <div class="mb-3">
                <small class="text-muted d-block">Toko Seller</small>
                <span class="badge border px-2 py-1" style="background: #f8fafc; color: #111827;">{{ $context['toko_nama'] }}</span>
            </div>
            @endif

            <hr class="my-3">

            <div class="mb-2">
                <small class="text-muted d-block">Waktu Dibuat</small>
                <small class="text-dark font-weight-bold">{{ $laporan->created_at->format('d M Y, H:i') }} WIB</small>
            </div>

            @if($laporan->sla_due_at)
            <div class="mb-2">
                <small class="text-muted d-block">Batas Target Penanganan (SLA)</small>
                <small class="text-dark font-weight-bold">
                    <i class="bi bi-alarm mr-1" aria-hidden="true"></i>{{ $laporan->sla_due_at->format('d M Y, H:i') }} WIB
                </small>
            </div>
            @endif

            @if($laporan->first_response_at)
            <div class="mb-2">
                <small class="text-muted d-block">Respon Pertama (Seller/Admin)</small>
                <small style="color: #15803d; font-weight: 600;">
                    <i class="bi bi-check2-all mr-1" aria-hidden="true"></i>{{ $laporan->first_response_at->format('d M Y, H:i') }} WIB
                </small>
            </div>
            @endif

            @if($laporan->gambar)
            <hr class="my-3">
            <div>
                <small class="text-muted d-block mb-2">Lampiran Awal Tiket</small>
                <a href="{{ asset('assets/img/laporan/' . $laporan->gambar) }}" target="_blank" rel="noopener noreferrer">
                    <img src="{{ asset('assets/img/laporan/' . $laporan->gambar) }}" alt="Lampiran awal tiket" class="img-fluid rounded border" style="max-height: 160px;">
                </a>
            </div>
            @endif
        </div>

        @if($currentUser->isAdmin())
        <div class="dash-card">
            <h2 class="h6 mb-3 pb-2 border-bottom font-weight-bold text-dark">
                <i class="bi bi-sliders mr-1" style="color: #5417d7;" aria-hidden="true"></i> Kelola Status (Admin)
            </h2>
            <form action="{{ route('admin.laporan.status', $laporan->id) }}" method="POST">
                @csrf
                <div class="form-group mb-3">
                    <label for="status_tiket_admin" class="small text-muted mb-1">Ubah Status Tiket</label>
                    <select id="status_tiket_admin" name="status" class="custom-select" style="min-height: 44px; border-radius: 10px;">
                        <option value="pending" {{ $laporan->status === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="proses" {{ $laporan->status === 'proses' ? 'selected' : '' }}>Sedang Diproses</option>
                        <option value="selesai" {{ $laporan->status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-block font-weight-bold text-white" style="min-height: 44px; border-radius: 10px; background: #5417d7;">Simpan Perubahan</button>
            </form>
        </div>
        @endif
    </div>

    <!-- Kolom Kanan: Thread Percakapan & Form Balas -->
    <div class="col-12 col-lg-8">
        <div class="dash-card p-0 overflow-hidden">
            <div class="d-flex justify-content-between align-items-center flex-wrap px-3 px-md-4 py-3 border-bottom bg-white" style="gap: 8px;">
                <h2 class="h6 mb-0 font-weight-bold text-dark">
                    <i class="bi bi-chat-dots-fill mr-1" style="color: #5417d7;" aria-hidden="true"></i> Percakapan / Thread Tiket
                </h2>
                <span class="dash-badge dash-badge-info">{{ $laporan->pesan->count() }} Pesan</span>
            </div>

            <div class="p-3 p-md-4" style="background-color: #f8fafc;">
                @forelse($laporan->pesan as $msg)
                    @php
                        $isMe = ($msg->sender_user_id === $currentUser->id);
                        $roleBadgeClass = match($msg->sender_role) {
                            'admin' => 'dash-badge-danger',
                            'seller' => 'dash-badge-warning',
                            'customer' => 'dash-badge-info',
                            default => '',
                        };
                        $roleLabel = match($msg->sender_role) {
                            'admin' => 'Admin Support',
                            'seller' => 'Seller',
                            'customer' => 'Customer',
                            default => 'Sistem',
                        };
                    @endphp

                    <div class="mb-3 d-flex {{ $isMe ? 'justify-content-end' : 'justify-content-start' }}">
                        <div class="ticket-bubble {{ $isMe ? 'ticket-bubble-me' : '' }}">
                            <div class="py-2 px-3 d-flex justify-content-between align-items-center flex-wrap border-bottom" style="background: {{ $isMe ? '#f3eeff' : '#f8fafc' }}; gap: 6px;">
                                <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                                    <span class="dash-badge {{ $roleBadgeClass }}">{{ $roleLabel }}</span>
                                    <strong class="small text-dark">{{ $msg->sender?->name ?: ucfirst($msg->sender_role) }}</strong>
                                </div>
                                <div class="small text-muted d-flex align-items-center flex-wrap" style="gap: 6px;">
                                    @if($msg->sumber === 'telegram')
                                        <span class="badge bg-white border" style="color: #006699;" title="Dikirim via Bot Telegram">
                                            <i class="bi bi-telegram" aria-hidden="true"></i> Telegram
                                        </span>
                                    @else
                                        <span class="badge bg-white border text-muted" title="Dikirim via Website">
                                            <i class="bi bi-globe" aria-hidden="true"></i> Web
                                        </span>
                                    @endif
                                    <span>{{ $msg->created_at->format('d/m/Y H:i') }}</span>
                                </div>
                            </div>

                            <div class="py-3 px-3 text-dark" style="white-space: pre-wrap; word-break: break-word; font-size: 0.94rem; line-height: 1.55;">{{ $msg->body }}</div>

                            @if($msg->lampiran)
                                <div class="py-2 px-3 bg-white border-top">
                                    @php
                                        $ext = strtolower(pathinfo($msg->lampiran, PATHINFO_EXTENSION));
                                    @endphp
                                    @if(in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']))
                                        <a href="{{ asset('assets/img/laporan/' . $msg->lampiran) }}" target="_blank" rel="noopener noreferrer">
                                            <img src="{{ asset('assets/img/laporan/' . $msg->lampiran) }}" alt="Lampiran pesan" class="rounded border" style="max-height: 180px; max-width: 100%;" loading="lazy">
                                        </a>
                                    @else
                                        <a href="{{ asset('assets/img/laporan/' . $msg->lampiran) }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm font-weight-bold" style="min-height: 40px; display: inline-flex; align-items: center;">
                                            <i class="bi bi-file-earmark-pdf-fill text-danger mr-1" aria-hidden="true"></i> Buka Lampiran Berkas ({{ strtoupper($ext) }})
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-chat-left-dots d-block mb-2" style="font-size: 2.25rem;" aria-hidden="true"></i>
                        Belum ada percakapan pada tiket ini.
                    </div>
                @endforelse
            </div>

            <!-- Form Balasan Pesan -->
            <div class="bg-white p-3 p-md-4 border-top">
                @if($laporan->status === 'selesai')
                    <div class="alert alert-light border mb-0 text-center p-4" style="background: #F0FDF4; border-color: #86EFAC !important; color: #15803D; border-radius: 12px;">
                        <i class="bi bi-check-circle-fill mr-1" aria-hidden="true"></i>
                        <strong>Tiket ini telah selesai dan ditutup.</strong>
                        <p class="small mb-3 mt-1" style="color: #4B5563;">Percakapan sudah dikunci. Jika Anda masih mengalami kendala baru, silakan buat tiket laporan baru.</p>
                        @if(Auth::user()->role_id == 2)
                            <a href="{{ route('customer.laporan') }}" class="btn btn-sm font-weight-bold text-white px-4" style="min-height: 44px; border-radius: 10px; background: #5417D7; display: inline-flex; align-items: center;">
                                Buat Laporan Baru
                            </a>
                        @endif
                    </div>
                @else
                <form action="{{ route('laporan.pesan.store', $laporan->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group mb-3">
                        <label for="pesan" class="small font-weight-bold text-dark mb-1">Tulis Balasan</label>
                        <textarea name="pesan" id="pesan" rows="3" class="form-control @error('pesan') is-invalid @enderror" placeholder="Ketik pesan balasan Anda di sini..." style="border-radius: 10px;" required>{{ old('pesan') }}</textarea>
                        @error('pesan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row align-items-end">
                        <div class="col-12 col-md-8 mb-3 mb-md-0">
                            <label for="lampiran" class="small font-weight-bold text-muted d-block mb-1">Lampiran (Opsional)</label>
                            <input type="file" name="lampiran" class="form-control-file @error('lampiran') is-invalid @enderror" id="lampiran" accept="image/*,.pdf">
                            <small class="text-muted d-block mt-1">Gambar (JPG/PNG) atau PDF, maksimal 2MB.</small>
                            @error('lampiran')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12 col-md-4 text-md-right">
                            <button type="submit" class="btn font-weight-bold text-white w-100 w-md-auto px-4" style="min-height: 46px; border-radius: 10px; background: #5417d7;">
                                <i class="bi bi-send-fill mr-1" aria-hidden="true"></i> Kirim Balasan
                            </button>
                        </div>
                    </div>
                </form>
                @endif
            </div>
        </div>
    </div>
</div>

@endsection
