# Progres — Shalwa (Belanja & Pengiriman)

> File ini **diperbarui oleh AI agent milik Shalwa** setiap kali satu fitur selesai, lalu ikut di-commit bersama fitur tersebut.
> Hanya Shalwa (dan agent-nya) yang boleh mengubah file ini. Anggota lain boleh membaca untuk tahu file & fungsi yang sudah tersedia.
> Aturan lengkap: `AGENTS.md` dan `docs/04-Pembagian-Tim-dan-Alur-Kerja.md`.

**Status:** ⬜ Belum · 🟨 Dikerjakan · ✅ Selesai (siap PR) · 🔀 Merged

## Ringkasan Fitur
| Fitur | Judul | Butuh | Gelombang · Antrean | Status | Branch | Tanggal |
|---|---|---|---|---|---|---|
| F08 | Cek ongkir (RajaOngkir) | Gelombang 1 | Gel. 2 · #4 | 🔀 Merged | `feat/F08-cek-ongkir` | 2026-12-11 |
| F07 | Keranjang | F03 | Gel. 3 · #11 | 🔀 Merged | `feat/F07-keranjang` | 2026-12-15 |
| F09 | Checkout & pembuatan pesanan | F07, F08 | Gel. 3 · #13 | 🔀 Merged | `feat/F09-checkout-dan-pembuatan-pesanan` | 2026-12-15 |
| F12 | Request custom & penawaran | F09, F11 | Gel. 3 · #15 | 🔀 Merged | `feat/F12-request-custom-dan-penawaran` | 2026-12-19 |
| F13 | Lacak pesanan (tamu) | F10, F11 | Gel. 3 · #16 | 🔀 Merged | `feat/F13-lacak-pesanan-tamu` | 2026-12-19 |
| F16 | Akun pelanggan & pesanan saya | F15 | Gel. 5 · #18 | ✅ Selesai (siap PR) | `feat/F16-akun-pelanggan-dan-pesanan` | 2026-12-31 |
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
| `app/Services/CartService.php` | Pengelola keranjang session & persisten akun `user_carts` (kunci unik produk+opsi, validasi stok, gabung keranjang tamu saat login, hitung ulang harga/DP via `PricingService`, deteksi & pisah tipe checkout) | F07, F16 |
| `app/Livewire/Shop/Cart.php` | Komponen Livewire `/keranjang` (ubah qty, hapus item, aksi "Checkout yang ini dulu") | F07 |
| `resources/views/shop/cart.blade.php` | Tampilan halaman keranjang (info DP, peringatan campur Ready & Pre-order, ringkasan kanan sticky, bar mobile, empty state) | F07 |
| `resources/views/shop/partials/cart-item-card.blade.php` | Kartu item keranjang dengan stepper qty dan tombol hapus | F07 |
| `resources/views/shop/cart-badge.blade.php` | Badge jumlah item keranjang di header (otomatis ter-update lewat event `cart-updated`) | F07 |
| `routes/shop/cart.php` | Route `GET /keranjang` → `cart` | F07 |
| `app/Livewire/Shop/ProductOptionPicker.php` | Menyambungkan `addToCart()` ke `CartService::add()` dan event `cart-updated` (commit terpisah, milik Fikri) | F07 |
| `tests/Feature/CartTest.php` | 7 skenario test otomatis keranjang belanja (disesuaikan untuk redirect checkout di F09) | F07, F09 |
| `app/Services/OrderService.php` | Pembuatan pesanan dalam `DB::transaction` dengan `lockForUpdate()`, retry kode unik, hitung ulang server, kuota mingguan, pembersihan keranjang, dan pembuatan order custom (F12) | F09, F12 |
| `app/Livewire/Shop/Checkout.php` | Komponen Livewire `/checkout` (alamat tersimpan + opsi alamat baru, autocomplete RajaOngkir, pilih kurir, persetujuan kebijakan pre-order, submit pesanan) | F09, F16 |
| `resources/views/shop/checkout.blade.php` | Tampilan `/checkout` dengan stepper, pemilih alamat tersimpan, kartu alamat/kurir/bayar, ringkasan sticky desktop & bar mobile | F09, F16 |
| `app/Http/Controllers/Shop/CheckoutSuccessController.php` | Halaman konfirmasi & instruksi pembayaran manual `/checkout/sukses/{code}` (signed URL) | F09 |
| `resources/views/shop/checkout-success.blade.php` | Tampilan kode pesanan, nominal bayar sekarang, batas waktu, rekening/QRIS | F09 |
| `routes/shop/checkout.php` | Route `GET /checkout` (`checkout`) dan `GET /checkout/sukses/{order:code}` (`checkout.success`) | F09 |
| `tests/Feature/CheckoutTest.php` | 7 skenario feature test checkout, kuota, race stok, tipe campur, dan fallback ongkir | F09 |
| `app/Services/CustomRequestService.php` | Layanan ajukan request custom (maks 3 foto WebP), transisi status, kirim penawaran/tolak admin, signed URL, dan link WA pembeli | F12 |
| `app/Livewire/Shop/CustomRequestForm.php` | Komponen Livewire `/custom` (form request custom + daftar "Request Custom Saya" dari sesi/akun) | F12 |
| `resources/views/shop/custom.blade.php` | Tampilan `/custom` sesuai Design Guideline (`4._pesan_custom.png`) | F12 |
| `app/Livewire/Shop/CustomRequestOffer.php` | Komponen Livewire `/custom/penawaran/{customRequest}` (detail penawaran, alamat tersimpan, & checkout khusus custom) | F12, F16 |
| `resources/views/shop/custom-offer.blade.php` | Tampilan detail & penawaran custom, pemilih alamat tersimpan, tombol Tanya Admin, Batalkan, dan form Setujui & Bayar DP | F12, F16 |
| `resources/views/shop/partials/custom-progress.blade.php` | Indikator progress 3 langkah request custom | F12 |
| `app/Livewire/Admin/CustomRequestsIndex.php` | Daftar request custom admin dengan pencarian dan filter status | F12 |
| `resources/views/admin/custom-requests/index.blade.php` | Tampilan daftar request custom admin (kartu mobile & tabel desktop) | F12 |
| `app/Livewire/Admin/CustomRequestDetail.php` | Detail request custom admin (tandai ditinjau, kirim penawaran harga & berat, tolak, batal, tombol WA) | F12 |
| `resources/views/admin/custom-requests/show.blade.php` | Tampilan detail request custom admin & form penawaran | F12 |
| `routes/shop/custom.php` | Route `GET /custom` (`custom`) dan `GET /custom/penawaran/{customRequest}` (`custom.offer`, `signed`) | F12 |
| `routes/admin/custom-requests.php` | Route `admin.custom-requests.index` dan `admin.custom-requests.show` | F12 |
| `tests/Feature/CustomRequestTest.php` | 5 skenario feature test request custom, upload maks 3 foto, admin penawaran, signed URL, checkout custom, kuota, dan penolakan | F12 |
| `app/Services/OrderTrackingService.php` | Pencarian pesanan `kode + HP` (normalisasi kanonik `62...`, rate limit 10x/menit per IP), pemetaan timeline seluruh status, validasi tombol bayar selaras F10, dan sanitasi data tampil | F13 |
| `app/Livewire/Shop/OrderTracking.php` | Komponen Livewire `/lacak` dengan form verifikasi kode & nomor HP serta pengisian opsional `?kode=` tanpa membocorkan detail | F13 |
| `resources/views/shop/tracking.blade.php` | Tampilan `/lacak`: timeline status vertikal, foto hasil publik, kartu pembayaran + tombol bayar, kurir & resi (+ salin), dan item pesanan | F13 |
| `routes/shop/tracking.php` | Route `GET /lacak` → `tracking` | F13 |
| `tests/Feature/OrderTrackingTest.php` | 6 skenario feature test pelacakan tamu, normalisasi HP, proteksi kebocoran data, rate limit per IP, konsistensi tombol bayar F10, dan timeline semua status | F13 |
| `database/migrations/2026_12_31_000000_create_user_carts_table.php` | Migrasi baru tabel `user_carts` untuk menyimpan isi keranjang akun pelanggan secara persisten | F16 |
| `app/Listeners/MergeGuestCartOnLogin.php` | Listener otomatis saat event `Login` untuk menggabungkan keranjang session tamu ke keranjang akun pelanggan | F16 |
| `app/Services/AddressService.php` | Layanan CRUD buku alamat pelanggan dan pengelolaan alamat utama tunggal dalam transaksi database | F16 |
| `app/Livewire/Shop/Concerns/HandlesSavedAddresses.php` | Trait bersama komponen checkout reguler & custom untuk mengisi otomatis alamat utama, memilih alamat tersimpan, atau menyimpan alamat baru | F16 |
| `resources/views/shop/partials/saved-addresses.blade.php` | Partial kartu pemilih alamat tersimpan & checkbox simpan alamat baru pada checkout | F16 |
| `app/Livewire/Shop/Account/Profile.php` | Komponen Livewire `/akun` untuk edit nama, email, nomor HP, dan ganti kata sandi pelanggan | F16 |
| `app/Livewire/Shop/Account/AddressBook.php` | Komponen Livewire `/akun/alamat` untuk daftar, tambah/ubah, hapus, jadikan utama, dan autocomplete kecamatan RajaOngkir | F16 |
| `app/Livewire/Shop/Account/OrdersIndex.php` | Komponen Livewire `/akun/pesanan` untuk riwayat pesanan milik pelanggan beserta filter status & pencarian | F16 |
| `app/Livewire/Shop/Account/OrderDetail.php` | Komponen Livewire `/akun/pesanan/{order:code}` untuk detail pesanan, timeline status, foto hasil, dan tombol bayar/pelunasan | F16 |
| `app/Livewire/Shop/Account/CustomRequestsIndex.php` | Komponen Livewire `/akun/custom` untuk daftar request custom milik pelanggan dengan tautan penawaran & buat request baru | F16 |
| `resources/views/shop/account/profile.blade.php` | Tampilan `/akun` (ringkasan akun, edit profil, & form ganti sandi) | F16 |
| `resources/views/shop/account/addresses.blade.php` | Tampilan `/akun/alamat` (daftar kartu alamat + form tambah/edit alamat & autocomplete kecamatan) | F16 |
| `resources/views/shop/account/orders.blade.php` | Tampilan `/akun/pesanan` (filter status, kartu pesanan, info nominal bayar, dan aksi detail/bayar) | F16 |
| `resources/views/shop/account/order-detail.blade.php` | Tampilan `/akun/pesanan/{code}` (timeline, foto hasil, kartu pembayaran + tombol bayar, pengiriman & item) | F16 |
| `resources/views/shop/account/custom-requests.blade.php` | Tampilan `/akun/custom` (daftar request custom, estimasi/catatan penawaran, dan tautan penawaran) | F16 |
| `resources/views/shop/account/partials/nav.blade.php` | Header dan tab navigasi area akun pelanggan (mobile horizontal scroll & desktop sidebar/tabs) | F16 |
| `routes/shop/account.php` | Route area akun `/akun`, `/akun/alamat`, `/akun/pesanan`, `/akun/pesanan/{order:code}`, `/akun/custom` (middleware `auth`) | F16 |
| `tests/Feature/AccountTest.php` | 5 skenario feature test proteksi auth, edit profil/sandi, buku alamat + isolasi user, gabung keranjang saat login, checkout alamat tersimpan, serta Pesanan Saya & Request Custom Saya | F16 |

