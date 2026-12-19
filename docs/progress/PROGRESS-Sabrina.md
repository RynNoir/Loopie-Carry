# Progres — Sabrina (Pembayaran & Operasional Admin)

> File ini **diperbarui oleh AI agent milik Sabrina** setiap kali satu fitur selesai, lalu ikut di-commit bersama fitur tersebut.
> Hanya Sabrina (dan agent-nya) yang boleh mengubah file ini. Anggota lain boleh membaca untuk tahu file & fungsi yang sudah tersedia.
> Aturan lengkap: `AGENTS.md` dan `docs/04-Pembagian-Tim-dan-Alur-Kerja.md`.

**Status:** ⬜ Belum · 🟨 Dikerjakan · ✅ Selesai (siap PR) · 🔀 Merged

## Ringkasan Fitur
| Fitur | Judul | Butuh | Gelombang · Antrean | Status | Branch | Tanggal |
|---|---|---|---|---|---|---|
| F14 | Dashboard & pengaturan | Gelombang 1 | Gel. 2 · #5 | 🔀 Merged | `feat/F14-dashboard-pengaturan` | 2026-12-12 |
| F11 | Kelola pesanan & pengiriman | F14 | Gel. 3 · #12 | 🔀 Merged | `feat/F11-kelola-pesanan` | 2026-12-19 |
| F10 | Pembayaran manual & kedaluwarsa | F09, F11 | Gel. 3 · #14 | ✅ Selesai (siap PR) | `feat/F10-pembayaran-manual` | 2026-12-19 |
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
| `app/Services/AdminOrderService.php` | Logika transisi status pesanan dari panel admin (`DB::transaction` + `lockForUpdate`), upload foto hasil + hitung ulang ongkir custom, pengembalian stok/kuota saat batal, serta link update WA (method sementara `confirmManualPayment` dihapus di F10) | F11, F10 |
| `app/Livewire/Admin/OrdersIndex.php` | Logika daftar pesanan admin dengan pencarian kode/nama/HP, filter status & tipe, dan pagination | F11 |
| `app/Livewire/Admin/OrderDetail.php` | Logika detail pesanan: timeline status, item + opsi, verifikasi pembayaran via `PaymentService`, upload foto hasil, input resi, pembatalan, dan tombol WA | F11, F10 |
| `app/Livewire/Admin/ShipmentsIndex.php` | Logika halaman Pengiriman & Resi untuk pengemasan, input kurir & resi, dan penyelesaian pesanan | F11 |
| `resources/views/admin/orders/index.blade.php` | Tampilan daftar pesanan responsif (kartu di HP 360 px, tabel di desktop) | F11 |
| `resources/views/admin/orders/show.blade.php` | Tampilan detail pesanan admin beserta panel verifikasi bukti transfer, aksi status, dan timeline | F11, F10 |
| `resources/views/admin/shipments/index.blade.php` | Tampilan daftar Pengiriman & Resi dengan form cepat input resi | F11 |
| `routes/admin/orders.php` | Route `admin.orders.index`, `admin.orders.show`, dan `admin.shipments.index` | F11 |
| `tests/Feature/AdminOrderTest.php` | 14 feature test untuk F11 (disesuaikan memakai aksi verifikasi F10) | F11, F10 |
| `app/Services/PaymentService.php` | Layanan inti pembayaran manual: unggah bukti ke storage privat (`local`), terima/tolak bukti admin, dan kedaluwarsa otomatis `expireOverdue()` yang idempotent (`DB::transaction` + `lockForUpdate`) | F10 |
| `app/Jobs/ExpireUnpaidPayments.php` | Job terjadwal yang menjalankan `PaymentService::expireOverdue()` | F10 |
| `app/Livewire/Shop/ManualPayment.php` | Logika halaman `/bayar/{code}` untuk pembeli mengunggah bukti transfer dan melihat hitung mundur batas waktu | F10 |
| `resources/views/shop/payment.blade.php` | Tampilan `/bayar/{code}`: rekening/QRIS, nominal, hitung mundur, foto hasil, alasan penolakan, dan form unggah bukti (tanpa alamat/HP pembeli) | F10 |
| `routes/shop/payment.php` | Route `GET /bayar/{order:code}` → `payment.show` | F10 |
| `app/Livewire/Admin/PaymentsIndex.php` | Logika halaman verifikasi pembayaran `/admin/payments` (filter status/jenis, pratinjau bukti privat, terima & tolak dengan alasan) | F10 |
| `resources/views/admin/payments/index.blade.php` | Tampilan daftar pembayaran masuk admin dengan pratinjau bukti dan form penolakan | F10 |
| `app/Http/Controllers/Admin/PaymentProofController.php` | Controller khusus admin untuk menayangkan bukti transfer dari disk privat `local` | F10 |
| `routes/admin/payments.php` | Route `admin.payments.index` dan `admin.payments.proof` | F10 |
| `routes/console.php` | Menjadwalkan `ExpireUnpaidPayments` setiap menit (`everyMinute()`) | F10 |
| `tests/Feature/ManualPaymentTest.php` | 9 feature test F10 (privasi halaman bayar, storage privat, validasi bukti, proteksi admin, terima/tolak & unggah ulang, batas 2 menit, idempotensi stok/kuota, dan scheduler) | F10 |

