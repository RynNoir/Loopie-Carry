# Progres — Velisa (AI & Kualitas)

> File ini **diperbarui oleh AI agent milik Velisa** setiap kali satu fitur selesai, lalu ikut di-commit bersama fitur tersebut.
> Hanya Velisa (dan agent-nya) yang boleh mengubah file ini. Anggota lain boleh membaca untuk tahu file & fungsi yang sudah tersedia.
> Aturan lengkap: `AGENTS.md` dan `docs/04-Pembagian-Tim-dan-Alur-Kerja.md`.

**Status:** ⬜ Belum · 🟨 Dikerjakan · ✅ Selesai (siap PR) · 🔀 Merged

## Ringkasan Fitur
| Fitur | Judul | Butuh | Gelombang · Antrean | Status | Branch | Tanggal |
|---|---|---|---|---|---|---|
| F06 | Generator listing AI | F05 | Gel. 2 · #10 | ✅ Selesai (siap PR) | `feat/F06-generator-listing-ai` | 2026-12-14 |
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
| `config/ai.php` | Pengaturan provider, API key, model (`AI_MODEL`), timeout, dan base URL Gemini | F06 |
| `app/Services/AI/AiClient.php` | Layanan satu pintu untuk panggilan AI (Gemini vision + teks) dan pencatatan ke `ai_logs` | F06 |
| `app/Services/AI/AiException.php` | Exception khusus untuk error konfigurasi/API/format AI dengan pesan ramah | F06 |
| `app/Jobs/GenerateProductListing.php` | Queue job (`database`) untuk membuat judul, deskripsi, perawatan, dan caption medsos dari 1–3 foto (retry 1x jika JSON rusak) | F06 |
| `app/Livewire/Ai/ListingGenerator.php` | Komponen Livewire panel *"Buat dengan AI"* dengan validasi foto, polling status queue, dan pengiriman hasil ke form produk | F06 |
| `resources/views/livewire/ai/listing-generator.blade.php` | Tampilan panel *"Buat dengan AI"* sesuai Design Guideline §9 | F06 |
| `resources/views/admin/products/ai-panel.blade.php` | Penghubung slot `@includeIf('admin.products.ai-panel')` di form produk admin (F05) | F06 |
| `tests/Feature/AiListingGeneratorTest.php` | Feature test untuk `AiClient`, `GenerateProductListing`, dan `ListingGenerator` | F06 |

## Log Fitur
Entri terbaru di paling atas.

### F06 — Generator listing AI · ✅ Selesai (siap PR) · 2026-12-14
**Branch:** `feat/F06-generator-listing-ai`
**Ringkasan:** Admin sekarang bisa mengunggah 1–3 foto produk di halaman tambah/edit produk lalu menekan tombol *"Generate Deskripsi"* di panel *"Buat dengan AI"* untuk mengisi otomatis kolom Nama produk, Deskripsi produk, Info perawatan (satu poin per baris), dan Caption Instagram/TikTok. Proses AI berjalan lewat queue job dengan indikator *"Sedang membuat…"*, mencatat setiap pemanggilan ke `ai_logs`, dan hasilnya bisa diedit bebas sebelum admin menekan Simpan Draf atau Publikasikan.

