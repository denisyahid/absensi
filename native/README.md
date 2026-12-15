# Dashboard & Logbook Native (PHP murni, tanpa Laravel/Livewire)

Dua halaman dalam PHP native yang memakai **database** dan **folder storage** yang sama
dengan aplikasi Laravel:

1. **`index.php` — Dashboard izin/sakit.** Khusus **Sakit** & **Izin**: pilih jenis, isi
   keterangan, foto surat/bukti dari kamera. Tidak ada pilihan shift dan tidak ada
   tombol Masuk/Pulang — absensi shift tetap di aplikasi Laravel.
2. **`logbook.php` — Logbook.** Matriks tanggal × karyawan berisi absensi (shift, jam
   masuk/pulang, telat, pulang awal), izin/sakit (blok ungu + bukti foto), dan tombol
   Lihat/Isi Logbook seperti halaman `/logbook` Laravel.

Navigasi memakai **dropdown dari komponen profil** di kanan atas (tanpa menu bar panjang):
**Dashboard, Izin / Sakit, Logbook, Laporan Jadwal**, lalu **Daftar User & SPPD khusus
jabatan manajemen**, dan Logout. Menu Laporan sudah dihapus.

## Isi folder

| File | Fungsi |
|---|---|
| `index.php` | Dashboard izin/sakit + pemroses form (login, simpan izin, logout) |
| `logbook.php` | Halaman logbook (filter bulan/tahun/cari, desktop & mobile) |
| `nav.php` | Navbar + dropdown profil (dipakai kedua halaman) |
| `lib.php` | PDO, session, login, helper izin/absensi/foto, URL CDN & gambar |
| `config.php` | Konfigurasi DB, storage, URL CDN, link Laravel |
| `aset.php` | Menyajikan gambar lokal (favicon) kalau tidak bisa diakses langsung |
| `foto.php` | Mengalirkan foto dari `storage/app/public` (anti-404, wajib login) |
| `cek.php` | Halaman pemeriksaan: path, CDN, storage, koneksi DB |
| `assets/` | Gambar lokal (`img/favicon.ico`) — CSS & JS tidak disimpan di sini |

## Cara pasang

1. **Letakkan folder `native/` di root project Laravel** (sebelah `app/`, `public/`, `storage/`).

   ```
   project-absensi/
   ├── app/  bootstrap/  config/  public/  storage/  vendor/
   ├── .env
   └── native/
       ├── index.php   logbook.php   nav.php
       ├── lib.php     config.php
       ├── aset.php    foto.php      cek.php
       └── assets/img/favicon.ico
   ```

2. **(Opsional) isi `native/config.php`** kalau DB/storage berbeda dari default.
   Kalau `db` dikosongkan, kredensial dibaca otomatis dari `.env`
   (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).

   Bila `native/` diletakkan **di luar** project Laravel, sesuaikan manual:
   - `storage_public` → path `storage/app/public` Laravel
   - `assets_dirs` → folder gambar lokal (`img/favicon.ico`)
   - `laravel_url` → alamat aplikasi Laravel kalau beda folder/domain, mis. `/absensi`

   URL CDN (`tailwind_cdn`, `sweetalert_cdn`, `webcam_cdn`), gambar, dan foto
   **tidak perlu diisi**: sudah otomatis. CSS & JavaScript selalu dari CDN.

3. **Pastikan storage link & migration sudah jalan** (dari project Laravel):

   ```bash
   php artisan storage:link
   php artisan migrate          # tabel izins + kolom absens.telat varchar
   ```

4. **Buka halamannya** — tanpa nama file, langsung termuat:

   - `https://absensi.contoh.com/native/` → dashboard izin/sakit
   - `https://absensi.contoh.com/native/logbook.php` → logbook

   Kalau tampilannya berantakan, buka `https://absensi.contoh.com/native/cek.php` dulu.

## Perilaku dashboard (`index.php`)

- Kartu profil (foto, nama, email, jabatan) dan kartu izin hari ini bila sudah ada.
- Dropdown berisi **hanya Sakit dan Izin**.
- Setelah jenis dipilih, muncul kartu **keterangan** (di atas kamera).
- Tombol kamera = tombol simpan: keterangan < 3 karakter → foto tidak diambil dan
  muncul pesan merah. Tidak ada upload file, tidak ada tombol simpan terpisah.
- **Kamera belakang** dipakai otomatis di HP (cocok untuk foto surat sakit / bukti izin).
  Tombol kecil di pojok kanan atas kamera untuk berganti ke kamera depan; pilihan
  diingat browser (localStorage). Kalau perangkat tidak punya kamera belakang
  (mis. laptop) otomatis kembali ke kamera depan, dan pratinjau kamera depan dicerminkan
  sedangkan kamera belakang tidak.
