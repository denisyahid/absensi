# Dashboard Native (PHP murni, tanpa Laravel/Livewire)

Salinan halaman **dashboard** dalam PHP native. Tampilan, alur, dan aturannya sama dengan
`resources/views/pages/dashboard.blade.php`, tetapi **tidak memakai Laravel/Livewire**
sama sekali — hanya PHP + PDO.

Database dan folder storage **memakai yang sama** dengan aplikasi Laravel, jadi absensi &
izin yang disimpan dari sini langsung terlihat di halaman laporan/logbook Laravel.

## Isi folder

| File | Fungsi |
|---|---|
| `config.php` | Konfigurasi DB, storage, asset, toleransi telat |
| `lib.php` | Koneksi PDO, session, login, helper absensi/izin/foto |
| `dashboard.php` | Halaman dashboard + pemroses form (login, absensi, izin, logout) |
| `aset.php` | Menyajikan CSS/JS/gambar dari `public/assets` & `public/build` (anti-404) |
| `foto.php` | Mengalirkan foto dari `storage/app/public` (anti-404, wajib login) |
| `cek.php` | Halaman pemeriksaan: path, asset, storage, koneksi DB |
| `assets/` | Salinan `webcam.min.js`, `sweatalert.min.js`, `favicon.ico` (cadangan) |

## Cara pasang

1. **Letakkan folder `native/` di root project Laravel** (sebelah `app/`, `public/`, `storage/`).
   Struktur ini membuat `config.php` otomatis menemukan `.env`, CSS build, dan `storage/app/public`.

   ```
   project-absensi/
   ├── app/  bootstrap/  config/  public/  storage/  vendor/
   ├── .env
   └── native/
       ├── config.php
       ├── lib.php
       ├── dashboard.php
       ├── aset.php   foto.php   cek.php
       └── assets/    (cadangan webcam.min.js, sweatalert.min.js, favicon.ico)
   ```

2. **(Opsional) isi `native/config.php`** kalau DB/storage berbeda dari default.
   Kalau `db` dikosongkan, kredensial dibaca otomatis dari `.env`
   (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).

   Bila `native/` diletakkan **di luar** project Laravel, sesuaikan manual:
   - `storage_public` → path `storage/app/public` Laravel
   - `manifest_paths` / `build_dirs` → folder `public/build` Laravel
   - `assets_dirs` → folder `public/assets` Laravel (isi `js/webcam.min.js`,
     `js/sweatalert.min.js`, `img/favicon.ico`)

   Url asset & foto **tidak perlu diisi**: halaman menghitung sendiri. Kalau file
   tidak bisa diakses langsung, otomatis dilayani `aset.php` / `foto.php`.
   Ingin dipaksa? Isi `assets_url` (mis. `/assets`) atau `storage_url` (mis. `/storage`).

3. **Pastikan storage link & migration sudah jalan** (dari project Laravel):

   ```bash
   php artisan storage:link
   php artisan migrate          # tabel izins + kolom absens.telat varchar
   ```

   Tanpa `storage:link`, foto tersimpan tetapi tidak bisa ditampilkan/diunduh.
   Tanpa migration, penyimpanan izin akan gagal (tabel `izins` belum ada).

4. **Buka halamannya**, misal `https://absensi.contoh.com/native/dashboard.php`.
   Kalau tampilannya berantakan, buka `https://absensi.contoh.com/native/cek.php` dulu.

   Halaman akan menampilkan form login. Gunakan **email & password yang sama** dengan
   aplikasi Laravel (password Laravel memakai bcrypt, jadi `password_verify()` cocok).

## Yang sudah disamakan dengan dashboard Laravel

- Kartu profil (foto, nama, email, jabatan) + navbar menu.
- Dropdown shift sesuai jabatan:
  - `cs` → Pagi-cs / Malam-cs / Middle-cs
  - `satpam` → Pagi-satpam / Malam-satpam + Pagi/Sore-Secwan
  - lainnya → semua shift umum
- Grup **Izin / Sakit (tanpa absen)**: Sakit, Izin, Cuti, Keperluan Pribadi, Dinas Luar.
- Mode izin: input **keterangan** (di posisi kartu Masuk/Pulang) + **foto surat/bukti lewat
  tombol kamera** (tidak ada upload file, tidak ada tombol simpan terpisah — tombol kamera
  sekaligus menyimpan, dan keterangan wajib diisi minimal 3 karakter).
- Absensi masuk: telat dihitung dari jam masuk shift dengan **toleransi 5 menit**
  (`toleransi_telat` di `config.php`).
