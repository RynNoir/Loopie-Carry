# Progres — Reyhan (Lead & Fondasi)

> File ini **diperbarui oleh AI agent milik Reyhan** setiap kali satu fitur selesai, lalu ikut di-commit bersama fitur tersebut.
> Hanya Reyhan (dan agent-nya) yang boleh mengubah file ini. Anggota lain boleh membaca untuk tahu file & fungsi yang sudah tersedia.
> Aturan lengkap: `AGENTS.md` dan `docs/04-Pembagian-Tim-dan-Alur-Kerja.md`.

**Status:** ⬜ Belum · 🟨 Dikerjakan · ✅ Selesai (siap PR) · 🔀 Merged

## Ringkasan Fitur
| Fitur | Judul | Butuh | Gelombang · Antrean | Status | Branch | Tanggal |
|---|---|---|---|---|---|---|
| 0.2 | Buat project Laravel | — | Gel. 1 · #1 | 🔀 Merged | `main` (commit awal) | 2026-12-11 |
| 0.3 | Fondasi data & akses | 0.2 | Gel. 1 · #1 | 🔀 Merged | `feat/0.3-fondasi-data` | 2026-12-11 |
| 0.4 | Skill UI/UX Pro Max & design-system | 0.3 | Gel. 1 · #2 | 🔀 Merged | `feat/0.4-design-system` | 2026-12-11 |
| 0.5 | Fondasi desain (layout, komponen, ikon, logo) | 0.4 | Gel. 1 · #2 | 🔀 Merged | `feat/0.5-fondasi-desain` | 2026-12-11 |
| F05 | Admin: kelola produk | Gelombang 1 | Gel. 2 · #3 | ✅ Selesai (siap PR) | `feat/F05-admin-produk` | 2026-12-11 |
| F15 | Uji & deploy MVP | F01–F14 | Gel. 4 · #17 | ⬜ Belum | — | — |
| F22b | Uji & rilis Tahap 2 | Gelombang 5 | Gel. 5 · #25 | ⬜ Belum | — | — |

## Peta File Saya
Daftar kumulatif semua file yang dibuat/diubah Reyhan. Satu baris per file; perbarui kolom fitur jika file diubah lagi di fitur lain.

