@extends('layout')

@section('title', 'Direktori Toko & Seller Terverifikasi')
@section('meta_title', 'Direktori Toko & Seller Terverifikasi - Lapaktifikasi')
@section('meta_description', 'Temukan toko seller digital resmi dan terverifikasi di Lapaktifikasi. Beli source code aplikasi, produk kreatif, dan akun premium dari penjual terpercaya dengan garansi resmi.')
@section('meta_keywords', 'daftar toko, direktori seller, marketplace digital, beli source code, akun premium, seller terverifikasi, toko lapaktifikasi')

@push('schema')
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@type": "CollectionPage",
  "name": "Direktori Toko & Seller Terverifikasi Lapaktifikasi",
  "description": "Daftar toko resmi dan penjual terverifikasi di marketplace Lapaktifikasi.",
  "url": "{{ url('/daftar_toko') }}",
  "mainEntity": {
    "@type": "ItemList",
    "name": "Daftar Toko Resmi Lapaktifikasi",
    "itemListElement": [
      @foreach($shops->take(30) as $index => $shop)
      {
        "@type": "ListItem",
        "position": {{ $index + 1 }},
        "name": {!! json_encode($shop->nama_toko) !!},
        "url": "{{ route('premium.katalog', ['toko' => $shop->slug ?: $shop->id_toko]) }}"
      }@if(!$loop->last),@endif
      @endforeach
    ]
  }
}
</script>
@endpush

@section('content')

@if($success = Session::get('success'))
<script>
    Swal.fire({ title: "Berhasil", text: "{{ $success }}", icon: "success" });
</script>
@endif

<div class="bg-[#111827] text-white rounded-2xl p-5 sm:p-7 mb-5 border border-gray-800">
    <h1 class="font-display font-bold text-xl sm:text-3xl text-white mb-2">Direktori Toko &amp; Seller Terverifikasi</h1>
    <p class="text-sm sm:text-base text-gray-200 mb-0 max-w-2xl leading-relaxed">
        Pilih toko seller resmi di Lapaktifikasi untuk menemukan source code aplikasi, file kreatif, dan akun premium bergaransi.
    </p>
</div>

@if($shops->isNotEmpty())
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    @foreach($shops as $shop)
    @php
        $rating = (float) $shop->rating_rata_rata;
        $jumlahReview = (int) $shop->jumlah_review;
        $fullStars = floor($rating);
        $halfStar = ($rating - $fullStars) >= 0.5 ? 1 : 0;
        $emptyStars = 5 - $fullStars - $halfStar;
    @endphp
    <article class="bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-sm flex flex-col">
        <div class="flex items-center justify-center bg-[#F8FAFC] p-4 h-36 border-b border-gray-200">
            @if($shop->logo_toko && \App\Support\MediaUrl::exists('assets/img/logo_toko/' . $shop->logo_toko))
                <img src="{{ \App\Support\MediaUrl::optimized('assets/img/logo_toko/' . $shop->logo_toko) }}"
                     alt="{{ $shop->nama_toko }}"
                     width="110" height="110" loading="lazy" decoding="async"
                     class="max-h-24 max-w-full object-contain rounded-lg">
            @else
                <div class="w-16 h-16 rounded-2xl bg-[#111827] text-white flex items-center justify-center text-2xl">
                    <i class="bi bi-shop" aria-hidden="true"></i>
                </div>
            @endif
        </div>

        <div class="p-4 sm:p-5 flex flex-col flex-1">
            <h2 class="font-display font-bold text-base sm:text-lg text-[#111827] mb-1">{{ $shop->nama_toko }}</h2>

            <div class="mb-2 flex items-center gap-1.5">
                <span class="text-[#B45309] text-sm" aria-label="Rating {{ number_format($rating, 1) }} dari 5">
                    {!! str_repeat('<i class="bi bi-star-fill"></i>', $fullStars) !!}
                    {!! $halfStar ? '<i class="bi bi-star-half"></i>' : '' !!}
                    {!! str_repeat('<i class="bi bi-star"></i>', $emptyStars) !!}
                </span>
                <span class="text-xs font-semibold text-[#4B5563]">({{ number_format($rating, 1) }} / {{ $jumlahReview }} ulasan)</span>
            </div>

            <p class="text-sm text-[#4B5563] mb-3 flex-1 leading-relaxed">
                {{ $shop->informasi_toko ? Str::limit($shop->informasi_toko, 115) : 'Belum ada deskripsi profil untuk toko ini.' }}
            </p>

            <div class="space-y-1 text-xs sm:text-sm font-medium mb-4">
                @if($shop->no_telp)
                <div class="flex items-center gap-2 text-[#111827]">
                    <i class="bi bi-telephone text-[#4B5563]" aria-hidden="true"></i>
                    <span class="truncate">{{ $shop->no_telp }}</span>
                </div>
                @endif
                @if($shop->akun_telegram)
                <div class="flex items-center gap-2 text-[#0369A1]">
                    <i class="bi bi-telegram" aria-hidden="true"></i>
                    <span class="truncate">{{ '@' . ltrim($shop->akun_telegram, '@') }}</span>
                </div>
                @endif
            </div>

            <a href="{{ url('toko/' . ($shop->slug ?: $shop->id_toko) . '/produk') }}" class="w-full min-h-[44px] px-4 py-2.5 rounded-xl bg-[#5417D7] hover:bg-[#4312AD] text-white font-bold text-sm inline-flex items-center justify-center gap-2 no-underline transition-colors mt-auto">
                <i class="bi bi-bag" aria-hidden="true"></i> Kunjungi Toko
            </a>
        </div>
    </article>
    @endforeach
</div>
@else
<div class="bg-white border border-gray-200 rounded-2xl p-8 text-center">
    <i class="bi bi-shop-window text-4xl text-[#4B5563] block mb-3" aria-hidden="true"></i>
    <h2 class="font-display font-bold text-lg text-[#111827] mb-1">Belum Ada Toko Aktif</h2>
    <p class="text-sm text-[#4B5563] mb-4">Saat ini belum ada toko seller aktif yang tampil di direktori. Anda tetap dapat melihat katalog produk yang tersedia.</p>
    <a href="{{ route('premium.katalog') }}" class="min-h-[44px] px-5 py-2.5 rounded-xl bg-[#5417D7] hover:bg-[#4312AD] text-white font-bold text-sm inline-flex items-center justify-center no-underline">
        Buka Katalog Produk
    </a>
</div>
@endif

@if($shops->hasPages())
<div class="flex justify-center mt-5">
    {{ $shops->links() }}
</div>
@endif

@endsection
