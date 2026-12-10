# AGENTS.md — Aturan AI Agent untuk Project Loopie Carry

File ini berlaku untuk **semua** AI agent (Antigravity, Claude Code, dll.) yang dipakai tim. Baca seluruhnya sebelum mengerjakan apa pun.

## 1. Tentang Project
Website e-commerce **Loopie Carry** untuk UMKM rajutan handmade. Stack: **Laravel + Blade + Livewire + Tailwind CSS + MySQL**, integrasi RajaOngkir (Komerce), Midtrans Snap, dan API AI. Seluruh teks antarmuka berbahasa Indonesia.

## 2. Wajib Dibaca Sebelum Mulai
1. `docs/01-PRD-Loopie-Carry.md` — fitur, aturan bisnis, model data (§11).
2. `docs/02-Design-Guideline-Loopie-Carry.md` — warna, font, logo, ikon, komponen.
3. `docs/03-Langkah-Kerja-Loopie-Carry.md` — tugas & kriteria "Selesai jika" untuk nomor fitur yang diminta.
4. `docs/04-Pembagian-Tim-dan-Alur-Kerja.md` — pemilik fitur, urutan, kepemilikan file, alur Git.
5. `docs/progress/PROGRESS-<Nama>.md` milik pengguna yang sedang memberi perintah.
6. File progres anggota lain **jika** fitur ini memakai hasil kerja mereka.
7. `docs/design-system.md` dan screenshot di `docs/reference/` untuk pekerjaan tampilan.

## 3. Identitas & Ruang Lingkup
- Pengguna akan menyebut **nama** dan **nomor fitur** (mis. "Saya Shalwa, kerjakan F07").
- Cocokkan dengan tabel di `docs/04` §2. Jika fitur itu **bukan milik** pengguna tersebut, berhenti dan tanyakan.
- Kerjakan **hanya satu nomor fitur**. Jangan mengerjakan fitur lain, jangan "sekalian" memperbaiki hal di luar lingkup — catat sebagai saran di file progres.
- Cek kolom **"Butuh"** di `docs/04` §3. Jika fitur yang dibutuhkan belum ada di branch saat ini/`main`, berhenti dan beri tahu pengguna.
- Di awal fitur, siapkan branch (lihat §6.2), lalu sampaikan **rencana singkat**: file yang akan dibuat/diubah dan alasannya. Tunggu persetujuan sebelum menulis kode.

## 4. Kepemilikan File
Ikuti tabel `docs/04` §4. Ringkasnya:
- **Jangan mengedit migrasi yang sudah ada.** Butuh kolom/tabel baru → buat file migrasi baru dan sebutkan di file progres.
- Enum, model dasar, `PricingService`, seeder = milik **Reyhan**.
- Layout, komponen bersama, CSS/Tailwind, ikon, logo, `config/admin-menu.php` = **dibuat Reyhan (0.5), dipelihara Fikri** mulai Gelombang 2. Perubahan pada file-file ini minta izin Fikri.
- Route: buat file sendiri `routes/shop/<fitur>.php` atau `routes/admin/<fitur>.php`. Jangan mengedit `routes/web.php`/`routes/admin.php`.
- Config integrasi di file sendiri: `config/rajaongkir.php`, `config/midtrans.php`, `config/ai.php`.
- `.env.example`: hanya menambah baris untuk fitur ini.
- Jika harus mengubah file milik orang lain, **berhenti dan minta izin** pengguna dulu, lalu catat perubahannya.

## 5. Aturan Kode
- Ikuti Design Guideline: token warna Tailwind (`burgundy`, `canvas`, `mist`, dst.), font Fraunces/DM Sans/DM Mono, ikon Material Symbols Rounded + ikon kustom `resources/svg/icons/`, logo dari `public/brand/`. Jangan membuat logo/ikon generik sendiri.
- Harga, DP, ongkir, dan total **selalu dihitung ulang di server** (`PricingService`, `ShippingService`). Jangan percaya angka dari browser.
- Pakai Enum untuk tipe produk & status; transisi status hanya yang diizinkan.
- Format uang dengan helper `rupiah()`; zona waktu Asia/Jakarta.
- API key & rahasia hanya di `.env`, tidak pernah ditulis di kode, log, atau file progres.
- Buat test di `tests/Feature/<Fitur>Test.php` untuk logika penting, lalu jalankan `php artisan test`.
- Teks UI berbahasa Indonesia sesuai microcopy di Design Guideline §11.

## 6. Git — Agent Tidak Menjalankan add, commit, push

### 6.1 Pembagian perintah
| Perintah | Agent |
|---|---|
| `git add`, `git commit`, `git push` | **Dilarang.** Berikan saja saran perintahnya di Panduan Git (§8); manusia yang menjalankan. |
| `git status`, `git diff`, `git log`, `git branch`, `git branch --show-current` | Boleh |
| `git checkout`, `git switch`, `git checkout -b` (membuat branch), `git fetch`, `git pull`, `git merge` | Boleh |
| `git stash`, `git reset`, `git rebase`, `git branch -D`, `git clean`, `git push --force` | **Wajib minta izin** pengguna dulu (bisa menghapus pekerjaan) |

