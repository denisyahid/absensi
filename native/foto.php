<?php

/**
 * Pengalir foto dari storage/app/public.
 *
 * Dipakai otomatis oleh url_foto() kalau folder storage tidak bisa diakses
 * langsung lewat URL (symlink `php artisan storage:link` belum ada atau
 * DOCUMENT_ROOT bukan folder `public/`). Wajib login.
 */

declare(strict_types=1);

require __DIR__ . '/lib.php';

mulai_session();

if (! user_login()) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Akses ditolak. Silakan login dulu di dashboard.';

    return;
}

$path = str_replace(['\\', "\0"], '/', (string) ($_GET['p'] ?? ''));

if ($path === '' || str_contains($path, '..')) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Path foto tidak valid.';

    return;
}

$base = realpath(rtrim((string) cfg('storage_public'), '/'));
$file = realpath(foto_fisik($path));

if (
    $base === false
    || $file === false
    || ! str_starts_with($file, $base . DIRECTORY_SEPARATOR)
    || ! is_file($file)
) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Foto tidak ditemukan.';

    return;
}

$ext = strtolower((string) pathinfo($file, PATHINFO_EXTENSION));

$mime = [
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'webp' => 'image/webp',
    'gif' => 'image/gif',
    'bmp' => 'image/bmp',
][$ext] ?? null;

if ($mime === null) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Tipe file tidak diizinkan.';

    return;
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($file));
header('Cache-Control: private, max-age=86400');
header('X-Content-Type-Options: nosniff');

readfile($file);
