# PRD — Loopie Carry
**Product Requirements Document · Website E-Commerce Rajutan Handmade Berbasis AI**

| | |
|---|---|
| Versi | 1.1 |
| Tanggal | 24 November 2026 |
| Mitra | UMKM rajutan handmade — [Nama Mitra], [Lokasi] |
| Tim | Reyhan (Lead & Fondasi) · Fikri (Storefront & Desain) · Shalwa (Belanja & Pengiriman) · Sabrina (Pembayaran & Operasional Admin) · Velisa (AI & Kualitas) — pembagian lengkap di `docs/04-Pembagian-Tim-dan-Alur-Kerja.md` |
| Status | Disetujui untuk pengembangan |

---

## 1. Ringkasan Produk

**Loopie Carry** adalah website e-commerce penuh untuk UMKM yang menjual produk rajutan handmade. Pembeli dapat memesan produk *ready stock*, *pre-order*, maupun *custom* langsung dari website, membayar online (DP atau lunas), menghitung ongkir otomatis, dan melacak pesanan tanpa harus konsultasi lewat WhatsApp. Website dilengkapi fitur AI untuk membantu penjual membuat konten produk dan mengelola ulasan, serta membantu pembeli mencari produk dan menjawab pertanyaan.

**Tagline:** *Handmade, Unique, Made for You.*

---

## 2. Latar Belakang & Masalah Mitra

> Poin masalah perlu dikonfirmasi ulang ke mitra sebelum presentasi.

1. **Pasar terbatas** — produk hanya dijual di sekitar rumah; pelanggan sebatas tetangga.
2. **Belum punya brand** — produk dijual tanpa nama, logo, dan identitas.
3. **Belum ada katalog / toko online** — calon pembeli di luar lingkungan tidak tahu produk, harga, dan cara pesan.
4. **Pesanan custom dicatat manual** — detail warna, motif, ukuran rawan salah dan miskomunikasi.
5. **Pembayaran belum tercatat rapi** — tunai/transfer dicek manual; DP dan pelunasan sulit dilacak.
6. **Belum melayani pengiriman jarak jauh** — belum terbiasa menghitung ongkir dan mengirim ke luar daerah.
7. **Promosi minim** — belum ada foto/deskripsi menarik dan konten media sosial.
8. **Waktu habis untuk pertanyaan berulang** — harga, lama pengerjaan, cara pesan ditanyakan satu per satu.
9. **Belum ada data penjualan** — sulit tahu produk terlaris dan merencanakan produksi.

---

## 3. Tujuan & Indikator Keberhasilan

| Tujuan | Indikator |
|---|---|
| Memperluas pasar | Ada pesanan dari luar kota/kecamatan mitra dalam 3 bulan pertama |
| Membangun brand | Website, logo, dan medsos memakai identitas Loopie Carry yang sama |
| Pesanan tercatat rapi | 100% pesanan (termasuk custom) tercatat di sistem dengan detail opsi |
| Pembayaran terverifikasi | Status DP/pelunasan berubah otomatis (Midtrans) tanpa cek mutasi manual |
| Menghemat waktu mitra | Pertanyaan FAQ dijawab chatbot; deskripsi produk dibuat AI dalam < 1 menit |
| Keputusan berbasis data | Dashboard menampilkan penjualan & produk terlaris |

---

## 4. Ruang Lingkup

### 4.1 Kategori Produk
Gantungan Kunci · Sarung Tumbler · Tas · Kupluk & Peci · Sarung Kipas · Karpet Bunga

### 4.2 Tipe Produk
Setiap produk memiliki **satu** tipe yang menentukan alur pemesanannya:

| Tipe | Contoh | Alur | Pembayaran |
|---|---|---|---|
| **Ready stock** | Ganci model standar | Keranjang → checkout → bayar → kirim 1–2 hari | Lunas (harga + ongkir) |
| **Pre-order (opsi tetap)** | Sarung tumbler, kupluk/peci, sarung kipas | Pilih opsi (warna, ukuran, jinjingan) → harga otomatis → keranjang → checkout | DP 50% harga produk → pelunasan (sisa + ongkir) |
| **Custom penuh** | Tas motif khusus, karpet bunga | Isi form request → admin kirim penawaran → pembeli setuju → checkout | DP 50% → pelunasan (sisa + ongkir) |

