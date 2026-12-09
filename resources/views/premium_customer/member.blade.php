@extends('layout')

@section('title', 'Level & Keuntungan Saya')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/customer-member.css') }}">
@endpush

@section('content')

@if($error = Session::get('error'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ title: "Gagal", text: @json($error), icon: "error" });
        }
    });
</script>
@endif

@if($success = Session::get('success'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ title: "Berhasil", text: @json($success), icon: "success" });
        }
    });
</script>
@endif

@php
    $tierCurrent = $progressInfo['tier_saat_ini'];
    $tierNext = $progressInfo['tier_berikutnya'];
    $sisaNominal = $progressInfo['sisa_nominal'];
    $progressPercent = $progressInfo['persentase_progress'];
    $totalBelanja = (float) $customer->total_belanja_akumulasi;
    $targetThreshold = $tierNext ? (float) $tierNext->minimal_belanja : $totalBelanja;
@endphp

<div class="member-container">

    <!-- HERO CARD: TIER STATUS & PROGRESS GAUGE -->
    <div class="member-hero-card mb-4">
        <div class="hero-top-flex">
            <div style="min-width: 0;">
                <span class="tier-badge-pill">
                    <i class="bi bi-award-fill" aria-hidden="true"></i>
                    Level {{ $tierCurrent?->nama_tier ?? 'Bronze' }}
                </span>
                <h1 class="tier-title-name">{{ $customer->nama_customer ?? 'Pelanggan Setia' }}</h1>
                <div class="member-meta-chips">
                    @if($customer->kode_referral)
                    <span class="referral-chip">
                        <i class="bi bi-ticket-perforated" aria-hidden="true"></i> Referral: {{ $customer->kode_referral }}
                    </span>
                    @endif
                    <span class="cashback-chip">
                        <i class="bi bi-percent" aria-hidden="true"></i> Cashback Tier: {{ (float) ($tierCurrent?->benefit_cashback_persen ?? 0) }}%
                    </span>
                </div>
            </div>

            <div class="hero-amount-block">
                <span class="hero-amount-label">Total Akumulasi Belanja</span>
                <div class="hero-amount-value mono-amount">
                    Rp {{ number_format($totalBelanja, 0, ',', '.') }}
                </div>
            </div>
        </div>

        <!-- PROGRESS BAR -->
        <div class="energy-gauge-wrapper">
            <div class="energy-gauge-labels">
                <span>Progress Level Membership</span>
                <span class="mono-amount">
                    Rp {{ number_format($totalBelanja, 0, ',', '.') }} /
                    @if($tierNext)
                        Rp {{ number_format($targetThreshold, 0, ',', '.') }}
                    @else
                        Level Maksimal
                    @endif
                </span>
            </div>
            <div class="energy-gauge-track" role="progressbar" aria-valuenow="{{ (int) $progressPercent }}" aria-valuemin="0" aria-valuemax="100">
                <div class="energy-gauge-fill" style="width: {{ min(100, max(0, (float) $progressPercent)) }}%;"></div>
            </div>
            <div class="progress-hint">
                @if($tierNext)
                    Belanja <strong class="mono-amount amount-accent">Rp {{ number_format($sisaNominal, 0, ',', '.') }}</strong> lagi untuk naik ke <strong>Level {{ $tierNext->nama_tier }}</strong>.
                @else
                    Selamat! Anda telah mencapai level tertinggi (<strong>{{ $tierCurrent?->nama_tier ?? 'Sultan' }}</strong>).
                @endif
            </div>
        </div>
    </div>

    <!-- TAB SWITCHER -->
    <div class="tab-nav-container" role="tablist" aria-label="Kategori informasi membership">
        <button type="button" class="tab-btn active" role="tab" aria-selected="true" aria-controls="tab-benefits" onclick="switchTab('tab-benefits', this)">
            <i class="bi bi-star-fill" aria-hidden="true"></i> Keuntungan Tier
        </button>
        <button type="button" class="tab-btn" role="tab" aria-selected="false" aria-controls="tab-vouchers" onclick="switchTab('tab-vouchers', this)">
            <i class="bi bi-ticket-detailed-fill" aria-hidden="true"></i> Voucher Saya
        </button>
        <button type="button" class="tab-btn" role="tab" aria-selected="false" aria-controls="tab-packs" onclick="switchTab('tab-packs', this)">
            <i class="bi bi-gift-fill" aria-hidden="true"></i> Paket Voucher Spesial
        </button>
    </div>

    <!-- TAB 1: KEUNTUNGAN TIER -->
    <div id="tab-benefits" class="tab-pane active" role="tabpanel">
        <div class="row">
            @foreach($allTiers as $t)
                @php
                    $isUnlocked = $tierCurrent && ($t->urutan <= $tierCurrent->urutan);
                    $isCurrent = $tierCurrent && ($t->id_tier === $tierCurrent->id_tier);
                    $benefits = is_array($t->benefit_deskripsi) ? $t->benefit_deskripsi : json_decode($t->benefit_deskripsi ?? '[]', true);
                @endphp
                <div class="col-12 col-sm-6 col-lg-4 col-xl-3 mb-4">
                    <div class="tier-card-item {{ $isUnlocked ? 'tier-card-unlocked' : 'tier-card-locked' }} {{ $isCurrent ? 'tier-card-current' : '' }}">
                        <div class="tier-card-head">
                            <div>
                                <span class="tier-order-badge">Tier {{ $t->urutan }}</span>
                                <h2 class="tier-name-heading">{{ $t->nama_tier }}</h2>
                            </div>
                            <div>
                                @if($isCurrent)
                                    <span class="tier-status-badge tier-status-current">
                                        <i class="bi bi-person-check-fill" aria-hidden="true"></i> Level Saat Ini
                                    </span>
                                @elseif($isUnlocked)
                                    <span class="tier-status-badge tier-status-unlocked">
                                        <i class="bi bi-check-circle-fill" aria-hidden="true"></i> Terbuka
                                    </span>
                                @else
                                    <span class="tier-status-badge tier-status-locked">
                                        <i class="bi bi-lock-fill" aria-hidden="true"></i> Belum Tercapai
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="tier-metrics-box">
                            <div class="mb-1">
                                Minimal Belanja: <strong class="mono-amount">Rp {{ number_format((float)$t->minimal_belanja, 0, ',', '.') }}</strong>
                            </div>
                            <div>
                                Cashback Transaksi: <strong class="mono-amount cashback-val">{{ (float)$t->benefit_cashback_persen }}%</strong>
                            </div>
                        </div>

                        <div class="benefits-list flex-grow-1">
                            @if(!empty($benefits))
                                @foreach($benefits as $b)
                                    <div class="benefit-item">
                                        <div class="benefit-icon-box {{ $isUnlocked ? 'benefit-icon-unlocked' : 'benefit-icon-locked' }}" aria-hidden="true">
                                            @if($isUnlocked)
                                                <i class="bi bi-check-lg"></i>
                                            @else
                                                <i class="bi bi-lock-fill"></i>
                                            @endif
                                        </div>
                                        <div class="benefit-text">{{ $b }}</div>
                                    </div>
                                @endforeach
                            @else
                                <div class="text-muted small">Akses fitur standar Lapaktifikasi.</div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- TAB 2: VOUCHER SAYA -->
    <div id="tab-vouchers" class="tab-pane" role="tabpanel">
        <div class="row">
            @forelse($vouchers as $v)
                @php
                    $alreadyClaimed = in_array($v->id_voucher, $claimedVoucherIds);
                @endphp
                <div class="col-12 col-sm-6 col-lg-4 col-xl-3 mb-4">
                    <div class="voucher-card">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap" style="gap: 6px;">
                                @if($v->scope === 'global')
                                    <span class="voucher-scope-global">Global Voucher</span>
                                @else
                                    <span class="voucher-scope-store">{{ $v->toko?->nama_toko ?? 'Toko Spesifik' }}</span>
                                @endif
                                <small class="text-muted mono-amount">
                                    Min. Rp {{ number_format((float)$v->minimal_transaksi, 0, ',', '.') }}
                                </small>
                            </div>

                            <div class="voucher-code">{{ $v->kode }}</div>

                            <div class="mt-3">
                                <div class="voucher-discount-title">
                                    Diskon {{ $v->tipe_diskon === 'persen' ? (float)$v->nilai_diskon . '%' : 'Rp ' . number_format((float)$v->nilai_diskon, 0, ',', '.') }}
                                </div>
                                @if($v->maksimal_potongan)
                                    <div class="text-muted small">Maksimal Potongan: Rp {{ number_format((float)$v->maksimal_potongan, 0, ',', '.') }}</div>
                                @endif
                                <div class="text-muted small mt-1">
                                    <i class="bi bi-clock-history mr-1" aria-hidden="true"></i> Valid s/d: {{ $v->berlaku_sampai ? $v->berlaku_sampai->format('d M Y') : 'Tanpa Batas' }}
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 pt-3 border-top">
                            @if($alreadyClaimed)
                                <button type="button" class="btn-claimed" disabled>
                                    <i class="bi bi-check2-all" aria-hidden="true"></i> Sudah Diklaim
                                </button>
                            @else
                                <form action="{{ route('premium.voucher.klaim', $v->id_voucher) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn-klaim">
                                        <i class="bi bi-ticket-perforated-fill" aria-hidden="true"></i> Klaim Voucher
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="dash-card text-center py-5">
                        <i class="bi bi-ticket-detailed text-muted d-block mb-3" style="font-size: 2.5rem;" aria-hidden="true"></i>
                        <h3 class="h5 font-weight-bold text-dark mb-1">Belum Ada Voucher Tersedia</h3>
                        <p class="text-muted small mb-0">Cek kembali secara berkala untuk mendapatkan voucher diskon menarik.</p>
                    </div>
                </div>
            @endforelse
        </div>
    </div>

    <!-- TAB 3: PAKET VOUCHER SPESIAL -->
    <div id="tab-packs" class="tab-pane" role="tabpanel">
        <div class="pack-highlight-card">
            <div class="mb-3">
                <i class="bi bi-gift-fill" style="font-size: 2.75rem; color: #5417d7;" aria-hidden="true"></i>
            </div>
            <h2 class="h4 font-weight-bold text-dark mb-2">Paket Voucher Spesial Member</h2>
            <p class="text-muted mx-auto mb-4" style="max-width: 540px; line-height: 1.6;">
                Tingkatkan terus level membership Anda untuk membuka <strong>Paket Voucher Spesial</strong> bulanan dengan potongan hingga 50% di toko favorit.
            </p>
            <div class="d-flex flex-wrap justify-content-center" style="gap: 10px;">
                <span class="pack-pill pack-pill-silver">
                    <i class="bi bi-gem" aria-hidden="true"></i> Silver Pack (1x Voucher/bln)
                </span>
                <span class="pack-pill pack-pill-gold">
                    <i class="bi bi-trophy-fill" aria-hidden="true"></i> Gold Pack (3x Voucher/bln)
                </span>
                <span class="pack-pill pack-pill-vip">
                    <i class="bi bi-award-fill" aria-hidden="true"></i> Sultan VIP Pack (Cashback Maksimal)
                </span>
            </div>
        </div>
    </div>

</div>

<script>
    function switchTab(tabId, btnElement) {
        document.querySelectorAll('.tab-pane').forEach(function(pane) {
            pane.classList.remove('active');
        });

        document.querySelectorAll('.tab-btn').forEach(function(btn) {
            btn.classList.remove('active');
            btn.setAttribute('aria-selected', 'false');
        });

        var target = document.getElementById(tabId);
        if (target) {
            target.classList.add('active');
        }
        if (btnElement) {
            btnElement.classList.add('active');
            btnElement.setAttribute('aria-selected', 'true');
        }
    }
</script>

@endsection
