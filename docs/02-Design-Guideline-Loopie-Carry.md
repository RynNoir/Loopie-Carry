# Design Guideline — Loopie Carry
**Panduan visual & UI untuk website dan dashboard admin · Versi 2.1 (Burgundy & Blush + ikon hybrid)**

Versi ini mengikuti hasil prototipe final (9 layar: Beranda, Katalog, Detail Produk, Pesan Custom, Keranjang, Checkout, Asisten Loopie, Dashboard Admin, Tambah Produk). Simpan screenshot prototipe di `docs/reference/` sebagai acuan visual.

---

## 1. Karakter Desain

**"Butik rajut yang elegan dan hangat."** Kontras antara burgundy pekat dan blush lembut membuat produk rajutan terlihat premium, bukan murahan, tapi tetap terasa ramah untuk Gen Z.

1. **Elegan & hangat** — burgundy sebagai warna utama yang tegas, blush & cream sebagai ruang bernapas.
2. **Produk adalah bintangnya** — foto lifestyle asli (meja kayu, cahaya alami, latar krem); dekorasi UI minimal.
3. **Jelas soal tipe & pembayaran** — pembeli selalu tahu: Ready / Pre-order / Custom, dan berapa yang dibayar sekarang vs nanti.
4. **Ritme section bergantian** — terang (blush) → gelap (burgundy) → terang, supaya halaman panjang tidak monoton.
5. **Mobile-first** — dirancang untuk HP dulu, diperluas ke desktop.

---

## 2. Warna

### 2.1 Palet Utama
| Token | Hex | Penggunaan |
|---|---|---|
| `canvas` | `#F9EEE8` | Latar halaman utama (blush cream) |
| `surface` | `#FFFFFF` | Kartu, modal, panel form |
| `mist` | `#F2DCD6` | Panel lembut: hero, info banner, chip terpilih, badge Custom, header tabel, panel AI |
| `burgundy` | `#48121D` | **Warna utama**: tombol, heading, harga, ikon aktif, sidebar admin, footer, section gelap |
| `burgundy-deep` | `#351019` | Section paling gelap (banner custom), item aktif sidebar, hover tombol |
| `rose` | `#B77C7C` | Aksen sekunder: bagian bawah logo, grafik/bar, tagline, ilustrasi |
| `ink` | `#392321` | Teks isi utama (nama produk, isi form) |
| `muted` | `#6B5A5C` | Teks sekunder, subjudul, placeholder, estimasi |
| `line` | `#D8BBA9` | Border kartu, divider, outline chip & input |
| `line-soft` | `#EBE0DB` | Garis tabel, track progress bar |

### 2.2 Label Tipe Produk
| Tipe | Latar | Teks |
|---|---|---|
| Ready | `#C1ECDC` | `#274E42` |
| Pre-order | `#FDEBD0` | `#7A4B12` |
| Custom | `#F2DCD6` | `#48121D` |

### 2.3 Status Pembayaran & Pesanan
| Status | Latar | Teks | Contoh |
|---|---|---|---|
| Sukses | `#C1ECDC` | `#274E42` | Lunas, Selesai |
| DP / Menunggu | `#FDEBD0` | `#7A4B12` | DP, Menunggu DP, Menunggu Pelunasan |
| Proses | `#F2DCD6` | `#48121D` | Pending, Diproduksi, Dikemas, Dikirim |
| Bahaya | `#FFDAD6` | `#BA1A1A` | Expired, Dibatalkan, Ditolak |

Status pesanan di tabel admin boleh tampil sebagai teks biasa (`ink`); status **pembayaran** selalu memakai badge.

### 2.4 Ritme Latar Section (Beranda)
| Section | Latar | Teks |
|---|---|---|
| Header & navigasi | `canvas` + garis bawah `line` | `burgundy` |
| Hero | `mist` | `burgundy` |
| Kategori | `canvas` | `burgundy` |
| Produk Favorit | `burgundy` | putih / `canvas` (kartu tetap putih) |
| Banner Pesan Custom | `burgundy-deep` | putih |
| Galeri "Dibuat dengan Sepenuh Hati" | `canvas` | `burgundy` |
| Testimoni "Kata Mereka" | `mist` | `burgundy` |
| Footer | `burgundy` | `canvas` |

### 2.5 Aturan Kontras
- Di atas `canvas`, `surface`, `mist`: teks `burgundy`, `ink`, atau `muted`.
- Di atas `burgundy` / `burgundy-deep`: teks putih atau `canvas`; teks sekunder `mist`.
- `rose` **tidak** dipakai untuk teks kecil di atas putih (kontras < 4.5:1) — hanya untuk teks ≥ 14 px tebal/kapital (tagline) atau elemen grafis.
- Bintang rating memakai `burgundy`, bukan kuning.

