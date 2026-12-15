<?php

/**
 * Konfigurasi dashboard native (PHP murni, tanpa Laravel/Livewire).
 *
 * Nilai yang dikosongkan ('') akan diambil otomatis dari file .env Laravel
 * bila folder `native/` diletakkan di dalam root project Laravel.
 */

return [
    'app_name' => 'Presensi',
    'timezone' => 'Asia/Jakarta',

    // ===== Database (harus sama dengan database Laravel) =====
    'db' => [
        'host' => '',      // contoh: 127.0.0.1
        'port' => '',      // contoh: 3306
        'name' => '',      // contoh: absensi
        'user' => '',      // contoh: root
        'pass' => '',      // contoh: rahasia
    ],

    // ===== Storage =====
    // Folder fisik hasil `php artisan storage:link` (storage/app/public)
    'storage_public' => dirname(__DIR__) . '/storage/app/public',
    // Biarkan '' = URL foto dideteksi otomatis (pakai /storage kalau bisa,
    // kalau tidak dialirkan lewat foto.php supaya tidak 404).
    // Isi mis. '/storage' kalau ingin dipaksa selalu lewat symlink.
    'storage_url' => '',

    // Sub-folder foto (sama seperti aplikasi Laravel)
    'folder_foto_absen' => 'absensi',
    'folder_foto_izin' => 'izin',

    // ===== Aset dari CDN (tanpa npm / build Vite) =====
    // CSS dan JavaScript selalu diambil dari internet, jadi folder native/
    // tidak butuh file hasil build ataupun salinan library.
    'tailwind_cdn' => 'https://cdn.tailwindcss.com',
    'sweetalert_cdn' => 'https://cdn.jsdelivr.net/npm/sweetalert2@11',
    'webcam_cdn' => 'https://cdnjs.cloudflare.com/ajax/libs/webcamjs/1.0.26/webcam.min.js',

    // Folder gambar lokal (favicon, logo). Hanya untuk gambar — CSS & JS
    // tetap dari CDN di atas.
    'assets_dirs' => [
        __DIR__ . '/assets',
        dirname(__DIR__) . '/public/assets',
        dirname(__DIR__) . '/assets',
    ],

    // ===== Link ke halaman Laravel (menu dropdown selain Dashboard/Logbook) =====
    // Kosong = satu domain, halaman Laravel di root (mis. /users).
    // Isi mis. '/absensi' atau 'https://domain.com/absensi' kalau beda lokasi.
    'laravel_url' => '',

    // ===== Aturan absensi (samakan dengan dashboard Laravel) =====
    'toleransi_telat' => 5,             // menit; telat <= nilai ini tidak dihitung
    'wajib_verifikasi_email' => false,  // true = hanya user dengan email_verified_at
];