### 4.3 Di Luar Lingkup (tidak dikerjakan)
- Foto/video produk buatan AI (produk wajib foto asli).
- Balasan chat otomatis penuh atas nama mitra.
- Agen belanja otomatis, virtual try-on.
- Moderasi ulasan otomatis oleh AI.
- Aplikasi mobile native (website sudah mobile-first).
- Multi-penjual / marketplace.

---

## 5. Pengguna & Hak Akses

| Role | Hak akses |
|---|---|
| **Pengunjung (tamu)** | Lihat katalog, detail produk, galeri, FAQ; keranjang; checkout sebagai tamu; bayar; lacak pesanan via kode + no. HP; chat asisten Loopie |
| **Pelanggan (login)** | Semua fitur tamu + akun & alamat tersimpan, riwayat pesanan, request custom, bayar pelunasan dari akun, wishlist, ulasan |
| **Admin (mitra UMKM)** | Kelola produk/kategori/opsi, request custom & penawaran, pesanan & status, pembayaran (verifikasi manual), resi, galeri, ulasan & balasan, laporan, pengaturan, fitur AI penjual |

---

## 6. Alur Utama

### 6.1 Alur Pemesanan
```
Lihat katalog → pilih opsi / isi form custom → checkout (alamat + kurir)
→ bayar (DP / lunas) → produksi → foto hasil + bayar pelunasan → kirim → diterima → ulasan
```
WhatsApp **bukan** jalur utama, hanya bantuan opsional:
- Tombol "Tanya via WA" (pesan otomatis berisi nama produk + opsi terpilih).
- Arahan dari chatbot Loopie bila pertanyaan di luar kemampuannya.
- Link notifikasi saat status pesanan berubah.

### 6.2 Status Pesanan

**Pre-order / Custom**
```
menunggu_dp → dp_dibayar → diproduksi → foto_hasil_dikirim → menunggu_pelunasan
→ lunas → dikemas → dikirim → selesai
```
**Ready stock**
```
menunggu_pembayaran → lunas → dikemas → dikirim → selesai
```
Status tambahan: `dibatalkan`, `kedaluwarsa`.

- Status pembayaran berubah **otomatis** via webhook Midtrans (Tahap 2) atau verifikasi admin (transfer manual).
- Status produksi & pengiriman diubah **admin**.

### 6.3 Alur Request Custom
```
diajukan → ditinjau → penawaran_dikirim → disetujui (→ jadi pesanan, menunggu_dp) | ditolak | dibatalkan
```

---

## 7. Aturan Bisnis Pre-order
> Angka adalah draf; final dari mitra dan disimpan di tabel `settings` agar bisa diubah tanpa ubah kode.

| Aturan | Nilai draf |
|---|---|
| Lama pengerjaan | Ganci 2–3 hari · Sarung tumbler/kipas 4–7 · Kupluk/peci 5–7 · Tas 7–14 · Karpet 14–21 |
| Kuota pre-order | [20] pesanan per minggu |
| DP | 50% dari harga produk (tanpa ongkir) |
| Batas bayar DP | 24 jam setelah checkout → `kedaluwarsa` |
| Pelunasan | Sisa harga + ongkir, setelah foto hasil dikirim |
| Batas pelunasan | 3 hari setelah foto hasil → pesanan batal, produk boleh dijual sebagai ready stock |
| Revisi | 1x gratis di tahap desain, sebelum produksi |
| Pembatalan | Sebelum produksi: DP kembali [penuh/sebagian]; setelah produksi: DP hangus |

Pembeli **wajib mencentang** persetujuan Kebijakan Pre-order saat checkout pre-order/custom.

---

## 8. Kebutuhan Fungsional

Prioritas: **P1** = MVP · **P2** = Tahap 2 · **P3** = Tahap 3

