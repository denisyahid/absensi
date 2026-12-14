<?php

/**
 * Dashboard Presensi — versi PHP native (tanpa Laravel/Livewire).
 *
 * Halaman ini meniru resources/views/pages/dashboard.blade.php:
 *  - kartu profil + menu mobile
 *  - pilih shift (atau Sakit/Izin/Cuti/…)
 *  - kamera (webcam.js) + simpan foto ke storage Laravel
 *  - simpan absensi ke tabel `absens`, izin ke tabel `izins`
 *  - kartu Masuk/Pulang, telat (toleransi 5 menit), pulang awal
 *
 * Database & folder storage memakai yang sama dengan aplikasi Laravel,
 * jadi data langsung terlihat di halaman laporan/logbook Laravel.
 */

declare(strict_types=1);

require __DIR__ . '/lib.php';

mulai_session();

$errorLogin = '';

// ===========================================================================
// Aksi POST
// ===========================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'login') {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if (coba_login($email, $password)) {
            flash_set('success', 'Selamat datang!');
            redirect_diri();
        }

        $errorLogin = 'Email atau password salah.';
    } elseif ($action === 'logout') {
        if (csrf_valid()) {
            logout();
        }

        redirect_diri();
    } else {
        $user = user_login();

        if (! $user) {
            redirect_diri();
        }

        if (! csrf_valid()) {
            flash_set('error', 'Sesi kedaluwarsa. Silakan coba lagi.');
            redirect_diri();
        }

        if ($action === 'masuk_lagi') {
            $_SESSION['masuk_lagi'] = date('Y-m-d');
            flash_set('success', 'Silakan absen masuk lagi.');
            redirect_diri();
        }

        if ($action === 'capture') {
            try {
                tangani_capture($user);
            } catch (Throwable $e) {
                flash_set('error', $e->getMessage());
            }

            redirect_diri();
        }

        redirect_diri();
    }
}

// ===========================================================================
// Simpan absensi / izin dari foto kamera
// ===========================================================================

