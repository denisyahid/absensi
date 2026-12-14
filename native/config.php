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
    // URL publik folder tersebut (hasil symlink di public/storage)
    'storage_url' => '/storage',

    // Sub-folder foto (sama seperti aplikasi Laravel)
    'folder_foto_absen' => 'absensi',
    'folder_foto_izin' => 'izin',

    // ===== Asset =====
    // Kalau CSS hasil build Vite ditemukan, halaman memakai CSS Laravel
    // (tampilan sama persis). Kalau tidak ada, fallback ke Tailwind CDN.
    'manifest_paths' => [
        dirname(__DIR__) . '/public/build/manifest.json',
        dirname(__DIR__) . '/public/build/.vite/manifest.json',
    ],
    'assets_url' => '/assets',          // lokasi webcam.min.js & sweatalert.min.js
    'tailwind_cdn' => 'https://cdn.tailwindcss.com',

    // ===== Aturan absensi (samakan dengan dashboard Laravel) =====
    'toleransi_telat' => 5,             // menit; telat <= nilai ini tidak dihitung
    'wajib_verifikasi_email' => false,  // true = hanya user dengan email_verified_at
];