## Log Fitur
Entri terbaru di paling atas.

### F16 — Akun pelanggan & pesanan saya · ✅ Selesai (siap PR) · 2026-12-31
**Branch:** `feat/F16-akun-pelanggan-dan-pesanan`
**Ringkasan:** Pelanggan kini dapat masuk ke halaman akun untuk mengubah profil dan kata sandi, mengelola buku alamat lengkap dengan autocomplete tujuan RajaOngkir, melihat daftar serta detail pesanan beserta timeline dan tombol bayar/pelunasan, dan memantau request custom miliknya. Isi keranjang session saat masih tamu otomatis digabungkan ke keranjang akun ketika login, sementara halaman checkout reguler dan checkout penawaran custom otomatis mengisi alamat utama dan mengizinkan ganti atau simpan alamat baru.

**File dibuat**
| File | Fungsi |
|---|---|
| `database/migrations/2026_12_31_000000_create_user_carts_table.php` | Migrasi baru tabel `user_carts` untuk menyimpan keranjang akun pelanggan |
| `app/Listeners/MergeGuestCartOnLogin.php` | Listener otomatis event `Login` untuk menggabungkan keranjang tamu ke keranjang akun |
| `app/Services/AddressService.php` | Layanan CRUD buku alamat dan jaminan satu alamat utama per pengguna |
| `app/Livewire/Shop/Concerns/HandlesSavedAddresses.php` | Trait pemilih alamat tersimpan & opsi simpan alamat baru untuk komponen checkout |
| `resources/views/shop/partials/saved-addresses.blade.php` | Partial kartu pilihan alamat tersimpan & checkbox simpan alamat di checkout |
| `app/Livewire/Shop/Account/Profile.php` | Komponen Livewire `/akun` (edit profil & ganti kata sandi) |
| `app/Livewire/Shop/Account/AddressBook.php` | Komponen Livewire `/akun/alamat` (CRUD alamat & autocomplete tujuan) |
| `app/Livewire/Shop/Account/OrdersIndex.php` | Komponen Livewire `/akun/pesanan` (daftar riwayat pesanan pelanggan) |
| `app/Livewire/Shop/Account/OrderDetail.php` | Komponen Livewire `/akun/pesanan/{order:code}` (detail, timeline, & tombol bayar) |
| `app/Livewire/Shop/Account/CustomRequestsIndex.php` | Komponen Livewire `/akun/custom` (daftar request custom pelanggan) |
| `resources/views/shop/account/profile.blade.php` | Tampilan profil & ubah sandi pelanggan |
| `resources/views/shop/account/addresses.blade.php` | Tampilan buku alamat pelanggan |
| `resources/views/shop/account/orders.blade.php` | Tampilan daftar Pesanan Saya |
| `resources/views/shop/account/order-detail.blade.php` | Tampilan detail Pesanan Saya + timeline & tombol bayar |
| `resources/views/shop/account/custom-requests.blade.php` | Tampilan daftar Request Custom Saya |
| `resources/views/shop/account/partials/nav.blade.php` | Navigasi tab area akun pelanggan |
| `routes/shop/account.php` | Route akun pelanggan dengan middleware `auth` |
| `tests/Feature/AccountTest.php` | 5 skenario feature test lengkap fitur F16 |

