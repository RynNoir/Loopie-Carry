# Progres — Fikri (Storefront & Desain)

> File ini **diperbarui oleh AI agent milik Fikri** setiap kali satu fitur selesai, lalu ikut di-commit bersama fitur tersebut.
> Hanya Fikri (dan agent-nya) yang boleh mengubah file ini. Anggota lain boleh membaca untuk tahu file & fungsi yang sudah tersedia.
> Aturan lengkap: `AGENTS.md` dan `docs/04-Pembagian-Tim-dan-Alur-Kerja.md`.

**Status:** ⬜ Belum · 🟨 Dikerjakan · ✅ Selesai (siap PR) · 🔀 Merged

## Ringkasan Fitur
| Fitur | Judul | Butuh | Gelombang · Antrean | Status | Branch | Tanggal |
|---|---|---|---|---|---|---|
| F01 | Landing page | Gelombang 1 | Gel. 2 · #6 | 🔀 Merged | `feat/F01-landing-page` | 2026-12-14 |
| F02 | Katalog | F01 | Gel. 2 · #7 | 🔀 Merged | `feat/F02-katalog` | 2026-12-14 |
| F03 | Detail produk & pilihan opsi | F02 | Gel. 2 · #8 | 🔀 Merged | `feat/F03-detail-produk` | 2026-12-14 |
| F04 | Halaman informasi & tombol WA | F03 | Gel. 2 · #9 | ✅ Selesai (siap PR) | `feat/F04-halaman-informasi` | 2026-12-14 |
| F26 | Pratinjau desain custom | Tahap 2 | Gel. 6 | ⬜ Belum | — | — |

## Peta File Saya
Daftar kumulatif semua file yang dibuat/diubah Fikri. Satu baris per file; perbarui kolom fitur jika file diubah lagi di fitur lain.

| File | Fungsi | Fitur |
|---|---|---|
| `app/Http/Controllers/Shop/HomeController.php` | Mengambil data kategori, produk unggulan, galeri, dan DP untuk halaman beranda | F01 |
| `routes/shop/home.php` | Menghubungkan route beranda (`GET /` → `home`) ke `HomeController` | F01 |
| `resources/views/components/product-card.blade.php` | Komponen kartu produk bersama (rasio 1:1, badge tipe, tombol wishlist nonaktif, harga, tombol Lihat Produk) | F01 |
| `resources/views/shop/home.blade.php` | Tampilan halaman beranda 8 section sesuai Design Guideline & `design-system.md` | F01 |
| `tests/Feature/LandingPageTest.php` | Feature test untuk halaman beranda (data DB, section galeri kondisional, `dp_percent`, route opsional) | F01, F02 |
| `app/Livewire/Shop/ProductCatalog.php` | Komponen Livewire katalog: pencarian, filter kategori & tipe via URL, urutkan, dan pagination | F02 |
| `resources/views/shop/catalog.blade.php` | Tampilan halaman `/katalog` dengan chip kategori, pill tipe, dropdown urutkan, dan grid produk | F02 |
| `resources/views/shop/partials/pagination.blade.php` | Tampilan navigasi halaman (pagination) Livewire untuk halaman toko | F02 |
| `routes/shop/catalog.php` | Route `GET /katalog` (`catalog`) ke `ProductCatalog` | F02 |
| `tests/Feature/CatalogTest.php` | Feature test untuk filter, pencarian, pengurutan, pagination, dan link dari beranda | F02 |
| `app/Http/Controllers/Shop/ProductController.php` | Menampilkan detail produk aktif (`/produk/{slug}`, 404 jika nonaktif) | F03 |
| `app/Livewire/Shop/ProductOptionPicker.php` | Pemilih opsi variasi produk Livewire + hitung harga & DP via `PricingService` | F03, F04 |
| `resources/views/shop/product.blade.php` | Halaman detail produk 2 kolom (carousel foto 4:5 manual di kiri, picker di kanan) | F03 |
| `resources/views/shop/partials/product-option-picker.blade.php` | Tampilan pemilih opsi, info estimasi/stok, accordion, modal Panduan Ukuran, dan sticky bar mobile | F03, F04 |
| `routes/shop/product.php` | Route `GET /produk/{slug}` (`product.show`) ke `ProductController` | F03 |
| `tests/Feature/ProductDetailTest.php` | Feature test untuk detail produk, harga real-time `PricingService`, wajib pilih opsi, dan proteksi opsi | F03 |
| `resources/views/components/wa-button.blade.php` | Komponen `<x-wa-button>` pembuat tautan `wa.me` dengan pesan otomatis | F04 |
| `app/Http/Controllers/Shop/PageController.php` | Mengambil nilai aturan dari `settings` untuk FAQ/Tentang dan foto `GalleryItem` untuk Galeri | F04 |
| `resources/views/shop/pages/faq.blade.php` | Halaman `/faq-kebijakan` dengan accordion aturan pre-order, pembayaran, pengiriman, dan perawatan | F04 |
| `resources/views/shop/pages/gallery.blade.php` | Halaman `/galeri` menampilkan grid foto karya rajutan | F04 |
| `resources/views/shop/pages/about.blade.php` | Halaman `/tentang` berisi cerita brand Loopie Carry | F04 |
| `routes/shop/pages.php` | Route `/faq-kebijakan` (`faq`), `/galeri` (`gallery`), dan `/tentang` (`about`) | F04 |
| `resources/views/layouts/shop.blade.php` | Kerangka halaman toko (dipelihara Fikri): memasang `<x-wa-button>` di footer | F04 |
| `tests/Feature/InfoPagesTest.php` | Feature test untuk FAQ dinamis, galeri, tentang kami, dan komponen `<x-wa-button>` | F04 |

