@extends('layout')

@section('title', $event->nama_event . ' - Event Promo')
@section('meta_description', $event->tagline ?: ('Promo spesial ' . $event->nama_event . ' di Lapaktifikasi.'))

@section('content')
@php
    $isLive = $phase === 'live';
    $countdownTarget = $isLive ? $event->selesai_pada : $event->mulai_pada;
    $accent = $event->accent_color ?: '#5417D7';
@endphp

<div class="shop-container" style="max-width: 1140px; margin: 0 auto;">
    @if(session('success'))
        <div class="alert border-0 rounded-lg mb-4" role="status" style="background: #F0FDF4; color: #15803D; font-weight: 600;">
            <i class="bi bi-check-circle-fill mr-1" aria-hidden="true"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="alert border-0 rounded-lg mb-4" role="alert" style="background: #FEF2F2; color: #B91C1C; font-weight: 600;">
            <i class="bi bi-exclamation-triangle-fill mr-1" aria-hidden="true"></i> {{ session('error') }}
        </div>
    @endif

    <!-- HERO EVENT -->
    <section class="bg-white border mb-4 overflow-hidden" style="border-radius: 18px; border-top: 5px solid {{ $accent }} !important;">
        @if($event->banner_image && file_exists(public_path($event->banner_image)))
            <div style="max-height: 280px; overflow: hidden; background: #F8FAFC;">
                <img src="{{ asset($event->banner_image) }}" alt="Banner {{ $event->nama_event }}" class="w-100" style="object-fit: cover; max-height: 280px;">
            </div>
        @endif

        <div class="p-4 p-md-5">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-stretch align-items-lg-center" style="gap: 20px;">
                <div style="min-width: 0; flex: 1;">
                    <div class="d-flex flex-wrap align-items-center mb-2" style="gap: 8px;">
                        @if($isLive)
                            <span style="padding: 5px 12px; border-radius: 999px; background: #F0FDF4; color: #15803D; font-size: 0.78rem; font-weight: 700;">
                                <i class="bi bi-lightning-charge-fill mr-1" aria-hidden="true"></i> Sedang Berlangsung
                            </span>
                        @elseif($phase === 'upcoming_teaser')
                            <span style="padding: 5px 12px; border-radius: 999px; background: #EDE9FE; color: #4312AD; font-size: 0.78rem; font-weight: 700;">
                                <i class="bi bi-calendar-event mr-1" aria-hidden="true"></i> Segera Dimulai
                            </span>
                        @else
                            <span style="padding: 5px 12px; border-radius: 999px; background: #FEF3C7; color: #92400E; font-size: 0.78rem; font-weight: 700;">
                                Pratinjau Admin ({{ ucfirst($phase) }})
                            </span>
                        @endif
                        <span style="padding: 5px 12px; border-radius: 999px; background: #F8FAFC; border: 1px solid #E5E7EB; color: #4B5563; font-size: 0.78rem; font-weight: 600;">
                            {{ $event->tipeLabel() }}
                        </span>
                    </div>

                    <h1 class="h3 font-weight-bold mb-2" style="color: #111827;">{{ $event->nama_event }}</h1>
                    @if($event->tagline)
                        <p class="mb-2" style="color: #111827; font-weight: 600; font-size: 0.98rem;">{{ $event->tagline }}</p>
                    @endif
                    @if($event->deskripsi)
                        <p class="mb-0 small" style="color: #4B5563; line-height: 1.6;">{{ $event->deskripsi }}</p>
                    @endif
                </div>

                <div class="d-flex flex-column" style="gap: 10px; min-width: 240px;">
                    @if($countdownTarget)
                        <div class="lp-event-countdown text-center p-3 rounded-lg border"
                             data-target-iso="{{ $countdownTarget->toIso8601String() }}"
                             style="background: #F8FAFC; border-radius: 12px;">
                            <div style="font-size: 0.72rem; font-weight: 700; color: #4B5563; text-transform: uppercase;">
                                {{ $isLive ? 'Berakhir Dalam' : 'Dimulai Dalam' }}
                            </div>
                            <div class="lp-event-countdown-val mt-1" style="font-size: 1.45rem; font-weight: 800; color: #111827; font-variant-numeric: tabular-nums;">
                                --:--:--
                            </div>
                            <div class="small mt-1" style="color: #4B5563;">
                                {{ $event->mulai_pada?->format('d M Y H:i') }} s.d. {{ $event->selesai_pada?->format('d M Y H:i') }} WIB
                            </div>
                        </div>
                    @endif

                    <!-- Tombol Ingatkan Saya -->
                    @if(!$isLive)
                        @auth
                            @if($userReminder)
                                <form action="{{ route('event.unremind', $event->id_event) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn font-weight-bold btn-block" style="min-height: 46px; border-radius: 12px; background: #F0FDF4; color: #15803D; border: 1px solid #BBF7D0;">
                                        <i class="bi bi-bell-fill mr-1" aria-hidden="true"></i> Pengingat Aktif (Batalkan)
                                    </button>
                                </form>
                            @else
                                <form action="{{ route('event.remind', $event->id_event) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="channel" value="both">
                                    <button type="submit" class="btn font-weight-bold text-white btn-block" style="min-height: 46px; border-radius: 12px; background: #5417D7;">
                                        <i class="bi bi-bell mr-1" aria-hidden="true"></i> Ingatkan Saya Saat Mulai
                                    </button>
                                </form>
                            @endif
                        @else
                            <a href="{{ route('login', ['redirect' => route('event.show', ['slug' => $event->slug])]) }}"
                               class="btn font-weight-bold text-white btn-block"
                               style="min-height: 46px; border-radius: 12px; background: #5417D7; display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
                                <i class="bi bi-bell" aria-hidden="true"></i> Masuk untuk Aktifkan Pengingat
                            </a>
                        @endauth
                        <div class="small text-center" style="color: #4B5563;">
                            {{ $event->reminders_count }} pengguna sudah mengaktifkan pengingat.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <!-- SEKSI VOUCHER DROP TERJADWAL -->
    @if($vouchers->isNotEmpty())
    <section class="mb-5" aria-label="Voucher Drop Event">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 8px;">
            <div>
                <h2 class="h5 font-weight-bold mb-0" style="color: #111827;">Voucher Drop Eksklusif</h2>
                <p class="small mb-0" style="color: #4B5563;">Klaim cepat kode voucher saat sesi drop dibuka, lalu gunakan saat checkout.</p>
            </div>
        </div>

        <div class="row">
            @foreach($vouchers as $v)
                @php
                    $now = now();
                    $isUpcomingV = $v->berlaku_dari && $now->lt($v->berlaku_dari);
                    $isExpiredV = $v->berlaku_sampai && $now->gt($v->berlaku_sampai);
                    $isSoldOutV = $v->kuota_total !== null && $v->kuota_terpakai >= $v->kuota_total;
                    $isClaimedV = in_array($v->id_voucher, $claimedVoucherIds, true);
                    $discText = $v->tipe_diskon === 'persen'
                        ? ('Diskon ' . (float) $v->nilai_diskon . '%')
                        : ('Potongan Rp ' . number_format((float) $v->nilai_diskon, 0, ',', '.'));
                @endphp
                <div class="col-12 col-md-6 col-lg-4 mb-3">
                    <div class="bg-white border p-3 h-100 d-flex flex-column justify-content-between" style="border-radius: 14px;">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span style="padding: 3px 9px; border-radius: 6px; background: #EDE9FE; color: #4312AD; font-size: 0.72rem; font-weight: 700;">
                                    {{ $v->drop_label ?: 'Voucher Event' }}
                                </span>
                                <code class="font-weight-bold" style="color: #111827; font-size: 0.9rem;">{{ $v->kode }}</code>
                            </div>

                            <div class="h5 font-weight-bold mb-1" style="color: #111827;">{{ $discText }}</div>
                            <div class="small mb-2" style="color: #4B5563;">
                                Min. belanja Rp {{ number_format((float) $v->minimal_transaksi, 0, ',', '.') }}
                                @if($v->tipe_diskon === 'persen' && $v->maksimal_potongan)
                                    | Maks. Rp {{ number_format((float) $v->maksimal_potongan, 0, ',', '.') }}
                                @endif
                            </div>
                            <div class="small mb-3" style="color: #4B5563;">
                                @if($isUpcomingV)
                                    Dibuka: <strong>{{ $v->berlaku_dari->format('d M H:i') }} WIB</strong>
                                @else
                                    Berlaku s.d. {{ $v->berlaku_sampai?->format('d M H:i') }} WIB
                                @endif
                                @if($v->kuota_total)
                                    | Sisa {{ max(0, $v->kuota_total - $v->kuota_terpakai) }}/{{ $v->kuota_total }}
                                @endif
                            </div>
                        </div>

                        <div>
                            @if($isUpcomingV)
                                <button type="button" class="btn btn-light border font-weight-bold btn-block" style="min-height: 44px; border-radius: 10px; color: #4B5563;" disabled>
                                    Dibuka {{ $v->berlaku_dari->format('H:i') }} WIB
                                </button>
                            @elseif($isExpiredV || $isSoldOutV)
                                <button type="button" class="btn btn-light border font-weight-bold btn-block" style="min-height: 44px; border-radius: 10px; color: #4B5563;" disabled>
                                    {{ $isSoldOutV ? 'Kuota Habis' : 'Berakhir' }}
                                </button>
                            @elseif($isClaimedV)
                                <button type="button" class="btn font-weight-bold btn-block"
                                        style="min-height: 44px; border-radius: 10px; background: #F0FDF4; color: #15803D; border: 1px solid #BBF7D0;"
                                        onclick="lpCopyVoucherCode('{{ $v->kode }}', this)">
                                    <i class="bi bi-check2-circle mr-1" aria-hidden="true"></i> Sudah Diklaim (Salin Kode)
                                </button>
                            @else
                                @auth
                                    <form action="{{ route('event.voucher.claim', [$event->id_event, $v->id_voucher]) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn font-weight-bold text-white btn-block" style="min-height: 44px; border-radius: 10px; background: #5417D7;">
                                            Klaim Cepat Voucher
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('login', ['redirect' => route('event.show', ['slug' => $event->slug])]) }}"
                                       class="btn font-weight-bold text-white btn-block"
                                       style="min-height: 44px; border-radius: 10px; background: #5417D7; display: inline-flex; align-items: center; justify-content: center;">
                                        Masuk untuk Klaim
                                    </a>
                                @endauth
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
    @endif

    <!-- SEKSI PRODUK FLASH SALE HARGA CORET -->
    <section aria-label="Produk Flash Sale Event">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 8px;">
            <div>
                <h2 class="h5 font-weight-bold mb-0" style="color: #111827;">
                    {{ $isLive ? 'Flash Sale Harga Coret' : 'Pratinjau Produk Flash Sale' }}
                </h2>
                <p class="small mb-0" style="color: #4B5563;">
                    @if($isLive)
                        Pilih produk di bawah ini untuk langsung mendapatkan harga promo Event secara otomatis saat checkout.
                    @else
                        Harga promo di bawah akan aktif otomatis tepat saat hitungan mundur berakhir.
                    @endif
                </p>
            </div>
            @if(!$event->allow_voucher_stacking)
                <span style="padding: 5px 10px; border-radius: 8px; background: #FEF3C7; color: #92400E; font-size: 0.78rem; font-weight: 700;">
                    Harga Flash Sale tidak digabung dengan voucher lain
                </span>
            @endif
        </div>

        <div class="row">
            @forelse($items as $item)
                @php
                    $varian = $item->varianLayanan;
                    $produk = $varian?->tipeLayanan?->produk;
                    $isDigital = $produk?->tipe_produk === 'digital';
                    $stokTersedia = $isDigital ? 999 : (int) ($stockMap[$item->id_varian] ?? 0);
                    $remainingQuota = $item->remainingQuota();
                    $canBuy = $isLive && $remainingQuota > 0 && $stokTersedia > 0;
                    $progressPct = $item->soldProgressPercent();
                @endphp
                <div class="col-12 col-sm-6 col-lg-4 mb-4">
                    <article class="bg-white border h-100 d-flex flex-column justify-content-between overflow-hidden" style="border-radius: 16px;">
                        <div>
                            <div class="position-relative" style="height: 165px; background: #F8FAFC; overflow: hidden;">
                                @if($produk && $produk->gambar && \App\Support\MediaUrl::exists('assets/img/produk_premium/' . $produk->gambar))
                                    <img src="{{ \App\Support\MediaUrl::optimized('assets/img/produk_premium/' . $produk->gambar) }}"
                                         alt="{{ $produk->nama_produk }}"
                                         class="w-100 h-100" style="object-fit: cover;" loading="lazy">
                                @else
                                    <div class="w-100 h-100 d-flex flex-column align-items-center justify-content-center" style="color: #4B5563;">
                                        <i class="bi bi-box-seam" style="font-size: 2rem;" aria-hidden="true"></i>
                                        <span class="small mt-1">{{ $isDigital ? 'Produk Digital' : 'Akun Premium' }}</span>
                                    </div>
                                @endif
                                @if($item->discountPercent() > 0)
                                    <span class="position-absolute" style="top: 10px; left: 10px; padding: 4px 10px; border-radius: 8px; background: #B91C1C; color: #FFFFFF; font-size: 0.78rem; font-weight: 800;">
                                        -{{ $item->discountPercent() }}%
                                    </span>
                                @endif
                                <span class="position-absolute" style="top: 10px; right: 10px; padding: 4px 9px; border-radius: 8px; background: #111827; color: #FFFFFF; font-size: 0.72rem; font-weight: 700;">
                                    Maks. {{ $item->max_per_customer }}/akun
                                </span>
                            </div>

                            <div class="p-3">
                                <div class="small font-weight-bold mb-1" style="color: #4B5563;">
                                    {{ $item->toko?->nama_toko ?? 'Official Store' }}
                                </div>
                                <h3 class="h6 font-weight-bold mb-1" style="color: #111827;">
                                    {{ $produk?->nama_produk ?? '-' }}
                                </h3>
                                <div class="small mb-3" style="color: #4B5563;">
                                    {{ $varian?->tipeLayanan?->nama_tipe }} - {{ $varian?->nama_varian }}
                                </div>

                                <div class="d-flex align-items-baseline flex-wrap mb-2" style="gap: 8px;">
                                    @if($item->isFreeDrop())
                                        <span style="font-size: 1.2rem; font-weight: 800; color: #15803D;">
                                            GRATIS (Rp 0)
                                        </span>
                                    @else
                                        <span style="font-size: 1.2rem; font-weight: 800; color: #4312AD;">
                                            Rp {{ number_format((float) $item->harga_promo, 0, ',', '.') }}
                                        </span>
                                    @endif
                                    <span class="small" style="color: #4B5563; text-decoration: line-through;">
                                        Rp {{ number_format((float) $item->harga_normal_snapshot, 0, ',', '.') }}
                                    </span>
                                    @if($item->isWarProtected())
                                        <span style="font-size: 0.72rem; font-weight: 800; padding: 3px 8px; border-radius: 6px; background: #EDE9FE; color: #4312AD;">
                                            WAR DROP
                                        </span>
                                    @endif
                                </div>

                                <!-- Progres Kuota -->
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between small font-weight-bold mb-1" style="color: #4B5563;">
                                        <span data-war-remaining="{{ $item->id_event_item }}">{{ $remainingQuota > 0 ? "Tersisa {$remainingQuota} / {$item->kuota_promo} slot" : 'Kuota Habis (0 tersisa)' }}</span>
                                        <span>{{ $item->kuota_terpakai }}/{{ $item->kuota_promo }} terjual</span>
                                    </div>
                                    <div style="height: 7px; border-radius: 999px; background: #E5E7EB; overflow: hidden;">
                                        <div style="height: 100%; width: {{ min(100, max(8, $progressPct)) }}%; background: {{ $remainingQuota > 0 ? '#5417D7' : '#9CA3AF' }}; border-radius: 999px;"></div>
                                    </div>
                                    @if($item->isWarProtected())
                                        <div class="small mt-2 px-2 py-1 rounded" data-war-winner-banner="{{ $item->id_event_item }}" style="background: #FEF3C7; color: #92400E; font-weight: 700;" @if(empty($item->war_winner_display_name)) hidden @endif>
                                            @if(!empty($item->war_winner_display_name))
                                                Dimenangkan oleh {{ $item->war_winner_display_name }}
                                                @if($item->war_elapsed_ms !== null)
                                                    dalam {{ str_replace('.', ',', (string) round($item->war_elapsed_ms / 1000, 2)) }} detik
                                                @endif
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="px-3 pb-3">
                            @if($item->isWarProtected())
                                @if($remainingQuota <= 0 || $phase === 'ended')
                                    <button type="button"
                                            class="btn btn-light border font-weight-bold btn-block"
                                            data-war-claim-btn
                                            data-item-id="{{ $item->id_event_item }}"
                                            data-war-state="{{ $phase === 'ended' ? 'ended' : 'sold_out' }}"
                                            style="min-height: 46px; border-radius: 10px; color: #4B5563;"
                                            disabled>
                                        {{ $phase === 'ended' ? 'Sesi War Berakhir' : 'Kuota Drop Habis' }}
                                    </button>
                                @elseif(!auth()->check())
                                    <a href="{{ route('login') }}"
                                       class="btn font-weight-bold text-white btn-block"
                                       style="min-height: 46px; border-radius: 10px; background: #5417D7; display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
                                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Login untuk Ikut War
                                    </a>
                                @else
                                    <button type="button"
                                            class="btn font-weight-bold text-white btn-block"
                                            data-war-claim-btn
                                            data-item-id="{{ $item->id_event_item }}"
                                            data-war-state="{{ $isLive ? 'live' : 'upcoming' }}"
                                            data-label-locked="Terkunci Hingga {{ $event->mulai_pada?->format('H:i') }} WIB"
                                            data-label-live="{{ $item->isFreeDrop() ? 'Klaim Gratis Rp 0 Sekarang' : 'Amankan Promo (Bayar ' . $item->effectivePaymentTtlMinutes() . ' Menit)' }}"
                                            style="min-height: 46px; border-radius: 10px; background: #5417D7;"
                                            @if(!$isLive) disabled @endif>
                                        {{ $isLive ? ($item->isFreeDrop() ? 'Klaim Gratis Rp 0 Sekarang' : 'Amankan Promo (Bayar ' . $item->effectivePaymentTtlMinutes() . ' Menit)') : 'Terkunci Hingga ' . $event->mulai_pada?->format('H:i') . ' WIB' }}
                                    </button>
                                @endif
                            @elseif($canBuy && $produk)
                                <a href="{{ $produk->url_publik }}"
                                   class="btn font-weight-bold text-white btn-block"
                                   style="min-height: 44px; border-radius: 10px; background: #5417D7; display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
                                    <i class="bi bi-bag-check-fill" aria-hidden="true"></i> Beli Harga Promo
                                </a>
                            @elseif(!$isLive && $produk)
                                <a href="{{ $produk->url_publik }}"
                                   class="btn btn-outline-primary font-weight-bold btn-block"
                                   style="min-height: 44px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center;">
                                    Lihat Detail Produk
                                </a>
                            @else
                                <button type="button" class="btn btn-light border font-weight-bold btn-block" style="min-height: 44px; border-radius: 10px; color: #4B5563;" disabled>
                                    {{ $remainingQuota <= 0 ? 'Kuota Flash Sale Habis' : 'Stok Habis' }}
                                </button>
                            @endif
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="bg-white border p-5 text-center" style="border-radius: 16px;">
                        <p class="mb-0" style="color: #4B5563;">Belum ada produk Flash Sale yang ditayangkan untuk event ini.</p>
                    </div>
                </div>
            @endforelse
        </div>

        @if(!empty($turnstileEnabled) && !empty($turnstileSiteKey) && $items->contains(fn ($it) => $it->isWarProtected()))
            <div class="mt-4 p-3 bg-white border rounded-lg d-flex flex-column flex-md-row align-items-center justify-content-between" style="gap: 12px; border-radius: 14px;">
                <div>
                    <div class="font-weight-bold text-dark small">Verifikasi Keamanan Anti-Bot (Cloudflare Turnstile)</div>
                    <div class="small text-muted">Selesaikan verifikasi sekali sebelum menekan tombol Klaim War agar permintaan Anda langsung diproses.</div>
                </div>
                <div id="lp-war-turnstile"></div>
            </div>
        @endif
    </section>