- Data masuk ke `izins(user_id, tanggal, tanggal_selesai, jenis, keterangan, foto, ...)`,
  foto ke `storage/app/public/izin/izin_{user_id}_{timestamp}.png` — sama seperti Laravel,
  jadi otomatis tampil di logbook/laporan.

## Perilaku logbook (`logbook.php`)

- Filter **bulan**, **tahun**, dan **cari** (nama/email/jabatan), 10 karyawan per halaman.
- Jabatan selain `manajemen` hanya melihat dirinya sendiri (sama seperti Laravel).
- Desktop: grid tanggal 1–akhir bulan; tiap sel berisi shift + jam masuk–pulang,
  telat/pulang awal (format `00:00`), atau blok ungu izin + thumbnail bukti.
- Mobile: daftar per karyawan, hanya hari yang ada absensi/logbook/izin.
- Tombol **Lihat Logbook** / **Isi Logbook** mengarah ke halaman Laravel
  (`/logbook/{id}`, `/logbook/isi?tanggal=d-m-Y`).

## Halaman Izin / Sakit (Laravel)

Menu **Izin / Sakit** di dropdown membuka halaman `/izin` pada aplikasi Laravel —
tabel izin/sakit per bulan (default bulan sekarang), filter bulan/tahun/jenis/nama,
tombol **Tambah Izin / Sakit** yang menonjol, dan bukti foto. Menu ini butuh sesi
Laravel (session native terpisah), jadi kalau belum login di aplikasi utama akan
diminta login dulu di sana.

## Aturan yang disamakan dengan Laravel

- Login memakai tabel `users` (`password_verify`, cocok dengan hash bcrypt Laravel).
- Label jenis izin: Sakit, Izin (dashboard native); Cuti/Keperluan/Dinas tetap tampil
  di logbook bila diinput dari aplikasi Laravel.
- Telat/pulang awal dihitung dari teks `"X jam Y menit"` seperti di Laravel.

## Catatan teknis

- **Tampilan & JavaScript: CDN, tanpa build.** Tailwind CSS (`cdn.tailwindcss.com`),
  SweetAlert2 (jsDelivr), dan Webcam.js (cdnjs) dimuat langsung dari internet — tidak
  perlu `npm run build`, `public/build`, atau menyalin library ke server. URL-nya bisa
  diganti di `native/config.php` (`tailwind_cdn`, `sweetalert_cdn`, `webcam_cdn`).
- Konsekuensinya server **butuh koneksi internet**; kalau ingin sepenuhnya offline,
  simpan file library sendiri lalu arahkan tiga nilai `*_cdn` di atas ke URL lokal.
- **Session terpisah** (`presensi_native`), tidak mengganggu session Laravel.
- Kamera butuh **HTTPS** (atau localhost) agar browser mengizinkan akses kamera.
- Default kamera belakang hanya di halaman native; dashboard Laravel tidak diubah.
- Halaman lain (users, laporan, SPPD, detail logbook) tetap memakai Laravel.

## Kalau muncul 404 / halaman berantakan

Buka **`/native/cek.php`** — semua path, asset, storage, dan koneksi DB diperiksa di situ
(baris merah = yang bermasalah).

| Masalah | Penanganan otomatis |
|---|---|
| `DOCUMENT_ROOT` bukan folder `public/` | favicon dihitung dari `DOCUMENT_ROOT`; kalau tidak bisa → `aset.php` |
| Tampilan polos / tanpa gaya | Tailwind dari CDN tidak termuat → cek koneksi internet server |
| Notifikasi / kamera tidak jalan | SweetAlert2 / Webcam.js dari CDN tidak termuat → cek koneksi |
| `/storage/...` 404 (storage:link belum ada) | foto dialirkan `foto.php` + `onerror` pada setiap `<img>` |
| Nama file foto berspasi | URL di-encode per segmen (`%20`) |

Kalau `cek.php` tetap merah:

- **Tampilan polos / tombol kamera tidak muncul** → pastikan server bisa membuka
  `cdn.tailwindcss.com`, `cdn.jsdelivr.net`, dan `cdnjs.cloudflare.com` (cek di `cek.php`).
- **Favicon tidak muncul** → tidak masalah (hanya ikon tab), atau isi `assets_dirs`.
- **Folder storage tidak bisa ditulis** → `chmod -R 775 storage/app/public`.
- **Foto 404 padahal file ada** → isi `storage_url` (mis. `https://domain.com/storage`)
  atau pastikan `storage_public` menunjuk folder `storage/app/public` sebenarnya.

## Uji cepat

1. Login dengan akun karyawan.
2. Pilih **Sakit**, isi keterangan, tekan tombol kamera → kartu izin muncul; cek di
   `/logbook` Laravel, tanggal tersebut berwarna ungu.
3. Tekan tombol kamera tanpa keterangan → foto tidak diambil, muncul pesan merah.
4. Buka **Logbook** dari dropdown profil → cek absensi & izin bulan ini tampil.
