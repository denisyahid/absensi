<?php

use function Livewire\Volt\{with, usesFileUploads, on, layout, state, mount};
use Carbon\Carbon;
layout('components.layouts.app');
usesFileUploads();
Carbon::setLocale('id');
$data = App\Models\Absen::whereUserId(auth()->user()->id)
    ->latest()
    ->first();

if ($data && $data->foto_masuk && $data->foto_pulang && $data->updated_at->toDateString() !== now()->toDateString()) {
    $data = null;
}
state([
    'masuk' => $data ? $data->jam_masuk : false,
    'pulang' => $data ? $data->jam_pulang : false,
    'data' => $data,
    'shiftIcon' => [
        'nonshift-puasa' => '🌅',
        'pagi' => '🌅',
        'siang' => '🌞',
        'malam' => '🌙',
        'malam-cs' => '🌙',
        'midle-cs' => '🌅',
        'pagi-cs' => '🌅',
        'malam-satpam' => '🌙',
        'pagi-satpam' => '🌅',
	    'sore-secwan' => '🌙',
        'pagi-secwan' => '🌅',
        'nonshift' => '❌',
        'libur' => '❌',
    ],
    'pesan' => '',
    // Toleransi keterlambatan (menit). Terlambat <= nilai ini dianggap TIDAK telat.
    'toleransiTelat' => 5,
    // Pilihan izin (bukan shift): absen diganti keterangan + foto bukti
    'jenisIzin' => [
        'sakit' => 'Sakit',
        'izin' => 'Izin',
        'cuti' => 'Cuti',
        'keperluan' => 'Keperluan Pribadi',
        'dinas' => 'Dinas Luar',
    ],
    'izinKeterangan' => '',
    'izinFoto' => null,
    'shiftOptions' => [
        // 'nonshift-puasa' => 'Non shift Puasa',
        'nonshift' => 'Non shift',
        'pagi' => 'Pagi',
        'siang' => 'Siang',
        'malam' => 'Malam',
        'pagi-cs' => 'Pagi-cs',
        'midle-cs' => 'Middle-cs',
        'malam-cs' => 'Malam-cs',
        'pagi-satpam' => 'Pagi-satpam',
        'malam-satpam' => 'Malam-satpam',
	    'pagi-secwan' => 'Pagi-Secwan',
	    'sore-secwan' => 'Sore-Secwan',
    ],
    'shiftTime' => [
        // 'nonshift-puasa' => ['06:30', '14:00'],
        'nonshift' => ['07:30', '16:00'],
        'pagi' => ['07:30', '14:00'],
        'siang' => ['14:00', '20:00'],
        'malam' => ['20:00', '07:30'],
        'pagi-cs' => ['06:00', '14:00'],
        'midle-cs' => ['14:00','22:00'],
        'malam-cs' => ['22:00', '06:00'],
        'pagi-satpam' => ['07:00', '19:00'],
        'malam-satpam' => ['19:00', '07:00'],
	    'pagi-secwan' => ['07:00','15:00'],
	    'sore-secwan' => ['14:00','22:00'],
        'ambulance' => ['08:00', '08:00'],
    ],
    'selectedShift' => $data ? $data->status_shift : '',
    'status' => $data ? 'pulang' : 'masuk',
]);
// Izin / sakit yang berlaku hari ini (kalau ada, kartu Masuk/Pulang diganti keterangan izin)
with(function () {
    $izinHariIni = null;

    if (\Illuminate\Support\Facades\Schema::hasTable('izins')) {
        $izinHariIni = App\Models\Izin::where('user_id', auth()->id())
            ->whereDate('tanggal', '<=', now()->toDateString())
            ->where(function ($query) {
                $query
                    ->whereDate('tanggal_selesai', '>=', now()->toDateString())
                    ->orWhere(function ($sub) {
                        $sub->whereNull('tanggal_selesai')->whereDate('tanggal', now()->toDateString());
                    });
            })
            ->latest('tanggal')
            ->first();
    }

    return [
        'izinHariIni' => $izinHariIni,
    ];
});

