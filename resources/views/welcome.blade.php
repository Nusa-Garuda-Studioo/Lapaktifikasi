@extends('layouts.landing')

@section('title', (isset($websiteSettings) ? $websiteSettings->site_name : 'Lapaktifikasi') . ' - Marketplace Produk Digital & Akun Premium')
@section('meta_title', (isset($websiteSettings) ? $websiteSettings->site_name : 'Lapaktifikasi') . ' - Marketplace Produk Digital, Source Code & Akun Premium')
@section('meta_description', 'Platform marketplace produk digital, source code aplikasi, dan akun premium murah terpercaya. Pengiriman otomatis instan kurang dari 5 detik, bergaransi resmi, dan didukung payment gateway terpercaya.')
@section('og_image', isset($websiteSettings) && $websiteSettings->logo_path ? asset($websiteSettings->logo_path) : asset('assets/img/brand_ambassador.jpg'))

@push('preload')
    <!-- High Priority Preload for LCP Hero Element -->
    <link rel="preload" as="image" href="{{ asset('assets/img/heroatas-920.webp') }}"
          imagesrcset="{{ asset('assets/img/heroatas-360.webp') }} 360w, {{ asset('assets/img/heroatas-640.webp') }} 640w, {{ asset('assets/img/heroatas-720.webp') }} 720w, {{ asset('assets/img/heroatas-920.webp') }} 920w"
          imagesizes="(max-width: 639px) 260px, (max-width: 1023px) 340px, 430px"
          type="image/webp"
          fetchpriority="high">
@endpush

@push('styles')
    <link rel="preload" href="{{ asset('css/pages/welcome.css') }}?v={{ file_exists(public_path('css/pages/welcome.css')) ? filemtime(public_path('css/pages/welcome.css')) : 1 }}" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link rel="stylesheet" href="{{ asset('css/pages/welcome.css') }}?v={{ file_exists(public_path('css/pages/welcome.css')) ? filemtime(public_path('css/pages/welcome.css')) : 1 }}">
    </noscript>
@endpush

@push('schema')
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@type": "OnlineStore",
  "name": "{{ isset($websiteSettings) && $websiteSettings->site_name ? $websiteSettings->site_name : 'Lapaktifikasi' }}",
  "url": "{{ url('/') }}",
  "description": "Marketplace Produk Digital, Source Code Aplikasi & Akun Layanan Premium Bergaransi Resmi.",
  "currenciesAccepted": "IDR",
  "paymentAccepted": "QRIS, Bank Transfer, Virtual Account, GoPay, OVO, Dana, ShopeePay"
}
</script>

<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@type": "FAQPage",
  "mainEntity": [
    {
      "@type": "Question",
      "name": "Apakah akun premium yang dijual di Lapaktifikasi aman dan legal?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "Ya, seluruh produk yang kami jual merupakan akun premium yang aman untuk digunakan. Kami berkomitmen menjaga keamanan dan kenyamanan setiap pelanggan dengan sistem yang terverifikasi."
      }
    },
    {
      "@type": "Question",
      "name": "Berapa lama waktu yang dibutuhkan untuk menerima akun setelah pembayaran?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "Sistem kami memproses pengiriman secara otomatis. Setelah pembayaran Anda dikonfirmasi oleh Payment Gateway, kredensial akun langsung tersedia di halaman riwayat belanja dalam hitungan detik, umumnya kurang dari 5 detik."
      }
    },
    {
      "@type": "Question",
      "name": "Metode pembayaran apa saja yang tersedia?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "Kami menyediakan berbagai metode pembayaran terverifikasi termasuk QRIS, transfer bank (BCA, BNI, BRI, Mandiri), e-wallet (GoPay, OVO, Dana, ShopeePay), dan Virtual Account melalui payment gateway pihak ketiga."
      }
    },
    {
      "@type": "Question",
      "name": "Apa yang terjadi jika akun yang saya beli bermasalah?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "Jika Anda mengalami masalah dengan akun yang dibeli, hubungi tim dukungan kami melalui WhatsApp atau menu Laporan, dan kami akan memberikan garansi replace atau refund sesuai ketentuan."
      }
    }
  ]
}
</script>
@endpush

