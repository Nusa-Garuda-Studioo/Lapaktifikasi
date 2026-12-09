@extends('layout')

@php
    $siteName = $websiteSettings->site_name ?? 'Lapaktifikasi';
    $kategoriAktif = in_array(request('kategori'), ['premium', 'digital'], true) ? request('kategori') : null;
    [$judul, $deskripsi] = match ($kategoriAktif) {
        'premium' => ['Beli Akun Premium', 'Daftar akun layanan premium dari seller di ' . $siteName . '. Bandingkan harga, durasi, dan stok, lalu bayar secara online.'],
        'digital' => ['Source Code & Produk Digital', 'Source code aplikasi, template, e-book, dan file digital dari seller di ' . $siteName . '. Unduh setelah pembayaran terkonfirmasi.'],
        default => ['Katalog Produk Digital & Akun Premium', 'Jelajahi source code aplikasi, e-book, file digital, dan akun premium dari seller di ' . $siteName . '.'],
    };
    if ($toko) {
        $judul .= ' di Toko ' . $toko->nama_toko;
        $deskripsi = 'Produk dari toko ' . $toko->nama_toko . ' di ' . $siteName . '. ' . \Illuminate\Support\Str::limit(strip_tags($toko->informasi_toko ?? $deskripsi), 120);
    }
    $kanonik = route('premium.katalog', array_filter(['toko' => $toko?->slug, 'kategori' => $kategoriAktif]));
    $tanpaIndeks = request()->filled('search') || (request()->filled('toko') && !$toko);
@endphp

@section('title', $judul)
@section('meta_title', $judul . ' - ' . $siteName)
@section('meta_description', $deskripsi)
@section('canonical_url', $kanonik)
@if($tanpaIndeks)
    @section('meta_robots', 'noindex, follow')
@endif

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/customer-katalog.css') }}?v={{ file_exists(public_path('css/pages/customer-katalog.css')) ? filemtime(public_path('css/pages/customer-katalog.css')) : 1 }}">
@endpush

@push('schema')
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@type": "ItemList",
  "name": {!! json_encode($judul, JSON_HEX_TAG) !!},
  "description": {!! json_encode($deskripsi, JSON_HEX_TAG) !!},
  "itemListElement": [
    @foreach($produk->take(20) as $index => $item)
    {
      "@type": "ListItem",
      "position": {{ $index + 1 }},
      "name": {!! json_encode($item->nama_produk) !!},
      "url": "{{ $item->url_publik }}"
    }@if(!$loop->last),@endif
    @endforeach
  ]
}
</script>
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $judul, 'item' => $kanonik],
    ],
], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!}
</script>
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

