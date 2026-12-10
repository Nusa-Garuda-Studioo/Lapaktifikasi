@extends('layouts.landing')

@php
    $siteName = isset($websiteSettings) && $websiteSettings->site_name ? $websiteSettings->site_name : 'Lapaktifikasi';
    $waNumber = isset($websiteSettings) && $websiteSettings->contact_phone
        ? preg_replace('/[^0-9]/', '', $websiteSettings->contact_phone)
        : '6287897600086';
    $waEventUrl = 'https://wa.me/' . $waNumber . '?text=' . rawurlencode('Halo Admin ' . $siteName . ', saya ingin info lengkap tentang Event 12.12 (Drop ChatGPT+ Gratis 100% dan Diskon App hingga 90%).');

    // Google Calendar links (WIB = UTC+7, 12 Desember 2026)
    $gcalMain = 'https://calendar.google.com/calendar/render?action=TEMPLATE&text=' . rawurlencode('Lapaktifikasi 12.12: Main Drop ChatGPT+ Gratis 100%') . '&dates=20261212T051200Z/20261212T061200Z&details=' . rawurlencode('Pantau sesi Main Drop ChatGPT+ Gratis 100% dan Diskon App hingga 90% di ' . url('/duabelas')) . '&location=' . rawurlencode(url('/duabelas'));
    $gcalSesi1 = 'https://calendar.google.com/calendar/render?action=TEMPLATE&text=' . rawurlencode('Lapaktifikasi 12.12: Pembukaan Diskon App Hingga 90%') . '&dates=20261211T170000Z/20261211T180000Z&details=' . rawurlencode('Promo 12.12 dibuka: Netflix, iQIYI, Prime Video, YouTube Premium, Spotify, CapCut Pro diskon hingga 90%. ' . url('/duabelas')) . '&location=' . rawurlencode(url('/duabelas'));
    $gcalSesi3 = 'https://calendar.google.com/calendar/render?action=TEMPLATE&text=' . rawurlencode('Lapaktifikasi 12.12: Final Drop & Flash Sale Penutup') . '&dates=20261212T130000Z/20261212T140000Z&details=' . rawurlencode('Sesi terakhir Drop Bonus dan Flash Sale 12.12 Lapaktifikasi. ' . url('/duabelas')) . '&location=' . rawurlencode(url('/duabelas'));

    $promoApps = [
        [
            'name' => 'Netflix',
            'category' => 'streaming',
            'category_label' => 'Streaming',
            'discount' => 'Diskon hingga 90%',
            'top' => true,
            'desc' => 'Nonton film dan serial favorit kualitas HD/4K dengan pengiriman akun otomatis dan garansi aktif.',
        ],
        [
            'name' => 'iQIYI',
            'category' => 'streaming',
            'category_label' => 'Streaming',
            'discount' => 'Diskon hingga 90%',
            'top' => true,
            'desc' => 'Akses VIP drama Asia, anime, dan variety show tanpa iklan dengan proses aktivasi cepat.',
        ],
        [
            'name' => 'Prime Video',
            'category' => 'streaming',
            'category_label' => 'Streaming',
            'discount' => 'Diskon hingga 85%',
            'top' => false,
            'desc' => 'Streaming serial orisinal dan film box office resmi, siap pakai langsung setelah pembayaran QRIS.',
        ],
        [
            'name' => 'YouTube Premium',
            'category' => 'streaming',
            'category_label' => 'Streaming',
            'discount' => 'Diskon hingga 80%',
            'top' => false,
            'desc' => 'Tonton video bebas iklan, putar di latar belakang, dan akses penuh YouTube Music.',
        ],
        [
            'name' => 'Spotify',
            'category' => 'kreatif',
            'category_label' => 'Musik & Kreatif',
            'discount' => 'Diskon hingga 80%',
            'top' => false,
            'desc' => 'Dengarkan musik dan podcast tanpa iklan dengan kualitas audio tinggi serta mode offline.',
        ],
        [
            'name' => 'CapCut Pro',
            'category' => 'kreatif',
            'category_label' => 'Musik & Kreatif',
            'discount' => 'Diskon hingga 85%',
            'top' => false,
            'desc' => 'Buka seluruh efek pro, auto-caption, dan ekspor resolusi tinggi untuk kebutuhan konten harian.',
        ],
    ];