## Log Fitur
Entri terbaru di paling atas.

### F10 — Pembayaran manual & kedaluwarsa · ✅ Selesai (siap PR) · 2026-12-19
**Branch:** `feat/F10-pembayaran-manual`
**Ringkasan:** Pembeli sekarang bisa membayar transfer manual di `/bayar/{code}` (melihat rekening & QRIS dari `settings`, nominal tagihan, hitung mundur batas waktu, serta mengunggah bukti transfer ke storage privat tanpa menampilkan alamat atau no. HP pembeli). Admin dapat meninjau bukti masuk di `/admin/payments` maupun langsung dari detail pesanan `/admin/orders/{order}` untuk menerima (`paid` → `dp_dibayar`/`lunas`) atau menolak dengan alasan agar pembeli bisa mengunggah ulang. Job `ExpireUnpaidPayments` berjalan otomatis lewat scheduler tiap menit untuk mengedaluwarsakan pembayaran `pending` yang lewat batas secara idempotent dan mengembalikan stok/kuota.

**File dibuat**
| File | Fungsi |
|---|---|
| `app/Services/PaymentService.php` | Mengelola `uploadProof()` (konversi WebP ke disk `local`, status `menunggu_verifikasi`), `approve()`, `reject()`, dan `expireOverdue()` secara idempotent dalam `DB::transaction` + `lockForUpdate()` |
| `app/Jobs/ExpireUnpaidPayments.php` | Queue job yang memanggil `PaymentService::expireOverdue()` |
| `app/Livewire/Shop/ManualPayment.php` | Komponen Livewire halaman pembayaran pembeli `/bayar/{order:code}` beserta validasi gambar & ukuran file (`ImageUploader::RULES`) |
| `resources/views/shop/payment.blade.php` | Tampilan `/bayar/{order:code}` responsif 360 px–desktop sesuai Design Guideline (menjaga privasi alamat & no. HP tamu) |
| `routes/shop/payment.php` | Mendaftarkan `GET /bayar/{order:code}` (`payment.show`) |
| `app/Livewire/Admin/PaymentsIndex.php` | Daftar verifikasi pembayaran admin (`/admin/payments`) dengan pencarian, filter status & jenis tagihan, pratinjau, terima, dan tolak beralasan |
| `resources/views/admin/payments/index.blade.php` | Tampilan halaman admin Pembayaran |
| `app/Http/Controllers/Admin/PaymentProofController.php` | Menayangkan file bukti transfer dari `storage/app/private` khusus admin (`auth` + `admin`) |
| `routes/admin/payments.php` | Mendaftarkan `/admin/payments` (`admin.payments.index`) dan `/admin/payments/{payment}/proof` (`admin.payments.proof`) |
| `tests/Feature/ManualPaymentTest.php` | 9 feature test (74 assertion) mencakup seluruh skenario F10 |