<div class="shop-container">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
        <div>
            <h1 class="shop-header-title">{{ $judul }}</h1>
            <p class="text-sm text-[#4B5563] mt-1 mb-0 max-w-2xl">{{ $deskripsi }}</p>
        </div>
        @if($toko)
        <a href="{{ url('daftar_toko') }}" class="w-full sm:w-auto min-h-[44px] px-4 py-2 rounded-xl bg-[#111827] hover:bg-[#5417D7] text-white text-sm font-bold inline-flex items-center justify-center gap-2 no-underline flex-shrink-0 transition-colors">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Daftar Toko
        </a>
        @endif
    </div>

    @if($toko)
    <!-- Toko Profile Card (Responsive Stack -> 3 Column) -->
    <div class="bg-white border border-gray-200 rounded-2xl p-4 sm:p-6 mb-5 shadow-sm">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-center">
            <div class="lg:col-span-2 flex justify-center">
                @if($toko->logo_toko && \App\Support\MediaUrl::exists('assets/img/logo_toko/' . $toko->logo_toko))
                    <img src="{{ \App\Support\MediaUrl::optimized('assets/img/logo_toko/' . $toko->logo_toko) }}"
                         alt="{{ $toko->nama_toko }}"
                         width="96" height="96" loading="lazy" decoding="async"
                         class="w-20 h-20 sm:w-24 sm:h-24 object-contain rounded-xl border border-gray-200 p-1.5 bg-gray-50">
                @else
                    <div class="w-20 h-20 rounded-2xl bg-[#111827] text-white flex items-center justify-center text-3xl">
                        <i class="bi bi-shop" aria-hidden="true"></i>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-6 text-center lg:text-left">
                <h2 class="font-display font-bold text-lg sm:text-xl text-[#111827] mb-2">{{ $toko->nama_toko }}</h2>

                @if($toko->badges && $toko->badges->isNotEmpty())
                <div class="mb-2 flex flex-wrap items-center justify-center lg:justify-start gap-1.5">
                    @foreach($toko->badges as $b)
                    <span class="dash-badge bg-[#F3EEFF] text-[#5417D7]" title="{{ $b->nama_badge }}: {{ $b->deskripsi }}">
                        <i class="bi bi-patch-check-fill" aria-hidden="true"></i> {{ $b->nama_badge }}
                    </span>
                    @endforeach
                </div>
                @endif

                <p class="text-sm text-[#4B5563] mb-3 leading-relaxed">
                    {{ $toko->informasi_toko ?? 'Belum ada deskripsi profil untuk toko ini.' }}
                </p>
                <div class="flex flex-wrap items-center justify-center lg:justify-start gap-4 text-xs sm:text-sm font-semibold">
                    @if($toko->no_telp)
                        <span class="text-[#111827]"><i class="bi bi-telephone-fill mr-1" aria-hidden="true"></i> {{ $toko->no_telp }}</span>
                    @endif
                    @if($toko->akun_telegram)
                        <span class="text-[#0369A1]"><i class="bi bi-telegram mr-1" aria-hidden="true"></i> {{ '@' . ltrim($toko->akun_telegram, '@') }}</span>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-4 border-t pt-4 lg:border-t-0 lg:border-l border-gray-200 lg:pt-0 lg:pl-5">
                @php
                    $rating = (float) $toko->rating_rata_rata;
                    $jumlahReview = (int) $toko->jumlah_review;
                    $fullStars = floor($rating);
                    $halfStar = ($rating - $fullStars) >= 0.5 ? 1 : 0;
                    $emptyStars = 5 - $fullStars - $halfStar;
                @endphp
                <div class="text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-2">Reputasi Toko</div>
                <div class="flex items-center gap-3 mb-3">
                    <span class="font-display font-bold text-3xl text-[#111827]">{{ number_format($rating, 1) }}</span>
                    <div>
                        <div class="text-[#B45309] text-base" aria-label="Rating {{ number_format($rating, 1) }} dari 5">
                            {!! str_repeat('<i class="bi bi-star-fill"></i>', $fullStars) !!}
                            {!! $halfStar ? '<i class="bi bi-star-half"></i>' : '' !!}
                            {!! str_repeat('<i class="bi bi-star"></i>', $emptyStars) !!}
                        </div>
                        <span class="text-xs text-[#4B5563] font-medium">{{ $jumlahReview }} ulasan pembeli</span>
                    </div>
                </div>

                <div class="space-y-1 text-xs">
                    @for($star = 5; $star >= 1; $star--)
                        @php
                            $count = $ratingDistribution[$star] ?? 0;
                            $percent = $jumlahReview > 0 ? ($count / $jumlahReview) * 100 : 0;
                        @endphp
                        <div class="flex items-center gap-2">
                            <span class="w-3 font-bold text-[#111827]">{{ $star }}</span>
                            <i class="bi bi-star-fill text-[#B45309]" aria-hidden="true"></i>
                            <div class="flex-1 h-1.5 rounded-full bg-gray-200 overflow-hidden">
                                <div class="h-full bg-[#111827] rounded-full" style="width: {{ $percent }}%;"></div>
                            </div>
                            <span class="w-7 text-right text-[#4B5563] font-semibold">{{ $count }}</span>
                        </div>
                    @endfor
                </div>
            </div>
        </div>
    </div>
    @endif

    @auth
    @if(Auth::user()->role_id == \App\Enums\Role::CUSTOMER->value && (empty($customer?->nomor_telepon) || empty(Auth::user()->name)))
    <div class="mono-alert-warning" role="alert">
        <i class="bi bi-exclamation-triangle-fill mr-1" aria-hidden="true"></i>
        <strong>Profil Belum Lengkap:</strong>
        Silakan <a href="{{ url('profile_customer/' . Auth::user()->id) }}">lengkapi nama dan nomor WhatsApp di profil Anda</a> agar invoice dan kredensial pesanan bisa dikirimkan otomatis.
    </div>
    @endif
    @endauth

    @if(!$toko)
        @include('partials.event_banner', ['featuredEvent' => $featuredEvent ?? null])
    @endif

    <!-- Category Filter & Connected Search Bar -->
    <div class="bg-white border border-gray-200 rounded-2xl p-3 sm:p-4 mb-5 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <nav class="katalog-filter-chips" aria-label="Filter kategori produk">
            <a href="{{ route('premium.katalog', array_merge(request()->except('kategori'), ['kategori' => 'all'])) }}"
               class="katalog-chip {{ !request('kategori') || request('kategori') == 'all' ? 'active' : '' }}">
                Semua Produk
            </a>
            <a href="{{ route('premium.katalog', array_merge(request()->except('kategori'), ['kategori' => 'premium'])) }}"
               class="katalog-chip {{ request('kategori') == 'premium' ? 'active' : '' }}">
                <i class="bi bi-shield-check" aria-hidden="true"></i> Akun Premium
            </a>
            <a href="{{ route('premium.katalog', array_merge(request()->except('kategori'), ['kategori' => 'digital'])) }}"
               class="katalog-chip {{ request('kategori') == 'digital' ? 'active' : '' }}">
                <i class="bi bi-file-earmark-code" aria-hidden="true"></i> Produk Digital
            </a>
        </nav>

        <form action="{{ route('premium.katalog') }}" method="GET" role="search" class="w-full lg:w-[360px]">
            @if(request('id_toko'))
                <input type="hidden" name="id_toko" value="{{ request('id_toko') }}">
            @endif
            @if(request('toko'))
                <input type="hidden" name="toko" value="{{ request('toko') }}">
            @endif
            @if(request('kategori'))
                <input type="hidden" name="kategori" value="{{ request('kategori') }}">
            @endif
            <div class="mono-search-wrap">
                <label for="katalog-search-input" class="sr-only">Cari layanan premium atau produk digital</label>
                <input id="katalog-search-input" type="search" name="search" class="mono-search-input" placeholder="Cari produk di katalog..." value="{{ request('search') }}">
                <button class="mono-search-btn" type="submit">
                    <i class="bi bi-search" aria-hidden="true"></i> Cari
                </button>
            </div>
        </form>
    </div>

    <!-- Product Grid -->
    @if($produk->isNotEmpty())
        <div class="katalog-grid">
            @foreach($produk as $item)
                @include('premium_customer.partials.product_card', [
                    'item' => $item,
                    'eventPromo' => ($eventPromoMap[$item->id_produk] ?? null),
                ])
            @endforeach
        </div>
    @else
        <div class="bg-white border border-gray-200 rounded-2xl p-8 text-center">
            <i class="bi bi-search text-4xl text-[#4B5563] block mb-3" aria-hidden="true"></i>
            <h2 class="font-display font-bold text-lg text-[#111827] mb-1">Produk Tidak Ditemukan</h2>
            <p class="text-sm text-[#4B5563] mb-4">Tidak ada produk yang cocok dengan filter atau kata kunci pencarian saat ini.</p>
            <a href="{{ route('premium.katalog') }}" class="min-h-[44px] px-5 py-2.5 rounded-xl bg-[#5417D7] hover:bg-[#4312AD] text-white font-bold text-sm inline-flex items-center justify-center no-underline">
                Reset Filter Katalog
            </a>
        </div>
    @endif

    @if($toko && $reviews)
    <hr class="my-6 border-gray-200">

    <section aria-label="Ulasan Pembeli">
        <h2 class="font-display font-bold text-lg sm:text-xl text-[#111827] mb-4">Ulasan Pembeli</h2>

        @forelse($reviews as $rev)
            <div class="bg-white border border-gray-200 rounded-2xl p-4 mb-3">
                <div class="flex justify-between items-start flex-wrap gap-2 mb-2">
                    <div>
                        @php
                            $name = $rev->customer->user->name ?? 'Pelanggan';
                            $parts = explode(' ', trim($name));
                            $maskedName = $parts[0] . (count($parts) > 1 ? ' ' . substr($parts[1], 0, 1) . '.' : '');
                        @endphp
                        <strong class="text-sm text-[#111827]">{{ $maskedName }}</strong>
                        <div class="text-[#B45309] text-sm mt-0.5">
                            {!! str_repeat('<i class="bi bi-star-fill"></i>', $rev->rating) !!}
                            {!! str_repeat('<i class="bi bi-star"></i>', 5 - $rev->rating) !!}
                        </div>
                    </div>
                    <small class="text-xs text-[#4B5563]">{{ $rev->created_at->format('d M Y H:i') }} WIB</small>
                </div>

                @if($rev->komentar)
                    <p class="text-sm text-[#111827] mb-0 leading-relaxed">{!! nl2br(e($rev->komentar)) !!}</p>
                @else
                    <p class="text-sm text-[#4B5563] italic mb-0">Pembeli tidak menuliskan komentar ulasan.</p>
                @endif
            </div>
        @empty
            <div class="bg-white border border-gray-200 rounded-2xl p-6 text-center">
                <p class="text-sm text-[#4B5563] mb-0">Belum ada ulasan pembeli untuk toko ini.</p>
            </div>
        @endforelse

        <div class="flex justify-center mt-4">
            {{ $reviews->links() }}
        </div>
    </section>
    @endif
</div>
@endsection