## Log Fitur
Entri terbaru di paling atas.

### F04 — Halaman Informasi & Tombol WhatsApp · ✅ Selesai (siap PR) · 2026-12-14
**Branch:** `feat/F04-halaman-informasi`
**Ringkasan:** Pembeli kini bisa membaca aturan pre-order, pembayaran, pengiriman, dan perawatan rajutan di `/faq-kebijakan` dengan angka yang otomatis mengikuti pengaturan admin, melihat kumpulan hasil karya di `/galeri`, mengenal brand Loopie Carry di `/tentang`, serta menghubungi admin lewat komponen tombol `<x-wa-button>` yang menyertakan pesan otomatis (termasuk nama produk & opsi terpilih di detail produk, serta di footer).

**File dibuat**
| File | Fungsi |
|---|---|
| `resources/views/components/wa-button.blade.php` | Komponen Blade `<x-wa-button>` yang membuat link `https://wa.me/{nomor}?text=...` dari `setting('admin_whatsapp')` |
| `app/Http/Controllers/Shop/PageController.php` | Menyiapkan data `settings` untuk `/faq-kebijakan` dan `/tentang`, serta `GalleryItem` untuk `/galeri` |
| `resources/views/shop/pages/faq.blade.php` | Halaman `/faq-kebijakan` dengan banner ringkasan dan accordion aturan toko |
| `resources/views/shop/pages/gallery.blade.php` | Halaman `/galeri` dengan grid foto karya dan tautan ke produk terkait |
| `resources/views/shop/pages/about.blade.php` | Halaman `/tentang` dengan cerita brand *Handmade, Unique, Made for You.* |
| `routes/shop/pages.php` | Mendaftarkan route `faq`, `gallery`, dan `about` sesuai `config/shop-menu.php` |
| `tests/Feature/InfoPagesTest.php` | 5 skenario uji otomatis untuk FAQ dinamis dari `settings`, galeri, tentang kami, `<x-wa-button>`, dan pemasangannya di footer & detail produk |

**File diubah**
| File | Perubahan | Milik |
|---|---|---|
| `app/Livewire/Shop/ProductOptionPicker.php` | Menambahkan computed `selectedOptionLabels` untuk dikirim ke `<x-wa-button>` | sendiri |
| `resources/views/shop/partials/product-option-picker.blade.php` | Memakai komponen `<x-wa-button>` pada bar aksi desktop dan sticky bar mobile | sendiri |
| `resources/views/layouts/shop.blade.php` | Memasang `<x-wa-button>` serta tautan Instagram & TikTok pada kolom Hubungi Kami di footer | dibuat Reyhan (0.5), dipelihara Fikri |

**Route baru:** `GET /faq-kebijakan` → `faq`, `GET /galeri` → `gallery`, `GET /tentang` → `about`
**Database:** tidak ada
**Variabel .env baru:** tidak ada
**Paket baru:** tidak ada

**Cara menguji**
1. Jalankan `php artisan serve`, lalu buka `/faq-kebijakan`, `/galeri`, dan `/tentang`.
2. Ubah nilai `dp_percent` di Pengaturan Admin (`/admin/settings`) dan muat ulang `/faq-kebijakan` untuk memastikan teks DP ikut berubah.
3. Buka detail produk (`/produk/sarung-tumbler-rajut-jinjing`), pilih opsi warna & ukuran, lalu periksa link **Tanya via WA** (serta tombol WA di footer).
4. Jalankan `php artisan test --filter=InfoPagesTest` dan `php artisan test`.

