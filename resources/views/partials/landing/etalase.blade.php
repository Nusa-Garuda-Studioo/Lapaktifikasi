{{-- Etalase produk terbaru di landing page --}}
@if(($produkTerbaru ?? collect())->isNotEmpty())
<section id="etalase" class="section-wrap">
    <div class="container-custom">
        <div class="section-header centered">
            <h2 class="section-title">Produk <span class="highlight">Terbaru</span></h2>
            <p class="section-subtitle">Source code, file digital, dan akun premium yang baru ditambahkan seller.</p>
        </div>
        <div class="etalase-grid">
            @foreach($produkTerbaru as $item)
                @php
                    $harga = $item->tipeLayanan->flatMap->varianLayanan->where('status', 'aktif')->min('harga');
                @endphp
                <a class="etalase-item" href="{{ $item->url_publik }}">
                    @if($item->gambar)
                        <img src="{{ \App\Support\MediaUrl::optimized('assets/img/produk_premium/' . $item->gambar) }}"
                             alt="{{ $item->nama_produk }}"
                             width="400"
                             height="300"
                             loading="lazy"
                             decoding="async">
                    @endif
                    <div class="etalase-body">
                        <small>{{ $item->toko->nama_toko ?? 'Lapaktifikasi' }}</small>
                        <h3>{{ $item->nama_produk }}</h3>
                        @if($harga)
                            <strong>Mulai Rp {{ number_format($harga, 0, ',', '.') }}</strong>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
        <nav class="etalase-links" aria-label="Kategori dan toko">
            <a href="{{ route('premium.katalog') }}">Semua produk</a>
            <a href="{{ route('premium.katalog', ['kategori' => 'premium']) }}">Akun premium</a>
            <a href="{{ route('premium.katalog', ['kategori' => 'digital']) }}">Source code &amp; file digital</a>
            @foreach($tokoPilihan ?? [] as $toko)
                <a href="{{ route('premium.katalog', ['toko' => $toko->slug]) }}">Toko {{ $toko->nama_toko }}</a>
            @endforeach
        </nav>
    </div>
</section>
@endif