### 8.1 Publik / Pembeli
| ID | Fitur | Deskripsi | Prio |
|---|---|---|---|
| F-01 | Beranda | Hero, kategori, produk favorit, banner custom, galeri, testimoni | P1 |
| F-02 | Katalog | Grid produk, filter kategori & tipe, pencarian, urutkan | P1 |
| F-03 | Detail produk | Foto, label tipe, estimasi pengerjaan, opsi + harga tambahan, total otomatis, panduan ukuran, perawatan, tombol WA | P1 |
| F-04 | Keranjang | Item + opsi terpilih, qty, hapus, info DP untuk pre-order | P1 |
| F-05 | Checkout | Alamat, pilih kurir (ongkir otomatis), ringkasan DP/pelunasan, centang kebijakan | P1 |
| F-06 | Form custom | Kategori, deskripsi, warna, ukuran, upload ≤3 referensi, tanggal butuh, no. WA | P1 |
| F-07 | Pembayaran manual | Info rekening/QRIS + upload bukti transfer | P1 |
| F-08 | FAQ & Kebijakan | Aturan pre-order, pembayaran, pengiriman, perawatan | P1 |
| F-09 | Galeri karya | Foto hasil pesanan custom | P1 |
| F-10 | Tombol WA | Link wa.me dengan pesan otomatis | P1 |
| F-11 | Lacak pesanan (tamu) | Input kode pesanan + no. HP → status | P1 |
| F-12 | Akun pelanggan | Register/login, profil, buku alamat | P2 |
| F-13 | Pesanan saya | Riwayat, detail, timeline status, tombol bayar pelunasan | P2 |
| F-14 | Pembayaran Midtrans | Snap: QRIS, VA, e-wallet; transaksi DP / pelunasan / lunas | P2 |
| F-15 | Tracking resi | Riwayat perjalanan paket dari API | P2 |
| F-16 | Ulasan | Rating, komentar, foto; hanya untuk pesanan selesai | P2 |
| F-17 | Wishlist | Simpan produk | P2 |
| F-18 | Asisten belanja Loopie (AI) | Lihat §9 | P2 |
| F-19 | Ringkasan ulasan publik (AI) | Tampil di detail produk bila ulasan ≥ 10 | P3 |
| F-20 | Voucher | Kode diskon | P3 |

### 8.2 Admin
| ID | Fitur | Deskripsi | Prio |
|---|---|---|---|
| A-01 | Login admin | Area `/admin` terlindungi role | P1 |
| A-02 | Dashboard | Kartu statistik, pesanan terbaru, kuota pre-order | P1 |
| A-03 | Kelola kategori | CRUD | P1 |
| A-04 | Kelola produk | CRUD, foto multiple, tipe, harga, stok, estimasi, berat, dimensi, opsi | P1 |
| A-05 | Generator listing AI | Lihat §9 | P1 |
| A-06 | Request custom | Lihat detail, kirim penawaran harga, tolak | P1 |
| A-07 | Kelola pesanan | Filter status, ubah status, upload foto hasil, input berat aktual (custom) | P1 |
| A-08 | Verifikasi pembayaran manual | Lihat bukti, terima/tolak | P1 |
| A-09 | Pengiriman | Input kurir & resi | P1 |
| A-10 | Galeri | CRUD foto karya | P1 |
| A-11 | Pengaturan | Alamat asal, kuota, aturan pre-order, rekening, no. WA | P1 |
| A-12 | Status pembayaran Midtrans | Daftar transaksi + status otomatis | P2 |
| A-13 | Ulasan & balasan | Lihat, balas, sembunyikan manual | P2 |
| A-14 | Asisten ulasan AI | Lihat §9 | P2 |
| A-15 | Log AI | Riwayat pemakaian AI & token | P2 |
| A-16 | Laporan penjualan | Grafik 30 hari, produk terlaris, ekspor | P3 |

---

## 9. Fitur AI

Cakupan aktor: **Penjual** (L1, L2), **Platform** (L1, L2), **Konsumen** (L1).

### 9.1 Generator Listing Produk — Penjual · L2 · P1
- **Input:** foto produk (1–3), kategori, tipe, opsi yang diisi admin.
- **Output (JSON):** `judul`, `deskripsi` (2–3 paragraf), `perawatan` (poin), `caption_medsos` (+ hashtag).
- Hasil masuk ke form yang **bisa diedit**; tidak otomatis tersimpan.
- Model dengan kemampuan membaca gambar (vision).
- Dijalankan via **queue job**; UI menampilkan status "Sedang membuat…".

