# Design System — Loopie Carry
**Arah gaya, pola layout, animasi, dan checklist UX untuk membangun tampilan (hasil Langkah 0.4)**

Dokumen ini **melengkapi** `docs/02-Design-Guideline-Loopie-Carry.md` dan tidak menggantikannya. Bila berbeda, urutannya: Design Guideline → screenshot `docs/reference/` → dokumen ini.

Singkatan **DG §x** berarti Design Guideline bagian x.

---

## 1. Gaya Terpilih

**"Butik rajut hangat"**: gaya *Nature Distilled* dari UI/UX Pro Max (hangat, kesan buatan tangan, tenang), memakai warna burgundy & blush milik Loopie Carry.

**Alasan**
- **Cocok dengan produknya.** Rajutan dijual lewat tekstur dan kehangatan, jadi foto yang menonjol dan antarmuka yang tenang.
- **Ringan.** Tidak butuh efek berat, jadi tetap cepat di HP dan jaringan 4G.
- **Aman untuk keterbacaan.** Kontras tinggi, tanpa kaca buram atau teks di atas gradasi.

**Yang diambil dari gaya ini**

| Unsur | Penerapan di Loopie Carry |
|---|---|
| Kehangatan | Latar `canvas` dan `mist`, bukan putih polos sehalaman |
| Kesan buatan tangan | Dari foto asli, ikon kustom, dan bahasa yang ramah; bukan dari tekstur buatan |
| Bentuk lembut | Sudut 16 px, 24 px, dan pill secara konsisten |
| Ketenangan | Banyak ruang kosong, satu ajakan utama per section, gerak secukupnya |

---

## 2. Token Final

Disalin dari DG §2–§4 dan §13. **Jangan diubah di sini**; perubahan hanya lewat Design Guideline.

### 2.1 Warna
| Token | Hex | Token | Hex |
|---|---|---|---|
| `canvas` | `#F9EEE8` | `rose` | `#B77C7C` |
| `surface` | `#FFFFFF` | `ink` | `#392321` |
| `mist` | `#F2DCD6` | `muted` | `#6B5A5C` |
| `burgundy` | `#48121D` | `line` | `#D8BBA9` |
| `burgundy-deep` | `#351019` | `line-soft` | `#EBE0DB` |

| Pasangan | Latar | Teks | Dipakai untuk |
|---|---|---|---|
| `ready` | `#C1ECDC` | `#274E42` | Tipe Ready; status sukses |
| `preorder` | `#FDEBD0` | `#7A4B12` | Tipe Pre-order; status DP/menunggu |
| `mist` + `burgundy` | `#F2DCD6` | `#48121D` | Tipe Custom; status proses |
| `danger` | `#FFDAD6` | `#BA1A1A` | Status bahaya |

Nama warna dari Enum (0.3) ke token:

| `color()` di Enum | Token |
|---|---|
| `success`, `ready` | `ready` |
| `waiting`, `preorder` | `preorder` |
| `process`, `custom` | `mist` + `burgundy` |
| `danger` | `danger` |

### 2.2 Tipografi
| Peran | Font | Mobile / desktop | Bobot |
|---|---|---|---|
| Display (hero) | Fraunces | 36 / 56 px | 700, letter-spacing -1% |
| H1 | Fraunces | 28 / 40 px | 700 |
| H2 | Fraunces | 24 / 32 px | 700 |
| H3 | Fraunces | 20 / 24 px | 700 |
| Body | DM Sans | 15 / 16 px | 400 |
| Body kecil | DM Sans | 13 / 14 px | 400–500 |
| Label, tombol, chip | DM Sans | 14 / 15 px | 700 |
| Overline | DM Sans | 12 px, kapital, tracking 6% | 700 |
| Harga | DM Sans | 16–20 px | 700 |
| Harga besar | Fraunces | 24–32 px | 700 |
| Angka statistik | Fraunces | 40 px | 700 |
| Kode pesanan | DM Mono | 13 px | 500 |

Line-height: heading 1.1–1.2, body 1.6.

### 2.3 Bentuk, spasi, bayangan
| Hal | Nilai |
|---|---|
| Skala spasi | 4 · 8 · 12 · 16 · 20 · 24 · 32 · 48 · 64 · 96 px |
| Padding section (vertikal) | 48 px mobile · 80 px desktop |
| Lebar konten maks | 1200 px; padding samping 16 / 24 / 40 px |
| Radius | Input & opsi 16 px · kartu, panel & foto detail 24 px · tombol, chip & badge pill |
| Bayangan | Hanya elemen mengambang: `0 8px 24px rgba(72,18,29,0.18)` |
| Breakpoint | Mobile < 640 · tablet 640–1023 · desktop ≥ 1024 px |

