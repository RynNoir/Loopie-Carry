# Pembagian Tim & Alur Kerja — Loopie Carry
**Siapa mengerjakan apa, urutan pengerjaan, aturan file bersama, dan alur Git tanpa konflik**

Dokumen ini wajib dibaca setiap anggota **dan** AI agent-nya sebelum mulai fitur apa pun. Aturan untuk AI agent dirangkum di `AGENTS.md` (root project).

---

## 1. Anggota & Peran

| Anggota | Peran | Tanggung jawab utama | Reviewer PR |
|---|---|---|---|
| **Reyhan** | Lead & Fondasi | Setup project, seluruh database & Enum, login & hak akses, **fondasi desain (skill UI/UX Pro Max, layout, komponen, ikon, logo)**, admin produk, uji & deploy, **merge semua PR** | Shalwa |
| **Fikri** | Storefront & Desain | Halaman etalase (beranda, katalog, detail, info), pemeliharaan komponen & tampilan setelah Gelombang 1, audit UI | Reyhan |
| **Shalwa** | Belanja & Pengiriman | Keranjang, ongkir, checkout, request custom, lacak pesanan, akun pelanggan, tracking resi | Reyhan + Sabrina |
| **Sabrina** | Pembayaran & Operasional Admin | Pembayaran manual, Midtrans, kelola pesanan & pengiriman, dashboard & pengaturan, laporan, voucher | Reyhan + Shalwa |
| **Velisa** | AI & Kualitas | Generator listing AI, ulasan & wishlist, asisten ulasan, chatbot Loopie, log AI, skenario uji (QA) | Reyhan |

Setiap PR yang mengubah tampilan juga dicek **Fikri** untuk kesesuaian dengan Design Guideline.

---

## 2. Daftar Fitur per Anggota

Nomor fitur mengikuti `03-Langkah-Kerja-Loopie-Carry.md`.

| Anggota | Fitur |
|---|---|
| **Reyhan** | 0.2 Buat project · 0.3 Fondasi data & akses · 0.4 Skill UI/UX Pro Max & design-system · 0.5 Fondasi desain (layout, komponen, ikon, logo) · F05 Admin: kelola produk · F15 Uji & deploy MVP · F22b Uji & rilis Tahap 2 |
| **Fikri** | F01 Landing page · F02 Katalog · F03 Detail produk · F04 Halaman informasi & tombol WA · F26 Pratinjau desain custom |
| **Shalwa** | F08 Cek ongkir · F07 Keranjang · F09 Checkout · F12 Request custom · F13 Lacak pesanan · F16 Akun pelanggan · F18 Tracking resi · F27 Biteship (opsional) |
| **Sabrina** | F14 Dashboard & pengaturan · F11 Kelola pesanan & pengiriman · F10 Pembayaran manual · F17 Midtrans · F23 Laporan · F24 Voucher |
| **Velisa** | F06 Generator listing AI · F19 Ulasan & wishlist · F20 Asisten ulasan AI · F21 Chatbot Loopie · F22a Log AI · F25 Ringkasan ulasan publik · QA tiap gelombang |

0.1 (siapkan lingkungan) dikerjakan **semua orang** di laptop masing-masing.

---

## 3. Urutan Pengerjaan (Gelombang)

Prinsip: **fitur yang dibutuhkan fitur lain dikerjakan & di-merge lebih dulu.** Dalam satu gelombang, pekerjaan paralel hanya boleh jika filenya tidak saling bersentuhan. Nomor **antrean merge** menunjukkan urutan PR yang di-merge Reyhan.

### Gelombang 1 — Fondasi (berurutan, satu per satu)
| Antrean | Siapa | Fitur | Butuh |
|---|---|---|---|
| 1 | Reyhan | 0.2 Buat project + 0.3 Fondasi data & akses | — |
| 2 | Reyhan | 0.4 Skill UI/UX Pro Max + 0.5 Fondasi desain (layout, komponen, ikon, logo) | Antrean 1 |