</div>

@if(!empty($turnstileEnabled) && !empty($turnstileSiteKey))
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit" async defer></script>
@endif
<script>
window.LP_WAR_CONFIG = {
    serverNowMs: {{ (int) ($serverNowMs ?? round(microtime(true) * 1000)) }},
    startsAtMs: {{ $event->mulai_pada ? $event->mulai_pada->getTimestampMs() : 0 }},
    endsAtMs: {{ $event->selesai_pada ? $event->selesai_pada->getTimestampMs() : 0 }},
    statusUrl: @json(route('war.status', $event->slug)),
    tokenUrlTemplate: @json(url('/api/war/token/__ID__')),
    claimUrlTemplate: @json(url('/api/war/claim/__ID__')),
    loginUrl: @json(route('login')),
    csrfToken: @json(csrf_token()),
    isAuthenticated: {{ auth()->check() ? 'true' : 'false' }},
    isCustomer: {{ (auth()->check() && (int) auth()->user()->role_id === 2) ? 'true' : 'false' }},
    turnstileEnabled: {{ !empty($turnstileEnabled) ? 'true' : 'false' }},
    turnstileSiteKey: @json($turnstileSiteKey ?? ''),
};
</script>
<script src="{{ asset('js/lp-war.js') }}?v={{ @filemtime(public_path('js/lp-war.js')) ?: 1 }}" defer></script>

