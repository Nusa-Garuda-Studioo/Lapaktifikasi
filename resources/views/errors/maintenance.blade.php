<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Dalam Pemeliharaan - Lapaktifikasi</title>
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#5417D7">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Space+Grotesk:wght@700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #F8FAFC;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 16px;
            color: #111827;
            line-height: 1.6;
        }
        .maintenance-card {
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 20px;
            box-shadow: 0 8px 24px rgba(17, 24, 39, 0.06);
            padding: 36px 24px;
            max-width: 520px;
            width: 100%;
            text-align: center;
        }
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #FEF3C7;
            color: #92400E;
            font-weight: 700;
            font-size: 0.8rem;
            padding: 6px 14px;
            border-radius: 9999px;
            margin-bottom: 18px;
        }
        .maintenance-title {
            font-family: 'Space Grotesk', sans-serif;
            font-size: clamp(1.4rem, 3.5vw, 1.85rem);
            font-weight: 700;
            color: #111827;
            margin-bottom: 12px;
            line-height: 1.25;
        }
        .maintenance-desc {
            color: #4B5563;
            font-size: 0.95rem;
            margin-bottom: 28px;
        }
        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        @media (min-width: 480px) {
            .maintenance-card { padding: 44px 36px; }
            .action-buttons { flex-direction: row; justify-content: center; }
        }
        .btn-primary-custom,
        .btn-outline-custom {
            min-height: 48px;
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.92rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .btn-primary-custom {
            background: #5417D7;
            color: #FFFFFF;
            border: 1.5px solid #5417D7;
        }
        .btn-primary-custom:hover { background: #4312AD; }
        .btn-outline-custom {
            background: #FFFFFF;
            color: #111827;
            border: 1.5px solid #CBD5E1;
        }
        .btn-outline-custom:hover { background: #F3F4F6; }
        .btn-primary-custom:focus-visible,
        .btn-outline-custom:focus-visible { outline: 2px solid #5417D7; outline-offset: 2px; }
        .footer-note {
            margin-top: 24px;
            padding-top: 18px;
            border-top: 1px solid #E5E7EB;
            font-size: 0.82rem;
            color: #4B5563;
        }
    </style>
</head>
<body>
    <main class="maintenance-card">
        <span class="status-pill">Mode Pemeliharaan Aktif</span>
        <h1 class="maintenance-title">Dashboard Sedang Dalam Pemeliharaan</h1>
        <p class="maintenance-desc">
            Fitur dashboard dan area member sedang ditingkatkan agar lebih cepat dan stabil. Halaman utama dan login tetap dapat diakses seperti biasa.
        </p>
        <div class="action-buttons">
            <a href="{{ url('/') }}" class="btn-primary-custom">Halaman Utama</a>
            <a href="{{ url('/login') }}" class="btn-outline-custom">Masuk ke Akun</a>
        </div>
        <div class="footer-note">&copy; {{ date('Y') }} Lapaktifikasi. Hak Cipta Dilindungi.</div>
    </main>
</body>
</html>
