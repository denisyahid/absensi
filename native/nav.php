<?php

/**
 * Navbar halaman native: logo + menu dropdown dari komponen profil.
 * Dipakai oleh index.php (dashboard) dan logbook.php.
 *
 * @var array $user  user yang sedang login (dari user_login())
 */

declare(strict_types=1);

$menuNav = [];

// Dashboard absensi (izin/sakit) hanya untuk karyawan, bukan manajemen
if (($user['jabatan'] ?? '') !== 'manajemen') {
    $menuNav[] = ['label' => 'Dashboard', 'href' => 'index.php'];
}

$menuNav = array_merge($menuNav, [
    ['label' => 'Izin / Sakit', 'href' => url_laravel('izin')],
    ['label' => 'Logbook', 'href' => 'logbook.php'],
    ['label' => 'Laporan Jadwal', 'href' => url_laravel('laporan-jadwal-perbulan')],
]);

// Daftar User & SPPD hanya untuk jabatan manajemen
if (($user['jabatan'] ?? '') === 'manajemen') {
    $menuNav[] = ['label' => 'Daftar User', 'href' => url_laravel('users')];
    $menuNav[] = ['label' => 'SPPD', 'href' => url_laravel('rujukan')];
}

$fotoNav = ! empty($user['foto']) ? url_foto((string) $user['foto']) : aset_url('img/favicon.ico');
?>
<nav class="fixed top-0 z-50 w-full bg-white border-b border-gray-100 dark:bg-gray-800 dark:border-gray-700">
    <div class="px-4 mx-auto max-w-7xl sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            <a href="index.php" class="flex items-center gap-2">
                <img src="<?= e(aset_url('img/favicon.ico')) ?>" alt="" class="w-7 h-7">
                <span class="text-sm font-bold text-gray-800 dark:text-gray-100"><?= e(cfg('app_name', 'Presensi')) ?></span>
            </a>

            <div class="relative" id="navDrop">
                <button type="button" id="navDropBtn"
                    class="flex items-center gap-2 px-2 py-1 rounded-md hover:bg-gray-100 dark:hover:bg-gray-700">
                    <img class="object-cover w-9 h-9 rounded-full" src="<?= e($fotoNav) ?>" alt="Foto profil"
                        onerror="this.onerror=null;this.src='<?= e(aset_url('img/favicon.ico')) ?>'">
                    <span class="hidden text-sm text-gray-700 sm:block dark:text-gray-200"><?= e(nama_tampil($user['name'])) ?></span>
                    <svg class="w-4 h-4 text-gray-500" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd"
                            d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                            clip-rule="evenodd" />
                    </svg>
                </button>

                <div id="navDropMenu"
                    class="absolute right-0 hidden w-56 py-1 mt-2 overflow-hidden bg-white border border-gray-100 rounded-lg shadow-lg dark:bg-gray-800 dark:border-gray-700">
                    <div class="px-4 py-2 border-b border-gray-100 dark:border-gray-700">
                        <p class="text-sm font-semibold text-gray-800 truncate dark:text-gray-100"><?= e(nama_tampil($user['name'])) ?></p>
                        <p class="text-xs text-gray-500 truncate dark:text-gray-400"><?= e($user['jabatan']) ?></p>
                    </div>

                    <?php foreach ($menuNav as $item): ?>
                        <a href="<?= e($item['href']) ?>"
                            class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-700">
                            <?= e($item['label']) ?>
                        </a>
                    <?php endforeach; ?>

                    <form method="post" class="border-t border-gray-100 dark:border-gray-700">
                        <input type="hidden" name="action" value="logout">
                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                        <button type="submit"
                            class="block w-full px-4 py-2 text-sm text-left text-red-600 hover:bg-red-50 dark:hover:bg-gray-700">
                            Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</nav>

<script>
    (function () {
        var drop = document.getElementById('navDrop');
        var btn = document.getElementById('navDropBtn');
        var menu = document.getElementById('navDropMenu');

        if (!drop || !btn || !menu) return;

        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            menu.classList.toggle('hidden');
        });

        document.addEventListener('click', function (e) {
            if (!drop.contains(e.target)) menu.classList.add('hidden');
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') menu.classList.add('hidden');
        });
    })();
</script>
