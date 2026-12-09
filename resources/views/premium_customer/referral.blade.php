@extends('layout')

@section('title', 'Ajak Teman & Program Referral')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/customer-referral.css') }}">
@endpush

@section('content')

<div class="referral-container">

    <!-- HERO CARD -->
    <div class="referral-hero-card mb-4">
        <div class="row align-items-center">
            <div class="col-12 col-lg-7 mb-4 mb-lg-0">
                <span class="referral-badge">
                    <i class="bi bi-people-fill" aria-hidden="true"></i> Program Referral Tier Boost
                </span>
                <h1 class="referral-heading">Ajak Teman, Naik Tier Lebih Cepat</h1>
                <p class="referral-lead">
                    Bagikan kode referral Anda kepada teman. Setiap kali teman mendaftar dan menyelesaikan <strong>transaksi pertamanya</strong>, Anda otomatis mendapatkan bonus akumulasi belanja sebesar <strong class="bonus-highlight">Rp {{ number_format($bonusAmount, 0, ',', '.') }}</strong> untuk mempercepat naik level membership.
                </p>
            </div>

            <div class="col-12 col-lg-5">
                <div class="referral-code-box">
                    <span class="stat-title d-block mb-1">Kode Referral Anda</span>
                    <div class="code-display mb-3" id="refCodeText">{{ $customer->kode_referral }}</div>

                    <div class="share-input-group">
                        <label for="shareUrlInput" class="sr-only">Tautan Referral Anda</label>
                        <input type="text" id="shareUrlInput" class="form-control" value="{{ $shareUrl }}" readonly>
                        <button class="btn-copy-lg" type="button" onclick="copyShareUrl()">
                            <i class="bi bi-clipboard" aria-hidden="true"></i> <span>Salin Link</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- STATS ROW -->
    <div class="row mb-4">
        <div class="col-12 col-md-4 mb-3 mb-md-0">
            <div class="stat-card-subtle">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="stat-title">Total Teman Diajak</span>
                    <i class="bi bi-people-fill text-muted" style="font-size: 1.15rem;" aria-hidden="true"></i>
                </div>
                <div class="stat-number-lg">{{ $referredCustomers->count() }} <span class="h6 font-weight-normal text-muted">Orang</span></div>
            </div>
        </div>

        <div class="col-12 col-md-4 mb-3 mb-md-0">
            <div class="stat-card-subtle">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="stat-title">Referral Sukses</span>
                    <i class="bi bi-patch-check-fill" style="font-size: 1.15rem; color: #15803d;" aria-hidden="true"></i>
                </div>
                <div class="stat-number-lg" style="color: #15803d;">{{ $customer->jumlah_referral_sukses }} <span class="h6 font-weight-normal text-muted">Orang</span></div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="stat-card-featured">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="stat-title">Total Bonus Akumulasi</span>
                    <i class="bi bi-award-fill" style="font-size: 1.15rem; color: #5417d7;" aria-hidden="true"></i>
                </div>
                <div class="stat-number-featured">Rp {{ number_format($customer->jumlah_referral_sukses * $bonusAmount, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>

    <!-- TABLE / MOBILE CARD STACK -->
    <div class="referral-table-card">
        <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 8px;">
            <h2 class="h5 font-weight-bold text-dark mb-0">Daftar Teman Yang Anda Ajak</h2>
            <span class="dash-badge dash-badge-info">
                {{ $referredCustomers->count() }} Pengguna Terdaftar
            </span>
        </div>

        <table class="custom-table">
            <thead>
                <tr>
                    <th>Nama Teman</th>
                    <th>Email</th>
                    <th class="text-right">Status Transaksi Pertama</th>
                </tr>
            </thead>
            <tbody>
                @forelse($referredCustomers as $refCust)
                    @php
                        $hasCompletedFirst = $refCust->jumlah_referral_sukses > 0 || \App\Models\Pembelian::where('id_customer', $refCust->id)->where('status', \App\Enums\PembelianStatus::SUCCESS)->exists();
                    @endphp
                    <tr>
                        <td data-label="Nama Teman">
                            <strong class="text-dark">{{ $refCust->nama_customer ?? $refCust->user?->name ?? 'Pengguna Baru' }}</strong>
                        </td>
                        <td data-label="Email">
                            <span class="text-muted" style="word-break: break-all;">{{ $refCust->user?->email ?? '-' }}</span>
                        </td>
                        <td data-label="Status" class="text-md-right">
                            @if($hasCompletedFirst)
                                <span class="dash-badge dash-badge-success">
                                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i> Sukses (+Rp {{ number_format($bonusAmount, 0, ',', '.') }})
                                </span>
                            @else
                                <span class="dash-badge dash-badge-warning">
                                    <i class="bi bi-clock-history" aria-hidden="true"></i> Belum Berbelanja
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr class="empty-row">
                        <td colspan="3" class="text-center py-5 text-muted">
                            <i class="bi bi-people text-muted d-block mb-2" style="font-size: 2.25rem;" aria-hidden="true"></i>
                            Belum ada teman yang mendaftar menggunakan kode referral Anda.<br>
                            Bagikan link referral Anda untuk mulai mengumpulkan bonus.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>

<script>
    function copyShareUrl() {
        var copyText = document.getElementById("shareUrlInput");
        if (!copyText) return;
        copyText.select();
        copyText.setSelectionRange(0, 99999);

        var onSuccess = function() {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: "Link Tersalin",
                    text: "Link referral berhasil disalin ke clipboard.",
                    icon: "success",
                    timer: 2000,
                    showConfirmButton: false
                });
            }
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(copyText.value).then(onSuccess).catch(function() {
                document.execCommand('copy');
                onSuccess();
            });
        } else {
            document.execCommand('copy');
            onSuccess();
        }
    }
</script>

@endsection
