# Progres — Velisa (AI & Kualitas)

> File ini **diperbarui oleh AI agent milik Velisa** setiap kali satu fitur selesai, lalu ikut di-commit bersama fitur tersebut.
> Hanya Velisa (dan agent-nya) yang boleh mengubah file ini. Anggota lain boleh membaca untuk tahu file & fungsi yang sudah tersedia.
> Aturan lengkap: `AGENTS.md` dan `docs/04-Pembagian-Tim-dan-Alur-Kerja.md`.

**Status:** ⬜ Belum · 🟨 Dikerjakan · ✅ Selesai (siap PR) · 🔀 Merged

## Ringkasan Fitur
| Fitur | Judul | Butuh | Gelombang · Antrean | Status | Branch | Tanggal |
|---|---|---|---|---|---|---|
| F06 | Generator listing AI | F05 | Gel. 2 · #10 | ⬜ Belum | — | — |
| F19 | Ulasan & wishlist | F15 | Gel. 5 · #19 | ⬜ Belum | — | — |
| F20 | Asisten ulasan AI | F19 | Gel. 5 · #22 | ⬜ Belum | — | — |
| F21 | Asisten belanja Loopie (chatbot) | F15 | Gel. 5 · #23 | ⬜ Belum | — | — |
| F22a | Log AI | F06, F20, F21 | Gel. 5 · #24 | ⬜ Belum | — | — |
| F25 | Ringkasan ulasan publik | F20 | Gel. 6 | ⬜ Belum | — | — |
| QA | Skenario uji tiap gelombang | — | Setiap akhir gelombang | ⬜ Belum | — | — |

## Peta File Saya
Daftar kumulatif semua file yang dibuat/diubah Velisa. Satu baris per file; perbarui kolom fitur jika file diubah lagi di fitur lain.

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
**Pesan commit:** `feat(F__): <ringkasan>` (tanpa Co-Authored-By / trailer AI)