**File diubah**
| File | Perubahan | Milik |
|---|---|---|
| `routes/console.php` | Menambah jadwal `Schedule::job(new ExpireUnpaidPayments)->everyMinute();` tanpa mengubah baris lain | Bersama (izin Sabrina) |
| `app/Services/AdminOrderService.php` | Menghapus method sementara `confirmManualPayment()` yang dibuat di F11 | Sendiri (F11) |
| `app/Livewire/Admin/OrderDetail.php` | Mengganti `confirmManualPayment()` dengan `approvePayment()` dan `rejectPayment()` lewat `PaymentService` | Sendiri (F11) |
| `resources/views/admin/orders/show.blade.php` | Mengganti panel konfirmasi sementara F11 dengan panel verifikasi bukti transfer + pratinjau privat, terima, tolak beralasan, dan tautan ke `/admin/payments` | Sendiri (F11) |
| `tests/Feature/AdminOrderTest.php` | Menyesuaikan langkah konfirmasi pembayaran di `OrderDetail` dari `confirmManualPayment` menjadi `approvePayment` | Sendiri (F11) |

**Route baru:** `GET /bayar/{order:code}` → `payment.show`, `GET /admin/payments` → `admin.payments.index`, `GET /admin/payments/{payment}/proof` → `admin.payments.proof`
**Database:** tidak ada
**Variabel .env baru:** tidak ada
**Paket baru:** tidak ada

**Cara menguji**
1. Pastikan `.env` sudah ada, jalankan `npm run build`, lalu `php artisan test --filter=ManualPaymentTest` (9 test lulus) dan `php artisan test` (150 test lulus).
2. Buka `/bayar/{code}` dari halaman sukses checkout (atau pesanan `menunggu_dp` dari seeder), unggah foto bukti transfer, pastikan tidak bisa diakses lewat `/storage/payment-proofs/...`.
3. Login sebagai admin, buka `/admin/payments` (atau `/admin/orders/{order}`), lihat bukti, uji **Tolak** dengan alasan lalu unggah ulang di `/bayar/{code}`, lalu uji **Terima** sampai status pesanan menjadi `dp_dibayar` / `lunas`.
4. Untuk menguji kedaluwarsa otomatis 2 menit di lokal: buat tagihan dengan `expires_at` 2 menit ke depan, tunggu lewat batas waktu, lalu jalankan `php artisan schedule:run` (dan `php artisan queue:work --stop-when-empty`).

**Checklist "Selesai jika"** (dari docs/03)
- [x] Halaman bayar menampilkan rekening/QRIS dari `settings`, nominal, hitung mundur batas waktu, dan upload bukti ke storage privat (`ManualPaymentTest` 3 test lulus)
- [x] Admin dapat melihat daftar bukti masuk, menayangkan bukti privat (non-admin ditolak), menerima (`paid` → `dp_dibayar`/`lunas`), dan menolak dengan alasan hingga pembeli bisa unggah ulang (`ManualPaymentTest` 3 test lulus)
- [x] Alur DP manual berjalan sampai status berubah, dan dengan batas waktu 2 menit job `ExpireUnpaidPayments` otomatis mengedaluwarsakan pesanan serta mengembalikan stok/kuota secara idempotent termasuk saat bersinggungan dengan pembatalan F11 (`ManualPaymentTest` 3 test lulus)
- [ ] Pemeriksaan visual langsung di browser Chrome pada lebar `360 px` dan desktop belum dijalankan di sesi ini (`npm run build` sukses; disarankan cek klik cepat via `php artisan serve` sebelum merge PR)