---

## 3. Struktur Landing Page (F01)

Pola: **etalase produk**. Pembeli langsung melihat barang, lalu diyakinkan, lalu diajak bertindak. Gabungan daftar section F01, ritme warna DG §2.4, dan screenshot 1.

| # | Section | Latar | Tujuan | Ajakan |
|---|---|---|---|---|
| 1 | **Hero**: badge, judul "Rajutan Handmade, Dibuat Khusus Untukmu", foto lifestyle | `mist` | Menjelaskan toko dalam 3 detik | **Belanja Sekarang** · Buat Pesanan Custom |
| 2 | **Temukan Favoritmu**: 6 kategori | `canvas` | Jalan pintas ke kategori | Lihat Semua |
| 3 | **Produk Favorit**: 4 kartu produk | `burgundy` | Menonjolkan produk unggulan | Lihat Produk · Semua Produk |
| 4 | **Punya Desain Impian?** | `burgundy-deep` | Mengenalkan pesanan custom | **Ajukan Pesanan Custom** |
| 5 | **Keunggulan**: Handmade · Bisa Custom · Bayar DP 50% · Kirim ke Seluruh Indonesia | `mist` | Menghilangkan keraguan | — |
| 6 | **Dibuat dengan Sepenuh Hati**: galeri geser | `canvas` | Bukti hasil karya | — |
| 7 | **Kata Mereka**: testimoni | `mist` | Bukti dari pembeli lain | — |
| 8 | **Penutup**: tagline *Handmade, Unique, Made for You.* | `canvas` | Ajakan terakhir | **Belanja Sekarang** |
| — | Footer | `burgundy` | Navigasi dan kontak | — |

**Aturan**
- Judul dan tombol utama hero terlihat tanpa scroll di layar 360 × 640 px; di mobile, teks di atas foto.
- Paling banyak satu tombol primary per section (kartu produk dikecualikan).
- Kategori tampil sebagai kartu foto (DG §6.4). Selama foto asli belum ada, pakai ikon kategori di atas `mist`.
- Persentase DP diambil dari `setting('dp_percent')`, tidak ditulis langsung.
- Section tanpa data (mis. galeri kosong) disembunyikan seluruhnya.

---

## 4. Efek & Animasi

Durasi **150–250 ms**, easing `cubic-bezier(0.2, 0, 0, 1)` (DG §10).

| Elemen | Efek | Durasi |
|---|---|---|
| Tombol primary | Warna ke `burgundy-deep` | 150 ms |
| Tombol ditekan | Skala 0.98 | 150 ms |
| Kartu produk (hover) | Foto zoom 1.03; kartu tidak bergeser | 250 ms |
| Chip & opsi | Warna latar dan border | 150 ms |
| Accordion | Buka/tutup + ikon berputar 180° | 200 ms |
| Drawer, panel chat, modal | Slide + fade | 200 ms |
| Toast | Fade + turun 8 px; hilang setelah 3 detik | 200 ms |
| Ikon wishlist | Isi FILL 0 → 1 | 150 ms |
| Total harga berubah | Fade singkat, tanpa hitung naik | 150 ms |

**Aturan**
- Yang dianimasikan hanya `transform`, `opacity`, dan warna; accordion adalah pengecualian.
- Paling banyak 1–2 elemen bergerak bersamaan. Tidak ada animasi berulang selain indikator loading.
- Efek hover hanya hiasan; informasi dan aksi harus tetap ada di layar sentuh.
- Hormati pengaturan "kurangi gerakan":

```css
@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after {
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.01ms !important;
    scroll-behavior: auto !important;
  }
}
```

**Urutan tumpukan (z-index)**

| Lapisan | Nilai |
|---|---|
| Header & bottom nav | 30 |
| Bar aksi sticky, tombol "Tanya Loopie" | 40 |
| Latar gelap drawer/modal | 50 |
| Drawer, modal, panel chat | 60 |
| Toast | 70 |

---

## 5. Pola Layout Halaman

