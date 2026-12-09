# LAPORAN AUDIT KEAMANAN KODE STATIS (SAST)
## Platform Marketplace Lapaktifikasi (Laravel 13)
**Tanggal Audit:** 8 November 2026  
**Auditor:** Security Code Auditor (Static Code Analysis)  
**Metodologi:** Static Application Security Testing (SAST) — Read-Only & Non-Destructive  
**Cakupan:** Controller, Middleware, Model, Route, Job/Observer, Form Request, Command, Config, Migration, dan Blade Views.

---

## DAFTAR ISI & RINGKASAN EKSEKUTIF

| No | Fokus Area Keamanan | Status Temuan | Tingkat Risiko Maksimal |
|:---:|:---|:---:|:---:|
| 1 | **Pembayaran & Webhook** | Ditemukan Kerentanan | **CRITICAL** |
| 8 | **SQL Injection** | **Aman (Clean)** | **SECURE** |
| 9 | **Cross-Site Scripting (XSS)** | Ditemukan Kerentanan | **HIGH** |
| 2 | **Kepemilikan Kredensial & File Digital** | **Aman (Verified)** | **LOW / SECURE** |
| 3 | **Stok & Race Condition** | Ditemukan Kerentanan | **HIGH** |
| 4 | **Otorisasi & RBAC** | Ditemukan Kerentanan | **MEDIUM** |
| 5 | **Saldo & Penarikan Dana** | **Aman (Verified)** | **SECURE** |
| 6 | **Autentikasi & Session** | Ditemukan Kerentanan | **HIGH** |
| 7 | **Input Validation & Voucher** | Ditemukan Kerentanan | **MEDIUM** |
| 10 | **Brute Force & Account Lockout** | Ditemukan Kerentanan | **MEDIUM** |
| 11 | **Application-Layer DDoS & Resource Exhaustion** | Ditemukan Kerentanan | **HIGH** |
| 12 & 12.1 | **Malware, Ransomware & Polyglot File Upload** | Ditemukan Kerentanan Kritis | **CRITICAL** |
| 13 | **Man-in-the-Middle (MitM) & Transport Security** | Ditemukan Kerentanan | **MEDIUM** |
| 14 | **Zero-Day & Dependency Supply-Chain Risk** | Ditemukan Kerentanan | **HIGH** |

---

## 1. PEMBAYARAN & WEBHOOK

### [SEVERITY: HIGH]
- **Kategori:** 1. Pembayaran & Webhook
- **File & Baris:** `app/Http/Controllers/MidtransController.php:33-50`
- **Penjelasan Celah:**
  1. **Potensi Bypass Verifikasi Signature Jika Konfigurasi Kosong:**
     Pada method `callback()`:
     ```php
     $serverKey = config('midtrans.server_key');
     $hashed = hash('sha512', $request->order_id . $request->status_code . $request->gross_amount . $serverKey);
     if (!hash_equals($hashed, (string) $request->signature_key)) {
         return response()->json(['message' => 'Invalid signature'], 403);
     }
     ```
     Kode tidak memvalidasi apakah `$serverKey` bernilai null/empty string sebelum melakukan hashing. Jika environment variable `MIDTRANS_SERVER_KEY` belum diset atau terhapus pada `.env` server production, `$serverKey` bernilai `""`. Penyerang dapat membuat signature SHA-512 sendiri dari `order_id + status_code + gross_amount + ""` dan nilai `hash_equals` akan mengembalikan `true`.
  2. **Unauthenticated Webhook Log Flooding:**
     Record `MidtransWebhookLog::create(...)` dipanggil pada baris 40–45 sebelum verifikasi signature dilakukan. Siapa pun di internet dapat membanjiri endpoint `/api/callback` dengan request HTTP POST sampah berukuran besar untuk memenuhi disk database (Log Flooding DoS).
- **Skenario Eksploitasi (Teoretis):**
  Penyerang mendeteksi endpoint publik Midtrans. Saat terjadi miskonfigurasi server key pada server staging/production, penyerang mengirimkan status `settlement` dengan hash buatan sendiri tanpa server key. Transaksi palsu otomatis disetujui tanpa pembayaran nyata.
- **Rekomendasi Perbaikan:**
  Validasi keberadaan secret key dan signature key terlebih dahulu, serta lakukan logging hanya setelah otentikasi signature berhasil atau catat log error terpisah:
  ```php
  $serverKey = config('midtrans.server_key');
  $signatureKey = (string) $request->signature_key;

  if (empty($serverKey) || empty($signatureKey)) {
      Log::error('Midtrans callback rejected: server_key or signature_key is missing.');
      return response()->json(['message' => 'Unauthorized or misconfigured signature'], 403);
  }

  $hashed = hash('sha512', $request->order_id . $request->status_code . $request->gross_amount . $serverKey);
  if (!hash_equals($hashed, $signatureKey)) {
      Log::warning('Midtrans callback invalid signature attempt', ['order_id' => $request->order_id]);
      return response()->json(['message' => 'Invalid signature'], 403);
  }

  // Simpan log webhook setelah signature terverifikasi
  MidtransWebhookLog::create([
      'order_id' => $request->order_id,
      'status_code' => $request->status_code,
      'signature_key' => $signatureKey,
      'payload' => $request->all(),
  ]);
  ```

---

