# Progres — Sabrina (Pembayaran & Operasional Admin)

> File ini **diperbarui oleh AI agent milik Sabrina** setiap kali satu fitur selesai, lalu ikut di-commit bersama fitur tersebut.
> Hanya Sabrina (dan agent-nya) yang boleh mengubah file ini. Anggota lain boleh membaca untuk tahu file & fungsi yang sudah tersedia.
> Aturan lengkap: `AGENTS.md` dan `docs/04-Pembagian-Tim-dan-Alur-Kerja.md`.

**Status:** ⬜ Belum · 🟨 Dikerjakan · ✅ Selesai (siap PR) · 🔀 Merged

## Ringkasan Fitur
| Fitur | Judul | Butuh | Gelombang · Antrean | Status | Branch | Tanggal |
|---|---|---|---|---|---|---|
| F14 | Dashboard & pengaturan | Gelombang 1 | Gel. 2 · #5 | ✅ Selesai (siap PR) | `feat/F14-dashboard-pengaturan` | 2026-12-12 |
| F11 | Kelola pesanan & pengiriman | F14 | Gel. 3 · #12 | ⬜ Belum | — | — |
| F10 | Pembayaran manual & kedaluwarsa | F09, F11 | Gel. 3 · #14 | ⬜ Belum | — | — |
| F17 | Pembayaran Midtrans | F16 | Gel. 5 · #20 | ⬜ Belum | — | — |
| F23 | Laporan penjualan | Tahap 2 | Gel. 6 | ⬜ Belum | — | — |
| F24 | Voucher | F23 | Gel. 6 | ⬜ Belum | — | — |

## Peta File Saya
Daftar kumulatif semua file yang dibuat/diubah Sabrina. Satu baris per file; perbarui kolom fitur jika file diubah lagi di fitur lain.

| File | Fungsi | Fitur |
|---|---|---|
| `app/Livewire/Admin/DashboardIndex.php` | Logika Dashboard Admin: 4 kartu statistik, kuota pre-order mingguan, jumlah request custom baru, dan 8 pesanan terbaru | F14 |
| `resources/views/admin/dashboard.blade.php` | Tampilan Dashboard Admin (menggantikan halaman sementara 0.5) yang responsif untuk HP dan desktop | F14 |
| `routes/admin/dashboard.php` | Route `GET /admin` (`admin.dashboard`) menuju `DashboardIndex` (menggantikan route sementara 0.3) | F14 |
| `app/Livewire/Admin/SettingsIndex.php` | Logika halaman Pengaturan Toko: validasi, simpan semua key `settings` + flush cache, rekening dinamis, QRIS, dan cari lokasi asal RajaOngkir | F14 |
| `resources/views/admin/settings/index.blade.php` | Tampilan form Pengaturan Toko dengan bar simpan sticky | F14 |
| `routes/admin/settings.php` | Route `GET /admin/settings` (`admin.settings.index`) | F14 |
| `tests/Feature/AdminDashboardSettingsTest.php` | Feature test hak akses, akurasi statistik dashboard, penyimpanan pengaturan, cari lokasi asal, validasi, dan upload/hapus QRIS | F14 |

## Log Fitur
Entri terbaru di paling atas.

### F14 — Dashboard admin & pengaturan · ✅ Selesai (siap PR) · 2026-12-12
**Branch:** `feat/F14-dashboard-pengaturan`
**Ringkasan:** Admin sekarang melihat ringkasan usaha di `/admin` (jumlah pesanan bulan ini, pendapatan bulan ini, menunggu DP, sedang diproduksi, progres kuota pre-order mingguan, jumlah request custom baru, dan tabel pesanan terbaru). Admin juga dapat mengubah seluruh pengaturan toko di `/admin/settings`—mulai dari persentase DP, kuota pre-order, batas waktu bayar, kebijakan pembatalan, nomor WhatsApp admin, daftar rekening bank, gambar QRIS, hingga mencari dan menyimpan lokasi asal pengiriman (`origin_destination_id`) menggunakan layanan RajaOngkir dari F08.

**File dibuat**
| File | Fungsi |
|---|---|
| `app/Livewire/Admin/DashboardIndex.php` | Mengambil dan menghitung statistik pesanan bulan berjalan, pendapatan pembayaran berstatus lunas (`paid`), kuota pre-order minggu ini, jumlah request custom baru, serta 8 pesanan terbaru |
| `app/Livewire/Admin/SettingsIndex.php` | Memuat seluruh key `settings`, menangani autocomplete lokasi asal RajaOngkir (`ShippingService::searchDestination`), tambah/hapus rekening bank, unggah/hapus QRIS (`ImageUploader`), dan menyimpan perubahan lewat `Setting::set()` |
| `resources/views/admin/settings/index.blade.php` | Form Pengaturan Toko dalam 3 kartu (Aturan Pre-order & Pengiriman, Kontak & Asal Pengiriman, Rekening & QRIS) + bar simpan sticky |
| `routes/admin/settings.php` | Mendaftarkan route `/admin/settings` dengan nama `admin.settings.index` |
| `tests/Feature/AdminDashboardSettingsTest.php` | 7 test otomatis (60 assertion) untuk hak akses, dashboard, penyimpanan pengaturan, lokasi asal, validasi, dan QRIS |

