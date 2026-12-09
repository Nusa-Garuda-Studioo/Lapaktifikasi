# Audit bug, routing, tombol, dan keamanan Lapaktifikasi

Tanggal: 16 November 2026. Objek audit: working tree saat pemeriksaan, termasuk perubahan lokal yang sudah ada. Kode aplikasi tidak diubah dalam audit ini.

## Hasil utama

Ditemukan **37 kelompok masalah** dengan tingkat bukti berbeda. Prioritas tertinggi adalah kebocoran kredensial stok antar pembeli, perubahan voucher seller menjadi global, XSS pada halaman admin, serta integritas pembayaran dan reservasi stok.

Audit mencakup inventaris **290 route**, pemeriksaan sintaks **414 file PHP/Blade**, kompilasi **117 Blade**, penelusuran controller, middleware, model, service, job, migration, JavaScript aplikasi, konfigurasi, dan dependency. Angka file tidak mencakup implementasi package pihak ketiga yang dibundel di `app/Packages`.

Ini bukan jaminan bahwa seluruh bug sudah ditemukan. Tidak dilakukan penjelajahan browser terhadap seluruh kombinasi halaman/role, pentest situs produksi, transaksi gateway nyata, pengiriman notifikasi nyata, ataupun pengujian konkurensi MySQL dengan banyak koneksi. Temuan bersyarat dan kode lama diberi label agar tidak dianggap sudah terbukti dapat dieksploitasi pada deployment produksi.

### Bukti yang dapat dijalankan ulang

- [Inventaris route, sintaks, view, dan aset](docs/audit-2026-11-16/inspection-results.json).
- [Hasil reproduksi lokal](docs/audit-2026-11-16/probe-results.json).
- [Hasil audit dependency Packagist](docs/audit-2026-11-16/composer-audit.json).
- [Ringkasan PHPUnit](docs/audit-2026-11-16/test-summary.json).
- Skrip: `php docs/audit-2026-11-16/inspect.php` dan `php docs/audit-2026-11-16/probes.php`.

Reproduksi menggunakan SQLite `:memory:` dan data sintetis. Mail dan job pengiriman dipalsukan. Pada reproduksi alokasi pembayaran, observer dinonaktifkan untuk mengisolasi logika stok dari tabel saldo/tier; controller pembacaan kredensial tetap dijalankan. Pada pengujian callback Midtrans, gateway dan processor dipalsukan untuk membuktikan callback mencapai pemrosesan sukses tanpa panggilan jaringan.

Label bukti: **Reproduksi** = dijalankan lokal; **Statis** = alur kode dapat ditelusuri; **Bersyarat** = memerlukan kondisi konfigurasi/jaringan tertentu; **Kode lama** = referensi tidak tersambung ke alur aktif yang ditemukan.

## Keamanan dan integritas transaksi

### AUD-01 — KRITIS — Pesanan lama bisa menerima kredensial pembeli lain

**Lokasi:** `app/Services/PaymentProcessingService.php:49,72,110`; `app/Http/Controllers/Api/CustomerPremiumController.php:204`; `app/Http/Controllers/PremiumCustomerController.php:410`; `app/Jobs/SendAccountInvoiceWhatsapp.php:63`.

`markAsSuccess()` mengubah order menjadi `success` sebelum memastikan stok berhasil dialokasikan. Apabila stok lama sudah dijual ke order lain dan tidak ada stok pengganti, fungsi hanya mengirim peringatan admin. `id_stok` order lama tetap menunjuk stok pembeli lain. Endpoint kredensial memeriksa pemilik order dan status sukses, tetapi tidak memeriksa bahwa `stok.id_pembelian` sama dengan order tersebut.

**Reproduksi:** order sintetis 100 yang expired menunjuk stok yang sudah dimiliki order 101. Setelah late settlement diproses, order 100 menjadi `success`, kepemilikan stok tetap 101, dan endpoint kredensial order 100 mengembalikan `SYNTHETIC_OTHER_BUYER_SECRET`.

**Perbaikan:** alokasi stok dan transisi sukses harus satu transaksi yang konsisten; untuk pembayaran tanpa stok, gunakan status menunggu pemenuhan/refund dan putuskan referensi stok lama. Tambahkan pemeriksaan pemilik stok di seluruh pembacaan/pengiriman kredensial.

### AUD-02 — TINGGI — Seller dapat mengubah voucher tokonya menjadi voucher global

**Lokasi:** `app/Http/Controllers/Api/SellerVoucherController.php:59,84`; `app/Models/Voucher.php:17`.

Update memeriksa kepemilikan voucher awal, kemudian meneruskan `$request->all()` ke model. `scope`, `id_toko`, `kuota_terpakai`, dan `dibuat_oleh` termasuk fillable tetapi tidak dibatasi validator update. Seller dapat melepas batas toko atau mengganti atribusi voucher.

**Reproduksi:** update voucher milik seller dengan tambahan `scope=global`, `id_toko=null`, `kuota_terpakai=-100` menghasilkan HTTP 200 dan seluruh nilai tersimpan. Diskon dapat diterapkan pada toko lain melalui checkout yang hanya membatasi scope `toko_spesifik`.

**Perbaikan:** simpan hanya field hasil validasi; tetapkan scope dan toko dari identitas seller di server; counter penggunaan dan pembuat tidak boleh berasal dari request.

