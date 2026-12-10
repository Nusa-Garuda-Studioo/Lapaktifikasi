@props([
    'user' => null,
    'role' => null,
    'cardId' => 'telegram',
    'wrapperClass' => null,
    'showChannelPreference' => null,
    'showAdminGroupInfo' => null,
    'linkTokenRoute' => null,
    'unlinkRoute' => null,
    'channelPreferenceRoute' => null,
])

@php
    $user = $user ?? auth()->user();

    if (!$role && $user) {
        if ($user->isSeller()) {
            $role = 'seller';
        } elseif ($user->isAdmin()) {
            $role = 'admin';
        } else {
            $role = 'customer';
        }
    }
    $role = $role ?? 'customer';

    $showChannelPreference = $showChannelPreference ?? ($role === 'customer');
    $showAdminGroupInfo = $showAdminGroupInfo ?? ($role === 'admin' || ($user && $user->isAdmin()));

    $botUsername = config('services.telegram.bot_username', 'LapaktifikasiBot');
    $adminGroupId = config('services.telegram.admin_group_id');
    $slugId = \Illuminate\Support\Str::slug($cardId, '_');

    if (!$linkTokenRoute) {
        $linkTokenRoute = match($role) {
            'seller' => route('seller.telegram.link_token'),
            'admin' => route('admin.telegram.link_token'),
            'customer' => route('customer.telegram.link_token'),
            default => route('telegram.link_token'),
        };
    }

    if (!$unlinkRoute) {
        $unlinkRoute = match($role) {
            'seller' => route('seller.telegram.unlink'),
            'admin' => route('admin.telegram.unlink'),
            'customer' => route('customer.telegram.unlink'),
            default => route('telegram.unlink'),
        };
    }

    if (!$channelPreferenceRoute) {
        $channelPreferenceRoute = $role === 'customer'
            ? route('customer.telegram.channel_preference')
            : route('telegram.channel_preference');
    }

    $title = match($role) {
        'seller' => 'Hubungkan Akun Telegram Seller',
        'admin' => 'Integrasi Akun Telegram Admin',
        default => 'Hubungkan Telegram',
    };

    $subtitle = match($role) {
        'seller' => 'Wajib ditautkan untuk menerima notifikasi tiket kendala garansi pembeli dan tombol aksi cepat (Ambil, Selesai, dsb).',
        'admin' => 'Dapatkan pemberitahuan tiket baru, SLA peringatan, eskalasi otomatis, dan respon langsung ke forum topik grup.',
        default => 'Dapatkan notifikasi instan untuk status laporan dan tiket garansi Anda.',
    };
@endphp

