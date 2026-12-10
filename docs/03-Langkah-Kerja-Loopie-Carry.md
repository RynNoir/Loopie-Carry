# Langkah Kerja Pengembangan — Loopie Carry
**Panduan membangun website per fitur, lengkap dengan pemilik, urutan, dan ketergantungan**

Acuan wajib:
- `AGENTS.md` — aturan AI agent (wajib dibaca agent)
- `docs/01-PRD-Loopie-Carry.md` — fitur, aturan bisnis, model data (§11)
- `docs/02-Design-Guideline-Loopie-Carry.md` — warna, font, logo, ikon, komponen
- `docs/04-Pembagian-Tim-dan-Alur-Kerja.md` — pembagian tim, gelombang, kepemilikan file, alur Git
- `docs/design-system.md` — hasil Langkah 0.4 oleh Reyhan (gaya dari UI/UX Pro Max yang disesuaikan guideline)
- `docs/progress/PROGRESS-<Nama>.md` — catatan progres tiap anggota

**Cara pakai**
- Setiap fitur punya: *Pemilik*, *Gelombang/antrean*, *Butuh*, *Tujuan*, *Tugas*, *Selesai jika*.
- Kerjakan fitur **milikmu sendiri** sesuai urutan gelombang di `docs/04` §3. Jangan mulai fitur yang "Butuh"-nya belum di-merge ke `main`.
- **Satu fitur = satu branch = satu Pull Request.** Beri perintah ke AI agent satu fitur per perintah (template di `docs/04` §7).
- Di awal fitur, agent membuat branch sendiri. Di akhir fitur, agent memperbarui file progresmu dan memberi **Panduan Git**. Agent **tidak** menjalankan `git add`, `commit`, `push`; kamu yang menjalankannya (`docs/04` §6). Pesan commit hanya tentang fitur, tanpa `Co-Authored-By` atau tanda AI.

**Urutan & pemilik**

| Gel. | Antrean | Fitur | Pemilik | Butuh |
|---|---|---|---|---|
| 1 | — | 0.1 Lingkungan & akun | Semua | — |
| 1 | #1 | 0.2 Buat project · 0.3 Fondasi data & akses | Reyhan | — |
| 1 | #2 | 0.4 Skill UI/UX Pro Max · 0.5 Fondasi desain | Reyhan | #1 |
| 2 | #3 | F05 Admin: kelola produk | Reyhan | Gel. 1 |
| 2 | #4 | F08 Cek ongkir (RajaOngkir) | Shalwa | Gel. 1 |
| 2 | #5 | F14 Dashboard admin & pengaturan | Sabrina | Gel. 1 |
| 2 | #6 | F01 Landing page (beranda) | Fikri | Gel. 1 |
| 2 | #7 | F02 Katalog | Fikri | F01 |
| 2 | #8 | F03 Detail produk & pilihan opsi | Fikri | F02 |
| 2 | #9 | F04 Halaman informasi & tombol WA | Fikri | F03 |
| 2 | #10 | F06 Generator listing AI | Velisa | F05 |
| 3 | #11 | F07 Keranjang | Shalwa | F03 |
| 3 | #12 | F11 Admin: kelola pesanan & pengiriman | Sabrina | F14 |
| 3 | #13 | F09 Checkout & pembuatan pesanan | Shalwa | F07, F08 |
| 3 | #14 | F10 Pembayaran manual & kedaluwarsa | Sabrina | F09, F11 |
| 3 | #15 | F12 Request custom & penawaran | Shalwa | F09, F11 |
| 3 | #16 | F13 Lacak pesanan (tamu) | Shalwa | F10, F11 |
| 4 | #17 | F15 Uji & deploy MVP | Reyhan | F01–F14 |
| 5 | #18 | F16 Akun pelanggan & pesanan saya | Shalwa | F15 |
| 5 | #19 | F19 Ulasan & wishlist | Velisa | F15 |
| 5 | #20 | F17 Pembayaran Midtrans | Sabrina | F16 |
| 5 | #21 | F18 Tracking resi | Shalwa | F16 |
| 5 | #22 | F20 Asisten ulasan AI | Velisa | F19 |
| 5 | #23 | F21 Asisten belanja "Loopie" (chatbot AI) | Velisa | F15 |
| 5 | #24 | F22a Log AI | Velisa | F06, F20, F21 |
| 5 | #25 | F22b Uji & rilis Tahap 2 | Reyhan | semua Gel. 5 |
| 6 | — | F23 Laporan · F24 Voucher | Sabrina | Tahap 2 |
| 6 | — | F25 Ringkasan ulasan publik | Velisa | F20 |
| 6 | — | F26 Pratinjau desain custom | Fikri | Tahap 2 |
| 6 | — | F27 Biteship (opsional) | Shalwa | Tahap 2 |

Nomor fitur (F01, F02, …) adalah **ID tetap**, bukan urutan pengerjaan. Urutan pengerjaan mengikuti kolom **Antrean**.

---

## GELOMBANG 1 — Fondasi

### 0.1 Lingkungan & akun
**Pemilik:** semua anggota (di laptop masing-masing)

- Install: PHP (sesuai versi Laravel terbaru), Composer, Node.js LTS, MySQL 8, Git, **Python 3** (dibutuhkan skill UI/UX Pro Max).
- Opsional: Laragon/Herd untuk server lokal.
- Siapkan akun (boleh menyusul sebelum fitur terkait):
  - GitHub
  - RajaOngkir Komerce (F08)
  - penyedia AI (F06)
  - Midtrans sandbox (F17)