---

## 3. Tipografi

| Peran | Font | Ukuran (mobile / desktop) | Bobot |
|---|---|---|---|
| Display (hero) | **Fraunces** | 36 / 56 px | 700, letter-spacing -1% |
| H1 judul halaman | Fraunces | 28 / 40 px | 700 |
| H2 judul section | Fraunces | 24 / 32 px | 700 |
| H3 judul kartu/panel | Fraunces | 20 / 24 px | 700 |
| Body | **DM Sans** | 15 / 16 px | 400 |
| Body kecil / meta | DM Sans | 13 / 14 px | 400–500 |
| Label, tombol, chip | DM Sans | 14 / 15 px | 700 |
| Overline (mis. "LAYANAN CUSTOM HANDMADE") | DM Sans | 12 px, kapital, tracking 6% | 700 |
| Harga | DM Sans | 16–20 px | 700, `burgundy` |
| Harga besar (detail, total) | Fraunces | 24–32 px | 700, `burgundy` |
| Angka statistik admin | Fraunces | 40 px | 700 |
| Kode pesanan (`#LC-2041`, `#REQ-104`) | **DM Mono** | 13 px | 500 |

- Line-height: heading 1.1–1.2, body 1.6.
- Google Fonts: `Fraunces:opsz,wght@9..144,600;9..144,700`, `DM Sans:wght@400;500;700`, `DM Mono:wght@500`.

---

## 4. Spasi, Grid & Bentuk

- **Skala spasi (px):** 4 · 8 · 12 · 16 · 20 · 24 · 32 · 48 · 64 · 96.
- **Padding section:** 48 px (mobile) · 80 px (desktop) vertikal.
- **Lebar konten maks:** 1200 px; padding samping 16 / 24 / 40 px.
- **Grid produk:** 2 kolom (mobile) · 3 (tablet) · 4 (desktop); gap 12 / 16 / 24 px.
- **Radius:**
  - input & chip opsi besar: 16 px;
  - kartu & panel: 24 px;
  - foto produk di detail: 24 px;
  - tombol, chip, badge: `full` (pill).
- **Border lebih utama daripada bayangan:** kartu = latar putih + border 1 px `line`. Bayangan hanya untuk elemen mengambang (tombol "Tanya Loopie", dropdown): `0 8px 24px rgba(72,18,29,0.18)`.

### Breakpoints
| Nama | Lebar |
|---|---|
| Mobile | < 640 px |
| Tablet (`sm`/`md`) | 640–1023 px |
| Desktop (`lg`) | ≥ 1024 px |

---

## 5. Logo & Identitas

File ada di `public/brand/` (sudah termasuk di starter kit).

### 5.1 Konsep
Simbol Loopie dibentuk dari dua unsur rajut:
- **Batang "l" = jarum hakpen (crochet hook)** — ujung atasnya melengkung seperti kait hakpen.
- **Dua oval = simbol tusuk rantai (chain stitch)** — simbol standar di pola rajut, sekaligus membaca **"loo"** dari *Loopie*.

Jadi logo bercerita: *hakpen yang sedang membuat rajutan*. Tidak memakai ikon generik (bola benang, gelembung chat, stiker).

### 5.2 File
| File | Penggunaan |
|---|---|
| `loopie-logo-horizontal.svg` | **Logo utama** — header website, dokumen, latar terang |
| `loopie-logo-horizontal-reverse.svg` | Di atas burgundy: footer, sidebar admin, section gelap |
| `loopie-logo-horizontal-mono.svg` | Satu warna (cetak, stempel, label kemasan) |
| `loopie-logo-tagline.svg` | Dengan tagline — banner, kartu nama, kemasan |
| `loopie-logo-stacked.svg` | Versi bertumpuk — halaman login, profil medsos, stiker kemasan |
| `loopie-mark.svg` / `-mono` / `-reverse` | Simbol saja — avatar Loopie, watermark foto, ruang sempit |
| `favicon.svg`, `favicon-32.png`, `apple-touch-icon.png`, `icon-512.png` | Ikon tab browser & layar beranda HP |
| `docs/reference/loopie-logo-preview.png` | Lembar contoh semua varian |
| `resources/svg/icons/` | 11 ikon kustom Loopie (lihat §6.4) |

Wordmark sudah diubah menjadi path (tidak butuh font terpasang).

