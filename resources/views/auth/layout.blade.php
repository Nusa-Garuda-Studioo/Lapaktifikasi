<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>

    <link rel="icon" type="image/png" href="{{ isset($websiteSettings) && $websiteSettings->favicon_path ? asset($websiteSettings->favicon_path) : asset('assets/img/favicon.png') }}">

    <!-- PWA Manifest & Meta -->
    @include('partials.pwa_head')

    <!-- Fonts (Non-blocking) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" media="print" onload="this.media='all'">
    <noscript>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap">
    </noscript>

    <!-- Bootstrap Icons (Non-blocking) -->
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    </noscript>

    <style>
        :root {
            --surface-canvas: #F8FAFC;
            --surface-card: #FFFFFF;
            --ink-primary: #111827;
            --ink-secondary: #4B5563;
            --border-subtle: #E5E7EB;
            --border-control: #94A3B8;
            --accent-brand: #5417D7;
            --accent-brand-dark: #4312AD;
        }

        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            -webkit-text-size-adjust: 100%;
            overflow-x: clip;
        }

        body {
            background-color: var(--surface-canvas);
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: var(--ink-primary);
            min-height: 100vh;
            min-height: 100dvh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
        }

        a:focus-visible,
        button:focus-visible,
        input:focus-visible {
            outline: 2px solid var(--accent-brand);
            outline-offset: 2px;
        }

        .auth-container {
            width: 100%;
            max-width: 980px;
            margin: 0 auto;
            padding: 20px 16px calc(24px + env(safe-area-inset-bottom, 0px));
        }

        .auth-main-card {
            background: var(--surface-card);
            border: 1px solid var(--border-subtle);
            border-radius: 20px;
            box-shadow: 0 12px 32px rgba(17, 24, 39, 0.07);
            overflow: hidden;
            display: grid;
            grid-template-columns: 1fr;
        }

        @media (min-width: 992px) {
            .auth-main-card {
                grid-template-columns: 1fr 0.95fr;
            }
        }

        .auth-form-col {
            padding: 28px 22px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        @media (min-width: 640px) {
            .auth-form-col {
                padding: 40px 44px;
            }
        }

        .auth-brand-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 24px;
        }

        .auth-brand-logo {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            min-height: 44px;
        }

        .auth-brand-img {
            max-height: 38px;
            width: auto;
            object-fit: contain;
        }

        .auth-brand-icon {
            width: 40px;
            height: 40px;
            background: #111827;
            color: #ffffff;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.2rem;
            font-family: 'Space Grotesk', sans-serif;
        }

        .auth-brand-text {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.2rem;
            font-weight: 700;
            color: #111827;
            letter-spacing: -0.02em;
        }

        .auth-back-home {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            min-height: 44px;
            padding: 0 10px;
            border-radius: 10px;
            color: var(--ink-secondary);
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .auth-back-home:hover {
            background: #F3F4F6;
            color: #111827;
        }

        .auth-form-title {
            font-family: 'Space Grotesk', sans-serif;
            font-size: clamp(1.4rem, 3vw, 1.7rem);
            font-weight: 700;
            color: #111827;
            margin-bottom: 6px;
            letter-spacing: -0.02em;
        }

        .auth-form-subtitle {
            font-size: 0.92rem;
            color: var(--ink-secondary);
            margin-bottom: 22px;
        }

        .auth-alert {
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 18px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
            line-height: 1.45;
        }

        .auth-alert-success {
            background: #DCFCE7;
            border: 1px solid #BBF7D0;
            color: #15803D;
        }

        .auth-alert-danger {
            background: #FEE2E2;
            border: 1px solid #FECACA;
            color: #B91C1C;
        }

        .auth-alert-info {
            background: #E0F2FE;
            border: 1px solid #BAE6FD;
            color: #0369A1;
        }

        .auth-field {
            margin-bottom: 16px;
        }

        .auth-label-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 6px;
        }

        .auth-label {
            font-weight: 700;
            font-size: 0.84rem;
            color: #1F2937;
            display: block;
            margin-bottom: 6px;
        }

        .auth-label-row .auth-label {
            margin-bottom: 0;
        }

        .auth-input-group {
            position: relative;
        }

        .auth-input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #4B5563;
            font-size: 1.05rem;
            pointer-events: none;
        }

        .auth-control {
            width: 100%;
            min-height: 48px;
            border: 1.5px solid var(--border-control);
            border-radius: 10px;
            padding: 11px 14px 11px 42px;
            font-size: 1rem;
            color: #111827;
            background: #FFFFFF;
            font-family: 'Plus Jakarta Sans', sans-serif;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .auth-control.has-toggle {
            padding-right: 48px;
        }

        .auth-control.is-invalid {
            border-color: #B91C1C;
        }

        .auth-control::placeholder {
            color: #6B7280;
        }

        .auth-control:focus {
            outline: none;
            border-color: var(--accent-brand);
            box-shadow: 0 0 0 3px rgba(84, 23, 215, 0.15);
        }

        .btn-toggle-password {
            position: absolute;
            right: 2px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #4B5563;
            font-size: 1.1rem;
            cursor: pointer;
            width: 44px;
            height: 44px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-toggle-password:hover {
            color: #111827;
            background: #F3F4F6;
        }

        .auth-error {
            color: #B91C1C;
            font-size: 0.82rem;
            font-weight: 600;
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .auth-check-row {
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 44px;
            margin-bottom: 18px;
            cursor: pointer;
            font-size: 0.9rem;
            color: #374151;
            font-weight: 500;
        }

        .auth-check-row input {
            width: 18px;
            height: 18px;
            accent-color: var(--accent-brand);
            flex-shrink: 0;
        }

        .btn-auth-primary {
            background: #111827;
            border: 1.5px solid #111827;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.95rem;
            border-radius: 12px;
            min-height: 48px;
            width: 100%;
            padding: 12px 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            cursor: pointer;
            font-family: 'Plus Jakarta Sans', sans-serif;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .btn-auth-primary:hover {
            background: var(--accent-brand);
            border-color: var(--accent-brand);
            color: #ffffff;
        }

        .btn-auth-google {
            background: #ffffff;
            border: 1.5px solid #CBD5E1;
            color: #111827;
            font-weight: 700;
            font-size: 0.92rem;
            border-radius: 12px;
            min-height: 48px;
            width: 100%;
            padding: 12px 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .btn-auth-google:hover {
            background: #F8FAFC;
            border-color: #94A3B8;
        }

        .auth-divider {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 18px 0;
            color: #4B5563;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .auth-divider::before,
        .auth-divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #E5E7EB;
        }

        .auth-divider span {
            padding: 0 12px;
        }

        .auth-link {
            color: var(--accent-brand);
            font-weight: 700;
            text-decoration: underline;
            text-underline-offset: 2px;
            display: inline-flex;
            align-items: center;
            min-height: 36px;
        }

        .auth-link:hover {
            color: var(--accent-brand-dark);
        }

        .auth-footer-note {
            text-align: center;
            margin-top: 20px;
            font-size: 0.875rem;
            color: var(--ink-secondary);
        }

        .auth-footer-sub {
            margin-top: 6px;
            font-size: 0.78rem;
            color: var(--ink-secondary);
        }

        /* Right Panel (Desktop >= 992px) */
        .auth-visual-col {
            display: none;
            background: #F8FAFC;
            border-left: 1px solid var(--border-subtle);
            padding: 36px;
        }

        @media (min-width: 992px) {
            .auth-visual-col {
                display: flex;
                align-items: center;
                justify-content: center;
            }
        }

        .auth-visual-frame {
            border: 2px solid #111827;
            border-radius: 18px;
            background: #FFFFFF;
            padding: 32px 24px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: center;
            text-align: center;
            height: 100%;
            width: 100%;
            gap: 18px;
        }

        .auth-hero-img {
            max-height: 230px;
            width: auto;
            object-fit: contain;
            display: block;
            margin: 0 auto;
        }

        .auth-visual-title {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            color: #111827;
            font-size: 1.2rem;
            margin-top: 16px;
            margin-bottom: 8px;
        }

        .auth-visual-desc {
            font-size: 0.9rem;
            color: var(--ink-secondary);
            line-height: 1.6;
        }

        .auth-help-text {
            font-size: 0.85rem;
            color: var(--ink-secondary);
            font-weight: 500;
        }

        .auth-help-text a {
            color: var(--accent-brand);
            font-weight: 700;
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <main class="auth-container">
        <div class="auth-main-card">
            <!-- Left Side: Form -->
            <div class="auth-form-col">
                <div class="auth-brand-row">
                    <a href="{{ url('/') }}" class="auth-brand-logo">
                        @if(isset($websiteSettings) && $websiteSettings->logo_path)
                            <img src="{{ \App\Support\MediaUrl::optimized($websiteSettings->logo_path) }}" alt="{{ $websiteSettings->site_name ?? 'Lapaktifikasi' }}" width="130" height="38" class="auth-brand-img">
                        @else
                            <div class="auth-brand-icon" aria-hidden="true">L</div>
                            <div class="auth-brand-text">{{ $websiteSettings->site_name ?? 'Lapaktifikasi' }}</div>
                        @endif
                    </a>
                    <a href="{{ url('/') }}" class="auth-back-home">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i> Beranda
                    </a>
                </div>

                @yield('content')
            </div>

            <!-- Right Side: Desktop Visual Panel -->
            <aside class="auth-visual-col" aria-label="Informasi Lapaktifikasi">
                <div class="auth-visual-frame">
                    <div style="margin: auto 0;">
                        @php
                            $authHero = (isset($websiteSettings) && $websiteSettings->auth_hero_path)
                                ? \App\Support\MediaUrl::optimized($websiteSettings->auth_hero_path)
                                : \App\Support\MediaUrl::optimized('assets/img/auth_hero.png');
                        @endphp
                        <img src="{{ $authHero }}" alt="Ilustrasi {{ $websiteSettings->site_name ?? 'Lapaktifikasi' }}" width="260" height="230" loading="lazy" decoding="async" class="auth-hero-img">
                        <h2 class="auth-visual-title">Transaksi Cepat &amp; Terpercaya</h2>
                        <p class="auth-visual-desc">{{ isset($websiteSettings) && $websiteSettings->site_description ? $websiteSettings->site_description : 'Beli produk digital, source code, dan akun premium dengan pengiriman otomatis 24/7 serta garansi resmi.' }}</p>
                    </div>

                    <div class="auth-help-text">
                        Butuh bantuan? <a href="{{ isset($websiteSettings) && $websiteSettings->contact_phone ? 'https://wa.me/' . preg_replace('/[^0-9]/', '', $websiteSettings->contact_phone) : 'https://wa.me/6287897600086' }}" target="_blank" rel="noopener noreferrer">Hubungi Admin</a>
                    </div>
                </div>
            </aside>
        </div>
    </main>

    <script>
        function togglePasswordVisibility(inputId, btnElement) {
            var input = document.getElementById(inputId);
            if (!input) return;
            var icon = btnElement.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                btnElement.setAttribute('aria-pressed', 'true');
                if (icon) {
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                }
            } else {
                input.type = 'password';
                btnElement.setAttribute('aria-pressed', 'false');
                if (icon) {
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                }
            }
        }

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js').catch(function () {});
            });
        }
    </script>
    <script src="{{ asset('js/lp-guard.js') }}?v={{ file_exists(public_path('js/lp-guard.js')) ? filemtime(public_path('js/lp-guard.js')) : 1 }}"></script>
</body>

</html>