**Selesai jika:** `php -v`, `composer -V`, `node -v`, `python3 --version` (atau `python --version` di Windows) berjalan.

### 0.2 Buat project Laravel & repository
**Pemilik:** Reyhan · **Antrean:** #1 (bersama 0.3)

```bash
composer create-project laravel/laravel loopie-carry
cd loopie-carry
npm install
```
- `.env`: `APP_NAME="Loopie Carry"`, `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`, database `loopie_carry`.
- Salin isi **starter kit** ke root project: `AGENTS.md`, `CLAUDE.md`, `.agent/rules/`, `.github/pull_request_template.md`, `docs/` (01–04, `progress/`, `reference/`, `data-mitra.md`), `public/brand/`, `resources/svg/icons/`.
- Buat repository GitHub (private), undang 4 anggota, lindungi branch `main` (wajib PR + 1 approval, tidak boleh push langsung).
- Commit awal **oleh Reyhan** (manual): `git init`, `git add .`, `git commit -m "chore: init laravel + dokumen project"`, `git branch -M main`, `git remote add origin <url>`, `git push -u origin main`. Ini satu-satunya commit langsung ke `main`.
- Buat GitHub Projects (Kanban) berisi kartu semua nomor fitur sesuai tabel di atas.

**Selesai jika:** semua anggota bisa `git clone`, `composer install`, `npm install`, dan menjalankan `php artisan serve` + `npm run dev`.

### 0.3 Fondasi data & akses
**Pemilik:** Reyhan · **Antrean:** #1 · **Butuh:** 0.2
**Tujuan:** semua struktur bersama dibuat sekali di awal supaya anggota lain tidak perlu mengubah file yang sama.

**Tugas**
- **Auth & akses:** pasang starter kit autentikasi Livewire resmi yang didukung versi Laravel terpasang (atau `laravel/breeze` Blade + Livewire bila masih didukung). Kolom `role` (customer/admin) & `phone` di `users`; middleware `admin`; seeder akun admin dari `.env` (`ADMIN_EMAIL`, `ADMIN_PASSWORD`). Tampilan login dirapikan di 0.5.
- **Semua migrasi + model + relasi** sesuai PRD §11: `categories`, `products`, `product_images`, `product_options`, `option_values`, `custom_requests`, `custom_request_images`, `orders`, `order_items`, `payments`, `addresses`, `reviews`, `review_summaries`, `wishlists`, `gallery_items`, `settings`, `chat_sessions`, `chat_messages`, `ai_logs`, `jobs` (queue).
- **Semua Enum** dengan `label()`/`color()`: `ProductType`, `OrderStatus` (beserta transisi yang diizinkan), `PaymentKind`, `PaymentStatus`, `CustomRequestStatus`.
- **`Setting`** + helper `setting('key', default)` (di-cache) dan helper `rupiah($angka)` → `Rp35.000`.
- **`PricingService::price(product, selectedOptions)`** — satu-satunya tempat menghitung harga (dipakai katalog, keranjang, checkout) + unit test.
- **Seeder:** 6 kategori, ≥ 2 produk per kategori (dari `docs/data-mitra.md` atau dummy), opsi & nilai, galeri, settings default (`dp_percent=50`, `weekly_preorder_quota=20`, `dp_expiry_hours=24`, `remaining_expiry_days=3`, `packaging_weight_gram=150`, `admin_whatsapp`, `bank_accounts`, `qris_image`, `origin_destination_id`), serta **beberapa pesanan & pembayaran contoh** di berbagai status (agar F11, F14 bisa dikerjakan sebelum checkout jadi).
- **Route per fitur:** `routes/web.php` otomatis memuat `routes/shop/*.php`; `routes/admin.php` (prefix `/admin`, middleware `auth` + `admin`) otomatis memuat `routes/admin/*.php`.
- **Config per integrasi (kosong dulu):** `config/rajaongkir.php`, `config/midtrans.php`, `config/ai.php`; `.env.example` diberi bagian berlabel per fitur.
- `php artisan storage:link`; queue driver `database`.

**Selesai jika:** `php artisan migrate:fresh --seed` sukses; admin bisa login dan `/admin` menolak pelanggan (403); file route di `routes/shop/` dan `routes/admin/` terbaca otomatis; test `PricingService` lulus.

### 0.4 Install skill UI/UX Pro Max & tentukan gaya desain
**Pemilik:** Reyhan · **Antrean:** #2 (bersama 0.5) · **Butuh:** #1

**Tujuan:** memakai skill UI/UX Pro Max untuk memilih gaya, pola layout, efek, dan aturan UX, **tanpa** mengganti warna, font, dan aturan di Design Guideline.

**Install (pilih sesuai agent yang dipakai, jalankan di folder project):**
```bash
# Cara 1 — CLI resmi (Antigravity, Cursor, Claude Code, dll.)
npm install -g uipro-cli
uipro init --ai antigravity      # atau: --ai claude

# Cara 2 — khusus Claude Code (dari marketplace)
/plugin marketplace add nextlevelbuilder/ui-ux-pro-max-skill
/plugin install ui-ux-pro-max@ui-ux-pro-max-skill
```
Cek folder skill sudah muncul (mis. `.agent/skills/ui-ux-pro-max/` atau `.claude/skills/ui-ux-pro-max/`). Nama perintah dan folder bisa berubah antar versi; bila gagal, ikuti README repo `nextlevelbuilder/ui-ux-pro-max-skill`.

