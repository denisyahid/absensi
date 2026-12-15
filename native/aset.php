<?php

/**
 * Penyaji GAMBAR lokal halaman native (favicon, logo).
 *
 * CSS (Tailwind) dan JavaScript (SweetAlert2, Webcam.js) diambil langsung
 * dari CDN, jadi file ini hanya dipakai kalau gambar tidak bisa diakses
 * langsung lewat URL — misalnya DOCUMENT_ROOT bukan folder `public/`.
 */

declare(strict_types=1);

require __DIR__ . '/lib.php';

$rel = (string) ($_GET['f'] ?? '');
$rel = str_replace(['\\', "\0"], '/', $rel);

if ($rel === '' || str_contains($rel, '..')) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Asset tidak valid.';

    return;
}

$file = cari_aset($rel);

if ($file === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Asset tidak ditemukan: ' . $rel;

    return;
}

$ext = strtolower((string) pathinfo($file, PATHINFO_EXTENSION));

$mime = [
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif' => 'image/gif',
    'webp' => 'image/webp',
    'svg' => 'image/svg+xml',
    'ico' => 'image/x-icon',
][$ext] ?? null;

if ($mime === null) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Tipe file tidak diizinkan.';

    return;
}

header('Content-Type: ' . $mime);
header('Cache-Control: public, max-age=604800');
header('X-Content-Type-Options: nosniff');

header('Content-Length: ' . (string) filesize($file));

readfile($file);
