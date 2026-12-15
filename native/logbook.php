<?php

/**
 * Logbook (jadwal & izin) — versi PHP native.
 *
 * Menampilkan matriks tanggal x karyawan: absensi (shift, jam masuk/pulang,
 * telat, pulang awal), izin/sakit (blok ungu + bukti foto), dan tombol
 * logbook seperti halaman /logbook Laravel.
 *
 * Hanya halaman ini + dashboard yang dijalankan tanpa Laravel; halaman
 * detail/isi logbook tetap memakai aplikasi Laravel.
 */

declare(strict_types=1);

require __DIR__ . '/lib.php';

mulai_session();

// ---------------------------------------------------------------------------
// Logout (dari dropdown profil)
// ---------------------------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'logout') {
    if (csrf_valid()) {
        logout();
    }

    header('Location: index.php', true, 303);
    exit;
}

$user = user_login();

if (! $user) {
    header('Location: index.php', true, 303);
    exit;
}

// ---------------------------------------------------------------------------
// Filter
// ---------------------------------------------------------------------------

$bulan = (int) ($_GET['bulan'] ?? date('n'));
$tahun = (int) ($_GET['tahun'] ?? date('Y'));
$cari = trim((string) ($_GET['cari'] ?? ''));
$halaman = (int) ($_GET['hal'] ?? 1);

$bulan = max(1, min(12, $bulan));
$tahun = max(2000, min(2100, $tahun));
$halaman = max(1, $halaman);

$jumlahHari = (int) date('t', mktime(0, 0, 0, $bulan, 1, $tahun));
$awal = sprintf('%04d-%02d-01', $tahun, $bulan);
$akhir = sprintf('%04d-%02d-%02d', $tahun, $bulan, $jumlahHari);
$hariIni = date('Y-m-d');

$pdo = db();

// ---------------------------------------------------------------------------
// Daftar karyawan
// ---------------------------------------------------------------------------

$where = [];
$params = [];

if ((string) $user['jabatan'] !== 'manajemen') {
    $where[] = 'id = ?';
    $params[] = (int) $user['id'];
}