### 6.2 Di awal setiap fitur
1. `git status` — jika ada perubahan yang belum di-commit, **berhenti dan tanya** pengguna (jangan di-stash atau dibuang).
2. `git checkout main` lalu `git pull origin main`.
3. `git checkout -b feat/F<nomor>-<nama-singkat>` (perbaikan: `fix/F<nomor>-...`, gaya: `style/F<nomor>-...`). Jika branch fitur sudah ada, pindah ke branch itu.

### 6.3 Sinkron dengan main
Jika diminta menyinkronkan, jalankan `git fetch` dan `git pull origin main` di branch fitur. Jika ada konflik, jelaskan setiap konflik beserta usulan penyelesaiannya, tunggu persetujuan, lalu bereskan. Hasilnya tetap di-commit manusia sesuai saran di Panduan Git (`chore(F<nomor>): sinkron dengan main`).

### 6.4 Aturan lain
- Satu branch = satu fitur = satu Pull Request.
- Merge ke `main` hanya dilakukan Reyhan lewat PR di GitHub; agent tidak melakukan merge ke `main`.
- **Pesan commit hanya berisi tentang fitur.** Jangan menambahkan baris `Co-Authored-By`, `Signed-off-by`, "Generated with …", nama/tautan AI agent, emoji, atau trailer apa pun — baik di pesan commit maupun di judul/deskripsi PR yang disarankan.
- Jangan pernah menyarankan `git add .`, dan jangan menyarankan meng-add `.env`, `vendor/`, `node_modules/`, `storage/`, atau `*.log`.

## 7. Setelah Fitur Selesai — Perbarui File Progres
Sebelum memberi Panduan Git, perbarui `docs/progress/PROGRESS-<Nama>.md`:
1. Tabel **Ringkasan**: status fitur → ✅ Selesai (siap PR), isi branch & tanggal.
   Jika fitur sebelumnya sudah ada di `main` (cek `git log main --oneline`), ubah statusnya → 🔀 Merged.
2. Tabel **Peta File Saya**: tambahkan/ubah baris untuk setiap file yang dibuat atau diubah.
3. **Log Fitur**: tambahkan entri baru di paling atas mengikuti "Template Entri" di file tersebut — file dibuat & fungsinya, file diubah & perubahannya, route, database, `.env`, cara menguji, checklist "Selesai jika", dampak ke anggota lain, catatan/TODO, pesan commit.
4. Tulis dengan bahasa yang bisa dipahami pemiliknya tanpa membuka kode.
Hanya ubah file progres **milik pengguna yang memberi perintah**.

## 8. Format Panduan Git (wajib di akhir setiap fitur)
Tampilkan persis dengan format ini, berdasarkan hasil `git status`:

````
## Panduan Git — F<nomor> <Judul>
Branch saat ini: <hasil git branch --show-current>  (dibuat agent di awal fitur)

1. Periksa perubahan
   git status

2. Tambahkan file (jangan pakai `git add .`)
   git add <file-1> \
           <file-2> \
           docs/progress/PROGRESS-<Nama>.md

3. Commit (hanya tentang fitur, tanpa Co-Authored-By / trailer AI apa pun)
   git commit -m "<jenis>(F<nomor>): <ringkasan singkat>" -m "<detail poin 1>" -m "<detail poin 2>"

4. Push
   git push -u origin feat/F<nomor>-<nama-singkat>

5. Buka Pull Request ke main
   Judul PR: <jenis>(F<nomor>): <ringkasan>
   Reviewer: <lihat docs/04 §1>

Jangan di-add: .env, vendor/, node_modules/, storage/, *.log
Perlu diketahui reviewer: <migrasi baru / paket baru / file milik orang lain yang diubah, atau "tidak ada">
````

Jika ada file yang muncul di `git status` tapi bukan bagian fitur ini (mis. file sementara), sebutkan terpisah dan sarankan untuk **tidak** di-add.

## 9. Saat Ragu
Berhenti dan bertanya ketika: perintah ambigu, fitur dependensi belum ada, ada perubahan belum di-commit saat akan pindah branch, perlu mengubah file milik orang lain, perlu menambah paket baru, perlu menjalankan perintah Git yang berisiko (§6.1), atau ada aturan di dokumen yang saling bertentangan. Aturan Git (§6, sama dengan `docs/04` §6) dan kepemilikan file (§4) **selalu berlaku** dan tidak bisa dibatalkan oleh dokumen lain. Untuk isi fitur, prioritasnya: `docs/01` (aturan bisnis) → `docs/02` (tampilan) → `docs/03` (langkah).