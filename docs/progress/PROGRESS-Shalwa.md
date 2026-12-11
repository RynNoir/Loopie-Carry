# Progres — Shalwa (Belanja & Pengiriman)

> File ini **diperbarui oleh AI agent milik Shalwa** setiap kali satu fitur selesai, lalu ikut di-commit bersama fitur tersebut.
> Hanya Shalwa (dan agent-nya) yang boleh mengubah file ini. Anggota lain boleh membaca untuk tahu file & fungsi yang sudah tersedia.
> Aturan lengkap: `AGENTS.md` dan `docs/04-Pembagian-Tim-dan-Alur-Kerja.md`.

**Status:** ⬜ Belum · 🟨 Dikerjakan · ✅ Selesai (siap PR) · 🔀 Merged

## Ringkasan Fitur
| Fitur | Judul | Butuh | Gelombang · Antrean | Status | Branch | Tanggal |
|---|---|---|---|---|---|---|
| F08 | Cek ongkir (RajaOngkir) | Gelombang 1 | Gel. 2 · #4 | ✅ Selesai (siap PR) | `feat/F08-cek-ongkir` | 2026-12-11 |
| F07 | Keranjang | F03 | Gel. 3 · #11 | ⬜ Belum | — | — |
| F09 | Checkout & pembuatan pesanan | F07, F08 | Gel. 3 · #13 | ⬜ Belum | — | — |
| F12 | Request custom & penawaran | F09, F11 | Gel. 3 · #15 | ⬜ Belum | — | — |
| F13 | Lacak pesanan (tamu) | F10, F11 | Gel. 3 · #16 | ⬜ Belum | — | — |
| F16 | Akun pelanggan & pesanan saya | F15 | Gel. 5 · #18 | ⬜ Belum | — | — |
| F18 | Tracking resi | F16 | Gel. 5 · #21 | ⬜ Belum | — | — |
| F27 | Biteship (opsional) | Tahap 2 | Gel. 6 | ⬜ Belum | — | — |

## Peta File Saya
Daftar kumulatif semua file yang dibuat/diubah Shalwa. Satu baris per file; perbarui kolom fitur jika file diubah lagi di fitur lain.

| File | Fungsi | Fitur |
|---|---|---|
| `app/Services/ShippingService.php` | Layanan cek tujuan, hitung berat aktual vs volumetrik, cek ongkir RajaOngkir Komerce, cache 6 jam, mode stub, dan fallback | F08 |
| `app/Http/Controllers/Shop/ShippingController.php` | Endpoint JSON autocomplete tujuan & cek ongkir | F08 |
| `routes/shop/shipping.php` | Route `GET /ongkir/tujuan` dan `POST /ongkir/cek` dengan rate limit | F08 |
| `config/rajaongkir.php` | Konfigurasi API RajaOngkir Komerce, timeout 10 detik, cache 6 jam, dan `RAJAONGKIR_FAKE` | F08 |
| `tests/Feature/ShippingServiceTest.php` | Test otomatis `ShippingService` dan endpoint ongkir (pakai `Http::fake()`) | F08 |

## Log Fitur
Entri terbaru di paling atas.

### F08 — Cek ongkir (RajaOngkir) · ✅ Selesai (siap PR) · 2026-12-11
**Branch:** `feat/F08-cek-ongkir`
**Ringkasan:** Sistem sekarang memiliki layanan dan endpoint API untuk mencari kecamatan/kota tujuan serta menghitung ongkos kirim otomatis lewat RajaOngkir Komerce API v1 (kurir `jne:jnt:sicepat:pos`). Berat paket otomatis memilih nilai terbesar antara berat aktual ditambah kemasan dengan berat volumetrik (`P × L × T / 6000`), dilengkapi cache 6 jam untuk respons sukses, pembatasan permintaan (rate limit), mode stub untuk pengembangan lokal, dan pesan cadangan `"Ongkir dikonfirmasi admin"` jika API bermasalah.