**Checklist "Selesai jika"** (dari docs/03)
- [x] Mengubah `dp_percent` di database langsung mengubah teks FAQ (`InfoPagesTest` lulus)
- [x] Tombol WA membuka chat dengan pesan yang benar (`InfoPagesTest` untuk `<x-wa-button>`, detail produk, dan footer lulus)

**Dampak ke anggota lain:**
- **Shalwa (F12/F13) & Velisa (F21):** komponen `<x-wa-button>` dapat langsung dipakai ulang untuk tombol bantuan/eskalasi WhatsApp (`<x-wa-button message="..." />`).
- **Semua halaman toko:** menu footer & navigasi ke `faq`, `gallery`, dan `about` kini aktif sepenuhnya.

**Catatan & TODO:**
- Teks cerita brand di `/tentang` bersifat ringkas dan dapat dilengkapi kembali setelah profil mitra di `docs/data-mitra.md` diisi final.
- Pemeriksaan visual langsung di Chrome pada 360 px dan desktop disarankan dicek cepat lewat `php artisan serve` sebelum merge PR.

**Pesan commit:** `feat(F04): buat halaman informasi (FAQ, galeri, tentang) dan komponen tombol WA`

### F03 — Detail Produk & Pilihan Opsi · ✅ Selesai (siap PR) · 2026-12-14
**Branch:** `feat/F03-detail-produk`
**Ringkasan:** Pembeli sekarang bisa membuka halaman `/produk/{slug}` untuk melihat galeri foto produk, estimasi pengerjaan dan nominal DP (atau stok untuk *ready stock*), memilih varian warna dan ukuran dengan total harga yang langsung terhitung di server lewat `PricingService`, membaca deskripsi/perawatan/panduan ukuran, menghubungi admin via WhatsApp dengan detail opsi terpilih, atau mengajukan custom.

**File dibuat**
| File | Fungsi |
|---|---|
| `app/Http/Controllers/Shop/ProductController.php` | Mengambil produk aktif berdasarkan `slug` beserta kategori, foto, dan opsi variasinya (mengembalikan 404 jika nonaktif) |
| `app/Livewire/Shop/ProductOptionPicker.php` | Mengelola pilihan opsi produk, menghitung total harga & DP di server via `PricingService`, menyusun link WA otomatis, dan mewajibkan semua grup opsi terpilih sebelum tambah ke keranjang |
| `resources/views/shop/product.blade.php` | Tampilan detail produk (`/produk/{slug}`) dengan carousel foto 4:5 manual (sticky di desktop) dan header kembali di mobile |
| `resources/views/shop/partials/product-option-picker.blade.php` | Tampilan pemilih opsi (warna dengan swatch + nama, chip harga tambahan), accordion Deskripsi/Perawatan/Ulasan, modal Panduan Ukuran, serta sticky bar aksi mobile |
| `routes/shop/product.php` | Mendaftarkan `GET /produk/{slug}` dengan nama route `product.show` |
| `tests/Feature/ProductDetailTest.php` | 7 skenario uji otomatis: 404 produk nonaktif, tampilan `ready`/`preorder`/`custom`, kalkulasi harga real-time sesuai `PricingService`, wajib pilih semua opsi, penolakan opsi produk lain, dan tautan dari Beranda/Katalog |

**File diubah:** tidak ada

**Route baru:** `GET /produk/{slug}` → `product.show`
**Database:** tidak ada
**Variabel .env baru:** tidak ada
**Paket baru:** tidak ada

**Cara menguji**
1. Pastikan database sudah di-seed (`php artisan migrate:fresh --seed`) dan aset Vite sudah dibangun (`npm run build` atau `npm run dev`).
2. Jalankan `php artisan serve`, buka `/katalog`, lalu klik **Lihat Produk** pada produk *Sarung Tumbler Rajut Jinjing* (`/produk/sarung-tumbler-rajut-jinjing`).
3. Pilih warna, ukuran (`750ml` / `1L`), dan model jinjingan; pastikan harga total dan nominal DP langsung berubah. Coba klik **Tambah ke Keranjang** sebelum semua opsi dipilih untuk memastikan muncul peringatan.
4. Jalankan `php artisan test --filter=ProductDetailTest` dan `php artisan test`.

