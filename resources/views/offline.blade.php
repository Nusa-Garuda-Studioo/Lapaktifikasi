<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Koneksi Terputus - Lapaktifikasi</title>
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#5417D7">
    <link rel="icon" type="image/png" href="{{ asset('assets/img/pwa/icon-192x192.png') }}">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: #F8FAFC;
            color: #111827;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 16px;
            line-height: 1.55;
        }
        .offline-card {
            width: 100%;
            max-width: 440px;
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 20px;
            padding: 32px 24px;
            text-align: center;
            box-shadow: 0 8px 24px rgba(17, 24, 39, 0.06);
        }
        .icon-box {
            width: 64px;
            height: 64px;
            margin: 0 auto 20px;
            border-radius: 16px;
            background: #FEE2E2;
            color: #B91C1C;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        h1 {
            font-size: 1.35rem;
            font-weight: 800;
            color: #111827;
            margin-bottom: 10px;
        }
        .desc {
            color: #4B5563;
            font-size: 0.9375rem;
            margin-bottom: 24px;
        }
        .actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .btn {
            width: 100%;
            min-height: 48px;
            padding: 12px 18px;
            border-radius: 12px;
            font-size: 0.9375rem;
            font-weight: 700;
            cursor: pointer;
            border: 1.5px solid transparent;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-primary {
            background: #5417D7;
            color: #FFFFFF;
            border-color: #5417D7;
        }
        .btn-primary:hover { background: #4312AD; }
        .btn-primary:disabled { opacity: 0.7; cursor: wait; }
        .btn-secondary {
            background: #FFFFFF;
            color: #111827;
            border-color: #CBD5E1;
        }
        .btn-secondary:hover { background: #F3F4F6; }
        .btn:focus-visible { outline: 2px solid #5417D7; outline-offset: 2px; }
        .info-grid {
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid #E5E7EB;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            text-align: left;
        }
        @media (max-width: 380px) {
            .info-grid { grid-template-columns: 1fr; }
        }
        .info-item {
            padding: 12px;
            border-radius: 12px;
            background: #F8FAFC;
            border: 1px solid #E5E7EB;
        }
        .info-item strong {
            display: block;
            font-size: 0.8125rem;
            color: #111827;
            margin-bottom: 4px;
        }
        .info-item p {
            font-size: 0.78rem;
            color: #4B5563;
            line-height: 1.4;
        }
        .brand-foot {
            margin-top: 20px;
            font-size: 0.8rem;
            color: #4B5563;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <main class="offline-card">
        <div class="icon-box" aria-hidden="true">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="2" y1="2" x2="22" y2="22"></line>
                <path d="M8.5 16.5a5 5 0 0 1 7 0"></path>
                <path d="M2 8.82a15 15 0 0 1 4.17-2.65"></path>
                <path d="M10.66 5c4.01-.36 8.14.9 11.34 3.76"></path>
                <path d="M16.85 11.25a10 10 0 0 1 2.22 1.68"></path>
                <path d="M5 13a10 10 0 0 1 5.24-2.76"></path>
                <line x1="12" y1="20" x2="12.01" y2="20"></line>
            </svg>
        </div>

        <h1>Koneksi Internet Terputus</h1>
        <p class="desc">Perangkat Anda sedang offline atau sinyal tidak stabil. Periksa koneksi Wi-Fi atau data seluler lalu coba lagi.</p>

        <div class="actions">
            <button type="button" onclick="tryReconnect()" id="btn-retry" class="btn btn-primary">
                <span id="retry-text">Coba Hubungkan Kembali</span>
            </button>
            <button type="button" onclick="window.history.back()" class="btn btn-secondary">
                Kembali ke Halaman Sebelumnya
            </button>
        </div>

        <div class="info-grid">
            <div class="info-item">
                <strong>Data Tersimpan</strong>
                <p>Halaman yang pernah dibuka tetap aman di perangkat Anda.</p>
            </div>
            <div class="info-item">
                <strong>Muat Ulang Otomatis</strong>
                <p>Halaman akan dimuat ulang begitu koneksi pulih.</p>
            </div>
        </div>

        <div class="brand-foot">Lapaktifikasi</div>
    </main>

    <script>
        function tryReconnect() {
            var btn = document.getElementById('btn-retry');
            var text = document.getElementById('retry-text');
            text.textContent = 'Memeriksa jaringan...';
            btn.disabled = true;

            if (navigator.onLine) {
                window.location.reload();
            } else {
                setTimeout(function () {
                    text.textContent = 'Belum ada internet, coba lagi';
                    btn.disabled = false;
                }, 1000);
            }
        }

        window.addEventListener('online', function () {
            document.getElementById('retry-text').textContent = 'Koneksi pulih, memuat...';
            setTimeout(function () { window.location.reload(); }, 500);
        });
    </script>
</body>
</html>