| File | Fungsi | Fitur |
|---|---|---|
| `composer.json`, `composer.lock` | Daftar paket PHP (Laravel 13) | 0.2, F05 |
| `package.json`, `package-lock.json`, `.npmrc`, `vite.config.js` | Daftar paket & build frontend (Vite, Tailwind v4) | 0.2, 0.5 |
| `.env.example` | Contoh pengaturan lokal untuk disalin anggota menjadi `.env` | 0.2 |
| `config/app.php` | Pengaturan aplikasi; zona waktu dibaca dari `APP_TIMEZONE` | 0.2 |
| `app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`, `storage/`, `tests/`, `artisan`, `phpunit.xml` | Kerangka bawaan Laravel | 0.2 |
| `app/Enums/` (5 file) | Tipe produk dan semua status, lengkap dengan label, warna, dan transisi yang diizinkan | 0.3 |
| `app/Models/` (20 file) | Model semua tabel beserta relasinya | 0.3 |
| `app/Services/PricingService.php` | Satu-satunya tempat menghitung harga dan DP | 0.3 |
| `app/helpers.php` | Helper `rupiah()`, `setting()`, dan `menu_url()` | 0.3, 0.5 |
| `app/Exceptions/InvalidStatusTransition.php` | Error saat status diubah ke status yang tidak diizinkan | 0.3 |
| `app/Actions/Fortify/`, `app/Providers/FortifyServiceProvider.php`, `app/Http/Responses/LoginResponse.php`, `config/fortify.php` | Login, daftar, dan lupa kata sandi | 0.3 |
| `app/Http/Middleware/EnsureUserIsAdmin.php` | Menolak selain admin di `/admin` (403) | 0.3 |
| `bootstrap/app.php`, `bootstrap/providers.php` | Memasang route admin, middleware `admin`, dan Fortify | 0.3 |
| `routes/web.php`, `routes/admin.php` | Pemuat otomatis route per fitur | 0.3 |
| `routes/shop/home.php`, `routes/admin/dashboard.php`, `resources/views/admin/dashboard.blade.php` | Halaman sementara (diganti F01 dan F14) | 0.3, 0.5 |
| `resources/views/auth/` | Tampilan login, daftar, dan lupa kata sandi | 0.3, 0.5 |
| `lang/id/` | Pesan error Bahasa Indonesia | 0.3 |
| `config/loopie.php`, `config/rajaongkir.php`, `config/midtrans.php`, `config/ai.php` | Pengaturan admin awal, kategori wajib dimensi, dan integrasi | 0.3, F05 |
| `database/migrations/2026_12_11_*` (6 file) | Semua tabel PRD §11 | 0.3 |
| `database/seeders/`, `database/factories/` | Data awal, data contoh, dan pembuat data untuk test | 0.3 |
| `tests/Feature/PricingServiceTest.php`, `FoundationTest.php`, `AccessTest.php`, `tests/TestCase.php` | Test fondasi | 0.3 |
| `docs/design-system.md` | Arah gaya, struktur landing page, animasi, pola layout, dan checklist UX | 0.4, 0.5 |
| `docs/02-Design-Guideline-Loopie-Carry.md` | Design Guideline; memuat empat keputusan desain | 0.5 |
| `resources/css/app.css` | Warna, font, dan kelas tampilan bersama | 0.5 |
| `resources/views/layouts/` | Kerangka halaman toko dan admin | 0.5 |
| `resources/views/components/` | Komponen bersama: ikon, tombol, kartu, badge, harga, input, toast, dll. | 0.5 |
| `config/shop-menu.php`, `config/admin-menu.php` | Daftar menu toko dan admin | 0.5 |
| `resources/views/shop/home.blade.php` | Beranda sementara (diganti F01) | 0.5 |
| `resources/views/shop/style-guide.blade.php`, `routes/shop/style-guide.php` | Halaman contoh komponen `/style-guide` (dihapus di F15) | 0.5 |
| `tests/Feature/DesignTest.php`, `ExampleTest.php` | Test layout, menu, dan komponen | 0.5 |
| `routes/admin/products.php`, `categories.php`, `gallery.php` | Alamat halaman kelola produk, kategori, galeri | F05 |
| `app/Livewire/Admin/` (`ProductsIndex`, `ProductsForm`, `CategoriesIndex`, `GalleryIndex`, `Concerns/Sortable`) | Logika halaman kelola produk, kategori, galeri | F05 |
| `resources/views/admin/products/`, `categories/`, `gallery/`, `partials/` | Tampilan halaman tersebut | F05 |
| `app/Services/ImageUploader.php` | Menyimpan foto: maks. 1600 px, WebP | F05 |
| `app/Providers/AppServiceProvider.php` | Aksi Livewire di halaman admin juga wajib admin | F05 |
| `tests/Feature/AdminProductTest.php`, `AdminCategoryTest.php`, `AdminGalleryTest.php` | Test F05 | F05 |

## Log Fitur
Entri terbaru di paling atas.

### F05 — Admin: kelola produk · ✅ Selesai (siap PR) · 2026-12-11
**Branch:** `feat/F05-admin-produk`
**Ringkasan:** Mitra bisa menambah, mengubah, dan menghapus produk, kategori, dan galeri sendiri dari panel admin. Foto otomatis dikecilkan dan diubah ke WebP. Produk yang dipublikasikan langsung berstatus aktif dan siap tampil di katalog.