### 5.3 Warna Logo
| Latar | Batang & wordmark | Oval (tusuk rantai) |
|---|---|---|
| Terang (`canvas`, `surface`, `mist`) | `burgundy #48121D` | `rose #B77C7C` |
| Gelap (`burgundy`, `burgundy-deep`) | `canvas #F9EEE8` | `mist #F2DCD6` |
| Satu warna | `burgundy` seluruhnya | — |

### 5.4 Aturan Pakai
- **Ruang kosong** di sekeliling logo minimal setinggi satu oval.
- **Ukuran minimum:** logo horizontal 120 px lebar; simbol 24 px; di bawah 24 px gunakan `favicon.svg`.
- **Header website:** logo horizontal tinggi 32 px (mobile) / 40 px (desktop).
- **Sidebar admin:** logo reverse + teks "Admin" kecil (DM Sans 700, `mist`) di sampingnya.
- **Avatar asisten Loopie:** `loopie-mark-reverse.svg` di dalam lingkaran `burgundy` 36–40 px.
- **Jangan:**
  - mengganti warna di luar tabel 5.3;
  - menambah bayangan, gradasi, atau outline;
  - memasukkan logo ke gelembung chat/stiker;
  - memutar, meregangkan, atau menyusun ulang huruf;
  - menaruh di atas foto ramai tanpa latar polos;
  - memakai emoji 🧶 sebagai pengganti logo.

---

## 6. Ikon, Ilustrasi & Fotografi

### 6.1 Sistem Ikon Hybrid
Website memakai **dua sumber ikon** yang digambar dengan gaya sama (garis 2 px pada kanvas 24 px, ujung & sudut membulat):

| Jenis | Sumber | Dipakai untuk |
|---|---|---|
| **Ikon UI umum** | **Material Symbols Rounded** (weight 400, grade 0, optical size 24) | Navigasi, aksi, form, status, menu admin, notifikasi, lokasi, dll. |
| **Ikon khas Loopie** | SVG kustom di `resources/svg/icons/` (11 ikon, bergaya logo) | Kategori produk, tipe produk, menu Pesan Custom, estimasi pengerjaan |
| **Logo pihak ketiga** | File resmi masing-masing brand | WhatsApp, Instagram, TikTok, logo kurir, logo metode bayar |

Material Symbols **Rounded** dipilih (bukan Outlined) karena ujung garisnya membulat seperti logo Loopie.

**Cara pasang**
- Material Symbols: `<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,400,0..1,0" rel="stylesheet">` lalu `<span class="material-symbols-rounded">location_on</span>`. Bungkus dalam Blade component `<x-icon name="location_on" />`.
- Ikon kustom: file ada di `resources/svg/icons/`, panggil lewat `<x-icon.loopie name="kategori-tas" />` yang menyisipkan SVG inline. Semua ikon kustom memakai `stroke="currentColor"`, jadi warnanya mengikuti kelas teks (`text-burgundy`, `text-white`, dst.).

### 6.2 Aturan Umum
| Aturan | Ketentuan |
|---|---|
| Ukuran | 16 px (dalam badge/teks kecil) · **20 px** (tombol, input, chip, tabel) · **24 px** (navigasi, header, sidebar) · 32–40 px (empty state, kartu kategori kosong) |
| Warna default | `burgundy` di latar terang; `canvas`/putih di latar gelap; `muted` untuk ikon pendukung (placeholder input, meta) |
| State **tidak aktif** | Garis (FILL 0) |
| State **aktif / terpilih** | Isi (FILL 1) — mis. ♡ wishlist tersimpan, menu bottom nav aktif, bintang rating |
| Jarak ikon–teks | 8 px (tombol, menu), 6 px (badge, meta) |
| Ikon tanpa teks | Wajib `aria-label` (mis. tombol keranjang, notifikasi, hapus) dan area sentuh ≥ 44 px |
| Larangan | Mencampur set ikon lain (Font Awesome, Heroicons, emoji) · mengganti warna di luar palet · memakai ikon kustom untuk fungsi UI umum |

### 6.3 Daftar Ikon per Fungsi (Material Symbols Rounded)
**Navigasi & header**
| Fungsi | Ikon |
|---|---|
| Beranda | `home` |
| Katalog | `storefront` |
| Pesan Custom | **kustom** `pesan-custom` |
| Pesanan saya / lacak | `receipt_long` |
| Akun | `person` |
| Cari | `search` |
| Keranjang (+ badge jumlah) | `shopping_bag` |
| Notifikasi (+ titik `rose`) | `notifications` |
| Menu (drawer mobile) | `menu` |
| Kembali | `arrow_back` |
| Tutup | `close` |
| Breadcrumb / stepper | `chevron_right` |
| Buka/tutup accordion & dropdown | `expand_more` |

