@php
    $siteName = isset($websiteSettings) && $websiteSettings->site_name ? $websiteSettings->site_name : 'Lapaktifikasi';
@endphp
<div class="flex flex-col justify-between h-full">
    <div>
        @if(empty($hideBrandHeader))
        <div class="logo flex flex-row items-center justify-start gap-x-2 mb-6 px-2">
            <a href="{{ route('premium.katalog') }}" class="flex items-center gap-x-2 no-underline">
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
            <!-- GENERAL SECTION -->
            <div>
                <h6 class="sidebar-section-title">Jelajahi</h6>
                <ul class="sidebar-menu-list">
                    <li class="sidebar-menu-item @if(Request::path() == 'premium/katalog' || Request::path() == 'katalog' || Request::segment(1) == 'produk' || request()->is('toko/*/produk/*')) active @endif">
                        <a href="{{ route('premium.katalog') }}">
                            <i class="bi bi-grid text-base" aria-hidden="true"></i>
                            <span>Katalog Produk</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::path() == 'daftar_toko' || (Request::segment(1) == 'toko' && !request()->is('toko/*/produk/*'))) active @endif">
                        <a href="{{ url('/daftar_toko') }}">
                            <i class="bi bi-shop text-base" aria-hidden="true"></i>
                            <span>Daftar Toko</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(request()->routeIs('event.*')) active @endif">
                        <a href="{{ route('event.index') }}">
                            <i class="bi bi-lightning-charge text-base" aria-hidden="true"></i>
                            <span>Event &amp; Promo</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(request()->routeIs('news.*')) active @endif">
                        <a href="{{ route('news.index') }}">
                            <i class="bi bi-newspaper text-base" aria-hidden="true"></i>
                            <span>Berita &amp; Info</span>
                        </a>
                    </li>
                </ul>
            </div>

            @auth
            <div>
                <h6 class="sidebar-section-title">Akun &amp; Transaksi</h6>
                <ul class="sidebar-menu-list">
                    <li class="sidebar-menu-item @if(Request::path() == 'premium/riwayat') active @endif">
                        <a href="{{ route('premium.riwayat') }}">
                            <i class="bi bi-receipt text-base" aria-hidden="true"></i>
                            <span>Riwayat Pembelian</span>
                            <span class="lp-live-badge lp-live-badge--warning is-empty" data-live-badge="customer_pending_orders" title="Pesanan menunggu pembayaran">0</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::path() == 'premium/member') active @endif">
                        <a href="{{ route('premium.member') }}">
                            <i class="bi bi-award text-base" aria-hidden="true"></i>
                            <span>Level Saya</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::path() == 'premium/referral') active @endif">
                        <a href="{{ route('premium.referral') }}">
                            <i class="bi bi-people text-base" aria-hidden="true"></i>
                            <span>Ajak Teman</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(Request::segment(1) == 'premium' && Request::segment(2) == 'laporan') active @endif">
                        <a href="{{ route('customer.laporan') }}">
                            <i class="bi bi-chat-left-text text-base" aria-hidden="true"></i>
                            <span>Laporan Masalah</span>
                            <span class="lp-live-badge is-empty" data-live-badge="customer_laporan" title="Tiket laporan aktif">0</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div>
                <h6 class="sidebar-section-title">Pengaturan</h6>
                <ul class="sidebar-menu-list">
                    <li class="sidebar-menu-item @if(Request::segment(1) == 'profile_customer') active @endif">
                        <a href="{{ url('/profile_customer/' . Auth::id()) }}">
                            <i class="bi bi-person text-base" aria-hidden="true"></i>
                            <span>Profil Saya</span>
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
            @else
            <div>
                <h6 class="sidebar-section-title">Gabung &amp; Mitra</h6>
                <ul class="sidebar-menu-list">
                    <li class="sidebar-menu-item @if(request()->routeIs('daftar.seller')) active @endif">
                        <a href="{{ route('daftar.seller') }}">
                            <i class="bi bi-briefcase text-base" aria-hidden="true"></i>
                            <span>Jadi Seller</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item @if(request()->routeIs('join.partner')) active @endif">
                        <a href="{{ route('join.partner') }}">
                            <i class="bi bi-building-add text-base" aria-hidden="true"></i>
                            <span>Join Partner</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div>
                <h6 class="sidebar-section-title">Akun</h6>
                <ul class="sidebar-menu-list">
                    <li class="sidebar-menu-item">
                        <a href="{{ url('/login') }}">
                            <i class="bi bi-box-arrow-in-right text-base" aria-hidden="true"></i>
                            <span>Masuk</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item">
                        <a href="{{ url('/pendaftaran') }}">
                            <i class="bi bi-person-plus text-base" aria-hidden="true"></i>
                            <span>Daftar Akun</span>
                        </a>
                    </li>
                </ul>
            </div>
            @endauth
        </div>
    </div>
</div>
