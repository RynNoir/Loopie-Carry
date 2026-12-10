# Progres — Fikri (Storefront & Desain)

> File ini **diperbarui oleh AI agent milik Fikri** setiap kali satu fitur selesai, lalu ikut di-commit bersama fitur tersebut.
> Hanya Fikri (dan agent-nya) yang boleh mengubah file ini. Anggota lain boleh membaca untuk tahu file & fungsi yang sudah tersedia.
> Aturan lengkap: `AGENTS.md` dan `docs/04-Pembagian-Tim-dan-Alur-Kerja.md`.

**Status:** ⬜ Belum · 🟨 Dikerjakan · ✅ Selesai (siap PR) · 🔀 Merged

## Ringkasan Fitur
| Fitur | Judul | Butuh | Gelombang · Antrean | Status | Branch | Tanggal |
|---|---|---|---|---|---|---|
| 0.4 | Skill UI/UX Pro Max & design-system | 0.3 (antrean #1) | Gel. 1 · #2 | ⬜ Belum | — | — |
| 0.5 | Fondasi desain (layout, komponen, ikon, logo) | 0.4 | Gel. 1 · #2 | ⬜ Belum | — | — |
| F01 | Landing page | Gelombang 1 | Gel. 2 · #6 | ⬜ Belum | — | — |
| F02 | Katalog | F01 | Gel. 2 · #7 | ⬜ Belum | — | — |
| F03 | Detail produk & pilihan opsi | F02 | Gel. 2 · #8 | ⬜ Belum | — | — |
| F04 | Halaman informasi & tombol WA | F03 | Gel. 2 · #9 | ⬜ Belum | — | — |
| F26 | Pratinjau desain custom | Tahap 2 | Gel. 6 | ⬜ Belum | — | — |

## Peta File Saya
Daftar kumulatif semua file yang dibuat/diubah Fikri. Satu baris per file; perbarui kolom fitur jika file diubah lagi di fitur lain.

| File | Fungsi | Fitur |
|---|---|---|
| _(belum ada)_ | | |

## Log Fitur
Entri terbaru di paling atas.

_(belum ada entri)_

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
**Pesan commit:** `feat(F__): <ringkasan>`