**Produk & belanja**
| Fungsi | Ikon |
|---|---|
| Wishlist | `favorite` (FILL 0 → 1 saat tersimpan) |
| Rating | `star` (FILL 1, `burgundy`) |
| Filter / urutkan | `tune` / `sort` |
| Tambah / kurangi jumlah | `add` / `remove` |
| Hapus item | `delete` |
| Panduan ukuran | `straighten` |
| Perawatan rajutan | `dry_cleaning` |
| Estimasi pengerjaan | **kustom** `estimasi-pengerjaan` |
| Kategori (kartu, chip, menu) | **kustom** `kategori-*` (6 ikon) |
| Label tipe produk (opsional di badge) | **kustom** `tipe-ready`, `tipe-preorder`, `tipe-custom` |

**Checkout, pengiriman & pembayaran**
| Fungsi | Ikon |
|---|---|
| Alamat / lokasi | `location_on` |
| Ubah | `edit` |
| Kurir / pengiriman | `local_shipping` |
| Paket / dikemas | `package_2` |
| Nomor resi (salin) | `content_copy` |
| Pembayaran | `payments` |
| QRIS | `qr_code_2` |
| Virtual account / transfer | `account_balance` |
| E-wallet | `account_balance_wallet` |
| Pembayaran aman | `lock` |
| Batas waktu bayar | `timer` |
| Upload bukti / gambar | `upload` / `add_photo_alternate` |
| Tanggal dibutuhkan | `calendar_month` |

**Status & pemberitahuan** (ikon + warna mengikuti §2.3)
| Status | Ikon | Warna ikon |
|---|---|---|
| Sukses / lunas / selesai | `check_circle` | `#274E42` |
| Menunggu / DP / pending | `schedule` | `#7A4B12` |
| Diproses / diproduksi | `autorenew` | `burgundy` |
| Dikirim | `local_shipping` | `burgundy` |
| Gagal / expired / batal | `cancel` | `#BA1A1A` |
| Peringatan (kuota penuh, ongkir gagal) | `warning` | `#7A4B12` |
| Informasi (banner info) | `info` | `burgundy` |

**Asisten Loopie & AI**
| Fungsi | Ikon |
|---|---|
| Avatar Loopie | **simbol logo** `loopie-mark-reverse.svg` di lingkaran `burgundy` (bukan ikon) |
| Tombol "Tanya Loopie" | simbol logo + teks |
| Kirim pesan | `send` |
| Fitur AI (Buat dengan AI, Ringkasan Ulasan AI, Log AI) | `auto_awesome` |

**Sidebar admin**
| Menu | Ikon |
|---|---|
| Dashboard | `dashboard` |
| Produk | `inventory_2` |
| Kategori | `category` |
| Request Custom | **kustom** `pesan-custom` |
| Pesanan | `receipt_long` |
| Pembayaran | `payments` |
| Pengiriman & Resi | `local_shipping` |
| Galeri | `photo_library` |
| Ulasan | `reviews` |
| Laporan | `bar_chart` |
| Log AI | `auto_awesome` |
| Pengaturan | `settings` |
| Keluar | `logout` |

Ikon baru di luar daftar ini boleh ditambahkan dari Material Symbols Rounded, lalu dicatat di tabel ini lewat Pull Request.

### 6.4 Ikon Kustom Loopie (`resources/svg/icons/`)
| File | Fungsi |
|---|---|
| `kategori-gantungan-kunci.svg` | Kategori Gantungan Kunci |
| `kategori-sarung-tumbler.svg` | Kategori Sarung Tumbler |
| `kategori-tas.svg` | Kategori Tas |
| `kategori-kupluk-peci.svg` | Kategori Kupluk & Peci |
| `kategori-sarung-kipas.svg` | Kategori Sarung Kipas |
| `kategori-karpet-bunga.svg` | Kategori Karpet Bunga |
| `tipe-ready.svg` | Tipe Ready stock |
| `tipe-preorder.svg` | Tipe Pre-order |
| `tipe-custom.svg` | Tipe Custom |
| `pesan-custom.svg` | Menu "Pesan Custom" (pembeli) & "Request Custom" (admin) — turunan simbol logo |
| `estimasi-pengerjaan.svg` | Info estimasi pengerjaan di detail produk & keranjang |

Contoh semua ikon ada di `docs/reference/loopie-icons-preview.png`. Ikon kategori dipakai di chip filter, menu, dan tampilan tanpa foto; kartu kategori di beranda tetap memakai **foto produk**.