$capture = function ($data) {
    // Mode izin: foto surat/bukti disimpan sebagai data izin, bukan absensi
    if (array_key_exists($this->selectedShift, $this->jenisIzin)) {
        return $this->simpanIzinKamera($data);
    }

    $image = str_replace('data:image/png;base64,', '', $data);
    $image = str_replace(' ', '+', $image);
    $imageName = 'absensi_'.auth()->user()->name . time() . '.png';

    Storage::disk('public')->put('absensi/' . $imageName, base64_decode($image));

    if ($this->status == 'pulang') {
        $now = Carbon::now(); // Waktu sekarang
        $jamPulangShift = Carbon::createFromFormat('H:i', $this->shiftTime[$this->selectedShift][1]); // Jam pulang shift
        $pulangLebihAwal = null; // Default tidak pulang lebih awal

        if ($now->lt($jamPulangShift)) {
            $diff = $jamPulangShift->diff($now);

            $jam = $diff->h; // Ambil jumlah jam
            $menit = $diff->i; // Ambil jumlah menit

            if ($jam > 0 && $menit > 0) {
                $pulangLebihAwal = "{$jam} jam {$menit} menit";
            } elseif ($jam > 0) {
                $pulangLebihAwal = "{$jam} jam";
            } else {
                $pulangLebihAwal = "{$menit} menit";
            }
        }

        $data = App\Models\Absen::whereUserId(auth()->user()->id)
            ->latest()
            ->first();

        if ($data) {
            if ($data->foto_pulang) {
                $fotoLama = public_path($data->foto_pulang);
                if (file_exists($fotoLama)) {
                    unlink($fotoLama); // Hapus file lama
                }
            }

            $data->update([
                'foto_pulang' => 'absensi/' . $imageName,
                'jam_pulang' => Carbon::now(),
                'pulang_awal' => $pulangLebihAwal,
            ]);
        }
    } else {
        $now = Carbon::now(); // Waktu sekarang
        $jamMasukShift = Carbon::createFromFormat('H:i', $this->shiftTime[$this->selectedShift][0]); // Jam masuk shift

        // Hitung keterlambatan, dengan toleransi (default 5 menit)
        $telat = null; // Default tidak telat

        if ($now->gt($jamMasukShift)) {
            $selisihMenit = (int) floor($jamMasukShift->diffInMinutes($now)); // menit penuh

            // Terlambat dalam batas toleransi -> tetap dianggap tidak telat
            if ($selisihMenit > $this->toleransiTelat) {
                $jam = intdiv($selisihMenit, 60); // Ambil jumlah jam
                $menit = $selisihMenit % 60; // Ambil jumlah menit

                if ($jam > 0 && $menit > 0) {
                    $telat = "{$jam} jam {$menit} menit";
                } elseif ($jam > 0) {
                    $telat = "{$jam} jam";
                } else {
                    $telat = "{$menit} menit";
                }
            }
        }

        App\Models\Absen::create([
            'user_id' => auth()->user()->id,
            'status_shift' => $this->selectedShift,
            'jam_masuk_shift' => Carbon::now(),
            'jam_pulang_shift' => Carbon::now(),
            'foto_masuk' => 'absensi/' . $imageName,
            'jam_masuk' => Carbon::now(),
            'foto_pulang' => null,
            'jam_pulang' => null,
            'telat' => $telat,
            'pulang_awal' => null,
        ]);
    }

    session()->flash('message', 'Absensi berhasil!');
    return $this->redirect('/dashboard');
};

// Simpan izin dari foto kamera (base64)
$simpanIzinKamera = function ($data) {
    $this->validate(
        [
            'izinKeterangan' => 'required|min:3|max:500',
        ],
        [
            'izinKeterangan.required' => 'Keterangan wajib diisi, contoh: demam / surat dokter.',
            'izinKeterangan.min' => 'Keterangan minimal 3 karakter.',
        ],
    );

    $image = str_replace('data:image/png;base64,', '', $data);
    $image = str_replace(' ', '+', $image);
    $imageName = 'izin_' . auth()->id() . '_' . time() . '.png';

    \Illuminate\Support\Facades\Storage::disk('public')->put('izin/' . $imageName, base64_decode($image));

    App\Models\Izin::create([
        'user_id' => auth()->id(),
        'tanggal' => now()->toDateString(),
        'tanggal_selesai' => null,
        'jenis' => $this->selectedShift,
        'keterangan' => $this->izinKeterangan,
        'foto' => 'izin/' . $imageName,
    ]);

    session()->flash('message', 'Izin berhasil disimpan!');
    return $this->redirect('/dashboard');
};

