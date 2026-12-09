@extends('layout')

@section('title', 'Badge Reputasi Toko')

@section('content')
<div>
    <div class="mb-4">
        <h1 class="h3 font-weight-bold text-dark mb-1">Badge Reputasi Toko</h1>
        <p class="text-muted small mb-0">Lihat pencapaian badge toko Anda dan progress menuju kriteria berikutnya.</p>
    </div>

    <div class="row">
        @foreach($badgeProgress as $item)
        @php
            $b = $item['badge'];
            $isOwned = $item['is_owned'];
            $percent = $item['percent'];
            $progressText = $item['progress_text'];
        @endphp
        <div class="col-12 col-sm-6 col-lg-4 col-xl-3 mb-4">
            <div class="dash-card h-100 d-flex flex-column" style="{{ $isOwned ? 'background: #faf8ff; border-color: #c4b5fd;' : '' }}">
                <div class="d-flex align-items-start justify-content-between flex-wrap mb-3" style="gap: 10px;">
                    <div class="d-flex align-items-center" style="gap: 10px; min-width: 0;">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 42px; height: 42px; background: {{ $isOwned ? '#5417d7' : '#e5e7eb' }}; color: {{ $isOwned ? '#ffffff' : '#4b5563' }}; font-size: 1.15rem;">
                            <i class="bi {{ $isOwned ? 'bi-patch-check-fill' : 'bi-shield-lock-fill' }}" aria-hidden="true"></i>
                        </div>
                        <div style="min-width: 0;">
                            <h2 class="h6 font-weight-bold mb-0 text-dark" style="word-break: break-word;">{{ $b->nama_badge }}</h2>
                            <small class="text-muted">{{ ucfirst(str_replace('_', ' ', $b->kriteria_tipe)) }}</small>
                        </div>
                    </div>
                    <div class="flex-shrink-0">
                        @if($isOwned)
                            <span class="dash-badge dash-badge-success"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Dimiliki</span>
                        @else
                            <span class="dash-badge" style="background: #f1f5f9; color: #475569;"><i class="bi bi-lock-fill" aria-hidden="true"></i> Belum</span>
                        @endif
                    </div>
                </div>

                <p class="text-muted small mb-3 flex-grow-1" style="line-height: 1.55;">
                    {{ $b->deskripsi }}
                </p>

                <div class="mt-auto">
                    <div class="d-flex justify-content-between align-items-center small mb-1">
                        <span class="font-weight-bold text-muted">Progress Kriteria</span>
                        <span class="font-weight-bold text-dark">{{ $percent }}%</span>
                    </div>

                    <div class="progress mb-2" style="height: 8px; border-radius: 9999px; background: #e5e7eb;" role="progressbar" aria-valuenow="{{ (int) $percent }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar" style="width: {{ min(100, max(0, (float) $percent)) }}%; border-radius: 9999px; background-color: {{ $isOwned ? '#5417d7' : '#0369a1' }};"></div>
                    </div>

                    <div class="small text-muted">
                        <i class="bi bi-info-circle mr-1" aria-hidden="true"></i> {{ $progressText }}
                    </div>

                    @if($isOwned && $item['diperoleh_pada'])
                    <div class="small mt-2 font-weight-bold" style="color: #15803d;">
                        <i class="bi bi-calendar-check mr-1" aria-hidden="true"></i> Diperoleh: {{ \Carbon\Carbon::parse($item['diperoleh_pada'])->format('d M Y') }}
                    </div>
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endsection