**Checklist "Selesai jika"** (dari docs/03)
- [x] Mengganti opsi langsung mengubah total sesuai `PricingService` (`ProductDetailTest` lulus)
- [x] Semua grup opsi wajib dipilih sebelum tambah ke keranjang (`ProductDetailTest` lulus)

**Dampak ke anggota lain:**
- **Shalwa (F07 Keranjang):** `ProductOptionPicker::addToCart()` sudah memvalidasi kelengkapan opsi lewat `PricingService::isComplete()` dan men-dispatch event `cart-item-validated` (`productId`, `selectedOptions`) sehingga siap disambungkan ke penyimpanan keranjang di session pada F07.
- **Fikri (F04 Halaman Informasi & Tombol WA):** tombol WA di detail produk dapat direfaktor menggunakan komponen `<x-wa-button>` saat komponen tersebut dibuat di F04.

**Catatan & TODO:**
- Fitur wishlist (`♡`) dan bagian Ulasan masih nonaktif/placeholder sampai fitur Ulasan & Wishlist (F19) dibuat.
- Pemeriksaan visual langsung di Chrome (360 px dan desktop) disarankan dicek cepat lewat `php artisan serve` sebelum merge PR.

**Pesan commit:** `feat(F03): buat halaman detail produk dan pilihan opsi real-time`

### F02 — Katalog · ✅ Selesai (siap PR) · 2026-12-14
**Branch:** `feat/F02-katalog`
**Ringkasan:** Pembeli sekarang bisa membuka halaman `/katalog` untuk menjelajahi semua produk aktif dari database, mencari berdasarkan nama/deskripsi, menyaring per kategori dan tipe (`Ready`, `Pre-order`, `Custom`) dengan parameter URL (`?q=...&kategori=...&tipe=...&urutkan=...`), mengurutkan (terbaru, termurah, terlaris), dan berpindah halaman dengan pagination.

**File dibuat**
| File | Fungsi |
|---|---|
| `app/Livewire/Shop/ProductCatalog.php` | Mengelola state filter URL, pencarian, pengurutan (`terbaru`, `termurah`, `terlaris`), serta pagination 12 produk per halaman |
| `resources/views/shop/catalog.blade.php` | Tampilan `/katalog`: kolom cari, chip kategori scroll horizontal di mobile, filter tipe berwarna, dropdown urutkan, grid 2/3/4 kolom memakai `<x-product-card>`, dan empty state |
| `resources/views/shop/partials/pagination.blade.php` | Partial pagination Livewire bertema Loopie Carry (`Sebelumnya` / `Berikutnya`) |
| `routes/shop/catalog.php` | Mendaftarkan `GET /katalog` dengan nama route `catalog` |
| `tests/Feature/CatalogTest.php` | 6 test otomatis untuk produk aktif/draf, filter kategori & tipe (URL & Livewire), pencarian & reset, urutkan, pagination, dan link beranda → katalog |

**File diubah**
| File | Perubahan | Milik |
|---|---|---|
| `tests/Feature/LandingPageTest.php` | Menyesuaikan `test_tautan_route_opsional_aktif_bila_route_sudah_ada` agar tidak bentrok dengan route `catalog` yang kini sudah terdaftar | sendiri |

**Route baru:** `GET /katalog` → `catalog`
**Database:** tidak ada
**Variabel .env baru:** tidak ada
**Paket baru:** tidak ada

**Cara menguji**
1. Pastikan database sudah di-seed (`php artisan migrate:fresh --seed`) dan aset Vite sudah dibangun (`npm run build` atau `npm run dev`).
2. Jalankan `php artisan serve`, buka `http://localhost:8000/katalog`, lalu coba cari produk, klik chip kategori/tipe, ganti urutan, dan perhatikan parameter URL serta pagination.
3. Jalankan `php artisan test --filter=CatalogTest` dan `php artisan test`.

**Checklist "Selesai jika"** (dari docs/03)
- [x] Filter, search, urutkan, dan pagination bekerja (`CatalogTest` dan cek live `GET /katalog?kategori=tas&tipe=preorder`)
- [x] Beranda menampilkan data dari DB (`LandingPageTest` dan `GET /`)

**Dampak ke anggota lain:**
- **Semua halaman toko:** menu "Katalog", tombol pencarian di header, dan seluruh tautan kategori di beranda kini otomatis mengarah ke `/katalog`.
- **Fikri (F03 Detail Produk):** tombol "Lihat Produk" pada `<x-product-card>` siap diarahkan otomatis begitu route `product.show` dibuat di F03.

