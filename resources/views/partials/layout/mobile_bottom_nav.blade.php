@php
    $path = Request::path();
    $seg1 = Request::segment(1);
    $seg2 = Request::segment(2);
@endphp

<nav class="mobile-bottom-nav lg:hidden" aria-label="Navigasi cepat mobile">
    @auth
        @if(Auth::user()->role_id == \App\Enums\Role::SELLER->value)
            <a href="{{ url('/seller/dashboard') }}" class="mobile-bottom-nav-item {{ $path === 'seller/dashboard' ? 'active' : '' }}">
                <i class="bi bi-speedometer2" aria-hidden="true"></i>
                <span>Dashboard</span>
            </a>
            <a href="{{ url('/menu_produk') }}" class="mobile-bottom-nav-item {{ in_array($seg1, ['menu_produk', 'menu_produk_digital']) ? 'active' : '' }}">
                <i class="bi bi-bag-check" aria-hidden="true"></i>
                <span>Produk</span>
            </a>
            <a href="{{ route('premium.inventaris.index') }}" class="mobile-bottom-nav-item {{ ($seg1 === 'premium' || $seg1 === 'digital') && $seg2 === 'inventaris' ? 'active' : '' }}">
                <i class="bi bi-box-seam" aria-hidden="true"></i>
                <span>Stok</span>
            </a>
            <a href="{{ url('/seller/mutasi') }}" class="mobile-bottom-nav-item {{ $path === 'seller/mutasi' ? 'active' : '' }}">
                <i class="bi bi-wallet2" aria-hidden="true"></i>
                <span>Mutasi</span>
            </a>
            <a href="{{ url('/seller/profil') }}" class="mobile-bottom-nav-item {{ $path === 'seller/profil' ? 'active' : '' }}">
                <i class="bi bi-shop" aria-hidden="true"></i>
                <span>Profil</span>
            </a>
        @elseif(Auth::user()->role_id == \App\Enums\Role::ADMIN->value)
            <a href="{{ url('/dashboard') }}" class="mobile-bottom-nav-item {{ $path === 'dashboard' ? 'active' : '' }}">
                <i class="bi bi-speedometer2" aria-hidden="true"></i>
                <span>Dashboard</span>
            </a>
            <a href="{{ url('/menu_produk') }}" class="mobile-bottom-nav-item {{ in_array($seg1, ['menu_produk', 'menu_produk_digital']) ? 'active' : '' }}">
                <i class="bi bi-bag-check" aria-hidden="true"></i>
                <span>Produk</span>
            </a>
            <a href="{{ route('premium.inventaris.index') }}" class="mobile-bottom-nav-item {{ $seg2 === 'inventaris' ? 'active' : '' }}">
                <i class="bi bi-box-seam" aria-hidden="true"></i>
                <span>Stok</span>
            </a>
            <a href="{{ route('admin.laporan') }}" class="mobile-bottom-nav-item {{ $seg2 === 'laporan-admin' ? 'active' : '' }}">
                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                <span>Laporan</span>
            </a>
            <a href="{{ url('/saldo_toko') }}" class="mobile-bottom-nav-item {{ $seg1 === 'saldo_toko' ? 'active' : '' }}">
                <i class="bi bi-wallet2" aria-hidden="true"></i>
                <span>Saldo</span>
            </a>
        @else
            <a href="{{ route('premium.katalog') }}" class="mobile-bottom-nav-item {{ in_array($path, ['katalog', 'premium/katalog']) || $seg1 === 'produk' ? 'active' : '' }}">
                <i class="bi bi-grid" aria-hidden="true"></i>
                <span>Katalog</span>
            </a>
            <a href="{{ url('/daftar_toko') }}" class="mobile-bottom-nav-item {{ $path === 'daftar_toko' || $seg1 === 'toko' ? 'active' : '' }}">
                <i class="bi bi-shop" aria-hidden="true"></i>
                <span>Toko</span>
            </a>
            <a href="{{ route('premium.riwayat') }}" class="mobile-bottom-nav-item {{ $path === 'premium/riwayat' ? 'active' : '' }}">
                <i class="bi bi-receipt" aria-hidden="true"></i>
                <span>Riwayat</span>
            </a>
            <a href="{{ route('customer.laporan') }}" class="mobile-bottom-nav-item {{ $seg1 === 'premium' && $seg2 === 'laporan' ? 'active' : '' }}">
                <i class="bi bi-chat-left-text" aria-hidden="true"></i>
                <span>Laporan</span>
            </a>
            <a href="{{ url('/profile_customer/' . Auth::id()) }}" class="mobile-bottom-nav-item {{ $seg1 === 'profile_customer' ? 'active' : '' }}">
                <i class="bi bi-person" aria-hidden="true"></i>
                <span>Akun</span>
            </a>
        @endif
    @else
        <a href="{{ url('/') }}" class="mobile-bottom-nav-item {{ $path === '/' ? 'active' : '' }}">
            <i class="bi bi-house" aria-hidden="true"></i>
            <span>Beranda</span>
        </a>
        <a href="{{ route('premium.katalog') }}" class="mobile-bottom-nav-item {{ in_array($path, ['katalog', 'premium/katalog']) || $seg1 === 'produk' ? 'active' : '' }}">
            <i class="bi bi-grid" aria-hidden="true"></i>
            <span>Katalog</span>
        </a>
        <a href="{{ url('/daftar_toko') }}" class="mobile-bottom-nav-item {{ $path === 'daftar_toko' || $seg1 === 'toko' ? 'active' : '' }}">
            <i class="bi bi-shop" aria-hidden="true"></i>
            <span>Toko</span>
        </a>
        <a href="{{ route('news.index') }}" class="mobile-bottom-nav-item {{ request()->routeIs('news.*') ? 'active' : '' }}">
            <i class="bi bi-newspaper" aria-hidden="true"></i>
            <span>Berita</span>
        </a>
        <a href="{{ url('/login') }}" class="mobile-bottom-nav-item {{ $path === 'login' ? 'active' : '' }}">
            <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
            <span>Masuk</span>
        </a>
    @endauth
</nav>