### 6.5 Logo Pihak Ketiga
- **WhatsApp, Instagram, TikTok:** pakai glyph resmi satu warna (`burgundy` di latar terang, `canvas` di footer). Jangan digambar ulang. Tombol "Tanya via WA" boleh tanpa logo WA (cukup teks) mengikuti prototipe.
- **Kurir (JNE, J&T, SiCepat, POS) & metode bayar (QRIS, GoPay, ShopeePay, bank):** pakai logo resmi berwarna asli, tinggi 20–24 px, di atas latar putih. Bila logo belum tersedia, tampilkan nama teks seperti di prototipe.

### 6.6 Ilustrasi & Dekorasi
- Maksimal satu aksen dekoratif per section (mis. ikon kustom kecil di overline "LAYANAN CUSTOM HANDMADE").
- Empty state memakai simbol Loopie mono (§7.11), bukan ilustrasi stok.
- Tidak memakai emoji sebagai ikon fungsi (emoji 👋 hanya boleh di sapaan teks).

### 6.7 Fotografi Produk
- Wajib **foto asli** produk mitra (bukan buatan AI).
- Gaya: lifestyle hangat, meja kayu/linen, latar krem/beige, cahaya alami dari samping.
- Rasio: **1:1** kartu katalog & favorit · **4:5** foto utama detail · **16:9** banner & galeri.
- Minimal 3 foto per produk: utuh, detail tusukan, saat dipakai.
- Upload dikonversi ke WebP, lebar maks 1600 px.

---

## 7. Komponen

### 7.1 Tombol
| Varian | Gaya | Penggunaan |
|---|---|---|
| Primary | Latar `burgundy`, teks putih 700, pill, tinggi 48 px (40 px di tabel/kartu) | Tambah ke Keranjang, Checkout, Bayar Sekarang, Kirim Request, Lihat Produk |
| Secondary | Latar putih, border 1.5 px `burgundy`, teks `burgundy` | Tanya via WA, Simpan Draf, Tanya Admin, Buat Pesanan Custom |
| On-dark | Latar `canvas`, teks `burgundy` | Tombol di section burgundy (Ajukan Pesanan Custom) |
| Soft | Latar `mist`, teks `burgundy` | + Tambah Opsi, aksi ringan |
| Danger | Latar `#BA1A1A`, teks putih | Hapus, Tolak (admin) |
| Disabled | Opacity 40% | — |

Hover primary → `burgundy-deep`. Ikon (jika ada) di kiri teks. Target sentuh min 44 px.

### 7.2 Kartu Produk
```
┌─────────────────────┐
│ [Pre-order]     (♡) │  ← badge tipe kiri-atas, tombol wishlist putih bulat kanan-atas
│     [foto 1:1]      │
├─────────────────────┤
│ Sarung Tumbler      │  ← DM Sans 700, ink, maks 2 baris
│ Rajut Jinjing       │
│ Rp55.000            │  ← DM Sans 700, burgundy
│ [  Lihat Produk  ]  │  ← tombol primary lebar penuh, 40 px
└─────────────────────┘
```
Latar putih, radius 24 px, border `line`, foto tanpa padding (menempel tepi atas).

### 7.3 Chip
- **Filter kategori:** pill putih + border `line`, teks `ink` 700. **Aktif:** latar `burgundy`, teks putih.
- **Filter tipe:** pill berwarna sesuai tabel 2.2 (Ready / Pre-order / Custom).
- **Opsi produk & warna:** pill/kotak putih + border `line`. **Terpilih:** latar `mist` + border 1.5 px `burgundy`.
- Harga tambahan tampil di dalam chip: `Tali Panjang / Selempang (+Rp5.000)`.
- **Quick reply chatbot:** pill `mist` + border `line`, teks `burgundy` 700.

### 7.4 Input Form
- Tinggi 52 px, radius 16 px, latar `canvas`, border 1 px `line`, teks `ink`, placeholder `muted`.
- Fokus: border `burgundy` + ring `mist` 3 px.
- Label di atas input: DM Sans 700 15 px `ink`.
- Upload: kotak `border-dashed` `line` di atas `canvas`, ikon upload, teks "Ketuk untuk unggah foto inspirasi (JPG/PNG)", thumbnail radius 12 px.
- Checkbox persetujuan: bulat terisi `burgundy` dengan centang putih.

### 7.5 Banner Info
Latar `mist`, border 1 px `line`, radius 16 px, ikon info/jam `burgundy`, teks DM Sans 700 14 px `burgundy`.
Contoh: "Estimasi pengerjaan 4–7 hari · DP 50%", "Item pre-order dibayar DP 50% dulu.", "Admin akan mengirimkan penawaran harga dalam 1x24 jam."