// Simpan izin dari file yang diunggah (galeri / kamera HP)
$simpanIzin = function () {
    if (! array_key_exists($this->selectedShift, $this->jenisIzin)) {
        return;
    }

    $this->validate(
        [
            'izinKeterangan' => 'required|min:3|max:500',
            'izinFoto' => 'required|image|max:5120',
        ],
        [
            'izinKeterangan.required' => 'Keterangan wajib diisi, contoh: demam / surat dokter.',
            'izinKeterangan.min' => 'Keterangan minimal 3 karakter.',
            'izinFoto.required' => 'Foto surat sakit / bukti keperluan wajib diunggah.',
            'izinFoto.image' => 'Bukti harus berupa gambar (JPG/PNG).',
            'izinFoto.max' => 'Ukuran foto maksimal 5 MB.',
        ],
    );

    App\Models\Izin::create([
        'user_id' => auth()->id(),
        'tanggal' => now()->toDateString(),
        'tanggal_selesai' => null,
        'jenis' => $this->selectedShift,
        'keterangan' => $this->izinKeterangan,
        'foto' => $this->izinFoto->store('izin', 'public'),
    ]);

    session()->flash('message', 'Izin berhasil disimpan!');
    return $this->redirect('/dashboard');
};

$masuklagi = function () {
    $this->data = null;
    $this->masuk = false;
    $this->pulang = false;
    $this->status = 'masuk';
};
?>

<div >
    <div class="relative w-full overflow-hidden bg-slate-200 pt-0 sm:pt-16">
        <div class="p-2 mt-0 pt-0 mb-0">
            <div class="relative w-full max-w-sm">
                <div class="flex overflow-hidden bg-white rounded-lg shadow-md dark:bg-gray-800">
                <div class="w-2 bg-gray-800 dark:bg-gray-900"></div>

                <div class="flex items-center px-2 py-3 flex-1">
                    <img class="object-cover w-20 h-20 border-2 border-gray-600 rounded-full" alt="User avatar"
                        src="/storage/{{ auth()->user()->foto }}">

                    <div class="mx-3 min-w-0 flex-1">
                        <p class="text-xl text-gray-900 dark:text-gray-200 truncate">{{ auth()->user()->name }}</p>
                        <p class="text-gray-600 dark:text-gray-200 truncate" style="max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ auth()->user()->email }}</p>
                        <p class="text-gray-600 dark:text-gray-200 truncate">{{ auth()->user()->jabatan }}</p>
                    </div>
                </div>

                <!-- Tombol tampilkan navbar (mobile) -->
                <div class="flex items-center pr-3 sm:hidden">
                    <button id="navDropBtn" type="button" onclick="document.getElementById('navDrop').classList.toggle('hidden')"
                        class="inline-flex items-center justify-center p-2 text-gray-400 transition duration-150 ease-in-out rounded-md dark:text-gray-500 hover:text-gray-500 dark:hover:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-900 focus:outline-none">
                        <svg class="w-6 h-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                            <path class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
            </div>
            <!-- Dropdown navbar (mobile) -->
            <div id="navDrop"
                class="hidden absolute left-0 right-0 top-full z-50 mt-2 rounded-lg bg-white shadow-lg dark:bg-gray-800 sm:hidden">
                <div class="space-y-1 p-3">
                    <a href="{{ route('dashboard') }}" class="block rounded px-3 py-2 text-gray-800 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">Dashboard</a>
                    <a href="{{ route('users') }}" class="block rounded px-3 py-2 text-gray-800 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">Daftar User</a>
                    <a href="/rujukan" class="block rounded px-3 py-2 text-gray-800 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">SPPD</a>
                    <a href="/logbook" class="block rounded px-3 py-2 text-gray-800 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">Logbook</a>
                    <a href="/laporan" class="block rounded px-3 py-2 text-gray-800 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">Laporan</a>
                    <a href="/laporan-jadwal" class="block rounded px-3 py-2 text-gray-800 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">Laporan Jadwal</a>
                    <a href="/profile" class="block rounded px-3 py-2 text-gray-800 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">Profile</a>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full text-start rounded px-3 py-2 text-gray-800 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">Log Out</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="@if (!$data) flex justify-center @endif py-2 my-2">
            <div class="min-h-[40px]">
            @if ($data && $data->foto_pulang && $data->foto_masuk)

                <div wire:click="masuklagi()" class="w-full mt-2 text-white cursor-pointer hover:animate-bounce mb-2 bg-emerald-500">
                    <div class="container flex items-center justify-between px-3 py-2 mx-auto">
                        <div class="flex">
                            <svg viewBox="0 0 40 40" class="w-6 h-6 fill-current">
                                <path
                                    d="M20 3.33331C10.8 3.33331 3.33337 10.8 3.33337 20C3.33337 29.2 10.8 36.6666 20 36.6666C29.2 36.6666 36.6667 29.2 36.6667 20C36.6667 10.8 29.2 3.33331 20 3.33331ZM16.6667 28.3333L8.33337 20L10.6834 17.65L16.6667 23.6166L29.3167 10.9666L31.6667 13.3333L16.6667 28.3333Z">
                                </path>
                            </svg>

                            <p class="mx-3 text-sm">Anda Sudah Pulang .. Masuk Lagi ? klik ini</p>
                        </div>


                    </div>
                </div>
            @endif
            </div>
            <div class="min-h-[72px]">
            @if ($izinHariIni)
                <div class="flex mt-2 overflow-hidden bg-white border-2 border-purple-500 rounded-lg shadow dark:bg-gray-800">
                    <div class="flex items-center justify-center w-8 text-white bg-purple-600">📄</div>
                    <div class="flex-1 px-3 py-2">
                        <p class="text-sm font-semibold text-purple-700 dark:text-purple-300">
                            {{ $izinHariIni->labelJenis() }}
                        </p>
                        <p class="text-xs text-gray-600 dark:text-gray-300">
                            {{ $izinHariIni->keterangan ?: 'Tanpa keterangan' }}
                        </p>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">
                            {{ \Carbon\Carbon::parse($izinHariIni->tanggal)->translatedFormat('d F Y') }}
                            @if ($izinHariIni->tanggal_selesai)
                                – {{ \Carbon\Carbon::parse($izinHariIni->tanggal_selesai)->translatedFormat('d F Y') }}
                            @endif
                        </p>
                        <a href="/storage/{{ $izinHariIni->foto }}" target="_blank" rel="noopener"
                            class="text-[11px] font-semibold text-purple-600 underline">Lihat bukti</a>
                    </div>
                </div>
            @elseif ($selectedShift && !array_key_exists($selectedShift, $jenisIzin))
                
            <div @if ($data) @if (!$data->foto_pulang)  @endif
                @endif
                class="flex  overflow-hidden min-h-[60px] mt-2 rounded-r-full relative bg-white @if ($status == 'masuk') border-2 shadow-xl border-slate-600 @endif rounded-lg  me-2 dark:bg-gray-800">
                <div
                    class="flex items-center justify-center w-8 @if ($masuk) @if ($data->telat) bg-yellow-500 @else bg-blue-500 @endif