**Aturan prioritas (wajib ditulis ke agent):**
1. **Design Guideline = sumber kebenaran.** Warna (§2), font Fraunces + DM Sans + DM Mono (§3), radius & bayangan (§4), logo (§5), komponen (§7), microcopy (§11), dan aksesibilitas (§12) **tidak boleh diganti**. Tata letak mengikuti screenshot di `docs/reference/`.
2. **UI/UX Pro Max dipakai untuk:** memilih gaya visual yang cocok (handmade/soft/cozy), struktur & pola landing page, efek hover/animasi halus, pola layout mobile e-commerce, dan checklist UX/aksesibilitas.
3. Bila rekomendasi skill bertentangan dengan guideline → **ikuti guideline**, catat sarannya di bagian "Catatan" saja.

**Prompt agent**
```
Gunakan skill ui-ux-pro-max untuk project e-commerce "Loopie Carry" (toko rajutan
handmade UMKM, target Gen Z & mahasiswa, mobile-first, Laravel + Blade + Livewire + Tailwind).
Kata kunci: "handmade crochet boutique e-commerce elegant warm burgundy blush".

ATURAN: docs/02-Design-Guideline-Loopie-Carry.md adalah sumber kebenaran.
Warna, font (Fraunces + DM Sans + DM Mono), logo, radius, bayangan, komponen, dan microcopy di guideline
TIDAK BOLEH diganti. Pakai skill hanya untuk: gaya visual yang cocok dengan guideline,
pola/struktur landing page, efek & animasi halus, pola layout mobile e-commerce,
dan checklist UX/aksesibilitas.

Hasilkan file docs/design-system.md berisi:
1. Gaya terpilih + alasan singkat
2. Token final (salin dari guideline, jangan diubah)
3. Struktur landing page (urutan section + tujuan tiap section)
4. Aturan efek & animasi (durasi, easing, hover, prefers-reduced-motion)
5. Pola layout halaman: katalog, detail produk, checkout, admin
6. Checklist UX & anti-pattern yang harus dihindari
7. Catatan: saran skill yang tidak dipakai karena bertentangan dengan guideline
Jangan menulis kode aplikasi dulu.
```

**Selesai jika:** `docs/design-system.md` ada, isinya memakai warna & font yang sama persis dengan guideline, dan kamu sudah membaca serta menyetujuinya.

### 0.5 Fondasi desain di kode
**Pemilik:** Reyhan · **Antrean:** #2 · **Butuh:** 0.4

- Import font Fraunces, DM Sans, DM Mono.
- Pasang logo dari `public/brand/` (header: `loopie-logo-horizontal.svg`; footer & sidebar admin: versi reverse) dan favicon (`favicon.svg`, `favicon-32.png`, `apple-touch-icon.png`). Jangan memakai ikon generik sebagai logo (Guideline §5).
- Terapkan konfigurasi Tailwind & kelas komponen (Guideline §13) + aturan animasi dari `design-system.md`.
- Ikon: Material Symbols Rounded + ikon kustom di `resources/svg/icons/` lewat komponen `<x-icon>` dan `<x-icon.loopie>` (Guideline §6).
- Layout bersama:
  - `layouts/shop.blade.php`: header (logo, menu, cari, keranjang, akun), bottom nav mobile, footer burgundy, slot tombol "Tanya Loopie";
  - `layouts/admin.blade.php`: sidebar burgundy + logo reverse + topbar (Guideline §9);
  - rapikan tampilan login/register Breeze.
- `config/admin-menu.php`: **semua** menu sidebar (nama, ikon, nama route); menu tampil otomatis jika `Route::has()`.
- Blade components bersama: `x-button`, `x-card`, `x-badge`, `x-type-label`, `x-status-badge`, `x-price`, `x-input`, `x-info-banner`, `x-empty-state`, `x-icon`, `x-icon.loopie`.
- Halaman sementara `/style-guide` menampilkan semua komponen (hapus sebelum deploy).

**Selesai jika:** `/style-guide` tampil rapi dan sesuai guideline di layar 360 px dan desktop.

---

## GELOMBANG 2–4 — MVP

### F01 — Landing Page (Beranda)
**Pemilik:** Fikri · **Gelombang:** 2 · **Antrean:** #6
**Tujuan:** halaman pertama yang memperkenalkan brand dan mengarahkan pembeli ke katalog dan pesanan custom.
**Butuh:** Gelombang 1.

**Tugas**
- Pakai `layouts/shop.blade.php` dari 0.5; route di `routes/shop/home.php`.
- Section beranda (urutan mengikuti `design-system.md`, minimal):
  1. Hero: foto produk, headline "Rajutan Handmade, Dibuat Khusus Untukmu", tombol "Belanja Sekarang".
  2. Chip kategori ber-ikon (6 kategori).
  3. "Produk Favorit" (grid kartu produk dengan label tipe).
  4. Banner "Punya desain impian? Pesan Custom".
  5. Keunggulan: Handmade · Bisa Custom · Bayar DP 50% · Kirim ke Seluruh Indonesia.
  6. Galeri karya (scroll horizontal).
  7. Testimoni.
  8. CTA penutup + tagline *Handmade, Unique, Made for You.*
- Data produk unggulan, kategori, dan galeri diambil dari database (seeder 0.3). Testimoni masih statis sampai F19.
- Meta title & description, favicon, gambar dioptimasi (WebP, `loading="lazy"`).

**Selesai jika:** beranda rapi di 360 px, tablet, desktop; produk, kategori, dan galeri tampil dari database; link section mengarah ke route yang ada (atau `#` bila halamannya belum dibuat); skor Lighthouse mobile untuk Accessibility ≥ 90.