function tangani_capture(array $user): void
{
    $shiftKey = (string) ($_POST['shift'] ?? '');
    $shifts = semua_shift();
    $daftarIzin = jenis_izin();

    $valid = isset($shifts[$shiftKey]) || isset($daftarIzin[$shiftKey]);

    if (! $valid) {
        throw new RuntimeException('Pilih shift atau jenis izin terlebih dahulu.');
    }

    $image = (string) ($_POST['image'] ?? '');

    if ($image === '') {
        throw new RuntimeException('Foto belum terambil. Coba lagi.');
    }

    $waktu = date('Y-m-d H:i:s');
    $stamp = time();
    $userId = (int) $user['id'];

    // ----- Mode izin: simpan ke tabel izins -----
    if (isset($daftarIzin[$shiftKey])) {
        $keterangan = trim((string) ($_POST['keterangan'] ?? ''));

        if (mb_strlen($keterangan) < 3) {
            throw new RuntimeException('Keterangan wajib diisi (minimal 3 karakter).');
        }

        $path = simpan_foto_base64(
            $image,
            (string) cfg('folder_foto_izin'),
            'izin_' . $userId . '_' . $stamp . '.png',
        );

        $stmt = db()->prepare(
            'INSERT INTO izins (user_id, tanggal, tanggal_selesai, jenis, keterangan, foto, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        );
        $stmt->execute([$userId, date('Y-m-d'), null, $shiftKey, $keterangan, $path, $waktu, $waktu]);

        unset($_SESSION['masuk_lagi']);
        flash_set('success', 'Izin berhasil disimpan!');

        return;
    }

    // ----- Absensi -----
    $data = mode_masuk_lagi() ? null : absen_terakhir($userId);
    $toleransi = (int) cfg('toleransi_telat', 5);
    $namaFile = 'absensi_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) $user['name']) . $stamp . '.png';

    // Status pulang: sudah ada absen hari ini yang belum ada foto pulangnya
    if ($data) {
        $statusShift = (string) $data['status_shift'];
        $jamPulangShift = $shifts[$statusShift][2] ?? null;
        $pulangLebihAwal = null;

        if ($jamPulangShift) {
            $akhirShift = new DateTime(date('Y-m-d') . ' ' . $jamPulangShift . ':00');
            $sekarang = new DateTime();

            if ($sekarang < $akhirShift) {
                $menit = (int) floor(($akhirShift->getTimestamp() - $sekarang->getTimestamp()) / 60);
                $pulangLebihAwal = format_menit($menit);
            }
        }

        $path = simpan_foto_base64($image, (string) cfg('folder_foto_absen'), $namaFile);
        hapus_foto($data['foto_pulang'] ?? null);

        $stmt = db()->prepare(
            'UPDATE absens SET foto_pulang = ?, jam_pulang = ?, pulang_awal = ?, updated_at = ? WHERE id = ?',
        );
        $stmt->execute([$path, $waktu, $pulangLebihAwal, $waktu, (int) $data['id']]);

        flash_set('success', 'Absensi berhasil!');

        return;
    }

    // Status masuk: hitung keterlambatan dengan toleransi
    $jamMasukShift = $shifts[$shiftKey][1];
    $mulaiShift = new DateTime(date('Y-m-d') . ' ' . $jamMasukShift . ':00');
    $sekarang = new DateTime();
    $telat = null;

    if ($sekarang > $mulaiShift) {
        $menit = (int) floor(($sekarang->getTimestamp() - $mulaiShift->getTimestamp()) / 60);

        if ($menit > $toleransi) {
            $telat = format_menit($menit);
        }
    }

    $path = simpan_foto_base64($image, (string) cfg('folder_foto_absen'), $namaFile);

    $stmt = db()->prepare(
        'INSERT INTO absens
            (user_id, status_shift, jam_masuk_shift, jam_pulang_shift, foto_masuk, jam_masuk,
             foto_pulang, jam_pulang, telat, pulang_awal, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
    );
    $stmt->execute([
        $userId,
        $shiftKey,
        $waktu,
        $waktu,
        $path,
        $waktu,
        null,
        null,
        $telat,
        null,
        $waktu,
        $waktu,
    ]);

    unset($_SESSION['masuk_lagi']);
    flash_set('success', 'Absensi berhasil!');
}

// ===========================================================================
// Data halaman
// ===========================================================================

$user = user_login();

/** Tanggal gaya Indonesia tanpa Carbon. */
function tgl_indo(?string $datetime, bool $denganHari = true): string
{
    if (! $datetime) {
        return '-';
    }

    $ts = strtotime($datetime);
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    $teks = (int) date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);

    return $denganHari ? $hari[(int) date('w', $ts)] . ', ' . $teks : $teks;
}

$flash = flash_take();
$cssUrl = css_url();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(cfg('app_name', 'Presensi')) ?></title>
    <link rel="icon" type="image/png" href="<?= e(aset_url('img/favicon.ico')) ?>">

    <?php if ($cssUrl): ?>
        <link rel="stylesheet" href="<?= e($cssUrl) ?>">
    <?php else: ?>
        <script src="<?= e(cfg('tailwind_cdn')) ?>"></script>
    <?php endif; ?>

    <style>
        #camera video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
    </style>
</head>

<body class="font-sans antialiased bg-gray-100 dark:bg-gray-900">

    <?php if (! $user): ?>
        <!-- ================= HALAMAN LOGIN ================= -->
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="w-full max-w-sm p-6 bg-white rounded-lg shadow-md dark:bg-gray-800">
                <h1 class="text-lg font-bold text-center text-gray-800 dark:text-gray-200">
                    <?= e(cfg('app_name', 'Presensi')) ?>
                </h1>
                <p class="mt-1 text-xs text-center text-gray-500">Masuk untuk melakukan absensi</p>

                <?php if ($errorLogin !== ''): ?>
                    <div class="px-3 py-2 mt-3 text-xs text-red-700 bg-red-100 rounded">
                        <?= e($errorLogin) ?>
                    </div>
                <?php endif; ?>

                <form method="post" class="mt-4 space-y-3">
                    <input type="hidden" name="action" value="login">
                    <div>
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Email</label>
                        <input type="email" name="email" required autofocus
                            class="w-full px-3 py-2 mt-1 text-sm text-gray-800 border rounded dark:bg-gray-900 dark:text-gray-200">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Password</label>
                        <input type="password" name="password" required
                            class="w-full px-3 py-2 mt-1 text-sm text-gray-800 border rounded dark:bg-gray-900 dark:text-gray-200">
                    </div>
                    <button type="submit"
                        class="w-full py-2 text-sm font-semibold text-white bg-blue-600 rounded hover:bg-blue-700">
                        Masuk
                    </button>
                </form>

                <p class="mt-3 text-[11px] text-center text-gray-400">
                    Login di sini memakai email &amp; password yang sama dengan aplikasi utama.
                </p>
            </div>
        </div>
    <?php else: ?>
        <?php
        $izinHariIni = izin_hari_ini((int) $user['id']);
        $data = absen_terakhir((int) $user['id']);

        $fotoUser = $user['foto'] ? url_foto((string) $user['foto']) : aset_url('img/favicon.ico');

        if (mode_masuk_lagi()) {
            $data = null;
        }

        $jamMasuk = $data['jam_masuk'] ?? null;
        $jamPulang = $data['jam_pulang'] ?? null;
        $sudahMasuk = $jamMasuk !== null;
        $telatTeks = $data['telat'] ?? null;
        $pulangAwalTeks = $data['pulang_awal'] ?? null;
        $shiftTerpilih = $data['status_shift'] ?? '';

        $shiftUser = shift_untuk_jabatan((string) $user['jabatan']);
        $shiftSemua = semua_shift();
        $daftarIzin = jenis_izin();
        ?>

        <!-- ================= NAVBAR ================= -->
        <nav class="fixed top-0 z-50 w-full bg-white border-b border-gray-100 dark:bg-gray-800 dark:border-gray-700">
            <div class="px-4 mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-16">
                    <div class="flex items-center space-x-4">
                        <a href="dashboard.php" class="text-sm font-bold text-gray-800 dark:text-gray-100">Presensi</a>
                        <div class="hidden space-x-4 sm:flex">
                            <a href="/users" class="text-sm text-gray-600 dark:text-gray-300 hover:text-gray-900">Daftar User</a>
                            <a href="/rujukan" class="text-sm text-gray-600 dark:text-gray-300 hover:text-gray-900">SPPD</a>
                            <a href="/logbook" class="text-sm text-gray-600 dark:text-gray-300 hover:text-gray-900">Logbook</a>
                            <a href="/laporan" class="text-sm text-gray-600 dark:text-gray-300 hover:text-gray-900">Laporan</a>
                            <a href="/laporan-jadwal" class="text-sm text-gray-600 dark:text-gray-300 hover:text-gray-900">Laporan Jadwal</a>
                        </div>
                    </div>

                    <div class="flex items-center space-x-3">
                        <span class="hidden text-sm text-gray-600 sm:block dark:text-gray-300">
                            <?= e($user['name']) ?>
                        </span>
                        <form method="post">
                            <input type="hidden" name="action" value="logout">
                            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                            <button type="submit"
                                class="px-2 py-1 text-xs font-semibold text-white bg-gray-600 rounded hover:bg-gray-700">
                                Logout
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </nav>

        <main class="pt-16">
            <div class="relative w-full overflow-hidden bg-slate-200 dark:bg-gray-900">
                <div class="p-2">

                    <!-- ================= KARTU PROFIL ================= -->
                    <div class="relative w-full max-w-sm mx-auto">
                        <div class="flex overflow-hidden bg-white rounded-lg shadow-md dark:bg-gray-800">
                            <div class="w-2 bg-gray-800 dark:bg-gray-900"></div>
                            <div class="flex items-center flex-1 px-2 py-3">
                                <img class="object-cover w-20 h-20 border-2 border-gray-600 rounded-full"
                                    alt="Foto user" src="<?= e($fotoUser) ?>"
                                    onerror="this.onerror=null;this.src='<?= e(($user['foto'] ?? '') !== '' ? url_foto_proxy((string) $user['foto']) : aset_url('img/favicon.ico')) ?>'">
                                <div class="flex-1 min-w-0 mx-3">
                                    <p class="text-xl text-gray-900 truncate dark:text-gray-200"><?= e($user['name']) ?></p>
                                    <p class="text-gray-600 truncate dark:text-gray-200"><?= e($user['email']) ?></p>
                                    <p class="text-gray-600 truncate dark:text-gray-200"><?= e($user['jabatan']) ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <form method="post" id="formAbsen" class="mx-auto max-w-sm">
                        <input type="hidden" name="action" value="capture">
                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="image" id="inputImage" value="">
                        <input type="hidden" name="shift" id="inputShift" value="<?= e($shiftTerpilih) ?>">
                        <input type="hidden" name="keterangan" id="inputKeteranganTersembunyi" value="">

                        <!-- ================= KARTU IZIN / MASUK / PULANG ================= -->
                        <div class="min-h-[72px]">
                            <?php if ($izinHariIni): ?>
                                <div id="kartuIzinHariIni"
                                    class="flex mt-2 overflow-hidden bg-white border-2 border-purple-500 rounded-lg shadow dark:bg-gray-800">
                                    <div class="flex items-center justify-center w-8 text-white bg-purple-600">📄</div>
                                    <div class="flex-1 px-3 py-2">
                                        <p class="text-sm font-semibold text-purple-700 dark:text-purple-300">
                                            <?= e(label_jenis_izin((string) $izinHariIni['jenis'])) ?>
                                        </p>
                                        <p class="text-xs text-gray-600 dark:text-gray-300">
                                            <?= e($izinHariIni['keterangan'] ?: 'Tanpa keterangan') ?>
                                        </p>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400">
                                            <?= e(tgl_indo((string) $izinHariIni['tanggal'], false)) ?>
                                            <?php if (! empty($izinHariIni['tanggal_selesai'])): ?>
                                                – <?= e(tgl_indo((string) $izinHariIni['tanggal_selesai'], false)) ?>
                                            <?php endif; ?>
                                        </p>
                                        <a href="<?= e(url_foto($izinHariIni['foto'])) ?>" target="_blank" rel="noopener"
                                            class="text-[11px] font-semibold text-purple-600 underline">Lihat bukti</a>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- kartu keterangan (mode izin) -->
                            <div id="kartuKeterangan"
                                class="flex hidden mt-2 overflow-hidden bg-white border-2 border-purple-500 rounded-lg shadow dark:bg-gray-800">
                                <div class="flex items-center justify-center w-8 text-white bg-purple-600">📄</div>
                                <div class="flex-1 px-2 py-1">
                                    <p id="labelJenisIzin"
                                        class="text-sm font-semibold text-purple-700 dark:text-purple-300"></p>

                                    <input type="text" id="inputKeterangan" oninput="sembunyikanPesanIzin()"
                                        onkeydown="if (event.key === 'Enter') { event.preventDefault(); ambilFoto(); }"
                                        placeholder="Keterangan: contoh demam / surat dokter"
                                        class="w-full px-2 py-1 mt-1 text-xs text-gray-800 border border-gray-300 rounded dark:bg-gray-900 dark:text-gray-200">

                                    <p id="izinKeteranganPesan"
                                        class="hidden text-[11px] font-semibold text-red-500">
                                        Keterangan wajib diisi dulu, baru tekan tombol kamera.
                                    </p>

                                    <p class="mt-1 text-[10px] text-gray-500 dark:text-gray-400">
                                        Tekan tombol kamera di bawah untuk foto surat sakit / bukti keperluan.
                                    </p>
                                </div>
                            </div>

                            <!-- kartu masuk / pulang -->
                            <div id="kartuMasukPulang" class="<?= $shiftTerpilih !== '' ? '' : 'hidden' ?> mt-2 space-y-2">
                                <div class="flex overflow-hidden bg-white rounded-lg shadow dark:bg-gray-800">
                                    <div class="flex items-center justify-center w-8 <?= $sudahMasuk ? ($telatTeks ? 'bg-yellow-500' : 'bg-blue-500') : 'bg-red-500' ?>">
                                        <span class="text-[10px] font-bold text-white">IN</span>
                                    </div>
                                    <div class="flex-1 px-2 py-1">
                                        <span class="text-sm font-semibold <?= $sudahMasuk ? ($telatTeks ? 'text-yellow-500' : 'text-blue-500') : 'text-red-500' ?>">
                                            Masuk <span id="jamMasukShift"><?= e($shiftSemua[$shiftTerpilih][1] ?? '') ?></span>
                                        </span>
                                        <p class="text-xs text-gray-600 dark:text-gray-200">
                                            <?= $sudahMasuk ? e(tgl_indo($jamMasuk)) : 'Belum Tap' ?>
                                        </p>
                                        <?php if ($telatTeks): ?>
                                            <span class="text-xs italic text-yellow-500">Telat <?= e($telatTeks) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($data && ! empty($data['foto_masuk'])): ?>
                                        <img class="object-cover w-12 h-12 my-auto mr-2 rounded-full"
                                            alt="Foto masuk" src="<?= e(url_foto($data['foto_masuk'])) ?>"
                                            onerror="this.onerror=null;this.src='<?= e(url_foto_proxy($data['foto_masuk'])) ?>'">
                                    <?php endif; ?>
                                </div>

                                <div class="flex overflow-hidden bg-white rounded-lg shadow dark:bg-gray-800">
                                    <div class="flex items-center justify-center w-8 <?= $jamPulang ? ($pulangAwalTeks ? 'bg-yellow-500' : 'bg-blue-500') : 'bg-red-500' ?>">
                                        <span class="text-[10px] font-bold text-white">OUT</span>
                                    </div>
                                    <div class="flex-1 px-2 py-1">
                                        <span class="text-sm font-semibold <?= $jamPulang ? ($pulangAwalTeks ? 'text-yellow-500' : 'text-blue-500') : 'text-red-500' ?>">
                                            Pulang <span id="jamPulangShift"><?= e($shiftSemua[$shiftTerpilih][2] ?? '') ?></span>
                                        </span>
                                        <p class="text-xs text-gray-600 dark:text-gray-200">
                                            <?= $jamPulang ? e(tgl_indo($jamPulang)) : 'Belum Tap' ?>
                                        </p>
                                        <?php if ($pulangAwalTeks): ?>
                                            <span class="text-xs italic text-yellow-500">Pulang Awal <?= e($pulangAwalTeks) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($data && ! empty($data['foto_pulang'])): ?>
                                        <img class="object-cover w-12 h-12 my-auto mr-2 rounded-full"
                                            alt="Foto pulang" src="<?= e(url_foto($data['foto_pulang'])) ?>"
                                            onerror="this.onerror=null;this.src='<?= e(url_foto_proxy($data['foto_pulang'])) ?>'">
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- tombol masuk lagi -->
                        <?php if ($data && ! empty($data['foto_masuk']) && ! empty($data['foto_pulang'])): ?>
                            <button type="submit" form="formMasukLagi"
                                class="w-full px-2 py-2 mt-2 text-sm text-white bg-emerald-500 rounded-lg hover:bg-emerald-600">
                                Anda sudah pulang — Masuk lagi? Klik ini
                            </button>
                        <?php endif; ?>

                        <!-- ================= KAMERA ================= -->
                        <div class="relative w-full mt-2 overflow-hidden bg-black border border-gray-300 rounded-sm aspect-square">
                            <div id="camera" style="transform: scaleX(-1);" class="absolute inset-0 z-0 w-full h-full"></div>

                            <div class="absolute left-0 right-0 z-10 grid items-center grid-cols-3 gap-2 p-2 bg-black/40 backdrop-blur-sm"
                                style="bottom: 0;">
                                <div class="flex items-center justify-center">
                                    <div id="liveClock"
                                        class="px-3 py-1 text-2xl font-bold text-white rounded-md bg-black/60"></div>
                                </div>

                                <div class="flex justify-center">
                                    <button type="button" id="tombolKamera" onclick="ambilFoto()"
                                        class="relative z-20 flex items-center justify-center w-20 transition border-4 border-white rounded-full shadow-lg aspect-square bg-white/20 hover:scale-105">
                                        <span class="flex items-center justify-center rounded-full aspect-square w-14 bg-white">
                                            <span class="w-10 bg-red-500 rounded-full aspect-square"></span>
                                        </span>
                                    </button>
                                </div>

                                <div class="flex items-center justify-center p-1 bg-black/60 rounded-md">
                                    <?php if (! $sudahMasuk): ?>
                                        <select id="pilihShift" onchange="perbaruiTampilan()"
                                            class="w-full px-2 py-1 text-sm text-black bg-white border border-gray-300 rounded-md shadow">
                                            <option hidden value="">Pilih Shift</option>

                                            <?php foreach ($shiftUser as $key => $shift): ?>
                                                <option value="<?= e($key) ?>" <?= $key === $shiftTerpilih ? 'selected' : '' ?>>
                                                    <?= e($shift[0] . ' ' . shift_ikon($key)) ?>
                                                </option>
                                            <?php endforeach; ?>

                                            <optgroup label="Izin / Sakit (tanpa absen)">
                                                <?php foreach ($daftarIzin as $key => $label): ?>
                                                    <option value="<?= e($key) ?>"><?= e($label) ?></option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        </select>
                                    <?php else: ?>
                                        <p class="text-sm font-semibold text-white"><?= e($shiftSemua[$shiftTerpilih][0] ?? label_jenis_izin($shiftTerpilih)) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </form>

                    <form method="post" id="formMasukLagi" class="mx-auto max-w-sm">
                        <input type="hidden" name="action" value="masuk_lagi">
                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                    </form>
                </div>
            </div>
        </main>

        <?php // Asset lokal; kalau file-nya tidak ada di server, otomatis ambil dari CDN. ?>
        <script src="<?= e(aset_url('js/sweatalert.min.js')) ?>"
            onerror="this.onerror=null;var s=document.createElement('script');s.src='https://cdn.jsdelivr.net/npm/sweetalert2@11';document.head.appendChild(s);"></script>
        <script src="<?= e(aset_url('js/webcam.min.js')) ?>"
            onerror="this.onerror=null;var w=document.createElement('script');w.src='https://cdnjs.cloudflare.com/ajax/libs/webcamjs/1.0.26/webcam.min.js';document.head.appendChild(w);"></script>

        <script>
            const SHIFT = <?= json_encode($shiftSemua, JSON_UNESCAPED_UNICODE) ?>;
            const LABEL_IZIN = <?= json_encode($daftarIzin, JSON_UNESCAPED_UNICODE) ?>;
            const JENIS_IZIN = Object.keys(LABEL_IZIN);
            const ADA_IZIN_HARI_INI = <?= $izinHariIni ? 'true' : 'false' ?>;
            const SUDAH_MASUK = <?= $sudahMasuk ? 'true' : 'false' ?>;

            function el(id) {
                return document.getElementById(id);
            }

            function sembunyikanPesanIzin() {
                const pesan = el('izinKeteranganPesan');
                const input = el('inputKeterangan');

                if (pesan) pesan.classList.add('hidden');
                if (input) input.classList.remove('border-red-500');
            }

            function perbaruiTampilan() {
                const select = el('pilihShift');
                if (! select) return;

                const izin = JENIS_IZIN.includes(select.value);
                const adaShift = select.value !== '';

                const tampilKeterangan = izin && !SUDAH_MASUK;
                const tampilIzin = !tampilKeterangan && ADA_IZIN_HARI_INI;
                const tampilMasukPulang = !tampilKeterangan && !ADA_IZIN_HARI_INI && adaShift;

                el('kartuKeterangan').classList.toggle('hidden', !tampilKeterangan);
                if (el('kartuIzinHariIni')) el('kartuIzinHariIni').classList.toggle('hidden', !tampilIzin);
                el('kartuMasukPulang').classList.toggle('hidden', !tampilMasukPulang);

                if (izin) {
                    el('labelJenisIzin').textContent = LABEL_IZIN[select.value] || '';
                }

                if (adaShift && SHIFT[select.value]) {
                    el('jamMasukShift').textContent = SHIFT[select.value][1];
                    el('jamPulangShift').textContent = SHIFT[select.value][2];
                }

                const tombol = el('tombolKamera');
                if (tombol) tombol.classList.toggle('opacity-40', !adaShift);
            }

            // ---------- kamera ----------
            let attachTimer = null;
            let resizeTimer = null;
            let attachedWidth = 0;

            function whenWebcamReady(callback, tries) {
                tries = tries || 0;
                if (window.Webcam) return callback();
                if (tries >= 100) return;
                setTimeout(function() { whenWebcamReady(callback, tries + 1); }, 100);
            }

            function whenCameraReady(callback, tries) {
                tries = tries || 0;
                const kamera = el('camera');
                const width = kamera ? (kamera.clientWidth || (kamera.parentElement ? kamera.parentElement.clientWidth : 0)) : 0;

                if (kamera && width > 0) return callback(kamera, width);
                if (tries >= 100) return;
                setTimeout(function() { whenCameraReady(callback, tries + 1); }, 100);
            }

            function attachCamera(force) {
                whenWebcamReady(function() {
                    whenCameraReady(function(kamera, width) {
                        if (!force && Webcam.live && attachedWidth === width) return;

                        try { Webcam.reset(); } catch (e) {}

                        Webcam.set({
                            width: width,
                            height: width,
                            image_format: 'png',
                            jpeg_quality: 90,
                            force_flash: false,
                            constraints: { facingMode: 'user' }
                        });

                        Webcam.attach('#camera');
                        attachedWidth = width;
                    });
                });
            }

            function scheduleAttach(force) {
                clearTimeout(attachTimer);
                attachTimer = setTimeout(function() { attachCamera(force); }, 150);
            }

            window.addEventListener('load', function() { scheduleAttach(false); });
            window.addEventListener('pageshow', function(e) { if (e.persisted) scheduleAttach(true); });
            document.addEventListener('visibilitychange', function() {
                if (document.visibilityState === 'visible') scheduleAttach(false);
            });
            window.addEventListener('resize', function() {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(function() { attachCamera(false); }, 400);
            });

            whenWebcamReady(function() {
                Webcam.on('error', function(err) {
                    console.error('Webcam.js Error:', err);
                    if (window.Swal) {
                        Swal.fire({
                            title: 'Gagal!',
                            text: 'Gagal mengakses kamera: ' + (err && err.message ? err.message : err),
                            icon: 'warning'
                        });
                    }
                });
            });

            scheduleAttach(true);

            // ---------- jam ----------
            function updateClock() {
                const jam = el('liveClock');
                if (!jam) return;
                const now = new Date();
                jam.textContent = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
            }

            clearInterval(window.__clockTimer);
            window.__clockTimer = setInterval(updateClock, 1000);
            updateClock();

            // ---------- ambil foto + simpan ----------
            function ambilFoto() {
                const select = el('pilihShift');
                // Saat sudah absen masuk, dropdown tidak dirender -> pakai shift tersimpan.
                const shift = select ? select.value : el('inputShift').value;

                if (! shift) {
                    if (window.Swal) Swal.fire({ title: 'Pilih dulu', text: 'Pilih shift atau jenis izin sebelum foto.', icon: 'info' });
                    return;
                }

                const izin = JENIS_IZIN.includes(shift);
                const inputKeterangan = el('inputKeterangan');
                let keterangan = '';

                if (izin) {
                    keterangan = inputKeterangan ? inputKeterangan.value : '';

                    if (keterangan.trim().length < 3) {
                        if (inputKeterangan) {
                            inputKeterangan.classList.add('border-red-500');
                            inputKeterangan.focus();
                        }
                        if (el('izinKeteranganPesan')) el('izinKeteranganPesan').classList.remove('hidden');
                        return;
                    }
                }

                if (! window.Webcam) return;

                Webcam.snap(function(dataUri) {
                    el('inputImage').value = dataUri;
                    el('inputShift').value = shift;
                    el('inputKeteranganTersembunyi').value = keterangan;
                    el('formAbsen').submit();
                });
            }

            // tampilan awal
            perbaruiTampilan();

            <?php if ($flash): ?>
                document.addEventListener('DOMContentLoaded', function() {
                    if (window.Swal) {
                        Swal.fire({
                            title: <?= json_encode($flash['type'] === 'error' ? 'Gagal!' : 'Berhasil!') ?>,
                            text: <?= json_encode($flash['message']) ?>,
                            icon: <?= json_encode($flash['type'] === 'error' ? 'error' : 'success') ?>
                        });
                    }
                });
            <?php endif; ?>
        </script>
    <?php endif; ?>

</body>

</html>