Sambil menunggu (tanpa mengubah repo):
- **Fikri:** pelajari Design Guideline & screenshot di `docs/reference/`, kumpulkan foto produk asli dari mitra (rasio 1:1, 4:5, 16:9), susun daftar teks beranda (hero, keunggulan, testimoni), dan beri masukan ke Reyhan saat 0.4–0.5 dikerjakan.
- **Shalwa:** daftar RajaOngkir Komerce, coba endpoint di Postman, kumpulkan berat & dimensi produk untuk `docs/data-mitra.md`.
- **Sabrina:** daftar Midtrans **sandbox**, susun teks kebijakan pre-order & nilai `settings` bersama mitra.
- **Velisa:** siapkan API key AI, uji prompt generator listing & chatbot di playground, susun skenario uji (Lampiran A file 03).

### Gelombang 2 — Etalase & Admin Dasar (paralel, file terpisah)
| Antrean | Siapa | Fitur | Butuh |
|---|---|---|---|
| 3 | Reyhan | F05 Admin: kelola produk | Gelombang 1 |
| 4 | Shalwa | F08 Cek ongkir (service + endpoint, tanpa halaman) | Gelombang 1 |
| 5 | Sabrina | F14 Dashboard & pengaturan | Gelombang 1 |
| 6 | Fikri | F01 Landing page | Gelombang 1 |
| 7 | Fikri | F02 Katalog | F01 |
| 8 | Fikri | F03 Detail produk & pilihan opsi | F02 |
| 9 | Fikri | F04 Halaman informasi & tombol WA | F03 |
| 10 | Velisa | F06 Generator listing AI | F05 (boleh mulai `AiClient` lebih dulu) |

### Gelombang 3 — Transaksi (berantai)
| Antrean | Siapa | Fitur | Butuh |
|---|---|---|---|
| 11 | Shalwa | F07 Keranjang | F03 |
| 12 | Sabrina | F11 Kelola pesanan & pengiriman (uji pakai pesanan dari seeder) | F14 |
| 13 | Shalwa | F09 Checkout & pembuatan pesanan | F07, F08 |
| 14 | Sabrina | F10 Pembayaran manual & kedaluwarsa | F09, F11 |
| 15 | Shalwa | F12 Request custom & penawaran | F09, F11 |
| 16 | Shalwa | F13 Lacak pesanan (tamu) | F10, F11 |

Selama gelombang 3: **Fikri** audit tampilan & responsif semua halaman yang sudah di-merge (perbaikan lewat PR `style(...)`), **Velisa** menguji fitur yang sudah di-merge dengan skenario uji dan melaporkan bug ke pemilik fitur, **Reyhan** menyiapkan hosting.

### Gelombang 4 — Rilis MVP
| Antrean | Siapa | Fitur | Butuh |
|---|---|---|---|
| 17 | Reyhan | F15 Uji & deploy MVP (semua memperbaiki bug di fiturnya masing-masing) | F01–F14 |

### Gelombang 5 — Tahap 2
| Antrean | Siapa | Fitur | Butuh |
|---|---|---|---|
| 18 | Shalwa | F16 Akun pelanggan & pesanan saya | F15 |
| 19 | Velisa | F19 Ulasan & wishlist | F15 |
| 20 | Sabrina | F17 Midtrans | F16 |
| 21 | Shalwa | F18 Tracking resi | F16 |
| 22 | Velisa | F20 Asisten ulasan AI | F19 |
| 23 | Velisa | F21 Chatbot Loopie | F15 |
| 24 | Velisa | F22a Log AI | F06, F20, F21 |
| 25 | Reyhan | F22b Uji & rilis Tahap 2 | semua di atas |

### Gelombang 6 — Tahap 3 (opsional)
Sabrina F23 → F24 · Velisa F25 · Fikri F26 · Shalwa F27. Urutan merge mengikuti siapa yang selesai lebih dulu.

**Aturan antrean:** jika PR dengan nomor antrean lebih kecil belum di-merge, PR berikutnya yang **bergantung** padanya harus menunggu. PR yang tidak bergantung boleh di-merge lebih dulu.

---

## 4. Kepemilikan File (Pencegah Konflik)

