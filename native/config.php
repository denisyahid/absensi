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

    // ===== Asset =====
    // Kalau CSS hasil build Vite ditemukan, halaman memakai CSS Laravel
    // (tampilan sama persis). Kalau tidak ada, fallback ke Tailwind CDN.
    'manifest_paths' => [
        dirname(__DIR__) . '/public/build/manifest.json',
        dirname(__DIR__) . '/public/build/.vite/manifest.json',
        dirname(__DIR__) . '/build/manifest.json',
    ],

    // Folder fisik asset (berisi js/webcam.min.js, js/sweatalert.min.js, img/...).
    // native/assets = salinan cadangan supaya halaman tetap jalan walau
    // folder public/assets Laravel tidak ikut dipindah.
    'assets_dirs' => [
        __DIR__ . '/assets',
        dirname(__DIR__) . '/public/assets',
        dirname(__DIR__) . '/assets',
    ],

    // Folder fisik hasil build Vite (manifest.json + assets/*.css)
    'build_dirs' => [
        dirname(__DIR__) . '/public/build',
        dirname(__DIR__) . '/build',
    ],

    // Biarkan '' = URL asset dihitung otomatis. Isi mis. '/assets' atau
    // 'https://cdn.contoh.com/assets' kalau ingin dipaksa.
    'assets_url' => '',
    'tailwind_cdn' => 'https://cdn.tailwindcss.com',

    // ===== Link ke halaman Laravel (menu dropdown selain Dashboard/Logbook) =====
    // Kosong = satu domain, halaman Laravel di root (mis. /users).
    // Isi mis. '/absensi' atau 'https://domain.com/absensi' kalau beda lokasi.
    'laravel_url' => '',

    // ===== Aturan absensi (samakan dengan dashboard Laravel) =====
    'toleransi_telat' => 5,             // menit; telat <= nilai ini tidak dihitung
    'wajib_verifikasi_email' => false,  // true = hanya user dengan email_verified_at
];