### 7.6 Ringkasan Pembayaran (Keranjang & Checkout)
```
Ringkasan Pesanan                   ← Fraunces 700
Subtotal produk          Rp112.000  ← muted / ink
Ongkir (SiCepat REG)      Rp16.000
──────────────────────────────────
Total pesanan            Rp128.000  ← ink 700
┌────────────────────────────────┐
│ Bayar sekarang (DP 50%) Rp55.000│ ← blok burgundy, teks putih; angka Fraunces 700
│ Pelunasan nanti         Rp73.000│
└────────────────────────────────┘
[    Bayar Sekarang · Rp55.000    ]  ← primary lebar penuh
```
Desktop: ringkasan di kolom kanan (sticky). Mobile: sticky di bawah layar.

### 7.7 Stepper & Timeline
- **Stepper checkout:** teks `Alamat › Pengiriman › Pembayaran`, langkah aktif digaris bawahi `burgundy`.
- **Progress request custom:** lingkaran `burgundy` + centang putih untuk langkah selesai; langkah aktif lingkaran `burgundy` dengan ikon; garis penghubung `line`.
- **Timeline pesanan:** vertikal; selesai = titik `burgundy`; aktif = titik `burgundy` + cincin `mist`; berikutnya = titik `line`.

### 7.8 Pilihan Kurir & Metode Bayar
- Kartu putih radius 20 px, border `line`, radio di kiri, harga kanan.
- **Terpilih:** latar `mist` + border 1.5 px `burgundy`, radio terisi.
- Metode bayar: grid kotak (QRIS, Virtual Account, GoPay, ShopeePay) dengan aturan terpilih yang sama; di bawahnya ikon gembok + "Pembayaran aman via Midtrans." (`muted`).

### 7.9 Navigasi
- **Header desktop:** logo kiri · menu tengah (Beranda, Katalog, Pesan Custom, Tentang Kami; aktif = garis bawah) · ikon cari, keranjang (badge bulat `burgundy` berisi angka putih), akun di kanan. Garis bawah header `line`.
- **Header mobile:** logo kiri, ikon cari & keranjang kanan; halaman turunan memakai tombol kembali (←) + judul tengah (mis. "Keranjang Belanja (2)").
- **Bottom nav mobile:** Beranda · Katalog · Custom · Pesanan · Akun; latar putih, border atas `line`; aktif `burgundy`, tidak aktif `muted`.

### 7.10 Asisten Loopie (Chat)
- **Tombol mengambang:** pill `burgundy`, ikon simbol Loopie (reverse) + teks "Tanya Loopie", bayangan mengambang, kanan bawah (di atas bottom nav di mobile).
- **Header panel:** latar `burgundy`, tombol kembali, avatar (simbol Loopie reverse di lingkaran `burgundy-deep` dengan border `mist`), nama "Loopie", status "● Asisten Belanja AI · Online" (titik hijau `#C1ECDC`).
- **Bubble Loopie:** putih, border `line`, radius 20 px, avatar kecil di kiri.
- **Bubble pengguna:** `burgundy`, teks putih, rata kanan.
- **Kartu produk di chat:** putih, foto 3:2, nama, harga, tombol primary "Lihat"; scroll horizontal.
- **Eskalasi:** tombol primary "Isi Form Custom" + secondary "Chat Admin via WA".
- **Input:** pill `canvas` + border `line`; tombol kirim bulat `burgundy`. Disclaimer di atas input (13 px, `muted`): "Loopie bisa keliru. Harga & jadwal final dikonfirmasi admin."

### 7.11 Toast & Empty State
- Toast atas-tengah, 3 detik; sukses latar `#C1ECDC`, error `#FFDAD6`.
- Empty state: simbol Loopie mono (48 px, opacity 40%) + kalimat ramah + tombol. Contoh: "Keranjangmu masih kosong." → [Lihat Katalog].

---

## 8. Panduan Halaman