### 4.1 Struktur yang disiapkan Reyhan di Gelombang 1 (0.3 & 0.5)
- **Route per fitur:** `routes/web.php` dan `routes/admin.php` otomatis memuat semua file di `routes/shop/*.php` dan `routes/admin/*.php`. Setiap fitur membuat **file route sendiri** (mis. `routes/shop/cart.php`), jadi tidak ada yang mengedit file route yang sama.
- **Semua migrasi, model, relasi, Enum, seeder (termasuk pesanan contoh), `Setting`, `PricingService`** dibuat di awal, sehingga anggota lain tidak perlu menyentuh skema yang sudah ada.
- **Config per integrasi:** `config/rajaongkir.php` (Shalwa), `config/midtrans.php` (Sabrina), `config/ai.php` (Velisa) — bukan satu `config/services.php` bersama.
- **Menu sidebar admin:** `config/admin-menu.php` berisi **semua** menu sejak awal (dibuat Reyhan di 0.5); menu baru tampil otomatis begitu route-nya ada (`Route::has`). Tidak perlu diedit lagi.

### 4.2 Tabel kepemilikan
| Area / file | Pemilik | Aturan untuk anggota lain |
|---|---|---|
| `database/migrations/` (yang sudah ada) | Reyhan | **Jangan diedit.** Butuh kolom/tabel baru → buat **file migrasi baru** di fitur sendiri, sebutkan di PR |
| `app/Enums/`, `app/Models/` (dasar), `app/Services/PricingService.php`, `database/seeders/` | Reyhan | Perubahan kecil boleh, wajib ditulis di PR & progres; perubahan besar → minta Reyhan |
| `resources/css/`, `tailwind`/`vite` config, `resources/views/layouts/`, `resources/views/components/` (komponen bersama), `resources/svg/icons/`, `public/brand/`, `config/admin-menu.php` | Dibuat **Reyhan** (0.5), dipelihara **Fikri** mulai Gelombang 2 | Butuh komponen baru → buat di folder fitur sendiri; komponen bersama baru/perubahan → minta Fikri |
| `app/Livewire/Shop/Catalog*`, `resources/views/shop/home|catalog|product|pages/` | Fikri | — |
| `app/Livewire/Shop/Cart*`, `Checkout*`, `CustomRequest*`, `Tracking*`, `Account/`, `app/Services/ShippingService.php`, `OrderService.php` | Shalwa | — |
| `app/Livewire/Admin/Orders*`, `Payments*`, `Dashboard*`, `Settings*`, `app/Services/PaymentService.php`, webhook Midtrans | Sabrina | — |
| `app/Services/AI/`, `app/Jobs/Generate*`, `Summarize*`, `app/Livewire/Ai/`, `ChatLoopie`, `Reviews*` | Velisa | — |
| `app/Livewire/Admin/Products*`, `Categories*`, `Gallery*` | Reyhan | — |
| `routes/shop/<fitur>.php`, `routes/admin/<fitur>.php` | Pemilik fitur | Satu file per fitur |
| `tests/Feature/<Fitur>Test.php` | Pemilik fitur | — |
| `composer.json`, `package.json` (+ lock) | Semua | Umumkan di grup sebelum menambah paket; jika konflik lock → ambil versi `main`, lalu jalankan ulang `composer require`/`npm install` paket kamu |
| `.env.example` | Semua | Hanya **menambah** baris di bagian fiturmu, jangan mengubah baris orang lain |
| `docs/01–04`, `AGENTS.md` | Reyhan | Usulan perubahan lewat PR `docs(...)` |
| `docs/progress/PROGRESS-<Nama>.md` | Masing-masing | **Hanya pemiliknya** yang mengubah |

Jika agent perlu mengubah file milik orang lain, agent **berhenti dan bertanya** dulu. Perubahan yang disetujui dicatat di PR dan file progres.

---

## 5. File Progres per Anggota

