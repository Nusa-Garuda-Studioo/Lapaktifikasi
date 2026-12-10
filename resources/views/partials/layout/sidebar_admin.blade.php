<div class="flex flex-col justify-between h-full">
    <div>
        @if(empty($hideBrandHeader))
        <!-- Sidebar Brand Logo Header -->
        <div class="logo flex flex-row items-center justify-start gap-x-2 mb-8 px-2">
            <a href="{{ url('/dashboard') }}" class="flex items-center gap-x-2">
                @if(isset($websiteSettings) && $websiteSettings->logo_path)
                    <img src="{{ \App\Support\MediaUrl::optimized($websiteSettings->logo_path) }}" alt="{{ $websiteSettings->site_name }}" class="h-10 max-w-[200px] w-auto object-contain">
                @else
                    <svg id="logo-85" width="36" height="36" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path class="ccustom" fill-rule="evenodd" clip-rule="evenodd"
                            d="M10 0C15.5228 0 20 4.47715 20 10V0H30C35.5228 0 40 4.47715 40 10C40 15.5228 35.5228 20 30 20C35.5228 20 40 24.4772 40 30C40 32.7423 38.8961 35.2268 37.1085 37.0334L37.0711 37.0711L37.0379 37.1041C35.2309 38.8943 32.7446 40 30 40C27.2741 40 24.8029 38.9093 22.999 37.1405C22.9756 37.1175 22.9522 37.0943 22.9289 37.0711C22.907 37.0492 22.8852 37.0272 22.8635 37.0051C21.0924 35.2009 20 32.728 20 30C20 35.5228 15.5228 40 10 40C4.47715 40 0 35.5228 0 30V20H10C4.47715 20 0 15.5228 0 10C0 4.47715 4.47715 0 10 0ZM18 10C18 14.4183 14.4183 18 10 18V2C14.4183 2 18 5.58172 18 10ZM38 30C38 25.5817 34.4183 22 30 22C25.5817 22 22 25.5817 22 30H38ZM2 22V30C2 34.4183 5.58172 38 10 38C14.4183 38 18 34.4183 18 30V22H2ZM22 18V2L30 2C34.4183 2 38 5.58172 38 10C38 14.4183 34.4183 18 30 18H22Z"
                            fill="#5417D7"></path>
                    </svg>
                    <h2 class="font-bold text-xl text-indigo-950 mb-0 truncate">
                        {{ isset($websiteSettings) ? $websiteSettings->site_name : 'Lapaktifikasi' }}
                    </h2>
                @endif
            </a>
        </div>
        @endif

        <div class="flex flex-col gap-y-7">
            <!-- GENERAL SECTION -->
            <div class="flex flex-col gap-y-3">
                <h6 class="sidebar-section-title">GENERAL</h6>
                <ul class="sidebar-menu-list">
                    <li class="sidebar-menu-item {{ Request::path() == 'dashboard' ? 'active' : '' }}">
                        <a href="{{ url('/dashboard') }}">
                            <i class="bi bi-speedometer2 text-lg"></i>
                            Dashboard
                        </a>
                    </li>
                </ul>
            </div>

            <!-- PRODUK SECTION -->
            <div class="flex flex-col gap-y-3">
                <h6 class="sidebar-section-title">PRODUK</h6>
                <ul class="sidebar-menu-list">
                    <li class="sidebar-menu-item @if(Request::path() == 'menu_produk' || Request::segment(1) == 'menu_produk') active @endif">
                        <a href="{{ url('/menu_produk') }}">
                            <i class="bi bi-bag-check text-lg"></i>
                            Menu Produk Premium
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::path() == 'menu_produk_digital' || Request::segment(1) == 'menu_produk_digital') active @endif">
                        <a href="{{ url('/menu_produk_digital') }}">
                            <i class="bi bi-file-earmark-code text-lg"></i>
                            Menu Produk Digital
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::path() == 'produk_terjual') active @endif">
                        <a href="{{ url('produk_terjual') }}">
                            <i class="bi bi-cart-dash text-lg"></i>
                            Produk Terjual
                        </a>
                    </li>
                </ul>
            </div>

            <!-- LAYANAN SECTION -->
            <div class="flex flex-col gap-y-3">
                <h6 class="sidebar-section-title">MANAJEMEN STOK</h6>
                <ul class="sidebar-menu-list">
                    <li class="sidebar-menu-item @if(Request::segment(1) == 'premium' && Request::segment(2) == 'inventaris') active @endif">
                        <a href="{{ route('premium.inventaris.index') }}">
                            <i class="bi bi-box-seam text-lg"></i>
                            Inventaris Premium
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::segment(2) == 'histori') active @endif">
                        <a href="{{ route('premium.histori.index') }}">
                            <i class="bi bi-journal-text text-lg"></i>
                            <span>Histori Premium</span>
                            <span class="lp-live-badge lp-live-badge--warning is-empty" data-live-badge="admin_awaiting_stock" data-toast-on-increase="Ada pesanan lunas menunggu pemenuhan stok!" title="Pesanan menunggu pemenuhan stok">0</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::segment(1) == 'digital' && Request::segment(2) == 'inventaris') active @endif">
                        <a href="{{ route('digital.inventaris.index') }}">
                            <i class="bi bi-cloud-arrow-down text-lg"></i>
                            Inventaris Digital
                        </a>
                    </li>
                </ul>
            </div>

            <!-- ADMIN MENU SECTION -->
            <div class="flex flex-col gap-y-3">
                <h6 class="sidebar-section-title">ADMINISTRASI</h6>
                <ul class="sidebar-menu-list">
                    <li class="sidebar-menu-item @if(Request::segment(2) == 'laporan-admin') active @endif">
                        <a href="{{ route('admin.laporan') }}">
                            <i class="bi bi-exclamation-triangle text-lg"></i>
                            <span>Laporan Customer</span>
                            <span class="lp-live-badge lp-live-badge--danger is-empty" data-live-badge="admin_laporan" data-toast-on-increase="Ada tiket laporan customer baru!" title="Tiket laporan aktif">0</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::path() == 'kelola_customer') active @endif">
                        <a href="{{ url('kelola_customer') }}">
                            <i class="bi bi-people text-lg"></i>
                            Kelola Customer
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::path() == 'kelola_seller') active @endif">
                        <a href="{{ url('kelola_seller') }}">
                            <i class="bi bi-shop text-lg"></i>
                            Kelola Seller
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::path() == 'setting_komisi') active @endif">
                        <a href="{{ url('setting_komisi') }}">
                            <i class="bi bi-tools text-lg"></i>
                            Setting & Maintenance
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::path() == 'saldo_toko' || Request::segment(1) == 'saldo_toko') active @endif">
                        <a href="{{ url('saldo_toko') }}">
                            <i class="bi bi-wallet2 text-lg"></i>
                            Kelola Saldo Toko
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::segment(2) == 'voucher') active @endif">
                        <a href="{{ route('admin.voucher.index') }}">
                            <i class="bi bi-ticket-perforated text-lg"></i>
                            Kelola Voucher
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::segment(1) == 'admin' && Request::segment(2) == 'event') active @endif">
                        <a href="{{ route('admin.event.index') }}">
                            <i class="bi bi-lightning-charge text-lg"></i>
                            <span>Event &amp; Promo</span>
                            <span class="lp-live-badge is-empty" data-live-badge="admin_event_pending" title="Pengajuan event seller menunggu moderasi">0</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::path() == 'mitra_industri' || Request::segment(1) == 'mitra_industri') active @endif">
                        <a href="{{ route('admin.mitra_industri') }}">
                            <i class="bi bi-buildings text-lg"></i>
                            Mitra Industri
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::path() == 'setting_website' || Request::segment(1) == 'setting_website') active @endif">
                        <a href="{{ route('admin.setting_website') }}">
                            <i class="bi bi-gear text-lg"></i>
                            Setting Website
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::path() == 'testimoni' || Request::segment(1) == 'testimoni') active @endif">
                        <a href="{{ route('admin.testimoni') }}">
                            <i class="bi bi-chat-quote text-lg"></i>
                            Kelola Testimoni
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::segment(1) == 'admin' && Request::segment(2) == 'news') active @endif">
                        <a href="{{ route('admin.news.index') }}">
                            <i class="bi bi-newspaper text-lg"></i>
                            Kelola Berita
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