@else
bg-red-500 @endif">
                    <svg class="w-4 h-4 text-white fill-current" viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M20 3.33331C10.8 3.33331 3.33337 10.8 3.33337 20C3.33337 29.2 10.8 36.6666 20 36.6666C29.2 36.6666 36.6667 29.2 36.6667 20C36.6667 10.8 29.2 3.33331 20 3.33331ZM21.6667 28.3333H18.3334V25H21.6667V28.3333ZM21.6667 21.6666H18.3334V11.6666H21.6667V21.6666Z" />
                    </svg>
                </div>

                <div class="z-10 px-2 py-1 -mx-3">
                    <div class="mx-3">
                        <span
                            class="text-sm font-semibold   @if ($masuk) @if ($data->telat) text-yellow-500 @else text-blue-500 @endif
@else
text-red-500 @endif">Masuk
                            {{ $shiftTime[$selectedShift][0] }}</span>
                        <p class="text-xs text-gray-600 dark:text-gray-200">
                            {{ $masuk ? $masuk->translatedFormat('D d F Y H:i') : 'Belum Tap' }}
                        </p>
                        @if ($data)
                            <span class="text-xs italic text-yellow-500">
                                {{ $data->telat ? 'Telat ' . $data->telat : '' }}
                        @endif
                    </div>
                </div>
                @if ($data)
                    <img class="absolute right-0 z-0 object-cover w-12 h-12 border-gray-600 rounded-full"
                        style="top: 50%; transform: translateY(-50%);"
                        alt="User avatar" src="/storage/{{ $data->foto_masuk }}">
                @endif
            </div>
            <div 
                class="flex  overflow-hidden relative min-h-[60px] rounded-r-full bg-white rounded-lg me-2 dark:bg-gray-800 @if ($status == 'pulang') border-2 shadow-xl border-slate-600 @endif">
                <div
                    class="flex items-center justify-center w-8 @if ($pulang) @if ($data->pulang_awal) bg-yellow-500 @else bg-blue-500 @endif