<div id="{{ $cardId }}" class="{{ $wrapperClass ?? 'dash-card mb-4' }} {{ $attributes->get('class') }}">
    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-start flex-wrap mb-3" style="gap: 12px;">
        <div style="min-width: 0; flex: 1 1 220px;">
            <div class="d-flex align-items-center flex-wrap mb-1" style="gap: 8px;">
                <h3 class="h5 font-weight-bold text-dark mb-0">
                    <i class="bi bi-telegram mr-1" style="color: #006699;" aria-hidden="true"></i> {{ $title }}
                </h3>
                @if($botUsername)
                    <span class="badge px-2 py-1" style="font-size: 0.75rem; border-radius: 6px; background: #f8fafc; border: 1px solid #cbd5e1; color: #334155;">
                        <i class="bi bi-robot mr-1" style="color: #5417d7;" aria-hidden="true"></i> Bot:
                        <a href="https://t.me/{{ $botUsername }}" target="_blank" rel="noopener noreferrer" style="color: #006699; font-weight: 700; text-decoration: underline;">{{ '@' . $botUsername }}</a>
                    </span>
                @endif
            </div>
            <p class="text-muted small mb-0" style="line-height: 1.5;">
                {{ $subtitle }}
            </p>
        </div>
        <div class="flex-shrink-0">
            @if($user && $user->hasTelegram())
                <span class="telegram-badge-status telegram-badge-connected">
                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i> Terhubung
                </span>
            @elseif($user && $user->telegram_blocked_at)
                <span class="telegram-badge-status telegram-badge-blocked">
                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> Bot Diblokir
                </span>
            @else
                <span class="telegram-badge-status telegram-badge-unlinked">
                    <i class="bi bi-dash-circle" aria-hidden="true"></i> Belum Terhubung
                </span>
            @endif
        </div>
    </div>

    @if($user && $user->hasTelegram())
        <!-- Terhubung State -->
        <div class="p-3 mb-3 rounded" style="background-color: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px !important;">
            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                <div style="min-width: 0;">
                    <div class="font-weight-bold" style="color: #166534; word-break: break-word;">
                        <i class="bi bi-person-badge mr-1" aria-hidden="true"></i> Akun Telegram:
                        <span>{{ $user->telegram_username ? '@' . $user->telegram_username : 'ID ' . substr((string)$user->telegram_chat_id, 0, 4) . '***' }}</span>
                    </div>
                    <small style="color: #374151;">
                        Tertaut sejak: {{ $user->telegram_linked_at ? $user->telegram_linked_at->translatedFormat('d M Y, H:i') : '-' }} WIB
                    </small>
                </div>
                <form method="POST" action="{{ $unlinkRoute }}" id="form-unlink-{{ $slugId }}" onsubmit="return confirmTelegramUnlink_{{ $slugId }}(event)">
                    @csrf
                    <button type="submit" class="telegram-btn-danger-outline">
                        <i class="bi bi-link-45deg" aria-hidden="true"></i> Putuskan Tautan
                    </button>
                </form>
            </div>
        </div>
    @elseif($user && $user->telegram_blocked_at)
        <!-- Blocked State -->
        <div class="p-3 mb-3 rounded" style="background-color: #fef2f2; border: 1px solid #fecaca; border-radius: 12px !important;">
            <div class="font-weight-bold mb-1" style="color: #991b1b;">
                <i class="bi bi-exclamation-triangle-fill mr-1" aria-hidden="true"></i> Bot Telegram Terdeteksi Diblokir
            </div>
            <p class="small mb-3" style="color: #991b1b; line-height: 1.5;">
                Anda memblokir bot Telegram Lapaktifikasi pada {{ $user->telegram_blocked_at->translatedFormat('d M Y, H:i') }} WIB. Silakan buka blokir (unblock) bot kami di aplikasi Telegram Anda agar bot dapat mengirimkan notifikasi kembali.
            </p>
            <div class="d-flex flex-wrap" style="gap: 8px;">
                <button type="button" class="telegram-btn-primary" id="btn-generate-{{ $slugId }}" onclick="generateTelegramLink_{{ $slugId }}()">
                    Hubungkan Ulang
                </button>
                <form method="POST" action="{{ $unlinkRoute }}" onsubmit="return confirmTelegramUnlink_{{ $slugId }}(event)">
                    @csrf
                    <button type="submit" class="telegram-btn-secondary">
                        Hapus Tautan
                    </button>
                </form>
            </div>
        </div>
    @else
        <!-- Unlinked State -->
        <div class="p-3 p-sm-4 mb-3 rounded text-center" style="background-color: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 12px !important;">
            <div class="mb-2">
                <i class="bi bi-telegram" style="font-size: 2.25rem; color: #006699;" aria-hidden="true"></i>
            </div>
            @if($role === 'seller')
                <h4 class="h6 font-weight-bold text-dark mb-1">Tautkan Akun Seller Anda ke Bot Telegram</h4>
                <p class="text-muted small mb-3 mx-auto" style="max-width: 520px;">
                    Dapatkan peringatan SLA tiket garansi secara real-time, instruksi eskalasi otomatis, dan respon cepat via tombol Telegram.
                </p>
            @elseif($role === 'admin')
                <h4 class="h6 font-weight-bold text-dark mb-1">Tautkan Akun Admin Anda ke Bot Telegram</h4>
                <p class="text-muted small mb-3 mx-auto" style="max-width: 520px;">
                    Pantau tiket garansi masuk, terima eskalasi tiket pelanggan, dan kelola tindakan darurat langsung dari Telegram.
                </p>
            @else
                <h4 class="h6 font-weight-bold text-dark mb-1">Tautkan Akun Anda ke Telegram Bot</h4>
                <p class="text-muted small mb-3 mx-auto" style="max-width: 520px;">
                    Dapatkan notifikasi tiket garansi real-time, balasan pesan instan, dan perlindungan akun langsung di perangkat Anda.
                </p>
            @endif
            <button type="button" class="telegram-btn-primary" onclick="generateTelegramLink_{{ $slugId }}()" id="btn-generate-{{ $slugId }}">
                <i class="bi bi-link-45deg" aria-hidden="true"></i> Buat Tautan Telegram
            </button>
        </div>
    @endif

    <!-- Area Hasil Token (Muncul via AJAX) -->
    <div id="telegram-link-result-{{ $slugId }}" style="display: none; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 16px; margin-bottom: 16px;">
        <h4 class="h6 font-weight-bold text-dark mb-1">
            <i class="bi bi-clock mr-1" style="color: #5417d7;" aria-hidden="true"></i> Tautan Penautan Siap (Berlaku 10 Menit)
        </h4>
        <p class="small text-muted mb-2">
            Klik tombol di bawah ini untuk membuka bot di aplikasi Telegram dan tekan tombol <strong>START</strong> pada bot. Status terhubung akan terdeteksi otomatis tanpa refresh:
        </p>
        <div class="d-flex flex-wrap align-items-center mb-3" style="gap: 8px;">
            <a href="#" id="telegram-open-btn-{{ $slugId }}" target="_blank" rel="noopener noreferrer" class="telegram-btn-primary">
                <i class="bi bi-telegram" aria-hidden="true"></i> Buka Bot Telegram
            </a>
            <button type="button" class="telegram-btn-secondary" onclick="copyTelegramUrl_{{ $slugId }}()">
                <i class="bi bi-clipboard" aria-hidden="true"></i> Salin URL
            </button>
        </div>
        <small class="text-muted d-block">
            Token: <code id="telegram-token-display-{{ $slugId }}" style="background: #e2e8f0; padding: 2px 6px; border-radius: 4px; font-weight: 700; color: #0f172a;"></code> (hanya ditampilkan sekali)
        </small>
    </div>

    @if($showChannelPreference && $user)
        <!-- Preferensi Saluran Notifikasi Laporan (Khusus Customer) -->
        <div class="mt-3 pt-3 border-top">
            <h4 class="h6 font-weight-bold text-dark mb-3">
                <i class="bi bi-bell mr-1" aria-hidden="true"></i> Preferensi Saluran Notifikasi Tiket Laporan
            </h4>
            <form method="POST" action="{{ $channelPreferenceRoute }}">
                @csrf
                <div class="d-flex flex-column mb-3" style="gap: 10px;">
                    <label class="telegram-channel-card">
                        <input type="radio" name="notif_channel_laporan" value="auto" {{ $user->notif_channel_laporan === 'auto' ? 'checked' : '' }}>
                        <div class="channel-info">
                            <div class="font-weight-bold text-dark" style="font-size: 0.9rem;">Otomatis (Rekomendasi)</div>
                            <div class="text-muted small">Kirim via Telegram jika tertaut; fallback ke WhatsApp jika belum tertaut.</div>
                        </div>
                    </label>

                    <label class="telegram-channel-card">
                        <input type="radio" name="notif_channel_laporan" value="telegram" {{ $user->notif_channel_laporan === 'telegram' ? 'checked' : '' }}>
                        <div class="channel-info">
                            <div class="font-weight-bold text-dark" style="font-size: 0.9rem;">Telegram Saja</div>
                            <div class="text-muted small">Hanya kirimkan notifikasi ke chat Telegram yang tertaut.</div>
                        </div>
                    </label>

                    <label class="telegram-channel-card">
                        <input type="radio" name="notif_channel_laporan" value="whatsapp" {{ $user->notif_channel_laporan === 'whatsapp' ? 'checked' : '' }}>
                        <div class="channel-info">
                            <div class="font-weight-bold text-dark" style="font-size: 0.9rem;">WhatsApp Saja</div>
                            <div class="text-muted small">Hanya kirimkan update notifikasi melalui nomor WhatsApp profil.</div>
                        </div>
                    </label>
                </div>

                <button type="submit" class="telegram-btn-brand">
                    Simpan Preferensi Saluran
                </button>
            </form>
        </div>
    @endif

    @if($showAdminGroupInfo)
        <!-- Admin Group ID Information -->
        <div class="mt-3 pt-3 border-top">
            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap" style="gap: 8px;">
                <h4 class="h6 font-weight-bold text-dark mb-0">
                    <i class="bi bi-shield-lock mr-1" style="color: #5417d7;" aria-hidden="true"></i> Pengaturan Forum Grup Telegram Admin
                </h4>
                @if($adminGroupId)
                    <span class="dash-badge dash-badge-success">
                        <i class="bi bi-check-circle" aria-hidden="true"></i> Terkonfigurasi
                    </span>
                @else
                    <span class="dash-badge dash-badge-warning">
                        <i class="bi bi-exclamation-circle" aria-hidden="true"></i> Belum Dikonfigurasi
                    </span>
                @endif
            </div>
            <div class="p-3 rounded" style="background: #f8fafc; border: 1px solid #cbd5e1;">
                <div class="small mb-1 text-dark" style="word-break: break-all;">
                    <strong>TELEGRAM_ADMIN_GROUP_ID (dari .env):</strong>
                    <code style="background: #e2e8f0; padding: 2px 8px; border-radius: 4px; font-weight: 700; color: #0f172a;">
                        {{ $adminGroupId ?: '(Belum dikonfigurasi di file .env)' }}
                    </code>
                </div>
                <div class="text-muted small">
                    Tiket garansi baru, pengingat SLA, dan eskalasi otomatis diteruskan ke forum topik grup ini untuk penanganan bersama tim admin.
                </div>
            </div>
        </div>
    @endif
