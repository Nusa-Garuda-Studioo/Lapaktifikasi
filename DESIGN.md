# DESIGN.md - Lapaktifikasi Web

Dokumen ini menjadi sumber arah desain tunggal (single source of truth) untuk seluruh antarmuka web **Lapaktifikasi** (Landing Page, Halaman Publik, Auth, Storefront, Checkout, Customer Dashboard, dan Seller Dashboard).

## Design Read & Dials
- **Public / Landing Pages:** `Reading this as: Marketplace landing & onboarding pages for Indonesian digital buyers, creators, and community sellers, in a crisp high-contrast editorial-commerce style, dial ENERGY 2 / RHYTHM 2 / MOTION 2.`
- **App / Storefront / Dashboard (Customer & Seller):** `Reading this as: Transactional e-commerce storefront and seller operations dashboard for mobile-first Indonesian users, in a clean utility-first commerce style, dial ENERGY 1 / RHYTHM 1 / MOTION 1.`

## Identitas & Kepribadian Brand
- **Produk:** Lapaktifikasi, marketplace produk digital (source code, template, e-book, aset kreatif) dan akun premium dengan pengiriman otomatis dan garansi.
- **Karakter:** Cepat, tegas, tepercaya, rapi, dan ringan diakses dari ponsel kelas menengah dengan koneksi seluler.
- **Tema:** **Light Mode tetap (Fixed Light Brand)** sesuai karakter marketplace produk digital, thumbnail toko, dan pembayaran QRIS agar keterbacaan konsisten dan bundle CSS ringan (keputusan pemilik, R-21).

## Palet Warna (Maks. 3 Core + 1 Accent, R-29)
Semua pasangan teks dan latar wajib memenuhi standar kontras WCAG AA (`>= 4.5:1` teks normal, `>= 3:1` teks besar 18px+ & batas komponen interaktif, R-25).

| Peran | Token | Hex | Kegunaan & Alasan (R-31) |
|---|---|---|---|
| **Core Surface** | `--surface-canvas` | `#F8FAFC` | Latar halaman netral lembut agar kartu putih terpisah jelas tanpa shadow berat. |
| **Core Card** | `--surface-card` | `#FFFFFF` | Permukaan konten utama solid (pengganti multi-layer blur yang membuat mobile lag). |
| **Core Ink (Primary)** | `--ink-primary` | `#111827` | Judul, teks utama (kontras 17.7:1 di `#FFFFFF`), dan tombol primer landing. |
| **Core Ink (Secondary)** | `--ink-secondary` | `#4B5563` | Subjudul, deskripsi, label metadata (kontras 7.5:1 di `#FFFFFF`; menggantikan abu-abu pudar `#9CA3AF` yang gagal AA). |
| **Core Border** | `--border-subtle` | `#E5E7EB` / `#CBD5E1` | Pemisah kartu (`#E5E7EB`) dan batas input/kontrol (`#94A3B8`/`#64748B` agar kontras >= 3:1). |
| **Deliberate Accent** | `--accent-brand` | `#5417D7` | Satu aksen brand Violet (kontras 8.3:1 untuk teks putih di atasnya). Dipakai terukur hanya pada CTA utama dashboard, tab/menu aktif, link penting, dan fokus keyboard. |
| **Accent Hover** | `--accent-brand-dark` | `#4312AD` | State hover/active aksen agar feedback interaksi tegas. |
| **Semantic Status** | Success `#15803D`, Warning `#92400E`, Danger `#B91C1C`, Info `#0369A1` | Digunakan hanya untuk status transaksi, stok, tiket, dan validasi form, selalu didampingi label teks/ikon (tidak pernah warna saja). |

## Tipografi (R-06)
- **Display / Heading & Angka Kunci:** `Space Grotesk` (weight 600, 700). Alasan: memberi karakter tegas dan modern pada headline marketplace serta membuat angka harga dan metrik cepat dipindai.
- **Body / UI / Tabel / Form:** `Plus Jakarta Sans` (weight 400, 500, 600, 700). Alasan: sangat terbaca di ukuran kecil pada layar ponsel untuk teks bahasa Indonesia, menyatukan landing dan dashboard dalam satu keluarga font tanpa memuat font ganda (`Poppins` dihapus dari dashboard).
- **Skala Fluid (Mobile-first):**
  - Display Hero: `clamp(1.75rem, 4.2vw, 2.75rem)` (`line-height: 1.18`)
  - Section Heading: `clamp(1.375rem, 3vw, 2.125rem)` (`line-height: 1.25`)
  - App Page Title: `clamp(1.25rem, 2.5vw, 1.625rem)`
  - Body: `0.9375rem` - `1rem` (`15px - 16px`, mencegah auto-zoom iOS di input dengan `font-size: 16px` pada `<input>/<select>/<textarea>` di mobile).