**File diubah**
| File | Perubahan | Milik |
|---|---|---|
| `app/Services/CartService.php` | Persistensi keranjang ke `user_carts` saat login dan `mergeGuestCartIntoUser()` dengan pembatasan stok | Shalwa |
| `app/Livewire/Shop/Checkout.php` | Prefill alamat utama, pemilih alamat tersimpan, dan simpan alamat baru setelah checkout | Shalwa |
| `resources/views/shop/checkout.blade.php` | Menyisipkan partial pilihan alamat tersimpan pada formulir alamat checkout | Shalwa |
| `app/Livewire/Shop/CustomRequestOffer.php` | Prefill alamat utama, pemilih alamat tersimpan, dan simpan alamat baru pada checkout penawaran custom | Shalwa |
| `resources/views/shop/custom-offer.blade.php` | Menyisipkan partial pilihan alamat tersimpan pada checkout penawaran custom | Shalwa |

**Route baru:**
- `GET /akun` → `account` (`auth`)
- `GET /akun/alamat` → `account.addresses` (`auth`)
- `GET /akun/pesanan` → `account.orders` (`auth`)
- `GET /akun/pesanan/{order:code}` → `account.orders.show` (`auth`)
- `GET /akun/custom` → `account.custom-requests` (`auth`)
**Database:** Migrasi baru `database/migrations/2026_12_31_000000_create_user_carts_table.php` (tabel `user_carts`). Jalankan `php artisan migrate`.
**Variabel .env baru:** tidak ada
**Paket baru:** tidak ada

