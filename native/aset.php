<?php

/**
 * Penyaji asset halaman native (js, css, gambar, font).
 *
 * Dipakai otomatis oleh aset_url()/css_url() kalau file asset tidak bisa
 * diakses langsung lewat URL — misalnya DOCUMENT_ROOT bukan folder `public/`
 * atau folder `native/` dipindah ke tempat lain. Jadi halaman tetap tampil
 * normal tanpa perlu mengubah konfigurasi web server.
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

$file = str_starts_with($rel, 'build/')
    ? cari_build(substr($rel, strlen('build/')))
    : cari_aset($rel);

if ($file === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Asset tidak ditemukan: ' . $rel;

    return;
}

$ext = strtolower((string) pathinfo($file, PATHINFO_EXTENSION));

$mime = [
    'js' => 'application/javascript; charset=utf-8',
    'mjs' => 'application/javascript; charset=utf-8',
    'css' => 'text/css; charset=utf-8',
    'json' => 'application/json; charset=utf-8',
    'map' => 'application/json; charset=utf-8',
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif' => 'image/gif',
    'webp' => 'image/webp',
    'svg' => 'image/svg+xml',
    'ico' => 'image/x-icon',
    'woff' => 'font/woff',
    'woff2' => 'font/woff2',
    'ttf' => 'font/ttf',
    'otf' => 'font/otf',
    'eot' => 'application/vnd.ms-fontobject',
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

if ($ext === 'css') {
    echo tulis_css((string) file_get_contents($file), $file);

    return;
}

header('Content-Length: ' . (string) filesize($file));

readfile($file);

/**
 * URL untuk sebuah file asset (dipakai saat menulis ulang url() di CSS).
 */
function url_untuk_file(string $file): string
{
    $langsung = url_statis($file);

    if ($langsung !== null) {
        return $langsung;
    }

    $norm = str_replace('\\', '/', $file);

    foreach ((array) cfg('build_dirs', []) as $dir) {
        $awalan = rtrim(str_replace('\\', '/', (string) $dir), '/') . '/';

        if (str_starts_with($norm, $awalan)) {
            return url_native() . '/aset.php?f=' . rawurlencode('build/' . substr($norm, strlen($awalan)));
        }
    }

    foreach ((array) cfg('assets_dirs', []) as $dir) {
        $awalan = rtrim(str_replace('\\', '/', (string) $dir), '/') . '/';

        if (str_starts_with($norm, $awalan)) {
            return url_native() . '/aset.php?f=' . rawurlencode(substr($norm, strlen($awalan)));
        }
    }

    return '';
}

/**
 * Tulis ulang url(...) relatif di CSS jadi absolut lewat aset.php,
 * supaya font/gambar hasil build Vite tetap termuat.
 */
function tulis_css(string $css, string $file): string
{
    $folder = str_replace('\\', '/', dirname($file));

    $hasil = preg_replace_callback(
        '#url\(\s*([\'"]?)([^\'")]+)\1\s*\)#i',
        function (array $m) use ($folder): string {
            $url = trim($m[2]);

            if (
                $url === ''
                || $url[0] === '#'
                || str_starts_with($url, 'data:')
                || str_starts_with($url, 'http:')
                || str_starts_with($url, 'https:')
                || str_starts_with($url, '//')
                || str_starts_with($url, '/')
            ) {
                return $m[0];
            }

            $tanpaQuery = explode('?', $url)[0];
            $target = path_absolut($folder . '/' . $tanpaQuery);

            if (! is_file($target)) {
                return $m[0];
            }

            $baru = url_untuk_file($target);

            return $baru === '' ? $m[0] : 'url("' . $baru . '")';
        },
        $css,
    );

    return $hasil === null ? $css : $hasil;
}