### [SEVERITY: MEDIUM]
- **Kategori:** 1. Pembayaran & Webhook
- **File & Baris:** `app/Http/Controllers/MidtransController.php:120-149`
- **Penjelasan Celah:**
  Pada method `handleLegacyZipCallback`:
  ```php
  $pembayaranProduk = PembayaranModel::create([
      'total' => $total,
      'metode' => $tipePembayaran,
      'order_id' => $order_id,
  ]);

  BeliProdukModel::where('order_id', $order_id)
      ->update(['status' => 'success', 'tanggal_transaksi' => $tanggal_saat_ini]);
  ```
  1. **Ketiadaan Idempotency Guard:** Tidak ada pengecekan apakah `$order_id` sudah pernah dibayar/berstatus `success`. Jika Midtrans mengirimkan retry notifikasi webhook HTTP 200 berulang kali untuk pesanan yang sama, record `PembayaranModel` akan terus dibuat ganda (*duplicate rows*), dan event email konfirmasi pembelian akan terkirim berulang kali.
  2. **Bypass Model Observer:** Pemanggilan `BeliProdukModel::where(...)->update(...)` mengeksekusi direct SQL mass-update yang membypass Eloquent Observers (`BeliProdukObserver`), sehingga penambahan saldo otomatis ke penjual gagal terpicu.
- **Skenario Eksploitasi (Teoretis):**
  Latensi jaringan menyebabkan Midtrans mengirim 3 kali callback dalam 1 detik. Tiga record pembayaran terbuat di database dan email konfirmasi terkirim 3 kali.
- **Rekomendasi Perbaikan:**
  ```php
  $beliProduk = BeliProdukModel::where('order_id', $order_id)->first();
  if (!$beliProduk || $beliProduk->status === 'success') {
      return response()->json(['message' => 'Order already processed or not found']);
  }

  PembayaranModel::firstOrCreate(
      ['order_id' => $order_id],
      ['total' => $total, 'metode' => $tipePembayaran]
  );

  $beliProduk->update([
      'status' => 'success',
      'tanggal_transaksi' => $tanggal_saat_ini,
  ]);
  ```

---

### [SEVERITY: MEDIUM]
- **Kategori:** 1. Pembayaran & Webhook
- **File & Baris:** `app/Http/Controllers/PakasirController.php:26-45`
- **Penjelasan Celah:**
  Webhook handler Pakasir (`/api/callback/pakasir`) tidak memvalidasi secret token atau signature header apapun pada request yang masuk. Handler langsung melakukan insert log payload mentah ke `pakasir_webhook_logs`, lalu mengeksekusi request HTTP outbound ke API Pakasir:
  `$verificationResult = $gateway->verifyStatus($orderId, $amount);`
  Meskipun status transaksi diverifikasi secara out-of-band via API Pakasir (mencegah manipulasi status sukses palsu), ketiadaan secret token memungkinkan penyerang mengirim ribuan request palsu untuk memicu server melakukan ribuan request outbound ke API Pakasir, memicu pemblokiran IP server (*outbound connection exhaustion* atau *IP ban* dari Pakasir).
- **Rekomendasi Perbaikan:**
  Tambahkan pengecekan shared secret token di header atau query parameter callback Pakasir (atau secret URL token yang tidak tertebak).

---

### [STATUS VERIFIKASI: AMAN]
- **Kategori:** 1. Pembayaran & Webhook (TriPay & Idempotensi Saldo Toko)
- **File:** `app/Http/Controllers/TriPayController.php:33-48` & `app/Services/PaymentProcessingService.php:35-58` & `app/Observers/PembelianObserver.php:44-79`
- **Hasil Audit:**
  - TriPay memvalidasi `hash_hmac('sha256', $rawContent, $privateKey)` dengan `hash_equals` dan memastikan key tidak kosong.
  - Idempotensi saldo toko dijamin: `PaymentProcessingService` menggunakan `Cache::lock` dan database transaction dengan `lockForUpdate()`. Transisi status diproteksi sehingga saldo hanya dikreditkan satu kali saat status berpindah dari non-success ke `success`.

---

## 8. SQL INJECTION

### [STATUS VERIFIKASI: AMAN / BEBAS SQL INJECTION]
- **Kategori:** 8. SQL Injection
- **File & Penelusuran:**
  - `app/Http/Controllers/PremiumCustomerController.php:200`
  - `app/Http/Controllers/Api/CatalogController.php:212`
  - `app/Http/Controllers/Api/CustomerPremiumController.php:189`
  - `app/Http/Controllers/ProductController.php:60, 441`
  - `app/Http/Controllers/ProductDigitalController.php:426`
- **Analisis Mendalam:**
  1. Pada seluruh pemanggilan `whereRaw`:
     ```php
     $q->whereRaw("LOWER(REPLACE(nama_produk, ' ', '-')) = ?", [strtolower($identifier)]);
     ```
     Input user selalu di-binding menggunakan positional parameter binding (`?`). Tidak ditemukan konkatenasi string SQL mentah (`$query . $userInput`).
  2. Filter katalog (`search`, `toko`, `kategori`) menggunakan Eloquent query builder:
     ```php
     $query->where(function($q) use ($search) {
         $q->where('nama_produk', 'like', '%' . $search . '%')
           ->orWhere('deskripsi', 'like', '%' . $search . '%');
     });
     ```
     Input user otomatis diperlakukan sebagai string literal oleh PDO prepared statements.
  3. Filter tanggal pada riwayat transaksi divalidasi dan di-parse terlebih dahulu melalui `Carbon::parse()` sebelum diumpankan ke `whereBetween()`.
  4. Live Stock Checker Ajax (`get_stok_varian(int $id_varian)`) menggunakan type-hint integer dan parameter binding Eloquent.