### 5.1 Kerangka toko (screenshot 1–7)
| Bagian | Mobile | Desktop |
|---|---|---|
| Header halaman utama | Logo kiri; cari & keranjang kanan | Logo kiri; menu tengah; cari, keranjang, akun kanan |
| Header halaman turunan | Tombol kembali + judul tengah | Sama dengan header utama |
| Navigasi bawah | 5 menu | Tidak ada |
| Tombol "Tanya Loopie" | Di atas navigasi bawah atau bar aksi | Kanan bawah |

- **Satu bar bawah saja di mobile.** Di detail produk, keranjang, dan checkout, bar aksi sticky menggantikan navigasi bawah.
- Beri jarak bawah konten setinggi bar sticky, ditambah `env(safe-area-inset-bottom)`.

### 5.2 Katalog (F02)
- Judul + jumlah produk, kolom cari, chip kategori, baris Tipe & Urutkan, lalu grid.
- Grid 2 / 3 / 4 kolom (mobile / tablet / desktop), gap 12 / 16 / 24 px.
- Mobile: chip kategori satu baris dan bisa digeser.
- Chip tipe yang aktif diberi border 1.5 px `burgundy`, supaya terbedakan dari yang tidak aktif.
- Tombol kartu rata bawah walau nama produk satu atau dua baris.
- Hasil kosong: pesan ramah + tombol hapus filter.

### 5.3 Detail produk (F03)
- Desktop: foto kiri (sticky), info kanan. Mobile: foto, info, lalu bar aksi sticky.
- Urutan info: rating → nama → harga → banner estimasi & DP → opsi → accordion → aksi.
- Bila ada opsi yang belum dipilih, tombol tetap bisa ditekan; halaman bergulir ke grup itu dan menampilkan "Pilih Warna dulu, ya".
- Pilihan warna selalu menampilkan nama warna, bukan hanya bulatannya.

### 5.4 Keranjang (F07)
- Desktop: daftar item kiri, ringkasan kanan sticky. Mobile: total dan tombol di bar bawah.
- Ongkir ditulis "Dihitung saat checkout" selama alamat belum ada.

### 5.5 Checkout (F09)
- Satu halaman dengan tiga bagian berurutan: Alamat → Pengiriman → Pembayaran. Stepper menandai bagian yang sedang diisi.
- **Nominal yang dibayar sekarang** selalu terlihat, lengkap dengan sisa pelunasan (DG §7.6).
- Mobile: ringkasan bisa dibuka-tutup; tombol berisi nominal tetap di bawah.
- Saat diproses, tombol nonaktif dan bertuliskan "Memproses…", supaya pesanan tidak ganda.
- Bila ongkir gagal dihitung, tampilkan pesan DG §11 dan jangan menampilkan Rp0.

### 5.6 Admin
- Desktop: sidebar 320 px + topbar + konten `canvas`. Di bawah 1024 px, sidebar menjadi drawer.
- Kartu statistik 4 / 2 / 1 kolom. Angka panjang memakai bentuk ringkas (`Rp8,45 jt`) agar tidak patah.
- Tabel: desktop biasa; di layar kecil digeser di dalam kartunya sendiri, tidak melebarkan halaman.
- Form panjang: bar simpan sticky di bawah.
- Aksi yang tidak bisa dibatalkan (hapus, tolak, batalkan pesanan) meminta konfirmasi dan menyebut nama datanya.

### 5.7 Keadaan yang wajib ada di setiap halaman
| Keadaan | Tampilan |
|---|---|
| Memuat | Kerangka abu lembut (`line-soft`) seukuran konten, atau teks di tombol |
| Kosong | Simbol Loopie mono + kalimat ramah + tombol (DG §7.11) |
| Gagal | Penjelasan singkat + langkah berikutnya ("Coba lagi" atau "Tanya Admin") |
| Berhasil | Toast atau halaman konfirmasi |

---

## 6. Checklist UX

Dicek sebelum membuka PR yang mengubah tampilan.

**Responsif**
- [ ] Rapi di 360, 768, 1024, dan 1440 px, tanpa geser horizontal
- [ ] Area sentuh minimal 44 × 44 px, jarak antar tombol minimal 8 px
- [ ] Bar sticky tidak menutupi konten terakhir

**Aksesibilitas**
- [ ] Kontras teks minimal 4.5:1
- [ ] Semua bisa dipakai dengan keyboard dan fokusnya terlihat
- [ ] Setiap input punya label (placeholder bukan label)
- [ ] Tombol ikon punya `aria-label`; ikon hiasan `aria-hidden="true"`
- [ ] Error memakai `role="alert"` dan tidak hanya lewat warna
- [ ] Teks checkbox/radio ikut bisa diklik
- [ ] Urutan heading benar, satu `h1` per halaman
- [ ] "Kurangi gerakan" dihormati

