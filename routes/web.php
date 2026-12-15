
<?php

use App\Http\Controllers\LogoutController;
use App\Livewire\RujukanAdd;
use App\Livewire\RujukanIndex;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;
use App\Livewire\RujukanEdit;
use App\Livewire\RujukanSppd;
use App\Livewire\SppdBuat;
use App\Livewire\SppdTest;
use App\Http\Controllers\Api\PnsController;
use App\Livewire\BuktiAmbulance;
use App\Livewire\RujukanSppdSrikandi;

Route::middleware(['guest'])->group(function () {
    Volt::route('/', 'pages.auth.login')
        ->name('login');
});

// Catatan: route /users hanya boleh ada satu (di dalam grup auth di bawah).
// Sebelumnya ada Volt::route('/users', 'users') di sini yang menabrak route asli
// dan mengarah ke komponen yang tidak ada.
Route::middleware(['auth', 'verified'])->group(function () {
    Volt::route('dashboard', 'pages.dashboard')
        ->middleware('bukan-manajemen')
        ->name('dashboard');
    // Daftar User & SPPD: hanya manajemen (menu juga disembunyikan untuk user lain).
    Route::middleware('manajemen')->group(function () {
        Volt::route('users', 'pages.users.users-index')
            ->name('users');
        Route::get('/rujukan', RujukanIndex::class)->name('rujukan.index');
        Route::get('/rujukan/buat', RujukanAdd::class);
        Route::get('/sppd/buat', SppdBuat::class);

        Route::get('/rujukan/{id}/edit', RujukanEdit::class);
        Route::get('/rujukan/sppd/{id}', RujukanSppd::class);
        Route::get('/rujukan/sppd-srikandi/{id}', RujukanSppdSrikandi::class);
        Route::get('/sppd/test', SppdTest::class);
    });



    Volt::route('jadwal', 'pages.jadwal.jadwal-index')
        ->name('jadwal');
    Volt::route('logbook', 'pages.logbook.logbook-index')
        ->name('logbook');
    Volt::route('laporan', 'pages.laporan')
        ->name('laporan');
    Route::view('laporan-jadwal-perbulan', 'pages.laporan-jadwal')
        ->name('laporan-jadwal');

    // Izin / sakit / cuti dengan bukti foto
    Volt::route('izin', 'pages.izin')
        ->name('izin.index');
    Route::post('/izin', [\App\Http\Controllers\IzinController::class, 'store'])->name('izin.store');
    Route::post('/izin/{izin}', [\App\Http\Controllers\IzinController::class, 'destroy'])->name('izin.destroy');
    Route::post('/logout', [LogoutController::class, 'logout'])->name('logout');

    Route::get('/bukti-pelayanan-ambulance', BuktiAmbulance::class);

});

// routes/web.php atau routes/api.php

Route::middleware('auth')->group(function () {
    Route::get('pns/search', [PnsController::class, 'search'])->name('pns.search');
});


// Route::view('profile', 'profile')
//     ->middleware(['auth'])
//     ->name('profile');

Route::get('/_debug_login', function () {
    $u = App\Models\User::first();
    auth()->login($u);
    return redirect('/users');
});
require __DIR__ . '/auth.php';