- **Kesimpulan:** Tidak ditemukan celah SQL Injection pada codebase ini.

---

## 9. CROSS-SITE SCRIPTING (XSS)

### [SEVERITY: HIGH]
- **Kategori:** 9. Cross-Site Scripting (XSS)
- **File & Baris:** `app/Models/News.php:72-89` & `resources/views/customer/news/show.blade.php:100`
- **Penjelasan Celah:**
  Fungsi pembersih HTML artikel berita (`News::cleanHtml`) mengandalkan regex kustom untuk mencegah XSS sebelum dirender menggunakan unescaped syntax Blade `{!! $news->clean_konten !!}`:
  ```php
  $cleaned = strip_tags($html, $allowedTags);
  $cleaned = preg_replace('/\s+on[a-zA-Z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $cleaned);
  $cleaned = preg_replace('/(href|src)\s*=\s*["\']\s*(javascript|vbscript|data(?!\s*:\s*image)):[^"\']*["\']/i', '$1="#"', $cleaned);
  ```
  Pembersihan HTML berbasis regex ini rentan di-bypass karena keterbatasan parser regex:
  1. **Tag Slash Separator:** Regex `\s+on...` mewajibkan whitespace (`\s+`). Pada browser modern, pemisah tag HTML5 dapat berupa slash tanpa spasi: `<img/onerror=alert(document.cookie) src=x>`. Pola ini tidak cocok dengan `\s+on` sehingga handler `onerror` tidak terhapus.
  2. **Unquoted / Malformed URI Scheme:** Regex `(href|src)\s*=\s*["\']` mewajibkan tanda kutip. Atribut tanpa tanda kutip seperti `<a href=javascript:alert(1)>` tidak tersaring.
  3. **SVG Data URI:** Pengecualian `data(?!\s*:\s*image)` mengizinkan `data:image/svg+xml;base64,...`. Format SVG dapat memuat tag `<script>` atau event handler JavaScript yang dieksekusi browser saat dibuka.
- **Skenario Eksploitasi (Teoretis):**
  Admin atau akun dengan akses tulis artikel menyisipkan payload HTML khusus yang memanfaatkan bypass pemisah slash atau SVG payload. Saat pengunjung atau customer membaca berita di `/news/{slug}`, script JavaScript jahat berjalan di browser pengunjung dan dapat mencuri session token atau memanipulasi DOM.
- **Rekomendasi Perbaikan:**
  Hapus pembersihan regex manual dan gunakan library HTML Sanitizer standar industri seperti **HTMLPurifier** (`mews/purifier`) atau native DOM parsing:
  ```bash
  composer require mews/purifier
  ```
  ```php
  use Mews\Purifier\Facades\Purifier;

  public static function cleanHtml(?string $html): string
  {
      return Purifier::clean($html ?? '');
  }
  ```

---

### [SEVERITY: LOW]
- **Kategori:** 9. Cross-Site Scripting (XSS)
- **File & Baris:** `resources/views/pembayaran/metode_pembayaran.blade.php:158`
- **Penjelasan Celah:**
  Instruksi panduan pembayaran dirender tanpa escaping:
  ```blade
  @foreach($instr['steps'] ?? [] as $step)
      <li class="mb-1">{!! $step !!}</li>
  @endforeach
  ```
  Meskipun data langkah pembayaran ini berasal dari API payment gateway (TriPay), jika terjadi kompromi pada payload upstream atau respon payment gateway di-intercept/dispoof, tag HTML mentah akan dieksekusi di browser customer.
- **Rekomendasi Perbaikan:**
  Sanitasi `$step` atau batasi hanya tag formatting dasar (`strip_tags($step, '<b><strong><i>')`) sebelum dirender.

---

## 2. KEPEMILIKAN KREDENSIAL & FILE DIGITAL

### [STATUS VERIFIKASI: AMAN / ZERO IDOR]
- **Kategori:** 2. Kepemilikan Kredensial & File Digital
- **File & Penelusuran:**
  - `app/Http/Controllers/PremiumCustomerController.php:405-464`
  - `app/Http/Controllers/Api/CustomerPremiumController.php:204-268`
  - `app/Policies/PembelianPolicy.php:22-31`
  - `app/Models/Pembelian.php:41-48`
- **Hasil Audit:**
  1. **Ownership Validation Konsisten:** Endpoint `/customer/kredensial/{order_id}` dan `/customer/download-digital/{order_id}` (baik Web maupun API) secara konsisten memanggil Policy `$this->authorize('view', $pembelian)` dan validasi kepemilikan customer `(int) $customer->id === (int) $pembelian->id_customer` pada **setiap request**.
  2. **Predictable Order ID:** `order_id` di-generate secara otomatis menggunakan `Str::ulid()` (128-bit Universally Unique Lexicographically Sortable Identifier) yang acak dan tidak sequential, meniadakan risiko serangan enumerasi IDOR.
  3. **Proteksi Dekripsi Password:** Password akun premium hanya didekripsi on-demand jika status transaksi bernilai `PembelianStatus::SUCCESS`. Transaksi yang masih pending/expired akan ditolak (HTTP 403).
  4. **Digital File Path Traversal:** Path file digital tidak diambil dari query string atau parameter input user, melainkan dibaca langsung dari kolom `file_path` pada relasi database `VarianLayanan` yang diisi secara aman saat upload seller.

