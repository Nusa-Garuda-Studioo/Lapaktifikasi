@php
    $siteName = isset($websiteSettings) && $websiteSettings->site_name ? $websiteSettings->site_name : 'Lapaktifikasi';
@endphp
<div class="flex flex-col justify-between h-full">
    <div>
        @if(empty($hideBrandHeader))
        <div class="logo flex flex-row items-center justify-start gap-x-2 mb-6 px-2">
            <a href="{{ url('/seller/dashboard') }}" class="flex items-center gap-x-2 no-underline">
                @if(isset($websiteSettings) && $websiteSettings->logo_path)
                    <img src="{{ \App\Support\MediaUrl::optimized($websiteSettings->logo_path) }}" alt="{{ $siteName }}" width="140" height="36" class="h-9 max-w-[190px] w-auto object-contain">
                @else
                    <span class="w-9 h-9 rounded-xl bg-[#111827] text-white font-display font-bold flex items-center justify-center">L</span>
                    <span class="font-display font-bold text-lg text-[#111827] truncate">{{ $siteName }}</span>
                @endif
            </a>
        </div>
        @endif

        <div class="flex flex-col gap-y-5">
            <!-- 1. UTAMA -->
            <div>
                <h6 class="sidebar-section-title">Utama</h6>
                <ul class="sidebar-menu-list">
                    <li class="sidebar-menu-item {{ Request::path() == 'seller/dashboard' ? 'active' : '' }}">
                        <a href="{{ url('/seller/dashboard') }}">
                            <i class="bi bi-speedometer2 text-base" aria-hidden="true"></i>
                            <span>Dashboard Seller</span>
                            <span class="lp-live-badge lp-live-badge--danger is-empty" data-live-badge="seller_laporan" data-toast-on-increase="Ada tiket kendala baru di toko Anda!" title="Tiket laporan aktif">0</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item {{ Request::path() == 'seller/mutasi' ? 'active' : '' }}">
                        <a href="{{ url('/seller/mutasi') }}">
                            <i class="bi bi-wallet2 text-base" aria-hidden="true"></i>
                            <span>Mutasi Saldo</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- 2. PRODUK & STOK -->
            <div>
                <h6 class="sidebar-section-title">Produk &amp; Stok</h6>
                <ul class="sidebar-menu-list">
                    <li class="sidebar-menu-item @if(Request::segment(1) == 'menu_produk') active @endif">
                        <a href="{{ url('/menu_produk') }}">
                            <i class="bi bi-bag-check text-base" aria-hidden="true"></i>
                            <span>Produk Premium</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::segment(1) == 'premium' && Request::segment(2) == 'inventaris') active @endif">
                        <a href="{{ route('premium.inventaris.index') }}">
                            <i class="bi bi-box-seam text-base" aria-hidden="true"></i>
                            <span>Inventaris Premium</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::segment(2) == 'histori') active @endif">
                        <a href="{{ route('premium.histori.index') }}">
                            <i class="bi bi-journal-text text-base" aria-hidden="true"></i>
                            <span>Histori Penjualan</span>
                            <span class="lp-live-badge lp-live-badge--warning is-empty" data-live-badge="seller_awaiting_stock" data-toast-on-increase="Ada pesanan lunas menunggu pemenuhan stok!" title="Pesanan menunggu stok">0</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::segment(1) == 'menu_produk_digital') active @endif">
                        <a href="{{ url('/menu_produk_digital') }}">
                            <i class="bi bi-file-earmark-code text-base" aria-hidden="true"></i>
                            <span>Produk Digital</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::segment(1) == 'digital' && Request::segment(2) == 'inventaris') active @endif">
                        <a href="{{ route('digital.inventaris.index') }}">
                            <i class="bi bi-cloud-arrow-down text-base" aria-hidden="true"></i>
                            <span>Inventaris Digital</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::path() == 'produk_terjual') active @endif">
                        <a href="{{ url('produk_terjual') }}">
                            <i class="bi bi-cart-check text-base" aria-hidden="true"></i>
                            <span>Produk Terjual</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- 3. TOKO & PENGATURAN -->
            <div>
                <h6 class="sidebar-section-title">Toko &amp; Pengaturan</h6>
                <ul class="sidebar-menu-list">
                    <li class="sidebar-menu-item @if(Request::path() == 'seller/profil') active @endif">
                        <a href="{{ url('seller/profil') }}">
                            <i class="bi bi-shop text-base" aria-hidden="true"></i>
                            <span>Profil Toko</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item">
                        <a href="{{ url('seller/profil#telegram') }}" class="justify-between w-full">
                            <span class="flex items-center gap-2">
                                <i class="bi bi-telegram text-base text-[#0369A1]" aria-hidden="true"></i>
                                <span>Telegram</span>
                            </span>
                            @if(auth()->check() && auth()->user()->hasTelegram())
                                <span class="dash-badge dash-badge-success">Aktif</span>
                            @elseif(auth()->check() && auth()->user()->telegram_blocked_at)
                                <span class="dash-badge dash-badge-danger">Diblokir</span>
                            @else
                                <span class="dash-badge dash-badge-warning">Belum</span>
                            @endif
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::path() == 'seller/badges') active @endif">
                        <a href="{{ route('seller.badges') }}">
                            <i class="bi bi-patch-check text-base" aria-hidden="true"></i>
                            <span>Badge Toko</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::segment(2) == 'voucher') active @endif">
                        <a href="{{ route('seller.voucher.index') }}">
                            <i class="bi bi-ticket-detailed text-base" aria-hidden="true"></i>
                            <span>Voucher Toko</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::segment(1) == 'seller' && Request::segment(2) == 'event') active @endif">
                        <a href="{{ route('seller.event.index') }}">
                            <i class="bi bi-lightning-charge text-base" aria-hidden="true"></i>
                            <span>Ikut Event Promo</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::path() == 'ganti_password') active @endif">
                        <a href="{{ url('ganti_password') }}">
                            <i class="bi bi-key text-base" aria-hidden="true"></i>
                            <span>Ganti Password</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