**Dampak ke anggota lain:**
- **Shalwa (F09 Checkout, F12 Custom, F13 Lacak):** route `payment.show` (`/bayar/{order:code}`) kini aktif sehingga tombol *"Unggah Bukti Pembayaran"* di `checkout-success.blade.php` (F09) otomatis berfungsi dan siap ditautkan dari halaman `/lacak` (F13) untuk bayar DP maupun pelunasan.
- **Sabrina (F17 Midtrans):** `admin.payments.index` dan `PaymentService` sudah tersedia untuk nantinya menampilkan transaksi Midtrans bersama verifikasi manual di halaman Pembayaran.
- **Reyhan (F15 Deploy):** pastikan cron server menjalankan `php artisan schedule:run` tiap menit dan queue worker aktif agar `ExpireUnpaidPayments` berjalan otomatis.

**Catatan & TODO:**
- **Frekuensi scheduler di `routes/console.php`:** `docs/03` §F10 menyebut "tiap 15 menit" (sementara `docs/04` tidak menentukan frekuensi dan `docs/01` §7 menetapkan batas default DP 24 jam serta pelunasan 3 hari). Dipilih `everyMinute()` karena kriteria "Selesai jika" di `docs/03` §F10 menguji batas waktu **2 menit**, sehingga jadwal per menit mencegah keterlambatan eksekusi hingga 15 menit sambil tetap ringan dan idempotent.
- **Privasi halaman `/bayar/{code}`:** alamat lengkap, no. HP, dan email tamu tidak ditampilkan di halaman ini karena route memakai kode pesanan tanpa `signed` URL agar mudah diakses pembeli.

**Pesan commit:** `feat(F10): pembayaran manual pembeli, verifikasi bukti privat, dan kedaluwarsa otomatis`

### F11 — Admin: kelola pesanan & pengiriman · ✅ Selesai (siap PR) · 2026-12-19
**Branch:** `feat/F11-kelola-pesanan`
**Ringkasan:** Admin sekarang bisa mengelola seluruh pesanan di `/admin/orders`, melihat detail lengkap di `/admin/orders/{order}` (data pembeli, alamat, item + opsi, riwayat pembayaran, dan timeline status), serta memproses pengiriman & input resi di `/admin/shipments`. Semua perubahan status dijaga oleh state machine `OrderStatus`, disertai pengembalian stok (ready) dan kuota mingguan (pre-order) saat dibatalkan, hitung ulang ongkir berat aktual untuk pesanan custom, unggah foto hasil yang otomatis membuat tagihan pelunasan, serta tombol **"Kirim Update via WA"** di setiap perubahan status.

**File dibuat**
| File | Fungsi |
|---|---|
| `app/Services/AdminOrderService.php` | Mengelola transisi status aman (`lockForUpdate()`), konfirmasi pembayaran manual sementara sebelum F10, mulai produksi, upload foto hasil + hitung ulang ongkir `custom` via `ShippingService` + buat payment `remaining`, kemas, kirim + resi, selesai, batal (+ kembali stok/kuota), dan generator URL WhatsApp ke pembeli |
| `app/Livewire/Admin/OrdersIndex.php` | Halaman daftar semua pesanan dengan pencarian kode/nama/HP, filter status & tipe produk, dan pagination |
| `app/Livewire/Admin/OrderDetail.php` | Halaman detail pesanan dengan tombol aksi sesuai status yang diizinkan |
| `app/Livewire/Admin/ShipmentsIndex.php` | Halaman Pengiriman & Resi (`admin.shipments.index`) untuk tahap `lunas`, `dikemas`, `dikirim`, dan `selesai` |
| `resources/views/admin/orders/index.blade.php` | Tampilan daftar pesanan responsif untuk layar 360 px hingga desktop |
| `resources/views/admin/orders/show.blade.php` | Tampilan detail pesanan (2 kolom desktop, timeline status, foto hasil, riwayat pembayaran, aksi status, salin resi, tombol WA) |
| `resources/views/admin/shipments/index.blade.php` | Tampilan Pengiriman & Resi dengan form cepat input kurir & nomor resi |
| `routes/admin/orders.php` | Mendaftarkan `/admin/orders` (`admin.orders.index`), `/admin/orders/{order}` (`admin.orders.show`), dan `/admin/shipments` (`admin.shipments.index`) |
| `tests/Feature/AdminOrderTest.php` | 14 test otomatis (97 assertion) mencakup seluruh skenario F11 |