**Prompt agent:** *"Kerjakan F01 dari docs/03. Ikuti Design Guideline §2, §5, §7–§8 dan screenshot docs/reference/1._beranda_loopie_carry.png. Data dari seeder; jangan membuat migrasi."*

---

### F02 — Katalog
**Pemilik:** Fikri · **Gelombang:** 2 · **Antrean:** #7
**Tujuan:** pembeli bisa menjelajahi semua produk dari database.
**Butuh:** F01.

**Tugas**
- Data & model sudah tersedia dari 0.3 (Reyhan); jangan membuat migrasi ulang.
- Route di `routes/shop/catalog.php`.
- Halaman `/katalog` (Livewire `ProductCatalog`):
  - search, filter kategori & tipe, urutkan (terbaru/termurah/terlaris);
  - pagination;
  - URL menyimpan filter (`?kategori=tas&tipe=preorder`).

**Selesai jika:** filter, search, urutkan, dan pagination bekerja; beranda menampilkan data dari DB.

---

### F03 — Detail Produk & Pilihan Opsi
**Pemilik:** Fikri · **Gelombang:** 2 · **Antrean:** #8
**Tujuan:** pembeli melihat detail dan memilih opsi dengan harga yang langsung terhitung.
**Butuh:** F02.

**Tugas**
- Route `/produk/{slug}`.
- Isi halaman:
  - carousel foto;
  - label tipe, rating (placeholder sampai F19);
  - kotak info "Estimasi X–Y hari · DP 50%" (dari settings, hanya untuk pre-order/custom).
- Livewire `ProductOptionPicker`:
  - swatch warna, chip opsi + harga tambahan;
  - total real-time;
  - wajib pilih semua grup opsi sebelum lanjut.
- Total harga real-time memakai `PricingService::price()` dari 0.3 (jangan membuat perhitungan sendiri). Route di `routes/shop/product.php`.
- Accordion: Deskripsi · Perawatan · Ulasan; panduan ukuran (modal).
- Sticky action bar mobile: ♡ (nonaktif sampai F19) · Tanya via WA · Tambah ke Keranjang (aktif di F07).
- Produk tipe **custom** menampilkan tombol "Ajukan Custom" (mengarah ke F12).

**Selesai jika:** mengganti opsi langsung mengubah total sesuai `PricingService`; semua grup opsi wajib dipilih sebelum tambah ke keranjang.

---

### F04 — Halaman Informasi & Tombol WhatsApp
**Pemilik:** Fikri · **Gelombang:** 2 · **Antrean:** #9
**Tujuan:** pembeli paham aturan sebelum memesan; ada jalur bantuan.
**Butuh:** F03.

**Tugas**
- `/faq-kebijakan`: accordion pre-order (DP, estimasi, revisi, pembatalan, batas pelunasan), pembayaran, pengiriman, perawatan. **Angka diambil dari settings.**
- `/galeri`: grid foto karya.
- `/tentang`: cerita mitra & brand.
- Komponen `x-wa-button`: membuat link `https://wa.me/{nomor}?text=...` dengan pesan otomatis, contoh: `Halo Loopie Carry, saya mau tanya Sarung Tumbler (Pink · 750ml · Tali Panjang).`
- Pasang di detail produk & footer.

**Selesai jika:** mengubah `dp_percent` di database langsung mengubah teks FAQ; tombol WA membuka chat dengan pesan yang benar.

---

### F05 — Admin: Kelola Produk
**Pemilik:** Reyhan · **Gelombang:** 2 · **Antrean:** #3
**Tujuan:** mitra bisa mengelola produk sendiri.
**Butuh:** Gelombang 1.

**Tugas**
- Login, role, middleware, dan layout admin sudah ada dari 0.3 & 0.5.
- Route di `routes/admin/products.php`, `routes/admin/categories.php`, `routes/admin/gallery.php`.
- CRUD:
  - **Kategori.**
  - **Produk:**
    - form lengkap (tipe, harga dasar, stok, estimasi, berat, dimensi);
    - upload multi-foto dengan resize → WebP (Intervention Image, maks 1600 px) dan urutan foto;
    - builder opsi (grup + nilai + harga tambahan + warna hex);
    - toggle aktif/unggulan.
  - **Galeri.**
- Validasi: berat wajib; dimensi wajib untuk tas & karpet.

**Selesai jika:** admin bisa membuat produk pre-order dengan 3 foto & 2 grup opsi dan langsung tampil di katalog.

---

### F06 — Generator Listing AI
**Pemilik:** Velisa · **Gelombang:** 2 · **Antrean:** #10
**Tujuan:** mitra cukup upload foto, AI menulis deskripsi & caption.
**Butuh:** F05 (service `AiClient` boleh dibuat lebih dulu).

**Tugas**
- `config/ai.php` (sudah dibuat kosong di 0.3) + `.env` (`AI_PROVIDER`, `AI_API_KEY`, `AI_MODEL`).
- `App\Services\AI\AiClient` (satu pintu untuk semua panggilan AI; mudah ganti provider; dukung input gambar).
- Tabel `ai_logs` sudah ada dari 0.3; setiap panggilan AI dicatat ke sana.
- Job `GenerateProductListing` (queue driver `database`):
  - kirim foto + kategori + opsi;
  - terima JSON `{judul, deskripsi, perawatan[], caption_medsos}`;
  - validasi JSON (bila rusak → coba ulang 1x → tampilkan error ramah).