if ($cari !== '') {
    $where[] = '(name LIKE ? OR email LIKE ? OR jabatan LIKE ?)';
    $like = '%' . $cari . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sqlDasar = 'FROM users' . ($where ? ' WHERE ' . implode(' AND ', $where) : '');

$stmt = $pdo->prepare('SELECT COUNT(*) ' . $sqlDasar);
$stmt->execute($params);
$totalUser = (int) $stmt->fetchColumn();

$perHalaman = 10;
$totalHalaman = max(1, (int) ceil($totalUser / $perHalaman));
$halaman = min($halaman, $totalHalaman);
$offset = ($halaman - 1) * $perHalaman;

$stmt = $pdo->prepare('SELECT * ' . $sqlDasar . ' ORDER BY id DESC LIMIT ' . $perHalaman . ' OFFSET ' . $offset);
$stmt->execute($params);
$users = $stmt->fetchAll();

// ---------------------------------------------------------------------------
// Data absensi, izin, dan logbook bulan ini
// ---------------------------------------------------------------------------

$absenPerUser = [];

$stmt = $pdo->prepare(
    'SELECT * FROM absens
     WHERE jam_masuk IS NOT NULL AND DATE(jam_masuk) BETWEEN ? AND ?
     ORDER BY jam_masuk',
);
$stmt->execute([$awal, $akhir]);

foreach ($stmt->fetchAll() as $row) {
    $absenPerUser[(int) $row['user_id']][substr((string) $row['jam_masuk'], 0, 10)][] = $row;
}

$izinPerUser = [];

try {
    $stmt = $pdo->prepare(
        'SELECT * FROM izins
         WHERE tanggal <= ? AND COALESCE(tanggal_selesai, tanggal) >= ?
         ORDER BY tanggal',
    );
    $stmt->execute([$akhir, $awal]);

    foreach ($stmt->fetchAll() as $row) {
        $izinPerUser[(int) $row['user_id']][] = $row;
    }
} catch (Throwable $e) {
    $izinPerUser = []; // tabel izins belum ada
}

$logPerUser = [];

try {
    $stmt = $pdo->prepare('SELECT * FROM logbooks WHERE tanggal BETWEEN ? AND ?');
    $stmt->execute([$awal, $akhir]);

    foreach ($stmt->fetchAll() as $row) {
        $logPerUser[(int) $row['user_id']][substr((string) $row['tanggal'], 0, 10)] = $row;
    }
} catch (Throwable $e) {
    $logPerUser = []; // tabel logbooks belum ada
}

/** Izin milik user yang mencakup tanggal tertentu. */
$izinPada = static function (int $userId, string $tanggal) use ($izinPerUser): ?array {
    foreach ($izinPerUser[$userId] ?? [] as $izin) {
        if (izin_mencakup($izin, $tanggal)) {
            return $izin;
        }
    }

    return null;
};

$hariPenuh = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

/** "Senin, 15 Desember 2026" (dipakai daftar mobile) */
$tglPenuh = static function (int $ts) use ($hariPenuh): string {
    return $hariPenuh[(int) date('w', $ts)]
        . ', ' . (int) date('j', $ts)
        . ' ' . nama_bulan((int) date('n', $ts))
        . ' ' . date('Y', $ts);
};

/** "Senin 03" — untuk kolom grid (bulan & tahun sudah ada di judul) */
$tglKolom = static function (int $ts) use ($hariPenuh): string {
    return $hariPenuh[(int) date('w', $ts)] . ' ' . date('d', $ts);
};

$flash = flash_take();
$cssUrl = css_url();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Logbook — <?= e(cfg('app_name', 'Presensi')) ?></title>
    <link rel="icon" type="image/png" href="<?= e(aset_url('img/favicon.ico')) ?>">

    <?php if ($cssUrl): ?>
        <link rel="stylesheet" href="<?= e($cssUrl) ?>">
    <?php else: ?>
        <script src="<?= e(cfg('tailwind_cdn')) ?>"></script>
    <?php endif; ?>
</head>

<body class="font-sans antialiased bg-gray-100 dark:bg-gray-900">

    <?php require __DIR__ . '/nav.php'; ?>

    <main class="pt-16">
        <div class="p-3 pb-16 sm:p-6">

            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <h1 class="text-lg font-semibold text-gray-800 dark:text-gray-100">
                    Logbook <?= e(nama_bulan($bulan)) ?> <?= e((string) $tahun) ?>
                </h1>
                <a href="<?= e(url_laravel('logbook/pdf')) ?>" target="_blank" rel="noopener"
                    class="px-3 py-1 text-xs font-semibold text-white bg-green-500 rounded">Laporan</a>
            </div>

            <form method="get" class="flex flex-wrap items-end gap-2 p-3 mb-4 bg-white rounded-lg shadow-sm dark:bg-gray-800">
                <div>
                    <label class="block text-[11px] text-gray-500">Bulan</label>
                    <select name="bulan" onchange="this.form.submit()"
                        class="px-2 py-1 text-xs border border-gray-300 rounded dark:bg-gray-900 dark:text-gray-200">
                        <?php for ($b = 1; $b <= 12; $b++): ?>
                            <option value="<?= $b ?>" <?= $b === $bulan ? 'selected' : '' ?>><?= e(nama_bulan($b)) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] text-gray-500">Tahun</label>
                    <select name="tahun" onchange="this.form.submit()"
                        class="px-2 py-1 text-xs border border-gray-300 rounded dark:bg-gray-900 dark:text-gray-200">
                        <?php for ($t = 2025; $t <= 2030; $t++): ?>
                            <option value="<?= $t ?>" <?= $t === $tahun ? 'selected' : '' ?>><?= $t ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="flex-1 min-w-[160px]">
                    <label class="block text-[11px] text-gray-500">Cari karyawan</label>
                    <input type="text" name="cari" value="<?= e($cari) ?>" placeholder="nama / email / jabatan"
                        class="w-full px-2 py-1 text-xs border border-gray-300 rounded dark:bg-gray-900 dark:text-gray-200">
                </div>

                <button type="submit"
                    class="px-3 py-1 text-xs font-semibold text-white bg-blue-600 rounded hover:bg-blue-700">Cari</button>
            </form>

            <!-- ================= DESKTOP: grid tanggal x karyawan ================= -->
            <div class="relative hidden md:block">
                <button onclick="document.querySelector('.scroll-container').scrollBy({ left: -500, behavior: 'smooth' })"
                    class="absolute left-0 z-10 p-2 -top-2 bg-gray-200 rounded-full shadow-md">◀</button>
                <button onclick="document.querySelector('.scroll-container').scrollBy({ left: 500, behavior: 'smooth' })"
                    class="absolute right-0 z-10 p-2 -top-2 bg-gray-200 rounded-full shadow-md">▶</button>

                <div class="p-4 overflow-x-auto scroll-container">
                    <div class="flex gap-2 whitespace-nowrap">
                        <div class="p-3 min-w-[300px] max-w-[300px] text-center font-semibold rounded-md"></div>

                        <?php for ($d = 1; $d <= $jumlahHari; $d++): ?>
                            <?php
                            $ts = mktime(0, 0, 0, $bulan, $d, $tahun);
                            $tgl = date('Y-m-d', $ts);
                            ?>
                            <div class="p-3 min-w-[110px] max-w-[110px] text-center font-semibold border rounded-md <?= $tgl === $hariIni ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-800' ?>">
                                <?= e($tglKolom($ts)) ?>
                            </div>
                        <?php endfor; ?>
                    </div>

                    <?php if (! $users): ?>
                        <p class="mt-4 text-sm text-gray-500">Belum ada data karyawan.</p>
                    <?php endif; ?>

                    <?php foreach ($users as $u): ?>
                        <?php $uid = (int) $u['id']; ?>
                        <div class="flex gap-2 mt-5 whitespace-nowrap">
                            <div class="p-2 min-w-[300px] max-w-[300px] text-start text-xs font-semibold border rounded-md">
                                <div class="flex items-center gap-x-3">
                                    <img class="object-cover w-10 h-10 rounded-full"
                                        src="<?= e($u['foto'] ? url_foto((string) $u['foto']) : aset_url('img/favicon.ico')) ?>"
                                        onerror="this.onerror=null;this.src='<?= e(($u['foto'] ?? '') !== '' ? url_foto_proxy((string) $u['foto']) : aset_url('img/favicon.ico')) ?>'"
                                        alt="">
                                    <div>
                                        <h2 class="text-gray-800 dark:text-white"><?= e(nama_tampil($u['name'])) ?></h2>
                                        <p class="text-sm text-yellow-600 dark:text-gray-400"><?= e($u['jabatan']) ?></p>
                                    </div>
                                </div>
                            </div>

                            <?php for ($d = 1; $d <= $jumlahHari; $d++): ?>
                                <?php
                                $ts = mktime(0, 0, 0, $bulan, $d, $tahun);
                                $tgl = date('Y-m-d', $ts);
                                $absenHari = $absenPerUser[$uid][$tgl] ?? [];
                                $izinHari = $izinPada($uid, $tgl);
                                $logHari = $logPerUser[$uid][$tgl] ?? null;
                                ?>
                                <div class="relative">
                                    <div class="px-1 pt-3 min-w-[110px] max-w-[110px] text-center font-semibold border rounded-md <?= $tgl === $hariIni ? 'bg-blue-300 ' : 'bg-gray-200 text-gray-800' ?>">
                                        <small class="absolute top-0 left-0 text-[8px] text-start px-1"><?= e(nama_tampil($u['name'])) ?></small>

                                        <?php if ($absenHari): ?>
                                            <?php foreach ($absenHari as $s): ?>
                                                <div class="relative w-full p-2 mb-1 text-xs text-start bg-white border border-gray-200 rounded-xl">
                                                    <?php $fotoKecil = $s['foto_pulang'] ?: $s['foto_masuk']; ?>
                                                    <?php if ($fotoKecil): ?>
                                                        <a href="<?= e(url_foto((string) $fotoKecil)) ?>" target="_blank" rel="noopener"
                                                            class="absolute -right-4 -top-4">
                                                            <img class="object-cover w-8 h-8 border-2 border-blue-300 rounded-full"
                                                                src="<?= e(url_foto((string) $fotoKecil)) ?>"
                                                                onerror="this.onerror=null;this.src='<?= e(url_foto_proxy((string) $fotoKecil)) ?>'"
                                                                alt="">
                                                        </a>
                                                    <?php endif; ?>

                                                    <p class="w-full mb-1 text-center border-b">
                                                        <?= e(shift_label((string) $s['status_shift']) . shift_ikon((string) $s['status_shift'])) ?>
                                                    </p>
                                                    <p class="mb-2">
                                                        <span class="p-[2px] bg-blue-300 rounded-full">
                                                            <?= e(date('H:i', strtotime((string) $s['jam_masuk']))) ?>
                                                        </span>
                                                        –
                                                        <span class="p-[2px] <?= $s['jam_pulang'] ? 'bg-blue-300' : 'bg-red-300' ?> rounded-full">
                                                            <?= e($s['jam_pulang'] ? date('H:i', strtotime((string) $s['jam_pulang'])) : 'Belum') ?>
                                                        </span>
                                                    </p>
                                                    <p class="text-[9px]">
                                                        <?php if (! empty($s['telat'])): ?>
                                                            <span class="text-yellow-600">Telat
                                                                <?= e(sprintf('%02d:%02d', intdiv(parse_menit((string) $s['telat']), 60), parse_menit((string) $s['telat']) % 60)) ?></span>
                                                        <?php endif; ?>
                                                        <?php if (! empty($s['pulang_awal'])): ?>
                                                            <span class="text-yellow-600">Pulang awal
                                                                <?= e(sprintf('%02d:%02d', intdiv(parse_menit((string) $s['pulang_awal']), 60), parse_menit((string) $s['pulang_awal']) % 60)) ?></span>
                                                        <?php endif; ?>
                                                    </p>
                                                    <p>
                                                        <?php if ($logHari): ?>
                                                            <a href="<?= e(url_laravel('logbook/' . (int) $logHari['id'])) ?>"
                                                                class="p-1 mt-2 text-[9px] text-white bg-green-500 rounded-lg">Lihat Logbook</a>
                                                        <?php else: ?>
                                                            <a href="<?= e(url_laravel('logbook/isi?tanggal=' . date('d-m-Y', $ts))) ?>"
                                                                class="p-1 mt-2 text-[9px] text-white bg-blue-500 rounded-lg">Isi Logbook</a>
                                                        <?php endif; ?>
                                                    </p>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php elseif ($izinHari): ?>
                                            <?php /* Izin / sakit: tanggal + keterangan saja, klik untuk lihat bukti */ ?>
                                            <button type="button" data-bukti="<?= e(url_foto((string) $izinHari['foto'])) ?>"
                                                class="block w-full p-2 mb-1 text-[8px] text-start bg-purple-50 border border-purple-200 rounded-xl">
                                                <span class="block mb-0.5 font-semibold text-purple-700">
                                                    <?= e(label_jenis_izin((string) $izinHari['jenis'])) ?>
                                                </span>
                                                <span class="block font-medium text-gray-500"><?= e($tglKolom($ts)) ?></span>

                                                <?php if (! empty($izinHari['keterangan'])): ?>
                                                    <span class="block mt-0.5 leading-tight text-gray-600"><?= e((string) $izinHari['keterangan']) ?></span>
                                                <?php endif; ?>

                                                <span class="block mt-1 font-medium text-purple-500">Lihat bukti</span>
                                            </button>
                                        <?php else: ?>
                                            <div class="p-5 text-xs text-gray-400"><?= e($tglKolom($ts)) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endfor; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- ================= MOBILE: daftar per hari ================= -->
            <div class="mt-3 space-y-4 md:hidden">
                <?php foreach ($users as $u): ?>
                    <?php
                    $uid = (int) $u['id'];
                    $hariMobile = [];

                    for ($d = $jumlahHari; $d >= 1; $d--) {
                        $ts = mktime(0, 0, 0, $bulan, $d, $tahun);
                        $tgl = date('Y-m-d', $ts);

                        if (
                            ! empty($absenPerUser[$uid][$tgl])
                            || isset($logPerUser[$uid][$tgl])
                            || $izinPada($uid, $tgl) !== null
                        ) {
                            $hariMobile[] = $ts;
                        }
                    }
                    ?>
                    <div class="overflow-hidden bg-white border border-gray-200 rounded-xl shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <div class="flex items-center gap-3 px-3 py-2 border-b border-gray-200 dark:border-gray-700">
                            <img class="flex-none object-cover w-10 h-10 rounded-full"
                                src="<?= e($u['foto'] ? url_foto((string) $u['foto']) : aset_url('img/favicon.ico')) ?>"
                                onerror="this.onerror=null;this.src='<?= e(($u['foto'] ?? '') !== '' ? url_foto_proxy((string) $u['foto']) : aset_url('img/favicon.ico')) ?>'"
                                alt="">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-gray-800 truncate dark:text-white"><?= e(nama_tampil($u['name'])) ?></p>
                                <p class="text-xs text-yellow-600 truncate dark:text-gray-400"><?= e($u['jabatan']) ?></p>
                            </div>
                        </div>

                        <div class="divide-y divide-gray-100 dark:divide-gray-700">
                            <?php if (! $hariMobile): ?>
                                <div class="px-3 py-4 text-xs text-center text-gray-500 dark:text-gray-400">
                                    Belum ada absensi / logbook / izin bulan ini.
                                </div>
                            <?php endif; ?>

                            <?php foreach ($hariMobile as $ts): ?>
                                <?php
                                $tgl = date('Y-m-d', $ts);
                                $absenHari = $absenPerUser[$uid][$tgl] ?? [];
                                $izinHari = $izinPada($uid, $tgl);
                                $logHari = $logPerUser[$uid][$tgl] ?? null;
                                ?>
                                <div class="px-3 py-2.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-semibold text-gray-800 dark:text-white">
                                            <?= e($tglPenuh($ts)) ?>
                                        </p>
                                        <?php if ($tgl === $hariIni): ?>
                                            <span class="rounded-full bg-blue-500 px-2 py-0.5 text-[10px] font-semibold text-white">Hari ini</span>
                                        <?php endif; ?>
                                    </div>

                                    <?php foreach ($absenHari as $s): ?>
                                        <p class="mt-1 text-[11px] text-gray-600 dark:text-gray-300">
                                            <?= e(shift_ikon((string) $s['status_shift']) . ' ' . shift_label((string) $s['status_shift'])) ?>
                                            ·
                                            <?= e(date('H:i', strtotime((string) $s['jam_masuk']))) ?>–<?= e($s['jam_pulang'] ? date('H:i', strtotime((string) $s['jam_pulang'])) : 'Belum') ?>
                                        </p>
                                    <?php endforeach; ?>

                                    <?php if ($izinHari): ?>
                                        <div class="mt-1 px-2 py-1 rounded-lg bg-purple-100 dark:bg-purple-900">
                                            <p class="text-[11px] font-semibold text-purple-800 dark:text-purple-200">
                                                <?= e(label_jenis_izin((string) $izinHari['jenis'])) ?>
                                            </p>
                                            <?php if (! empty($izinHari['keterangan'])): ?>
                                                <p class="text-[11px] text-purple-700 dark:text-purple-300"><?= e((string) $izinHari['keterangan']) ?></p>
                                            <?php endif; ?>
                                            <a href="<?= e(url_foto((string) $izinHari['foto'])) ?>" target="_blank" rel="noopener"
                                                class="text-[11px] font-semibold text-purple-700 underline dark:text-purple-300">
                                                Lihat bukti
                                            </a>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($logHari): ?>
                                        <a href="<?= e(url_laravel('logbook/' . (int) $logHari['id'])) ?>"
                                            class="block w-full px-3 py-2 mt-2 text-xs font-semibold text-center text-white bg-green-500 rounded-lg active:bg-green-600">
                                            Lihat Logbook
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= e(url_laravel('logbook/isi?tanggal=' . date('d-m-Y', $ts))) ?>"
                                            class="block w-full px-3 py-2 mt-2 text-xs font-semibold text-center text-white bg-blue-500 rounded-lg active:bg-blue-600">
                                            Isi Logbook
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if (! $users): ?>
                    <div class="p-4 text-sm text-center text-gray-500 bg-white border border-gray-200 rounded-xl dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                        Belum ada data karyawan.
                    </div>
                <?php endif; ?>
            </div>

            <!-- ================= PAGINASI ================= -->
            <?php if ($totalHalaman > 1): ?>
                <div class="flex items-center justify-center gap-2 mt-6 text-xs">
                    <?php if ($halaman > 1): ?>
                        <a href="?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>&cari=<?= rawurlencode($cari) ?>&hal=<?= $halaman - 1 ?>"
                            class="px-3 py-1 bg-white border rounded dark:bg-gray-800 dark:text-gray-200">&larr; Sebelumnya</a>
                    <?php endif; ?>

                    <span class="px-2 text-gray-600 dark:text-gray-300">Halaman <?= $halaman ?> / <?= $totalHalaman ?></span>

                    <?php if ($halaman < $totalHalaman): ?>
                        <a href="?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>&cari=<?= rawurlencode($cari) ?>&hal=<?= $halaman + 1 ?>"
                            class="px-3 py-1 bg-white border rounded dark:bg-gray-800 dark:text-gray-200">Berikutnya &rarr;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php if ($flash): ?>
        <script src="<?= e(aset_url('js/sweatalert.min.js')) ?>"
            onerror="this.onerror=null;var s=document.createElement('script');s.src='https://cdn.jsdelivr.net/npm/sweetalert2@11';document.head.appendChild(s);"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                if (window.Swal) {
                    Swal.fire({
                        title: <?= json_encode($flash['type'] === 'error' ? 'Gagal!' : 'Berhasil!') ?>,
                        text: <?= json_encode($flash['message']) ?>,
                        icon: <?= json_encode($flash['type'] === 'error' ? 'error' : 'success') ?>
                    });
                }
            });
        </script>
    <?php endif; ?>
    <?php /* Lightbox bukti izin / sakit */ ?>
    <div id="buktiModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4"
        style="background: rgba(0,0,0,.78)" onclick="if (event.target === this) tutupBukti()">
        <div class="relative">
            <img id="buktiImg" src="" alt="Bukti izin" class="max-h-[80vh] w-auto bg-white rounded-lg shadow-2xl">
            <button type="button" onclick="tutupBukti()"
                class="absolute flex items-center justify-center w-8 h-8 text-xl leading-none text-gray-700 bg-white rounded-full shadow -right-2 -top-2">&times;</button>
        </div>
    </div>

    <script>
        (function() {
            if (window.__buktiInit) return;
            window.__buktiInit = true;

            window.bukaBukti = function(src) {
                var modal = document.getElementById('buktiModal');
                var img = document.getElementById('buktiImg');

                if (!modal || !img || !src) return;

                img.src = src;
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            };

            window.tutupBukti = function() {
                var modal = document.getElementById('buktiModal');

                if (!modal) return;

                modal.classList.add('hidden');
                modal.classList.remove('flex');
            };

            document.addEventListener('click', function(e) {
                var pemicu = e.target.closest('[data-bukti]');

                if (pemicu) {
                    e.preventDefault();
                    bukaBukti(pemicu.getAttribute('data-bukti'));
                }
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') tutupBukti();
            });
        })();
    </script>

</body>

</html>