**File dibuat**
| File | Fungsi |
|---|---|
| `routes/admin/products.php`, `categories.php`, `gallery.php` | Alamat halaman |
| `app/Livewire/Admin/ProductsIndex.php` | Daftar produk: cari, filter, sakelar aktif/unggulan, hapus |
| `app/Livewire/Admin/ProductsForm.php` | Form tambah/edit produk: foto, data, opsi variasi |
| `app/Livewire/Admin/CategoriesIndex.php`, `GalleryIndex.php` | Kelola kategori dan galeri |
| `app/Livewire/Admin/Concerns/Sortable.php` | Tombol naik/turun untuk mengatur urutan |
| `app/Services/ImageUploader.php` | Memeriksa, mengecilkan, dan menghapus foto |
| `resources/views/admin/products/`, `categories/`, `gallery/` | Tampilan |
| `resources/views/admin/partials/` | Tombol halaman (`pagination`) dan sakelar (`switch`) untuk daftar admin |
| `tests/Feature/AdminProductTest.php`, `AdminCategoryTest.php`, `AdminGalleryTest.php` | Test |

**File diubah**
| File | Perubahan | Milik |
|---|---|---|
| `composer.json`, `composer.lock` | Paket `intervention/image` | bersama |
| `config/loopie.php` | Daftar kategori yang wajib dimensi (tas, karpet bunga) | sendiri |
| `app/Providers/AppServiceProvider.php` | Aksi Livewire di halaman admin selalu dicek hak adminnya | sendiri |

**Route baru:** `GET /admin/products` → `admin.products.index`, `/admin/products/create` → `admin.products.create`, `/admin/products/{product}/edit` → `admin.products.edit`, `/admin/categories` → `admin.categories.index`, `/admin/gallery` → `admin.gallery.index`
**Database:** tidak ada
**Variabel .env baru:** tidak ada
**Paket baru:** `intervention/image` v4 (composer). Anggota lain jalankan `composer install` setelah menarik `main`.

**Cara menguji**
1. `composer install`, `npm run dev`, `php artisan serve`, masuk sebagai admin.
2. Produk → Tambah Produk. Isi data, unggah 3 foto, tambah 2 grup opsi, lalu Publikasikan.
3. Coba seret foto, matikan sakelar Aktif, dan hapus produk.
4. `php artisan test --filter=Admin`

**Checklist "Selesai jika"** (dari docs/03)
- [x] Admin bisa membuat produk pre-order dengan 3 foto & 2 grup opsi (lewat test dan dicoba di Chrome)
- [ ] Langsung tampil di katalog — produk sudah aktif di data, tetapi halaman katalog (F02, Fikri) belum ada; cek ulang setelah F02

**Dampak ke anggota lain**
- **Semua:** unggah foto pakai `app(ImageUploader::class)->store($file, 'nama-folder')` dan aturan `ImageUploader::RULES`, supaya hasilnya seragam.
- **Sabrina:** daftar admin bisa memakai `$items->links('admin.partials.pagination')` dan `admin.partials.switch`.
- **Velisa (F06):** buat `resources/views/admin/products/ai-panel.blade.php`; otomatis tampil di form produk. Isi form lewat `$wire.description`, `$wire.care_info`, dan `$wire.caption_medsos`.
- **Fikri (F02/F03):** gunakan `Product::active()`. Produk aktif dari form admin selalu punya minimal 1 foto; foto pertama adalah foto utama.

**Catatan & TODO:**
- **Batas unggah PHP bawaan 2 MB.** Agar foto sampai 5 MB diterima, ubah `php.ini`: `upload_max_filesize = 10M`, `post_max_size = 64M`. Berlaku juga di server (F15).
- Draf = produk nonaktif. Harga, berat, dan data wajib lain tetap harus diisi; hanya foto yang boleh kosong.
- Produk yang pernah dipesan dan kategori yang masih dipakai tidak bisa dihapus.
- Stok hanya untuk tipe Ready. Alamat (slug) tidak berubah saat nama diganti.

**Pesan commit:** `feat(F05): admin kelola produk, kategori, dan galeri`

