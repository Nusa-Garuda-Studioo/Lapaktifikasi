@php
    $siteName = isset($websiteSettings) && $websiteSettings->site_name ? $websiteSettings->site_name : 'Lapaktifikasi';
    $userName = Auth::check() ? (Auth::user()->name ?: Auth::user()->email) : '';
    $userInitial = Auth::check() ? strtoupper(mb_substr(trim($userName), 0, 1)) : '';
    $avatarFile = session('profile_picture');
    $avatarExists = $avatarFile && file_exists(public_path('assets/img/avatar/' . $avatarFile));
    $homeUrl = url('/');
    if (Auth::check()) {
        if (Auth::user()->role_id == \App\Enums\Role::ADMIN->value) {
            $homeUrl = url('/dashboard');
        } elseif (Auth::user()->role_id == \App\Enums\Role::SELLER->value) {
            $homeUrl = url('/seller/dashboard');
        } else {
            $homeUrl = route('premium.katalog');
        }
    }
@endphp

<header class="dash-navbar">
    <div class="dash-topbar-inner">
        <!-- Mobile Brand Logo & Discoverable Menu Trigger (< 1024px) -->
        <div class="flex items-center gap-1.5 sm:gap-2 lg:hidden min-w-0">
            <button type="button" id="topbar-hamburger-toggle" data-drawer-open aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="mobile-drawer" class="mobile-menu-trigger">
                <i class="bi bi-list text-lg leading-none" aria-hidden="true"></i>
                <span>Menu</span>
            </button>
            <a href="{{ $homeUrl }}" class="flex items-center gap-1.5 min-w-0 no-underline">
                @if(isset($websiteSettings) && $websiteSettings->logo_path && \App\Support\MediaUrl::exists($websiteSettings->logo_path))
                    <img src="{{ \App\Support\MediaUrl::optimized($websiteSettings->logo_path) }}" alt="{{ $siteName }}" width="110" height="32" loading="eager" decoding="async" class="h-7 sm:h-8 max-w-[120px] w-auto object-contain">
                @else
                    <span class="font-display font-bold text-[15px] sm:text-base text-[#111827] whitespace-nowrap">{{ $siteName }}</span>
                @endif
            </a>
        </div>

        <!-- Desktop Search Bar (>= 1024px) -->
        <div class="hidden lg:block relative flex-1 max-w-[440px]">
            <form action="{{ route('premium.katalog') }}" method="GET" role="search">
                <div class="relative">
                    <label for="desktop-topbar-search" class="sr-only">Cari produk atau layanan</label>
                    <input id="desktop-topbar-search" type="search" name="search" value="{{ request('search') }}" placeholder="Cari produk, source code, atau akun premium..."
                        class="dash-search-input">
                    <button type="submit" aria-label="Cari produk"
                        class="absolute top-1 right-1 w-9 h-9 flex items-center justify-center bg-[#5417D7] hover:bg-[#4312AD] text-white rounded-lg border-0 cursor-pointer transition-colors">
                        <i class="bi bi-search text-sm" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>

        <!-- Right Utility Actions (Mobile Search Toggle + User Menu / Login) -->
        <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0">
            <button type="button" id="mobile-search-toggle" aria-label="Buka pencarian produk" aria-expanded="false" aria-controls="mobile-search-panel" class="mobile-icon-btn lg:hidden">
                <i class="bi bi-search text-base" aria-hidden="true"></i>
            </button>

            @auth
                <div class="dropdown">
                    <button class="flex items-center gap-2.5 bg-transparent border-0 p-0 cursor-pointer min-h-[44px]" type="button" id="userProfileDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Menu akun {{ $userName }}">
                        <div class="hidden md:flex flex-col text-right">
                            <span class="text-[#111827] font-bold text-sm leading-tight truncate max-w-[160px]">
                                {{ $userName }}
                            </span>
                            <span class="text-[#4B5563] text-xs font-medium leading-tight">
                                @if(Auth::user()->role_id == \App\Enums\Role::ADMIN->value)
                                    Administrator
                                @elseif(Auth::user()->role_id == \App\Enums\Role::SELLER->value)
                                    Seller Store
                                @else
                                    Customer
                                @endif
                            </span>
                        </div>
                        @if($avatarExists)
                            <img src="{{ \App\Support\MediaUrl::optimized('assets/img/avatar/' . $avatarFile) }}"
                                alt="Foto profil {{ $userName }}" width="40" height="40"
                                class="h-10 w-10 rounded-full object-cover border-2 border-gray-200 flex-shrink-0">
                        @else
                            <span class="dash-avatar-initial" aria-hidden="true">{{ $userInitial ?: 'U' }}</span>
                        @endif
                    </button>

                    <div class="dropdown-menu dropdown-menu-right rounded-2xl shadow-lg border border-gray-200 mt-2 p-2 min-w-[210px]" aria-labelledby="userProfileDropdown">
                        <div class="px-3 py-2 border-b border-gray-100 md:hidden">
                            <p class="text-xs font-bold text-[#111827] mb-0 truncate">{{ $userName }}</p>
                            <p class="text-[11px] text-[#4B5563] mb-0">
                                @if(Auth::user()->role_id == \App\Enums\Role::ADMIN->value) Administrator @elseif(Auth::user()->role_id == \App\Enums\Role::SELLER->value) Seller @else Customer @endif
                            </p>
                        </div>
                        @if(Auth::user()->role_id == \App\Enums\Role::SELLER->value)
                            <a class="dropdown-item rounded-xl text-sm font-semibold py-2.5 px-3 flex items-center gap-2 min-h-[44px]" href="{{ url('/seller/profil') }}">
                                <i class="bi bi-shop text-[#4B5563]" aria-hidden="true"></i> Profil Toko
                            </a>
                        @elseif(Auth::user()->role_id == \App\Enums\Role::CUSTOMER->value)
                            <a class="dropdown-item rounded-xl text-sm font-semibold py-2.5 px-3 flex items-center gap-2 min-h-[44px]" href="{{ url('/profile_customer/' . Auth::id()) }}">
                                <i class="bi bi-person text-[#4B5563]" aria-hidden="true"></i> Profil Saya
                            </a>
                        @elseif(Auth::user()->role_id == \App\Enums\Role::ADMIN->value)
                            <a class="dropdown-item rounded-xl text-sm font-semibold py-2.5 px-3 flex items-center gap-2 min-h-[44px]" href="{{ route('admin.setting_website') }}">
                                <i class="bi bi-gear text-[#4B5563]" aria-hidden="true"></i> Pengaturan Website
                            </a>
                        @endif
                        <a class="dropdown-item rounded-xl text-sm font-semibold py-2.5 px-3 flex items-center gap-2 min-h-[44px]" href="{{ url('ganti_password') }}">
                            <i class="bi bi-key text-[#4B5563]" aria-hidden="true"></i> Ganti Password
                        </a>
                        <div class="dropdown-divider my-1"></div>
                        <a class="dropdown-item rounded-xl text-sm font-semibold py-2.5 px-3 text-[#B91C1C] flex items-center gap-2 min-h-[44px]" href="#" data-toggle="modal" data-target="#exampleModal">
                            <i class="bi bi-box-arrow-right text-[#B91C1C]" aria-hidden="true"></i> Logout
                        </a>
                    </div>
                </div>
            @else
                <a href="{{ url('login') }}" class="inline-flex items-center justify-center min-h-[44px] px-3 sm:px-4 bg-[#5417D7] hover:bg-[#4312AD] text-white font-bold text-sm rounded-xl no-underline transition-colors whitespace-nowrap">
                    Masuk
                </a>
            @endauth
        </div>
    </div>

    <!-- Mobile Expandable Search Panel -->
    <div id="mobile-search-panel" class="mobile-search-panel lg:hidden">
        <form action="{{ route('premium.katalog') }}" method="GET" role="search" class="flex items-center gap-2">
            <label for="mobile-search-input" class="sr-only">Cari produk atau layanan</label>
            <input id="mobile-search-input" type="search" name="search" value="{{ request('search') }}" placeholder="Cari produk, source code, akun..."
                class="dash-search-input flex-1">
            <button type="submit" class="min-h-[44px] px-4 rounded-xl bg-[#5417D7] hover:bg-[#4312AD] text-white font-bold text-sm border-0 cursor-pointer flex-shrink-0">
                Cari
            </button>
        </form>
    </div>
</header>