| Anggota | File |
|---|---|
| Reyhan | `docs/progress/PROGRESS-Reyhan.md` |
| Fikri | `docs/progress/PROGRESS-Fikri.md` |
| Shalwa | `docs/progress/PROGRESS-Shalwa.md` |
| Sabrina | `docs/progress/PROGRESS-Sabrina.md` |
| Velisa | `docs/progress/PROGRESS-Velisa.md` |

**Kenapa satu file per orang:** setiap orang hanya mengubah file miliknya, jadi file progres **tidak pernah konflik** saat merge. Siapa pun (dan agent mana pun) bisa membaca file progres orang lain untuk tahu fungsi/file apa yang sudah tersedia.

**Kapan diperbarui:** otomatis oleh AI agent pemilik setiap kali satu fitur selesai, sebelum agent memberi panduan Git. File progres **ikut di-commit** bersama fitur tersebut.

**Isi setiap entri fitur:** status, branch, ringkasan, file yang dibuat (dengan fungsinya), file yang diubah (dengan perubahannya), route, perubahan database, variabel `.env`, cara menguji, checklist "Selesai jika", dampak ke anggota lain, catatan/TODO, dan pesan commit. Formatnya ada di bagian "Template Entri" di setiap file progres.

**Status fitur:** ⬜ Belum · 🟨 Dikerjakan · ✅ Selesai (siap PR) · 🔀 Merged.
Status 🔀 diisi agent di awal fitur berikutnya setelah mengecek bahwa fitur sebelumnya sudah ada di `main` (`git log main`).

---

## 6. Alur Git (Agent Tidak Menjalankan add, commit, push)

### 6.0 Pembagian tugas Git
| Perintah | Siapa | Keterangan |
|---|---|---|
| `git add`, `git commit`, `git push` | **Manusia** | Agent **tidak boleh** menjalankan. Agent hanya memberi saran perintahnya di akhir fitur (Panduan Git). |
| `git status`, `git diff`, `git log`, `git branch` | Agent boleh | Untuk memeriksa perubahan & kondisi repo |
| `git checkout main`, `git pull origin main`, `git checkout -b feat/...`, `git switch` | Agent boleh | Agent membuat branch fitur otomatis di awal fitur |
| `git pull origin main` ke branch fitur, `git merge main`, `git fetch` | Agent boleh | Untuk menyinkronkan branch dengan `main` |
| `git stash`, `git reset`, `git rebase`, `git branch -D`, `git clean`, `git push --force` | Agent **wajib minta izin dulu** | Bisa menghapus atau menimpa pekerjaan |

Jika ada perubahan yang belum di-commit saat agent hendak pindah branch, agent **berhenti dan bertanya** (jangan di-stash atau dibuang tanpa izin).

### 6.1 Langkah per fitur
**Dikerjakan agent (otomatis di awal fitur):**
```bash
git status                      # pastikan tidak ada perubahan yang belum di-commit
git checkout main
git pull origin main            # ambil main terbaru
git checkout -b feat/F07-keranjang
```
Agent lalu mengerjakan fitur, memperbarui file progres, dan menampilkan **Panduan Git**.

**Dikerjakan manusia (setelah agent selesai):**
```bash
git status
git add app/Livewire/Shop/Cart.php resources/views/livewire/shop/cart.blade.php \
        routes/shop/cart.php tests/Feature/CartTest.php \
        docs/progress/PROGRESS-Shalwa.md
git commit -m "feat(F07): keranjang belanja dengan validasi stok"
git push -u origin feat/F07-keranjang
```
Lalu buka Pull Request ke `main` di GitHub (template terisi otomatis).

### 6.2 Setelah PR di-merge
Agent boleh menyinkronkan saat memulai fitur berikutnya (`git checkout main` + `git pull origin main`), atau kamu jalankan sendiri.

Jika sedang di tengah fitur dan butuh perubahan terbaru dari `main`, minta agent:
*"Sinkronkan branch ini dengan main."* → agent menjalankan `git pull origin main` di branch fitur dan membereskan konflik (jika ada). Hasil penggabungan tetap **di-commit manusia** sesuai saran agent, mis. `git commit -m "chore(F09): sinkron dengan main"`.