| Halaman | Catatan desain |
|---|---|
| Beranda | Hero `mist`: overline badge "100% Rajutan Tangan Indonesia", judul Fraunces besar, 2 tombol (primary + secondary), foto lifestyle radius 24 px di kanan. Kategori = kartu foto kecil + nama. Produk Favorit di section `burgundy`. Banner custom `burgundy-deep` dengan foto benang. Galeri scroll horizontal dengan caption "Custom Shoulder Bag — Kak Tania". Testimoni kartu putih + bintang burgundy. Footer `burgundy` 3 kolom. |
| Katalog | Judul Fraunces + jumlah produk; search pill kanan; chip kategori; baris "Tipe:" + "Urutkan:" dropdown; divider `line`; grid kartu. |
| Detail produk | Desktop 2 kolom (foto kiri, info kanan). Rating → judul Fraunces → harga Fraunces → banner info estimasi → grup opsi → accordion (Deskripsi, Perawatan, Ulasan) → baris aksi (♡ · Tanya via WA · Tambah ke Keranjang). Mobile: aksi jadi sticky bar bawah. |
| Pesan Custom | Panel hero `mist` (overline + judul + info 1x24 jam) → kartu form putih → "Request Custom Saya" (kartu dengan progress 3 langkah, estimasi harga Fraunces, tombol Tanya Admin + Setujui & Bayar DP). |
| Keranjang | Banner info DP → kartu item (foto, nama, opsi `muted`, badge tipe, harga, stepper qty pill `canvas`, ikon hapus) → ringkasan kanan. |
| Checkout | Stepper → kartu alamat (link "Ubah") → "Pilih Pengiriman" → "Metode Pembayaran" + checkbox kebijakan → ringkasan kanan (§7.6). |
| Lacak / Detail pesanan | Timeline (§7.7), kartu foto hasil, kartu pembayaran (DP / pelunasan + tombol), kartu pengiriman (resi + salin). |
| FAQ & Kebijakan | Accordion; angka penting di banner info `mist`. |

---

## 9. Dashboard Admin

- **Sidebar** 320 px desktop, latar `burgundy`, logo reverse + "Admin". Menu: ikon + teks `canvas` 700; **aktif** = latar `burgundy-deep` radius 16 px; badge jumlah (mis. Request Custom) latar `mist` teks `burgundy`.
- **Topbar:** putih, judul halaman Fraunces 700 (`burgundy`) atau sapaan "Halo, Kak [Nama] 👋", tanggal `muted`, tombol notifikasi bulat `mist`, avatar inisial bulat `burgundy`.
- **Konten:** latar `canvas`; kartu putih radius 24 px border `line`.
- **Kartu statistik:** label DM Sans 700 13 px `ink`, angka Fraunces 40 px `burgundy`, keterangan "+18% bulan ini" 700 13 px.
- **Grafik:** garis `burgundy` 2 px dengan titik akhir; bar produk terlaris bergantian `burgundy` / `rose` / `#D8BBA9`, track `line-soft`.
- **Tabel:** header latar `mist`, teks kapital 700 13 px; baris dipisah `line-soft`; kode pakai DM Mono; badge status pembayaran (§2.3).
- **Panel AI** ("✨ Buat dengan AI", "Ringkasan Ulasan AI"): latar `mist`, border `line`, ikon sparkle `burgundy`, tombol primary "Generate Deskripsi"/"Lihat Detail", catatan `muted`: "Periksa dan edit hasil AI sebelum disimpan."
- **Form produk:** kartu foto (foto utama diberi label "Utama" + border `burgundy`), kartu data, kartu "Opsi Variasi Produk" (grup opsi di panel `canvas` dengan chip). Bar aksi bawah sticky: Simpan Draf (secondary) + Publikasikan (primary).
- Di HP, sidebar menjadi drawer.

---

## 10. Gerak & Animasi

- Durasi 150–250 ms, easing `cubic-bezier(0.2, 0, 0, 1)`.
- Hover kartu produk: foto zoom 1.03; tombol: warna ke `burgundy-deep`.
- Chip/opsi terpilih: transisi warna latar & border 150 ms.
- Panel chat & drawer: slide + fade 200 ms.
- Hormati `prefers-reduced-motion` (matikan zoom & slide).

---

## 11. Microcopy & Nada Bahasa

- Sapaan "kamu", santai dan sopan; panggilan admin ke pelanggan "Kak".
- Tombol memakai kata kerja: "Tambah ke Keranjang", "Bayar Sekarang", "Ajukan Pesanan Custom", "Kirim Request", "Setujui & Bayar DP".
- Uang: `Rp35.000` (titik ribuan); ringkasan admin boleh `Rp8,45 jt`.
- Tanggal: `7 Desember 2026` (admin) / `24 Nov 2026` (ringkas); waktu `14.30 WIB`.

| Situasi | Contoh |
|---|---|
| Sapaan chatbot | "Hai! Aku Loopie. Siap bantu kamu menemukan rajutan favorit!" |
| Tambah ke keranjang | "Yay, masuk keranjang!" |
| Menunggu DP | "Bayar DP sebelum 25 Nov 2026, 14.30 WIB ya, biar pesananmu langsung kami rajut." |
| Foto hasil terkirim | "Pesananmu sudah jadi! Cek fotonya, lalu lakukan pelunasan." |
| Error ongkir | "Ongkir belum bisa dihitung. Tenang, admin akan mengonfirmasinya." |
| Kuota penuh | "Kuota pre-order minggu ini sudah penuh. Coba lagi minggu depan, ya!" |

