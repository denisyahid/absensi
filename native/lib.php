<?php

/**
 * Helper dashboard native: koneksi DB, session, auth, izin, absensi, foto.
 * PHP murni — tidak memakai Laravel sama sekali.
 */

declare(strict_types=1);

date_default_timezone_set((string) (require __DIR__ . '/config.php')['timezone']);

// ---------------------------------------------------------------------------
// Konfigurasi & .env
// ---------------------------------------------------------------------------

function cfg(?string $key = null, $default = null)
{
    static $config = null;

    if ($config === null) {
        $config = require __DIR__ . '/config.php';
    }

    if ($key === null) {
        return $config;
    }

    return $config[$key] ?? $default;
}

/** Baca nilai dari .env Laravel (kalau ada) tanpa memuat framework. */
function env_laravel(string $key, $default = null)
{
    static $values = null;

    if ($values === null) {
        $values = [];
        $path = dirname(__DIR__) . '/.env';

        if (is_readable($path)) {
            foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);

                if ($line === '' || $line[0] === '#' || ! str_contains($line, '=')) {
                    continue;
                }

                [$k, $v] = explode('=', $line, 2);
                $v = trim($v);

                if (strlen($v) > 1 && ($v[0] === '"' || $v[0] === "'")) {
                    $v = substr($v, 1, -1);
                }

                $values[trim($k)] = $v;
            }
        }
    }

    return $values[$key] ?? $default;
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $db = cfg('db', []);

    $host = $db['host'] ?: env_laravel('DB_HOST', '127.0.0.1');
    $port = $db['port'] ?: env_laravel('DB_PORT', '3306');
    $name = $db['name'] ?: env_laravel('DB_DATABASE', 'absensi');
    $user = $db['user'] ?: env_laravel('DB_USERNAME', 'root');
    $pass = $db['pass'] !== '' ? $db['pass'] : (string) env_laravel('DB_PASSWORD', '');

    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ],
    );

    return $pdo;
}

// ---------------------------------------------------------------------------
// Session, CSRF, auth
// ---------------------------------------------------------------------------

function mulai_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (PHP_SAPI !== 'cli') {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => ! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
    }

    session_name('presensi_native');
    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

function csrf_valid(): bool
{
    $token = $_POST['_token'] ?? '';

    return is_string($token) && $token !== '' && hash_equals($_SESSION['_csrf'] ?? '', $token);
}

