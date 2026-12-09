@extends('layout')

@section('title', 'Ikut Event & Promo Tanggal Kembar')

@section('content')
<div class="dash-card mb-4">
    <div class="pb-3 mb-4 border-bottom">
        <h1 class="h4 font-weight-bold text-dark mb-1">Ikut Event &amp; Promo Platform</h1>
        <p class="text-muted small mb-0">Daftarkan varian produk toko Anda ke Event Tanggal Kembar atau Flash Sale untuk menjangkau lebih banyak pembeli. Komisi tetap dihitung dari harga promo Event.</p>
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

    <h2 class="h5 font-weight-bold text-dark mb-3">Event yang Sedang Menerima Pengajuan</h2>

    @forelse($openEvents as $event)
        @php $phase = $event->phase(); @endphp
        <div class="p-3 p-md-4 rounded-lg border mb-3" style="background: #F8FAFC;">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-3" style="gap: 10px;">
                <div>
                    <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                        <h3 class="h5 font-weight-bold text-dark mb-0">{{ $event->nama_event }}</h3>
                        <span class="dash-badge {{ $phase === 'live' ? 'dash-badge-success' : 'dash-badge-info' }}">
                            {{ $phase === 'live' ? 'Sedang Live' : 'Buka Pendaftaran' }}
                        </span>
                    </div>
                    <div class="small text-muted mt-1">
                        Periode: {{ $event->mulai_pada?->format('d M Y H:i') }} s.d. {{ $event->selesai_pada?->format('d M Y H:i') }} WIB |
                        Stacking Voucher: <strong>{{ $event->allow_voucher_stacking ? 'Ya' : 'Tidak (Margin Terlindungi)' }}</strong>
                    </div>
                </div>
                <a href="{{ route('event.show', ['slug' => $event->slug]) }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary font-weight-bold" style="min-height: 38px; display: inline-flex; align-items: center;">
                    Pratinjau Event
                </a>
            </div>

            <form action="{{ route('seller.event.submit', $event->id_event) }}" method="POST" class="bg-white p-3 rounded-lg border">
                @csrf
                <div class="row">
                    <div class="col-12 col-lg-5 form-group mb-2 mb-lg-0">
                        <label for="ev_{{ $event->id_event }}_varian" class="small font-weight-bold text-dark mb-1">Pilih Varian Produk Anda</label>
                        <select id="ev_{{ $event->id_event }}_varian" name="id_varian" class="form-control" style="min-height: 44px; border-radius: 10px;" required>
                            <option value="">-- Pilih Varian --</option>
                            @foreach($sellerVariants as $v)
                                @php
                                    $isDig = $v->tipeLayanan?->produk?->tipe_produk === 'digital';
                                    $sCount = $isDig ? 'Akses Digital' : ('Stok: ' . ($stokCounts[$v->id_varian] ?? 0));
                                @endphp
                                <option value="{{ $v->id_varian }}">
                                    {{ $v->tipeLayanan?->produk?->nama_produk }} - {{ $v->nama_varian }} (Normal Rp {{ number_format((float) $v->harga, 0, ',', '.') }} | {{ $sCount }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-lg-2 form-group mb-2 mb-lg-0">
                        <label for="ev_{{ $event->id_event }}_harga" class="small font-weight-bold text-dark mb-1">Harga Promo (Rp)</label>
                        <input type="number" id="ev_{{ $event->id_event }}_harga" name="harga_promo" min="1000" step="500" class="form-control" placeholder="25000" style="min-height: 44px; border-radius: 10px;" required>
                    </div>
                    <div class="col-6 col-lg-2 form-group mb-2 mb-lg-0">
                        <label for="ev_{{ $event->id_event }}_kuota" class="small font-weight-bold text-dark mb-1">Kuota Promo</label>
                        <input type="number" id="ev_{{ $event->id_event }}_kuota" name="kuota_promo" min="1" value="10" class="form-control" style="min-height: 44px; border-radius: 10px;" required>
                    </div>
                    <div class="col-6 col-lg-1 form-group mb-2 mb-lg-0">
                        <label for="ev_{{ $event->id_event }}_max" class="small font-weight-bold text-dark mb-1">Maks/Akun</label>
                        <input type="number" id="ev_{{ $event->id_event }}_max" name="max_per_customer" min="1" max="10" value="{{ $event->default_max_per_customer ?? 1 }}" class="form-control" style="min-height: 44px; border-radius: 10px;">
                    </div>
                    <div class="col-6 col-lg-2 d-flex align-items-end">
                        <button type="submit" class="btn font-weight-bold text-white btn-block" style="min-height: 44px; border-radius: 10px; background: #5417D7;">
                            Ajukan Varian
                        </button>
                    </div>
                </div>
            </form>
        </div>
    @empty
        <div class="text-center text-muted py-4 border rounded-lg" style="background: #F8FAFC;">
            Belum ada Event Promo yang dibuka oleh Admin saat ini.
        </div>
    @endforelse
</div>

<div class="dash-card">
    <h2 class="h5 font-weight-bold text-dark pb-2 mb-3 border-bottom">Riwayat Pengajuan Produk Anda ({{ $mySubmissions->count() }})</h2>
    <div class="dash-table-wrapper">
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Event</th>
                    <th>Produk &amp; Varian</th>
                    <th>Harga Promo</th>
                    <th>Kuota</th>
                    <th>Status Moderasi</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($mySubmissions as $sub)
                <tr>
                    <td class="font-weight-bold text-dark">{{ $sub->event?->nama_event ?? '-' }}</td>
                    <td>
                        <div class="font-weight-bold text-dark">{{ $sub->varianLayanan?->tipeLayanan?->produk?->nama_produk ?? '-' }}</div>
                        <small class="text-muted">{{ $sub->varianLayanan?->tipeLayanan?->nama_tipe }} - {{ $sub->varianLayanan?->nama_varian }}</small>
                    </td>
                    <td class="text-nowrap">
                        <span class="font-weight-bold" style="color: #4312AD;">Rp {{ number_format((float) $sub->harga_promo, 0, ',', '.') }}</span>
                        <small class="text-muted d-block" style="text-decoration: line-through;">Rp {{ number_format((float) $sub->harga_normal_snapshot, 0, ',', '.') }}</small>
                    </td>
                    <td class="small">{{ $sub->kuota_terpakai }} terjual / {{ $sub->kuota_promo }} slot</td>
                    <td>
                        @if($sub->status === 'approved')
                            <span class="dash-badge dash-badge-success">Disetujui</span>
                        @elseif($sub->status === 'pending')
                            <span class="dash-badge dash-badge-warning">Menunggu Moderasi</span>
                        @else
                            <span class="dash-badge dash-badge-danger">Ditolak</span>
                            @if($sub->rejection_reason)
                                <small class="d-block mt-1" style="color: #B91C1C;">Alasan: {{ $sub->rejection_reason }}</small>
                            @endif
                        @endif
                    </td>
                    <td class="text-center">
                        @if($sub->status === 'pending')
                            <form action="{{ route('seller.event.cancel', $sub->id_event_item) }}" method="POST" onsubmit="return confirm('Batalkan pengajuan ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger font-weight-bold" style="min-height: 36px;">Batalkan</button>
                            </form>
                        @else
                            <span class="small text-muted">-</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">Anda belum pernah mengajukan produk ke Event Promo.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