- Panel "✨ Buat dengan AI" di form produk: tombol → loading (polling Livewire) → isi field yang bisa diedit. **Tidak** tersimpan otomatis.
- Jalankan `php artisan queue:work` saat development.

**Prompt sistem contoh**
```
Kamu copywriter untuk toko rajutan handmade "Loopie Carry".
Tulis dalam Bahasa Indonesia yang hangat dan santai untuk Gen Z.
Berdasarkan foto dan data produk, kembalikan HANYA JSON:
{"judul":"...","deskripsi":"2-3 paragraf","perawatan":["..."],"caption_medsos":"... #hashtag"}
Jangan menyebut harga, diskon, atau waktu pengerjaan.
```

**Selesai jika:** dari 1 foto, 4 field terisi < 30 detik, bisa diedit lalu disimpan, dan tercatat di `ai_logs`.

---

### F07 — Keranjang
**Pemilik:** Shalwa · **Gelombang:** 3 · **Antrean:** #11
**Tujuan:** pembeli mengumpulkan produk sebelum checkout.
**Butuh:** F03.

**Tugas**
- Keranjang di session (tamu); item unik per kombinasi `product_id + opsi`.
- Tambah/ubah qty/hapus; validasi stok ready stock.
- **Harga selalu dihitung ulang** lewat `PricingService`, bukan dari input browser.
- Aturan: ready stock dan pre-order **tidak bisa dicampur** dalam satu checkout → tampilkan peringatan dan tombol "Checkout yang ini dulu".
- Banner "Item pre-order dibayar DP 50% dulu"; ikon keranjang dengan badge jumlah; empty state ramah.

**Selesai jika:** semua aksi keranjang berjalan; mengubah harga lewat inspect element tidak berpengaruh.

---

### F08 — Cek Ongkir (RajaOngkir Komerce)
**Pemilik:** Shalwa · **Gelombang:** 2 · **Antrean:** #4
**Tujuan:** ongkir dihitung otomatis dari alamat & berat.
**Butuh:** Gelombang 1 (hanya service & endpoint; dipakai di F09).

**Tugas**
- `.env`: `RAJAONGKIR_API_KEY`, `RAJAONGKIR_BASE_URL=https://rajaongkir.komerce.id/api/v1`; dibaca lewat `config/rajaongkir.php`.
- `ShippingService` (pakai package Laravel RajaOngkir Komerce, mis. `blissjaspis/laravel-rajaongkir-komerce`, atau `Http` facade):
  - `searchDestination(q)` → autocomplete kecamatan/kota;
  - `cost(destinationId, weightGram, couriers)` → daftar kurir, harga, estimasi.
- Berat = Σ(berat × qty) + `packaging_weight_gram`; bandingkan dengan berat volumetrik (P×L×T/6000), ambil yang lebih besar.
- Cache 6 jam; timeout 10 detik; fallback "Ongkir dikonfirmasi admin".
- Mode fake/stub saat development supaya kuota tidak habis.

**Selesai jika:** memilih kecamatan menampilkan ≥ 2 kurir; saat API dimatikan, fallback muncul tanpa error.

---

### F09 — Checkout & Pembuatan Pesanan
**Pemilik:** Shalwa · **Gelombang:** 3 · **Antrean:** #13
**Tujuan:** keranjang berubah jadi pesanan dengan nominal DP/lunas yang benar.
**Butuh:** F07, F08.

**Tugas**
- Tabel & Enum pesanan/pembayaran sudah ada dari 0.3 (`orders`, `order_items`, `payments`, `addresses`, `OrderStatus`, `PaymentKind`, `PaymentStatus`).
- Halaman checkout:
  - data pembeli tamu (nama, HP, email);
  - alamat + tujuan, pilih kurir;
  - ringkasan pembayaran (Guideline §7.6);
  - centang kebijakan (wajib untuk pre-order/custom).
- `OrderService::create()` dalam **DB transaction**:
  1. Hitung ulang harga (PricingService) & ongkir (ShippingService) di server.
  2. Cek kuota pre-order minggu ini.
  3. Buat order (kode `LC-YYMMDD-XXXX`) + order_items (snapshot nama & opsi).
  4. Pre-order: `dp_amount` = 50% subtotal, `remaining_amount` = sisa + ongkir. Ready: total penuh.
  5. Buat payment pertama (`dp` atau `full`) dengan `expires_at`.
  6. Kurangi stok ready stock.
- Halaman sukses: kode pesanan + instruksi pembayaran.

**Selesai jika:** checkout pre-order menghasilkan order `menunggu_dp` dengan DP benar; kuota penuh menolak checkout; feature test perhitungan DP lulus.

---

### F10 — Pembayaran Manual & Kedaluwarsa Otomatis
**Pemilik:** Sabrina · **Gelombang:** 3 · **Antrean:** #14
**Tujuan:** pembeli bisa membayar sebelum Midtrans aktif.
**Butuh:** F09, F11.

**Tugas**
- Halaman bayar:
  - rekening/QRIS dari settings;
  - nominal, hitung mundur batas waktu;
  - upload bukti (storage **privat**).
- Admin: daftar bukti masuk → Terima / Tolak (dengan alasan).
- Terima → payment `paid` → order `dp_dibayar` / `lunas`.
- Job `ExpireUnpaidPayments` via scheduler tiap 15 menit:
  - payment lewat batas → `expired`;
  - order → `kedaluwarsa`;
  - stok dikembalikan.