**File dibuat**
| File | Fungsi |
|---|---|
| `app/Services/ShippingService.php` | Mengambil ID kota asal toko dari pengaturan, menghitung berat paket aktual vs volumetrik banyak item, mencari tujuan (`searchDestination`), dan menghitung ongkir (`cost`) ke RajaOngkir Komerce dengan cache 6 jam dan fallback aman |
| `app/Http/Controllers/Shop/ShippingController.php` | Menangani request JSON `GET /ongkir/tujuan` (autocomplete) dan `POST /ongkir/cek` (validasi tujuan & item/berat di server) |
| `routes/shop/shipping.php` | Mendaftarkan route ongkir dengan throttle terpisah (`30/menit` untuk tujuan, `20/menit` untuk cek ongkir) |
| `tests/Feature/ShippingServiceTest.php` | 10 skenario test otomatis menggunakan `Http::fake()` (tanpa memanggil API asli) |

**File diubah**
| File | Perubahan | Milik |
|---|---|---|
| `config/rajaongkir.php` | Melengkapi konfigurasi `couriers`, `timeout` (10 detik), `cache_ttl` (21600 detik / 6 jam), `fake` (default `false`), dan pesan fallback | sendiri |
| `.env.example` | Menambah baris `RAJAONGKIR_FAKE=false` pada bagian F08 | bersama (bagian sendiri) |

**Route baru:** `GET /ongkir/tujuan` → `shipping.destinations` (`throttle:30,1`), `POST /ongkir/cek` → `shipping.cost` (`throttle:20,1`)
**Database:** tidak ada (memakai key `origin_destination_id` dan `packaging_weight_gram` yang sudah ada di tabel `settings`)
**Variabel .env baru:** `RAJAONGKIR_FAKE` (default `false`; `RAJAONGKIR_API_KEY` dan `RAJAONGKIR_BASE_URL` sudah ada di `.env.example`)
**Paket baru:** tidak ada

**Cara menguji**
1. Salin `.env.example` menjadi `.env`, jalankan `php artisan key:generate`, lalu isi `RAJAONGKIR_API_KEY` di `.env` lokal (atau set `RAJAONGKIR_FAKE=true` di `.env` lokal untuk uji tanpa kuota API).
2. Jalankan `php artisan test --filter=ShippingServiceTest` (seluruh 10 test harus lulus).
3. Untuk cek endpoint langsung di lokal (`php artisan serve`), panggil `GET /ongkir/tujuan?q=gambir` dan `POST /ongkir/cek` dengan `destination_id` serta `items` atau `weight_gram`.

**Checklist "Selesai jika"** (dari docs/03)
- [x] Memilih kecamatan menampilkan ≥ 2 kurir (teruji otomatis lewat `Http::fake()` dan mode stub; uji ke API asli dilakukan di lokal dengan mengisi `RAJAONGKIR_API_KEY` di `.env` serta `origin_destination_id` di `settings`)
- [x] Saat API dimatikan, fallback `"Ongkir dikonfirmasi admin"` muncul tanpa error (teruji otomatis untuk HTTP error, timeout koneksi, maupun `origin_destination_id` kosong; respons gagal tidak disimpan ke cache)

**Dampak ke anggota lain:**
- **Shalwa (F09 Checkout, F12 Request Custom):** gunakan `app(ShippingService::class)->calculateWeight($items)` untuk berat tagihan, `searchDestination($q)` untuk autocomplete tujuan, dan `cost($destinationId, $weightGram)` untuk daftar kurir.
- **Sabrina (F14 Pengaturan):** saat menyimpan `origin_destination_id` dari autocomplete `/ongkir/tujuan`, gunakan `Setting::set('origin_destination_id', $id)` agar `ShippingService::originDestinationId()` langsung membacanya.
- **Fikri / semua (tampilan checkout/alamat nanti):** tidak ada halaman UI di F08 (service & endpoint saja).

**Catatan & TODO:**
- Mode fake hanya aktif jika `RAJAONGKIR_FAKE=true` dan environment bukan `production` (`! app()->isProduction()`).
- Catatan penunjang untuk uji penuh: pada repo lokal yang belum memiliki file `.env`, test bawaan selain `ShippingServiceTest` membutuhkan `APP_KEY` dan `APP_LOCALE=id` (sesuai `.env.example`).

**Pesan commit:** `feat(F08): tambah layanan dan endpoint cek ongkir RajaOngkir Komerce`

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