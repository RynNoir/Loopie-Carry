# Progres — Fikri (Storefront & Desain)

> File ini **diperbarui oleh AI agent milik Fikri** setiap kali satu fitur selesai, lalu ikut di-commit bersama fitur tersebut.
> Hanya Fikri (dan agent-nya) yang boleh mengubah file ini. Anggota lain boleh membaca untuk tahu file & fungsi yang sudah tersedia.
> Aturan lengkap: `AGENTS.md` dan `docs/04-Pembagian-Tim-dan-Alur-Kerja.md`.

**Status:** ⬜ Belum · 🟨 Dikerjakan · ✅ Selesai (siap PR) · 🔀 Merged

## Ringkasan Fitur
| Fitur | Judul | Butuh | Gelombang · Antrean | Status | Branch | Tanggal |
|---|---|---|---|---|---|---|
| F01 | Landing page | Gelombang 1 | Gel. 2 · #6 | ✅ Selesai (siap PR) | `feat/F01-landing-page` | 2026-12-14 |
| F02 | Katalog | F01 | Gel. 2 · #7 | ⬜ Belum | — | — |
| F03 | Detail produk & pilihan opsi | F02 | Gel. 2 · #8 | ⬜ Belum | — | — |
| F04 | Halaman informasi & tombol WA | F03 | Gel. 2 · #9 | ⬜ Belum | — | — |
| F26 | Pratinjau desain custom | Tahap 2 | Gel. 6 | ⬜ Belum | — | — |

## Peta File Saya
Daftar kumulatif semua file yang dibuat/diubah Fikri. Satu baris per file; perbarui kolom fitur jika file diubah lagi di fitur lain.

| File | Fungsi | Fitur |
|---|---|---|
| `app/Http/Controllers/Shop/HomeController.php` | Mengambil data kategori, produk unggulan, galeri, dan DP untuk halaman beranda | F01 |
| `routes/shop/home.php` | Menghubungkan route beranda (`GET /` → `home`) ke `HomeController` | F01 |
| `resources/views/components/product-card.blade.php` | Komponen kartu produk bersama (rasio 1:1, badge tipe, tombol wishlist nonaktif, harga, tombol Lihat Produk) | F01 |
| `resources/views/shop/home.blade.php` | Tampilan halaman beranda 8 section sesuai Design Guideline & `design-system.md` | F01 |
| `tests/Feature/LandingPageTest.php` | Feature test untuk halaman beranda (data DB, section galeri kondisional, `dp_percent`, route opsional) | F01 |

## Log Fitur
Entri terbaru di paling atas.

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