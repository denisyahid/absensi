@volt

<?php

use function Livewire\Volt\{with, usesPagination, on, state, updated, mount};


with(function () {
    // Nama bulan & hari dalam Bahasa Indonesia
    Carbon\Carbon::setLocale('id');

    $users = App\Models\User::latest();
    if ($this->search) {
        $users
            ->where('name', 'like', '%' . $this->search . '%')
            ->orWhere('email', 'like', '%' . $this->search . '%')
            ->orWhere('jabatan', 'like', '%' . $this->search . '%');
    }
    if ($this->filter) {
        $users->where('jabatan', $this->filter);
    }

    if (auth()->user()->jabatan != 'manajemen') {
        $users->where('id', auth()->user()->id);
    }

    return [
        'users' => $users->get(),
        'days' => range(1, Carbon\Carbon::create(null, 1)->daysInMonth),
        'absen' => App\Models\Absen::get(),
        // Guard: halaman tetap jalan walau migration izins belum dijalankan
        'izins' => \Illuminate\Support\Facades\Schema::hasTable('izins')
            ? App\Models\Izin::orderBy('tanggal')->get()
            : collect(),
    ];
});

state([
    'search' => '',
    'filter' => '',
    'today' => Carbon\Carbon::now()->day,
    'month' => now()->month,
    'year' => now()->year,
    'types' => App\Models\UserType::get(),
])->url();

// Bulan / tahun / filter diambil dari query string (dipakai tombol applyParam)
mount(function () {
    $this->month = (int) request('month', now()->month);
    $this->year = (int) request('year', now()->year);
    $this->filter = (string) request('filter', '');
});

?>