**File diubah**
| File | Perubahan | Milik |
|---|---|---|
| _(tidak ada file anggota lain yang diubah; hanya memperbarui file progres ini)_ | | |

**Route baru:** `GET /admin/orders` → `admin.orders.index`, `GET /admin/orders/{order}` → `admin.orders.show`, `GET /admin/shipments` → `admin.shipments.index`
**Database:** tidak ada
**Variabel .env baru:** tidak ada
**Paket baru:** tidak ada

**Cara menguji**
1. Pastikan `.env` sudah ada, jalankan `npm run build`, dan `php artisan migrate:fresh --seed` (menggunakan data contoh dari `OrderSeeder`).
2. Jalankan `php artisan test --filter=AdminOrderTest` (14 test lulus) dan `php artisan test` (141 test lulus).
3. Login sebagai admin lalu buka `/admin/orders` dan `/admin/shipments` pada lebar 360 px dan desktop; bawa satu pesanan `menunggu_dp` sampai `selesai` dan coba batalkan satu pesanan pre-order untuk mengecek kuota di `/admin`.

**Checklist "Selesai jika"** (dari docs/03)
- [x] Satu pesanan pre-order bisa dibawa dari `menunggu_dp` sampai `selesai` hanya lewat panel admin (`AdminOrderTest::test_alur_lengkap_pesanan_preorder_dari_menunggu_dp_sampai_selesai_lewat_panel_admin` lulus)
- [x] Transisi tidak valid ditolak (`AdminOrderTest::test_transisi_status_tidak_valid_ditolak_di_service_dan_livewire` lulus untuk 5 skenario)
- [x] Pembatalan pesanan `ready` mengembalikan stok dan pembatalan pesanan `preorder` mengembalikan kuota mingguan (`AdminOrderTest` lulus bersama `OrderService` & `DashboardIndex`)
- [ ] Pemeriksaan visual langsung di Chrome (360 px dan desktop) gagal dijalankan otomatis karena remote debugging Chrome tidak aktif; disarankan cek klik cepat lewat `php artisan serve` sebelum merge PR

**Dampak ke anggota lain:**
- **Sabrina (F10 Pembayaran manual):** aksi sementara `confirmManualPayment` pada `AdminOrderService`, `OrderDetail`, dan `show.blade.php` bertanda komentar `"Sementara untuk F11 sebelum F10 (verifikasi pembayaran manual) selesai; diganti di F10"` siap digantikan oleh alur verifikasi bukti transfer F10.
- **Shalwa (F12 Request custom & F13 Lacak pesanan):** `DashboardIndex` (tautan "Lihat Semua Pesanan") dan menu sidebar `Pesanan` serta `Pengiriman & Resi` di `config/admin-menu.php` kini otomatis tampil tanpa mengubah `config/admin-menu.php`. Pesan WA di F11 mengarah ke `route('tracking')` jika tersedia (atau `/lacak?kode=...`).

**Catatan & TODO:**
- Aksi `confirmManualPayment` di `AdminOrderService` dan `OrderDetail` dibuat seminimal mungkin hanya sebagai jembatan sementara agar siklus penuh pre-order dapat dijalankan di F11 sebelum F10 selesai; akan dirapikan/diganti di F10.
- `config/admin-menu.php` tidak diubah karena kedua route (`admin.orders.index` dan `admin.shipments.index`) sudah terdaftar di dalamnya sejak 0.5.
- Pembatalan pesanan pre-order otomatis mengembalikan slot kuota mingguan karena `OrderService` (F09) dan `DashboardIndex` (F14) menghitung kuota dengan mengecualikan status `dibatalkan` dan `kedaluwarsa`. (Catatan kecil: `DashboardIndex` saat ini menghitung tipe `preorder`, sedangkan `OrderService` menghitung `preorder` + `custom`; hal ini di luar lingkup F11 dan dapat diselaraskan di perbaikan terpisah bila diperlukan.)

**Pesan commit:** `feat(F11): kelola pesanan, foto hasil, resi pengiriman, dan pembatalan`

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