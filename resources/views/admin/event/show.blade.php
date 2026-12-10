@extends('layout')

@section('title', 'Kelola Event: ' . $event->nama_event)

@section('content')
@php $phase = $event->phase(); @endphp

<div class="dash-card mb-4">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-stretch align-items-lg-center pb-3 mb-4 border-bottom" style="gap: 12px;">
        <div>
            <div class="d-flex flex-wrap align-items-center mb-1" style="gap: 8px;">
                <h1 class="h4 font-weight-bold text-dark mb-0">{{ $event->nama_event }}</h1>
                @if($phase === 'live')
                    <span class="dash-badge dash-badge-success">Live</span>
                @elseif($phase === 'upcoming_teaser')
                    <span class="dash-badge dash-badge-info">Teaser</span>
                @elseif($phase === 'scheduled')
                    <span class="dash-badge dash-badge-warning">Terjadwal</span>
                @elseif($phase === 'ended')
                    <span class="dash-badge" style="background: #F1F5F9; color: #475569;">Selesai</span>
                @else
                    <span class="dash-badge dash-badge-danger">Nonaktif</span>
                @endif
            </div>
            <p class="text-muted small mb-0">
                Jadwal: {{ $event->mulai_pada?->format('d M Y H:i') }} s.d. {{ $event->selesai_pada?->format('d M Y H:i') }} WIB |
                Stacking Voucher: <strong>{{ $event->allow_voucher_stacking ? 'Diizinkan' : 'Tidak Diizinkan' }}</strong>
            </p>
        </div>

        <div class="d-flex flex-wrap" style="gap: 8px;">
            <a href="{{ route('event.show', ['slug' => $event->slug]) }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary font-weight-bold" style="min-height: 44px; border-radius: 10px; display: inline-flex; align-items: center; gap: 6px;">
                <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Lihat Halaman Publik
            </a>
            <a href="{{ route('admin.event.edit', $event->id_event) }}" class="btn btn-outline-secondary font-weight-bold" style="min-height: 44px; border-radius: 10px; display: inline-flex; align-items: center;">
                Edit Pengaturan
            </a>
            <a href="{{ route('admin.event.index') }}" class="btn btn-light border font-weight-bold" style="min-height: 44px; border-radius: 10px; display: inline-flex; align-items: center;">
                Daftar Event
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 rounded-lg mb-3" role="status" style="background: #F0FDF4; color: #15803D; font-weight: 600;">
            <i class="bi bi-check-circle-fill mr-1" aria-hidden="true"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 rounded-lg mb-3" role="alert" style="background: #FEF2F2; color: #B91C1C; font-weight: 600;">
            <i class="bi bi-exclamation-triangle-fill mr-1" aria-hidden="true"></i> {{ session('error') }}
        </div>
    @endif

    <!-- Statistik Event -->
    <div class="row mb-4">
        <div class="col-6 col-lg-3 mb-3 mb-lg-0">
            <div class="p-3 rounded-lg border" style="background: #F8FAFC;">
                <div class="small font-weight-bold text-muted">Transaksi Sukses</div>
                <div class="h4 font-weight-bold text-dark mb-0 mt-1">{{ $stats['success_orders'] }} <small class="text-muted font-weight-normal">/ {{ $stats['total_orders'] }}</small></div>
            </div>
        </div>
        <div class="col-6 col-lg-3 mb-3 mb-lg-0">
            <div class="p-3 rounded-lg border" style="background: #F8FAFC;">
                <div class="small font-weight-bold text-muted">Omzet Event</div>
                <div class="h5 font-weight-bold mb-0 mt-1" style="color: #15803D;">Rp {{ number_format($stats['revenue'], 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="p-3 rounded-lg border" style="background: #F8FAFC;">
                <div class="small font-weight-bold text-muted">Total Subsidi Harga Coret</div>
                <div class="h5 font-weight-bold mb-0 mt-1" style="color: #4312AD;">Rp {{ number_format($stats['total_discount'], 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="p-3 rounded-lg border" style="background: #F8FAFC;">
                <div class="small font-weight-bold text-muted">Pengguna "Ingatkan Saya"</div>
                <div class="h4 font-weight-bold text-dark mb-0 mt-1">{{ $event->reminders_count }}</div>
            </div>
        </div>
    </div>

    <!-- Panel Kontrol War Mode 12.12 -->
    <div class="p-3 rounded-lg border mb-3 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center" style="background: {{ $event->isInWarWindow() ? '#F5F3FF' : '#F8FAFC' }}; border-color: {{ $event->isInWarWindow() ? '#5417D7' : '#E5E7EB' }} !important; gap: 12px;">
        <div>
            <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                <span class="font-weight-bold text-dark"><i class="bi bi-shield-lock-fill mr-1" style="color: #5417D7;" aria-hidden="true"></i> War Mode &amp; Mesin Atomic Gate</span>
                @if($event->isInWarWindow())
                    <span class="dash-badge dash-badge-success">WAR MODE AKTIF</span>
                @else
                    <span class="dash-badge" style="background: #E2E8F0; color: #334155;">Standby (Otomatis H-{{ $event->war_window_before_minutes ?? 10 }}m s/d H+{{ $event->war_window_after_minutes ?? 20 }}m)</span>
                @endif
                @if(!empty($warRedisActive))
                    <span class="dash-badge dash-badge-info">Gate: Redis Lua (&lt;1ms)</span>
                @else
                    <span class="dash-badge dash-badge-warning">Gate: DB Atomic Fallback (Redis nonaktif)</span>
                @endif
            </div>
            <div class="small text-muted mt-1">
                Batas bayar item War berbayar: <strong>{{ $event->effectiveWarPaymentTtl() }} menit</strong> |
                Saat War Mode aktif, polling non-esensial otomatis di-pause dan micro-cache halaman aktif 2-3 detik.
            </div>
        </div>
        <div class="d-flex flex-wrap" style="gap: 8px;">
            <form action="{{ route('admin.event.toggle_war_mode', $event->id_event) }}" method="POST">
                @csrf
                <button type="submit" class="btn font-weight-bold {{ $event->war_mode_enabled ? 'btn-outline-danger' : 'text-white' }}" style="min-height: 44px; border-radius: 10px; {{ $event->war_mode_enabled ? '' : 'background: #5417D7;' }}">
                    {{ $event->war_mode_enabled ? 'Matikan War Mode Manual' : 'Aktifkan War Mode & Sync Pool' }}
                </button>
            </form>
        </div>
    </div>

    <!-- Panel Broadcast Notifikasi -->
    <div class="p-3 rounded-lg border d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center" style="background: #F8FAFC; gap: 12px;">
        <div>
            <div class="font-weight-bold text-dark"><i class="bi bi-broadcast mr-1" style="color: #5417D7;" aria-hidden="true"></i> Broadcast Notifikasi Event (Web Push &amp; Telegram)</div>
            <div class="small text-muted">
                @if($event->auto_broadcast_sent_at)
                    Terakhir disiarkan: {{ $event->auto_broadcast_sent_at->format('d M Y H:i') }} WIB.
                @else
                    Belum pernah disiarkan. Scheduler otomatis akan menyiarkan ke pendaftar pengingat saat event Live.
                @endif
            </div>
        </div>
        <div class="d-flex flex-wrap" style="gap: 8px;">
            <form action="{{ route('admin.event.broadcast', $event->id_event) }}" method="POST" onsubmit="return confirm('Kirim notifikasi ke seluruh pendaftar Ingatkan Saya?');">
                @csrf
                <button type="submit" class="btn btn-outline-primary font-weight-bold" style="min-height: 44px; border-radius: 10px;">
                    Kirim ke Pendaftar Pengingat
                </button>
            </form>
            <form action="{{ route('admin.event.broadcast', $event->id_event) }}" method="POST" onsubmit="return confirm('Siarkan Web Push Event ini ke seluruh perangkat pelanggan terdaftar?');">
                @csrf
                <input type="hidden" name="all_subscribers" value="1">
                <button type="submit" class="btn font-weight-bold text-white" style="min-height: 44px; border-radius: 10px; background: #5417D7;">
                    Siarkan ke Semua Subscriber Push
                </button>
            </form>
        </div>
    </div>
</div>

<!-- SEKSI 1: ANTREAN MODERASI PENGAJUAN SELLER -->
@if($pendingItems->isNotEmpty())
<div class="dash-card mb-4" style="border-left: 4px solid #92400E;">
    <h2 class="h5 font-weight-bold text-dark mb-3">
        Antrean Moderasi Pengajuan Seller ({{ $pendingItems->count() }})
    </h2>
    <div class="dash-table-wrapper">
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Toko &amp; Produk</th>
                    <th>Harga Normal</th>
                    <th>Usulan Harga Promo</th>
                    <th>Kuota &amp; Batas</th>
                    <th class="text-center">Keputusan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pendingItems as $pending)
                <tr>
                    <td>
                        <div class="font-weight-bold text-dark">{{ $pending->varianLayanan?->tipeLayanan?->produk?->nama_produk ?? '-' }}</div>
                        <small class="text-muted">{{ $pending->varianLayanan?->tipeLayanan?->nama_tipe }} - {{ $pending->varianLayanan?->nama_varian }} | Toko: <strong>{{ $pending->toko?->nama_toko ?? '-' }}</strong></small>
                    </td>
                    <td class="text-nowrap">Rp {{ number_format((float) $pending->harga_normal_snapshot, 0, ',', '.') }}</td>
                    <td class="text-nowrap font-weight-bold" style="color: #4312AD;">
                        Rp {{ number_format((float) $pending->harga_promo, 0, ',', '.') }}
                        <span class="dash-badge dash-badge-danger ml-1">-{{ $pending->discountPercent() }}%</span>
                    </td>
                    <td class="small">{{ $pending->kuota_promo }} slot (Maks. {{ $pending->max_per_customer }}/akun)</td>
                    <td class="text-center">
                        <div class="d-flex flex-column flex-sm-row justify-content-center" style="gap: 6px;">
                            <form action="{{ route('admin.event.items.approve', [$event->id_event, $pending->id_event_item]) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-sm font-weight-bold text-white" style="background: #15803D; min-height: 38px;">
                                    <i class="bi bi-check-lg" aria-hidden="true"></i> Setujui
                                </button>
                            </form>
                            <form action="{{ route('admin.event.items.reject', [$event->id_event, $pending->id_event_item]) }}" method="POST" class="d-flex" style="gap: 4px;">
                                @csrf
                                <input type="text" name="rejection_reason" class="form-control form-control-sm" placeholder="Alasan tolak..." required style="min-width: 140px; min-height: 38px;">
                                <button type="submit" class="btn btn-sm btn-outline-danger font-weight-bold" style="min-height: 38px;">Tolak</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<!-- SEKSI 2: PRODUK FLASH SALE AKTIF + TAMBAH LANGSUNG -->
<div class="dash-card mb-4">
    <h2 class="h5 font-weight-bold text-dark pb-2 mb-3 border-bottom">Produk Flash Sale Disetujui ({{ $approvedItems->count() }})</h2>

    <!-- Form Admin Tambah Varian Langsung -->
    <form action="{{ route('admin.event.items.store', $event->id_event) }}" method="POST" class="p-3 rounded-lg border mb-4" style="background: #F8FAFC;">
        @csrf
        <div class="small font-weight-bold text-dark mb-2">Tambah Produk / Varian Langsung oleh Admin (Otomatis Disetujui)</div>
        <div class="row">
            <div class="col-12 col-lg-5 form-group mb-2 mb-lg-0">
                <label for="add_id_varian" class="small text-muted mb-1">Pilih Produk &amp; Varian</label>
                <select id="add_id_varian" name="id_varian" class="form-control" style="min-height: 44px; border-radius: 10px;" required>
                    <option value="">-- Pilih Varian Layanan --</option>
                    @foreach($availableVariants as $v)
                        <option value="{{ $v->id_varian }}">
                            {{ $v->tipeLayanan?->produk?->nama_produk }} - {{ $v->tipeLayanan?->nama_tipe }} ({{ $v->nama_varian }}) | Normal Rp {{ number_format((float) $v->harga, 0, ',', '.') }} | {{ $v->tipeLayanan?->produk?->toko?->nama_toko }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2 form-group mb-2 mb-lg-0">
                <label for="add_harga_promo" class="small text-muted mb-1">Harga Promo (Rp 0 / &ge;1000)</label>
                <input type="number" id="add_harga_promo" name="harga_promo" min="0" step="100" class="form-control" placeholder="0 untuk Gratis" style="min-height: 44px; border-radius: 10px;" required>
            </div>
            <div class="col-6 col-lg-2 form-group mb-2 mb-lg-0">
                <label for="add_kuota_promo" class="small text-muted mb-1">Kuota Slot</label>
                <input type="number" id="add_kuota_promo" name="kuota_promo" min="1" value="1" class="form-control" style="min-height: 44px; border-radius: 10px;" required>
            </div>
            <div class="col-6 col-lg-1 form-group mb-2 mb-lg-0">
                <label for="add_max_cust" class="small text-muted mb-1">Maks/Akun</label>
                <input type="number" id="add_max_cust" name="max_per_customer" min="1" max="20" value="{{ $event->default_max_per_customer ?? 1 }}" class="form-control" style="min-height: 44px; border-radius: 10px;">
            </div>
            <div class="col-6 col-lg-2 d-flex align-items-end">
                <button type="submit" class="btn font-weight-bold text-white btn-block" style="min-height: 44px; border-radius: 10px; background: #5417D7;">
                    <i class="bi bi-plus-lg mr-1" aria-hidden="true"></i> Tambah
                </button>
            </div>
        </div>
        <div class="row mt-3 pt-2 border-top align-items-center">
            <div class="col-12 col-md-4 mb-2 mb-md-0">
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" id="add_is_war_item" name="is_war_item" value="1" checked>
                    <label class="custom-control-label small font-weight-bold text-dark" for="add_is_war_item">
                        Aktifkan War Gate &amp; Anti-Bot (1-Klik + Blokir API)
                    </label>
                </div>
            </div>
            <div class="col-12 col-md-4 mb-2 mb-md-0">
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" id="add_war_lock_before_start" name="war_lock_before_start" value="1" checked>
                    <label class="custom-control-label small font-weight-bold text-dark" for="add_war_lock_before_start">
                        Kunci pembelian sebelum jam mulai (anti colong start)
                    </label>
                </div>
            </div>
            <div class="col-12 col-md-4 d-flex align-items-center" style="gap: 8px;">
                <label for="add_war_ttl" class="small text-muted mb-0 text-nowrap">TTL Bayar War (menit):</label>
                <input type="number" id="add_war_ttl" name="war_payment_ttl_minutes" min="1" max="60" placeholder="{{ $event->effectiveWarPaymentTtl() }}" class="form-control form-control-sm" style="max-width: 90px; min-height: 36px; border-radius: 8px;">
            </div>
        </div>
    </form>

    <div class="dash-table-wrapper">
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Produk &amp; Toko</th>
                    <th>Harga Normal</th>
                    <th>Harga Promo</th>
                    <th>Progres Kuota</th>
                    <th>Batas / Akun</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($approvedItems as $item)
                <tr>
                    <td>
                        <div class="font-weight-bold text-dark">
                            {{ $item->varianLayanan?->tipeLayanan?->produk?->nama_produk ?? '-' }}
                            @if($item->isWarProtected())
                                <span class="dash-badge dash-badge-info ml-1">WAR GATE</span>
                            @endif
                            @if($item->isFreeDrop())
                                <span class="dash-badge dash-badge-success ml-1">RP 0</span>
                            @endif
                        </div>
                        <small class="text-muted">{{ $item->varianLayanan?->tipeLayanan?->nama_tipe }} - {{ $item->varianLayanan?->nama_varian }} | {{ $item->toko?->nama_toko ?? '-' }}</small>
                        @if($item->isWarProtected())
                            <div class="small text-muted mt-1">
                                TTL Bayar: <strong>{{ $item->effectivePaymentTtlMinutes() }}m</strong>
                                @if(!empty($item->war_winner_display_name))
                                    | Pemenang: <strong>{{ $item->war_winner_display_name }}</strong>
                                    @if($item->war_elapsed_ms !== null)
                                        ({{ round($item->war_elapsed_ms / 1000, 2) }}s)
                                    @endif
                                @endif
                                @if(!empty($warSoldOutHits[$item->id_event_item]))
                                    | Ditolak cepat (habis): <strong>{{ number_format($warSoldOutHits[$item->id_event_item]) }}</strong>
                                @endif
                            </div>
                        @endif
                    </td>
                    <td class="text-nowrap text-muted" style="text-decoration: line-through;">Rp {{ number_format((float) $item->harga_normal_snapshot, 0, ',', '.') }}</td>
                    <td class="text-nowrap font-weight-bold" style="color: {{ $item->isFreeDrop() ? '#15803D' : '#4312AD' }};">
                        {{ $item->isFreeDrop() ? 'GRATIS (Rp 0)' : 'Rp ' . number_format((float) $item->harga_promo, 0, ',', '.') }}
                        <span class="dash-badge dash-badge-danger ml-1">-{{ $item->discountPercent() }}%</span>
                    </td>
                    <td class="small">
                        <strong>{{ $item->kuota_terpakai }}</strong> terjual, <strong>{{ $item->kuota_direservasi }}</strong> reservasi, <strong>{{ $item->remainingQuota() }}</strong> sisa / {{ $item->kuota_promo }}
                    </td>
                    <td class="small">Maks. {{ $item->max_per_customer }}x</td>
                    <td class="text-center">
                        <div class="d-flex flex-column align-items-center" style="gap: 6px;">
                            @if($item->isWarProtected())
                                <form action="{{ route('admin.event.items.sync_war_pool', [$event->id_event, $item->id_event_item]) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-primary font-weight-bold" style="min-height: 36px;">Sync Pool</button>
                                </form>
                            @endif
                            @if($item->kuota_terpakai === 0 && $item->kuota_direservasi === 0)
                                <form action="{{ route('admin.event.items.destroy', [$event->id_event, $item->id_event_item]) }}" method="POST" onsubmit="return confirm('Hapus item ini dari Event?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger font-weight-bold" style="min-height: 36px;">Hapus</button>
                                </form>
                            @else
                                <span class="small text-muted">Terkunci (ada transaksi)</span>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">Belum ada produk Flash Sale yang disetujui pada event ini.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- SEKSI 3: VOUCHER DROP TERJADWAL -->
<div class="dash-card">
    <h2 class="h5 font-weight-bold text-dark pb-2 mb-3 border-bottom">Voucher Drop Eksklusif Event ({{ $vouchers->count() }})</h2>

    <form action="{{ route('admin.event.vouchers.store', $event->id_event) }}" method="POST" class="p-3 rounded-lg border mb-4" style="background: #F8FAFC;">
        @csrf
        <div class="small font-weight-bold text-dark mb-2">Buat Voucher Drop Baru untuk Event Ini</div>
        <div class="row">
            <div class="col-12 col-md-3 form-group">
                <label for="v_kode" class="small text-muted mb-1">Kode Voucher</label>
                <input type="text" id="v_kode" name="kode" class="form-control text-uppercase" placeholder="EVENT1212" style="min-height: 44px; border-radius: 10px;" required>
            </div>
            <div class="col-12 col-md-3 form-group">
                <label for="v_drop_label" class="small text-muted mb-1">Label Sesi Drop</label>
                <input type="text" id="v_drop_label" name="drop_label" class="form-control" placeholder="Drop 12:00 WIB" style="min-height: 44px; border-radius: 10px;">
            </div>
            <div class="col-6 col-md-3 form-group">
                <label for="v_tipe" class="small text-muted mb-1">Tipe Diskon</label>
                <select id="v_tipe" name="tipe_diskon" class="form-control" style="min-height: 44px; border-radius: 10px;" required>
                    <option value="nominal">Potongan Nominal (Rp)</option>
                    <option value="persen">Persentase (%)</option>
                </select>
            </div>
            <div class="col-6 col-md-3 form-group">
                <label for="v_nilai" class="small text-muted mb-1">Nilai Diskon</label>
                <input type="number" id="v_nilai" name="nilai_diskon" min="1" class="form-control" placeholder="10000" style="min-height: 44px; border-radius: 10px;" required>
            </div>
            <div class="col-6 col-md-2 form-group">
                <label for="v_max" class="small text-muted mb-1">Maks. Potongan</label>
                <input type="number" id="v_max" name="maksimal_potongan" min="0" class="form-control" placeholder="Opsional" style="min-height: 44px; border-radius: 10px;">
            </div>
            <div class="col-6 col-md-2 form-group">
                <label for="v_min" class="small text-muted mb-1">Min. Belanja</label>
                <input type="number" id="v_min" name="minimal_transaksi" min="0" value="20000" class="form-control" style="min-height: 44px; border-radius: 10px;" required>
            </div>
            <div class="col-6 col-md-2 form-group">
                <label for="v_kuota" class="small text-muted mb-1">Kuota Klaim</label>
                <input type="number" id="v_kuota" name="kuota_total" min="1" value="50" class="form-control" style="min-height: 44px; border-radius: 10px;" required>
            </div>
            <div class="col-6 col-md-3 form-group">
                <label for="v_dari" class="small text-muted mb-1">Mulai Dibuka</label>
                <input type="datetime-local" id="v_dari" name="berlaku_dari" value="{{ $event->mulai_pada?->format('Y-m-d\TH:i') }}" class="form-control" style="min-height: 44px; border-radius: 10px;" required>
            </div>
            <div class="col-12 col-md-3 form-group">
                <label for="v_sampai" class="small text-muted mb-1">Berakhir</label>
                <input type="datetime-local" id="v_sampai" name="berlaku_sampai" value="{{ $event->selesai_pada?->format('Y-m-d\TH:i') }}" class="form-control" style="min-height: 44px; border-radius: 10px;" required>
            </div>
        </div>
        <input type="hidden" name="is_flash_drop" value="1">
        <button type="submit" class="btn font-weight-bold text-white px-4" style="min-height: 44px; border-radius: 10px; background: #5417D7;">
            <i class="bi bi-ticket-perforated mr-1" aria-hidden="true"></i> Tambah Voucher Drop
        </button>
    </form>

    <div class="dash-table-wrapper">
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Kode &amp; Sesi</th>
                    <th>Potongan</th>
                    <th>Minimal Belanja</th>
                    <th>Jadwal Buka</th>
                    <th>Kuota</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vouchers as $v)
                <tr>
                    <td>
                        <code class="font-weight-bold" style="color: #4312AD;">{{ $v->kode }}</code>
                        @if($v->drop_label)
                            <div class="small text-muted">{{ $v->drop_label }}</div>
                        @endif
                    </td>
                    <td class="font-weight-bold">
                        @if($v->tipe_diskon === 'persen')
                            {{ (float) $v->nilai_diskon }}%
                            @if($v->maksimal_potongan)
                                <small class="text-muted d-block">Maks. Rp {{ number_format((float) $v->maksimal_potongan, 0, ',', '.') }}</small>
                            @endif
                        @else
                            Rp {{ number_format((float) $v->nilai_diskon, 0, ',', '.') }}
                        @endif
                    </td>
                    <td>Rp {{ number_format((float) $v->minimal_transaksi, 0, ',', '.') }}</td>
                    <td class="small">{{ $v->berlaku_dari?->format('d M Y H:i') }} s.d. {{ $v->berlaku_sampai?->format('d M Y H:i') }}</td>
                    <td class="small">{{ $v->kuota_terpakai }} / {{ $v->kuota_total ?? 'Tanpa Batas' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center text-muted py-4">Belum ada Voucher Drop untuk event ini.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- SEKSI 4: AUDIT LOG KLAIM WAR (PRESISI MILIDETIK) -->
@if(isset($warAttempts) && $warAttempts->isNotEmpty())
<div class="dash-card mt-4">
    <h2 class="h5 font-weight-bold text-dark pb-2 mb-3 border-bottom">
        Audit Log Klaim War (Pemenang, Reservasi &amp; Deteksi Bot)
    </h2>
    <div class="dash-table-wrapper">
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Peserta</th>
                    <th>Item War</th>
                    <th>Status</th>
                    <th>Kecepatan</th>
                    <th>IP / Order</th>
                </tr>
            </thead>
            <tbody>
                @foreach($warAttempts as $att)
                <tr>
                    <td class="small text-nowrap">{{ $att->created_at?->format('d M Y H:i:s') }}</td>
                    <td class="small">
                        <strong>{{ $att->user?->name ?? 'User #' . $att->user_id }}</strong>
                        <div class="text-muted">{{ $att->user?->email ?? '' }}</div>
                    </td>
                    <td class="small">{{ $att->eventItem?->varianLayanan?->tipeLayanan?->produk?->nama_produk ?? ('Item #' . $att->id_event_item) }}</td>
                    <td>
                        @if($att->status === 'won')
                            <span class="dash-badge dash-badge-success">MENANG RP 0</span>
                        @elseif($att->status === 'reserved')
                            <span class="dash-badge dash-badge-info">RESERVASI BAYAR</span>
                        @elseif($att->status === 'rejected_bot')
                            <span class="dash-badge dash-badge-danger">DITOLAK (BOT/TOKEN)</span>
                        @else
                            <span class="dash-badge dash-badge-warning">{{ strtoupper($att->status) }}</span>
                        @endif
                    </td>
                    <td class="small text-nowrap">{{ $att->elapsed_ms !== null ? (number_format($att->elapsed_ms) . ' ms') : '-' }}</td>
                    <td class="small text-nowrap">
                        <code>{{ $att->ip_address ?? '-' }}</code>
                        @if($att->pembelian)
                            <div class="text-muted">{{ $att->pembelian->order_id }}</div>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