function user_login(): ?array
{
    static $user = null;

    if ($user !== null) {
        return $user;
    }

    $id = $_SESSION['user_id'] ?? null;

    if (! $id) {
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (! $row) {
        unset($_SESSION['user_id']);

        return null;
    }

    if (cfg('wajib_verifikasi_email') && empty($row['email_verified_at'])) {
        return null;
    }

    return $user = $row;
}

function coba_login(string $email, string $password): bool
{
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $row = $stmt->fetch();

    if (! $row || ! password_verify($password, (string) $row['password'])) {
        return false;
    }

    if (cfg('wajib_verifikasi_email') && empty($row['email_verified_at'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $row['id'];

    return true;
}

function logout(): void
{
    $_SESSION = [];
    session_destroy();
}

// ---------------------------------------------------------------------------
// Flash message
// ---------------------------------------------------------------------------

function flash_set(string $type, string $message): void
{
    $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
}

function flash_take(): ?array
{
    $flash = $_SESSION['_flash'] ?? null;
    unset($_SESSION['_flash']);

    return $flash;
}

// ---------------------------------------------------------------------------
// Data master: shift & jenis izin
// ---------------------------------------------------------------------------

function semua_shift(): array
{
    return [
        'nonshift' => ['Non shift', '07:30', '16:00'],
        'pagi' => ['Pagi', '07:30', '14:00'],
        'siang' => ['Siang', '14:00', '20:00'],
        'malam' => ['Malam', '20:00', '07:30'],
        'pagi-cs' => ['Pagi-cs', '06:00', '14:00'],
        'midle-cs' => ['Middle-cs', '14:00', '22:00'],
        'malam-cs' => ['Malam-cs', '22:00', '06:00'],
        'pagi-satpam' => ['Pagi-satpam', '07:00', '19:00'],
        'malam-satpam' => ['Malam-satpam', '19:00', '07:00'],
        'pagi-secwan' => ['Pagi-Secwan', '07:00', '15:00'],
        'sore-secwan' => ['Sore-Secwan', '14:00', '22:00'],
        'ambulance' => ['Ambulance', '08:00', '08:00'],
    ];
}

function shift_untuk_jabatan(string $jabatan): array
{
    $shift = semua_shift();

    if ($jabatan === 'cs') {
        return array_intersect_key($shift, array_flip(['pagi-cs', 'malam-cs', 'midle-cs']));
    }

    if ($jabatan === 'satpam') {
        return array_intersect_key($shift, array_flip(['pagi-satpam', 'malam-satpam', 'pagi-secwan', 'sore-secwan']));
    }

    return array_diff_key($shift, array_flip([
        'pagi-cs', 'malam-cs', 'midle-cs', 'pagi-satpam', 'malam-satpam', 'ambulance',
    ]));
}

/** Emoji shift, sama seperti dashboard Laravel. */
/** Label shift agar rapi: "nonshift" -> "Nonshift", "malam-cs" -> "Malam CS". */
function shift_label(string $key): string
{
    $label = ucwords(str_replace(['-', '_'], ' ', $key));

    return str_replace('Cs', 'CS', $label);
}

/**
 * Nama untuk ditampilkan: "DENI"/"deni" -> "Deni" (gelar seperti "S.Kep." tetap).
 */
function nama_tampil(?string $nama): string
{
    $nama = trim((string) preg_replace('/\s+/u', ' ', (string) $nama));

    if ($nama === '') {
        return '';
    }

    $hasil = [];

    foreach (preg_split('/\s+/u', $nama) ?: [] as $kata) {
        if (str_contains($kata, '.')) {
            $bagian = [];

            foreach (explode('.', $kata) as $satu) {
                $bagian[] = $satu === ''
                    ? $satu
                    : mb_strtoupper(mb_substr($satu, 0, 1)) . mb_strtolower(mb_substr($satu, 1));
            }

            $hasil[] = implode('.', $bagian);

            continue;
        }

        $adaBesar = (bool) preg_match('/\p{Lu}/u', $kata);
        $adaKecil = (bool) preg_match('/\p{Ll}/u', $kata);

        if ($adaBesar && $adaKecil && preg_match('/\p{Lu}/u', mb_substr($kata, 1))) {
            $hasil[] = $kata;

            continue;
        }

        $hasil[] = mb_strtoupper(mb_substr($kata, 0, 1)) . mb_strtolower(mb_substr($kata, 1));
    }

    return implode(' ', $hasil);
}

/**
 * Inisial untuk avatar: "Deni Saputra" -> "DS".
 */
function nama_inisial(?string $nama, int $maksimal = 2): string
{
    $nama = nama_tampil($nama);

    if ($nama === '') {
        return '?';
    }

    $huruf = [];

    foreach (preg_split('/\s+/u', $nama) ?: [] as $kata) {
        $bersih = (string) preg_replace('/[^\p{L}\p{N}]/u', '', $kata);

        if ($bersih === '') {
            continue;
        }

        $huruf[] = mb_strtoupper(mb_substr($bersih, 0, 1));

        if (count($huruf) >= $maksimal) {
            break;
        }
    }

    return $huruf === [] ? '?' : implode('', $huruf);
}

function shift_ikon(string $key): string
{
    return [
        'nonshift' => '❌',
        'pagi' => '🌅',
        'siang' => '🌞',
        'malam' => '🌙',
        'pagi-cs' => '🌅',
        'midle-cs' => '🌅',
        'malam-cs' => '🌙',
        'pagi-satpam' => '🌅',
        'malam-satpam' => '🌙',
        'pagi-secwan' => '🌅',
        'sore-secwan' => '🌙',
        'ambulance' => '🚑',
    ][$key] ?? '';
}

function jenis_izin(): array
{
    return [
        'sakit' => 'Sakit',
        'izin' => 'Izin',
        'cuti' => 'Cuti',
        'keperluan' => 'Keperluan Pribadi',
        'dinas' => 'Dinas Luar',
    ];
}

/**
 * Pilihan pada dashboard native: hanya Sakit & Izin.
 * (halaman native khusus izin/sakit; absensi shift tetap di aplikasi Laravel)
 */
function jenis_izin_native(): array
{
    return array_intersect_key(jenis_izin(), array_flip(['sakit', 'izin']));
}

/** Nama bulan Indonesia 1-12. */
function nama_bulan(int $bulan): string
{
    return [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ][$bulan] ?? '';
}

/** Tanggal gaya Indonesia tanpa Carbon. */
function tgl_indo(?string $datetime, bool $denganHari = true): string
{
    if (! $datetime) {
        return '-';
    }

    $ts = strtotime($datetime);

    if ($ts === false) {
        return '-';
    }

    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $teks = (int) date('j', $ts) . ' ' . nama_bulan((int) date('n', $ts)) . ' ' . date('Y', $ts);

    return $denganHari ? $hari[(int) date('w', $ts)] . ', ' . $teks : $teks;
}

/** Apakah izin (baris tabel izins) mencakup tanggal tertentu (Y-m-d). */
function izin_mencakup(array $izin, string $tanggal): bool
{
    $mulai = substr((string) $izin['tanggal'], 0, 10);
    $selesai = ! empty($izin['tanggal_selesai']) ? substr((string) $izin['tanggal_selesai'], 0, 10) : $mulai;

    return $tanggal >= $mulai && $tanggal <= $selesai;
}

/** URL halaman Laravel (menu di luar dashboard/logbook native). */
function url_laravel(string $path = ''): string
{
    $base = rtrim(trim((string) cfg('laravel_url', '')), '/');

    return $base . '/' . ltrim($path, '/');
}

// ---------------------------------------------------------------------------
// Absensi
// ---------------------------------------------------------------------------

/** Absen terakhir user; dianggap kosong kalau sudah lengkap & bukan hari ini. */
function absen_terakhir(int $userId): ?array
{
    $stmt = db()->prepare('SELECT * FROM absens WHERE user_id = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();

    if (! $row) {
        return null;
    }

    $sudahLengkap = ! empty($row['foto_masuk']) && ! empty($row['foto_pulang']);
    $bukanHariIni = substr((string) $row['updated_at'], 0, 10) !== date('Y-m-d');

    if ($sudahLengkap && $bukanHariIni) {
        return null;
    }

    return $row;
}

/** Izin/sakit yang berlaku hari ini. */
function izin_hari_ini(int $userId): ?array
{
    try {
        $stmt = db()->prepare(
            'SELECT * FROM izins
             WHERE user_id = ?
               AND tanggal <= CURDATE()
               AND (tanggal_selesai >= CURDATE() OR (tanggal_selesai IS NULL AND tanggal = CURDATE()))
             ORDER BY tanggal DESC
             LIMIT 1',
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
    } catch (Throwable $e) {
        return null; // tabel izins belum ada
    }

    return $row ?: null;
}

function label_jenis_izin(string $jenis): string
{
    return jenis_izin()[$jenis] ?? ucfirst($jenis);
}

/**
 * Apakah user menekan "Masuk lagi" (state hanya berlaku untuk hari yang sama,
 * sama seperti state in-memory pada dashboard Livewire).
 */
function mode_masuk_lagi(): bool
{
    if (empty($_SESSION['masuk_lagi'])) {
        return false;
    }

    if ($_SESSION['masuk_lagi'] !== date('Y-m-d')) {
        unset($_SESSION['masuk_lagi']);

        return false;
    }

    return true;
}

/** "1 jam 5 menit" -> 65 */
function parse_menit(?string $teks): int
{
    if (! $teks) {
        return 0;
    }

    preg_match('/(\d+)\s*jam/', $teks, $jam);
    preg_match('/(\d+)\s*menit/', $teks, $menit);

    return ((int) ($jam[1] ?? 0)) * 60 + ((int) ($menit[1] ?? 0));
}

/** 65 -> "1 jam 5 menit" (null kalau 0) */
function format_menit(int $menit): ?string
{
    if ($menit <= 0) {
        return null;
    }

    $jam = intdiv($menit, 60);
    $sisa = $menit % 60;

    if ($jam > 0 && $sisa > 0) {
        return "{$jam} jam {$sisa} menit";
    }

    if ($jam > 0) {
        return "{$jam} jam";
    }

    return "{$sisa} menit";
}

// ---------------------------------------------------------------------------
// Foto (base64 dari kamera)
// ---------------------------------------------------------------------------

function simpan_foto_base64(string $dataUri, string $folder, string $namaFile): string
{
    $base64 = preg_replace('#^data:image/\w+;base64,#', '', $dataUri);
    $base64 = str_replace(' ', '+', $base64);
    $binary = base64_decode($base64, true);

    if ($binary === false || strlen($binary) < 100) {
        throw new RuntimeException('Data foto tidak valid.');
    }

    $dir = rtrim((string) cfg('storage_public'), '/') . '/' . trim($folder, '/');

    if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
        throw new RuntimeException('Folder foto tidak bisa dibuat: ' . $dir);
    }

    $tujuan = $dir . '/' . $namaFile;

    if (file_put_contents($tujuan, $binary) === false) {
        throw new RuntimeException('Gagal menyimpan foto ke ' . $tujuan);
    }

    return trim($folder, '/') . '/' . $namaFile;
}

function hapus_foto(?string $path): void
{
    if (! $path) {
        return;
    }

    $file = rtrim((string) cfg('storage_public'), '/') . '/' . ltrim($path, '/');

    if (is_file($file)) {
        @unlink($file);
    }
}

function foto_fisik(string $path): string
{
    return rtrim((string) cfg('storage_public'), '/') . '/' . ltrim($path, '/');
}

/**
 * URL foto: pakai /storage kalau file-nya memang bisa diakses web server,
 * kalau tidak (symlink storage:link belum ada / docroot bukan public/)
 * dialirkan lewat foto.php supaya tidak 404.
 */
function url_foto(?string $path): string
{
    $path = ltrim((string) $path, '/');

    if ($path === '') {
        return '';
    }

    $paksa = trim((string) cfg('storage_url', ''));

    if ($paksa !== '') {
        return rtrim($paksa, '/') . '/' . url_encode_path($path);
    }

    $kandidat = [
        proyek_root() . '/public/storage/' . $path, // hasil php artisan storage:link
        foto_fisik($path),                          // docroot = root project
    ];

    foreach ($kandidat as $file) {
        $url = url_statis($file);

        if ($url !== null) {
            return $url;
        }
    }

    return url_foto_proxy($path);
}

/** URL foto lewat foto.php (selalu bisa selama user login). */
function url_foto_proxy(?string $path): string
{
    $path = ltrim((string) $path, '/');

    if ($path === '') {
        return '';
    }

    return url_native() . '/foto.php?p=' . str_replace('%2F', '/', rawurlencode($path));
}

// ---------------------------------------------------------------------------
// Lokasi file & URL (supaya tidak 404 di semua jenis hosting)
// ---------------------------------------------------------------------------

function proyek_root(): string
{
    return dirname(__DIR__);
}

/** DOCUMENT_ROOT (folder yang benar-benar dilayani web server), atau null. */
function docroot(): ?string
{
    static $hasil = false;

    if ($hasil !== false) {
        return $hasil;
    }

    $hasil = null;

    foreach (['DOCUMENT_ROOT', 'CONTEXT_DOCUMENT_ROOT'] as $kunci) {
        $dir = $_SERVER[$kunci] ?? '';

        if (is_string($dir) && $dir !== '' && is_dir($dir)) {
            $hasil = rtrim(str_replace('\\', '/', (string) realpath($dir)), '/');

            break;
        }
    }

    return $hasil;
}

/** Normalisasi path absolut tanpa me-resolve symlink. */
function path_absolut(string $path): string
{
    $path = str_replace('\\', '/', $path);
    $absolut = str_starts_with($path, '/');
    $bagian = [];

    foreach (explode('/', $path) as $seg) {
        if ($seg === '' || $seg === '.') {
            continue;
        }

        if ($seg === '..') {
            array_pop($bagian);

            continue;
        }

        $bagian[] = $seg;
    }

    return ($absolut ? '/' : '') . implode('/', $bagian);
}

/** Encode tiap segmen path jadi URL. */
function url_encode_path(string $rel): string
{
    return implode('/', array_map('rawurlencode', explode('/', ltrim($rel, '/'))));
}

/** Path file fisik -> URL, hanya kalau file itu berada di dalam DOCUMENT_ROOT. */
function url_statis(?string $fisik): ?string
{
    if ($fisik === null || $fisik === '' || ! is_file($fisik)) {
        return null;
    }

    $root = docroot();

    if ($root === null || $root === '') {
        return null;
    }

    $kandidat = [path_absolut($fisik)];
    $real = realpath($fisik);

    if ($real !== false) {
        $kandidat[] = str_replace('\\', '/', $real);
    }

    foreach ($kandidat as $path) {
        if (str_starts_with($path, $root . '/')) {
            return url_encode_path(substr($path, strlen($root)));
        }
    }

    return null;
}

/** URL folder native (mis. "/native"), dipakai aset.php & foto.php. */
function url_native(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/native/index.php'));
    $dir = rtrim(dirname($script), '/');

    return $dir === '/' || $dir === '.' ? '' : $dir;
}

/** Cari file asset (js/webcam.min.js, img/favicon.ico, ...) di folder kandidat. */
function cari_aset(string $rel): ?string
{
    $rel = ltrim(str_replace('\\', '/', $rel), '/');

    foreach ((array) cfg('assets_dirs', []) as $dir) {
        $file = rtrim((string) $dir, '/') . '/' . $rel;

        if (is_file($file)) {
            return $file;
        }
    }

    return null;
}

/** Cari file hasil build Vite (mis. "assets/app-xxx.css"). */
function cari_build(string $rel): ?string
{
    $rel = ltrim(str_replace('\\', '/', $rel), '/');

    foreach ((array) cfg('build_dirs', []) as $dir) {
        $file = rtrim((string) $dir, '/') . '/' . $rel;

        if (is_file($file)) {
            return $file;
        }
    }

    return null;
}

/** URL asset: langsung kalau bisa diakses, kalau tidak dilayani aset.php. */
function aset_url(string $rel): string
{
    $rel = ltrim($rel, '/');
    $paksa = trim((string) cfg('assets_url', ''));

    if ($paksa !== '') {
        return rtrim($paksa, '/') . '/' . $rel;
    }

    $langsung = url_statis(cari_aset($rel));

    if ($langsung !== null) {
        return $langsung;
    }

    return url_native() . '/aset.php?f=' . rawurlencode($rel);
}

/** URL file hasil build Vite (CSS). */
function build_url(string $rel): string
{
    $rel = ltrim($rel, '/');
    $langsung = url_statis(cari_build($rel));

    if ($langsung !== null) {
        return $langsung;
    }

    return url_native() . '/aset.php?f=' . rawurlencode('build/' . $rel);
}

/** Nama file CSS hasil build Vite dari manifest, atau null. */
function css_build_rel(): ?string
{
    foreach ((array) cfg('manifest_paths', []) as $manifestPath) {
        if (! is_readable($manifestPath)) {
            continue;
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);

        if (! is_array($manifest)) {
            continue;
        }

        $file = $manifest['resources/css/app.css']['file'] ?? null;

        if (is_string($file) && $file !== '') {
            return ltrim($file, '/');
        }

        // Sebagian build menggabungkan CSS ke entry JS — cari file .css apa saja.
        foreach ($manifest as $entry) {
            $kandidat = is_array($entry) ? ($entry['file'] ?? null) : null;

            if (is_string($kandidat) && str_ends_with($kandidat, '.css')) {
                return ltrim($kandidat, '/');
            }
        }
    }

    return null;
}

/**
 * URL CSS Tailwind hasil build Laravel; null = pakai CDN.
 * Kalau file hasil build tidak ada di server, kembalikan null supaya
 * halaman tetap memakai Tailwind CDN (tidak berantakan).
 */
function css_url(): ?string
{
    $rel = css_build_rel();

    if ($rel === null || cari_build($rel) === null) {
        return null;
    }

    return build_url($rel);
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect_diri(string $query = ''): void
{
    $base = strtok($_SERVER['REQUEST_URI'], '?');
    header('Location: ' . $base . ($query !== '' ? '?' . $query : ''), true, 303);
    exit;
}