**File diubah**
| File | Perubahan | Milik |
|---|---|---|
| `routes/admin/dashboard.php` | Mengubah route placeholder 0.3 menjadi `DashboardIndex::class` | Placeholder Reyhan (diserahkan untuk F14) |
| `resources/views/admin/dashboard.blade.php` | Mengganti tampilan sementara 0.5 dengan UI Dashboard Admin F14 (tetap menyertakan teks `"Panel Admin"` agar kompatibel dengan `AccessTest`) | Placeholder Reyhan (diserahkan untuk F14) |

**Route baru:** `GET /admin/settings` → `admin.settings.index` (dan pembaruan `GET /admin` → `admin.dashboard`)
**Database:** tidak ada migrasi baru (memakai key tambahan opsional `origin_destination_label` di tabel `settings` untuk menampilkan nama kecamatan/kota asal terpilih)
**Variabel .env baru:** tidak ada
**Paket baru:** tidak ada

**Cara menguji**
1. Pastikan `.env` sudah ada (`copy .env.example .env`, `php artisan key:generate`), jalankan `composer install`, `npm install`, `npm run build`, dan `php artisan migrate:fresh --seed`.
2. Jalankan `php artisan serve`, login sebagai admin (lihat `.env` `ADMIN_EMAIL` / `ADMIN_PASSWORD`), lalu buka `/admin` di lebar 360 px dan desktop.
3. Buka menu **Pengaturan** (`/admin/settings`), ubah persentase DP atau kuota pre-order, tambah/ubah rekening bank, unggah QRIS, dan cari kecamatan asal (isi `RAJAONGKIR_API_KEY` atau `RAJAONGKIR_FAKE=true` di `.env` lokal), lalu klik **Simpan Pengaturan**.
4. `php artisan test --filter=AdminDashboardSettingsTest` dan `php artisan test`.

**Checklist "Selesai jika"** (dari docs/03)
- [x] Angka dashboard cocok dengan data (teruji lewat `AdminDashboardSettingsTest`, termasuk pemisahan pesanan dibatalkan/bulan lalu, pembayaran bulan berjalan, kuota mingguan, dan request custom baru)
- [x] Mengubah pengaturan langsung memperbarui cache `setting()` (teruji lewat test untuk `dp_percent`, `weekly_preorder_quota`, batas bayar, WA, rekening, QRIS, dan `origin_destination_id`)
- [ ] Pengaruh langsung ke halaman FAQ (F04, Fikri), checkout (F09, Shalwa), dan kedaluwarsa otomatis (F10, Sabrina) — ketiga fitur tersebut belum di-merge ke `main`; cek ulang setelah fitur terkait selesai

**Dampak ke anggota lain:**
- **Fikri (F04), Shalwa (F09/F12), Velisa (F21):** seluruh pengaturan (`dp_percent`, `weekly_preorder_quota`, `dp_expiry_hours`, `remaining_expiry_days`, `free_revisions`, `packaging_weight_gram`, `cancellation_policy`, `admin_whatsapp`, `origin_address`, `origin_destination_id`) kini dapat diubah langsung dari `/admin/settings` dan langsung terbaca lewat helper `setting()`.
- **Sabrina (F10):** data rekening bank (`bank_accounts`) dan gambar QRIS (`qris_image` di disk `public`) siap dipakai di halaman pembayaran manual.
- **Shalwa (F12):** `DashboardIndex` sudah membagikan badge jumlah request custom berstatus `diajukan` lewat `View::share('adminBadges', ['admin.custom-requests.index' => ...])`, sehingga otomatis muncul di sidebar begitu route `admin.custom-requests.index` dibuat.

**Catatan & TODO:**
- Grafik penjualan 30 hari & produk terlaris (F23) serta panel Ringkasan Ulasan AI (F20) sesuai pembagian `docs/03` sengaja tidak disertakan di F14.
- Pada test lokal di komputer anggota, `composer install` dan salinan `.env` (dengan `APP_KEY`) diperlukan agar seluruh suite test berjalan.
- Tampilan sudah dibangun mengikuti breakpoint 360 px dan desktop (`npm run build` sukses), namun uji klik langsung pada browser dengan database MySQL ter-seed belum dilakukan di sesi ini karena MySQL lokal belum dikonfigurasi di `.env`.

**Pesan commit:** `feat(F14): buat dashboard admin dan halaman pengaturan toko`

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