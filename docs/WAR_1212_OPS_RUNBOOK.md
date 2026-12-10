# Runbook Operasional Event War 12.12 (4.000–7.000+ User Serentak)

Panduan ini mencakup langkah praktis memperbaiki Redis yang gagal menyala di VPS, menyambungkan Cloudflare Free + Turnstile, tuning VPS (Nginx, PHP-FPM, MySQL), serta checklist persiapan Hari-H agar War 12.12 berjalan stabil.

---

## Bagian A — Memperbaiki Redis Error / Tidak Mau Nyala di VPS (Ubuntu/Debian)

> Aplikasi Lapaktifikasi sudah berjalan **Dual-Mode**: jika Redis mati, sistem otomatis fallback ke **DB Atomic Gate**. Namun untuk beban **4.000–7.000 user serentak**, menyalakan Redis memberi lonjakan performa hingga **50x–100x** karena 6.999 user yang kalah ditolak `<1ms` di memori tanpa menyentuh MySQL.

### 1. Cek Penyebab Pasti Error Redis
Jalankan lewat SSH sebagai `root` / `sudo`:
```bash
sudo systemctl status redis-server --no-pager -l
sudo journalctl -u redis-server -n 50 --no-pager
```

### 2. Perbaikan 5 Penyebab Paling Umum Redis Gagal Start di VPS
1. **Permission folder `/var/lib/redis`, `/var/log/redis`, `/run/redis` rusak:**
   ```bash
   sudo mkdir -p /var/lib/redis /var/log/redis /run/redis
   sudo chown -R redis:redis /var/lib/redis /var/log/redis /run/redis
   sudo chmod 750 /var/lib/redis /var/log/redis /run/redis
   ```
2. **Kernel `vm.overcommit_memory` belum aktif (sering bikin Redis crash saat fork/RDB):**
   ```bash
   echo "vm.overcommit_memory = 1" | sudo tee -a /etc/sysctl.conf
   sudo sysctl -p
   ```
3. **Konflik IPv6 (`bind 127.0.0.1 ::1`) di VPS yang menonaktifkan IPv6:**
   Buka `/etc/redis/redis.conf` lalu ubah baris `bind` menjadi IPv4 loopback saja:
   ```conf
   bind 127.0.0.1
   supervised systemd
   maxmemory 512mb
   maxmemory-policy allkeys-lru
   # Matikan RDB snapshot berat saat war agar tidak ada latency spike
   save ""
   ```
4. **File dump RDB korup di `/var/lib/redis/dump.rdb`:**
   ```bash
   sudo mv /var/lib/redis/dump.rdb /var/lib/redis/dump.rdb.bak 2>/dev/null || true
   ```
5. **Port 6379 sudah dipakai proses nyangkut:**
   ```bash
   sudo ss -tulpn | grep 6379
   # Jika ada proses redis-server zombie:
   sudo pkill -9 redis-server || true
   ```

### 3. Nyalakan & Verifikasi Redis
```bash
sudo systemctl daemon-reload
sudo systemctl enable --now redis-server
redis-cli ping
# Output wajib: PONG
```

### 4. Aktifkan Redis Terisolasi 3 DB di `.env` Laravel Produksi
Pastikan `predis/predis` sudah terpasang (atau ubah `REDIS_CLIENT=phpredis` bila ekstensi PHP `phpredis` aktif di VPS), lalu ubah `.env`:
```env
CACHE_STORE=redis
CACHE_DRIVER=redis
SESSION_DRIVER=redis
SESSION_CONNECTION=session
QUEUE_CONNECTION=redis
REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
REDIS_DB=0
REDIS_CACHE_DB=1
REDIS_SESSION_DB=2
REDIS_TIMEOUT=2.0
REDIS_READ_WRITE_TIMEOUT=2.0
```
Isolasi 3 DB ini memastikan `php artisan app:cache-warmup --flush` atau tombol **Bersihkan Semua Cache Publik (DB 1)** di Admin **tidak pernah me-logout user** (Session aman di DB 2) dan **tidak menghapus antrean Queue** (Queue aman di DB 0).

Lalu jalankan:
```bash
php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan app:cache-warmup
```
Cek di halaman **Admin > Setting Website > Status & Kontrol Cache Redis** (badge **`TERHUBUNG (PONG ... ms)`**) dan **Admin > Event > Detail Event** (badge **`Gate: Redis Lua (<1ms)`**).

---

## Bagian B — Setup Cloudflare Free + Cloudflare Turnstile

1. **Cloudflare DNS & SSL:**
   - Arahkan domain produksi lewat proxy Cloudflare (awan oranye **Proxied**).
   - SSL/TLS mode: **Full (Strict)**.
   - Aktifkan **Bot Fight Mode** (Security > Bots) pada paket Free.