### AUD-03 — TINGGI — Stored XSS melalui profil customer pada halaman laporan admin

**Lokasi:** `resources/views/laporan/admin_index.blade.php:91,154`; `app/Http/Controllers/CustomerController.php:47,67`.

Nama, email, dan nomor telepon dimasukkan ke string JavaScript dalam atribut `onclick`. Escape HTML Blade tidak mengamankan konteks JavaScript setelah browser mendekode atribut. Nama customer dapat diubah sendiri. Selain itu, fungsi detail memasukkan nama ke `innerHTML`, sehingga payload HTML merupakan jalur XSS kedua.

**Reproduksi:** nilai `');alert(1);//` setelah dirender Blade dan didekode atribut menghasilkan `show('');alert(1);//')`. Nama biasa seperti `O'Connor` juga bisa merusak tombol Detail. Penyerang perlu memiliki laporan yang tampil dan admin membuka detailnya; audit tidak menjalankan payload pada sesi admin nyata.

**Perbaikan:** hapus interpolasi string pada event handler; gunakan listener dan data yang diserialisasi dengan aman; tampilkan informasi pengguna dengan `textContent`/node DOM, bukan `innerHTML`.

### AUD-04 — TINGGI — Kegagalan order lama dapat membebaskan stok order lain

**Lokasi:** `app/Services/PaymentProcessingService.php:147,160`; `app/Console/Commands/ReleaseExpiredReservationsCommand.php:40`.

Pelepasan stok hanya memeriksa status `RESERVED`, tidak memeriksa `stok.id_pembelian` terhadap order yang sedang dibatalkan. Order expired masih menyimpan `id_stok` lama; setelah stok dipesan ulang, pemrosesan order lama dapat melepas reservasi pembeli baru. Scheduler juga membawa model yang dibaca sebelum transaksi tanpa mengunci ulang state order dan stok.

**Reproduksi:** stok reserved untuk order 101 menjadi `tersedia` dan pemiliknya menjadi null ketika `markAsFailed()` dijalankan untuk order 100.

**Perbaikan:** kunci dan baca ulang order/stok di dalam transaksi; update stok dengan kondisi pemilik order dan status yang sesuai.

### AUD-05 — TINGGI — Transisi gagal tidak melindungi status sukses

**Lokasi:** `app/Services/PaymentProcessingService.php:147`; `app/Observers/PembelianObserver.php:44`; `app/Console/Commands/ReleaseExpiredReservationsCommand.php:40`.

`markAsFailed()` langsung memperbarui instance order tanpa lock dan tanpa terminal-state guard. Pembacaan pending yang sudah usang pada polling/scheduler/callback dapat menimpa settlement yang baru selesai. Lock pada `markAsSuccess()` tidak mengunci jalur gagal ini.

**Reproduksi:** order sukses 101 dapat diubah menjadi expired oleh service. Race antar koneksi belum diuji, tetapi jalur update tanpa guard ada. Karena observer mengkredit saldo setiap transisi non-success ke success, settlement berikutnya juga berisiko mengkredit ulang setelah downgrade tersebut.

**Perbaikan:** terapkan state machine dan row lock bersama pada semua transisi; ledger kredit harus memiliki kunci idempotensi unik per order.

### AUD-06 — TINGGI, BERSYARAT — Midtrans menerima signature yang dibuat tanpa secret saat key kosong

**Lokasi:** `app/Http/Controllers/MidtransController.php:33,47,59`.

Tidak ada penolakan ketika `midtrans.server_key` kosong. Signature dihitung dengan secret kosong yang dapat diketahui siapa saja. Jika verifikasi status API gagal, handler kembali mempercayai `transaction_status` dari request.

**Reproduksi:** konfigurasi key sengaja dikosongkan, provider dipalsukan gagal, signature dihitung dari field publik. Callback mengembalikan HTTP 200 dan memanggil `markAsSuccess()`. Ini membuktikan perilaku pada konfigurasi kosong, bukan bahwa key produksi saat ini kosong.

**Perbaikan:** gagal tertutup ketika secret tidak tersedia; validasi field dan status; jangan menerima request sebagai sumber status cadangan pada kegagalan verifikasi.

### AUD-07 — TINGGI, BERSYARAT — Web Push menyediakan jalur SSRF

**Lokasi:** `routes/web.php:127`; `app/Http/Controllers/WebPushController.php:91,151`; pengiriman request pada implementasi WebPush.

Pengunjung dapat mendaftarkan endpoint HTTPS bebas, lalu meminta pengiriman notifikasi ke endpoint itu. Tidak ada allowlist host push provider atau penolakan alamat internal. Library membuat request ke URL subscription. Token CSRF tetap diperlukan, tetapi pengunjung dapat memperoleh session/token dari situs.

**Reproduksi terbatas:** validator menerima `https://127.0.0.1/internal`. Request jaringan ke alamat internal sengaja tidak dijalankan. Dampak SSRF bergantung pada keterjangkauan tujuan, validitas key subscription, TLS, dan aturan egress server.

**Perbaikan:** batasi provider yang sah, validasi key dan panjang field, tolak IP privat/reserved termasuk hasil resolusi DNS dan redirect, serta batasi jaringan keluar.

### AUD-08 — TINGGI — Service worker menyimpan halaman privat tanpa pemisahan akun

**Lokasi:** `public/sw.js:72`; `app/Http/Controllers/AuthController.php:286`.