**File dibuat**
| File | Fungsi |
|---|---|
| `app/Services/AI/AiClient.php` | Layanan satu pintu untuk semua panggilan AI (provider Gemini dengan input gambar/vision, baca `AI_MODEL` dan `AI_API_KEY` dari `.env`) dan pencatatan ke tabel `ai_logs` |
| `app/Services/AI/AiException.php` | Exception error AI dengan pesan Bahasa Indonesia yang ramah untuk pengguna |
| `app/Jobs/GenerateProductListing.php` | Queue job yang mengirim 1–3 foto + kategori + tipe + opsi dengan prompt sistem Loopie Carry, memvalidasi JSON, retry 1x bila JSON rusak, menggabungkan `perawatan` per baris, dan membersihkan foto sementara |
| `app/Livewire/Ai/ListingGenerator.php` | Komponen Livewire panel AI: cek minimal 1 foto, jalankan queue job, polling status setiap 1,5 detik, dan kirim event pengisian form |
| `resources/views/livewire/ai/listing-generator.blade.php` | Tampilan panel *"Buat dengan AI"* (`mist`, border `line`, ikon `auto_awesome`, tombol primary, status loading/error/sukses) |
| `resources/views/admin/products/ai-panel.blade.php` | View penghubung di slot `admin/products/form.blade.php` untuk meneruskan foto produk, kategori, dan tipe ke `ListingGenerator` |
| `tests/Feature/AiListingGeneratorTest.php` | 10 feature test (mock `Http::fake()` & `Queue::fake()`) untuk klien AI, log `ai_logs`, prompt & retry job, validasi foto, dan pengisian form tanpa auto-save |

**File diubah**
| File | Perubahan | Milik |
|---|---|---|
| `config/ai.php` | Menambahkan pengaturan `timeout` dan `gemini.base_url` (tetap memakai `AI_PROVIDER`, `AI_API_KEY`, `AI_MODEL` dari `.env`) | sendiri |

**Route baru:** tidak ada (tampil langsung di `/admin/products/create` dan `/admin/products/{product}/edit`)
**Database:** tidak ada (memakai tabel `ai_logs` dan `jobs` dari 0.3)
**Variabel .env baru:** tidak ada (`AI_PROVIDER`, `AI_API_KEY`, `AI_MODEL` sudah ada di `.env.example`; pastikan `AI_API_KEY` dan `AI_MODEL` terisi di `.env` lokal)
**Paket baru:** tidak ada

**Cara menguji**
1. Pastikan `AI_PROVIDER=gemini`, `AI_API_KEY`, dan `AI_MODEL` (mis. `gemini-2.5-flash`) terisi di `.env`.
2. Jalankan `php artisan serve`, `npm run dev` (atau `npm run build`), dan `php artisan queue:work` di terminal terpisah.
3. Login sebagai admin → buka Produk → Tambah Produk → unggah minimal 1 foto produk, pilih kategori, tipe, dan opsi (opsional).
4. Klik **Generate Deskripsi** → tunggu proses *"Sedang membuat…"* selesai → pastikan Nama produk, Deskripsi, Info perawatan (1 poin per baris), dan Caption terisi serta bisa diedit, lalu cek tabel `ai_logs`.
5. `php artisan test --filter=AiListingGeneratorTest`

**Checklist "Selesai jika"** (dari docs/03)
- [x] Dari 1 foto, 4 field terisi, bisa diedit, tidak tersimpan otomatis, dan tercatat di `ai_logs` (terverifikasi lewat `AiListingGeneratorTest` dengan `Http::fake()`)
- [x] Uji langsung dengan API Gemini asli & `php artisan queue:work` di browser lokal (field terisi dari foto produk pada `/admin/products/create`)

**Dampak ke anggota lain:**
- **F20 & F21 (Velisa):** `App\Services\AI\AiClient` siap dipakai ulang sebagai pintu tunggal panggilan AI + logging ke `ai_logs`.
- **F22a (Velisa):** panggilan F06 tercatat di `ai_logs` dengan `feature = 'listing_generator'`.

**Catatan & TODO:**
- Provider saat ini mengimplementasikan `gemini` sesuai keputusan F06; `AiClient` sudah disiapkan dengan `match ($provider)` untuk ekstensi provider lain bila diperlukan.
- `PROGRESS-Reyhan.md` masih menandai F05 sebagai `✅ Selesai (siap PR)` padahal F05 sudah ter-merge di `main` (perlu diperhatikan Reyhan, tidak diubah karena di luar kepemilikan file).
**Pesan commit:** `feat(F06): tambah generator listing produk AI dengan Gemini vision`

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