### 9.2 Asisten Belanja "Loopie" — Platform & Konsumen · L1–L2 · P2
- **Pencarian percakapan:** ubah kalimat bebas jadi filter (kategori, warna, rentang harga, tipe) → query MySQL → tampilkan kartu produk.
- **Layanan pelanggan:** jawab FAQ dari isi halaman kebijakan & tabel `settings` (DP, lama pengerjaan, revisi, ongkir, metode bayar).
- **Eskalasi:** bila di luar konteks, tampilkan tombol "Isi Form Custom" dan "Chat Admin via WA".
- **Batasan:** tidak menjanjikan harga custom, tenggat pasti, atau status pembayaran; disclaimer di atas input.
- Rate limit: [20] pesan per sesi per jam; riwayat di `chat_sessions` / `chat_messages`.

### 9.3 Asisten Ulasan — Penjual · L1–L2 · P2
- **Ringkasan per produk:** hal yang disukai & dikeluhkan; diperbarui via job saat ulasan baru masuk (maks 1x/hari per produk).
- **Draf balasan:** tombol "Buat draf balasan" → admin edit → simpan.

### 9.4 Ketentuan Umum AI
- API key hanya di `.env` server.
- Setiap panggilan dicatat di `ai_logs` (fitur, input ringkas, output, token, durasi).
- Provider dapat diganti (Gemini / OpenAI / Claude) lewat konfigurasi.
- HPP & harga jual **tidak** dihitung AI, melainkan rumus (benang + waktu kerja + kemasan + operasional).

---

## 10. Integrasi Pihak Ketiga

### 10.1 RajaOngkir (Komerce) — P1
- Base URL: `https://rajaongkir.komerce.id/api/v1`
- Pencarian tujuan (kecamatan/kota) dengan autocomplete; ID disimpan di `addresses.destination_id`.
- Hitung ongkir: asal (settings) + tujuan + berat total (produk + kemasan [150] g) + kurir `jne:jnt:sicepat:pos`.
- Berat volumetrik: produk wajib punya dimensi (penting untuk karpet).
- Cache hasil 6 jam; timeout 10 detik; fallback "Ongkir dikonfirmasi admin".
- Ongkir **dihitung ulang di server** saat pesanan disimpan.
- Custom: admin isi berat aktual saat upload foto hasil → ongkir dihitung ulang untuk tagihan pelunasan.
- Tracking resi (P2).

### 10.2 Midtrans Snap — P2
- SDK resmi `midtrans/midtrans-php`.
- `gateway_order_id` unik per transaksi: `LC-{kode}-DP`, `LC-{kode}-PL`, `LC-{kode}-FULL`.
- Webhook `POST /payments/midtrans/notification`: verifikasi `signature_key`, idempotent.
- Batas bayar: DP 24 jam, pelunasan 3 hari (`custom_expiry`).
- Server Key di `.env`; hanya Client Key di frontend.
- Tidak ada biaya admin QRIS untuk pembeli (MDR ditanggung merchant).
- Transfer manual tetap tersedia sebagai cadangan.

### 10.3 WhatsApp
- Link `https://wa.me/{nomor}?text={pesan_ter-encode}`; tidak memakai WhatsApp API berbayar.

---

## 11. Model Data (MySQL)

```
users            id, name, email, password, phone, role[customer|admin], timestamps
addresses        id, user_id, recipient, phone, address, destination_id, destination_label, postal_code, is_default
categories       id, name, slug, icon, sort
products         id, category_id, name, slug, description, care_info, base_price, type[ready|preorder|custom],
                 stock, estimate_days_min, estimate_days_max, weight_gram, length_cm, width_cm, height_cm,
                 is_active, is_featured, timestamps
product_images   id, product_id, path, sort
product_options  id, product_id, name, sort
option_values    id, product_option_id, value, color_hex(nullable), extra_price, sort
custom_requests  id, user_id(nullable), guest_name, phone, category_id, description, colors, size_note,
                 needed_by, status, offered_price, offered_weight_gram, admin_note, order_id(nullable), timestamps
custom_request_images id, custom_request_id, path
orders           id, code, user_id(nullable), guest_name, guest_phone, guest_email, shipping_address(JSON),
                 type[ready|preorder|custom], courier, courier_service, etd, shipping_cost, subtotal, total,
                 dp_amount, remaining_amount, status, result_photo_path, tracking_number, notes,
                 paid_dp_at, paid_full_at, shipped_at, completed_at, timestamps
order_items      id, order_id, product_id, product_name, selected_options(JSON), qty, unit_price, line_total
payments         id, order_id, kind[dp|remaining|full], amount, method[manual|midtrans], gateway_order_id,
                 snap_token, payment_type, status[pending|paid|expired|failed|rejected], proof_path,
                 paid_at, expires_at, raw_response(JSON), timestamps
reviews          id, product_id, order_id, user_id, rating, comment, photo_path, admin_reply, is_visible, timestamps
review_summaries product_id, summary(JSON), reviews_count, updated_at
wishlists        id, user_id, product_id
gallery_items    id, title, path, product_id(nullable), sort
settings         key, value
chat_sessions    id, session_key, user_id(nullable), timestamps
chat_messages    id, chat_session_id, role[user|assistant], content, meta(JSON), created_at
ai_logs          id, feature, provider, model, input_summary, output, tokens_in, tokens_out, duration_ms, created_at
```