---

## 3. STOK & RACE CONDITION

### [SEVERITY: HIGH]
- **Kategori:** 3. Stok & Race Condition
- **File & Baris:** `app/Console/Commands/ReleaseExpiredReservationsCommand.php:45-67` vs `app/Services/PaymentProcessingService.php:42-58`
- **Penjelasan Celah:**
  Command scheduler `app:release-expired-reservations` berjalan setiap menit untuk merilis stok yang kedaluwarsa. Pada baris 39-67:
  ```php
  $expiredPurchases = Pembelian::where('status', PembelianStatus::PENDING)
      ->whereNotNull('reserved_until')
      ->where('reserved_until', '<', $now)
      ->get();

  foreach ($expiredPurchases as $pembelian) {
      DB::transaction(function () use ($pembelian, ...) {
          $stok = StokAkun::find($pembelian->id_stok);
          if ($stok && $stok->status === StokStatus::RESERVED) {
              $stok->update(['status' => StokStatus::TERSEDIA, ...]);
          }
          $pembelian->update(['status' => PembelianStatus::EXPIRED]);
      });
  }
  ```
  Celah balapan (*race condition*) terjadi jika webhook sukses dari Midtrans/TriPay tiba pada detik yang persis sama dengan eksekusi command:
  - Command membaca baris `$pembelian` (status masih `PENDING`).
  - Webhook masuk, mengunci baris `$pembelian` via `lockForUpdate()`, mengubah status menjadi `SUCCESS`, dan menandai stok sebagai `TERJUAL`.
  - Command melanjutkan transaksinya tanpa me-lock dan me-refresh status terbaru `$pembelian`. Akibatnya, transaksi yang **sudah dibayar lunas** diubah paksa kembali menjadi `EXPIRED`, dan stok akun premium yang baru saja dibeli customer dikembalikan statusnya menjadi `TERSEDIA` untuk dibeli orang lain.
- **Skenario Eksploitasi (Teoretis):**
  Customer membayar tepat pada batas waktu menit ke-15. Notifikasi webhook tiba bersamaan dengan cron scheduler. Order customer berubah menjadi expired dan stoknya terjual ulang ke customer lain (double selling).
- **Rekomendasi Perbaikan:**
  Kunci baris pembelian dengan `lockForUpdate()` di dalam transaksi scheduler dan pastikan status masih `PENDING` sebelum merilis stok:
  ```php
  DB::transaction(function () use ($pembelian, &$releasedPurchasesCount, &$releasedStockCount) {
      $lockedPembelian = Pembelian::where('id_pembelian', $pembelian->id_pembelian)
          ->lockForUpdate()
          ->first();

      if (!$lockedPembelian || $lockedPembelian->status !== PembelianStatus::PENDING) {
          return; // Batalkan rilis jika sudah diproses oleh webhook menjadi SUCCESS
      }

      if ($lockedPembelian->id_stok) {
          $stok = StokAkun::where('id_stok', $lockedPembelian->id_stok)->lockForUpdate()->first();
          if ($stok && $stok->status === StokStatus::RESERVED) {
              $stok->update([
                  'status' => StokStatus::TERSEDIA,
                  'reserved_at' => null,
                  'reserved_expired_at' => null,
                  'id_pembelian' => null,
              ]);
              $releasedStockCount++;
          }
      }

      $lockedPembelian->update(['status' => PembelianStatus::EXPIRED]);
      $releasedPurchasesCount++;
  });
  ```

---

### [SEVERITY: MEDIUM]
- **Kategori:** 3. Stok & Race Condition
- **File & Baris:** `app/Http/Controllers/ProductController.php:298-330` & `app/Http/Controllers/Api/CheckoutController.php:33-80`
- **Penjelasan Celah:**
  **Inventory Exhaustion / Denial of Inventory:**
  Sistem memberikan reservasi stok selama 15 menit kepada pembeli yang melakukan checkout. Namun, tidak ada batasan kuota pesanan `PENDING` aktif per akun customer. Satu akun customer dapat melakukan checkout berkali-kali secara simultan untuk memborong seluruh varian stok milik seller kompetitor hingga status stok varian menjadi habis (`StokStatus::RESERVED`), tanpa pernah membayarnya. Selama 15 menit, pembeli asli tidak dapat melakukan transaksi.
- **Rekomendasi Perbaikan:**
  Batasi maksimal pesanan `PENDING` aktif yang belum dibayar per customer (misalnya maksimal 3 transaksi pending per user):
  ```php
  $activePendingCount = Pembelian::where('id_customer', $id_customer)
      ->where('status', PembelianStatus::PENDING)
      ->where('reserved_until', '>', now())
      ->count();

  if ($activePendingCount >= 3) {
      throw new \Exception('Anda masih memiliki pesanan yang belum diselesaikan. Harap selesaikan atau tunggu hingga pesanan sebelumnya kedaluwarsa.');
  }
  ```

---

## 4. OTORISASI & RBAC

