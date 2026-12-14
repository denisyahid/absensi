<?php

/**
 * Halaman pemeriksaan cepat dashboard native.
 * Buka /native/cek.php kalau halaman dashboard tampil berantakan
 * (CSS/JS/foto 404) untuk melihat path mana yang tidak ditemukan.
 */

declare(strict_types=1);

require __DIR__ . '/lib.php';

mulai_session();

/** @var array<int, array{0:string,1:string,2:bool}> */
$baris = [];

$cek = static function (string $label, string $nilai, bool $ok = true) use (&$baris): void {
    $baris[] = [$label, $nilai, $ok];
};

$cek('PHP', PHP_VERSION . ' (' . PHP_SAPI . ')');
$cek('Timezone', date_default_timezone_get());
$cek('DOCUMENT_ROOT', (string) (docroot() ?? '-'), docroot() !== null);
$cek('SCRIPT_NAME', (string) ($_SERVER['SCRIPT_NAME'] ?? '-'));
$cek('URL folder native', url_native() . '/');
$cek('Folder project', proyek_root(), is_dir(proyek_root()));

// ---------- CSS ----------
$cssRel = css_build_rel();
$cek('Manifest Vite', $cssRel === null ? 'tidak ditemukan (pakai Tailwind CDN)' : 'ditemukan', $cssRel !== null);
$cek('File CSS build', $cssRel === null ? '-' : $cssRel, $cssRel !== null && cari_build($cssRel) !== null);
$cssUrl = css_url();
$cek('URL CSS dipakai', (string) ($cssUrl ?? cfg('tailwind_cdn')), true);

// ---------- JS ----------
$jsWebcam = aset_url('js/webcam.min.js');
$jsSweet = aset_url('js/sweatalert.min.js');
$cek('File webcam.min.js', cari_aset('js/webcam.min.js') ?? 'TIDAK ADA', cari_aset('js/webcam.min.js') !== null);
$cek('URL webcam.min.js', $jsWebcam);
$cek('File sweatalert.min.js', cari_aset('js/sweatalert.min.js') ?? 'TIDAK ADA', cari_aset('js/sweatalert.min.js') !== null);
$cek('URL sweatalert.min.js', $jsSweet);
$cek('Folder assets', implode(' | ', (array) cfg('assets_dirs')));

// ---------- Storage ----------
$storage = rtrim((string) cfg('storage_public'), '/');
$cek('Folder storage', $storage, is_dir($storage));
$cek('Storage bisa ditulis', is_writable($storage) ? 'ya' : 'TIDAK (foto tidak akan tersimpan)', is_writable($storage));
$link = proyek_root() . '/public/storage';
$cek('Symlink public/storage', is_link($link) ? 'ada' : 'tidak ada (foto lewat foto.php)', is_link($link) || is_dir($link));

$user = user_login();
$cek('Status login', $user ? 'sudah login: ' . (string) $user['email'] : 'belum login', $user !== null);

if ($user && ! empty($user['foto'])) {
    $cek('URL foto user', url_foto((string) $user['foto']), is_file(foto_fisik((string) $user['foto'])));
}

// ---------- Database ----------
try {
    $pdo = db();
    $namaDb = (string) (cfg('db')['name'] ?? '');

    if ($namaDb === '') {
        $namaDb = (string) env_laravel('DB_DATABASE', '?');
    }

    $cek('Koneksi database', 'OK (' . $namaDb . ')', true);

    foreach (['users', 'absens', 'izins'] as $tabel) {
        $ada = false;

        try {
            $pdo->query('SELECT 1 FROM ' . $tabel . ' LIMIT 1');
            $ada = true;
        } catch (Throwable $e) {
            $ada = false;
        }

        $cek('Tabel ' . $tabel, $ada ? 'ada' : 'TIDAK ADA / tidak bisa dibaca', $ada);
    }
} catch (Throwable $e) {
    $cek('Koneksi database', 'GAGAL: ' . $e->getMessage(), false);
}

?><!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pemeriksaan Dashboard Native</title>
    <style>
        body { font-family: ui-sans-serif, system-ui, sans-serif; margin: 0; padding: 16px; background: #f3f4f6; color: #111827; }
        h1 { font-size: 18px; }
        table { width: 100%; max-width: 900px; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0, 0, 0, .1); }
        td { padding: 8px 10px; border-bottom: 1px solid #e5e7eb; font-size: 13px; vertical-align: top; }
        td:first-child { width: 200px; color: #4b5563; }
        .ok { color: #047857; }
        .bad { color: #b91c1c; font-weight: 600; }
        code { background: #f3f4f6; padding: 1px 4px; border-radius: 4px; word-break: break-all; }
        p { font-size: 13px; color: #4b5563; }
        a { color: #1d4ed8; }
    </style>
</head>

<body>
    <h1>Pemeriksaan Dashboard Native</h1>
    <p>Semua baris berwarna hijau = siap dipakai. Baris merah menandakan file/path yang belum ketemu.</p>

    <table>
        <?php foreach ($baris as $b): ?>
            <tr>
                <td><?= e($b[0]) ?></td>
                <td class="<?= $b[2] ? 'ok' : 'bad' ?>"><code><?= e($b[1]) ?></code></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <p><a href="dashboard.php">&larr; Kembali ke dashboard</a></p>
</body>

</html>