**Selesai jika:** alur DP manual berjalan sampai status berubah; dengan batas waktu diubah ke 2 menit, pesanan otomatis kedaluwarsa.

---

### F11 — Admin: Kelola Pesanan & Pengiriman
**Pemilik:** Sabrina · **Gelombang:** 3 · **Antrean:** #12
**Tujuan:** mitra memproses pesanan dari produksi sampai selesai.
**Butuh:** F14 (uji dengan pesanan contoh dari seeder).

**Tugas**
- Daftar pesanan: filter status/tipe, cari kode.
- Detail pesanan: data pembeli, item + opsi, timeline, pembayaran.
- Tombol aksi sesuai status:
  - Mulai Produksi;
  - Upload Foto Hasil (pre-order/custom) → buat payment `remaining` (+ ongkir; untuk custom isi berat aktual → hitung ulang ongkir);
  - Tandai Dikemas;
  - Input Kurir & Resi → Dikirim;
  - Selesai;
  - Batalkan.
- Transisi status hanya yang valid (state machine di Enum).
- Setiap perubahan status menampilkan tombol "Kirim update via WA" berisi pesan siap kirim + link lacak.

**Selesai jika:** satu pesanan pre-order bisa dibawa dari `menunggu_dp` sampai `selesai` hanya lewat panel admin; transisi tidak valid ditolak.

---

### F12 — Request Custom & Penawaran
**Pemilik:** Shalwa · **Gelombang:** 3 · **Antrean:** #15
**Tujuan:** pesanan custom penuh tercatat rapi tanpa chat panjang.
**Butuh:** F09, F11.

**Tugas**
- Tabel `custom_requests`, `custom_request_images` dan Enum `CustomRequestStatus` sudah ada dari 0.3.
- Form `/custom`:
  - kategori, deskripsi, warna, ukuran;
  - upload ≤ 3 gambar referensi;
  - tanggal dibutuhkan, no. WA;
  - centang kebijakan.
- Admin: daftar request → detail → kirim penawaran (harga, estimasi berat, catatan) atau tolak.
- Pembeli membuka link unik bertanda tangan (`URL::signedRoute`) → lihat penawaran → "Setujui & Bayar DP" → checkout khusus custom (alamat + kurir) → order `custom` status `menunggu_dp`.
- Tombol WA ke pembeli saat penawaran dikirim.

**Selesai jika:** satu request berjalan dari diajukan → penawaran → disetujui → order `menunggu_dp`.

---

### F13 — Lacak Pesanan (Tamu)
**Pemilik:** Shalwa · **Gelombang:** 3 · **Antrean:** #16
**Tujuan:** pembeli tahu status pesanan tanpa bertanya ke admin.
**Butuh:** F10, F11.

**Tugas**
- `/lacak`: input kode pesanan + no. HP (rate limit 10x/menit).
- Halaman detail:
  - timeline status;
  - foto hasil;
  - kartu pembayaran (DP / pelunasan + tombol bayar);
  - kurir & resi (tombol salin).

**Selesai jika:** tamu bisa melihat status dan membayar pelunasan dari `/lacak`; kombinasi kode + HP salah tidak membocorkan data.

---

### F14 — Dashboard Admin & Pengaturan
**Pemilik:** Sabrina · **Gelombang:** 2 · **Antrean:** #5
**Tujuan:** mitra melihat ringkasan usaha dan mengatur aturan toko.
**Butuh:** Gelombang 1 (data dari seeder).

**Tugas**
- Dashboard:
  - kartu: pesanan bulan ini, pendapatan, menunggu DP, sedang diproduksi;
  - tabel pesanan terbaru;
  - progress kuota pre-order minggu ini;
  - badge request custom baru.
- Halaman Pengaturan: semua key `settings` (aturan pre-order, rekening/QRIS, no. WA, alamat asal + `origin_destination_id`).

**Selesai jika:** angka dashboard cocok dengan data; mengubah pengaturan langsung berpengaruh ke FAQ, checkout, dan batas bayar.

---

### F15 — Uji & Deploy MVP
**Pemilik:** Reyhan · **Gelombang:** 4 · **Antrean:** #17
**Tujuan:** website online dan siap menerima pesanan nyata.
**Butuh:** F01–F14.

**Tugas**
- Feature test (Pest/PHPUnit):
  - harga + opsi;
  - DP & sisa;
  - manipulasi harga ditolak;
  - transisi status tidak valid ditolak;
  - kedaluwarsa otomatis;
  - kuota penuh.
- Uji manual: Lampiran A.
- Hapus `/style-guide`; jalankan checklist UX dari `design-system.md`.
- Deploy ke hosting (SSH):
  - `composer install --no-dev`, `npm run build`;
  - `php artisan migrate --force`, `storage:link`, `config:cache`, `route:cache`, `view:cache`;
  - cron: `* * * * * php artisan schedule:run`;
  - queue worker (supervisor, atau cron `queue:work --stop-when-empty` di shared hosting);
  - HTTPS aktif.
- Input produk asli bersama mitra; latih mitra memakai panel admin.

**Selesai jika:** website online di domain dan mitra menerima minimal 1 pesanan uji dari awal sampai selesai.

---

## GELOMBANG 5 — Tahap 2

### F16 — Akun Pelanggan & Pesanan Saya
**Pemilik:** Shalwa · **Gelombang:** 5 · **Antrean:** #18 · **Butuh:** F15
- Register/login pelanggan, profil, buku alamat (autocomplete tujuan).
- Keranjang session digabung ke akun saat login; checkout memakai alamat tersimpan.
- Halaman: Pesanan Saya (riwayat + detail + timeline + bayar pelunasan) dan Request Custom Saya.