Cabang navigasi memasukkan setiap respons 200 ke Cache Storage. Daftar pengecualian tidak mencakup `/premium/riwayat`, `/profile_customer/*`, `/dashboard`, `/seller/profil`, maupun navigasi langsung ke endpoint kredensial. Cache tidak dibersihkan saat logout dan tidak dipisahkan per pengguna.

**Bukti statis:** setelah halaman privat berhasil dibuka, kegagalan jaringan dapat menampilkan salinan cache pada browser yang sama sesudah logout/pergantian akun. Endpoint JSON juga bisa masuk cabang ini bila dibuka sebagai navigasi. Header HTTP saja tidak menghentikan pemanggilan `cache.put()` eksplisit.

**Perbaikan:** cache hanya allowlist halaman publik dan aset; hapus cache privat yang terlanjur ada melalui pembaruan versi service worker.

### AUD-09 — TINGGI — Tombol Midtrans memanggil SDK yang tidak dimuat

**Lokasi:** `resources/views/pembayaran/metode_pembayaran.blade.php:435,469`; `resources/views/partials/layout/head.blade.php`; `resources/views/partials/layout/footer.blade.php`.

Halaman memanggil `snap.pay()`, tetapi pencarian seluruh view/JavaScript tidak menemukan pemuatan `snap.js` maupun definisi `snap`. Setelah token berhasil dibuat, popup pembayaran tidak dapat dibuka. Pada cabang fetch, error ini tertangkap sebagai pesan generik pembayaran gagal; cabang legacy menghasilkan error JavaScript.

**Perbaikan:** muat SDK Snap resmi dengan client key dan environment yang sesuai; periksa kesiapan SDK sebelum tombol diaktifkan. Bukti berupa penelusuran sumber, belum browser end-to-end.

### AUD-10 — TINGGI — Callback TriPay dengan biaya pelanggan ditolak

**Lokasi:** `app/Http/Controllers/TriPayController.php:77,113`.