### [SEVERITY: LOW]
- **Kategori:** 4. Otorisasi & RBAC
- **File & Baris:** `routes/web.php:441`
- **Penjelasan Celah:**
  Terdapat deklarasi route:
  ```php
  Route::post('/proses_lupa_password', 'proses_lupa_password');
  ```
  Pada class `App\Http\Controllers\AuthController`, method `proses_lupa_password` tidak dideklarasikan / tidak ada. Setiap request POST ke route ini akan memicu exception unhandled HTTP 500 (`BadMethodCallException: Method App\Http\Controllers\AuthController::proses_lupa_password does not exist`).
- **Rekomendasi Perbaikan:**
  Hapus route duplikat tersebut karena endpoint resmi lupa password sudah ditangani oleh closure route `Route::post('/lupa_password')` di baris 373.

---

### [STATUS VERIFIKASI: AMAN]
- **Kategori:** 4. Otorisasi & RBAC (Cross-Seller Scoping & Middleware Grouping)
- **File:** `app/Http/Controllers/PremiumAdminController.php` & `app/Http/Controllers/DigitalAdminController.php`
- **Hasil Audit:**
  - Seluruh operasi CRUD seller (`tipe_update`, `varian_update`, `stok_destroy`, `stok_decrypt`) secara konsisten memeriksa kepemilikan toko:
    ```php
    if ($user->role_id != 1) {
        $toko = Toko::where('user_id', $user->id)->firstOrFail();
        if ($stok->varianLayanan->tipeLayanan->produk->id_toko != $toko->id_toko) {
            abort(403, 'Unauthorized access.');
        }
    }
    ```
    Seller A **tidak dapat** memodifikasi, menghapus, atau mendekripsi stok milik Seller B melalui manipulasi ID parameter URL.
  - Middleware `check.banned`, `only.customer`, `only.seller`, dan `admin.only` terdaftar dan berjalan dengan benar di pipeline request.

---

## 5. SALDO & PENARIKAN DANA

### [STATUS VERIFIKASI: AMAN]
- **Kategori:** 5. Saldo & Penarikan Dana
- **File:** `app/Http/Controllers/SaldoTokoController.php:61-83` & `app/Http/Controllers/Api/AdminController.php:363-385`
- **Hasil Audit:**
  Validasi saldo mencukupi dilakukan **tepat di dalam transaksi database yang sama** setelah perintah `lockForUpdate()` dieksekusi:
  ```php
  DB::transaction(function () use ($id_toko, $nominal, $request) {
      $tokoLocked = Toko::where('id_toko', $id_toko)->lockForUpdate()->firstOrFail();

      if ($nominal > (float) $tokoLocked->saldo) {
          throw new \Exception('Nominal penarikan melebihi saldo toko saat ini.');
      }

      $saldo_akhir = $tokoLocked->saldo - $nominal;
      // create mutasi & update saldo toko...
  });
  ```
  Tidak ada celah race condition *check-then-act* atau penarikan saldo ganda (*double withdrawal*).

---

## 6. AUTENTIKASI & SESSION

### [SEVERITY: HIGH]
- **Kategori:** 6. Autentikasi & Session
- **File & Baris:** `routes/web.php:411-423`, `app/Http/Controllers/Api/AuthController.php:188-198`, dan `app/Http/Controllers/PengaturanController.php:60-65`
- **Penjelasan Celah:**
  Saat user melakukan reset password melalui email ataupun mengubah password di menu profil web dashboard:
  ```php
  $user->forceFill([
      'password' => Hash::make($password)
  ])->setRememberToken(Str::random(60));
  $user->save();
  ```
  Personal access token Sanctum (`tbl_personal_access_tokens`) **tidak di-revoke** (`$user->tokens()->delete()` tidak dipanggil).
  Jika akun user sebelumnya disusupi atau token API perangkat bocor, penggantian password oleh pemilik sah **tidak akan memutus akses** penyerang yang memegang token Sanctum tersebut. Penyerang tetap dapat mengakses seluruh API customer/seller tanpa terputus.
- **Skenario Eksploitasi (Teoretis):**
  Pelanggan menyadari kredensial akunnya bocor dan melakukan prosedur reset password via email. Namun, token API Sanctum di perangkat penyerang masih aktif dan tetap dapat digunakan untuk melihat data riwayat, mendownload file, atau mengakses kredensial akun.
- **Rekomendasi Perbaikan:**
  Revoke seluruh token Sanctum aktif saat reset password atau pergantian password berhasil:
  ```php
  $user->tokens()->delete();
  ```

---

### [SEVERITY: MEDIUM]
- **Kategori:** 6. Autentikasi & Session
- **File & Baris:** `routes/web.php:373-392`
- **Penjelasan Celah:**
  1. Endpoint forgot password pada web (`Route::post('/lupa_password')`) **tidak dipasangi middleware throttle**.
  2. Respon error secara eksplisit membocorkan status keberadaan email:
     ```php
     return $status === Password::RESET_LINK_SENT
         ? back()->with(['status' => ...])
         : back()->withErrors(['email' => 'Email tidak ada.']);
     ```
  Kombinasi ketiadaan rate limit dan pembedaan respon error ini memungkinkan penyerang melakukan **User Account Enumeration** untuk memetakan seluruh email pengguna yang terdaftar di platform Lapaktifikasi.
