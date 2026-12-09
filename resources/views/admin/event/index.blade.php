@extends('layout')

@section('title', 'Kelola Event & Promo Tanggal Kembar')

@section('content')
<div class="dash-card">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-stretch align-items-lg-center pb-3 mb-4 border-bottom" style="gap: 14px;">
        <div>
            <h1 class="h4 font-weight-bold text-dark mb-1">Kelola Event &amp; Promo</h1>
            <p class="text-muted small mb-0">Atur promo Tanggal Kembar (1.1 s.d. 12.12), Payday, Flash Sale berkuota, Voucher Drop, dan moderasi produk Seller.</p>
        </div>

        <div class="d-flex flex-wrap" style="gap: 8px;">
            <a href="{{ route('admin.event.create', ['preset' => 'tanggal_kembar']) }}" class="btn btn-outline-primary font-weight-bold" style="min-height: 44px; border-radius: 10px; display: inline-flex; align-items: center; gap: 6px;">
                <i class="bi bi-calendar2-heart" aria-hidden="true"></i> Preset Tanggal Kembar
            </a>
            <a href="{{ route('admin.event.create', ['preset' => 'payday']) }}" class="btn btn-outline-secondary font-weight-bold" style="min-height: 44px; border-radius: 10px; display: inline-flex; align-items: center; gap: 6px;">
                <i class="bi bi-cash-stack" aria-hidden="true"></i> Preset Payday
            </a>
            <a href="{{ route('admin.event.create') }}" class="btn font-weight-bold text-white" style="min-height: 44px; border-radius: 10px; background: #5417D7; display: inline-flex; align-items: center; gap: 6px;">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Buat Event Baru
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

    <!-- Ringkasan Cepat -->
    <div class="row mb-4">
        <div class="col-12 col-sm-4 mb-3 mb-sm-0">
            <div class="p-3 rounded-lg border" style="background: #F8FAFC;">
                <div class="small font-weight-bold text-muted">Event Sedang Live</div>
                <div class="h4 font-weight-bold mb-0 mt-1" style="color: #15803D;">{{ $liveEventsCount }}</div>
            </div>
        </div>
        <div class="col-12 col-sm-4 mb-3 mb-sm-0">
            <div class="p-3 rounded-lg border" style="background: #F8FAFC;">
                <div class="small font-weight-bold text-muted">Antrean Moderasi Seller</div>
                <div class="h4 font-weight-bold mb-0 mt-1" style="color: {{ $pendingSubmissionsTotal > 0 ? '#92400E' : '#111827' }};">{{ $pendingSubmissionsTotal }}</div>
            </div>
        </div>
        <div class="col-12 col-sm-4">
            <div class="p-3 rounded-lg border" style="background: #F8FAFC;">
                <div class="small font-weight-bold text-muted">Total Event Terdaftar</div>
                <div class="h4 font-weight-bold mb-0 mt-1 text-dark">{{ $events->total() }}</div>
            </div>
        </div>
    </div>

    <!-- Mobile Card List (< 768px) -->
    <div class="d-md-none mobile-card-list">
        @forelse($events as $item)
            @php $phase = $item->phase(); @endphp
            <div class="mobile-data-card">
                <div class="mobile-data-card-head">
                    <div style="min-width: 0;">
                        <div class="font-weight-bold text-dark">{{ $item->nama_event }}</div>
                        <small class="text-muted">{{ $item->tipeLabel() }} | Prioritas {{ $item->priority }}</small>
                    </div>
                    <div class="flex-shrink-0">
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
                </div>
                <div class="mobile-data-card-row">
                    <span class="mobile-data-card-label">Periode</span>
                    <span class="mobile-data-card-value small">{{ $item->mulai_pada?->format('d M Y H:i') }} s.d. {{ $item->selesai_pada?->format('d M Y H:i') }}</span>
                </div>
                <div class="mobile-data-card-row">
                    <span class="mobile-data-card-label">Produk &amp; Voucher</span>
                    <span class="mobile-data-card-value small">{{ $item->approved_items_count }} tayang, {{ $item->pending_items_count }} pending, {{ $item->vouchers_count }} voucher</span>
                </div>
                <div class="mobile-data-card-actions">
                    <a href="{{ route('admin.event.show', $item->id_event) }}" class="btn font-weight-bold text-white" style="border-radius: 10px; background: #5417D7;">
                        Kelola &amp; Moderasi
                    </a>
                    <a href="{{ route('admin.event.edit', $item->id_event) }}" class="btn btn-outline-secondary font-weight-bold" style="border-radius: 10px;">
                        Edit
                    </a>
                </div>
            </div>
        @empty
            <div class="text-center text-muted py-5">
                <i class="bi bi-calendar2-event d-block mb-2" style="font-size: 2rem;" aria-hidden="true"></i>
                Belum ada Event Promo. Gunakan tombol Preset Tanggal Kembar di atas untuk membuat event pertama dalam 1 klik.
            </div>
        @endforelse
    </div>

    <!-- Desktop Table (>= 768px) -->
    <div class="d-none d-md-block dash-table-wrapper">
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Event</th>
                    <th>Jadwal Aktif</th>
                    <th>Status Fase</th>
                    <th>Item Flash Sale</th>
                    <th>Voucher &amp; Pengingat</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($events as $item)
                    @php $phase = $item->phase(); @endphp
                    <tr>
                        <td>
                            <div class="font-weight-bold text-dark">{{ $item->nama_event }}</div>
                            <small class="text-muted">
                                {{ $item->tipeLabel() }} | <code>/event/{{ $item->slug }}</code> | Prioritas {{ $item->priority }}
                            </small>
                        </td>
                        <td class="small text-nowrap">
                            <div><strong>Mulai:</strong> {{ $item->mulai_pada?->format('d M Y H:i') }}</div>
                            <div><strong>Selesai:</strong> {{ $item->selesai_pada?->format('d M Y H:i') }}</div>
                            @if($item->teaser_mulai_pada)
                                <div class="text-muted">Teaser: {{ $item->teaser_mulai_pada->format('d M Y H:i') }}</div>
                            @endif
                        </td>
                        <td>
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
                        </td>
                        <td class="small">
                            <div><strong>{{ $item->approved_items_count }}</strong> Disetujui</div>
                            @if($item->pending_items_count > 0)
                                <div style="color: #92400E; font-weight: 700;">{{ $item->pending_items_count }} Menunggu Moderasi</div>
                            @endif
                        </td>
                        <td class="small">
                            <div>{{ $item->vouchers_count }} Voucher Drop</div>
                            <div class="text-muted">{{ $item->reminders_count }} Pengingat Aktif</div>
                        </td>
                        <td class="text-center text-nowrap">
                            <a href="{{ route('admin.event.show', $item->id_event) }}" class="btn btn-sm font-weight-bold text-white" style="background: #5417D7; min-height: 36px;">
                                <i class="bi bi-sliders mr-1" aria-hidden="true"></i> Kelola
                            </a>
                            <a href="{{ route('admin.event.edit', $item->id_event) }}" class="btn btn-sm btn-outline-secondary font-weight-bold ml-1" style="min-height: 36px;">
                                Edit
                            </a>
                            <form action="{{ route('admin.event.toggle_status', $item->id_event) }}" method="POST" class="d-inline ml-1">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-primary font-weight-bold" style="min-height: 36px;">
                                    {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            Belum ada Event Promo. Klik <strong>Preset Tanggal Kembar</strong> atau <strong>Buat Event Baru</strong> untuk memulai.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($events->hasPages())
        <div class="mt-4 d-flex justify-content-center">
            {{ $events->links() }}
        </div>
    @endif
</div>
@endsection
