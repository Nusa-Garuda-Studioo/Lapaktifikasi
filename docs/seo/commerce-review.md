# SEO Ecommerce — Implementasi 30 November 2026

Status: **diterapkan di kode lokal**. Belum di-deploy, belum dicek di browser dengan data asli (MySQL lokal mati saat pengerjaan), dan belum ada data Search Console. Peringkat tidak dijamin. Temuan asal: [audit-2026-11-30.md](audit-2026-11-30.md).

## Yang berubah

| Area | Perubahan |
|---|---|
| Data terstruktur | Memperbaiki `@context` yang rusak di semua view (dikompilasi Blade menjadi PHP). |
| Produk | Satu URL kanonik (`Produk::url_publik`); varian lain 301. Stok habis ditandai `OutOfStock`. Rating toko, klaim retur 30 hari, dan data pengiriman dihapus dari markup. |
| Katalog | `/katalog` jadi URL utama, `/premium/katalog` 301. Judul, deskripsi, `<h1>`, canonical, dan breadcrumb per kategori dan toko. Hasil pencarian `noindex, follow`. |
| Toko | `/katalog?toko={slug}` bisa diindeks; tautan toko di halaman produk kini benar-benar memfilter. |
| Landing | Bagian "Produk Terbaru" dengan tautan ke produk, kategori, dan toko. |
| Visibilitas | Produk dari toko yang dibanned tidak tampil di katalog, landing, dan sitemap. |
| Sitemap | URL kanonik, halaman kategori dan toko, `lastmod` palsu dihapus. |
| Teknis | `lang="id"`, robots.txt menutup area privat untuk bot AI juga, `favicon.ico` dibuat, placeholder verifikasi Google dan nomor telepon palsu dihapus, meta tidak ter-escape ganda. |
| Klaim | Penyebutan gateway Duitku dihapus. Kartu produk tidak lagi menampilkan rating 5.0 karangan. |

## Verifikasi

- Test sebelum: 56 lulus, 61 gagal. Kegagalan itu sudah ada sebelum perubahan.
- Sesudah: tidak ada test yang baru gagal; test SEO baru lulus.
- Render katalog, detail produk, etalase, landing, dan sitemap dengan data tiruan: lulus, JSON-LD valid.

## Sebelum dan sesudah deploy

1. Set `APP_URL=https://lapaktifikasi.id` dan opsional `GOOGLE_SITE_VERIFICATION`.
2. Jalankan `php artisan route:cache view:cache` ulang sesuai proses deploy.
3. Cek satu halaman produk dan katalog di Rich Results Test.
4. Kirim ulang `/sitemap.xml` di Search Console dan Bing.

Rollback: kembalikan berkas terkait lewat git. Redirect 301 dapat tersimpan di cache browser.

## Keputusan pemilik yang masih terbuka

- Domain utama: Pemilik menetapkan `lapaktifikasi.id`; robots.txt dan llms.txt sudah disesuaikan.
- Kebijakan garansi/refund yang boleh dimasukkan ke markup.
- Klaim di landing (sertifikasi gateway, "akun resmi/legal", "< 5 detik") perlu bukti.
- Google Merchant Center: penjualan akun pihak ketiga berisiko melanggar kebijakan; jangan kirim feed sebelum dicek.

## Pekerjaan berikutnya

- Paginasi katalog.
- Ganti Tailwind CDN dan CSS dashboard di halaman publik dengan CSS hasil build; ukur Core Web Vitals.
- Rating per produk dari ulasan asli, tampil di halaman sekaligus di markup.
- URL kategori yang rapi (mis. `/kategori/source-code`) memakai kolom `kategori`.
- Riset kata kunci dan baseline Search Console.

## Paritas halaman, markup, dan feed

| Fakta | Halaman | Markup | Feed |
|---|---|---|---|
| Harga | rentang varian | harga terendah | tidak ada |
| Stok | per varian | dari total stok | tidak ada |
| Rating | tingkat toko | tidak ditandai | tidak ada |
| Retur | halaman syarat | tidak ditandai | tidak ada |

Paket formal `seo-findings.json` tidak dibuat, jadi ringkasan ini belum divalidasi formal.