### 0.5 — Fondasi desain · 🔀 Merged · 2026-12-11
**Branch:** `feat/0.5-fondasi-desain`
**Ringkasan:** Kerangka halaman toko dan admin, komponen, warna, font, ikon, dan logo sudah siap dipakai semua anggota. Halaman login dan daftar sudah memakai tampilan Loopie Carry. Semua komponen bisa dilihat di `/style-guide`.

**File dibuat**
| File | Fungsi |
|---|---|
| `resources/views/layouts/shop.blade.php` | Kerangka halaman toko: header, menu bawah di HP, footer |
| `resources/views/layouts/admin.blade.php` | Kerangka halaman admin: sidebar (jadi menu geser di HP) dan bar atas |
| `resources/views/layouts/partials/head.blade.php` | Bagian `<head>` bersama: judul, font, CSS |
| `resources/views/components/` (12 file) | `icon`, `icon/loopie`, `button`, `card`, `badge`, `type-label`, `status-badge`, `price`, `input`, `info-banner`, `empty-state`, `toast` |
| `config/shop-menu.php`, `config/admin-menu.php` | Daftar menu |
| `resources/views/shop/home.blade.php` | Beranda sementara |
| `resources/views/shop/style-guide.blade.php`, `routes/shop/style-guide.php` | Halaman contoh komponen |
| `tests/Feature/DesignTest.php` | Test layout, menu, dan komponen |

**File diubah**
| File | Perubahan | Milik |
|---|---|---|
| `resources/css/app.css` | Token warna/font dan kelas tampilan | sendiri |
| `resources/views/auth/` (6 file), `resources/views/admin/dashboard.blade.php` | Memakai tampilan baru | sendiri |
| `app/helpers.php` | Helper `menu_url()` | sendiri |
| `routes/shop/home.php` | Membuka beranda sementara | sendiri |
| `vite.config.js` | Font bawaan Laravel dilepas | sendiri |
| `tests/Feature/ExampleTest.php` | Memakai database test | sendiri |
| `docs/02-Design-Guideline-Loopie-Carry.md`, `docs/design-system.md` | Empat keputusan desain dicatat (atas izin Reyhan) | bersama |
| `resources/views/welcome.blade.php` | Dihapus (halaman bawaan Laravel) | sendiri |

**Route baru:** `GET /style-guide` → hanya aktif di komputer lokal dan test
**Database:** tidak ada
**Variabel .env baru:** tidak ada
**Paket baru:** tidak ada

**Cara menguji**
1. `npm run dev` dan `php artisan serve`, lalu buka `/style-guide` di lebar 360 px dan desktop.
2. Buka `/login` dan `/register`; coba login dengan sandi salah.
3. Masuk sebagai admin, kecilkan layar, buka menu. Tekan Esc → menu tertutup.
4. `php artisan test`

**Checklist "Selesai jika"** (dari docs/03)
- [x] `/style-guide` tampil rapi di 360 px dan desktop (diuji di Chrome 360, 768, dan 1280 px)
- [x] 38 test lulus

**Dampak ke anggota lain**
- **Semua (halaman toko):** `@extends('layouts.shop')` dengan section `title`, `description`, `back`, `hideBottomNav`, `content`. Untuk Livewire: `#[Layout('layouts::shop', ['title' => '…'])]`.
- **Semua (halaman admin):** `@extends('layouts.admin')` atau `#[Layout('layouts::admin', ['title' => '…'])]`.
- **Semua:** menu admin muncul sendiri setelah route-nya ada, jadi **pakai nama route persis** seperti di `config/admin-menu.php`. Menu toko memakai nama di `config/shop-menu.php` dan `cart` untuk keranjang; sebelum route ada, tautannya `#`.
- **Semua:** toast dari Livewire `$this->dispatch('toast', message: '…', type: 'error')`, dari controller `->with('toast', '…')`. Badge status: `<x-status-badge>`, harga: `<x-price>`.
- **Fikri:** mulai Gelombang 2 memelihara layout, komponen, CSS, dan menu. F01 mengganti `resources/views/shop/home.blade.php`.
- **Shalwa:** F07 cukup membuat `resources/views/shop/cart-badge.blade.php` untuk angka keranjang di header.
- **Sabrina:** angka di menu admin lewat `View::share('adminBadges', ['admin.custom-requests.index' => 3])`.
- **Velisa:** F21 cukup membuat `resources/views/shop/loopie.blade.php`; otomatis tampil di halaman toko.

