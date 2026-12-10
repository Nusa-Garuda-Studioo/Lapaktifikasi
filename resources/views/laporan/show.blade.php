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
            <form action="{{ route('admin.laporan.status', $laporan->id) }}" method="POST" id="lp-admin-status-form" data-no-guard>
                @csrf
                <div class="form-group mb-3">
                    <label for="status_tiket_admin" class="small text-muted mb-1">Ubah Status Tiket</label>
                    <select id="status_tiket_admin" name="status" class="custom-select" style="min-height: 44px; border-radius: 10px;">
                        <option value="pending" {{ $laporan->status === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="proses" {{ $laporan->status === 'proses' ? 'selected' : '' }}>Sedang Diproses</option>
                        <option value="selesai" {{ $laporan->status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                    </select>
                </div>
                <button type="submit" id="lp-admin-status-btn" class="btn btn-block font-weight-bold text-white" style="min-height: 44px; border-radius: 10px; background: #5417d7;">Simpan Perubahan</button>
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
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <span id="lp-live-status-pill" class="dash-badge {{ $laporan->status === 'selesai' ? 'dash-badge-success' : ($laporan->status === 'proses' ? 'dash-badge-warning' : 'dash-badge-info') }}">
                        {{ $laporan->status === 'selesai' ? 'Selesai' : ($laporan->status === 'proses' ? 'Diproses' : 'Pending') }}
                    </span>
                    <span id="lp-thread-count" class="dash-badge dash-badge-info">{{ $laporan->pesan->count() }} Pesan</span>
                </div>
            </div>

            <div id="lp-thread-messages" class="p-3 p-md-4" style="background-color: #f8fafc;">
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

                    <div class="mb-3 d-flex {{ $isMe ? 'justify-content-end' : 'justify-content-start' }}" data-msg-id="{{ $msg->id }}">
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
                    <div id="lp-thread-empty" class="text-center py-4 text-muted">
                        <i class="bi bi-chat-left-dots d-block mb-2" style="font-size: 2.25rem;" aria-hidden="true"></i>
                        Belum ada percakapan pada tiket ini.
                    </div>
                @endforelse
            </div>

            <!-- Form Balasan Pesan (AJAX Tanpa Reload + Auto-Lock saat Selesai) -->
            <div id="lp-reply-wrapper" class="bg-white p-3 p-md-4 border-top">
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
                <form action="{{ route('laporan.pesan.store', $laporan->id) }}" method="POST" enctype="multipart/form-data" id="lp-reply-form" data-no-guard>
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
                            <input type="file" name="lampiran" class="form-control-file @error('lampiran') is-invalid @enderror" id="lampiran" accept="image/jpeg,image/png,image/gif,image/webp,.pdf" data-max-size-mb="5" data-allowed-ext="jpg,jpeg,png,gif,webp,pdf">
                            <small class="text-muted d-block mt-1">Gambar (JPG/PNG/GIF/WebP) atau PDF, maksimal 5MB.</small>
                            @error('lampiran')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12 col-md-4 text-md-right">
                            <button type="submit" id="lp-reply-submit" class="btn font-weight-bold text-white w-100 w-md-auto px-4" style="min-height: 46px; border-radius: 10px; background: #5417d7;">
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

@push('scripts')
<script>
(function () {
    const CURRENT_USER_ID = {{ (int) $currentUser->id }};
    const IS_CUSTOMER = {{ Auth::user()->role_id == 2 ? 'true' : 'false' }};
    const THREAD_LIVE_URL = @json(route('live.laporan.thread', $laporan->id));
    const CUSTOMER_LAPORAN_URL = @json(route('customer.laporan'));
    const CSRF_TOKEN = @json(csrf_token());

    let lastMsgId = 0;
    let currentTicketStatus = @json($laporan->status);

    document.querySelectorAll('#lp-thread-messages [data-msg-id]').forEach(function (el) {
        const id = parseInt(el.dataset.msgId, 10) || 0;
        if (id > lastMsgId) lastMsgId = id;
    });

    function esc(str) {
        return window.LpLive ? window.LpLive.escapeHtml(str) : String(str || '');
    }

    function renderBubbleHtml(msg) {
        const isMe = (parseInt(msg.sender_user_id, 10) === CURRENT_USER_ID);
        const roleBadgeClass = msg.sender_role === 'admin' ? 'dash-badge-danger' : (msg.sender_role === 'seller' ? 'dash-badge-warning' : 'dash-badge-info');
        const roleLabel = msg.sender_role === 'admin' ? 'Admin Support' : (msg.sender_role === 'seller' ? 'Seller' : 'Customer');
        const sourceHtml = msg.sumber === 'telegram'
            ? '<span class="badge bg-white border" style="color:#006699;"><i class="bi bi-telegram"></i> Telegram</span>'
            : '<span class="badge bg-white border text-muted"><i class="bi bi-globe"></i> Web</span>';

        let attachHtml = '';
        if (msg.lampiran_url) {
            attachHtml = '<div class="py-2 px-3 bg-white border-top">' + (
                msg.lampiran_is_pdf
                    ? '<a href="' + msg.lampiran_url + '" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm font-weight-bold"><i class="bi bi-file-earmark-pdf-fill text-danger mr-1"></i> Buka Lampiran PDF</a>'
                    : '<a href="' + msg.lampiran_url + '" target="_blank" rel="noopener noreferrer"><img src="' + msg.lampiran_url + '" alt="Lampiran pesan" class="rounded border" style="max-height:180px;max-width:100%;" loading="lazy"></a>'
            ) + '</div>';
        }

        return '<div class="mb-3 d-flex ' + (isMe ? 'justify-content-end' : 'justify-content-start') + ' lp-flash-updated" data-msg-id="' + msg.id + '">' +
            '<div class="ticket-bubble ' + (isMe ? 'ticket-bubble-me' : '') + '">' +
                '<div class="py-2 px-3 d-flex justify-content-between align-items-center flex-wrap border-bottom" style="background:' + (isMe ? '#f3eeff' : '#f8fafc') + ';gap:6px;">' +
                    '<div class="d-flex align-items-center flex-wrap" style="gap:6px;">' +
                        '<span class="dash-badge ' + roleBadgeClass + '">' + roleLabel + '</span>' +
                        '<strong class="small text-dark">' + esc(msg.sender_name || roleLabel) + '</strong>' +
                    '</div>' +
                    '<div class="small text-muted d-flex align-items-center flex-wrap" style="gap:6px;">' +
                        sourceHtml + '<span>' + esc(msg.created_at_formatted || 'Baru saja') + '</span>' +
                    '</div>' +
                '</div>' +
                '<div class="py-3 px-3 text-dark" style="white-space:pre-wrap;word-break:break-word;font-size:0.94rem;line-height:1.55;">' + esc(msg.body) + '</div>' +
                attachHtml +
            '</div>' +
        '</div>';
    }

    function appendMessageIfNew(msg) {
        if (!msg || !msg.id) return false;
        const container = document.getElementById('lp-thread-messages');
        if (!container) return false;
        if (container.querySelector('[data-msg-id="' + msg.id + '"]')) return false;

        const emptyEl = document.getElementById('lp-thread-empty');
        if (emptyEl) emptyEl.remove();

        container.insertAdjacentHTML('beforeend', renderBubbleHtml(msg));
        if (msg.id > lastMsgId) lastMsgId = msg.id;

        const countEl = document.getElementById('lp-thread-count');
        if (countEl) {
            const total = container.querySelectorAll('[data-msg-id]').length;
            countEl.textContent = total + ' Pesan';
        }
        return true;
    }

    function applyTicketStatusUi(nextStatus) {
        if (!nextStatus || nextStatus === currentTicketStatus) return;
        currentTicketStatus = nextStatus;

        const pill = document.getElementById('lp-live-status-pill');
        if (pill) {
            pill.className = 'dash-badge ' + (nextStatus === 'selesai' ? 'dash-badge-success' : (nextStatus === 'proses' ? 'dash-badge-warning' : 'dash-badge-info'));
            pill.textContent = nextStatus === 'selesai' ? 'Selesai' : (nextStatus === 'proses' ? 'Diproses' : 'Pending');
        }
        const adminSelect = document.getElementById('status_tiket_admin');
        if (adminSelect) adminSelect.value = nextStatus;

        if (nextStatus === 'selesai') {
            const replyWrap = document.getElementById('lp-reply-wrapper');
            if (replyWrap) {
                replyWrap.innerHTML =
                    '<div class="alert alert-light border mb-0 text-center p-4" style="background:#F0FDF4;border-color:#86EFAC !important;color:#15803D;border-radius:12px;">' +
                        '<i class="bi bi-check-circle-fill mr-1"></i><strong>Tiket ini telah selesai dan ditutup.</strong>' +
                        '<p class="small mb-3 mt-1" style="color:#4B5563;">Percakapan sudah dikunci secara otomatis.</p>' +
                        (IS_CUSTOMER ? '<a href="' + CUSTOMER_LAPORAN_URL + '" class="btn btn-sm font-weight-bold text-white px-4" style="min-height:44px;border-radius:10px;background:#5417D7;display:inline-flex;align-items:center;">Buat Laporan Baru</a>' : '') +
                    '</div>';
            }
            if (window.LpLive) {
                window.LpLive.toast('Tiket laporan ini telah ditandai Selesai.', 'success');
                window.LpLive.stop('laporan_thread_live');
            }
        }
    }

    // 1. Kirim Balasan via AJAX (anti-double-click + tanpa reload)
    const replyForm = document.getElementById('lp-reply-form');
    if (replyForm) {
        let replyIdemKey = window.LpGuard ? window.LpGuard.generateKey() : String(Date.now());
        replyForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (window.LpGuard && !window.LpGuard.validateFiles(replyForm)) return;

            const submitBtn = document.getElementById('lp-reply-submit');
            const runFn = window.LpGuard ? window.LpGuard.runLocked : function (_, __, fn) { return fn(); };

            runFn('send_thread_reply', { button: submitBtn, loadingText: 'Mengirim...' }, async function () {
                const formData = new FormData(replyForm);
                formData.set('_idempotency_key', replyIdemKey);

                const res = await fetch(replyForm.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                    body: formData,
                });

                const data = await res.json().catch(() => ({}));
                if (data && data.is_closed) {
                    applyTicketStatusUi('selesai');
                    return;
                }
                if (!res.ok || !data.success) {
                    if (window.LpLive) window.LpLive.toast(data.message || 'Gagal mengirim balasan.', 'danger');
                    return;
                }

                if (data.pesan) {
                    appendMessageIfNew(data.pesan);
                }
                if (data.ticket_status) {
                    applyTicketStatusUi(data.ticket_status);
                }
                replyForm.reset();
                replyIdemKey = window.LpGuard ? window.LpGuard.generateKey() : String(Date.now());
                if (window.LpLive) window.LpLive.toast('Balasan terkirim.', 'success', 2500);
            });
        });
    }

    // 2. Admin Update Status via AJAX tanpa reload
    const adminStatusForm = document.getElementById('lp-admin-status-form');
    if (adminStatusForm) {
        adminStatusForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const btn = document.getElementById('lp-admin-status-btn');
            const runFn = window.LpGuard ? window.LpGuard.runLocked : function (_, __, fn) { return fn(); };
            runFn('admin_ticket_status', { button: btn, loadingText: 'Menyimpan...' }, async function () {
                const formData = new FormData(adminStatusForm);
                const res = await fetch(adminStatusForm.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                    body: formData,
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    applyTicketStatusUi(data.status);
                    if (window.LpLive) window.LpLive.toast('Status tiket diperbarui.', 'success');
                } else if (window.LpLive) {
                    window.LpLive.toast(data.message || 'Gagal memperbarui status.', 'danger');
                }
            });
        });
    }

    // 3. Smart Adaptive Polling untuk pesan baru (Web + Telegram) & status tiket
    if (window.LpLive && currentTicketStatus !== 'selesai') {
        window.LpLive.poll({
            id: 'laporan_thread_live',
            url: function () {
                return THREAD_LIVE_URL + '?after_id=' + encodeURIComponent(lastMsgId);
            },
            intervalMs: 3500,
            maxIntervalMs: 10000,
            pauseWhenModalOpen: true,
            pauseWhenTyping: false,
            onData: function (data) {
                if (!data) return false;
                let changed = false;
                if (Array.isArray(data.messages) && data.messages.length > 0) {
                    let receivedFromOther = false;
                    data.messages.forEach(function (m) {
                        if (appendMessageIfNew(m)) {
                            changed = true;
                            if (parseInt(m.sender_user_id, 10) !== CURRENT_USER_ID) {
                                receivedFromOther = true;
                            }
                        }
                    });
                    if (receivedFromOther) {
                        window.LpLive.toast('Ada pesan balasan baru masuk di thread ini.', 'info');
                    }
                }
                if (data.status && data.status !== currentTicketStatus) {
                    applyTicketStatusUi(data.status);
                    changed = true;
                }
                return changed;
            },
            shouldStop: function (data) {
                return !!(data && data.is_closed);
            }
        });
    }
})();
</script>
@endpush

@endsection