**Cara menguji**
1. Jalankan `php artisan migrate` lalu masuk/daftar sebagai pelanggan (mis. `POST /login` atau halaman `/masuk`/`/daftar`).
2. Tambahkan produk ke keranjang saat belum login, lalu login dan pastikan isi keranjang ikut tergabung di `/keranjang`.
3. Buka `/akun` (ubah profil & sandi), `/akun/alamat` (tambah/edit/jadikan utama/hapus alamat dengan autocomplete kecamatan), `/akun/pesanan`, `/akun/pesanan/{kode}` (cek timeline & tombol bayar ke halaman pembayaran F10), dan `/akun/custom`.
4. Buka `/checkout` dan `/custom/penawaran/{id}` saat sudah login dan memiliki alamat tersimpan: pastikan alamat utama terisi otomatis dan ongkir langsung dihitung.
5. `php artisan test --filter=AccountTest` (dan `php artisan test`).

**Checklist "Selesai jika"** (dari docs/03)
- [x] Register/login pelanggan tersedia (Fortify `/daftar` & `/masuk`) dan halaman akun `/akun` terlindungi middleware `auth`
- [x] Profil & sandi dapat diperbarui serta buku alamat (CRUD + alamat utama + autocomplete tujuan RajaOngkir) terisolasi per pelanggan
- [x] Keranjang session tamu digabung otomatis ke keranjang akun saat login (`MergeGuestCartOnLogin` + `CartService`)
- [x] Checkout reguler & custom memakai alamat tersimpan (otomatis mengisi alamat utama, bisa ganti alamat, dan opsi simpan alamat baru)
- [x] Halaman Pesanan Saya (`/akun/pesanan` & `/akun/pesanan/{code}`) menampilkan riwayat, detail, timeline, foto hasil, dan tombol bayar/pelunasan serta Request Custom Saya (`/akun/custom`) menampilkan daftar request milik pelanggan

**Dampak ke anggota lain:**
- **Sabrina (F17 Midtrans):** tombol bayar/pelunasan di `OrderDetail` mengarah ke route `payment.show` dan `Account` / `OrderDetail` siap dipakai setelah F16 di-merge.
- **Shalwa (F18 Tracking resi):** `OrderDetail` menampilkan kurir & nomor resi pesanan sehingga F18 dapat menambahkan pelacakan resi pada tampilan detail pesanan pelanggan.
- **Semua penguji lokal:** perlu menjalankan `php artisan migrate` karena ada tabel baru `user_carts`.

**Catatan & TODO:**
- Fitur `F15` (Uji & deploy MVP, Gelombang 4) belum di-merge ke `main`, namun atas arahan pemilik tugas (`Shalwa`), `F16` dikerjakan lebih dulu dan seluruh 166 feature/unit test berjalan lulus.
- `app/Models/User.php` dan file Fortify milik Reyhan tidak diubah sama sekali; relasi ke `user_carts` dikelola lewat `DB::table('user_carts')` di `CartService`, dan penggabungan keranjang didengarkan otomatis oleh `MergeGuestCartOnLogin`.

**Pesan commit:** `feat(F16): tambah akun pelanggan, buku alamat, gabung keranjang login, dan pesanan saya`

### F13 — Lacak pesanan (tamu) · ✅ Selesai (siap PR) · 2026-12-19
**Branch:** `feat/F13-lacak-pesanan-tamu`
**Ringkasan:** Pembeli tamu sekarang bisa memantau status pesanan mereka di `/lacak` menggunakan kode pesanan dan nomor HP yang dinormalisasi ke bentuk kanonik `62...` (mendukung `08`, `+62`, spasi, dan tanda hubung) dengan batas pencarian 10 kali per menit per IP. Jika cocok, halaman menampilkan timeline status lengkap, foto hasil rajutan (jika ada di disk publik), rincian tagihan & tombol bayar langsung ke `/bayar/{kode}` saat menunggu DP atau pelunasan, kurir & nomor resi dengan tombol salin, serta item pesanan tanpa memunculkan alamat lengkap maupun data pribadi lain.