**Form**
- [ ] Error muncul di dekat kolomnya, dalam bahasa Indonesia
- [ ] Isian tidak hilang saat validasi gagal
- [ ] Keyboard HP sesuai (`type="tel"`, `type="email"`, `inputmode="numeric"`)
- [ ] Tombol kirim nonaktif saat diproses

**Performa**
- [ ] Gambar punya ukuran atau `aspect-ratio`, jadi halaman tidak melompat
- [ ] Gambar di bawah layar `loading="lazy"`; foto hero tidak
- [ ] Foto kartu memakai ukuran kecil, bukan file 1600 px

**Toko**
- [ ] Tipe produk dan estimasi terlihat sebelum membeli
- [ ] Jumlah yang dibayar sekarang dan nanti selalu jelas
- [ ] Uang memakai `rupiah()`

### Anti-pattern
| Hindari | Ganti dengan |
|---|---|
| Efek kaca, blur, gradasi pelangi | Warna solid dari token |
| Bayangan di setiap kartu | Border `line` |
| Emoji atau ikon set lain sebagai ikon fungsi | Material Symbols Rounded / ikon Loopie |
| Teks kecil warna `rose` | `muted` atau `burgundy` |
| Teks di atas foto ramai | Teks di samping atau di bawah foto |
| Carousel otomatis | Geser manual |
| Pop-up saat baru membuka halaman | Banner di dalam halaman |
| Hitung mundur atau "stok hampir habis" palsu | Data sebenarnya (kuota, batas bayar) |
| Mewarnai langsung dengan kode hex | Token Tailwind |

---

## 7. Catatan

### 7.1 Saran skill yang tidak dipakai
| Saran UI/UX Pro Max | Alasan ditolak | Yang dipakai |
|---|---|---|
| Gaya *Liquid Glass* | Berat, dan kontras teksnya lemah | *Nature Distilled* + DG §1 |
| Warna merah bata, merah, dan emas | Mengganti palet merek | DG §2 |
| Font Amatic SC + Cabin | Mengganti font merek | DG §3 |
| Animasi 400–600 ms dan bentuk berubah-ubah | Melebihi DG §10 | 150–250 ms |
| Parallax, tekstur, dan efek butiran | Menyaingi foto produk | Latar polos |
| Bayangan pada kartu | DG §4 memakai border | Border `line` |
| Ikon Heroicons/Lucide | DG §6 | Material Symbols Rounded |
| Landing "Hero > Fitur > CTA" | Produk harus tampil lebih dulu | §3 dokumen ini |

### 7.2 Perbedaan prototipe dengan aturan
| Di screenshot | Yang benar |
|---|---|
| Logo dan avatar bergambar bola benang | Logo Loopie (DG §5) |
| Emoji benang di sapaan chatbot | Tanpa emoji (DG §6.6) |
| Keranjang mencampur Ready dan Pre-order | Tidak boleh dicampur dalam satu checkout (F07) |
| Kolom "Stok / Kuota" pada produk pre-order | Stok hanya untuk Ready; kuota pre-order berlaku per minggu (PRD §7) |
| Header kembali di desktop | Hanya di mobile (DG §7.9) |
| Panel chat bertumpuk dengan pesan | Header chat menempel di atas |

### 7.3 Keputusan atas Design Guideline (disetujui Reyhan)
Ditemukan saat menghitung kontras. Sudah diterapkan di Design Guideline dan kode 0.5.

| Temuan | Keputusan |
|---|---|
| Fokus keyboard (ring `mist` + border `burgundy`) hampir tak terlihat pada tombol burgundy: kontras `mist` terhadap `canvas` hanya 1.15:1 | Untuk tombol dan tautan, pakai garis luar 2 px `burgundy` berjarak 2 px (`canvas` di latar gelap) |
| Badge angka sidebar `rose` + teks putih: kontras 3.39:1, di bawah 4.5:1 | Latar `mist` + teks `burgundy` |
| Border input `line` di atas `canvas`: kontras 1.59:1, di bawah anjuran 3:1 untuk batas kolom | Pertahankan demi gaya; label wajib selalu tampil |
| Nama produk memakai DM Sans 600, tetapi bobot 600 tidak dimuat | Pakai 700 |