</div>

@once
<style>
    .telegram-badge-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .telegram-badge-connected {
        background-color: #dcfce7;
        color: #15803d;
        border: 1px solid #86efac;
    }
    .telegram-badge-blocked {
        background-color: #fee2e2;
        color: #b91c1c;
        border: 1px solid #fca5a5;
    }
    .telegram-badge-unlinked {
        background-color: #f3f4f6;
        color: #374151;
        border: 1px solid #d1d5db;
    }
    .telegram-channel-card {
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 12px 14px;
        min-height: 48px;
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        background: #ffffff;
        margin-bottom: 0;
    }
    .telegram-channel-card input[type="radio"] {
        width: 18px;
        height: 18px;
        margin-top: 2px;
        accent-color: #5417d7;
        flex-shrink: 0;
    }
    .telegram-channel-card:hover {
        border-color: #5417d7;
        background-color: #faf8ff;
    }
    .telegram-btn-primary {
        background-color: #006699;
        border: 1px solid #006699;
        color: #ffffff !important;
        font-weight: 700;
        font-size: 0.875rem;
        min-height: 44px;
        padding: 8px 18px;
        border-radius: 10px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        text-decoration: none !important;
        transition: background-color 0.15s ease;
    }
    .telegram-btn-primary:hover {
        background-color: #00527a;
        border-color: #00527a;
    }
    .telegram-btn-brand {
        background-color: #5417d7;
        border: 1px solid #5417d7;
        color: #ffffff !important;
        font-weight: 700;
        font-size: 0.875rem;
        min-height: 44px;
        padding: 8px 20px;
        border-radius: 10px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: background-color 0.15s ease;
    }
    .telegram-btn-brand:hover {
        background-color: #4312ad;
        border-color: #4312ad;
    }
    .telegram-btn-secondary {
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #374151 !important;
        min-height: 44px;
        padding: 8px 16px;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.875rem;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }
    .telegram-btn-secondary:hover {
        background: #f3f4f6;
    }
    .telegram-btn-danger-outline {
        border: 1px solid #b91c1c;
        background: #ffffff;
        color: #b91c1c !important;
        min-height: 44px;
        padding: 8px 14px;
        border-radius: 10px;
        font-weight: 700;
        font-size: 0.84rem;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }
    .telegram-btn-danger-outline:hover {
        background: #fef2f2;
    }