**Selesai jika:** pelanggan login melihat semua pesanan & request-nya dan bisa membayar dari akun.

### F17 — Pembayaran Midtrans
**Pemilik:** Sabrina · **Gelombang:** 5 · **Antrean:** #20 · **Butuh:** F16
**Tugas**
- `composer require midtrans/midtrans-php`; `.env`: `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION=false`.
- `PaymentService::createSnap(Payment $p)`:
  - `order_id` = `LC-{kode}-DP|PL|FULL`;
  - `gross_amount` = jumlah `item_details`;
  - `expiry`: DP 24 jam, pelunasan 3 hari;
  - simpan `snap_token`.
- Frontend: `snap.js` → `snap.pay(token)` → halaman status.
- Webhook `POST /payments/midtrans/notification` (kecualikan dari CSRF):
  1. Verifikasi `signature_key = sha512(order_id + status_code + gross_amount + server_key)`.
  2. Bila payment sudah `paid` → abaikan (idempotent).
  3. Mapping: `settlement`/`capture` → paid · `pending` → pending · `expire` → expired · `cancel`/`deny` → failed.
  4. Update order sesuai jenis payment.
  5. Simpan `raw_response`.
- Transfer manual tetap jadi opsi cadangan.
- Uji webhook lokal dengan tunnel (ngrok / Cloudflare Tunnel).

**Selesai jika:** di sandbox, skenario berhasil, pending, expired, dan notifikasi ganda diproses benar untuk DP, pelunasan, dan lunas.

### F18 — Tracking Resi
**Pemilik:** Shalwa · **Gelombang:** 5 · **Antrean:** #21 · **Butuh:** F16
- Endpoint tracking RajaOngkir → timeline di detail pesanan & `/lacak`; cache 1 jam.

**Selesai jika:** resi valid menampilkan riwayat paket.

### F19 — Ulasan & Wishlist
**Pemilik:** Velisa · **Gelombang:** 5 · **Antrean:** #19 · **Butuh:** F15
- Tabel `reviews`, `wishlists` sudah ada dari 0.3.
- Ulasan hanya untuk item dari pesanan `selesai`, satu per item; rating, komentar, foto opsional.
- Tampilkan rating rata-rata di kartu & detail produk.
- Admin: daftar ulasan, balas, sembunyikan manual.
- Wishlist: ikon ♡ aktif, halaman wishlist di akun.

**Selesai jika:** pembeli dengan pesanan selesai bisa mengulas; ulasan & balasan tampil di produk.

### F20 — Asisten Ulasan AI
**Pemilik:** Velisa · **Gelombang:** 5 · **Antrean:** #22 · **Butuh:** F19
- Tabel `review_summaries` sudah ada dari 0.3.
- Job `SummarizeProductReviews` (dipicu ulasan baru, maks 1x/hari per produk) → JSON `{suka[], keluhan[], ringkasan}`.
- Tombol "Buat draf balasan" → admin edit → simpan.
- Kartu "Ringkasan Ulasan AI" di dashboard.

**Selesai jika:** produk dengan ≥ 3 ulasan punya ringkasan; draf balasan bisa dibuat & diedit.

### F21 — Asisten Belanja "Loopie" (Chatbot AI)
**Pemilik:** Velisa · **Gelombang:** 5 · **Antrean:** #23 · **Butuh:** F15
**Tugas**
- Tabel `chat_sessions`, `chat_messages` sudah ada dari 0.3.
- Livewire `ChatLoopie`: tombol mengambang + panel chat (Guideline §7.10), quick reply chip, disclaimer.
- Per pesan:
  1. Kirim ke AI dengan prompt sistem (persona, kategori, aturan dari settings, batasan) + 6 pesan terakhir.
  2. AI membalas JSON `{"intent":"cari_produk|faq|eskalasi|lainnya","filter":{kategori,warna,harga_maks,tipe},"jawaban":"..."}`.
  3. `cari_produk` → query MySQL → maks 3 kartu produk.
  4. `eskalasi` → tombol "Isi Form Custom" & "Chat Admin via WA".
- Rate limit per sesi (`RateLimiter`), cache jawaban FAQ identik, catat ke `ai_logs`.

**Prompt sistem contoh**
```
Kamu adalah Loopie, asisten belanja toko rajutan handmade Loopie Carry.
Jawab singkat, ramah, Bahasa Indonesia santai.
Info toko: DP {dp}%, estimasi: {estimasi}, revisi: {revisi}, pembatalan: {pembatalan}.
JANGAN menjanjikan harga custom, tanggal jadi pasti, atau status pembayaran.
Jika pertanyaan soal desain custom spesifik atau komplain, set intent "eskalasi".
Balas HANYA JSON sesuai format.
```

**Selesai jika:** "kado rajut buat cewek di bawah 50 ribu warna pastel" menampilkan produk relevan; pertanyaan DP dijawab sesuai settings; pertanyaan di luar konteks memunculkan tombol eskalasi.

### F22a — Log AI
**Pemilik:** Velisa · **Gelombang:** 5 · **Antrean:** #24 · **Butuh:** F06, F20, F21
- Halaman admin Log AI: tabel `ai_logs` (filter fitur & tanggal) + total token per bulan; route `routes/admin/ai-logs.php`.
- Test: JSON AI rusak → fallback berjalan di ketiga fitur AI.

**Selesai jika:** semua fitur AI tercatat di log dan total token per bulan tampil.