**File dibuat**
| File | Fungsi |
|---|---|
| `app/Services/OrderTrackingService.php` | Pencarian tepat `kode + HP` tanpa `LIKE`, normalisasi nomor HP ke `62...`, `RateLimiter` per IP (gagal & berhasil sama-sama dihitung), peta `status → timeline` untuk `Ready` maupun `Pre-order`/`Custom`, aturan tombol bayar konsisten dengan F10, dan penjagaan URL foto hasil publik |
| `app/Livewire/Shop/OrderTracking.php` | Mengelola form pencarian `/lacak`, pengisian awal `?kode=` tanpa merender detail, pesan error identik untuk kode tidak ada maupun HP salah, serta verifikasi ulang pesanan terpilih |
| `resources/views/shop/tracking.blade.php` | Tampilan `/lacak` mengikuti Design Guideline (§7.7 Timeline, §7.11): form, timeline vertikal, foto hasil, kartu pembayaran, kurir & resi + tombol salin, dan rincian item tanpa PII |
| `routes/shop/tracking.php` | Mendaftarkan `GET /lacak` dengan nama route `tracking` (mengaktifkan menu bawah `Pesanan`, menu footer, dan tautan `/lacak` dari pesan WA F11) |
| `tests/Feature/OrderTrackingTest.php` | 6 test otomatis: `?kode=` tidak membocorkan detail, lacak & bayar pelunasan, normalisasi `+62`/`08`/spasi/tanda hubung & tolak substring, tamu B ditolak pada pesanan tamu A dengan pesan identik, rate limit 10x/menit per IP, serta konsistensi tombol bayar F10 & timeline semua status |

**File diubah:** tidak ada (hanya file progres ini)

**Route baru:** `GET /lacak` → `tracking`
**Database:** tidak ada
**Variabel .env baru:** tidak ada
**Paket baru:** tidak ada

**Cara menguji**
1. Jalankan `npm run build` dan `php artisan test --filter=OrderTrackingTest` serta `php artisan test` (161 test lulus).
2. Jalankan `php artisan serve`, buka `/lacak`, masukkan salah satu kode pesanan contoh dari `OrderSeeder` beserta nomor HP-nya (mis. dengan format `08...`, `+62...`, atau tanda hubung).
3. Pastikan timeline, foto hasil (jika sudah diunggah), kartu pembayaran, tombol bayar pelunasan (bila berstatus `menunggu_dp`/`menunggu_pelunasan`/`menunggu_pembayaran`), dan tombol salin resi berjalan rapi di lebar `360 px` dan desktop.

**Checklist "Selesai jika"** (dari docs/03)
- [x] Tamu bisa melihat status dan membayar pelunasan dari `/lacak` (`OrderTrackingTest` lulus dengan tautan langsung ke `route('payment.show', $order->code)`)
- [x] Kombinasi kode + HP salah tidak membocorkan data (`OrderTrackingTest` lulus: pesan error identik, `?kode=` saja tidak merender detail, tamu B ditolak, alamat/email/bukti privat tidak ditampilkan, rate limit 10x/menit per IP aktif)
- [ ] Pemeriksaan visual langsung di browser pada lebar `360 px` dan desktop disarankan dicek cepat lewat `php artisan serve` sebelum merge PR (`npm run build` sudah diverifikasi sukses)

**Dampak ke anggota lain:**
- **Sabrina (F11):** tautan lacak di `AdminOrderService::whatsappUpdateMessage()` (`route('tracking', ['kode' => $order->code])`) kini otomatis aktif dan langsung mengisi kolom kode saat dibuka tamu.
- **Sabrina (F10):** tombol bayar di `/lacak` langsung mengarah ke `route('payment.show', $order->code)` mengikuti aturan status bayar F10.
- **Shalwa (F18 Tracking resi):** di Tahap 2, riwayat tracking resi API RajaOngkir dapat disisipkan ke kartu Pengiriman di `OrderTrackingService` / `tracking.blade.php`.

**Catatan & TODO:**
- Alamat lengkap, email, nama/no HP tamu, dan path berkas bukti transfer privat sengaja tidak ditampilkan di halaman publik `/lacak` demi privasi.

**Pesan commit:** `feat(F13): tambah halaman lacak pesanan tamu dengan verifikasi kode dan nomor HP`
Entri terbaru di paling atas.

### F12 — Request custom & penawaran · ✅ Selesai (siap PR) · 2026-12-19
**Branch:** `feat/F12-request-custom-dan-penawaran`
**Ringkasan:** Pembeli sekarang bisa mengajukan pesanan custom lewat `/custom` (kategori, deskripsi, warna, ukuran, tanggal butuh, no. WA, persetujuan kebijakan, dan upload maksimal 3 gambar referensi). Admin mengelola pengajuan di `/admin/custom-requests` untuk meninjau, menolak, atau mengirim penawaran harga & estimasi berat beserta tombol WhatsApp berisi tautan unik bertanda tangan (`URL::signedRoute`), lalu pembeli membuka link penawaran tersebut untuk menyetujui dan menyelesaikan checkout custom menjadi `Order` bertipe `custom` dengan status `menunggu_dp`.