<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Presensi</title>
        <link rel="icon" type="image/png" href="/assets/img/favicon.ico">
        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        <!-- Scripts -->
        <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            @media print {
                .only-screen {
                    display: none !important;
                }

                .only-print {
                    display: block !important;
                }
            }

            @media screen {
                .only-print {
                    display: none;
                }
            }
        </style>
        <style>
        @media print {
            .print-color {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
        </style>

        <script src="/assets/js/sweatalert.min.js"></script>
        @livewireStyles
    </head>
    <body class="font-sans antialiased">
@livewireScripts
        <div>
        

            <script>
                function left() {
                    document.querySelector('.scroll-container').scrollBy({
                        left: -500,
                        behavior: 'smooth'
                    });
                }

                function right() {
                    document.querySelector('.scroll-container').scrollBy({
                        left: 500,
                        behavior: 'smooth'
                    });
                }
            </script>

            <div class="p-6">
                @if (auth()->user()->jabatan == 'manajemen')
                    <div id="printNone" class="flex justify-between w-full py-5">
                        {{-- <div class="w-1/3 pe-3 ">

                            <input type="text" name="search" wire:model.live="search" class="w-full text-xs me-2 rounded-xl"
                                placeholder="cari..." id="search">
                        </div> --}}
                        <script>
                        function applyParam(key, value) {
                            const url = new URL(window.location.href);
                            const params = url.searchParams;

                            // Set atau update parameter
                            params.set(key, value);

                            // Redirect ke URL dengan parameter yang diperbarui
                            window.location.href = url.pathname + '?' + params.toString();
                        }
                        </script>

                        <div class="w-1/3 pe-3">

                          <select id="filter" class="w-full text-xs me-2 rounded-xl" onchange="applyParam('filter', this.value)">
                            <option value="">Semua</option>
                            <option value="ranap" {{ request('filter') == 'ranap' ? 'selected' : '' }}>Ranap</option>
                            <option value="igd" {{ request('filter') == 'igd' ? 'selected' : '' }}>Igd</option>
                            <option value="lab" {{ request('filter') == 'lab' ? 'selected' : '' }}>Lab</option>
                            <option value="radiologi" {{ request('filter') == 'radiologi' ? 'selected' : '' }}>Radiologi</option>
                            <option value="cssd" {{ request('filter') == 'cssd' ? 'selected' : '' }}>Cssd</option>
                            <option value="ambulan" {{ request('filter') == 'ambulan' ? 'selected' : '' }}>Supir Ambulan</option>
                            <option value="laundry" {{ request('filter') == 'laundry' ? 'selected' : '' }}>Laundry</option>
                            <option value="satpam" {{ request('filter') == 'satpam' ? 'selected' : '' }}>Satpam</option>
                            <option value="cs" {{ request('filter') == 'cs' ? 'selected' : '' }}>Cleaning Service</option>
                            <option value="manajemen" {{ request('filter') == 'manajemen' ? 'selected' : '' }}>Manajemen</option>
                        </select>
                        </div>
                        {{-- <div class="w-1/3 pe-3">
                            <select class="w-full text-xs me-2 rounded-xl"  onchange="applyParam('year', this.value)" id="year">
                                <option value="2025">2025</option>
                                <option value="2026">2026</option>
                                <option value="2027">2027</option>
                                <option value="2028">2028</option>
                                <option value="2029">2029</option>
                                <option value="2030">2030</option>
                            </select>
                        </div> --}}
                        <div class="w-1/3 pe-3">
                            <select class="w-full text-xs me-2 rounded-xl" onchange="applyParam('month', this.value)" id="month">
                                @foreach (range(1, 12) as $bulanOpsi)
                                    <option value="{{ $bulanOpsi }}" {{ (int) $month === (int) $bulanOpsi ? 'selected' : '' }}>
                                        {{ \Carbon\Carbon::create($year, $bulanOpsi, 1)->translatedFormat('F') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @endif
                {{-- ===== Izin / Sakit (bukti foto wajib) ===== --}}
                @php
                    $awalBulanIzin = \Carbon\Carbon::create((int) $year, (int) $month, 1)->startOfMonth();
                    $akhirBulanIzin = (clone $awalBulanIzin)->endOfMonth();

                    $izinBulanIni = $izins
                        ->filter(function ($izin) use ($awalBulanIzin, $akhirBulanIzin) {
                            $mulai = \Carbon\Carbon::parse($izin->tanggal)->startOfDay();
                            $selesai = \Carbon\Carbon::parse($izin->tanggal_selesai ?: $izin->tanggal)->startOfDay();

                            return $selesai->gte($awalBulanIzin) && $mulai->lte($akhirBulanIzin);
                        })
                        ->filter(function ($izin) {
                            return auth()->user()->jabatan == 'manajemen' || $izin->user_id == auth()->id();
                        })
                        ->sortBy('tanggal');

                    $bisaKelolaIzin = auth()->user()->jabatan == 'manajemen';
                @endphp

                <div class="only-screen mb-4 rounded-lg border border-purple-200 bg-purple-50 p-3 dark:border-purple-800 dark:bg-gray-800">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-sm font-bold text-purple-800 dark:text-purple-200">Izin / Sakit / Cuti</p>
                            <p class="text-[11px] text-gray-600 dark:text-gray-400">
                                Wajib melampirkan foto bukti (surat sakit / foto keperluan).
                            </p>
                        </div>
                        <button type="button" onclick="openIzinModal({{ auth()->id() }})"
                            class="rounded bg-purple-600 px-3 py-2 text-xs font-semibold text-white hover:bg-purple-700">
                            + Tambah Izin
                        </button>
                    </div>

                    @if (session()->has('success'))
                        <div class="mt-3 rounded border border-emerald-300 bg-emerald-50 px-3 py-2 text-xs text-emerald-700">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mt-3 rounded border border-red-300 bg-red-50 px-3 py-2 text-xs text-red-700">
                            <ul class="list-disc pl-4">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($izinBulanIni->count())
                        <div class="mt-3 overflow-x-auto">
                            <table class="w-full text-left text-[11px]">
                                <thead class="text-gray-500">
                                    <tr>
                                        <th class="py-1 pr-2">Tanggal</th>
                                        @if ($bisaKelolaIzin)
                                            <th class="py-1 pr-2">Karyawan</th>
                                        @endif
                                        <th class="py-1 pr-2">Jenis</th>
                                        <th class="py-1 pr-2">Keterangan</th>
                                        <th class="py-1 pr-2">Bukti</th>
                                        <th class="py-1">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($izinBulanIni as $izin)
                                        <tr class="border-t border-purple-100 align-top dark:border-gray-700">
                                            <td class="py-1 pr-2 whitespace-nowrap">
                                                {{ \Carbon\Carbon::parse($izin->tanggal)->format('d/m/Y') }}
                                                @if ($izin->tanggal_selesai)
                                                    – {{ \Carbon\Carbon::parse($izin->tanggal_selesai)->format('d/m/Y') }}
                                                @endif
                                            </td>
                                            @if ($bisaKelolaIzin)
                                                <td class="py-1 pr-2">{{ $izin->user?->name }}</td>
                                            @endif
                                            <td class="py-1 pr-2">
                                                <span
                                                    class="rounded-full bg-purple-200 px-2 py-0.5 font-semibold text-purple-800">
                                                    {{ $izin->labelJenis() }}
                                                </span>
                                            </td>
                                            <td class="py-1 pr-2">{{ $izin->keterangan ?: '-' }}</td>
                                            <td class="py-1 pr-2">
                                                <a href="/storage/{{ $izin->foto }}" target="_blank" rel="noopener">
                                                    <img src="/storage/{{ $izin->foto }}" alt="Bukti izin"
                                                        class="h-10 w-10 rounded border border-purple-300 object-cover">
                                                </a>
                                            </td>
                                            <td class="py-1">
                                                @if ($bisaKelolaIzin || $izin->user_id == auth()->id())
                                                    <form method="POST" action="{{ route('izin.destroy', $izin) }}"
                                                        onsubmit="return confirm('Hapus data izin ini?')">
                                                        @csrf
                                                        <button type="submit"
                                                            class="rounded bg-red-500 px-2 py-1 text-[10px] font-semibold text-white">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="mt-3 text-[11px] italic text-gray-500">Belum ada izin pada bulan ini.</p>
                    @endif
                </div>

                {{-- Modal tambah izin (vanilla JS, tidak bergantung Livewire/DOMContentLoaded) --}}
                <div id="izinModal"
                    class="fixed inset-0 z-50 hidden items-start justify-center overflow-y-auto bg-black/50 p-4">
                    <div class="mt-10 w-full max-w-lg rounded-xl bg-white p-4 shadow-xl dark:bg-gray-800">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-base font-bold text-gray-800 dark:text-white">Tambah Izin / Sakit</h3>
                                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                    Bukti foto <span class="font-semibold">wajib</span> — surat sakit atau foto
                                    keperluan.
                                </p>
                            </div>
                            <button type="button" onclick="closeIzinModal()"
                                class="rounded px-2 text-xl leading-none text-gray-500 hover:text-gray-800">&times;</button>
                        </div>

                        <form method="POST" action="{{ route('izin.store') }}" enctype="multipart/form-data"
                            class="mt-3 space-y-3">
                            @csrf

                            @if ($bisaKelolaIzin)
                                <div>
                                    <label class="text-[11px] font-semibold text-gray-700 dark:text-gray-300">Karyawan</label>
                                    <select name="user_id" id="izinUserId"
                                        class="mt-1 w-full rounded border p-2 text-sm dark:bg-gray-900 dark:text-gray-200">
                                        @foreach ($users as $opsiUser)
                                            <option value="{{ $opsiUser->id }}"
                                                {{ old('user_id', auth()->id()) == $opsiUser->id ? 'selected' : '' }}>
                                                {{ $opsiUser->name }} — {{ $opsiUser->jabatan }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @else
                                <input type="hidden" name="user_id" value="{{ auth()->id() }}">
                            @endif

                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="text-[11px] font-semibold text-gray-700 dark:text-gray-300">Tanggal
                                        mulai</label>
                                    <input type="date" name="tanggal" required value="{{ old('tanggal', now()->format('Y-m-d')) }}"
                                        class="mt-1 w-full rounded border p-2 text-sm dark:bg-gray-900 dark:text-gray-200">
                                </div>
                                <div>
                                    <label class="text-[11px] font-semibold text-gray-700 dark:text-gray-300">Tanggal
                                        selesai <span class="font-normal">(opsional)</span></label>
                                    <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}"
                                        class="mt-1 w-full rounded border p-2 text-sm dark:bg-gray-900 dark:text-gray-200">
                                </div>
                            </div>

                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 dark:text-gray-300">Jenis</label>
                                <select name="jenis" required
                                    class="mt-1 w-full rounded border p-2 text-sm dark:bg-gray-900 dark:text-gray-200">
                                    <option value="sakit" {{ old('jenis') == 'sakit' ? 'selected' : '' }}>Sakit</option>
                                    <option value="izin" {{ old('jenis') == 'izin' ? 'selected' : '' }}>Izin</option>
                                    <option value="cuti" {{ old('jenis') == 'cuti' ? 'selected' : '' }}>Cuti</option>
                                    <option value="dinas" {{ old('jenis') == 'dinas' ? 'selected' : '' }}>Dinas Luar</option>
                                    <option value="keperluan" {{ old('jenis') == 'keperluan' ? 'selected' : '' }}>Keperluan
                                        Pribadi</option>
                                    <option value="lainnya" {{ old('jenis') == 'lainnya' ? 'selected' : '' }}>Lainnya
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 dark:text-gray-300">Keterangan</label>
                                <textarea name="keterangan" rows="2" placeholder="Contoh: demam, surat dokter tanggal ..."
                                    class="mt-1 w-full rounded border p-2 text-sm dark:bg-gray-900 dark:text-gray-200">{{ old('keterangan') }}</textarea>
                            </div>

                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 dark:text-gray-300">
                                    Foto bukti <span class="text-red-500">*wajib</span>
                                </label>
                                <input type="file" name="foto" accept="image/*" required
                                    class="mt-1 w-full rounded border p-2 text-sm dark:bg-gray-900 dark:text-gray-200">
                                <p class="mt-1 text-[10px] text-gray-500">JPG/PNG, maksimal 5 MB.</p>
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-1">
                                <button type="button" onclick="closeIzinModal()"
                                    class="rounded bg-gray-300 px-3 py-2 text-xs font-semibold text-gray-800">Batal</button>
                                <button type="submit"
                                    class="rounded bg-purple-600 px-3 py-2 text-xs font-semibold text-white">
                                    Simpan Izin
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <script>
                    function openIzinModal(userId) {
                        const modal = document.getElementById('izinModal');
                        const select = document.getElementById('izinUserId');

                        if (select && userId) {
                            select.value = String(userId);
                        }

                        if (modal) {
                            modal.classList.remove('hidden');
                            modal.classList.add('flex');
                        }
                    }

                    function closeIzinModal() {
                        const modal = document.getElementById('izinModal');

                        if (modal) {
                            modal.classList.add('hidden');
                            modal.classList.remove('flex');
                        }
                    }

                    // buka otomatis kalau ada error validasi supaya pesan langsung terlihat
                    @if ($errors->any())
                        openIzinModal();
                    @endif
                </script>

                <div class="relative">
                    <div class="text-center">
                                    <div class="mb-6 text-center">
                                        <div class="flex items-center justify-center space-x-4">
                                            <!-- Logo -->
                                            <img src="/assets/img/garut.jpg"class="w-auto h-20">

                                            <!-- Informasi Kop Surat -->
                                            <div class="text-center">
                                                <h1 class="text-lg font-bold uppercase">PEMERINTAH KABUPATEN GARUT</h1>
                                                <h2 class="font-semibold text-md">DINAS KESEHATAN</h2>
                                                <h3 class="font-semibold text-md">UOBK RSUD MALANGBONG</h3>
                                                <p class="text-sm">Jl. Raya Malangbong – Ciawi, Sukamanah, Kec. Malangbong,
                                                    Kabupaten Garut, Jawa Barat - 44188</p>
                                            </div>
                                        </div>

                                        <!-- Garis Pembatas -->
                                        <div class="mt-2 border-t-4 border-black"></div>
                                    </div>

                                </div>

                                <h2 class="mt-6 text-lg font-bold text-center">Laporan Absensi Bulan
                        {{ \Carbon\Carbon::create($year, $month, 1)->translatedFormat('F') }} {{ $year }}</h2>
                    <div class="p-10 overflow-x-auto scroll-container">
                    

                        @foreach ($users as $user)
                            <div class="flex gap-2 mt-5 whitespace-nowrap">
                                <div class="p-2 min-w-[300px] max-w-[300px] text-start text-xs font-semibold border rounded-md">
                                    <div class="flex items-center gap-x-3">
                                        <img class="object-cover w-10 h-10 rounded-full" src="/storage/{{ $user->foto }}"
                                            alt="">
                                        <div>
                                            <h2 class="text-gray-800 ">{{ $user->name }}</h2>
                                            <p class="text-sm text-yellow-600 dark:text-gray-400">
                                                {{ $user->jabatan }}</p>
                                        </div>
                                    </div>

                                    {{-- Rekap: jumlah hari masuk, total telat, jam kerja, izin --}}
                                    <x-rekap-absensi class="mt-2" :user="$user" :absens="$user->allabsen" :izins="$izins"
                                        :month="$month" :year="$year" />

                                    @if (auth()->user()->jabatan == 'manajemen' || auth()->id() == $user->id)
                                        <button type="button" onclick="openIzinModal({{ $user->id }})"
                                            class="only-screen mt-2 w-full rounded bg-purple-600 px-2 py-1 text-[10px] font-semibold text-white hover:bg-purple-700">
                                            + Izin / Sakit
                                        </button>
                                    @endif
                                </div>
                                @php
                                    $no = 0;
                                @endphp
                                <div class="grid grid-cols-7 gap-2">
                                    @foreach ($days as $day)
                                        @php

                                            $no++;
                                            $tanggal = \Carbon\Carbon::create($year, $month, $day);
                                            $hari = $tanggal->dayOfWeek;
                                            $formattedTanggal = $tanggal->format('Y-m-d');
                                            $formattedTanggal2 = $tanggal->format('d F Y');

                                            $shift = $user->allabsen->filter(function ($absen) use ($formattedTanggal) {
                                                return $absen->jam_masuk &&
                                                    \Carbon\Carbon::parse($absen->jam_masuk)->format('Y-m-d') === $formattedTanggal;
                                            });

                                            // Menentukan ikon shift
                                            $shiftIcons = [
                                                'pagi' => '🌅',
                                                'siang' => '🌞',
                                                'malam' => '🌙',
                                                'malam-cs' => '🌙',
                                                'pagi-cs' => '🌅',
                                                'malam-satpam' => '🌙',
                                                'pagi-satpam' => '🌅',
                                                'nonshift' => '🌅',
                                                'nonshift-puasa' => '🌅',
                                                'libur' => '❌',
                                            ];
                                            $s = $shift->last();

                                            // Izin / sakit pada tanggal ini
                                            $izinHariIni = $izins->first(function ($izin) use ($user, $tanggal) {
                                                return $izin->user_id == $user->id && $izin->mencakupTanggal($tanggal);
                                            });
                                        @endphp

                                        <div class="relative">
                                            <div
                                                class="px-1 pt-3  min-w-[110px] max-w-[110px] text-center font-semibold border rounded-md 
                                                    {{ $tanggal->isToday() ? 'bg-blue-300 ' : 'bg-gray-200 text-gray-800' }} cursor-pointer">
                                                {{-- <small class="absolute top-0 left-0 text-[8px] ms-5 font-bold text-center px-1">
                                                    {{ $user->name }} <br>
                                                    {{ $formattedTanggal2 }}
                                                </small> --}}

                                                @if ($s)
                                                        <div 
                                                            class="relative w-full p-2 mb-1 text-[8px] bg-white border border-gray-200 rounded-xl text-start">
                                                        
                                                            
                                                            <p class="w-full mb-1 text-[8px] text-center border-b">
                                                                {{ $s->status_shift  }} <br/> 
                                                                {{ $formattedTanggal2 }}
                                                            
                                                            </p>
                                                            <p class="mb-2 text-[8px]">
                                                                <span class="p-[2px] print-color bg-blue-300 rounded-full">
                                                                    {{ $s->jam_masuk->format('H:i') }} </span>
                                                                -
                                                                <span
                                                                    class="p-[2px] print-color @if ($s->jam_pulang) bg-blue-300 @else bg-red-300 @endif rounded-full">
                                                                    {{ $s->jam_pulang ? $s->jam_pulang->format('H:i') : 'Belum' }}
                                                                </span>


                                                            </p>
                                                            <p>
                                                                @php
                                                                    $text = $s->telat ?? '';

                                                                    // Ambil angka dari teks
                                                                    preg_match('/(\d+)\s*jam/', $text, $jam);
                                                                    preg_match('/(\d+)\s*menit/', $text, $menit);

                                                                    // Konversi ke format TIME
                                                                    $jam = isset($jam[1]) ? (int) $jam[1] : 0;
                                                                    $menit = isset($menit[1]) ? (int) $menit[1] : 0;

                                                                    $telat = sprintf('%02d:%02d', $jam, $menit);

                                                                    $text = $s->pulang_awal ?? '';

                                                                    // Ambil angka dari teks
                                                                    preg_match('/(\d+)\s*jam/', $text, $jam);
                                                                    preg_match('/(\d+)\s*menit/', $text, $menit);

                                                                    // Konversi ke format TIME
                                                                    $jam = isset($jam[1]) ? (int) $jam[1] : 0;
                                                                    $menit = isset($menit[1]) ? (int) $menit[1] : 0;

                                                                    $awal = sprintf('%02d:%02d', $jam, $menit);

                                                                @endphp
                                                                @if($telat != '00:00')
                                                                 <span class="p-[2px] print-color bg-yellow-300 text-[8px] rounded-full">
                                                                    {{ $telat }} </span>
                                                                @endif
                                                                @if($awal != '00:00')
                                                                <span class="p-[2px] print-color bg-yellow-300 text-[8px] rounded-full">
                                                                    {{ $awal }} </span>
                                                                @endif
                                                            </p>
                                                        </div>
                                                @elseif ($izinHariIni)
                                                    <div class="relative p-1 text-[8px] bg-purple-200 print-color rounded-xl">
                                                        <p class="font-semibold">{{ $formattedTanggal2 }}</p>
                                                        <p class="mt-1 font-bold text-purple-800">
                                                            {{ $izinHariIni->labelJenis() }}</p>

                                                        @if ($izinHariIni->keterangan)
                                                            <p class="mt-1 leading-tight">{{ $izinHariIni->keterangan }}</p>
                                                        @endif

                                                        <a href="/storage/{{ $izinHariIni->foto }}" target="_blank" rel="noopener">
                                                            <img src="/storage/{{ $izinHariIni->foto }}" alt="Bukti izin"
                                                                class="mx-auto mt-1 h-10 w-10 rounded object-cover border border-purple-400">
                                                        </a>

                                                    </div>
                                                @else
                                                    <div class="p-5 text-[8px] bg-red-200 print-color rounded-xl">
                                                        {{ $formattedTanggal2 }} <br>
                                                        Libur
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach


                    </div>


                </div>
            </div>
             <div class="flex justify-end">

                                    <div class="w-[400px] mt-6 text-center">
                                        <input value="@php Carbon\Carbon::setLocale('id'); echo "Garut, " . Carbon\Carbon::now()->translatedFormat('d F Y');@endphp" type="text" id="tanggalTtd" class="w-full font-bold text-center border-none outline-none focus:outline-none ring-none">
                                        <p class="font-semibold">Mengetahui,</p>

                                        {{-- Pilih pejabat penanda tangan --}}
                                        <select id="pejabatSelect" onchange="updatePejabat(this.value)"
                                            class="only-screen w-full appearance-none border-none bg-transparent p-1 text-center text-sm outline-none">
                                            <option value="rahmat" selected>Rahmat Budiana, S.Kep., Ners, MSi</option>
                                            <option value="hadi">Hadi Hadiansyah, Amk</option>
                                            <option value="joses">dr. Joses Terabunan Alvela</option>
                                        </select>

                                        <input value="Kepala Seksi Penunjang Medis dan Farmasi" type="text" id="jabatanTtd" class="mt-2 mb-[100px] border-none w-full outline-none focus:outline-none ring-none text-center">
                                        <input value="Rahmat Budiana, S.Kep., Ners, MSi" type="text" id="namaTtd" class="w-full mt-6 font-bold text-center border-none outline-none focus:outline-none ring-none">
                                        <input value="NIP: 198204092005011004" type="text" id="nipTtd" class="w-full -mt-4 text-sm text-center border-none outline-none focus:outline-none ring-none">
                                       

                                    </div>
                                </div>

 <button
                                        class="w-full px-6 py-3 text-sm font-medium tracking-wide text-white capitalize transition-colors duration-300 transform bg-blue-500 rounded-lg hover:bg-blue-400 focus:outline-none focus:ring focus:ring-blue-300 focus:ring-opacity-50"
                                        id="printButton" onclick="hideAndPrint()">Print</button>

                                    <script>
                                        // Data pejabat penanda tangan (dipanggil lewat onchange pada #pejabatSelect)
                                        (function() {
                                            const pejabatData = {
                                                rahmat: {
                                                    jabatan: 'Kepala Seksi Penunjang Medis dan Farmasi',
                                                    nama: 'Rahmat Budiana, S.Kep., Ners, MSi',
                                                    nip: 'NIP: 198204092005011004'
                                                },
                                                hadi: {
                                                    jabatan: 'Kasubbag Tata Usaha',
                                                    nama: 'Hadi Hadiansyah, Amk',
                                                    nip: 'NIP: 198104272008011004'
                                                },
                                                joses: {
                                                    jabatan: 'Kepala Seksi Pelayanan Medik Dan Keperawatan Serta Kebidanan',
                                                    nama: 'dr. Joses Terabunan Alvela',
                                                    nip: 'NIP: 198812202022031002'
                                                }
                                            };

                                            window.updatePejabat = function(key) {
                                                const data = pejabatData[key];

                                                if (!data) {
                                                    return;
                                                }

                                                const jabatan = document.getElementById('jabatanTtd');
                                                const nama = document.getElementById('namaTtd');
                                                const nip = document.getElementById('nipTtd');

                                                if (jabatan) jabatan.value = data.jabatan;
                                                if (nama) nama.value = data.nama;
                                                if (nip) nip.value = data.nip;
                                            };
                                        })();

                                        function hideAndPrint() {
                                            const tombol = document.getElementById('printButton');
                                            const filter = document.getElementById('printNone');

                                            if (tombol) tombol.style.display = 'none';
                                            if (filter) filter.style.display = 'none';

                                            window.print();

                                            setTimeout(function() {
                                                if (tombol) tombol.style.display = 'block';
                                                // filter disembunyikan saat print, kembalikan lagi
                                                if (filter) filter.style.display = 'flex';
                                            }, 1000);
                                        }
                                    </script>

        </div>

    </body>
    </html>
    @endvolt