**Catatan & TODO:**
- Font dan ikon dimuat dari Google Fonts, jadi perlu internet.
- Tombol notifikasi di bar atas admin belum dibuat karena belum ada fiturnya.
- `/style-guide` dihapus di F15.

**Pesan commit:** `feat(0.5): fondasi desain`

### 0.4 — Skill UI/UX Pro Max & design-system · 🔀 Merged · 2026-12-11
**Branch:** `feat/0.4-design-system`
**Ringkasan:** Panduan gaya tampilan sudah ditulis di `docs/design-system.md`. Isinya mengikuti warna, font, dan komponen Design Guideline, ditambah arahan layout, animasi, dan checklist UX.

**File dibuat**
| File | Fungsi |
|---|---|
| `docs/design-system.md` | Acuan tampilan untuk 0.5 dan semua fitur yang punya halaman |

**File diubah:** tidak ada selain file progres ini
**Route baru:** tidak ada
**Database:** tidak ada
**Variabel .env baru:** tidak ada
**Paket baru:** tidak ada di project. Skill `uipro-cli` 2.2.3 dipasang hanya di laptop Reyhan (`.claude/skills/ui-ux-pro-max/`).

**Cara menguji**
1. Baca `docs/design-system.md`.
2. Bandingkan §2 dengan Design Guideline §2–§4: warna dan font harus sama.

**Checklist "Selesai jika"** (dari docs/03)
- [x] `docs/design-system.md` ada
- [x] Warna dan font sama persis dengan Design Guideline
- [x] Reyhan sudah membaca dan menyetujui

**Dampak ke anggota lain:** Fikri memakai §3 untuk F01. Semua yang membuat halaman memakai §5 (layout) dan §6 (checklist sebelum PR).
**Catatan & TODO:**
- Skill tidak di-commit karena lisensinya tidak konsisten (README: CC-BY-NC-4.0, `package.json`: MIT), sedangkan repo publik dan tokonya komersial.
- Empat usulan di §7.3 sudah disetujui Reyhan dan diterapkan di 0.5.

**Pesan commit:** `docs(0.4): tambah design system`

### 0.3 — Fondasi data & akses · 🔀 Merged · 2026-12-11
**Branch:** `feat/0.3-fondasi-data`
**Ringkasan:** Semua tabel, model, status, dan data contoh sudah tersedia sehingga anggota lain bisa mulai mengerjakan fiturnya. Login dan pendaftaran berjalan, dan halaman `/admin` hanya bisa dibuka admin.

**File dibuat:** lihat baris 0.3 di Peta File Saya.

**File diubah**
| File | Perubahan | Milik |
|---|---|---|
| `app/Models/User.php` | Kolom `phone`, fungsi `isAdmin()`, dan relasi | sendiri |
| `bootstrap/app.php`, `bootstrap/providers.php` | Route admin, middleware `admin`, Fortify | sendiri |
| `routes/web.php` | Menjadi pemuat otomatis `routes/shop/*.php` | sendiri |
| `database/seeders/DatabaseSeeder.php`, `database/factories/UserFactory.php` | Memanggil semua seeder; pembuat akun admin untuk test | sendiri |
| `composer.json`, `composer.lock` | Paket baru dan pemuatan `app/helpers.php` | bersama |
| `.env.example` | Menambah bagian per fitur | bersama |
| `tests/TestCase.php` | Test tidak perlu `npm run build` | sendiri |