### 6.3 Aturan
- Nama branch: `feat/F<nomor>-<nama-singkat>` · perbaikan: `fix/F<nomor>-<masalah>` · gaya: `style/F<nomor>-...` · dokumen: `docs/...`.
- **Satu branch = satu fitur = satu PR.** Jangan menggabungkan dua nomor fitur.
- Pesan commit: `<jenis>(F<nomor>): <ringkasan>` — jenis: `feat`, `fix`, `style`, `refactor`, `test`, `docs`, `chore`.
  Contoh: `feat(F08): hitung ongkir RajaOngkir dengan cache 6 jam`.
- **Pesan commit cukup berisi tentang fitur.** Tanpa `Co-Authored-By: Claude`, `Signed-off-by`, "Generated with …", nama AI agent, atau tambahan lain. Jika agent atau editor menambahkannya otomatis, hapus sebelum commit. Aturan yang sama berlaku untuk judul & deskripsi PR.
- **Jangan pakai `git add .`** — tambahkan file satu per satu sesuai daftar dari agent, supaya file tak sengaja (log, file sementara) tidak ikut.
- **Jangan pernah commit:** `.env`, `vendor/`, `node_modules/`, `storage/` (selain `.gitignore`), `public/storage`, file `*.log`.
- Branch `main` diproteksi: tidak bisa push langsung; merge hanya oleh **Reyhan** lewat PR (pilih **Squash and merge**).
- PR wajib: lolos "Selesai jika", `php artisan test` hijau, file progres terisi, dan disetujui reviewer (§1).

---

## 7. Template Perintah ke AI Agent

### Mulai fitur
```
Saya [NAMA], peran [PERAN]. Kerjakan fitur [F-NOMOR — JUDUL] saja.
Sebelum mulai:
0. Cek git status, pindah ke main, git pull origin main, lalu buat branch feat/[F-NOMOR]-[nama-singkat].
1. Baca AGENTS.md, docs/01-PRD, docs/02-Design-Guideline, docs/03-Langkah-Kerja (bagian F-NOMOR),
   docs/04-Pembagian-Tim-dan-Alur-Kerja, dan docs/progress/PROGRESS-[NAMA].md.
2. Cek apakah fitur yang dibutuhkan (kolom "Butuh") sudah ada di main. Jika belum, berhenti dan beri tahu saya.
3. Baca file progres anggota lain bila fitur ini memakai hasil kerja mereka.
4. Jelaskan rencana singkat (file yang akan dibuat/diubah) dan tunggu persetujuan saya.
Ingat: jangan menjalankan git add, git commit, dan git push. Di akhir, perbarui PROGRESS-[NAMA].md dan beri Panduan Git berisi saran perintah add, commit, dan push.
```

### Lanjut / perbaikan
```
Lanjutkan F-NOMOR. [Jelaskan masalah/permintaan]. Setelah selesai, perbarui entri F-NOMOR
di PROGRESS-[NAMA].md (bagian file diubah & catatan) dan beri Panduan Git yang baru.
```

### Memperbaiki temuan review / bug dari QA
```
Ada temuan di PR F-NOMOR: [tempel komentar reviewer]. Perbaiki di branch ini, perbarui
bagian "Catatan & TODO" di PROGRESS-[NAMA].md, lalu beri Panduan Git (commit jenis fix).
```

---

## 8. Ritme Tim

- **Papan tugas:** GitHub Projects (kolom To Do · In Progress · Review · Done), satu kartu per nomor fitur, diberi label nama pemilik dan nomor gelombang.
- **Standup** 2–3x seminggu di grup: selesai apa, sedang apa, terhambat apa.
- **Akhir gelombang:** Velisa menjalankan skenario uji untuk fitur yang sudah di-merge; bug dilaporkan sebagai GitHub Issue ke pemilik fitur dengan label `bug` dan nomor fitur.
- **Akses bersama:** API key sandbox (RajaOngkir, Midtrans, AI) dibagikan lewat pesan pribadi, **tidak** di grup atau repo; setiap orang mengisinya di `.env` lokal.