**Catatan & TODO:**
- Input pencarian memakai `type="text"` (`inputmode="search"`, `enterkeyhint="search"`) agar tidak memunculkan tombol clear bawaan browser ganda di sebelah tombol `×` kustom.
- Pemeriksaan visual langsung di Chrome (360 px dan desktop) belum dijalankan dari sisi agent karena remote debugging Chrome lokal belum aktif; disarankan dicek cepat lewat `php artisan serve` sebelum merge PR.

**Pesan commit:** `feat(F02): buat halaman katalog dengan filter, cari, urutkan, dan pagination`

### F01 — Landing Page (Beranda) · ✅ Selesai (siap PR) · 2026-12-14
**Branch:** `feat/F01-landing-page`
**Ringkasan:** Pengunjung kini melihat halaman beranda Loopie Carry yang utuh dengan 8 bagian (Hero, Kategori, Produk Favorit, Banner Pesan Custom, Keunggulan, Galeri Karya, Testimoni, dan Ajakan Penutup). Kategori, produk unggulan, galeri, dan persentase DP dibaca langsung dari database dan pengaturan toko.

**File dibuat**
| File | Fungsi |
|---|---|
| `app/Http/Controllers/Shop/HomeController.php` | Menyiapkan 6 kategori beserta foto perwakilannya, hingga 4 produk unggulan aktif (atau produk aktif terbaru jika belum ada yang ditandai unggulan), galeri karya, dan persentase DP dari `settings` |
| `resources/views/components/product-card.blade.php` | Komponen kartu produk `<x-product-card>` sesuai Design Guideline §7.2 agar bisa dipakai ulang di Katalog (F02) |
| `tests/Feature/LandingPageTest.php` | 6 skenario uji otomatis untuk beranda: struktur utama, data dari DB, produk nonaktif disembunyikan, galeri kosong disembunyikan, `dp_percent` dinamis, dan fallback link route |

**File diubah**
| File | Perubahan | Milik |
|---|---|---|
| `routes/shop/home.php` | Mengganti halaman statis sementara dengan `HomeController` | Fikri (mengganti placeholder 0.3/0.5 oleh Reyhan) |
| `resources/views/shop/home.blade.php` | Mengganti tampilan sementara dengan landing page 8 section berirama `mist` / `canvas` / `burgundy` / `burgundy-deep` | Fikri (mengganti placeholder 0.5 oleh Reyhan) |

**Route baru:** tidak ada (memperbarui `GET /` → `home` yang sudah ada)
**Database:** tidak ada
**Variabel .env baru:** tidak ada
**Paket baru:** tidak ada

**Cara menguji**
1. Jalankan `php artisan migrate:fresh --seed`, `php artisan storage:link`, dan `npm run build` (atau `npm run dev`).
2. Jalankan `php artisan serve` lalu buka `http://localhost:8000` di browser pada lebar HP (360 px), tablet (768 px), dan desktop (1280 px).
3. Jalankan `php artisan test --filter=LandingPageTest` dan `php artisan test`.

**Checklist "Selesai jika"** (dari docs/03)
- [x] Produk, kategori, dan galeri tampil dari database (`LandingPageTest` dan pengecekan `GET /` ter-seed)
- [x] Link section mengarah ke route yang ada atau `#` bila halamannya belum dibuat
- [ ] Beranda rapi di 360 px, tablet, dan desktop — struktur responsif & `npm run build` selesai, tetapi pemeriksaan visual di Chrome belum berjalan karena remote debugging Chrome (`DevToolsActivePort`) belum aktif
- [ ] Skor Lighthouse mobile untuk Accessibility ≥ 90 — belum dijalankan karena Chrome DevTools belum tersambung

**Dampak ke anggota lain:**
- **Fikri (F02 Katalog):** komponen `<x-product-card :product="$product" />` siap dipakai ulang di grid katalog.
- **Semua halaman etalase (F02, F03, F12, F04):** saat route `catalog`, `product.show`, `custom`, atau `gallery` dibuat nanti, tautan di beranda otomatis aktif mengarah ke route tersebut.

**Catatan & TODO:**
- Testimoni ("Kata Mereka") dan narasi beranda masih statis sampai fitur Ulasan (F19) dan data final mitra di `docs/data-mitra.md` tersedia.
- Tombol wishlist di kartu produk dibuat nonaktif (`disabled`) hingga fitur Wishlist (F19) dibuat.
- Jalankan pemeriksaan visual 360 px / tablet / desktop serta Lighthouse Accessibility ≥ 90 di Chrome sebelum merge PR.

**Pesan commit:** `feat(F01): bangun halaman beranda dan komponen kartu produk`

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