### F22b — Uji & Rilis Tahap 2
**Pemilik:** Reyhan · **Gelombang:** 5 · **Antrean:** #25 · **Butuh:** semua fitur Gelombang 5
- Test tambahan (bersama Sabrina & Velisa): signature webhook, idempotensi, mapping status Midtrans.
- Uji regresi memakai Lampiran A (dipimpin Velisa).
- Daftar Midtrans production (dokumen mitra, kategori usaha mikro), ganti key, `MIDTRANS_IS_PRODUCTION=true`, set Notification URL production.
- Deploy ulang ke hosting.

**Selesai jika:** transaksi nyata kecil berhasil dan status berubah otomatis; Lampiran A lolos.

---

## GELOMBANG 6 — Tahap 3 (opsional sesuai waktu)

| No | Fitur | Pemilik |
|---|---|---|
| F23 | Laporan penjualan: grafik 30 hari, produk terlaris, ekspor Excel | Sabrina |
| F24 | Voucher: kode, persen/nominal, min. belanja, masa berlaku, kuota | Sabrina |
| F25 | Ringkasan ulasan publik di detail produk (≥ 10 ulasan) | Velisa |
| F26 | Pratinjau desain custom (warna & motif pada mockup produk) | Fikri |
| F27 | (Opsional) Biteship untuk pickup & label otomatis | Shalwa |

---

## Lampiran A — Checklist Uji Manual

**Pembeli**
- [ ] Beranda, katalog, detail rapi di HP 360 px
- [ ] Opsi produk mengubah total harga dengan benar
- [ ] Ready stock: checkout → bayar lunas → lunas → dikirim → selesai
- [ ] Pre-order: DP 50% → produksi → foto hasil → pelunasan (+ongkir) → kirim → selesai
- [ ] Custom: request → penawaran → setujui → DP → … → selesai
- [ ] Ongkir tampil; saat API mati muncul fallback
- [ ] Pesanan tanpa bayar menjadi kedaluwarsa & stok kembali
- [ ] Kuota pre-order penuh menolak checkout baru
- [ ] Lacak pesanan via kode + HP
- [ ] Tombol WA berisi pesan otomatis yang benar

**Admin**
- [ ] Tambah produk + generator AI + simpan
- [ ] Verifikasi/tolak bukti transfer
- [ ] Transisi status tidak valid ditolak
- [ ] Input resi & kirim update WA
- [ ] Ubah pengaturan langsung berpengaruh ke FAQ, checkout, dan chatbot

**Keamanan**
- [ ] `/admin` tertutup untuk non-admin
- [ ] Bukti transfer tidak bisa diakses lewat URL publik
- [ ] Manipulasi harga/ongkir dari browser tidak berpengaruh
- [ ] Webhook dengan signature salah ditolak
- [ ] API key tidak muncul di source halaman

## Lampiran B — Struktur Folder
"Reyhan → Fikri" = dibuat Reyhan di 0.5, dipelihara Fikri mulai Gelombang 2.
```
AGENTS.md, CLAUDE.md   aturan AI agent (root)
.agent/rules/          penunjuk aturan untuk Antigravity
.github/               pull_request_template.md
app/
  Enums/               ProductType, OrderStatus, PaymentKind, PaymentStatus, CustomRequestStatus   (Reyhan)
  Http/Controllers/    Shop/*, Admin/*, PaymentNotificationController
  Livewire/
    Shop/              Catalog*, ProductOptionPicker (Fikri) · Cart, Checkout, CustomRequest*, Tracking*, Account/* (Shalwa)
    Admin/             Products*, Categories*, Gallery* (Reyhan) · Orders*, Payments*, Dashboard*, Settings* (Sabrina) · AiLogs*, Reviews* (Velisa)
    Ai/                ChatLoopie, ListingGenerator (Velisa)
  Jobs/                GenerateProductListing, SummarizeProductReviews (Velisa) · ExpireUnpaidPayments (Sabrina)
  Models/              (Reyhan)
  Services/            PricingService (Reyhan) · ShippingService, OrderService (Shalwa) · PaymentService (Sabrina) · AI/AiClient (Velisa)
config/                admin-menu.php (Reyhan → Fikri) · rajaongkir.php (Shalwa) · midtrans.php (Sabrina) · ai.php (Velisa)
docs/                  01–04, design-system.md, data-mitra.md, reference/ (screenshot), progress/PROGRESS-<Nama>.md
public/brand/          logo & favicon (Reyhan → Fikri)
resources/
  css/                 app.css (Reyhan → Fikri)
  svg/icons/           ikon kustom Loopie (Reyhan → Fikri)
  views/               layouts/, components/ (Reyhan → Fikri) · shop/, admin/, livewire/ (per pemilik fitur)
routes/
  web.php, admin.php   pemuat otomatis (Reyhan, jangan diedit)
  shop/<fitur>.php     satu file per fitur toko
  admin/<fitur>.php    satu file per fitur admin
tests/Feature/         <Fitur>Test.php per pemilik
```

## Lampiran C — Variabel `.env`
```
APP_NAME="Loopie Carry"
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
DB_DATABASE=loopie_carry
QUEUE_CONNECTION=database
ADMIN_EMAIL=
ADMIN_PASSWORD=
RAJAONGKIR_API_KEY=
RAJAONGKIR_BASE_URL=https://rajaongkir.komerce.id/api/v1
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
MIDTRANS_IS_PRODUCTION=false
AI_PROVIDER=gemini
AI_API_KEY=
AI_MODEL=
```