---

## 12. Kebutuhan Non-Fungsional

| Aspek | Kebutuhan |
|---|---|
| Responsif | Mobile-first; nyaman di layar 360 px; admin optimal di desktop ≥ 1280 px |
| Performa | Gambar dikompres (WebP, maks 1600 px); halaman katalog < 3 detik di 4G |
| Keamanan | HTTPS, CSRF, validasi server, policy admin, rate limit chat & login, harga & ongkir dihitung ulang di server |
| Privasi | Data pembeli hanya untuk pemrosesan pesanan; bukti transfer di storage privat |
| Keandalan | Queue worker + cron (scheduler) aktif; webhook idempotent |
| Bahasa | Seluruh UI Bahasa Indonesia; format Rupiah `Rp35.000`; zona waktu Asia/Jakarta |
| Aksesibilitas | Kontras teks ≥ 4.5:1, label pada setiap input, ukuran tap ≥ 44 px |

---

## 13. Stack Teknologi

| Bagian | Pilihan |
|---|---|
| Framework | Laravel (versi stabil terbaru) + Blade + Livewire |
| Styling | Tailwind CSS |
| Database | MySQL 8 (min. 5.7) |
| Auth | Starter kit autentikasi Livewire resmi Laravel (atau Breeze bila masih didukung) |
| Pembayaran | Midtrans Snap |
| Ongkir | RajaOngkir Komerce API |
| AI | Gemini / OpenAI / Claude via `Http` facade atau package Prism |
| Gambar | Intervention Image (resize/WebP) |
| Proses latar | Laravel Queue (database driver) + Scheduler |
| Hosting | Shared hosting / VPS dengan PHP sesuai versi Laravel, MySQL, cron, SSH, HTTPS |

---

## 14. Tahapan Rilis

| Tahap | Cakupan |
|---|---|
| **MVP (Tahap 1)** | F-01 s/d F-11, A-01 s/d A-11 (termasuk ongkir RajaOngkir, transfer manual, generator listing AI) |
| **Tahap 2** | Midtrans, akun pelanggan & pesanan saya, tracking resi, ulasan, wishlist, chatbot Loopie, asisten ulasan, log AI |
| **Tahap 3** | Laporan lanjutan, voucher, ringkasan ulasan publik, pratinjau desain custom, (opsional) Biteship |

Midtrans di Tahap 2 karena verifikasi akun merchant butuh waktu; MVP sudah bisa jualan dengan transfer manual.

---

## 15. Asumsi, Risiko & Data dari Mitra

**Data yang dibutuhkan dari mitra**
- Angka final aturan pre-order (pengerjaan, kuota, DP, revisi, pembatalan).
- Harga dasar & biaya tiap opsi untuk 6 kategori; berat & dimensi tiap produk.
- Foto produk asli; logo/nama brand disetujui.
- Alamat asal pengiriman; no. WA admin; rekening/QRIS.
- Dokumen pendaftaran Midtrans & kategori merchant (usaha mikro).

**Risiko**
| Risiko | Mitigasi |
|---|---|
| Verifikasi Midtrans lama | MVP pakai transfer manual |
| Biaya API AI membengkak | Rate limit, cache, log token, model murah |
| AI memberi info salah | Batasan prompt, disclaimer, eskalasi ke WA, admin review |
| Kapasitas produksi terlampaui | Kuota pre-order mingguan |
| Ongkir karpet mahal | Dimensi wajib, info ongkir tampil sebelum bayar |