</style>
@endonce

<script>
    (function() {
        let currentUrl_{{ $slugId }} = '';

        window.generateTelegramLink_{{ $slugId }} = function() {
            const btn = document.getElementById('btn-generate-{{ $slugId }}');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="bi bi-hourglass-split mr-1"></i> Membuat Tautan...';
            }

            fetch("{{ $linkTokenRoute }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}",
                    "Accept": "application/json"
                }
            })
            .then(res => res.json())
            .then(data => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="bi bi-link-45deg mr-1"></i> Buat Tautan Telegram';
                }
                if (data.status === 'success') {
                    currentUrl_{{ $slugId }} = data.url;
                    const openBtn = document.getElementById('telegram-open-btn-{{ $slugId }}');
                    if (openBtn) openBtn.href = data.url;
                    const tokenDisp = document.getElementById('telegram-token-display-{{ $slugId }}');
                    if (tokenDisp) tokenDisp.innerText = data.token;
                    const resBox = document.getElementById('telegram-link-result-{{ $slugId }}');
                    if (resBox) resBox.style.display = 'block';

                    // Mulai polling otomatis status penautan Telegram agar halaman langsung berubah jadi Terhubung begitu user klik START
                    if (window.LpLive) {
                        window.LpLive.poll({
                            id: 'telegram_link_status_{{ $slugId }}',
                            url: @json(route('telegram.link_status')),
                            intervalMs: 3000,
                            maxIntervalMs: 8000,
                            pauseWhenModalOpen: false,
                            pauseWhenTyping: false,
                            onData: function (st) {
                                if (st && st.linked) {
                                    if (resBox) {
                                        resBox.innerHTML =
                                            '<div class="d-flex align-items-center justify-content-between flex-wrap" style="gap:8px;color:#15803D;">' +
                                                '<div><i class="bi bi-check-circle-fill mr-1"></i><strong>Akun Telegram Berhasil Terhubung!</strong>' +
                                                (st.username ? ' <span class="badge bg-white border">@' + window.LpLive.escapeHtml(st.username) + '</span>' : '') + '</div>' +
                                            '</div>';
                                        resBox.style.background = '#F0FDF4';
                                        resBox.style.borderColor = '#86EFAC';
                                    }
                                    window.LpLive.toast('Akun Telegram berhasil ditautkan!', 'success');
                                    return true;
                                }
                                return false;
                            },
                            shouldStop: function (st) {
                                return !!(st && st.linked);
                            }
                        });
                    }

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Tautan Telegram Dibuat',
                            text: 'Silakan klik tombol Buka Bot Telegram untuk menyelesaikan penautan (berlaku 10 menit). Halaman ini akan terdeteksi otomatis setelah Anda menekan START.',
                            confirmButtonText: 'Buka Telegram Sekarang',
                            showCancelButton: true,
                            cancelButtonText: 'Nanti'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.open(data.url, '_blank');
                            }
                        });
                    } else {
                        window.open(data.url, '_blank');
                    }
                } else {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: data.message || 'Gagal membuat tautan Telegram.' });
                    } else {
                        alert(data.message || 'Gagal membuat tautan Telegram.');
                    }
                }
            })
            .catch(() => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="bi bi-link-45deg mr-1"></i> Buat Tautan Telegram';
                }
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'Terjadi Kesalahan', text: 'Koneksi gagal. Silakan coba kembali.' });
                } else {
                    alert('Koneksi gagal. Silakan coba kembali.');
                }
            });
        };

        window.copyTelegramUrl_{{ $slugId }} = function() {
            if (!currentUrl_{{ $slugId }}) return;
            navigator.clipboard.writeText(currentUrl_{{ $slugId }}).then(() => {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'URL tautan Telegram disalin ke clipboard.',
                        showConfirmButton: false,
                        timer: 2000
                    });
                } else {
                    alert('URL tautan Telegram disalin.');
                }
            });
        };

        window.confirmTelegramUnlink_{{ $slugId }} = function(event) {
            event.preventDefault();
            const form = event.target;
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Putuskan Tautan Telegram?',
                    text: 'Anda tidak akan menerima notifikasi tiket dan laporan melalui bot Telegram lagi.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#b91c1c',
                    cancelButtonColor: '#4b5563',
                    confirmButtonText: 'Ya, Putuskan',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            } else {
                if (confirm('Putuskan tautan Telegram? Anda tidak akan menerima notifikasi melalui bot lagi.')) {
                    form.submit();
                }
            }
            return false;
        };
    })();
</script>