Handler membandingkan `total_amount` callback langsung terhadap `harga_saat_beli`. Jika biaya dibebankan ke pelanggan, total dibayar dapat lebih besar daripada harga produk. Dokumentasi membedakan total pembayaran, biaya pelanggan, dan penerimaan merchant. [Sumber: dokumentasi callback TriPay](https://tripay.co.id/developer?tab=callback).

**Reproduksi:** callback HMAC valid untuk harga Rp100.000, fee pelanggan Rp2.000, total Rp102.000 ditolak HTTP 400 `Amount mismatch`. Polling status mungkin kemudian memulihkan status, tetapi callback yang seharusnya sah gagal diproses.

**Perbaikan:** simpan amount dan fee transaksi gateway ketika transaksi dibuat, lalu verifikasi callback terhadap nilai tersebut; pertahankan validasi nominal yang ketat.

### AUD-11 — TINGGI — Banyak endpoint API menggunakan kolom produk yang salah

**Lokasi:** `app/Http/Controllers/Api/CatalogController.php:204,209,252`; `Api/SellerProductController.php:43,57,120,163`; `Api/SellerInventoryController.php:37,55,62,85,93,336`; `app/Models/Produk.php:15`.

Primary key dan schema menggunakan `id_produk`; endpoint memakai `id`, termasuk `where`, `orderBy`, validasi `exists`, pilihan kolom eager loading, serta akses `$produk->id`. Pada MySQL ini menghasilkan unknown column/HTTP 500. Di SQLite, sebagian identifier tak dikenal diperlakukan sebagai string sehingga test bisa menutupi bug MySQL.

**Reproduksi:** schema hasil migration tidak memiliki `id`; produk aktif dengan ID 1 gagal ditemukan lewat API numerik (404 pada SQLite), pembuatan tipe dengan produk yang ada mendapat 422. SQL yang dihasilkan memakai `where "id" = ?`. Listing seller pada SQLite tetap 200, sehingga bukan bukti bahwa endpoint aman di MySQL.

**Perbaikan:** konsisten memakai `id_produk` dan primary key relasi yang benar; verifikasi juga pada MySQL dengan schema migration nyata.

### AUD-12 — TINGGI — Checkout melewati status produk, varian, tipe, dan toko

**Lokasi:** `app/Http/Controllers/ProductController.php:297,321`; `app/Http/Controllers/Api/CheckoutController.php:33,65`.

Checkout mengambil varian berdasarkan ID, tetapi tidak memastikan varian/tipe/produk aktif serta toko aktif dan tidak banned. Pembatasan pada halaman katalog tidak melindungi request checkout langsung.

**Reproduksi:** varian, tipe, produk, dan toko dibuat nonaktif serta toko banned. Checkout API tetap menghasilkan HTTP 201 dan order pending. Produk digital juga tidak disyaratkan memiliki file yang tersedia.

**Perbaikan:** validasi seluruh rantai kelayakan produk di service checkout bersama, di dalam transaksi.

### AUD-13 — SEDANG — Kuota voucher tidak dipesan dan klaim dapat digunakan berulang

**Lokasi:** `app/Http/Controllers/ProductController.php:345,369`; `app/Http/Controllers/Api/CheckoutController.php:91,105`; `app/Observers/PembelianObserver.php:155`.

Checkout memeriksa counter penggunaan, tetapi counter baru bertambah sesudah pembayaran sukses. Mengunci baris voucher saat checkout tidak menolong jika counter tetap sama ketika transaksi selesai. Klaim yang sudah terhubung ke pembelian juga tidak ditolak saat checkout berikutnya.

**Reproduksi:** voucher kuota 1 menerima dua checkout diskon berturut-turut, keduanya HTTP 201, counter tetap 0. Saat masing-masing dibayar, tidak ada penegakan ulang kapasitas di observer.

**Perbaikan:** definisikan kuota reservasi, konsumsi atomik, dan kebijakan pemakaian per customer; kembalikan reservasi saat order expired.

### AUD-14 — SEDANG — Diskon persen pada checkout web dihitung sebagai rupiah

**Lokasi:** `app/Http/Controllers/ProductController.php:386`; `database/migrations/2026_07_20_183349_01_create_vouchers_table.php:20`.

Schema dan form memakai `persen`, tetapi checkout web menguji `persentase`. Voucher 50% jatuh ke cabang diskon nominal.

**Reproduksi controller web:** harga Rp100.000 dengan voucher `persen=50` menghasilkan diskon Rp50 dan harga Rp99.950, seharusnya diskon Rp50.000. API menerima kedua ejaan, sehingga perilakunya berbeda.

**Perbaikan:** satu enum dan satu implementasi kalkulasi untuk web/API.

### AUD-15 — SEDANG — Wajib ganti password seller tidak tersimpan/terhapus dengan benar

**Lokasi:** `app/Models/User.php:27`; `app/Http/Controllers/KelolaSellerController.php:60`; `app/Http/Controllers/Api/AdminController.php:116`; `app/Http/Controllers/PengaturanController.php:72`.

`must_change_password` tidak termasuk fillable. Pembuatan seller dengan flag true melalui `User::create()` mengabaikan flag tersebut. Jika flag sudah true di database, `$user->update(['must_change_password'=>false])` saat perubahan password web juga mengabaikannya, sehingga akun bisa terus diarahkan ke halaman ganti password.

**Reproduksi:** model dengan flag true tetap true setelah `fill(['must_change_password'=>false])`.

**Perbaikan:** set properti flag secara eksplisit pada alur administratif/perubahan password yang tepercaya.

### AUD-16 — SEDANG — Scope voucher admin API tidak sesuai schema

**Lokasi:** `app/Http/Controllers/Api/AdminController.php:706,733,746`; migration voucher.

API admin membaca/menyimpan scope `semua_toko`, sedangkan schema dan checkout menggunakan `global`/`toko_spesifik`. Listing tidak menampilkan voucher global yang benar; pembuatan dapat ditolak enum MySQL. Pada konfigurasi DB yang menerima nilai tidak valid, hasilnya tetap tidak konsisten dengan web.

**Perbaikan:** normalisasi scope ke enum yang sama; migrasikan data yang telanjur salah. Validator juga meminta `nama_voucher`, tetapi model/schema tidak menyimpan field itu sehingga pengguna mengira nama tersimpan padahal dibuang.

### AUD-17 — SEDANG — Produk digital yang dibuat lewat API menjadi premium

**Lokasi:** `app/Models/Produk.php:17`; `app/Http/Controllers/Api/SellerProductController.php:106`.

Controller memasukkan `tipe_produk`, tetapi model `Produk` tidak mengizinkannya pada fillable. Default database premium digunakan.

**Reproduksi:** request create `tipe_produk=digital` menghasilkan HTTP 201, tetapi record tersimpan sebagai `premium`.

**Perbaikan:** selaraskan model `Produk` dan `ProdukModel`, lalu verifikasi response dan nilai tersimpan untuk setiap kategori.

### AUD-18 — SEDANG — Update profil API tidak memperbarui nama akun

**Lokasi:** `app/Http/Controllers/Api/ProfileController.php:44,82,94`.

`name` divalidasi tetapi tidak pernah diassign ke `$user->name`. Untuk customer, hanya `nama_customer` yang berubah. Halaman dan checkout memakai nama di `users`, sehingga update terlihat tidak bekerja atau profil masih dianggap belum lengkap.

**Reproduksi:** permintaan nama `Changed` tetap menyimpan `Buyer` pada `users.name`.

**Perbaikan:** update field nama yang dipakai aplikasi dan sinkronkan model profil dalam transaksi.

### AUD-19 — SEDANG — Tombol kuantitas bekerja secara visual, checkout tetap satu barang

**Lokasi:** `resources/views/premium_customer/detail.blade.php:331,550`; `app/Http/Controllers/ProductController.php:297`; `app/Http/Controllers/Api/CheckoutController.php:33`.

UI mengirim `qty`, tetapi backend tidak membaca/memvalidasinya, hanya membuat satu order dan satu reservasi akun. Harga juga tidak dikalikan kuantitas.

**Reproduksi:** checkout web dengan `qty=3` menambah satu order dan nominal satu unit.

**Perbaikan:** implementasikan quantity sampai alokasi, nominal, invoice, dan pengiriman; atau hilangkan stepper dan nyatakan pembelian satu unit.

### AUD-20 — SEDANG — Generate pembayaran tidak menolak order selesai atau expired

**Lokasi:** `app/Http/Controllers/PembayaranController.php:254`; `app/Http/Controllers/Api/CheckoutController.php:172`.

Endpoint generate memeriksa kepemilikan dan gateway aktif, tetapi tidak mewajibkan order pending dengan reservasi belum habis. Request langsung dapat mengganti gateway/referensi dan mencoba membuat transaksi untuk order yang sudah selesai atau tidak layak dibayar. Pengecekan pada GET halaman pembayaran tidak melindungi POST/API langsung.

**Perbaikan:** lock order, periksa status/waktu dan stok, lalu gunakan pembuatan transaksi gateway yang idempotent. Jangan mengganti gateway sebelum pembuatan berhasil.

### AUD-21 — TINGGI — API publik membocorkan atribut internal toko/customer

**Lokasi:** `app/Http/Controllers/Api/CatalogController.php:27,95,101,151`; `app/Models/Toko.php`; `app/Models/CustomerModel.php`; `app/Models/VarianLayanan.php`.

Response mengirim model utuh. Toko tidak mempunyai hidden/allowlist untuk `saldo`, `komisi_override`, dan `telegram_chat_id`. Relasi customer pada review publik memuat record customer penuh, termasuk nomor telepon, kode referral, dan akumulasi belanja. Varian juga menampilkan `file_path` internal.

**Reproduksi terbatas:** serialisasi model toko mengandung saldo dan Telegram chat ID sintetis; penelusuran controller menunjukkan model yang sama dikirim dari endpoint publik. Tidak dilakukan pengambilan data customer nyata.

**Perbaikan:** gunakan API Resource dengan allowlist field publik, termasuk relasi bertingkat; field finansial dan identitas internal harus hanya untuk pihak berwenang.

### AUD-22 — SEDANG — Pagination tak dibatasi dan throttle API umum tidak terpasang

**Lokasi:** `app/Http/Controllers/Api/CatalogController.php:26,117`; `Api/PublicController.php:90`; `routes/api.php`; `bootstrap/app.php`; `app/Providers/AppServiceProvider.php:111`.

`per_page` berasal langsung dari request dan tidak diberi batas atas. Public catalog juga menghitung stok per varian dengan query terpisah. Rate limiter bernama `api` terdaftar tetapi tidak diterapkan ke seluruh API: inspeksi middleware grup API hanya menemukan `SubstituteBindings`. Route tertentu memang mempunyai throttle sendiri, tetapi mayoritas endpoint publik/listing tidak.

**Dampak statis:** request pagination besar dapat memperbanyak query, penggunaan memori, dan response. Nilai nol/negatif juga belum ditangani sebagai input invalid.

**Perbaikan:** validasi pagination dengan batas kecil yang masuk akal, batch query stok, pasang throttle umum dan batas yang sesuai beban masing-masing endpoint.

### AUD-23 — SEDANG, BERSYARAT — Semua proxy dipercaya

**Lokasi:** `bootstrap/app.php:16`; rate limiter berbasis `$request->ip()` di `AppServiceProvider`.

`trustProxies(at: '*')` mempercayai forwarded header dari setiap peer. Jika backend dapat diakses langsung atau proxy tidak menimpa header klien, alamat IP bisa dipalsukan sehingga throttle berbasis IP dan audit trail tidak dapat dipercaya. Host/scheme yang berasal dari request juga perlu batas tepercaya.

**Perbaikan:** batasi IP proxy yang benar dan pastikan ingress membersihkan forwarded header. Konfigurasi jaringan produksi belum diperiksa, sehingga bypass aktual tetap bersyarat.

### AUD-24 — SEDANG — Token API tetap berlaku setelah reset/perubahan password

**Lokasi:** `app/Http/Controllers/Api/AuthController.php:175`; `routes/web.php:423`; `app/Http/Controllers/Api/ProfileController.php:61`; `config/sanctum.php:50`.

Alur reset/perubahan password menyimpan password tetapi tidak mencabut personal access token. Sanctum diatur tanpa masa kedaluwarsa token. Pengguna yang memulihkan akun setelah token dicuri masih bisa diakses menggunakan token lama.

**Perbaikan:** cabut token sesuai kebijakan pemulihan akun, berikan masa berlaku, dan sediakan pengelolaan sesi/perangkat. Jangan menganggap rotasi remember token mencabut bearer token.

### AUD-25 — SEDANG — Lampiran laporan publik dan nama file mudah bertabrakan

**Lokasi:** `app/Http/Controllers/LaporanController.php:52,122`; `resources/views/laporan/show.blade.php`; `app/Http/Controllers/ProductController.php:108`.

Lampiran ditempatkan di `public/assets/img/laporan` dan ditampilkan lewat URL aset tanpa pemeriksaan akses tiket. Nama memakai timestamp detik dan nama asli/sanitasi nama asli, sehingga unggahan bernama sama pada detik sama dapat menimpa berkas. Screenshot laporan dapat memuat kredensial/percakapan pribadi. File juga dipindahkan sebelum `createTicket()` memvalidasi order, sehingga request yang ditolak masih dapat meninggalkan file publik.

**Perbaikan:** gunakan storage privat, nama acak, route download terotorisasi, validasi kepemilikan sebelum pemindahan file, dan pembersihan pada kegagalan. Ini tidak berarti bypass MIME/RCE telah terbukti; lihat catatan upload di bagian akhir.

### AUD-26 — SEDANG — Status pembayaran disinkronkan sebelum otorisasi pemilik

**Lokasi:** `app/Http/Controllers/PembayaranController.php:384`.

`status()` memanggil `syncTransactionStatus($order_id)` sebelum policy/pengecekan pemilik order. Customer yang mengetahui ID order lain dapat memicu outbound request, transisi transaksi, dan efek samping sebelum akhirnya mendapat 403. ULID menyulitkan tebakan tetapi bukan pengganti otorisasi.

**Perbaikan:** ambil order dan periksa akses terlebih dahulu, baru sinkronkan dengan cooldown dan batas request.

### AUD-27 — SEDANG — Pembatasan maintenance/wajib ganti password hanya berlaku pada web

**Lokasi:** `bootstrap/app.php:27`; grup protected `routes/api.php`; `app/Http/Middleware/RedirectIfMustChangePassword.php`.

Middleware maintenance dan wajib ganti password hanya ditambahkan ke grup web. API protected memasang auth dan banned check, tetapi tidak pembatasan maintenance/wajib ganti password. Pengguna yang diblokir alur web karena kondisi tersebut tetap dapat menggunakan API.

**Perbaikan:** gunakan guard JSON yang setara pada endpoint API bisnis. Tetap berikan pengecualian yang diperlukan untuk webhook, pemulihan akun, dan admin.

### AUD-28 — SEDANG — Midtrans selalu menggunakan sandbox

**Lokasi:** `app/Services/Gateways/MidtransGateway.php:18`; `config/midtrans.php`.

`Midtrans\Config::$isProduction = false` di-hardcode; config tidak menyediakan pemilihan environment. Mengisi credential produksi saja tidak mengalihkan request SDK ke production.

**Reproduksi:** membuat instance gateway selalu menghasilkan `isProduction=false`.

**Perbaikan:** konfigurasi environment Midtrans secara eksplisit, samakan SDK backend dan Snap frontend, lalu lakukan validasi konfigurasi saat deployment.

## Routing, tampilan, dan alur yang tidak lengkap

### AUD-29 — RENDAH — Dua route aktif mengarah ke method yang tidak ada

**Bukti inspeksi route runtime:**

| Route | Target tidak ada | Dampak |
| --- | --- | --- |
| `GET /admin/news/{news}` | `AdminNewsController@show` | Request admin gagal alih-alih menampilkan detail. |
| `POST /proses_lupa_password` | `AuthController@proses_lupa_password` | Request gagal. Form lupa password aktif sebenarnya memakai `POST /lupa_password`. |

**Perbaikan:** implementasikan target yang dibutuhkan atau hapus route usang. Jangan menyatakan seluruh alur lupa password rusak karena route usang ini.

### AUD-30 — RENDAH — Inisialisasi tabel tidak dijalankan dengan benar

**Lokasi:** `resources/views/premium_admin/inventaris/index.blade.php:573`; `resources/views/admin/mitra_industri/index.blade.php:171`; `resources/views/admin/testimoni/index.blade.php:191`; `resources/views/layout.blade.php:30,41`; `resources/views/partials/layout/footer.blade.php:28,63`.

Inventaris memanggil `$(document).ready()` di dalam section content, sementara jQuery baru dimuat di footer sesudah content: `$` belum tersedia pada initial load. Mitra dan testimoni menggunakan `@section('scripts')`, tetapi layout/footer hanya menampilkan `@stack('scripts')`, sehingga script tidak pernah dikeluarkan. Pencarian/pagination/sorting DataTables dan tooltip yang diinisialisasi di situ tidak aktif.

**Perbaikan:** gunakan `@push('scripts')` setelah library dimuat dan standar yang sama di semua halaman. Belum divalidasi melalui browser.

### AUD-31 — RENDAH — Logo seller dari API disimpan pada direktori berbeda

**Lokasi:** `app/Http/Controllers/Api/SellerController.php:121`; `app/Http/Controllers/SellerTokoController.php:69`; `resources/views/customer/daftar_toko.blade.php:61`; `resources/views/seller/profil.blade.php:20`.

API menyimpan logo di `assets/img/toko`, sedangkan web menampilkan dan mengelola `assets/img/logo_toko`. Logo yang diunggah melalui API berpotensi 404 di halaman web; pergantian lewat jalur berbeda meninggalkan file lama.

**Perbaikan:** satu disk/path dan accessor URL logo untuk web dan API.

### AUD-32 — RENDAH — Lima referensi aset literal tidak ada

| View | Baris | Aset |
| --- | --- | --- |
| `errors/maintenance.blade.php` | 7 | `assets/css/bootstrap.min.css` |
| `welcome.blade.php` | 448, 450 | `assets/img/categories/source-code.webp` dan `.png` |
| `welcome.blade.php` | 471, 473 | `assets/img/categories/spotify-netflix.webp` dan `.png` |

**Dampak:** stylesheet maintenance dan gambar kategori landing gagal dimuat; fallback PNG pada dua gambar juga tidak ada. Ini hasil pemeriksaan filesystem saat audit, belum pemeriksaan CDN/deployment.

### AUD-33 — SEDANG — Test suite tidak dapat menjadi bukti kelulusan aplikasi

**Lokasi:** `tests/TestCase.php`; test Telegram yang tidak menyiapkan schema, misalnya `tests/Feature/TelegramAccountLinkTest.php` dan `TelegramWebhookTest.php`.

Hasil: **117 test, 155 assertion, 59 error, 2 failure, 6 risky**. Dari error, 54 terkait tabel `users` tidak tersedia, 1 `tbl_telegram_sessions`, 3 `tbl_telegram_updates`, dan 1 ekspektasi Mockery `sendMessage`. Dua failure adalah webhook yang diharapkan 200 tetapi mendapat 500 karena tabel updates tidak tersedia.

Banyak test tidak menjalankan migration/fixture schema di database SQLite memori yang diwajibkan `TestCase`. Test lain membuat schema berbeda dari produksi, misalnya field role, dan SQLite dapat menutupi masalah identifier MySQL pada AUD-11.

**Perbaikan:** bootstrap schema test yang konsisten, fake transport eksternal, perbaiki ekspektasi yang tidak sesuai, dan jalankan pengujian integrasi MySQL untuk transaksi/constraint/locking. Error test tidak otomatis berarti endpoint produksi yang sama gagal.

### AUD-34 — RENDAH, KODE LAMA — Route/view usang masih tertinggal

**Lokasi:** `resources/views/premium_admin/produk/index.blade.php:64,119`; `app/Http/Controllers/ProductDigitalController.php:286`.

View lama memanggil named route `premium.produk.update` dan `premium.produk.store` yang tidak terdaftar. `ProductDigitalController::produk_terjual()` mengarah ke view `produk_digital.produk_terjual` yang tidak ada. Tidak ditemukan route aktif yang memanggil controller method terakhir atau menampilkan view produk lama tersebut.

**Perbaikan:** bersihkan kode yang benar-benar tidak dipakai, atau sambungkan implementasi yang lengkap. Temuan ini tidak dihitung sebagai halaman aktif yang saat ini pasti 500.

### AUD-35 — SEDANG — Histori seller tidak mencakup produk digital

**Lokasi:** `app/Http/Controllers/PremiumAdminController.php:461`; `app/Http/Controllers/DigitalAdminController.php`.

Histori seller pada route `/premium/histori` mengambil `StokAkun` berstatus terjual. Pembelian digital tidak memiliki stok akun sehingga tidak masuk daftar ini. Terdapat implementasi histori digital di controller, tetapi route web digital yang terdaftar hanya inventaris dan CRUD tipe/varian; tidak ditemukan route histori digital terpisah.

**Perbaikan:** bangun histori seller dari `Pembelian` yang di-scope ke toko untuk semua kategori, atau daftarkan histori digital yang konsisten. Histori API menggunakan order, sehingga pengalaman web dan API berbeda.

## Dependency dan kode pembayaran lama

### AUD-36 — SEDANG — Callback ZIP lama tidak idempotent dan memakai sumber status yang berbeda

**Lokasi:** `app/Http/Controllers/MidtransController.php:77,123`; `app/Observers/BeliProdukObserver.php`; `app/Http/Controllers/PembayaranController.php:104`.

Jika order legacy masih ada, callback membuat `PembayaranModel` baru dan mengirim email setiap notifikasi sukses tanpa guard idempotensi. Update order dilakukan lewat query builder sehingga observer saldo Eloquent tidak dipanggil. Cabang legacy juga memutuskan sukses dari request, bukan variabel status yang baru diverifikasi API. Pada fallback sinkronisasi lama, email membaca `$status->gross_amount` padahal variabel yang tersedia adalah `$statusData`.

**Dampak bersyarat data legacy:** baris pembayaran/email ganda, saldo seller tidak konsisten antar jalur, dan notifikasi email gagal. Platform utama menggunakan order premium/digital baru, sehingga keterpaparan harus ditentukan dari keberadaan order legacy.

**Perbaikan:** migrasikan atau tutup jalur legacy; jika dipertahankan, gunakan satu processor, ledger idempotent, dan data status terverifikasi.

### AUD-37 — TINGGI, KETERPAKAIAN BERSYARAT — Dependency terkunci memiliki advisori keamanan

`composer audit --locked --format=json` mengembalikan **8 advisori pada 5 package**. Hasil lengkap dan tautan sumber disimpan dalam [composer-audit.json](docs/audit-2026-11-16/composer-audit.json).

| Package | Versi yang terdeteksi | Jumlah advisori | Lingkup |
| --- | --- | --- | --- |
| `phpseclib/phpseclib` | 4.0.2 | 1 | Dependency runtime |
| `symfony/http-foundation` | v8.1.10 | 4 | Dependency runtime |
| `symfony/http-kernel` | v8.1.10 | 1 | Dependency runtime |
| `symfony/routing` | v8.1.10 | 1 | Dependency runtime |
| `symfony/yaml` | Tercantum pada lock dev | 1 | Dependency pengembangan |

Advisori mencakup parsing yang menghabiskan CPU, pemrosesan proxy/URL, dan pencocokan route. Kehadiran versi rentan tidak membuktikan setiap advisori dapat dieksploitasi di aplikasi ini: beberapa memerlukan fitur Symfony atau jalur parsing yang belum ditemukan dipakai. Misalnya aplikasi memakai `trustProxies('*')`, bukan shortcut `private_ranges`; jangan menyamakan keduanya sebagai bukti eksploitasi advisori tertentu.

**Perbaikan:** lakukan pembaruan terarah ke versi perbaikan yang sesuai dependency graph dan jalankan regresi. Rentang advisori yang diperoleh menyebut perbaikan phpseclib 4.0.3 dan Symfony 8.1.11 pada cabang tersebut. Audit ini tidak mengubah lock/dependency.

## Catatan tambahan dan hasil negatif

- **SQL injection:** tidak ditemukan input pengguna yang dikonkatenasi ke SQL mentah pada jalur HTTP/service yang diperiksa. `whereRaw` pada katalog memakai binding `?`; aggregate SQL lain konstan. String yang dirangkai sebagai nilai `LIKE` tetap menjadi parameter query builder. Ini hasil penelusuran kode, bukan sertifikat bebas SQL injection untuk setiap deployment/package.
- **Upload/RCE:** tidak ditemukan bukti RCE upload yang dapat dipastikan dari jalur saat ini. Laravel yang terpasang memblokir ekstensi PHP melalui `shouldBlockPhpUpload()` pada validasi MIME. Laporan lama yang menganggap validasi image/MIME otomatis membolehkan file `.php` tidak boleh diulang sebagai temuan terkonfirmasi. Nama acak, storage privat, pembatasan konten, dan re-encoding gambar masih perlu diperbaiki sesuai konteks AUD-25.
- **Download digital legacy:** ada berkas di direktori publik lama, tetapi direktori memiliki `.htaccess` `Require all denied`. Pada Apache yang menghormatinya, akses langsung ditolak. Periksa aturan setara jika deployment menggunakan Nginx; tidak ada bukti akses langsung berhasil pada audit ini.
- **Sanitizer berita:** `News::cleanHtml()` berbasis regex tidak menghapus `href=javascript:...` tanpa kutip atau `java&#x73;cript:`. Ini direproduksi oleh skrip. Penulisan berita dibatasi admin sehingga tingkat ancaman berbeda dari XSS customer-ke-admin AUD-03. Ganti dengan sanitizer HTML yang memahami DOM dan allowlist URL; edit view juga merender konten editor secara raw.
- **Callback logging:** Midtrans menulis payload ke database sebelum verifikasi signature. Pakasir menulis payload sebelum memeriksa order; Pakasir memang memverifikasi status ke provider sehingga ketiadaan signature bukan bukti pembayaran palsu. Batasi ukuran request/log dan lakukan validasi awal untuk mengurangi spam log/beban. Tidak dilakukan flood/DoS.
- **Logout GET:** `/logout` mengubah session lewat GET, sehingga navigasi lintas situs dapat memaksa logout. Ubah ke POST ber-CSRF. Dampaknya terutama gangguan session, bukan login sebagai korban.
- **Pemulihan password:** route web `/lupa_password` dan `/reset_password` tidak memiliki throttle eksplisit dan response membedakan email yang terdaftar. Password broker memiliki throttling tertentu per akun, tetapi bukan pengganti batas permintaan per endpoint/IP. Tambahkan pembatasan dan response yang tidak membocorkan keberadaan akun.
- **Pakasir API:** request generate pertama menyimpan `gateway_reference='redirect'`; request generate kedua mengembalikan string tersebut sebagai `redirect_url`, padahal itu bukan URL pembayaran. Bangun ulang URL yang benar atau simpan URL sebenarnya.
- **Menu produk:** `ProductController::index()` dan `ProductDigitalController::index()` tidak memfilter `tipe_produk`, sehingga daftar premium/digital berpotensi bercampur. Penyimpanan update memaksa kategori sesuai controller, sehingga memilih item dari menu yang salah dapat mengubah kategori produk.
- **Schema versus referensi lama:** relasi penjualan ZIP lama mengarah ke tabel warisan, sedangkan model produk kini memakai `tbl_produk`. Verifikasi pemetaan data sebelum mempertahankan laporan penjualan legacy.
- **Sintaks:** tidak ditemukan parse error pada file PHP dan hasil kompilasi Blade yang diinspeksi. Ini tidak menjamin JavaScript hasil render, dependensi CDN, atau seluruh data view valid.
- **Dependency frontend:** tidak ada lockfile npm pada root dan `node_modules` tidak tersedia. Belum ada audit advisori frontend yang dapat direproduksi berdasarkan versi terkunci. Aset CDN juga perlu inventaris versi/pinning tersendiri.
- **Otorisasi yang terlihat benar:** route administratif memakai middleware admin, sebagian besar CRUD seller memeriksa kepemilikan toko, policy pembelian membatasi pemilik order, dan `TicketAccess` memeriksa relasi order/tiket. TriPay dan Telegram menolak secret kosong dan memverifikasi signature/secret. Temuan di atas menjelaskan jalur yang lolos dari perlindungan tersebut, bukan klaim bahwa seluruh RBAC rusak.

## Urutan tindak lanjut

1. Tutup AUD-01 sampai AUD-06: kepemilikan stok, state transaksi, mass assignment voucher, dan XSS admin. Periksa data order sukses yang stoknya dimiliki order berbeda; lakukan investigasi data secara terpisah dengan akses yang sesuai.
2. Perbaiki alur pembayaran: SDK Snap, mode Midtrans, nominal callback TriPay, kelayakan checkout, dan larangan generate ulang order final.
3. Batasi response publik, endpoint Web Push, cache service worker, dan akses lampiran.
4. Samakan schema/model/API untuk produk, voucher, kuantitas, dan profil; perbaiki route serta script/aset tampilan.
5. Pulihkan test suite lalu jalankan regresi otorisasi, alokasi stok, nominal, dan idempotensi pada MySQL sebelum perubahan diterapkan.

Tidak ada deployment, perbaikan otomatis kode aplikasi, atau perubahan data bisnis yang dilakukan dalam audit ini.