**File dibuat**
| File | Fungsi |
|---|---|
| `app/Services/CustomRequestService.php` | Mengelola pengajuan request (upload maks 3 foto WebP lewat `ImageUploader`), transisi status `CustomRequestStatus`, penyimpanan penawaran/penolakan admin, signed URL penawaran, dan tautan WhatsApp ke pembeli |
| `app/Livewire/Shop/CustomRequestForm.php` | Komponen form `/custom` dan daftar "Request Custom Saya" |
| `resources/views/shop/custom.blade.php` | Tampilan halaman `/custom` mengikuti Design Guideline & referensi `4._pesan_custom.png` |
| `app/Livewire/Shop/CustomRequestOffer.php` | Komponen halaman penawaran bertanda tangan (`/custom/penawaran/{customRequest}`) beserta checkout khusus custom |
| `resources/views/shop/custom-offer.blade.php` | Tampilan detail & penawaran custom, tombol Tanya Admin, Batalkan, dan form Setujui & Bayar DP |
| `resources/views/shop/partials/custom-progress.blade.php` | Partial indikator progress 3 langkah request custom |
| `app/Livewire/Admin/CustomRequestsIndex.php` | Daftar request custom admin dengan pencarian dan filter status |
| `resources/views/admin/custom-requests/index.blade.php` | Tampilan daftar request custom admin responsif (mobile & desktop) |
| `app/Livewire/Admin/CustomRequestDetail.php` | Detail request custom admin untuk tandai ditinjau, kirim penawaran harga & berat, tolak, dan batalkan |
| `resources/views/admin/custom-requests/show.blade.php` | Tampilan detail request custom admin & form penawaran |
| `routes/shop/custom.php` | Route `GET /custom` (`custom`) dan `GET /custom/penawaran/{customRequest}` (`custom.offer`, `signed`) |
| `routes/admin/custom-requests.php` | Route `admin.custom-requests.index` dan `admin.custom-requests.show` |
| `tests/Feature/CustomRequestTest.php` | 5 test otomatis alur pengajuan hingga penawaran disetujui menjadi order `menunggu_dp`, validasi foto, signed URL, kuota, dan penolakan |

**File diubah**
| File | Perubahan | Milik |
|---|---|---|
| `app/Services/OrderService.php` | Mengekstrak helper bersama transaksi order dan menambah `createFromCustomRequest()` dengan `lockForUpdate()` pada `CustomRequest` serta kuota mingguan | sendiri |

**Route baru:** `GET /custom` → `custom`, `GET /custom/penawaran/{customRequest}` → `custom.offer` (`signed`), `GET /admin/custom-requests` → `admin.custom-requests.index`, `GET /admin/custom-requests/{customRequest}` → `admin.custom-requests.show`
**Database:** tidak ada migrasi baru
**Variabel .env baru:** tidak ada
**Paket baru:** tidak ada

**Cara menguji**
1. Jalankan `npm run build` dan `php artisan test --filter=CustomRequestTest` serta `php artisan test` (155 test lulus).
2. Buka `/custom` di `php artisan serve`, ajukan request custom beserta foto inspirasi, lalu buka link penawaran atau login sebagai admin di `/admin/custom-requests`.
3. Sebagai admin, isi harga penawaran & estimasi berat → klik **Kirim Penawaran** → klik **Kirim Penawaran via WA** (atau buka link signed URL) → klik **Setujui & Bayar DP**, isi alamat & kurir, lalu konfirmasi menjadi order `menunggu_dp`.
4. Periksa tampilan di lebar HP `360 px` dan desktop.

**Checklist "Selesai jika"** (dari docs/03)
- [x] Satu request berjalan dari `diajukan` → `penawaran_dikirim` → `disetujui` → order `menunggu_dp` (`CustomRequestTest` lulus; total `php artisan test` 155/155 lulus)
- [ ] Pemeriksaan visual langsung di browser pada lebar `360 px` dan desktop disarankan dicek cepat lewat `php artisan serve` sebelum merge PR (`npm run build` sudah diverifikasi sukses)

**Dampak ke anggota lain:**
- **Sabrina (F14 Dashboard):** route `admin.custom-requests.index` kini aktif sehingga menu sidebar dan badge jumlah request custom baru di dashboard otomatis muncul dan bisa diklik.
- **Fikri (F01–F04):** menu "Pesan Custom" di header, bottom nav, footer, dan tombol "Ajukan Custom" pada produk tipe `custom` kini otomatis mengarah ke `/custom`.
- **Shalwa (F16 Akun pelanggan):** halaman "Request Custom Saya" di akun pelanggan nanti dapat memakai `CustomRequestService::signedOfferUrl()`.

**Catatan & TODO:**
- Link penawaran pembeli memakai `URL::signedRoute` sehingga aman untuk pembeli tamu tanpa login dan tidak bisa dibuka tanpa signature valid.

**Pesan commit:** `feat(F12): tambah pengajuan request custom, penawaran admin, dan checkout custom`

