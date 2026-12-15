<?php

/**
 * Dashboard Presensi — versi PHP native (tanpa Laravel/Livewire).
 *
 * Halaman ini KHUSUS izin & sakit:
 *  - pilih jenis izin (Sakit / Izin)
 *  - isi keterangan
 *  - foto surat/bukti dari kamera (tombol kamera = tombol simpan)
 *
 * Data disimpan ke tabel `izins` dan foto ke `storage/app/public/izin`,
 * sama seperti aplikasi Laravel — jadi langsung muncul di logbook/laporan.
 *
 * Absensi masuk/pulang (shift) tetap dilakukan di aplikasi Laravel.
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

        if ($action === 'capture') {
            try {
                tangani_izin($user);
            } catch (Throwable $e) {
                flash_set('error', $e->getMessage());
            }

            redirect_diri();
        }

        redirect_diri();
    }
}

// ===========================================================================
// Simpan izin dari foto kamera
// ===========================================================================

function tangani_izin(array $user): void
{
    $jenis = (string) ($_POST['jenis'] ?? '');
    $daftar = jenis_izin_native();

    if (! isset($daftar[$jenis])) {
        throw new RuntimeException('Pilih dulu: Sakit atau Izin.');
    }

    $keterangan = trim((string) ($_POST['keterangan'] ?? ''));

    if (mb_strlen($keterangan) < 3) {
        throw new RuntimeException('Keterangan wajib diisi (minimal 3 karakter).');
    }

    $image = (string) ($_POST['image'] ?? '');

    if ($image === '') {
        throw new RuntimeException('Foto belum terambil. Coba lagi.');
    }

    $userId = (int) $user['id'];
    $waktu = date('Y-m-d H:i:s');

    $path = simpan_foto_base64(
        $image,
        (string) cfg('folder_foto_izin'),
        'izin_' . $userId . '_' . time() . '.png',
    );

    $stmt = db()->prepare(
        'INSERT INTO izins (user_id, tanggal, tanggal_selesai, jenis, keterangan, foto, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
    );
    $stmt->execute([$userId, date('Y-m-d'), null, $jenis, $keterangan, $path, $waktu, $waktu]);

    flash_set('success', 'Izin berhasil disimpan!');
}

// ===========================================================================
// Data halaman
// ===========================================================================

$user = user_login();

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
                <p class="mt-1 text-xs text-center text-gray-500">Masuk untuk mengisi izin / sakit</p>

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
        $daftarIzin = jenis_izin_native();
        ?>

        <?php require __DIR__ . '/nav.php'; ?>

        <main class="pt-16">
            <div class="relative w-full min-h-screen overflow-hidden bg-slate-200 dark:bg-gray-900">
                <div class="p-2">

                    <!-- ================= KARTU PROFIL ================= -->
                    <div class="relative w-full max-w-sm mx-auto">
                        <div class="flex overflow-hidden bg-white rounded-lg shadow-md dark:bg-gray-800">
                            <div class="w-2 bg-gray-800 dark:bg-gray-900"></div>
                            <div class="flex items-center flex-1 px-2 py-3">
                                <img class="object-cover w-20 h-20 border-2 border-gray-600 rounded-full"
                                    alt="Foto user"
                                    src="<?= e($user['foto'] ? url_foto((string) $user['foto']) : aset_url('img/favicon.ico')) ?>"
                                    onerror="this.onerror=null;this.src='<?= e(($user['foto'] ?? '') !== '' ? url_foto_proxy((string) $user['foto']) : aset_url('img/favicon.ico')) ?>'">
                                <div class="flex-1 min-w-0 mx-3">
                                    <p class="text-xl text-gray-900 truncate dark:text-gray-200"><?= e(nama_tampil($user['name'])) ?></p>
                                    <p class="text-gray-600 truncate dark:text-gray-200"><?= e($user['email']) ?></p>
                                    <p class="text-gray-600 truncate dark:text-gray-200"><?= e($user['jabatan']) ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ================= KARTU IZIN HARI INI ================= -->
                    <?php if ($izinHariIni): ?>
                        <div class="max-w-sm mx-auto">
                            <div class="flex mt-2 overflow-hidden bg-white border-2 border-purple-500 rounded-lg shadow dark:bg-gray-800">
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
                        </div>
                    <?php endif; ?>

                    <form method="post" id="formIzin" class="mx-auto max-w-sm">
                        <input type="hidden" name="action" value="capture">
                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="image" id="inputImage" value="">
                        <input type="hidden" name="jenis" id="inputJenis" value="">
                        <input type="hidden" name="keterangan" id="inputKeteranganTersembunyi" value="">

                        <!-- ================= KARTU KETERANGAN ================= -->
                        <div id="kartuKeterangan"
                            class="flex hidden mt-2 overflow-hidden bg-white border-2 border-purple-500 rounded-lg shadow dark:bg-gray-800">
                            <div class="flex items-center justify-center w-8 text-white bg-purple-600">📄</div>
                            <div class="flex-1 px-2 py-1">
                                <p id="labelJenisIzin" class="text-sm font-semibold text-purple-700 dark:text-purple-300"></p>

                                <input type="text" id="inputKeterangan" oninput="sembunyikanPesanIzin()"
                                    onkeydown="if (event.key === 'Enter') { event.preventDefault(); ambilFoto(); }"
                                    placeholder="Keterangan: contoh demam / surat dokter"
                                    class="w-full px-2 py-1 mt-1 text-xs text-gray-800 border border-gray-300 rounded dark:bg-gray-900 dark:text-gray-200">

                                <p id="izinKeteranganPesan" class="hidden text-[11px] font-semibold text-red-500">
                                    Keterangan wajib diisi dulu, baru tekan tombol kamera.
                                </p>

                                <p class="mt-1 text-[10px] text-gray-500 dark:text-gray-400">
                                    Tekan tombol kamera di bawah untuk foto surat sakit / bukti izin.
                                </p>
                            </div>
                        </div>

                        <!-- ================= KAMERA ================= -->
                        <div class="relative w-full mt-2 overflow-hidden bg-black border border-gray-300 rounded-sm aspect-square">
                            <div id="camera" class="absolute inset-0 z-0 w-full h-full"></div>

                            <button type="button" id="tombolGantiKamera" onclick="gantiKamera()"
                                title="Ganti kamera depan / belakang"
                                class="absolute z-20 px-2 py-1 text-[11px] font-semibold text-white rounded-md top-2 right-2 bg-black/60">
                                <span id="labelKamera">Belakang</span>
                            </button>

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
                                    <select id="pilihJenis" onchange="perbaruiTampilan()"
                                        class="w-full px-2 py-1 text-sm text-black bg-white border border-gray-300 rounded-md shadow">
                                        <option hidden value="">Pilih Izin / Sakit</option>

                                        <?php foreach ($daftarIzin as $key => $label): ?>
                                            <option value="<?= e($key) ?>"><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <p class="mt-2 text-[11px] text-center text-gray-500 dark:text-gray-400">
                            Halaman ini khusus <b>izin / sakit</b>. Absensi masuk &amp; pulang (shift) tetap di
                            aplikasi utama.
                        </p>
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
            const LABEL_IZIN = <?= json_encode($daftarIzin, JSON_UNESCAPED_UNICODE) ?>;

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
                const select = el('pilihJenis');
                if (! select) return;

                const jenis = select.value;
                const kartu = el('kartuKeterangan');

                if (kartu) kartu.classList.toggle('hidden', jenis === '');
                if (jenis !== '') el('labelJenisIzin').textContent = LABEL_IZIN[jenis] || '';

                const tombol = el('tombolKamera');
                if (tombol) tombol.classList.toggle('opacity-40', jenis === '');
            }

            // ---------- kamera ----------
            // Default: kamera BELAKANG (cocok untuk foto surat sakit/bukti izin di HP).
            // Pilihan terakhir disimpan di localStorage; bisa diganti lewat tombol di pojok kamera.
            const KUNCI_KAMERA = 'presensi_native_kamera';
            let modeKamera = 'environment';
            let sudahFallback = false;

            try {
                if (localStorage.getItem(KUNCI_KAMERA) === 'user') modeKamera = 'user';
            } catch (e) {}

            let attachTimer = null;
            let resizeTimer = null;
            let attachedWidth = 0;
            let attachedMode = '';

            function perbaruiInfoKamera() {
                const label = el('labelKamera');
                if (label) label.textContent = modeKamera === 'environment' ? 'Belakang' : 'Depan';

                // Pratinjau kamera depan dicerminkan, kamera belakang tidak
                const kamera = el('camera');
                if (kamera) kamera.style.transform = modeKamera === 'user' ? 'scaleX(-1)' : 'none';
            }

            function gantiKamera() {
                modeKamera = modeKamera === 'environment' ? 'user' : 'environment';
                sudahFallback = false;

                try {
                    localStorage.setItem(KUNCI_KAMERA, modeKamera);
                } catch (e) {}

                perbaruiInfoKamera();
                scheduleAttach(true);
            }

            window.gantiKamera = gantiKamera;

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
                        if (!force && Webcam.live && attachedWidth === width && attachedMode === modeKamera) return;

                        try { Webcam.reset(); } catch (e) {}

                        Webcam.set({
                            width: width,
                            height: width,
                            image_format: 'png',
                            jpeg_quality: 90,
                            force_flash: false,
                            constraints: { facingMode: modeKamera }
                        });

                        Webcam.attach('#camera');
                        attachedWidth = width;
                        attachedMode = modeKamera;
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

                    // Perangkat tanpa kamera belakang (mis. laptop) -> pakai kamera depan
                    if (modeKamera === 'environment' && !sudahFallback) {
                        sudahFallback = true;
                        modeKamera = 'user';
                        perbaruiInfoKamera();
                        scheduleAttach(true);

                        return;
                    }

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
                if (! jam) return;
                const now = new Date();
                jam.textContent = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
            }

            clearInterval(window.__clockTimer);
            window.__clockTimer = setInterval(updateClock, 1000);
            updateClock();

            // ---------- ambil foto + simpan ----------
            function ambilFoto() {
                const select = el('pilihJenis');
                const jenis = select ? select.value : el('inputJenis').value;

                if (! jenis) {
                    if (window.Swal) Swal.fire({ title: 'Pilih dulu', text: 'Pilih Sakit atau Izin sebelum foto.', icon: 'info' });
                    return;
                }

                const inputKeterangan = el('inputKeterangan');
                const keterangan = inputKeterangan ? inputKeterangan.value : '';

                if (keterangan.trim().length < 3) {
                    if (inputKeterangan) {
                        inputKeterangan.classList.add('border-red-500');
                        inputKeterangan.focus();
                    }
                    if (el('izinKeteranganPesan')) el('izinKeteranganPesan').classList.remove('hidden');
                    return;
                }

                if (! window.Webcam) return;

                Webcam.snap(function(dataUri) {
                    el('inputImage').value = dataUri;
                    el('inputJenis').value = jenis;
                    el('inputKeteranganTersembunyi').value = keterangan;
                    el('formIzin').submit();
                });
            }

            // tampilan awal
            perbaruiInfoKamera();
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
