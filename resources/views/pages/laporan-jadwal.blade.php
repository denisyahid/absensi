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
                <div id="printNone" class="flex flex-wrap items-end justify-between w-full gap-3 py-5">
                    <div class="flex flex-wrap items-end gap-2">
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-500">Bulan</label>
                            <select onchange="applyParam('month', this.value)"
                                class="px-3 py-2 mt-1 text-xs border border-gray-300 rounded-lg dark:bg-gray-800 dark:text-gray-200 dark:border-gray-700">
                                @foreach (range(1, 12) as $bulanOpsi)
                                    <option value="{{ $bulanOpsi }}" {{ (int) $month === (int) $bulanOpsi ? 'selected' : '' }}>
                                        {{ \Carbon\Carbon::create($year, $bulanOpsi, 1)->translatedFormat('F') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-gray-500">Tahun</label>
                            <select onchange="applyParam('year', this.value)"
                                class="px-3 py-2 mt-1 text-xs border border-gray-300 rounded-lg dark:bg-gray-800 dark:text-gray-200 dark:border-gray-700">
                                @foreach (range(now()->year - 3, now()->year + 2) as $tahunOpsi)
                                    <option value="{{ $tahunOpsi }}" {{ (int) $year === (int) $tahunOpsi ? 'selected' : '' }}>
                                        {{ $tahunOpsi }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        @if (auth()->user()->jabatan == 'manajemen')
                            <div>
                                <label class="block text-[11px] font-semibold text-gray-500">Jabatan</label>
                                <select id="filter" onchange="applyParam('filter', this.value)"
                                    class="px-3 py-2 mt-1 text-xs border border-gray-300 rounded-lg dark:bg-gray-800 dark:text-gray-200 dark:border-gray-700">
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
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('dashboard') }}"
                            class="px-3 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
                            &larr; Dashboard
                        </a>
                        <a href="{{ route('izin.index', ['bulan' => $month, 'tahun' => $year]) }}"
                            class="px-3 py-2 text-xs font-semibold text-white bg-purple-600 rounded-lg hover:bg-purple-700">
                            Izin / Sakit
                        </a>
                    </div>
                </div>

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
                                        @if ($user->foto)
                                            <img class="object-cover w-10 h-10 rounded-full ring-1 ring-gray-200"
                                                src="/storage/{{ $user->foto }}" alt="{{ $user->name }}">
                                        @else
                                            <span
                                                class="flex items-center justify-center flex-none w-10 h-10 text-xs font-semibold text-white rounded-full"
                                                style="background-color:#2563eb">
                                                {{ $user->inisialNama() }}
                                            </span>
                                        @endif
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
                                        <a href="{{ route('izin.index', ['bulan' => $month, 'tahun' => $year, 'search' => $user->name]) }}"
                                            class="only-screen block mt-2 w-full rounded-lg border border-purple-300 bg-purple-50 px-2 py-1 text-center text-[10px] font-semibold text-purple-700 hover:bg-purple-100">
                                            Lihat / Tambah Izin
                                        </a>
                                    @endif
                                </div>
                                @php
                                    $no = 0;
                                @endphp
                                <div class="grid grid-cols-7 gap-1.5">
                                    @foreach ($days as $day)
                                        @php

                                            $no++;
                                            $tanggal = \Carbon\Carbon::create($year, $month, $day);
                                            $hari = $tanggal->dayOfWeek;
                                            $formattedTanggal = $tanggal->format('Y-m-d');
                                            $formattedTanggal2 = $tanggal->translatedFormat('l') . ' ' . $tanggal->format('d');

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

                                            // Label shift dirapikan: 'nonshift' -> 'Nonshift', 'malam-cs' -> 'Malam CS'
                                            $labelShift = $s
                                                ? str_replace('Cs', 'CS', ucwords(str_replace('-', ' ', (string) $s->status_shift)))
                                                : '';

                                            // Izin / sakit pada tanggal ini
                                            $izinHariIni = $izins->first(function ($izin) use ($user, $tanggal) {
                                                return $izin->user_id == $user->id && $izin->mencakupTanggal($tanggal);
                                            });
                                        @endphp

                                        <div class="relative">
                                            @php
                                                // Warna latar sel: hijau muda untuk yang masuk,
                                                // ungu muda untuk izin/sakit, putih bila tidak ada data.
                                                $kelasSel = $s
                                                    ? 'border-emerald-200 bg-emerald-100'
                                                    : ($izinHariIni
                                                        ? 'border-purple-200 bg-purple-100'
                                                        : 'border-gray-200 bg-white');
                                                $kelasHariIni = $tanggal->isToday() ? 'ring-2 ring-blue-400' : '';
                                            @endphp

                                            <div
                                                class="print-color min-w-[110px] max-w-[110px] rounded-xl border px-1.5 py-1.5 text-start shadow-sm {{ $kelasSel }} {{ $kelasHariIni }}">

                                                {{-- Tanggal --}}
                                                <p class="text-[9px] font-semibold tracking-wide {{ $tanggal->isToday() ? 'text-blue-700' : 'text-gray-400' }}">
                                                    {{ $formattedTanggal2 }}
                                                </p>

                                                @if ($s)
                                                    {{-- Nama shift + ikon --}}
                                                    <div class="mt-1 flex items-center justify-between gap-1">
                                                        <span class="text-[9px] font-semibold text-gray-900">{{ $labelShift }}</span>
                                                        <span class="text-[9px] leading-none">{{ $shiftIcons[$s->status_shift] ?? '' }}</span>
                                                    </div>

                                                    {{-- Jam masuk - pulang --}}
                                                    <p class="mt-0.5 text-[9px] font-medium text-gray-700" style="font-variant-numeric: tabular-nums">
                                                        {{ $s->jam_masuk->format('H:i') }}<span class="mx-0.5 text-gray-300">-</span><span class="{{ $s->jam_pulang ? '' : 'text-rose-500' }}">{{ $s->jam_pulang ? $s->jam_pulang->format('H:i') : 'belum' }}</span>
                                                    </p>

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

                                                    @if ($telat !== '00:00' || $awal !== '00:00')
                                                        <div class="mt-1 space-y-0.5 border-t border-gray-100 pt-1">
                                                            @if ($telat !== '00:00')
                                                                <p class="flex items-center justify-between text-[8px] leading-none text-amber-600">
                                                                    <span>Telat</span>
                                                                    <span class="font-semibold" style="font-variant-numeric: tabular-nums">{{ $telat }}</span>
                                                                </p>
                                                            @endif
                                                            @if ($awal !== '00:00')
                                                                <p class="flex items-center justify-between text-[8px] leading-none text-rose-500">
                                                                    <span>Plg awal</span>
                                                                    <span class="font-semibold" style="font-variant-numeric: tabular-nums">{{ $awal }}</span>
                                                                </p>
                                                            @endif
                                                        </div>
                                                    @endif
                                                @elseif ($izinHariIni)
                                                    {{-- Izin / sakit: tanggal + keterangan, klik untuk lihat bukti --}}
                                                    <button type="button" data-bukti="/storage/{{ $izinHariIni->foto }}"
                                                        class="mt-1 block w-full text-start">
                                                        <span class="block text-[9px] font-semibold text-purple-700">{{ $izinHariIni->labelJenis() }}</span>
                                                        @if ($izinHariIni->keterangan)
                                                            <span class="mt-0.5 block max-h-[2.4em] overflow-hidden text-[8px] leading-tight text-gray-600">{{ $izinHariIni->keterangan }}</span>
                                                        @endif
                                                        <span class="only-screen mt-1 block text-[8px] font-medium text-purple-500">Lihat bukti</span>
                                                    </button>
                                                @else
                                                    <p class="mt-2 text-[8px] text-gray-300">-</p>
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

    {{-- Lightbox bukti izin / sakit (klik sel izin untuk membuka) --}}
    <div id="buktiModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4"
        style="background: rgba(0,0,0,.78)" onclick="if (event.target === this) tutupBukti()">
        <div class="relative">
            <img id="buktiImg" src="" alt="Bukti izin"
                class="max-h-[80vh] w-auto rounded-lg bg-white shadow-2xl">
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

        </div>

    </body>
    </html>
    @endvolt