---

## 12. Aksesibilitas

- Kontras teks min 4.5:1 (lihat §2.5); teks putih di `burgundy` ≈ 15:1.
- Semua foto punya `alt` deskriptif ("Sarung tumbler rajut pink dengan tali selempang burgundy").
- Fokus keyboard terlihat: input memakai ring `mist` 3 px + border `burgundy`; tombol dan tautan memakai garis luar 2 px `burgundy` berjarak 2 px (`canvas` di latar gelap).
- Status tidak hanya dari warna: badge selalu berteks; opsi terpilih juga berubah border.
- Target sentuh min 44 × 44 px.

---

## 13. Konfigurasi Tailwind

### Tailwind v4 (`resources/css/app.css`)
```css
@import "tailwindcss";
@import url("https://fonts.googleapis.com/css2?family=DM+Mono:wght@500&family=DM+Sans:wght@400;500;700&family=Fraunces:opsz,wght@9..144,600;9..144,700&display=swap");

@theme {
  --color-canvas: #F9EEE8;
  --color-surface: #FFFFFF;
  --color-mist: #F2DCD6;
  --color-burgundy: #48121D;
  --color-burgundy-deep: #351019;
  --color-rose: #B77C7C;
  --color-ink: #392321;
  --color-muted: #6B5A5C;
  --color-line: #D8BBA9;
  --color-line-soft: #EBE0DB;
  --color-ready-bg: #C1ECDC;   --color-ready-fg: #274E42;
  --color-preorder-bg: #FDEBD0; --color-preorder-fg: #7A4B12;
  --color-danger-bg: #FFDAD6;  --color-danger-fg: #BA1A1A;

  --font-display: "Fraunces", serif;
  --font-sans: "DM Sans", ui-sans-serif, system-ui, sans-serif;
  --font-mono: "DM Mono", ui-monospace, monospace;

  --radius-input: 16px;
  --radius-card: 24px;
  --shadow-float: 0 8px 24px rgba(72, 18, 29, 0.18);
}

@layer components {
  .btn-primary   { @apply inline-flex items-center justify-center gap-2 h-12 px-6 rounded-full bg-burgundy text-white font-bold hover:bg-burgundy-deep transition; }
  .btn-secondary { @apply inline-flex items-center justify-center gap-2 h-12 px-6 rounded-full bg-white border-[1.5px] border-burgundy text-burgundy font-bold hover:bg-mist transition; }
  .btn-soft      { @apply inline-flex items-center gap-2 h-10 px-5 rounded-full bg-mist text-burgundy font-bold; }
  .card          { @apply bg-surface rounded-card border border-line; }
  .input         { @apply w-full h-13 px-5 rounded-input bg-canvas border border-line text-ink placeholder:text-muted focus:border-burgundy focus:ring-4 focus:ring-mist outline-none; }
  .chip          { @apply inline-flex items-center h-10 px-5 rounded-full bg-white border border-line text-ink text-sm font-bold; }
  .chip-active   { @apply bg-burgundy border-burgundy text-white; }
  .option        { @apply rounded-input bg-white border border-line px-4 py-3 text-sm font-bold text-ink; }
  .option-selected { @apply bg-mist border-[1.5px] border-burgundy; }
  .badge         { @apply inline-flex items-center px-3 py-1 rounded-full text-xs font-bold; }
  .info-banner   { @apply flex items-center gap-3 rounded-input bg-mist border border-line px-5 py-4 text-sm font-bold text-burgundy; }
  .heading       { @apply font-display font-bold text-burgundy tracking-tight; }
}
```
> Bila memakai Tailwind v3, pindahkan token di atas ke `theme.extend` di `tailwind.config.js` dengan nama yang sama.

---

## 14. Referensi & Prioritas

Urutan prioritas bila ada perbedaan:
1. **Design Guideline ini** — warna, font, logo, komponen, microcopy, aksesibilitas.
2. **Screenshot prototipe di `docs/reference/`** — tata letak dan proporsi tiap halaman.
3. **`docs/design-system.md`** (hasil skill UI/UX Pro Max) — gaya efek, pola layout tambahan, checklist UX; tidak boleh mengganti token di guideline ini.

Catatan perbedaan dari prototipe: ikon logo di prototipe diganti logo Loopie baru (§5), dan avatar chatbot memakai simbol Loopie, bukan ikon generik.