## Permukaan, Radius, Elevasi & Motion (R-07, R-10, R-11, R-12, R-13, R-19)
- **Tanpa Background Grid & Blobs (R-07, R-01):** Menghapus `.bg-blobs`, `.bg-grid`, dan 6 radial gradient fixed untuk menghilangkan overdraw GPU dan memastikan scroll mobile 60fps.
- **Dose Cap Glassmorphism (R-10):** Maksimal 1 elemen (navbar floating desktop saat scrolled) atau solid `rgba(255,255,255,0.96)` di mobile. Seluruh `.glass-card`, modal overlay, dan section alt menggunakan permukaan solid bersih.
- **Hirarki Radius (R-11):**
  - Input & tombol sekunder/aksi kecil: `10px`
  - Tombol CTA utama & kartu standar: `14px` - `16px`
  - Hero/CTA container besar & modal: `20px` - `24px`
  - Pill (`9999px`) khusus badge status dan chip filter, tidak dipukul rata di semua elemen.
- **Elevasi (R-12):** Mayoritas kartu duduk datar dengan border `1px solid #E5E7EB`; shadow lembut hanya untuk elemen yang benar-benar mengambang (sticky navbar, dropdown, modal, bottom nav).
- **Motion (R-19):**
  - Landing (`MOTION 2`): transisi hover/active halus + scroll-reveal satu kali via `IntersectionObserver` (otomatis nonaktif di `prefers-reduced-motion`). Marquee mitra/testimoni dipause saat hover/fokus dan diganti scroll horizontal swipeable pada `prefers-reduced-motion` atau kontrol sentuh. Tanpa infinite pulse/bounce/float dekoratif.
  - Dashboard/Storefront (`MOTION 1`): feedback interaksi instan (`150ms`), tanpa animasi masuk yang memperlambat render konten.

## Motif Identitas (Identity Motif)
- **Crisp Ink-Framed Emphasis:** Kontras antara permukaan bersih `#FFFFFF`/`#F8FAFC` dengan garis tegas `#111827` pada CTA utama / kartu unggulan serta satu sentuhan aksen `#5417D7` untuk status aktif dan fokus.

## Sistem Responsif & Mobile-First (`antislop-layoutmobile`)
- **Multi-State Breakpoints (kontinyu, bukan 2-state):**
  - Phone (`< 640px`): 1 kolom utama (atau 2 kolom kompak khusus kartu katalog produk agar nyaman dijelajahi seperti marketplace), padding section `48px 16px`, card list untuk tabel operasional.
  - Tablet (`640px - 1023px`): 2 kolom untuk grid fitur/kartu/stat, navigasi mobile tetap ringkas, tabel mulai tampil atau wrap terkontrol.
  - Desktop (`>= 1024px`): Sidebar tetap `250px` di dashboard, grid 3-4 kolom hanya saat lebar mencukupi.
- **Tap Targets:** Minimal `44x44px` untuk seluruh tombol, link navigasi, toggle menu, close modal, tab, dan input utama di mobile dengan jarak antar target minimal `8px`.
- **Mobile Navigation (`layout.blade.php`):**
  - 1 sticky topbar ringkas (`56px`, tidak bertumpuk dengan header kedua): Logo, tombol `Menu` berlabel teks jelas, tombol buka pencarian cepat, dan menu akun.
  - Role-aware Bottom Navigation Bar (`height: 64px + env(safe-area-inset-bottom)`) untuk Customer, Guest, dan Seller, dengan `padding-bottom` cadangan di `<main>` agar tidak ada konten atau tombol terakhir yang tertutup.
- **Keyboard & Zoom (`antislop-human`):**
  - Tidak ada `maximum-scale=1` di meta viewport.
  - Focus ring terlihat jelas (`outline: 2px solid #5417D7; outline-offset: 2px` via `:focus-visible`).
  - Modal & drawer bisa ditutup dengan tombol `Escape`.

## Keputusan & Override Pemilik (R-17, R-26, R-37)
1. **Statistik Landing Page (`welcome.blade.php` `#stats`):** Pemilik mengonfirmasi angka `2.500+ Pelanggan Terdaftar`, `15.000+ Transaksi Berhasil`, `4.9/5 Rating Kepuasan`, dan `99.8% Uptime Sistem` merupakan data bisnis terverifikasi yang dipertahankan (override pemilik tercatat).
2. **Tombol Mock Keranjang (`premium_customer/detail.blade.php`):** Dihapus sesuai persetujuan pemilik (R-26) agar CTA "Beli Sekarang" menjadi aksi utama tunggal yang berfungsi penuh.
3. **Cakupan Halaman:** Publik/Landing, Auth, Storefront/Checkout, Customer Dashboard, dan Seller Dashboard (termasuk halaman inventaris/produk/laporan yang diakses Seller). Admin Panel tidak diubah tampilannya namun tetap dijaga kompatibilitas 100% melalui compiled Tailwind CSS dan `layout.blade.php`.