@endphp

@section('title', 'Event 12.12 2026 - ChatGPT+ Gratis 100% & Diskon App Hingga 90% | ' . $siteName)
@section('meta_title', 'Event 12.12 2026 ' . $siteName . ': ChatGPT+ Gratis 100% & Diskon Hingga 90%')
@section('meta_description', 'Ikuti event 12.12 2026 di ' . $siteName . '. Main Prize ChatGPT+ Gratis 100%, bonus Canva Pro & Spotify gratis, serta diskon Netflix, iQIYI, Prime Video hingga 90%.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/duabelas.css') }}?v={{ file_exists(public_path('css/pages/duabelas.css')) ? filemtime(public_path('css/pages/duabelas.css')) : 1 }}">
@endpush

@section('content')
<div class="db-page">
    <!-- 1. HERO 12.12 -->
    <section class="db-hero" aria-labelledby="db-hero-title">
        <div class="db-container">
            <div class="db-hero-grid">
                <div>
                    <div class="db-hero-meta">
                        <i class="bi bi-calendar-event" aria-hidden="true"></i>
                        <span>12 Desember 2026 &middot; Event Akhir Tahun {{ $siteName }}</span>
                    </div>
                    <h1 id="db-hero-title" class="db-h1">
                        Pesta 12.12: <span class="db-h1-accent">ChatGPT+ Gratis 100%</span> &amp; Diskon App hingga 90%
                    </h1>
                    <p class="db-lead">
                        Siapkan akun {{ $siteName }} Anda untuk berburu hadiah gratis terbatas di jam drop 12.12 serta promo besar Netflix, iQIYI, Prime Video, dan aplikasi premium lainnya.
                    </p>
                    <div class="db-hero-actions">
                        @auth
                            <a href="{{ route('premium.katalog') }}" class="db-btn db-btn--ink">
                                <i class="bi bi-bag-fill" aria-hidden="true"></i>
                                Lihat Katalog Promo
                            </a>
                        @else
                            <a href="{{ url('/pendaftaran') }}" class="db-btn db-btn--ink">
                                <i class="bi bi-person-plus-fill" aria-hidden="true"></i>
                                Daftar Akun Gratis
                            </a>
                            <a href="{{ route('premium.katalog') }}" class="db-btn db-btn--outline">
                                Jelajahi Katalog
                            </a>
                        @endauth
                        <a href="#jadwal-drop" class="db-btn db-btn--outline">
                            Lihat Jadwal Drop
                        </a>
                    </div>
                    <div class="db-hero-highlights">
                        <span><i class="bi bi-lightning-charge-fill" aria-hidden="true"></i> Pengiriman otomatis 24/7</span>
                        <span><i class="bi bi-shield-check" aria-hidden="true"></i> Garansi resmi {{ $siteName }}</span>
                        <span><i class="bi bi-qr-code" aria-hidden="true"></i> Bayar mudah via QRIS</span>
                    </div>
                </div>

                <aside class="db-countdown-card" aria-label="Hitung mundur Event 12.12 2026">
                    <div class="db-countdown-head">
                        <h2 class="db-countdown-title">Hitung Mundur 12.12</h2>
                        <span class="db-countdown-status" id="db-event-status">Menuju 12 Des 2026</span>
                    </div>
                    <div class="db-countdown-grid" role="timer" aria-live="off">
                        <div class="db-time-box">
                            <span class="db-time-num" id="db-days">00</span>
                            <span class="db-time-label">Hari</span>
                        </div>
                        <div class="db-time-box">
                            <span class="db-time-num" id="db-hours">00</span>
                            <span class="db-time-label">Jam</span>
                        </div>
                        <div class="db-time-box">
                            <span class="db-time-num" id="db-mins">00</span>
                            <span class="db-time-label">Menit</span>
                        </div>
                        <div class="db-time-box">
                            <span class="db-time-num" id="db-secs">00</span>
                            <span class="db-time-label">Detik</span>
                        </div>
                    </div>
                    <p class="db-countdown-note">
                        Drop utama <strong>ChatGPT+ Gratis 100%</strong> dibuka tepat pukul <strong>12:12 WIB</strong> pada 12 Desember 2026. Simpan pengingat agar tidak terlewat.
                    </p>
                    <a href="{{ $gcalMain }}" target="_blank" rel="noopener noreferrer" class="db-btn db-btn--accent">
                        <i class="bi bi-calendar-plus" aria-hidden="true"></i>
                        Simpan ke Google Calendar
                    </a>
                </aside>
            </div>
        </div>
    </section>

    <!-- 2. MAIN PRIZE & BONUS DROP -->
    <section id="hadiah-gratis" class="db-section" aria-labelledby="db-prize-title">
        <div class="db-container">
            <div class="db-section-head">
                <div>
                    <span class="db-kicker">Hadiah Gratis {{ $siteName }}</span>
                    <h2 id="db-prize-title" class="db-h2">Main Prize &amp; Bonus Drop 12.12</h2>
                    <p class="db-lead">Kuota terbatas di setiap sesi drop. Pastikan akun Anda sudah terdaftar dan login sebelum jam drop dimulai.</p>
                </div>
            </div>

            <div class="db-prize-layout">
                <article class="db-main-prize">
                    <div>
                        <span class="db-main-prize-tag">Main Prize 12.12</span>
                        <h3 class="db-main-prize-title">ChatGPT+ Gratis 100%</h3>
                        <p class="db-main-prize-desc">
                            Dapatkan akses penuh ChatGPT Plus tanpa biaya sepeser pun pada sesi Main Drop 12.12. Cocok untuk bantu riset, coding, penulisan, hingga produktivitas harian Anda.
                        </p>
                    </div>

                    <dl class="db-main-prize-meta">
                        <div>
                            <dt>Waktu Main Drop</dt>
                            <dd>12 Des 2026, 12:12 WIB</dd>
                        </div>
                        <div>
                            <dt>Mekanisme Klaim</dt>
                            <dd>Drop Terbatas (Siapa Cepat)</dd>
                        </div>
                    </dl>

                    <div class="db-main-prize-actions">
                        @if(!empty($mainWarItem) && !empty($warEvent))
                            @php
                                $mainRemaining = $mainWarItem->remainingQuota();
                                $mainIsLive = $warEvent->isLive();
                                $mainPhase = $warEvent->phase();
                            @endphp
                            <div style="width: 100%; margin-bottom: 10px;">
                                <div style="font-size: 0.85rem; font-weight: 700; color: rgba(255,255,255,.92);" data-war-remaining="{{ $mainWarItem->id_event_item }}">
                                    {{ $mainRemaining > 0 ? "Tersisa {$mainRemaining} / {$mainWarItem->kuota_promo} slot" : 'Kuota Habis (0 tersisa)' }}
                                </div>
                                <div style="margin-top: 6px; padding: 8px 12px; border-radius: 10px; background: rgba(254, 243, 199, .95); color: #92400E; font-size: 0.85rem; font-weight: 700;"
                                     data-war-winner-banner="{{ $mainWarItem->id_event_item }}"
                                     @if(empty($mainWarItem->war_winner_display_name)) hidden @endif>
                                    @if(!empty($mainWarItem->war_winner_display_name))
                                        Dimenangkan oleh {{ $mainWarItem->war_winner_display_name }}
                                        @if($mainWarItem->war_elapsed_ms !== null)
                                            dalam {{ str_replace('.', ',', (string) round($mainWarItem->war_elapsed_ms / 1000, 2)) }} detik
                                        @endif
                                    @endif
                                </div>
                                @if(!empty($turnstileEnabled) && !empty($turnstileSiteKey))
                                    <div id="lp-war-turnstile" style="margin-top: 10px;"></div>
                                @endif
                            </div>

                            @if($mainRemaining <= 0 || $mainPhase === 'ended')
                                <button type="button"
                                        class="db-btn db-btn--light"
                                        data-war-claim-btn
                                        data-item-id="{{ $mainWarItem->id_event_item }}"
                                        data-war-state="{{ $mainPhase === 'ended' ? 'ended' : 'sold_out' }}"
                                        disabled>
                                    {{ $mainPhase === 'ended' ? 'Sesi War Berakhir' : 'Kuota Drop Habis' }}
                                </button>
                            @elseif(!auth()->check())
                                <a href="{{ route('login') }}" class="db-btn db-btn--light">
                                    Login untuk Ikut War 12:12
                                </a>
                            @else
                                <button type="button"
                                        class="db-btn db-btn--light"
                                        data-war-claim-btn
                                        data-item-id="{{ $mainWarItem->id_event_item }}"
                                        data-war-state="{{ $mainIsLive ? 'live' : 'upcoming' }}"
                                        data-label-locked="Terkunci Hingga {{ $warEvent->mulai_pada?->format('H:i') }} WIB"
                                        data-label-live="{{ $mainWarItem->isFreeDrop() ? 'Klaim Gratis Rp 0 Sekarang' : 'Amankan Promo Sekarang' }}"
                                        @if(!$mainIsLive) disabled @endif>
                                    {{ $mainIsLive ? ($mainWarItem->isFreeDrop() ? 'Klaim Gratis Rp 0 Sekarang' : 'Amankan Promo Sekarang') : 'Terkunci Hingga ' . $warEvent->mulai_pada?->format('H:i') . ' WIB' }}
                                </button>
                            @endif
                        @else
                            @auth
                                <a href="{{ route('premium.katalog') }}" class="db-btn db-btn--light">
                                    Pantau Katalog Drop
                                </a>
                            @else
                                <a href="{{ url('/pendaftaran') }}" class="db-btn db-btn--light">
                                    Daftar Akun Sekarang
                                </a>
                            @endauth
                        @endif
                        <a href="{{ $waEventUrl }}" target="_blank" rel="noopener noreferrer" class="db-btn db-btn--ghost-dark">
                            <i class="bi bi-whatsapp" aria-hidden="true"></i>
                            Tanya Syarat ke Admin
                        </a>
                    </div>
                </article>

                <div class="db-bonus-stack" aria-label="Hadiah Gratis Pelengkap">
                    <article class="db-bonus-card">
                        <div>
                            <h3>Canva Pro Gratis</h3>
                            <p>Akses template premium, hapus latar belakang instan, dan aset desain pro tanpa biaya untuk pemenang sesi drop.</p>
                        </div>
                        <span class="db-bonus-pill">Bonus Drop</span>
                    </article>

                    <article class="db-bonus-card">
                        <div>
                            <h3>Spotify Premium Gratis</h3>
                            <p>Streaming musik bebas iklan dan putar offline sepuasnya, dibagikan pada sesi drop 12.12 {{ $siteName }}.</p>
                        </div>
                        <span class="db-bonus-pill">Bonus Drop</span>
                    </article>

                    <article class="db-bonus-card">
                        <div>
                            <h3>Voucher Diskon 50% {{ $siteName }}</h3>
                            <p>Potongan tambahan untuk belanja produk digital, source code, atau akun premium di katalog {{ $siteName }}.</p>
                        </div>
                        <span class="db-bonus-pill">Bonus Drop</span>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. DISKON APP HINGGA 90% -->
    <section id="diskon-app" class="db-section db-section--white" aria-labelledby="db-apps-title">
        <div class="db-container">
            <div class="db-section-head">
                <div>
                    <span class="db-kicker">Promo Aplikasi Premium</span>
                    <h2 id="db-apps-title" class="db-h2">Diskon App Hingga 90%</h2>
                    <p class="db-lead">Harga promo spesial 12.12 untuk layanan streaming dan aplikasi kreatif favorit. Klik langsung ke katalog untuk cek varian dan stok tersedia.</p>
                </div>

                <div class="db-filter-bar" role="group" aria-label="Filter kategori aplikasi">
                    <button type="button" class="db-filter-btn is-active" data-filter="all" aria-pressed="true">Semua (6)</button>
                    <button type="button" class="db-filter-btn" data-filter="streaming" aria-pressed="false">Streaming (4)</button>
                    <button type="button" class="db-filter-btn" data-filter="kreatif" aria-pressed="false">Musik &amp; Kreatif (2)</button>
                </div>
            </div>

            <div class="db-app-grid" id="db-app-grid">
                @foreach($promoApps as $app)
                    <article class="db-app-card" data-category="{{ $app['category'] }}">
                        <div>
                            <div class="db-app-top">
                                <span class="db-app-cat">{{ $app['category_label'] }}</span>
                                <span class="db-app-disc {{ $app['top'] ? 'db-app-disc--top' : '' }}">{{ $app['discount'] }}</span>
                            </div>
                            <h3 class="db-app-name" style="margin-top: 14px;">{{ $app['name'] }}</h3>
                            <p class="db-app-desc">{{ $app['desc'] }}</p>
                        </div>
                        <div>
                            <a href="{{ route('premium.katalog') }}" class="db-btn db-btn--outline db-btn--sm" style="width: 100%;">
                                Cek di Katalog
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 4. JADWAL 3 SESI DROP -->
    <section id="jadwal-drop" class="db-section" aria-labelledby="db-schedule-title">
        <div class="db-container">
            <div class="db-section-head">
                <div>
                    <span class="db-kicker">Agenda 12 Desember 2026</span>
                    <h2 id="db-schedule-title" class="db-h2">Jadwal 3 Sesi Drop 12.12</h2>
                    <p class="db-lead">Catat tiga jam penting berikut agar tidak kehabisan kuota drop gratis maupun diskon 90%.</p>
                </div>
            </div>

            <div class="db-schedule-list">
                <article class="db-schedule-item">
                    <div>
                        <p class="db-schedule-time">00:00 WIB</p>
                        <h3>Pembukaan Diskon Hingga 90%</h3>
                        <p>Harga promo 12.12 untuk Netflix, iQIYI, Prime Video, YouTube Premium, Spotify, dan CapCut Pro resmi dibuka di katalog.</p>
                    </div>
                    <a href="{{ $gcalSesi1 }}" target="_blank" rel="noopener noreferrer" class="db-btn db-btn--outline db-btn--sm">
                        <i class="bi bi-calendar-plus" aria-hidden="true"></i>
                        Simpan Sesi 00:00
                    </a>
                </article>

                <article class="db-schedule-item db-schedule-item--main">
                    <div>
                        <p class="db-schedule-time">12:12 WIB</p>
                        <h3>Main Drop ChatGPT+ Gratis 100%</h3>
                        <p>Sesi puncak 12.12: klaim terbatas Main Prize ChatGPT+ Gratis 100% beserta gelombang pertama Bonus Drop Canva Pro dan Spotify.</p>
                    </div>
                    <a href="{{ $gcalMain }}" target="_blank" rel="noopener noreferrer" class="db-btn db-btn--accent db-btn--sm">
                        <i class="bi bi-calendar-plus" aria-hidden="true"></i>
                        Simpan Sesi 12:12
                    </a>
                </article>

                <article class="db-schedule-item">
                    <div>
                        <p class="db-schedule-time">20:00 WIB</p>
                        <h3>Final Drop &amp; Flash Sale Penutup</h3>
                        <p>Kesempatan terakhir berburu Voucher Diskon 50% {{ $siteName }} dan sisa kuota diskon aplikasi premium sebelum event berakhir.</p>
                    </div>
                    <a href="{{ $gcalSesi3 }}" target="_blank" rel="noopener noreferrer" class="db-btn db-btn--outline db-btn--sm">
                        <i class="bi bi-calendar-plus" aria-hidden="true"></i>
                        Simpan Sesi 20:00
                    </a>
                </article>
            </div>
        </div>
    </section>

    <!-- 5. CARA IKUT DROP 12.12 -->
    <section class="db-section db-section--white" aria-labelledby="db-howto-title">
        <div class="db-container">
            <div class="db-section-head">
                <div>
                    <span class="db-kicker">Persiapan Cepat</span>
                    <h2 id="db-howto-title" class="db-h2">Cara Ikut Event 12.12</h2>
                </div>
            </div>

            <div class="db-steps-strip">
                <div class="db-step-item">
                    <div class="db-step-num">01 / Akun Aktif</div>
                    <h3>Daftar &amp; Login di {{ $siteName }}</h3>
                    <p>Buat akun gratis sebelum 12 Desember 2026 agar saat sesi drop dibuka Anda tidak perlu mengisi form registrasi lagi.</p>
                </div>
                <div class="db-step-item">
                    <div class="db-step-num">02 / Pasang Pengingat</div>
                    <h3>Pantau Jam 00:00, 12:12, dan 20:00 WIB</h3>
                    <p>Gunakan tombol Simpan ke Google Calendar di atas supaya langsung mendapat notifikasi menjelang sesi drop.</p>
                </div>
                <div class="db-step-item">
                    <div class="db-step-num">03 / Klaim &amp; Checkout</div>
                    <h3>Klaim Drop atau Belanja di Katalog</h3>
                    <p>Akses halaman katalog atau hubungi admin WhatsApp resmi sesuai instruksi sesi drop untuk mengamankan hadiah dan promo Anda.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 6. FAQ KHUSUS 12.12 -->
    <section id="faq-duabelas" class="db-section" aria-labelledby="db-faq-title">
        <div class="db-container">
            <div class="db-section-head">
                <div>
                    <span class="db-kicker">Pertanyaan Umum</span>
                    <h2 id="db-faq-title" class="db-h2">FAQ Event 12.12</h2>
                </div>
            </div>

            <div class="db-faq-list">
                <details class="db-faq-item" open>
                    <summary>
                        <span>Apakah ChatGPT+ Gratis 100% benar-benar tanpa biaya?</span>
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </summary>
                    <div class="db-faq-body">
                        Ya. Main Prize ChatGPT+ pada sesi Main Drop 12:12 WIB diberikan gratis 100% bagi pengguna terdaftar {{ $siteName }} yang berhasil mengamankan kuota drop.
                    </div>
                </details>

                <details class="db-faq-item">
                    <summary>
                        <span>Apakah harus punya akun {{ $siteName }} untuk ikut drop dan promo 12.12?</span>
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </summary>
                    <div class="db-faq-body">
                        Ya, Anda perlu memiliki akun {{ $siteName }} yang aktif agar proses klaim hadiah, pengiriman otomatis akun premium, dan pencatatan garansi tercatat rapi di riwayat belanja Anda.
                    </div>
                </details>

                <details class="db-faq-item">
                    <summary>
                        <span>Bagaimana jika akun premium yang dibeli saat promo 12.12 mengalami kendala?</span>
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </summary>
                    <div class="db-faq-body">
                        Seluruh produk promo 12.12 tetap dilindungi garansi resmi {{ $siteName }}. Anda dapat langsung melapor melalui menu Laporan di dashboard atau WhatsApp admin untuk proses penggantian sesuai ketentuan.
                    </div>
                </details>

                <details class="db-faq-item">
                    <summary>
                        <span>Metode pembayaran apa yang paling cepat saat war promo 12.12?</span>
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </summary>
                    <div class="db-faq-body">
                        Gunakan QRIS atau e-wallet agar verifikasi pembayaran berlangsung otomatis dan kredensial akun langsung masuk ke halaman riwayat belanja Anda dalam hitungan detik.
                    </div>
                </details>
            </div>
        </div>
    </section>

    <!-- 7. FINAL CTA BAND -->
    <section class="db-section" style="padding-top: 8px; padding-bottom: 72px;">
        <div class="db-container">
            <div class="db-cta-band">
                <div>
                    <h2>Siap Berburu 12.12 di {{ $siteName }}?</h2>
                    <p>Daftar akun sekarang atau langsung cek katalog produk digital dan akun premium sebelum kuota promo 12 Desember 2026 habis.</p>
                </div>
                <div class="db-cta-band-actions">
                    @auth
                        <a href="{{ route('premium.katalog') }}" class="db-btn db-btn--light">
                            Buka Katalog Sekarang
                        </a>
                    @else
                        <a href="{{ url('/pendaftaran') }}" class="db-btn db-btn--light">
                            Daftar Akun Gratis
                        </a>
                    @endauth
                    <a href="{{ $waEventUrl }}" target="_blank" rel="noopener noreferrer" class="db-btn db-btn--ghost-dark">
                        <i class="bi bi-whatsapp" aria-hidden="true"></i>
                        Hubungi Admin WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