- **Rekomendasi Perbaikan:**
  Terapkan middleware `throttle:6,1` pada route forgot password web dan seragamkan respon error (*generic response*):
  ```php
  Route::post('/lupa_password', ...)->middleware('throttle:6,1');
  ```
  Kembalikan pesan sukses yang sama terlepas dari apakah email terdaftar atau tidak untuk mencegah enumerasi akun.

---

### [SEVERITY: LOW]
- **Kategori:** 6. Autentikasi & Session
- **File & Baris:** `app/Http/Controllers/AuthController.php:61-69`
- **Penjelasan Celah:**
  Fungsi pembantu `generateRandomString` untuk meng-generate default password akun registrasi Google OAuth menggunakan fungsi `rand()` yang bukan merupakan *Cryptographically Secure Pseudorandom Number Generator (CSPRNG)*.
- **Rekomendasi Perbaikan:**
  Gunakan `Str::random(32)` atau `random_int()`.

---

## 7. INPUT VALIDATION

### [SEVERITY: MEDIUM]
- **Kategori:** 7. Input Validation
- **File & Baris:** `app/Http/Controllers/ProductController.php:355-357` & `app/Observers/PembelianObserver.php:132-154`
- **Penjelasan Celah:**
  **Oversubscription Kuota Voucher:**
  Validasi kuota voucher diperiksa saat tahap checkout (`$voucher->kuota_terpakai >= $voucher->kuota_total`), namun penambahan nilai `kuota_terpakai` (`$voucher->increment('kuota_terpakai')`) baru dilakukan di `PembelianObserver` ketika pembayaran berstatus `success`.
  Jika sebuah voucher diskon besar memiliki sisa kuota 1:
  - Pembeli A, B, dan C melakukan checkout hampir bersamaan. Ketiganya lolos validasi karena saat itu `kuota_terpakai` masih belum bertambah.
  - Ketika ketiga pembeli menyelesaikan pembayaran di gateway, observer mengeksekusi `$voucher->increment('kuota_terpakai')` tanpa memeriksa kembali apakah batas kuota maksimal telah terlampaui.
  - Akibatnya kuota voucher terpakai menjadi 3 (terjadi pembengkakan diskon melebihi budget promosi toko).
- **Rekomendasi Perbaikan:**
  Terapkan reservasi kuota sementara voucher saat checkout atau lakukan kompensasi/validasi kuota ulang pada observer sebelum mengkreditkan diskon.

---

## 10. BRUTE FORCE ATTACK

### [SEVERITY: MEDIUM]
- **Kategori:** 10. Brute Force Attack
- **File & Baris:** `app/Providers/AppServiceProvider.php:97-105, 121-124` & `app/Http/Controllers/AuthController.php:79-132`
- **Penjelasan Celah:**
  1. Rate limiter `limit_login` dan `auth_rate_limit` hanya melakukan pembatasan berdasarkan IP address client:
     `Limit::perMinute(6)->by($request->ip())`
  2. Tidak ada mekanisme penguncian akun (*Account Lockout*) atau tantangan interaktif (*CAPTCHA / Cloudflare Turnstile*) setelah kegagalan berulang pada satu target username/email tertentu.
  3. Serangan *Distributed Credential Stuffing* menggunakan ribuan residential proxy / IP botnet dapat menguji password terhadap satu akun Admin atau Seller tertentu secara konstan tanpa terblokir oleh rate limiter IP.
- **Rekomendasi Perbaikan:**
  Terapkan rate limiting gabungan berdasarkan email dan IP (`Str::transliterate(Str::lower($request->input('email')).'|'.$request->ip())`) serta integrasikan reCAPTCHA v3 / Cloudflare Turnstile setelah 3x percobaan login gagal berturut-turut.

---

## 11. APPLICATION-LAYER DDoS

### [SEVERITY: HIGH]
- **Kategori:** 11. DDoS (Application-Layer)
- **File & Baris:** `routes/web.php:133-141, 181, 319` & `app/Http/Controllers/PremiumCustomerController.php:33-85`
- **Penjelasan Celah:**
  1. **Katalog Publik Tanpa Caching & Rate Limit:** Endpoint katalog (`/katalog`, `/premium/katalog`, `/toko/{slug}`) tidak memiliki middleware throttle. Pada `PremiumCustomerController::katalog`, setiap request menjalankan query SQL berat yang memuat relasi eager loading 4 tingkat (`Produk -> TipeLayanan -> VarianLayanan -> StokAkun`) dan query agregasi `StokAkun::whereIn(...)`. Request flooding dengan variasi parameter pencarian acak (`?search=xyz...`) akan langsung menghantam database utama tanpa melewati cache, mengakibatkan CPU spike 100% dan *database connection exhaustion*.
  2. **Un-throttled PDF Invoice Generation:** Endpoint `/download_bukti_pembayaran/{order_id}` dan `/premium/invoice/{order_id}/download` merender view ke PDF menggunakan library `Barryvdh\DomPDF\Facade\Pdf`. DomPDF membutuhkan alokasi memori tinggi (30MB–80MB per render) dan komputasi CPU intensif. Tidak ada rate limiter pada endpoint ini, sehingga penyerang yang terautentikasi dapat mengirimkan puluhan request paralel untuk menguras memori worker PHP-FPM (*OOM crash*).
