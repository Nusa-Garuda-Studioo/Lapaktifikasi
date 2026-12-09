@php
    $siteName = isset($websiteSettings) && $websiteSettings->site_name ? $websiteSettings->site_name : 'Lapaktifikasi';
@endphp

<!-- Backdrop Overlay for Mobile Drawer -->
<div id="mobile-drawer-overlay" class="mobile-drawer-overlay lg:hidden" aria-hidden="true"></div>

<!-- Slide-in Mobile Drawer Navigation -->
<aside id="mobile-drawer" class="mobile-drawer-panel lg:hidden" role="dialog" aria-modal="true" aria-label="Navigasi utama mobile" aria-hidden="true">
    <div class="flex items-center justify-between pb-3 mb-4 border-b border-gray-200">
        <a href="{{ url('/') }}" class="flex items-center gap-2 no-underline min-w-0">
            @if(isset($websiteSettings) && $websiteSettings->logo_path)
                <img src="{{ \App\Support\MediaUrl::optimized($websiteSettings->logo_path) }}" alt="{{ $siteName }}" width="120" height="32" class="h-8 max-w-[160px] w-auto object-contain">
            @else
                <span class="font-display font-bold text-lg text-[#111827] truncate">{{ $siteName }}</span>
            @endif
        </a>
        <button type="button" id="mobile-drawer-close" aria-label="Tutup menu navigasi"
            class="min-w-[44px] min-h-[44px] rounded-xl bg-gray-100 hover:bg-gray-200 text-[#111827] flex items-center justify-center border border-gray-300 cursor-pointer">
            <i class="bi bi-x-lg text-base" aria-hidden="true"></i>
        </button>
    </div>

    <div class="mobile-drawer-content flex-1">
        @auth
            @if(Auth::user()->role_id == \App\Enums\Role::ADMIN->value)
                @include('partials.layout.sidebar_admin', ['hideBrandHeader' => true])
            @elseif(Auth::user()->role_id == \App\Enums\Role::SELLER->value)
                @include('partials.layout.sidebar_seller', ['hideBrandHeader' => true])
            @else
                @include('partials.layout.sidebar_customer', ['hideBrandHeader' => true])
            @endif
        @else
            @include('partials.layout.sidebar_customer', ['hideBrandHeader' => true])
        @endauth
    </div>

    <div class="pt-4 mt-4 border-t border-gray-200 text-center">
        <p class="text-xs text-[#4B5563] mb-0">
            &copy; {{ date('Y') }} {{ $siteName }}
        </p>
    </div>
</aside>