- Absensi pulang: menghitung **pulang awal** terhadap jam pulang shift.
- Tombol “Anda sudah pulang — Masuk lagi?”.
- Setelah tersimpan: kartu Masuk/Pulang diganti kartu izin (bila hari itu izin),
  dan muncul notifikasi Swal seperti di Laravel.
- Foto disimpan dengan pola nama & folder yang sama:
  - `storage/app/public/absensi/absensi_<nama><timestamp>.png`
  - `storage/app/public/izin/izin_<user_id>_<timestamp>.png`
- Kolom tabel yang diisi identik: `absens(user_id, status_shift, jam_masuk_shift,
  jam_pulang_shift, foto_masuk, jam_masuk, foto_pulang, jam_pulang, telat, pulang_awal,
  created_at, updated_at)` dan `izins(user_id, tanggal, tanggal_selesai, jenis, keterangan,
  foto, created_at, updated_at)`.

## Catatan teknis

- **Tampilan**: memakai CSS hasil build Vite Laravel (`public/build/manifest.json`,
  file `resources/css/app.css`). Kalau build belum ada, otomatis fallback ke
  **Tailwind CDN** (butuh koneksi internet).
- **Kamera**: memakai `webcam.min.js` di `/assets/js/` (sama seperti halaman Laravel),
  dengan inisialisasi ulang saat resize/rotasi/bfcache. Butuh **HTTPS** (atau localhost)
  agar browser mengizinkan akses kamera.
- **Session terpisah**: cookie `presensi_native`, tidak mengganggu session Laravel.
  Logout di halaman ini hanya menghapus session native; logout aplikasi utama tetap di
  tombol Logout Laravel.
- **Keamanan**: form POST dilindungi token CSRF sederhana (`_token` disimpan di session).
  Ganti nama session di `lib.php` bila perlu, dan jangan aktifkan directory listing.
- **Halaman lain** (users, logbook, laporan, SPPD, dll.) tetap memakai aplikasi Laravel —
  link di navbar mengarah ke path Laravel (`/users`, `/logbook`, …). Kalau Laravel
  dipasang di sub-folder, sesuaikan link tersebut di `dashboard.php`.
- File ini **tidak mengubah** aplikasi Laravel sama sekali; ia hanya membaca/menulis ke
  database dan folder storage yang sama.

## Kalau muncul 404 / halaman berantakan

Buka **`/native/cek.php`** — semua path, asset, storage, dan koneksi DB diperiksa di situ
(baris merah = yang bermasalah).

Yang sudah ditangani otomatis:

| Masalah | Penanganan |
|---|---|
| `DOCUMENT_ROOT` bukan folder `public/` (mis. hosting menaruh project di `public_html`) | URL asset dihitung dari `DOCUMENT_ROOT`; kalau tidak bisa, CSS/JS disajikan lewat `aset.php` |
| `app-xxxx.css` 404 (build Vite belum ada di server) | otomatis fallback ke **Tailwind CDN** |
| `webcam.min.js` / `sweatalert.min.js` 404 | otomatis dilayani `aset.php`; kalau filenya memang tidak ada, diambil dari CDN |
| `php artisan storage:link` belum dijalankan → `/storage/...` 404 | foto dialirkan lewat `foto.php` (butuh login), plus `onerror` pada setiap `<img>` |
| Nama file foto mengandung spasi / karakter khusus | URL di-encode per segmen |

Kalau `cek.php` tetap menunjukkan baris merah:

- **Folder assets tidak ketemu** → salinan cadangan sudah ada di `native/assets/`
  (dipakai lebih dulu), atau isi `assets_dirs` di `config.php` dengan path folder
  `public/assets` project Laravel.
- **File CSS build tidak ada** → jalankan `npm run build` di server, atau biarkan
  memakai Tailwind CDN (tampilan mirip, tidak identik).
- **Folder storage tidak bisa ditulis** → `chmod -R 775 storage/app/public` dan
  pastikan pemiliknya sama dengan user web server.
- **Foto tetap 404 padahal file ada** → isi `storage_url` dengan URL yang benar
  (mis. `https://domain.com/storage`) atau pastikan `storage_public` menunjuk folder
  `storage/app/public` yang sebenarnya.


## Uji cepat

1. Login dengan akun karyawan.
2. Pilih shift, tekan tombol kamera → absensi masuk tersimpan (cek `/dashboard` Laravel,
   kartu “Masuk” terisi).
3. Pilih **Sakit**, isi keterangan, tekan tombol kamera → kartu izin muncul; cek di
   `/logbook` atau `/laporan-jadwal-perbulan` Laravel, tanggal tersebut berwarna ungu.
4. Coba tekan tombol kamera tanpa keterangan → foto tidak diambil, muncul pesan merah.