2. **Cloudflare Cache Rules (Hemat 80% Bandwidth VPS):**
   - **Rule 1 (Cache Static Assets):** Jika URI Path berakhir `.css`, `.js`, `.png`, `.jpg`, `.webp`, `.woff2` → Edge Cache TTL `1 month`.
   - **Rule 2 (Bypass Dynamic/War):** Jika URI Path diawali `/api/war/`, `/api/live/`, `/proses_checkout`, `/metode_pembayaran`, `/login`, `/pendaftaran`, `/admin/` → **Bypass Cache**.
3. **Cloudflare Turnstile (Anti-Bot Gratis Tanpa Batas):**
   - Masuk Dashboard Cloudflare → **Turnstile** → **Add Widget**.
   - Masukkan domain produksi → Widget Mode: **Managed** (otomatis tak terlihat bagi manusia, memblokir bot/headless).
   - Salin **Site Key** & **Secret Key** ke `.env` produksi:
     ```env
     TURNSTILE_ENABLED=true
     TURNSTILE_SITE_KEY=0x4AAAAAAA...
     TURNSTILE_SECRET_KEY=0x4AAAAAAA...
     ```
   - Jalankan `php artisan config:cache`.

---

## Bagian C — Tuning VPS (Nginx, PHP-FPM, MySQL, Scheduler)

### 1. Nginx (`/etc/nginx/nginx.conf` & vhost)
```nginx
worker_processes auto;
worker_rlimit_nofile 65535;

events {
    worker_connections 4096;
    multi_accept on;
}

http {
    keepalive_timeout 15;
    keepalive_requests 1000;
    # Proteksi L7 di Nginx sebelum menyentuh PHP-FPM
    limit_req_zone $http_cf_connecting_ip zone=war_zone:20m rate=15r/s;
}
```
Pada `location ~ ^/api/war/claim/` di vhost situs:
```nginx
limit_req zone=war_zone burst=20 nodelay;
limit_req_status 429;
```

### 2. PHP-FPM (`/etc/php/8.2/fpm/pool.d/www.conf` atau 8.3)
Gunakan rumus `pm.max_children = (RAM tersedia untuk PHP dalam MB) / 45 MB`:
- VPS **4 GB RAM**: `pm = static`, `pm.max_children = 50`, `pm.max_requests = 1000`
- VPS **8 GB RAM**: `pm = static`, `pm.max_children = 110`, `pm.max_requests = 1000`
- Pastikan **OPcache** aktif di `php.ini` (`opcache.enable=1`, `opcache.memory_consumption=256`, `opcache.validate_timestamps=0` saat Hari-H).

### 3. MySQL (`/etc/mysql/mysql.conf.d/mysqld.cnf`)
```ini
[mysqld]
max_connections = 300
innodb_buffer_pool_size = 1G   # sesuaikan 40-50% RAM VPS
innodb_flush_log_at_trx_commit = 2
```

### 4. Cron Scheduler & Queue Worker (Wajib untuk Auto-Release 5 Menit!)
Pastikan crontab server menjalankan scheduler setiap menit:
```cron
* * * * * cd /path/to/lapaktifikasi_web && php artisan schedule:run >> /dev/null 2>&1
```
Dan jalankan Supervisor untuk queue worker (notifikasi WA/Telegram/email berjalan di background agar checkout instan):
```bash
php artisan queue:work redis --sleep=1 --tries=3 --max-time=3600
```

---

## Bagian D — Checklist Operasional Hari-H (12 Desember 2026)

- **H-24 Jam:**
  - Jalankan `php artisan migrate --force`.
  - Buat Event 12.12 di Admin Event, tambahkan Main Prize Rp 0 (`kuota_promo = 1`, centang **War Gate** & **Kunci sebelum mulai**) dan item Diskon 90% (`TTL = 5 menit`, centang **War Gate**).
  - Pastikan stok akun fisik (`tbl_stok_akun`) status `tersedia` minimal sama dengan `kuota_promo`.
  - Uji beban di staging dengan `k6 run tests/load/war_1212_k6.js`.
- **H-30 Menit (11:42 WIB):**
  - Cek `redis-cli ping` → `PONG`.
  - Cek halaman Admin Event → pastikan badge **`Gate: Redis Lua (<1ms)`** menyala.
  - Klik **Aktifkan War Mode & Sync Pool** pada Event 12.12 (atau biarkan otomatis aktif di H-10 menit).
  - Klik **Sync Pool** pada Main Prize 1 stok dan pastikan tertulis `Sisa slot siap war: 1 / 1`.
- **Jam 12:12:00 WIB:**
  - Pantau `htop`, `redis-cli monitor` (singkat), dan tabel **Audit Log Klaim War** di Admin Event.
  - Verifikasi 1 pemenang tercatat beserta durasi milidetik dan status `MENANG RP 0`.
- **H+30 Menit (12:42 WIB):**
  - Jika tadi mengaktifkan War Mode manual, klik **Matikan War Mode Manual** agar polling badge normal berjalan kembali.