### F09 — Checkout & pembuatan pesanan · ✅ Selesai (siap PR) · 2026-12-15
**Branch:** `feat/F09-checkout-dan-pembuatan-pesanan`
**Ringkasan:** Pembeli sekarang bisa menyelesaikan pesanan di `/checkout` dengan mengisi data pembeli tamu dan alamat, mencari kecamatan tujuan otomatis (RajaOngkir), memilih kurir (atau tetap lanjut dengan fallback admin bila API mati), dan mencentang kebijakan pre-order. Pesanan beserta item dan tagihan pembayaran pertama dibuat di server lewat `OrderService` di dalam transaksi database dengan penguncian stok & kuota (`lockForUpdate()`), kode pesanan unik `LC-YYMMDD-XXXX` dengan retry, serta pembersihan keranjang hanya untuk tipe yang di-checkout setelah commit sukses.

**File dibuat**
| File | Fungsi |
|---|---|
| `app/Services/OrderService.php` | Membuat `Order`, `OrderItem`, dan `Payment` pertama (`dp`/`full`) dalam `DB::transaction` dengan `lockForUpdate()` stok & kuota, retry kode unik, hitung ulang harga & ongkir di server, dan `CartService::clear($type)` setelah commit |
| `app/Livewire/Shop/Checkout.php` | Mengelola form tamu, autocomplete tujuan (`ShippingService`), daftar kurir, validasi kebijakan pre-order, dan pencegahan ganda |
| `resources/views/shop/checkout.blade.php` | Tampilan `/checkout` sesuai Design Guideline (stepper, form alamat, kartu kurir, ringkasan kanan sticky & bar bawah mobile) |
| `app/Http/Controllers/Shop/CheckoutSuccessController.php` | Mengambil detail pesanan & info rekening/QRIS dari `settings` untuk halaman sukses |
| `resources/views/shop/checkout-success.blade.php` | Halaman sukses `/checkout/sukses/{code}` berisi kode pesanan, nominal bayar, batas waktu, rekening/QRIS, dan tombol lanjut |
| `routes/shop/checkout.php` | Mendaftarkan `GET /checkout` (`checkout`) dan `GET /checkout/sukses/{order:code}` (`checkout.success`, middleware `signed`) |
| `tests/Feature/CheckoutTest.php` | 7 test otomatis: checkout pre-order & signed URL sukses, ready stock & pengurangan stok, pembulatan DP & tahan manipulasi kurir, kuota penuh, race stok, keranjang tipe campur, dan fallback ongkir |

**File diubah**
| File | Perubahan | Milik |
|---|---|---|
| `tests/Feature/CartTest.php` | Menyesuaikan ekspektasi `Cart::checkout('preorder')` dari toast sementara menjadi `assertRedirect(route('checkout'))` karena route `checkout` kini sudah aktif | sendiri |

**Route baru:** `GET /checkout` → `checkout`, `GET /checkout/sukses/{order:code}` → `checkout.success` (`signed`)
**Database:** tidak ada migrasi baru
**Variabel .env baru:** tidak ada
**Paket baru:** tidak ada

**Cara menguji**
1. Jalankan `npm run build` dan `php artisan test --filter=CheckoutTest` serta `php artisan test` (127 test lulus).
2. Jalankan `php artisan serve`, masukkan produk ke keranjang, klik **Checkout**, isi alamat & pilih kecamatan (pakai `RAJAONGKIR_FAKE=true` di `.env` lokal atau key RajaOngkir asli), lalu klik **Buat Pesanan**.
3. Periksa halaman `/checkout` dan `/checkout/sukses/{code}` pada lebar HP `360 px` dan desktop.

**Checklist "Selesai jika"** (dari docs/03)
- [x] Checkout pre-order menghasilkan order `menunggu_dp` dengan DP benar (`CheckoutTest` lulus)
- [x] Kuota penuh menolak checkout (`CheckoutTest::test_kuota_preorder_penuh_menolak_checkout_dan_menjaga_keranjang` lulus)
- [x] Feature test perhitungan DP, race stok, dan keranjang tipe campur lulus (`CheckoutTest` 7/7 lulus; total `php artisan test` 127/127 lulus)
- [ ] Pemeriksaan visual langsung di browser pada lebar `360 px` dan desktop disarankan dicek cepat lewat `php artisan serve` sebelum merge PR (`npm run build` sudah diverifikasi sukses)

**Dampak ke anggota lain:**
- **Sabrina (F10 Pembayaran manual):** di `checkout-success.blade.php` sudah disiapkan tautan otomatis ke `route('payment.show', $order->code)` jika route tersebut dibuat di F10.
- **Shalwa (F12 Request custom & F13 Lacak pesanan):** `OrderService` dan halaman sukses/lacak dapat saling menyambungkan tautan `route('tracking')` begitu F13 tersedia.

**Catatan & TODO:**
- Halaman sukses dilindungi `signed` URL agar data alamat/HP tamu tidak dapat diakses hanya dengan menebak kode pesanan.

**Pesan commit:** `feat(F09): checkout dan pembuatan pesanan dengan transaksi stok serta kuota`

### F07 — Keranjang · ✅ Selesai (siap PR) · 2026-12-15
**Branch:** `feat/F07-keranjang`
**Ringkasan:** Pembeli sekarang bisa menambahkan produk dari halaman detail produk ke keranjang session, melihat jumlah item pada ikon keranjang di header, mengubah jumlah atau menghapus item di `/keranjang`, dan mendapatkan harga serta DP yang selalu dihitung ulang di server lewat `PricingService`. Jika item *Ready Stock* dan *Pre-order* berada di keranjang secara bersamaan, sistem menampilkan peringatan dan memisahkannya dengan tombol **"Checkout yang ini dulu"** agar tidak tercampur dalam satu checkout.