- **Rekomendasi Perbaikan:**
  - Tambahkan middleware throttle pada katalog publik (misal: `throttle:60,1`).
  - Terapkan caching layer (Redis / Cache) pada katalog toko dan produk populer.
  - Terapkan rate limit ketat pada endpoint unduh invoice PDF (misal: `throttle:10,1`).

---

## 12 & 12.1 MALWARE, RANSOMWARE & POLYGLOT FILE UPLOAD

### [SEVERITY: CRITICAL]
- **Kategori:** 12 & 12.1 Malware & Ransomware (Upload Vector)
- **File & Baris:** `public/assets/db_tokoku.sql`, `public/assets/laravel9-crud-dan-autentikasi.zip`, `public/assets/web-film.zip`
- **Penjelasan Celah:**
  **Direct Database Dump & Sensitive Archive Exposure:**
  Di dalam folder web root publik (`public/assets/`), ditemukan file dump database MySQL mentah:
  `public/assets/db_tokoku.sql`
  File ini berisi seluruh struktur tabel, data kredensial, email, konfigurasi, dan riwayat transaksi dari database phpMyAdmin. Karena berada langsung di folder `public/assets/` (yang tidak memiliki proteksi `.htaccess` atau proteksi web server), siapa pun di internet dapat mengunduh seluruh database aplikasi secara langsung via browser di URL:
  `https://domain.com/assets/db_tokoku.sql`
  Selain itu, file ZIP produk lama (`laravel9-crud-dan-autentikasi.zip` dan `web-film.zip`) juga tersimpan di web root publik dan dapat diunduh tanpa autentikasi/pembayaran.
- **Skenario Eksploitasi (Teoretis):**
  Penyerang menjalankan security scanner / directory bruteforce (seperti ffuf/gobuster) dan menemukan file `db_tokoku.sql`. Penyerang langsung mengunduh dump database lengkap tanpa perlu mengeksploitasi aplikasi.
- **Rekomendasi Perbaikan:**
  **Segera hapus file `public/assets/db_tokoku.sql` dari server dan git repository!** Pastikan tidak ada file backup database, arsip zip, atau script sql yang diletakkan di dalam folder `public/`.

---

### [SEVERITY: CRITICAL]
- **Kategori:** 12 & 12.1 Polyglot File Upload & Direct Web Execution
- **File & Baris:**
  - `app/Http/Controllers/ProductController.php:109-110, 200-201`
  - `app/Http/Controllers/ProductDigitalController.php:109-110`
  - `app/Http/Controllers/LaporanController.php:57, 121`
  - `app/Http/Controllers/SellerTokoController.php:70-71`
  - `app/Http/Controllers/MitraIndustriController.php:30-31, 58-59`
- **Penjelasan Celah:**
  Di seluruh controller upload tersebut, ditemukan pola penanganan berkas yang sangat berbahaya:
  ```php
  $file = $request->file('gambar');
  $filename = time() . '_' . $file->getClientOriginalName();
  $file->move(public_path('assets/img/laporan'), $filename);
  ```
  1. **Preservasi Nama Asli Pengguna:** Penggunaan `$file->getClientOriginalName()` mempertahankan nama dan ekstensi asli yang dikirimkan client.
  2. **Penyimpanan di Web Root Tanpa Proteksi Eksekusi:** Berkas dipindahkan langsung ke dalam folder `public_path('assets/img/...')` yang dapat diakses publik. Folder-folder ini (`assets/img/laporan`, `assets/img/produk_premium`, `assets/img/logo_toko`) **tidak memiliki file `.htaccess`** untuk menonaktifkan eksekusi script PHP. Jika web server dikonfigurasi mengeksekusi ekstensi ganda (misal `file.php.jpg`) atau terjadi miskonfigurasi Nginx PHP handler, script tersebut akan langsung dieksekusi oleh server (*Remote Code Execution / Webshell*).
  3. **Vulnerabilitas Polyglot Image:** Validasi hanya menggunakan rule bawaan `'image|mimes:jpeg,png,jpg,webp'`. Validasi ini hanya memeriksa magic bytes awal dan mime-type tebakan Symfony. File gambar polyglot (misal: file JPEG/GIF valid yang menyisipkan payload script PHP di EXIF comment atau data stream akhir) akan lolos validasi 100%. File tidak pernah di-reproses/re-encode menggunakan library gambar (GD / Imagick) untuk merontokkan payload tersembunyi.
- **Skenario Eksploitasi (Teoretis):**
  Customer membuka tiket laporan di `/premium/laporan`, mengupload file gambar berformat polyglot JPEG yang mengandung kode webshell PHP. File tersimpan di `public/assets/img/laporan/`. Melalui celah eksekusi server web, penyerang mengakses file tersebut untuk menjalankan perintah remote shell di server Lapaktifikasi.
- **Rekomendasi Perbaikan:**
  1. Jangan pernah menggunakan `getClientOriginalName()`. Selalu gunakan hash acak aman dengan ekstensi hasil deteksi server:
     ```php
     $extension = $file->guessExtension() ?? 'jpg';
     $safeFilename = Str::uuid() . '.' . $extension;
     ```
  2. Re-proses gambar menggunakan GD / Intervention Image sebelum disimpan:
     ```php
     $image = imagecreatefromstring(file_get_contents($file->getRealPath()));
     imagejpeg($image, $targetPath, 85);
     imagedestroy($image);
     ```
  3. Tambahkan proteksi file `.htaccess` di semua subfolder `public/assets/img/`:
     ```apache
     # Matikan eksekusi script PHP
     <FilesMatch "\.(php|phtml|php3|php4|php5|php7|phps|phar)$">
         Deny from all
     </FilesMatch>
     php_flag engine off
     ```