@else
bg-red-500 @endif">
                    <svg class="w-4 h-4 text-white fill-current" viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M20 3.33331C10.8 3.33331 3.33337 10.8 3.33337 20C3.33337 29.2 10.8 36.6666 20 36.6666C29.2 36.6666 36.6667 29.2 36.6667 20C36.6667 10.8 29.2 3.33331 20 3.33331ZM21.6667 28.3333H18.3334V25H21.6667V28.3333ZM21.6667 21.6666H18.3334V11.6666H21.6667V21.6666Z" />
                    </svg>
                </div>

                <div class="px-2 py-1 -mx-3">
                    <div class="mx-3">
                        <span
                            class="text-sm font-semibold   @if ($pulang) @if ($data->pulang_awal) text-yellow-500 @else text-blue-500 @endif
@else
text-red-500 @endif">Pulang
                            {{ $shiftTime[$selectedShift][1] }}</span>
                        <p class="text-sm text-gray-600 dark:text-gray-200">
                            {{ $pulang ? $pulang->translatedFormat('D d F Y H:i') : 'Belum Tap' }}
                        </p>
                        @if ($data)
                            <span class="text-xs italic text-yellow-500">
                                {{ $data->pulang_awal ? 'Pulang Awal ' . $data->pulang_awal : '' }}</span>
                        @endif
                    </div>
                </div>
                @if ($data)
                    @if ($data->foto_pulang)

                        <img class="absolute right-0 z-0 object-cover w-12 h-12 border-gray-600 rounded-full"
                            style="top: 50%; transform: translateY(-50%);"
                            alt="User avatar" src="/storage/{{ $data->foto_pulang }}">
                    @endif
                @endif
            </div>

            @endif
            </div>
        </div>

        <div class="relative w-full aspect-square overflow-hidden rounded-sm border border-gray-300 bg-black">
            <div id="camera" style="transform: scaleX(-1);" wire:ignore class="absolute inset-0 z-0 h-full w-full"></div>
            <!-- Semua kontrol di overlay bawah -->
            <div class="absolute left-0 right-0 z-10 grid grid-cols-3 items-center gap-2 bg-black/40 p-2 backdrop-blur-sm" style="bottom: 0;">
                <!-- Jam -->
                <div class="flex items-center justify-center">
                    <div id="liveClock" class="rounded-md px-3 py-1 text-2xl font-bold text-white" style="background-color: rgba(0,0,0,0.6);"></div>
                </div>
                <div class="flex justify-center">
                    <!-- Tombol Kamera -->
                    <button @if ($selectedShift) onclick="takeSnapshot()" @endif
                        class="relative z-20 flex aspect-square w-20 items-center justify-center rounded-full border-4 border-white bg-white/20 shadow-lg transition hover:scale-105 @if ($selectedShift) animate-pulse @endif">
                        <span class="flex aspect-square w-14 items-center justify-center rounded-full bg-white">
                            <span class="aspect-square w-10 rounded-full bg-red-500"></span>
                        </span>
                    </button>
                </div>
                <div class="flex items-center justify-center rounded-md p-1" style="background-color: rgba(0,0,0,0.6);">
                    @if (!$masuk)
                        <select wire:model.live="selectedShift"
                            class="w-full rounded-md border border-gray-300 bg-white px-2 py-1 text-sm text-black shadow focus:border-blue-500 focus:ring-blue-500">
                            <option hidden value="">Pilih Shift</option>
                            @foreach ($shiftOptions as $key => $label)
                                @if (($key == 'pagi-cs' || $key == 'malam-cs' || $key == 'midle-cs') && auth()->user()->jabatan == 'cs')
                                    <option value="{{ $key }}">{{ $label }} {{ $shiftIcon[$key] }}</option>
                                @elseif (($key == 'pagi-satpam' || $key == 'malam-satpam' || $key == 'pagi-secwan' || $key == 'sore-secwan') && auth()->user()->jabatan == 'satpam')
                                    <option value="{{ $key }}">{{ $label }} {{ $shiftIcon[$key] }}</option>
                                @elseif (auth()->user()->jabatan != 'cs' && auth()->user()->jabatan != 'satpam' && $key != 'pagi-cs' && $key != 'malam-cs' && $key != 'midle-cs' && $key != 'pagi-satpam' && $key != 'malam-satpam')
                                    <option value="{{ $key }}">{{ $label }} {{ $shiftIcon[$key] }}</option>
                                @endif
                            @endforeach

                            <optgroup label="Izin / Sakit (tanpa absen)">
                                @foreach ($jenisIzin as $keyIzin => $labelIzin)
                                    <option value="{{ $keyIzin }}">{{ $labelIzin }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                    @else
                        <p class="text-sm font-semibold text-white">{{ $selectedShift }}</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Panel izin: muncul saat memilih Sakit / Izin / Cuti pada dropdown --}}
        @if ($selectedShift && array_key_exists($selectedShift, $jenisIzin) && !$masuk)
            <div class="p-3 mt-2 border-2 border-purple-400 rounded-xl bg-purple-50 dark:bg-gray-800">
                <p class="text-sm font-bold text-purple-700 dark:text-purple-300">
                    {{ $jenisIzin[$selectedShift] }}
                </p>
                <p class="text-[11px] text-gray-600 dark:text-gray-400">
                    Isi keterangan, lalu foto surat sakit / bukti keperluan lewat tombol kamera di atas
                    atau unggah file di bawah.
                </p>

                <input type="text" wire:model="izinKeterangan" placeholder="Keterangan: contoh demam, surat dokter"
                    class="w-full p-2 mt-2 text-sm text-gray-800 border border-gray-300 rounded dark:bg-gray-900 dark:text-gray-200">
                @error('izinKeterangan')
                    <span class="text-[11px] text-red-500">{{ $message }}</span>
                @enderror

                <label class="block mt-2 text-[11px] font-semibold text-gray-700 dark:text-gray-300">
                    Foto surat / bukti (unggah file)
                    <input type="file" wire:model="izinFoto" accept="image/*"
                        class="w-full p-2 mt-1 text-xs border border-gray-300 rounded dark:bg-gray-900 dark:text-gray-200">
                </label>
                <div wire:loading wire:target="izinFoto" class="text-[10px] text-blue-500">Mengunggah foto...</div>
                @error('izinFoto')
                    <span class="block text-[11px] text-red-500">{{ $message }}</span>
                @enderror

                @if ($izinFoto)
                    <img src="{{ $izinFoto->temporaryUrl() }}" alt="Pratinjau bukti"
                        class="object-cover w-24 h-24 mt-2 border rounded">
                @endif

                <button type="button" wire:click="simpanIzin" wire:loading.attr="disabled"
                    wire:target="izinFoto,simpanIzin"
                    class="w-full py-2 mt-2 text-sm font-semibold text-white bg-purple-600 rounded-lg hover:bg-purple-700 disabled:opacity-50">
                    Simpan Izin
                </button>
            </div>
        @endif

        <script>
            (function () {
                function updateClock() {
                    const el = document.getElementById('liveClock');
                    if (!el) return; // halaman sudah berganti (navigasi SPA)
                    const now = new Date();
                    const hours = String(now.getHours()).padStart(2, '0');
                    const minutes = String(now.getMinutes()).padStart(2, '0');
                    el.textContent = `${hours}:${minutes}`;
                }

                // Cegah interval ganda setiap kali dashboard dibuka lewat navigasi SPA
                clearInterval(window.__absensiClockTimer);
                window.__absensiClockTimer = setInterval(updateClock, 1000);
                updateClock(); // Panggil langsung agar tidak kosong saat load pertama
            })();
        </script>


        @if (session()->has('message'))
            <script>
                Swal.fire({
                    title: "Berhasil!",
                    text: "{{ session('message') }}!",
                    icon: "success"
                });
            </script>
        @endif
    </div>
    <script>
        // setWebcamSize();
       </script>