**Route baru:** `GET /` → `home` (sementara), `GET /admin` → `admin.dashboard` (sementara), `/login`, `/register`, `/forgot-password`, `/reset-password`, `POST /logout`
**Database:** 6 migrasi baru; migrasi bawaan tidak diubah. Tambahan dari PRD §11: `order_items.product_id` boleh kosong, `orders.destination_id`, `orders.actual_weight_gram`, `payments.reject_reason`, `products.caption_medsos`, `reviews.order_item_id`, dan status pembayaran `menunggu_verifikasi`.
**Variabel .env baru:** `ADMIN_EMAIL`, `ADMIN_PASSWORD`, `RAJAONGKIR_API_KEY`, `RAJAONGKIR_BASE_URL`, `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION`, `AI_PROVIDER`, `AI_API_KEY`, `AI_MODEL`
**Paket baru:** `livewire/livewire` (v4), `laravel/fortify`

**Cara menguji**
1. Isi `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di `.env`.
2. `composer install`, lalu `php artisan migrate:fresh --seed` (mengosongkan database lokal) dan `php artisan storage:link`.
3. `php artisan serve`, buka `/login`, masuk sebagai admin → diarahkan ke `/admin`.
4. Daftar akun baru di `/register`, buka `/admin` → ditolak (403).
5. `php artisan test`

**Checklist "Selesai jika"** (dari docs/03)
- [x] `php artisan migrate:fresh --seed` sukses (MariaDB 10.4)
- [x] Admin bisa login dan `/admin` menolak pelanggan (403) — lewat test otomatis
- [x] File route di `routes/shop/` dan `routes/admin/` terbaca otomatis
- [x] Test `PricingService` lulus (total 31 test lulus)

**Dampak ke anggota lain**
- **Semua:** buat route di `routes/shop/<fitur>.php` atau `routes/admin/<fitur>.php`. Di `routes/admin/`, prefix `/admin` dan nama `admin.` sudah otomatis, jadi cukup tulis `->name('orders.index')`.
- **Semua:** ubah status lewat `$order->transitionTo(...)` atau `$customRequest->transitionTo(...)`, bukan mengisi kolom langsung. Waktu seperti `paid_full_at` tetap diisi fitur masing-masing.
- **Fikri:** harga lewat `PricingService::price($product, [id_grup => id_nilai])`; cek kelengkapan dengan `isComplete()`. Foto lewat `$image->url()`. F01 mengganti isi `routes/shop/home.php`.
- **Shalwa:** `PricingService::snapshot()` untuk `order_items.selected_options`, `downPayment($subtotal)` untuk DP, dan `OrderStatus::initialFor($type)` untuk status awal. `orders.shipping_cost` kosong berarti ongkir dikonfirmasi admin.
- **Sabrina:** saat bukti diunggah, ubah pembayaran ke `menunggu_verifikasi` agar tidak kedaluwarsa otomatis. Telat DP → `kedaluwarsa`, telat pelunasan → `dibatalkan`. Simpan pengaturan lewat `Setting::set()`. F14 mengganti isi `routes/admin/dashboard.php`.
- **Velisa:** caption medsos disimpan di `products.caption_medsos`; ulasan wajib mengisi `order_item_id`.

**Catatan & TODO:**
- Memakai Fortify, bukan Breeze, karena Breeze memasang Livewire 3 dan Tailwind v3. Verifikasi dua langkah dan passkey tidak diaktifkan.
- Produk, galeri, dan pesanan masih contoh, dengan gambar pengganti. Data contoh tidak dibuat di server produksi.
- `method` pembayaran, peran chat, dan `role` pengguna masih teks biasa (tidak ada Enum di docs/03).

**Pesan commit:** `feat(0.3): fondasi data dan akses`

### 0.2 — Buat project Laravel · 🔀 Merged · 2026-12-11
**Branch:** `main` (commit awal, satu-satunya commit langsung ke `main`)
**Ringkasan:** Project Laravel 13 sudah terpasang bersama isi starter kit dan terhubung ke database lokal `loopie_carry`. Halaman bawaan Laravel sudah bisa dibuka; belum ada fitur toko.

**File dibuat**
| File | Fungsi |
|---|---|
| Kerangka Laravel (lihat Peta File Saya) | Dasar aplikasi, bawaan Laravel |
| `.env` (tidak di-commit) | Pengaturan lokal di laptop Reyhan |

**File diubah**
| File | Perubahan | Milik |
|---|---|---|
| `.env.example` | Nama aplikasi, bahasa `id`, zona waktu Asia/Jakarta, database MySQL `loopie_carry` | sendiri |
| `config/app.php` | Zona waktu dibaca dari `APP_TIMEZONE` (bawaan Laravel dipatok UTC) | sendiri |

**Route baru:** tidak ada (hanya `/` bawaan Laravel)
**Database:** migrasi bawaan Laravel (users, cache, jobs)
**Variabel .env baru:** `APP_TIMEZONE`
**Paket baru:** bawaan Laravel saja

**Cara menguji**
1. Nyalakan MySQL (XAMPP), buat database `loopie_carry`.
2. `composer install`, `npm install`, salin `.env.example` menjadi `.env`, `php artisan key:generate`, `php artisan migrate`.
3. Jalankan `php artisan serve` dan `npm run dev` (dua terminal), buka http://localhost:8000.
4. `php artisan test`

**Checklist "Selesai jika"** (dari docs/03)
- [x] `composer install`, `npm install`, `php artisan serve`, dan `npm run dev` berjalan di laptop Reyhan
- [ ] Semua anggota bisa `git clone` dan menjalankan project — repo sudah di-push; menunggu dicoba anggota lain

**Dampak ke anggota lain:** semua anggota sudah bisa clone repo, lalu ikuti "Cara menguji".
**Catatan & TODO:**
- Database lokal Reyhan memakai MariaDB 10.4 (XAMPP).
- Repo publik: jangan commit `.env` atau mengisi data pribadi mitra di `docs/data-mitra.md`.
- Aturan Git di `.agent/rules` dan pemilik 0.4/0.5 di `docs/03` sudah disamakan dengan `docs/04`.
- Saran: `docs/03` §0.2 masih menyebut repo private dan `git add .`; sesuaikan dengan keputusan repo publik dan `docs/04` §6.3.

**Pesan commit:** `chore(0.2): init laravel + dokumen project`

---

## Template Entri (salin untuk setiap fitur, jangan hapus bagian ini)

### F__ — <Judul Fitur> · ✅ Selesai (siap PR) · <YYYY-MM-DD>
**Branch:** `feat/F__-<nama-singkat>`
**Ringkasan:** <2–3 kalimat: apa yang sekarang bisa dilakukan pengguna/admin berkat fitur ini>

**File dibuat**
| File | Fungsi |
|---|---|
| `path/ke/file.php` | <untuk apa file ini, dipanggil dari mana> |

**File diubah**
| File | Perubahan | Milik |
|---|---|---|
| `path/ke/file.php` | <apa yang diubah & alasannya> | <Nama / sendiri> |

**Route baru:** `GET /keranjang` → `cart.index` (atau "tidak ada")
**Database:** <migrasi baru / kolom baru / seeder, atau "tidak ada">
**Variabel .env baru:** <NAMA_VARIABEL (tanpa nilai), atau "tidak ada">
**Paket baru:** <composer/npm, atau "tidak ada">

**Cara menguji**
1. <langkah 1>
2. <langkah 2>
3. `php artisan test --filter=<NamaTest>`

**Checklist "Selesai jika"** (dari docs/03)
- [x] <kriteria 1>
- [ ] <kriteria yang belum terpenuhi + alasan>

**Dampak ke anggota lain:** <fungsi/komponen yang bisa dipakai orang lain, mis. "Shalwa F09 memakai ShippingService::cost()", atau "tidak ada">
**Catatan & TODO:** <keputusan penting, bug yang diketahui, saran di luar lingkup>
**Pesan commit:** `feat(F__): <ringkasan>` (tanpa Co-Authored-By / trailer AI)
