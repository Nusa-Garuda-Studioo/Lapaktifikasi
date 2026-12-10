<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.layout.head')
</head>
<body class="dashpro-body" @auth data-live-badges-url="{{ route('live.badges') }}" @endauth>
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    <!-- Mobile Slide-in Navigation Drawer -->
    @include('partials.layout.mobile_nav')

    <div class="min-h-screen flex flex-row justify-start">
        <!-- Desktop Left Sidebar (>= 1024px) -->
        @include('partials.layout.sidebar')

        <!-- Main Workspace Area -->
        <div class="app-main-wrapper flex-1 min-w-0 w-full flex flex-col justify-between">
            <div class="min-w-0">
                <!-- Single Unified Topbar (Mobile & Desktop) -->
                @include('partials.layout.topbar')

                <!-- Main Content Body -->
                <main id="main-content" class="app-main-content">
                    @include('partials.layout.alerts')
                    @yield('content')
                </main>
            </div>
        </div>
    </div>

    <!-- Role-Aware Mobile Bottom Navigation Bar (< 1024px) -->
    @include('partials.layout.mobile_bottom_nav')

    <!-- Modals & Core Scripts -->
    @include('partials.layout.footer')
</body>
</html>