@section('content')
    <!-- HERO -->
    <header id="hero">
        <div class="hero-inner">
            <div class="hero-content">
                <h1 class="hero-title">Marketplace Produk Digital &amp;<br><span class="grad-text">Akun Premium Terpercaya</span></h1>
                <p class="hero-desc">Temukan source code aplikasi, file kreatif, e-book, dan akun premium terverifikasi dengan pengiriman otomatis 24/7 serta garansi resmi.</p>
                <div class="hero-cta">
                    @auth
                        @if(Auth::user()->role_id == 2)
                            <a href="{{ route('premium.katalog') }}" class="btn-primary"><i class="bi bi-bag-fill" aria-hidden="true"></i> Belanja di Katalog</a>
                            <a href="{{ route('premium.riwayat') }}" class="btn-secondary"><i class="bi bi-clock-history" aria-hidden="true"></i> Riwayat Pembelian</a>
                        @elseif(Auth::user()->role_id == 3)
                            <a href="{{ url('/seller/dashboard') }}" class="btn-primary"><i class="bi bi-shop" aria-hidden="true"></i> Masuk Dashboard Seller</a>
                        @else
                            <a href="{{ url('/dashboard') }}" class="btn-primary"><i class="bi bi-speedometer2" aria-hidden="true"></i> Masuk Dashboard</a>
                        @endif
                    @else
                        <a href="{{ route('premium.katalog') }}" class="btn-primary"><i class="bi bi-bag-fill" aria-hidden="true"></i> Belanja Produk Digital</a>
                        <a href="{{ url('/pendaftaran') }}" class="btn-secondary"><i class="bi bi-person-plus" aria-hidden="true"></i> Daftar Akun Gratis</a>
                    @endauth
                </div>
            </div>
            <div class="hero-visual">
                <div class="hero-img-wrapper">
                    <picture>
                        @if(file_exists(public_path('assets/img/heroatas-920.avif')))
                            <source type="image/avif"
                                    srcset="{{ asset('assets/img/heroatas-360.avif') }} 360w, {{ asset('assets/img/heroatas-640.avif') }} 640w, {{ asset('assets/img/heroatas-920.avif') }} 920w"
                                    sizes="(max-width: 639px) 260px, (max-width: 1023px) 340px, 430px">
                        @endif
                        <source type="image/webp"
                                srcset="{{ asset('assets/img/heroatas-360.webp') }} 360w, {{ asset('assets/img/heroatas-640.webp') }} 640w, {{ asset('assets/img/heroatas-720.webp') }} 720w, {{ asset('assets/img/heroatas-920.webp') }} 920w"
                                sizes="(max-width: 639px) 260px, (max-width: 1023px) 340px, 430px">
                        <img src="{{ file_exists(public_path('assets/img/heroatas-fallback.png')) ? asset('assets/img/heroatas-fallback.png') : asset('assets/img/heroatas.png') }}"
                             alt="{{ isset($websiteSettings) && $websiteSettings->site_name ? $websiteSettings->site_name : 'Lapaktifikasi' }} - Produk Digital & Akun Premium"
                             class="hero-banner-img"
                             width="430"
                             height="538"
                             loading="eager"
                             fetchpriority="high"
                             decoding="async">
                    </picture>
                </div>
            </div>
        </div>
    </header>

    @if(!empty($featuredEvent))
    <div style="padding: 16px 20px 0 20px;">
        @include('partials.event_banner', ['featuredEvent' => $featuredEvent])
    </div>
    @endif

    <!-- STATS (Data bisnis terverifikasi - dikonfirmasi pemilik) -->
    <section id="stats" aria-label="Ringkasan pencapaian Lapaktifikasi">
        <div class="stats-grid">
            <div class="glass-card stat-card reveal">
                <div class="stat-icon" aria-hidden="true"><i class="bi bi-people-fill"></i></div>
                <div class="stat-num">2.500+</div>
                <div class="stat-label">Pelanggan Terdaftar</div>
            </div>
            <div class="glass-card stat-card reveal">
                <div class="stat-icon" aria-hidden="true"><i class="bi bi-bag-check-fill"></i></div>
                <div class="stat-num">15.000+</div>
                <div class="stat-label">Transaksi Berhasil</div>
            </div>
            <div class="glass-card stat-card reveal">
                <div class="stat-icon" aria-hidden="true"><i class="bi bi-star-fill"></i></div>
                <div class="stat-num">4.9/5</div>
                <div class="stat-label">Rating Kepuasan</div>
            </div>
            <div class="glass-card stat-card reveal">
                <div class="stat-icon" aria-hidden="true"><i class="bi bi-clock-fill"></i></div>
                <div class="stat-num">99.8%</div>
                <div class="stat-label">Uptime Sistem</div>
            </div>
        </div>
    </section>

    <!-- MITRA INDUSTRI -->
    @if(($mitras ?? collect())->isNotEmpty())
    <section id="mitra-industri">
        <div class="container-custom">
            <div class="section-header centered" style="margin-bottom: 24px;">
                <h2 class="section-title">Mitra Kami di Lapaktifikasi</h2>
            </div>
        </div>
        <div class="mitra-wrap">
            <div class="marquee">
                <div class="marquee-content">
                    @foreach($mitras as $mitra)
                        <div class="mitra-card">
                            <img src="{{ \App\Support\MediaUrl::optimized($mitra->image_path) }}"
                                 alt="{{ $mitra->name }}"
                                 width="130"
                                 height="44"
                                 loading="lazy"
                                 decoding="async">
                        </div>
                    @endforeach
                </div>
                <div class="marquee-content" aria-hidden="true">
                    @foreach($mitras as $mitra)
                        <div class="mitra-card">
                            <img src="{{ \App\Support\MediaUrl::optimized($mitra->image_path) }}"
                                 alt=""
                                 width="130"
                                 height="44"
                                 loading="lazy"
                                 decoding="async">
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
    @endif

    <!-- FITUR -->
    <section id="fitur" class="section-wrap">
        <div class="container-custom">
            <div class="section-header centered">
                <h2 class="section-title">Mengapa <span class="highlight">Lapaktifikasi</span>?</h2>
                <p class="section-subtitle">Dirancang untuk transaksi produk digital yang cepat, transparan, dan mudah diakses dari ponsel maupun desktop.</p>
            </div>
            <div class="features-grid">
                <div class="glass-card feature-card reveal">
                    <div class="feature-icon" aria-hidden="true"><i class="bi bi-send-check-fill"></i></div>
                    <h3>Pengiriman Otomatis</h3>
                    <p>Kredensial akun premium dan tautan unduhan file digital langsung tersedia beberapa detik setelah pembayaran terkonfirmasi.</p>
                </div>
                <div class="glass-card feature-card reveal">
                    <div class="feature-icon" aria-hidden="true"><i class="bi bi-shield-lock-fill"></i></div>
                    <h3>3 Payment Gateway Resmi</h3>
                    <p>Terintegrasi dengan Midtrans, TriPay, dan Pakasir. Pembayaran melalui Midtrans mendukung standar keamanan PCI DSS dan ISO/IEC 27001 sesuai pernyataan penyedia.</p>
                </div>
                <div class="glass-card feature-card reveal">
                    <div class="feature-icon" aria-hidden="true"><i class="bi bi-clock-history"></i></div>
                    <h3>Reservasi Stok 15 Menit</h3>
                    <p>Stok akun pilihan Anda diamankan selama 15 menit saat checkout berlangsung agar tidak terbeli pelanggan lain.</p>
                </div>
                <div class="glass-card feature-card reveal">
                    <div class="feature-icon" aria-hidden="true"><i class="bi bi-headset"></i></div>
                    <h3>Dukungan &amp; Garansi Jelas</h3>
                    <p>Laporkan kendala langsung lewat tiket di dashboard atau WhatsApp dukungan untuk proses pengecekan dan garansi.</p>
                </div>
                <div class="glass-card feature-card reveal">
                    <div class="feature-icon" aria-hidden="true"><i class="bi bi-collection-fill"></i></div>
                    <h3>Pilihan Produk Lengkap</h3>
                    <p>Tersedia layanan hiburan, produktivitas, source code aplikasi, template desain, hingga modul edukasi dalam satu akun.</p>
                </div>
                <div class="glass-card feature-card reveal">
                    <div class="feature-icon" aria-hidden="true"><i class="bi bi-receipt"></i></div>
                    <h3>Riwayat &amp; Invoice Rapi</h3>
                    <p>Semua transaksi tersimpan rapi. Buka kembali kredensial akun, unduh file digital, dan cetak invoice kapan saja.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- VISI MISI (Readable langsung di semua perangkat, tanpa jebakan hover-only) -->
    <section id="visimisi" class="section-wrap alt">
        <div class="container-custom">
            <div class="section-header centered">
                <h2 class="section-title">Visi &amp; Misi <span class="highlight">Lapaktifikasi</span></h2>
                <p class="section-subtitle">Membangun ekosistem digital yang memberdayakan kreator, developer, dan talenta muda untuk menggerakkan ekonomi kreatif di Indonesia.</p>
            </div>

            <div class="vm-grid-container">
                <div class="vm-card-clean reveal">
                    <div class="vm-card-head">
                        @php
                            $visiLogo = (isset($websiteSettings) && $websiteSettings->visi_logo_path && file_exists(public_path($websiteSettings->visi_logo_path)))
                                ? \App\Support\MediaUrl::optimized($websiteSettings->visi_logo_path)
                                : asset('assets/img/visi_kami.svg');
                        @endphp
                        <div class="vm-logo-wrap">
                            <img src="{{ $visiLogo }}" alt="Ikon Visi Kami" width="48" height="48" loading="lazy" decoding="async">
                        </div>
                        <h3>Visi Kami</h3>
                    </div>
                    <p>Menjadi platform marketplace produk digital dan akun premium yang mendorong kemandirian ekonomi digital, inovasi karya teknologi, serta kemudahan akses produk kreatif berkualitas di seluruh Indonesia.</p>
                    <div class="vm-highlight-pill">
                        <i class="bi bi-patch-check-fill" aria-hidden="true"></i>
                        <span>Kemandirian Ekonomi &amp; Inovasi Digital</span>
                    </div>
                </div>

                <div class="vm-card-clean reveal">
                    <div class="vm-card-head">
                        @php
                            $misiLogo = (isset($websiteSettings) && $websiteSettings->misi_logo_path && file_exists(public_path($websiteSettings->misi_logo_path)))
                                ? \App\Support\MediaUrl::optimized($websiteSettings->misi_logo_path)
                                : asset('assets/img/misi_utama.svg');
                        @endphp
                        <div class="vm-logo-wrap">
                            <img src="{{ $misiLogo }}" alt="Ikon Misi Utama" width="48" height="48" loading="lazy" decoding="async">
                        </div>
                        <h3>Misi Utama</h3>
                    </div>
                    <ul class="vm-list">
                        <li><i class="bi bi-chevron-right" aria-hidden="true"></i><span>Membuka wadah distribusi karya digital (Source Code, Aplikasi, ZIP, E-Book, Desain) dan akun premium terverifikasi.</span></li>
                        <li><i class="bi bi-chevron-right" aria-hidden="true"></i><span>Mengembangkan potensi kewirausahaan digital para kreator, talenta muda, dan pengembang teknologi.</span></li>
                        <li><i class="bi bi-chevron-right" aria-hidden="true"></i><span>Menyediakan sistem pengiriman otomatis dan unduh file digital instan yang aman serta cepat.</span></li>
                        <li><i class="bi bi-chevron-right" aria-hidden="true"></i><span>Mendorong ekonomi kreatif digital melalui sistem komisi dan kemitraan bagi hasil yang transparan.</span></li>
                        <li><i class="bi bi-chevron-right" aria-hidden="true"></i><span>Menyediakan layanan pembuatan website dan portal digital custom untuk komunitas maupun institusi.</span></li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- CARA KERJA -->
    <section id="cara-kerja" class="section-wrap">
        <div class="container-custom">
            <div class="section-header centered">
                <h2 class="section-title">Alur Belanja dalam <span class="highlight">4 Langkah</span></h2>
                <p class="section-subtitle">Mulai dari memilih file digital atau akun premium sampai langsung mengakses pesanan Anda.</p>
            </div>
            <div class="steps-grid">
                <div class="glass-card step-card reveal">
                    <div class="step-num">01</div>
                    <h4>Daftar Akun</h4>
                    <p>Buat akun gratis dengan email dan kata sandi, atau masuk cepat menggunakan akun Google.</p>
                </div>
                <div class="glass-card step-card reveal">
                    <div class="step-num">02</div>
                    <h4>Pilih Produk</h4>
                    <p>Pilih akun premium, source code (ZIP), e-book, atau aset digital sesuai kebutuhan Anda.</p>
                </div>
                <div class="glass-card step-card reveal">
                    <div class="step-num">03</div>
                    <h4>Bayar Otomatis</h4>
                    <p>Selesaikan pembayaran via QRIS, e-Wallet, atau Virtual Account bank yang terverifikasi otomatis.</p>
                </div>
                <div class="glass-card step-card reveal">
                    <div class="step-num">04</div>
                    <h4>Unduh / Akses Instan</h4>
                    <p>Unduh file langsung atau lihat kredensial akun di halaman Riwayat Pembelian seketika.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- KATEGORI PRODUK -->
    <section id="produk" class="section-wrap alt">
        <div class="container-custom">
            <div class="section-header centered">
                <h2 class="section-title">Kategori Produk <span class="highlight">Digital</span></h2>
                <p class="section-subtitle">Pilihan kategori produk digital dan layanan akun yang siap dibeli kapan saja.</p>
            </div>
            <div class="products-grid">
                <div class="glass-card product-card reveal">
                    <div class="product-card-icon">
                        <img src="{{ \App\Support\MediaUrl::optimized('assets/img/categories/source-code.png') }}" alt="Source Code" width="36" height="36" loading="lazy" decoding="async">
                    </div>
                    <h3>Source Code &amp; ZIP File</h3>
                    <p>Script web, project Laravel/PHP, sistem absensi, template, dan modul siap pakai dalam format ZIP/RAR.</p>
                    <div class="product-card-footer">
                        <div class="product-card-price"><small>File Digital</small><strong>Unduh Instan</strong></div>
                        <a href="{{ route('premium.katalog', ['kategori' => 'digital']) }}" class="btn-see">Lihat File</a>
                    </div>
                </div>
                <div class="glass-card product-card reveal">
                    <div class="product-card-icon">
                        <img src="{{ \App\Support\MediaUrl::optimized('assets/img/categories/spotify-netflix.png') }}" alt="Spotify & Netflix" width="36" height="36" loading="lazy" decoding="async">
                    </div>
                    <h3>Spotify &amp; Netflix Premium</h3>
                    <p>Akses streaming musik bebas iklan dan tontonan resolusi tinggi dengan harga terjangkau.</p>
                    <div class="product-card-footer">
                        <div class="product-card-price"><small>Akun Premium</small><strong>Mulai Rp 15.000</strong></div>
                        <a href="{{ route('premium.katalog', ['kategori' => 'premium']) }}" class="btn-see">Pilih Paket</a>
                    </div>
                </div>
                <div class="glass-card product-card reveal">
                    <div class="product-card-icon">
                        <img src="{{ \App\Support\MediaUrl::optimized('assets/img/categories/desain-grafis.png') }}" alt="Gambar & Desain Grafis" width="36" height="36" loading="lazy" decoding="async">
                    </div>
                    <h3>Gambar &amp; Desain Grafis</h3>
                    <p>Elemen desain, template Canva/Photoshop, ilustrasi, dan aset visual untuk kebutuhan konten.</p>
                    <div class="product-card-footer">
                        <div class="product-card-price"><small>Aset Kreatif</small><strong>Unduh Langsung</strong></div>
                        <a href="{{ route('premium.katalog', ['kategori' => 'digital']) }}" class="btn-see">Lihat Aset</a>
                    </div>
                </div>
                <div class="glass-card product-card reveal">
                    <div class="product-card-icon">
                        <img src="{{ \App\Support\MediaUrl::optimized('assets/img/categories/dokumen.png') }}" alt="Dokumen & Notepad" width="36" height="36" loading="lazy" decoding="async">
                    </div>
                    <h3>Dokumen &amp; Notepad (TXT)</h3>
                    <p>Modul pembelajaran, catatan teknis, daftar prompt, dan file teks yang bisa diakses segera setelah order.</p>
                    <div class="product-card-footer">
                        <div class="product-card-price"><small>File Teks / TXT</small><strong>Akses Langsung</strong></div>
                        <a href="{{ route('premium.katalog', ['kategori' => 'digital']) }}" class="btn-see">Lihat Dokumen</a>
                    </div>
                </div>
                <div class="glass-card product-card reveal">
                    <div class="product-card-icon">
                        <img src="{{ \App\Support\MediaUrl::optimized('assets/img/categories/ebook.png') }}" alt="E-Book & Modul Edukasi" width="36" height="36" loading="lazy" decoding="async">
                    </div>
                    <h3>E-Book &amp; Modul Edukasi</h3>
                    <p>Panduan praktis, e-book teknologi, strategi bisnis digital, serta materi pengembangan keahlian.</p>
                    <div class="product-card-footer">
                        <div class="product-card-price"><small>Format PDF</small><strong>Unduh Seketika</strong></div>
                        <a href="{{ route('premium.katalog', ['kategori' => 'digital']) }}" class="btn-see">Lihat E-Book</a>
                    </div>
                </div>
                <div class="glass-card product-card reveal">
                    <div class="product-card-icon">
                        <img src="{{ \App\Support\MediaUrl::optimized('assets/img/categories/creator.png') }}" alt="Karya Kreator & Developer" width="36" height="36" loading="lazy" decoding="async">
                    </div>
                    <h3>Karya Kreator &amp; Developer</h3>
                    <p>Dukung kreator independen dan developer lokal dengan membeli aset serta source code orisinal mereka.</p>
                    <div class="product-card-footer">
                        <div class="product-card-price"><small>Karya Lokal</small><strong>Aset Kreatif</strong></div>
                        <a href="{{ route('premium.katalog') }}" class="btn-see">Buka Katalog</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @include('partials.landing.etalase')

    <!-- JASA PEMBUATAN WEBSITE & KEMITRAAN BANNER -->
    <section id="jasa-website" class="section-wrap">
        <div class="container-custom">
            <div class="jasa-cta-box reveal">
                <h2>Mau Memiliki Website Marketplace atau Portal Digital Seperti Ini?</h2>
                <p>Tim developer Lapaktifikasi siap membantu membangun website custom, sistem e-commerce, portal komunitas atau institusi, hingga aplikasi bisnis terintegrasi sesuai kebutuhan Anda.</p>
                <div class="jasa-btn-group">
                    <a href="https://wa.me/{{ isset($websiteSettings) && $websiteSettings->contact_phone ? preg_replace('/[^0-9]/', '', $websiteSettings->contact_phone) : '6287897600086' }}?text=Halo%20Tim%20Lapaktifikasi,%20saya%20tertarik%20untuk%20konsultasi%20jasa%20pembuatan%20website%20/%20platform%20digital."
                        target="_blank" rel="noopener noreferrer" class="btn-primary">
                        <i class="bi bi-whatsapp" aria-hidden="true"></i> Konsultasi via WhatsApp
                    </a>
                    <a href="{{ route('join.partner') }}" class="btn-secondary">
                        <i class="bi bi-people" aria-hidden="true"></i> Program Kemitraan Gratis
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- TESTIMONI -->
    @if(($testimonis ?? collect())->isNotEmpty())
    <section id="testimoni" class="section-wrap alt" style="overflow: hidden;">
        <div class="container-custom">
            <div class="section-header centered">
                <h2 class="section-title">Kata Mereka yang <span class="highlight">Sudah Bertransaksi</span></h2>
                <p class="section-subtitle">Ulasan pelanggan dan seller yang menggunakan Lapaktifikasi untuk kebutuhan file digital dan akun premium.</p>
            </div>
        </div>

        <div class="testi-marquee-wrap">
            <div class="testi-marquee">
                <div class="testi-marquee-group">
                    @foreach($testimonis as $item)
                        <div class="glass-card testi-card">
                            <div class="testi-stars" aria-label="Rating {{ $item->rating }} dari 5">
                                @for($i = 1; $i <= $item->rating; $i++) &#9733; @endfor
                            </div>
                            <p class="testi-text">"{{ $item->comment }}"</p>
                            <div class="testi-author">
                                <div class="testi-avatar" aria-hidden="true">{{ strtoupper(substr($item->name, 0, 1)) }}</div>
                                <div>
                                    <div class="testi-name">{{ $item->name }}</div>
                                    <div class="testi-role">{{ $item->role }}</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="testi-marquee-group" aria-hidden="true">
                    @foreach($testimonis as $item)
                        <div class="glass-card testi-card">
                            <div class="testi-stars">
                                @for($i = 1; $i <= $item->rating; $i++) &#9733; @endfor
                            </div>
                            <p class="testi-text">"{{ $item->comment }}"</p>
                            <div class="testi-author">
                                <div class="testi-avatar">{{ strtoupper(substr($item->name, 0, 1)) }}</div>
                                <div>
                                    <div class="testi-name">{{ $item->name }}</div>
                                    <div class="testi-role">{{ $item->role }}</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
    @endif

    <!-- JOIN PARTNER PROMO -->
    <section id="join-partner-promo" class="section-wrap">
        <div class="container-custom">
            <div class="vm-grid">
                <div class="reveal">
                    <h2 class="section-title">Website Toko Komunitas <span class="highlight">100% Gratis</span></h2>
                    <p class="hero-desc" style="margin-bottom:22px;">
                        Miliki platform e-commerce produk digital khusus untuk komunitas atau sekolah Anda secara gratis
                        (contoh: <code>nusabogor.lapaktifikasi.my.id</code>). Ajak seller digital di komunitas Anda untuk berjualan dan nikmati bagi hasil komisi transaksi secara transparan.
                    </p>
                    <div class="hero-trust">
                        <div class="trust-item"><i class="bi bi-patch-check-fill" aria-hidden="true"></i><span>Subdomain khusus komunitas (contoh: <code>nusabogor.lapaktifikasi.my.id</code>)</span></div>
                        <div class="trust-item"><i class="bi bi-patch-check-fill" aria-hidden="true"></i><span>Rekrut dan hubungkan seller digital dari komunitas Anda</span></div>
                        <div class="trust-item"><i class="bi bi-patch-check-fill" aria-hidden="true"></i><span>Sistem bagi hasil komisi transparan bersama tim Lapaktifikasi</span></div>
                    </div>
                    <a href="{{ route('join.partner') }}" class="btn-primary"><i class="bi bi-building-add" aria-hidden="true"></i> Lihat Skema Join Partner</a>
                </div>
                <div class="reveal">
                    <div class="glass-card partner-promo-card">
                        <div class="card-header-row">
                            <span style="font-weight:700;font-size:1.05rem;font-family:'Space Grotesk',sans-serif;color:#111827;"><i class="bi bi-diagram-3-fill" style="color:#5417D7;margin-right:6px;" aria-hidden="true"></i> Kemitraan Komunitas</span>
                        </div>
                        <div class="product-row">
                            <div class="product-icon" aria-hidden="true"><i class="bi bi-globe"></i></div>
                            <div class="product-info">
                                <h6>Subdomain Sendiri</h6>
                                <small>nusabogor.lapaktifikasi.my.id</small>
                            </div>
                        </div>
                        <div class="product-row">
                            <div class="product-icon" aria-hidden="true"><i class="bi bi-people"></i></div>
                            <div class="product-info">
                                <h6>Rekrut Seller Internal</h6>
                                <small>Kumpulkan seller dari komunitas Anda</small>
                            </div>
                        </div>
                        <div class="product-row">
                            <div class="product-icon" aria-hidden="true"><i class="bi bi-cash-stack"></i></div>
                            <div class="product-info">
                                <h6>Bagi Hasil Otomatis</h6>
                                <small>Komisi transparan dari tiap transaksi</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section id="faq" class="section-wrap alt">
        <div class="container-custom">
            <div class="section-header centered">
                <h2 class="section-title">Pertanyaan yang <span class="highlight">Sering Ditanyakan</span></h2>
                <p class="section-subtitle">Jawaban singkat seputar transaksi, pengiriman otomatis, pembayaran, dan garansi di Lapaktifikasi.</p>
            </div>
            <div class="faq-wrap">
                <div class="faq-item reveal">
                    <button type="button" class="faq-question" aria-expanded="false" onclick="toggleFaq(this)">
                        <span>Apakah akun premium yang dijual di Lapaktifikasi aman dan legal?</span>
                        <i class="bi bi-plus-lg faq-icon" aria-hidden="true"></i>
                    </button>
                    <div class="faq-answer">
                        <p>Ya, seluruh produk yang kami jual merupakan akun premium yang aman untuk digunakan. Kami menjaga keamanan dan kenyamanan pelanggan dengan sistem yang terverifikasi.</p>
                    </div>
                </div>
                <div class="faq-item reveal">
                    <button type="button" class="faq-question" aria-expanded="false" onclick="toggleFaq(this)">
                        <span>Berapa lama waktu yang dibutuhkan untuk menerima akun setelah pembayaran?</span>
                        <i class="bi bi-plus-lg faq-icon" aria-hidden="true"></i>
                    </button>
                    <div class="faq-answer">
                        <p>Sistem kami memproses pengiriman secara otomatis. Setelah pembayaran Anda dikonfirmasi oleh Payment Gateway, kredensial akun langsung tersedia di halaman riwayat belanja dalam hitungan detik, umumnya kurang dari 5 detik.</p>
                    </div>
                </div>
                <div class="faq-item reveal">
                    <button type="button" class="faq-question" aria-expanded="false" onclick="toggleFaq(this)">
                        <span>Metode pembayaran apa saja yang tersedia?</span>
                        <i class="bi bi-plus-lg faq-icon" aria-hidden="true"></i>
                    </button>
                    <div class="faq-answer">
                        <p>Kami menyediakan berbagai metode pembayaran terverifikasi termasuk QRIS instan, transfer bank (BCA, BNI, BRI, Mandiri), e-wallet (GoPay, OVO, Dana, ShopeePay), dan Virtual Account melalui payment gateway pihak ketiga.</p>
                    </div>
                </div>
                <div class="faq-item reveal">
                    <button type="button" class="faq-question" aria-expanded="false" onclick="toggleFaq(this)">
                        <span>Apa yang terjadi jika akun yang saya beli bermasalah?</span>
                        <i class="bi bi-plus-lg faq-icon" aria-hidden="true"></i>
                    </button>
                    <div class="faq-answer">
                        <p>Jika Anda mengalami masalah dengan akun yang dibeli, hubungi tim dukungan kami melalui WhatsApp atau menu Laporan di dashboard. Kami memberikan garansi replace (ganti baru) atau refund sesuai ketentuan.</p>
                    </div>
                </div>
                <div class="faq-item reveal">
                    <button type="button" class="faq-question" aria-expanded="false" onclick="toggleFaq(this)">
                        <span>Apakah data pribadi dan pembayaran saya aman?</span>
                        <i class="bi bi-plus-lg faq-icon" aria-hidden="true"></i>
                    </button>
                    <div class="faq-answer">
                        <p>Data pribadi Anda dienkripsi dan dilindungi. Proses pembayaran dikelola oleh payment gateway pihak ketiga (untuk transaksi melalui Midtrans, Midtrans menyatakan telah tersertifikasi PCI-DSS), sehingga data kartu atau rekening Anda tidak pernah kami simpan.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA BOTTOM -->
    <section id="cta" class="section-wrap">
        <div class="container-custom">
            <div class="cta-box reveal">
                <h2>Siap Belanja <span class="grad-text">Produk Digital</span> Tanpa Ribet?</h2>
                <p>Daftar akun gratis sekarang untuk mengakses katalog lengkap, pengiriman otomatis, dan riwayat pembelian yang rapi.</p>
                <div class="cta-actions">
                    @auth
                        @if(Auth::user()->role_id == 2)
                            <a href="{{ route('premium.katalog') }}" class="btn-primary"><i class="bi bi-bag-fill" aria-hidden="true"></i> Mulai Belanja</a>
                        @elseif(Auth::user()->role_id == 3)
                            <a href="{{ url('/seller/dashboard') }}" class="btn-primary"><i class="bi bi-shop" aria-hidden="true"></i> Ke Dashboard Seller</a>
                        @else
                            <a href="{{ url('/dashboard') }}" class="btn-primary"><i class="bi bi-speedometer2" aria-hidden="true"></i> Ke Dashboard</a>
                        @endif
                    @else
                        <a href="{{ url('/pendaftaran') }}" class="btn-primary"><i class="bi bi-person-plus-fill" aria-hidden="true"></i> Buat Akun Gratis</a>
                        <a href="{{ url('/login') }}" class="btn-secondary"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Masuk ke Akun</a>
                    @endauth
                </div>
            </div>
        </div>
    </section>
@endsection
