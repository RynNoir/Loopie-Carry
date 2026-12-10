# Progres — Reyhan (Lead & Fondasi)

> File ini **diperbarui oleh AI agent milik Reyhan** setiap kali satu fitur selesai, lalu ikut di-commit bersama fitur tersebut.
> Hanya Reyhan (dan agent-nya) yang boleh mengubah file ini. Anggota lain boleh membaca untuk tahu file & fungsi yang sudah tersedia.
> Aturan lengkap: `AGENTS.md` dan `docs/04-Pembagian-Tim-dan-Alur-Kerja.md`.

**Status:** ⬜ Belum · 🟨 Dikerjakan · ✅ Selesai (siap PR) · 🔀 Merged

## Ringkasan Fitur
| Fitur | Judul | Butuh | Gelombang · Antrean | Status | Branch | Tanggal |
|---|---|---|---|---|---|---|
| 0.2 | Buat project Laravel | — | Gel. 1 · #1 | 🔀 Merged | `main` (commit awal) | 2026-12-11 |
| 0.3 | Fondasi data & akses | 0.2 | Gel. 1 · #1 | ⬜ Belum | — | — |
| 0.4 | Skill UI/UX Pro Max & design-system | 0.3 | Gel. 1 · #2 | ⬜ Belum | — | — |
| 0.5 | Fondasi desain (layout, komponen, ikon, logo) | 0.4 | Gel. 1 · #2 | ⬜ Belum | — | — |
| F05 | Admin: kelola produk | Gelombang 1 | Gel. 2 · #3 | ⬜ Belum | — | — |
| F15 | Uji & deploy MVP | F01–F14 | Gel. 4 · #17 | ⬜ Belum | — | — |
| F22b | Uji & rilis Tahap 2 | Gelombang 5 | Gel. 5 · #25 | ⬜ Belum | — | — |

## Peta File Saya
Daftar kumulatif semua file yang dibuat/diubah Reyhan. Satu baris per file; perbarui kolom fitur jika file diubah lagi di fitur lain.

| File | Fungsi | Fitur |
|---|---|---|
| `composer.json`, `composer.lock` | Daftar paket PHP (Laravel 13) | 0.2 |
| `package.json`, `package-lock.json`, `.npmrc`, `vite.config.js` | Daftar paket & build frontend (Vite, Tailwind v4) | 0.2 |
| `.env.example` | Contoh pengaturan lokal untuk disalin anggota menjadi `.env` | 0.2 |
| `config/app.php` | Pengaturan aplikasi; zona waktu dibaca dari `APP_TIMEZONE` | 0.2 |
| `app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`, `storage/`, `tests/`, `artisan`, `phpunit.xml` | Kerangka bawaan Laravel | 0.2 |

## Log Fitur
Entri terbaru di paling atas.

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