<script>
function lpCopyVoucherCode(code, btn) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(code).then(function () {
            var old = btn.textContent;
            btn.textContent = 'Kode ' + code + ' Disalin!';
            setTimeout(function () { btn.textContent = old; }, 2200);
        });
    }
}
(function () {
    function formatRemaining(diffMs) {
        if (diffMs <= 0) return '00:00:00';
        var totalSec = Math.floor(diffMs / 1000);
        var days = Math.floor(totalSec / 86400);
        var hours = Math.floor((totalSec % 86400) / 3600);
        var mins = Math.floor((totalSec % 3600) / 60);
        var secs = totalSec % 60;
        var pad = function (n) { return String(n).padStart(2, '0'); };
        if (days > 0) {
            return days + ' Hari ' + pad(hours) + ':' + pad(mins) + ':' + pad(secs);
        }
        return pad(hours) + ':' + pad(mins) + ':' + pad(secs);
    }
    var eventZeroTriggered = false;
    var serverOffsetMs = (window.LP_WAR_CONFIG && window.LP_WAR_CONFIG.serverNowMs)
        ? (window.LP_WAR_CONFIG.serverNowMs - Date.now())
        : 0;

    function tick() {
        var now = (window.LpWar && typeof window.LpWar.serverNow === 'function')
            ? window.LpWar.serverNow()
            : (Date.now() + serverOffsetMs);
        document.querySelectorAll('.lp-event-countdown[data-target-iso]').forEach(function (el) {
            var target = Date.parse(el.getAttribute('data-target-iso'));
            var valEl = el.querySelector('.lp-event-countdown-val');
            if (!isNaN(target) && valEl) {
                var diff = target - now;
                valEl.textContent = formatRemaining(diff);
                if (diff <= 0 && !eventZeroTriggered) {
                    eventZeroTriggered = true;
                    // Anti thundering herd: aktifkan tombol langsung di client tanpa window.location.reload()
                    if (window.LpLive) {
                        window.LpLive.toast('Sesi Event baru saja dibuka! Tombol klaim sudah aktif.', 'success');
                    }
                    if (window.LpWar && typeof window.LpWar.refreshStatus === 'function') {
                        setTimeout(function () { window.LpWar.refreshStatus(); }, 400 + Math.floor(Math.random() * 900));
                    }
                }
            }
        });
    }
    tick();
    setInterval(tick, 1000);
})();
</script>
@endsection