---

## 13. MAN-IN-THE-MIDDLE (MitM)

### [SEVERITY: MEDIUM]
- **Kategori:** 13. Man-in-the-Middle (MitM)
- **File & Baris:** `config/session.php:171` & `app/Providers/AppServiceProvider.php:46-48`
- **Penjelasan Celah:**
  1. Pada `config/session.php`:
     ```php
     'secure' => env('SESSION_SECURE_COOKIE'),
     ```
     Jika environment variable `SESSION_SECURE_COOKIE` tidak didefinisikan secara eksplisit di file `.env` production, nilai default-nya adalah `null`. Pada Laravel, nilai `null` berarti cookie session tidak dipasangi flag `Secure`, sehingga browser akan bersedia mengirimkan cookie session melalui protokol HTTP biasa yang tidak terenkripsi.
  2. Di `AppServiceProvider.php`, terdapat `URL::forceScheme('https')`. Fungsi ini hanya memaksa URL generator (seperti `asset()` dan `route()`) menggunakan skema `https://`, tetapi **tidak melakukan pengalihan paksa (HTTP 301 Redirect)** dari HTTP ke HTTPS bagi request yang masuk.
  3. Header HSTS (*HTTP Strict Transport Security*) belum dikonfigurasikan di middleware aplikasi.
- **Rekomendasi Perbaikan:**
  - Pastikan di `.env`: `SESSION_SECURE_COOKIE=true`.
  - Pasang middleware HTTPS redirect dan HSTS header pada lingkungan production:
    ```php
    // AppServiceProvider.php
    if (app()->isProduction()) {
        URL::forceScheme('https');
        request()->server->set('HTTPS', 'on');
    }
    ```
    Dan kirim header: `Strict-Transport-Security: max-age=31536000; includeSubDomains`.

---

## 14. ZERO-DAY & DEPENDENCY RISK

### [SEVERITY: HIGH]
- **Kategori:** 14. Zero-Day & Dependency Risk
- **File & Baris:** `composer.json:11, 73-74` & `package.json:9-11`
- **Penjelasan Celah:**
  1. **Unstable Dev Framework:** Pada `composer.json`, dependensi framework dipasang pada versi pengembangan yang belum stabil:
     ```json
     "laravel/framework": "13.x-dev",
     "minimum-stability": "dev"
     ```
     Menjalankan framework branch `dev` di production sangat berbahaya karena setiap perintah `composer update` dapat menarik commit mentah yang belum diaudit keamanannya, berpotensi memunculkan breaking changes, regresi fungsi, atau zero-day baru.
  2. **Outdated Frontend Tools:** Pada `package.json`:
     `"vite": "^4.0.0"` dan `"axios": "^1.1.2"`
     Versi Vite 4 dan Axios 1.1.2 telah memiliki beberapa CVE yang terdaftar terkait SSRF, DoS, dan prototype pollution pada parser URL lama.
- **Rekomendasi Perbaikan:**
  - Kunci framework ke versi rilis stabil resmi (misal: `laravel/framework: ^11.0` atau `^12.0` yang stabil) dan ubah `minimum-stability` menjadi `stable`.
  - Jalankan audit dependensi resmi secara rutin:
    ```bash
    composer audit
    npm audit
    ```
  - Perbarui Vite ke versi `^5.0` atau `^6.0` dan Axios ke versi terbaru (`^1.7.x`).

---

## MATRIKS PRIORITAS PERBAIKAN SEGERA (ACTION PLAN)

### 1. HARI INI (P1 - Darurat)
- Hapus file `public/assets/db_tokoku.sql` dan arsip zip dari folder publik web server.
- Tambahkan perbaikan race condition di `ReleaseExpiredReservationsCommand.php` menggunakan `lockForUpdate()` dan verifikasi status transaksi `PENDING`.
- Tambahkan validasi `empty($serverKey)` dan `empty($signatureKey)` pada `MidtransController.php`.

### 2. MINGGU INI (P2 - Kritis)
- Refactor seluruh endpoint upload berkas (`LaporanController`, `ProductController`, `ProductDigitalController`, `SellerTokoController`, `MitraIndustriController`):
  - Ganti `$file->getClientOriginalName()` dengan nama UUID acak (`Str::uuid()`).
  - Tambahkan file `.htaccess` dengan aturan larangan eksekusi PHP di subfolder `public/assets/img/`.
  - Lakukan re-encoding gambar menggunakan library GD atau Intervention Image untuk melumpuhkan polyglot webshell.
- Ganti regex `cleanHtml()` di `News.php` dengan HTMLPurifier resmi.
- Tambahkan perintah pemanggilan `$user->tokens()->delete()` pada alur reset password dan penggantian password.

### 3. SPRINT INI (P3 - Hardening Arsitektur)
- Pasang rate limiting dan batasi maksimal transaksi pending aktif per customer saat checkout.
- Pasang caching layer Redis pada katalog toko dan produk publik.
- Kunci dependensi Composer ke versi rilis stabil dan aktifkan flag session `secure` secara permanen.