**File dibuat**
| File | Fungsi |
|---|---|
| `app/Services/CartService.php` | Menyimpan item unik per `product_id + selected_options` di session, memvalidasi produk aktif & stok *ready stock*, menghitung ulang harga/DP lewat `PricingService`, serta menyimpan tipe terpilih untuk checkout |
| `app/Livewire/Shop/Cart.php` | Mengelola aksi keranjang (`increment`, `decrement`, `updateQty`, `remove`, dan `checkout`) di `/keranjang` |
| `resources/views/shop/cart.blade.php` | Tampilan `/keranjang` (banner DP dinamis, peringatan & pemisahan tipe campur, ringkasan pesanan, sticky bar mobile, empty state) |
| `resources/views/shop/partials/cart-item-card.blade.php` | Tampilan kartu tiap item di keranjang (foto, nama, opsi, label tipe, harga, stepper qty, hapus) |
| `resources/views/shop/cart-badge.blade.php` | Badge jumlah keranjang tunggal di header (`layouts/shop.blade.php`) yang ikut ter-update via event `cart-updated` |
| `routes/shop/cart.php` | Mendaftarkan `GET /keranjang` → `cart` |
| `tests/Feature/CartTest.php` | 7 feature test: empty state, tambah dari `ProductOptionPicker`, kunci opsi unik, stok ready, hitung ulang server meski session dimanipulasi, larangan campur Ready & Pre-order, dan penolakan produk custom/nonaktif |

**File diubah**
| File | Perubahan | Milik |
|---|---|---|
| `app/Livewire/Shop/ProductOptionPicker.php` | Menyambungkan `addToCart()` ke `CartService::add()`, memperbarui toast menjadi `"Yay, masuk keranjang!"`, dan men-dispatch `cart-updated` (disarankan commit terpisah dan konfirmasi ke Fikri) | Fikri |

**Route baru:** `GET /keranjang` → `cart`
**Database:** tidak ada
**Variabel .env baru:** tidak ada
**Paket baru:** tidak ada

**Cara menguji**
1. Pastikan `.env` sudah ada (`Copy-Item .env.example .env`, `php artisan key:generate`), database sudah di-migrate & seed (`php artisan migrate:fresh --seed`), serta `npm install && npm run build`.
2. Jalankan `php artisan test --filter=CartTest` (7 test lulus) dan `php artisan test` (120 test lulus).
3. Jalankan `php artisan serve`, buka `/produk/sarung-tumbler-rajut-jinjing`, pilih semua opsi, klik **Tambah ke Keranjang**, lalu cek angka badge header dan buka `/keranjang` di lebar 360 px serta desktop.
4. Uji juga menambah 1 produk *Ready Stock* dan 1 produk *Pre-order* ke keranjang untuk memastikan muncul peringatan dan tombol **"Checkout yang ini dulu"**.

**Checklist "Selesai jika"** (dari docs/03)
- [x] Semua aksi keranjang berjalan: tambah dari detail produk, ubah qty, hapus, validasi stok ready stock, larangan campur ready & pre-order + tombol "Checkout yang ini dulu", info DP pre-order, badge header, dan empty state (`CartTest` 7/7 lulus; total 120 test lulus)
- [x] Mengubah harga lewat inspect element / memanipulasi data harga di session tidak berpengaruh karena harga & DP selalu dihitung ulang di server via `PricingService` (`CartTest::test_harga_selalu_dihitung_ulang_di_server_tidak_terpengaruh_manipulasi` lulus)
- [ ] Pemeriksaan visual langsung di browser (360 px dan desktop) belum dijalankan di mesin ini karena `node_modules/` dan `.env` belum terpasang; disarankan cek cepat lewat `npm run build` + `php artisan serve` sebelum merge PR

**Dampak ke anggota lain:**
- **Shalwa (F09 Checkout & F16 Akun Pelanggan):** gunakan `CartService::itemsForCheckout()`, `CartService::summary()`, dan `CartService::clear($type)` saat membuat pesanan di F09 serta menggabungkan keranjang saat login di F16.
- **Fikri:** `app/Livewire/Shop/ProductOptionPicker.php` disambungkan minimal pada `addToCart()` ke `CartService` (commit terpisah untuk konfirmasi).

**Catatan & TODO:**
- Masalah sertifikat Git lokal (`schannel: SEC_E_UNTRUSTED_ROOT`) pada repo ini sudah diperbaiki dengan mengatur `git config http.sslBackend openssl` di `.git/config`.
- Tombol **Checkout** di F07 memanggil `route('checkout')` otomatis bila sudah tersedia; sebelum F09 di-merge, tombol menampilkan pesan informatif bahwa halaman checkout akan hadir di tahap berikutnya sambil menyimpan `cart.checkout_type`.

**Pesan commit:** `feat(F07): keranjang belanja dengan validasi stok dan hitung ulang harga server`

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