@if(!empty($turnstileEnabled) && !empty($turnstileSiteKey))
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit" async defer></script>
@endif
@if(!empty($warEvent))
<script>
window.LP_WAR_CONFIG = {
    serverNowMs: {{ (int) ($serverNowMs ?? round(microtime(true) * 1000)) }},
    startsAtMs: {{ $warEvent->mulai_pada ? $warEvent->mulai_pada->getTimestampMs() : 0 }},
    endsAtMs: {{ $warEvent->selesai_pada ? $warEvent->selesai_pada->getTimestampMs() : 0 }},
    statusUrl: @json(route('war.status', $warEvent->slug)),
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
@endif
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Live Countdown tersinkronisasi jam server (anti clock-skew & tanpa reload storm di 00:00:00)
    var serverOffsetMs = {{ (int) ($serverNowMs ?? round(microtime(true) * 1000)) }} - Date.now();
    var targetTime = {{ !empty($warEvent?->mulai_pada) ? $warEvent->mulai_pada->getTimestampMs() : "new Date('2026-12-12T12:12:00+07:00').getTime()" }};
    var mainDropTime = targetTime;
    var endTime = {{ !empty($warEvent?->selesai_pada) ? $warEvent->selesai_pada->getTimestampMs() : "new Date('2026-12-12T23:59:59+07:00').getTime()" }};

    var elDays = document.getElementById('db-days');
    var elHours = document.getElementById('db-hours');
    var elMins = document.getElementById('db-mins');
    var elSecs = document.getElementById('db-secs');
    var elStatus = document.getElementById('db-event-status');

    function pad(n) {
        return n < 10 ? '0' + n : String(n);
    }

    function updateCountdown() {
        var now = (window.LpWar && typeof window.LpWar.serverNow === 'function')
            ? window.LpWar.serverNow()
            : (Date.now() + serverOffsetMs);
        var diff = mainDropTime - now;

        if (now >= mainDropTime && now <= endTime) {
            diff = endTime - now;
            if (elStatus) elStatus.textContent = 'Main Drop Sedang Berlangsung';
        } else if (now > endTime) {
            diff = 0;
            if (elStatus) elStatus.textContent = 'Event 12.12 Selesai';
        } else {
            if (elStatus) elStatus.textContent = 'Menuju Main Drop 12:12 WIB';
        }

        diff = Math.max(0, diff);
        var days = Math.floor(diff / (1000 * 60 * 60 * 24));
        var hours = Math.floor((diff / (1000 * 60 * 60)) % 24);
        var mins = Math.floor((diff / (1000 * 60)) % 60);
        var secs = Math.floor((diff / 1000) % 60);

        if (elDays) elDays.textContent = pad(days);
        if (elHours) elHours.textContent = pad(hours);
        if (elMins) elMins.textContent = pad(mins);
        if (elSecs) elSecs.textContent = pad(secs);
    }

    updateCountdown();
    setInterval(updateCountdown, 1000);

    // 2. Interactive Category Filter
    var filterButtons = document.querySelectorAll('.db-filter-btn');
    var appCards = document.querySelectorAll('#db-app-grid .db-app-card');

    filterButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var selected = btn.getAttribute('data-filter');

            filterButtons.forEach(function (b) {
                var active = b === btn;
                b.classList.toggle('is-active', active);
                b.setAttribute('aria-pressed', active ? 'true' : 'false');
            });

            appCards.forEach(function (card) {
                var cat = card.getAttribute('data-category');
                card.hidden = selected !== 'all' && cat !== selected;
            });
        });
    });
});
</script>
@endpush