</div>
<script>
    document.addEventListener('click', function (e) {
        var drop = document.getElementById('navDrop');
        var btn = document.getElementById('navDropBtn');
        if (!drop || !btn) return;
        if (!drop.contains(e.target) && !btn.contains(e.target)) {
            drop.classList.add('hidden');
        }
    });
</script>
<style>
    #camera video { width: 100%; height: 100%; object-fit: cover; }
</style>
@push('script-bottom')
    <script src="/assets/js/webcam.min.js"></script>
    <script>
        (function () {
            let attachTimer = null;
            let resizeTimer = null;
            let attachedWidth = 0;

            // Pada navigasi SPA (mis. redirect setelah login) file webcam.min.js dimuat
            // secara async, sehingga `Webcam` belum tentu siap saat script ini berjalan.
            // Tunggu sampai tersedia sebelum dipakai.
            function whenWebcamReady(callback, tries) {
                tries = tries || 0;

                if (window.Webcam) {
                    return callback();
                }

                if (tries >= 100) {
                    return; // menyerah setelah +/- 10 detik
                }

                setTimeout(function () {
                    whenWebcamReady(callback, tries + 1);
                }, 100);
            }

            // Tunggu sampai elemen #camera ada dan sudah punya ukuran.
            function whenCameraReady(callback, tries) {
                tries = tries || 0;

                const el = document.querySelector('#camera');
                const width = el ? (el.clientWidth || (el.parentElement ? el.parentElement.clientWidth : 0)) : 0;

                if (el && width > 0) {
                    return callback(el, width);
                }

                if (tries >= 100) {
                    return;
                }

                setTimeout(function () {
                    whenCameraReady(callback, tries + 1);
                }, 100);
            }

            function attachCamera(force) {
                whenWebcamReady(function () {
                    whenCameraReady(function (el, width) {
                        // Sudah aktif dengan ukuran yang sama -> tidak perlu attach ulang
                        if (!force && Webcam.live && attachedWidth === width) {
                            return;
                        }

                        try {
                            Webcam.reset(); // lepas kamera yang lama dulu supaya tidak dobel
                        } catch (e) {}

                        Webcam.set({
                            width: width,
                            height: width,
                            image_format: 'png',
                            jpeg_quality: 90,
                            force_flash: false,
                            constraints: {
                                facingMode: 'user'
                            }
                        });

                        Webcam.attach('#camera');
                        attachedWidth = width;
                    });
                });
            }

            function scheduleAttach(force) {
                clearTimeout(attachTimer);
                attachTimer = setTimeout(function () {
                    attachCamera(force);
                }, 150);
            }

            // Tetap kompatibel dengan pemanggilan lama
            window.setWebcamSize = function () {
                scheduleAttach(false);
            };
            window.attachAbsensiCamera = function () {
                scheduleAttach(true);
            };

            // Tombol kamera memanggil fungsi ini
            window.takeSnapshot = function () {
                if (!window.Webcam) {
                    return;
                }

                Webcam.snap(function (data_uri) {
                    let komponen = @this;

                    // Setelah navigasi SPA, referensi komponen bisa sudah tidak valid
                    if (!komponen || !komponen.$wire) {
                        const host = document.querySelector('[wire\\:id]');
                        komponen = host && window.Livewire ? Livewire.find(host.getAttribute('wire:id')) : null;
                    }

                    if (komponen) {
                        komponen.capture(data_uri);
                    }
                });
            };

            whenWebcamReady(function () {
                Webcam.on('error', function (err) {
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

            // --- Pemicu inisialisasi kamera ---
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', function () {
                    scheduleAttach(true);
                });
            } else {
                scheduleAttach(true);
            }

            window.addEventListener('load', function () {
                scheduleAttach(false);
            });

            // Navigasi SPA Livewire: login -> dashboard, pindah menu, dsb.
            document.addEventListener('livewire:navigating', function () {
                clearTimeout(attachTimer);
                attachedWidth = 0;

                if (window.Webcam) {
                    try {
                        Webcam.reset();
                    } catch (e) {}
                }
            });

            document.addEventListener('livewire:navigated', function () {
                scheduleAttach(true);
            });

            // Kembali dari cache browser / aplikasi (bfcache)
            window.addEventListener('pageshow', function (event) {
                if (event.persisted) {
                    scheduleAttach(true);
                }
            });

            document.addEventListener('visibilitychange', function () {
                if (document.visibilityState === 'visible') {
                    scheduleAttach(false);
                }
            });

            // Rotasi layar / resize: attach ulang hanya kalau lebarnya berubah
            window.addEventListener('resize', function () {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(function () {
                    attachCamera(false);
                }, 400);
            });
        })();
    </script>

@endpush
