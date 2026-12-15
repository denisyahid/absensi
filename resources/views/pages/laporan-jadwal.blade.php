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

    // Eager load absensi supaya tidak query per pegawai
    $userList = $users->with('allabsen')->get();

    $bulanAktif = (int) ($this->month ?: now()->month);
    $tahunAktif = (int) ($this->year ?: now()->year);

    // Jumlah hari mengikuti bulan yang dipilih (bukan selalu 31)
    $days = range(1, Carbon\Carbon::create($tahunAktif, $bulanAktif, 1)->daysInMonth);

    // Guard: halaman tetap jalan walau migration izins belum dijalankan
    $izins = \Illuminate\Support\Facades\Schema::hasTable('izins')
        ? App\Models\Izin::orderBy('tanggal')->get()
        : collect();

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
        'midle-cs' => '🌅',
        'sore-secwan' => '🌙',
        'pagi-secwan' => '🌅',
        'ambulance' => '🚑',
    ];

    // "1 jam 5 menit" -> "01:05" (null bila tidak ada)
    $keJamMenit = function ($teks) {
        preg_match('/(\d+)\s*jam/', (string) $teks, $jam);
        preg_match('/(\d+)\s*menit/', (string) $teks, $menit);

        $total = ((int) ($jam[1] ?? 0)) * 60 + ((int) ($menit[1] ?? 0));

        return $total > 0 ? sprintf('%02d:%02d', intdiv($total, 60), $total % 60) : null;
    };

    // Kelompokkan absensi per pegawai & tanggal sekali saja (hemat proses)
    $absenPerTanggal = [];

    foreach ($userList as $user) {
        foreach ($user->allabsen as $absen) {
            if (! $absen->jam_masuk) {
                continue;
            }

            $absenPerTanggal[$user->id][Carbon\Carbon::parse($absen->jam_masuk)->format('Y-m-d')] = $absen;
        }
    }

    // Data harian ringkas untuk tampilan HP
    $harian = [];
    $totalMasukBulan = 0;
    $totalIzinBulan = 0;

    foreach ($userList as $user) {
        $baris = [];

        foreach ($days as $day) {
            $tanggal = Carbon\Carbon::create($tahunAktif, $bulanAktif, $day);

            $s = $absenPerTanggal[$user->id][$tanggal->format('Y-m-d')] ?? null;

            $izinHariIni = $izins->first(function ($izin) use ($user, $tanggal) {
                return $izin->user_id == $user->id && $izin->mencakupTanggal($tanggal);
            });

            if ($s) {
                $totalMasukBulan++;
            } elseif ($izinHariIni) {
                $totalIzinBulan++;
            }

            $baris[] = [
                'hari' => $tanggal->translatedFormat('D'),
                'tanggal' => $day,
                'isToday' => $tanggal->isToday(),
                'shift' => $s ? $s->status_shift : null,
                'labelShift' => $s
                    ? str_replace('Cs', 'CS', ucwords(str_replace('-', ' ', (string) $s->status_shift)))
                    : null,
                'ikon' => $s ? ($shiftIcons[$s->status_shift] ?? '🕒') : null,
                'masuk' => $s && $s->jam_masuk ? $s->jam_masuk->format('H:i') : null,
                'pulang' => $s && $s->jam_pulang ? $s->jam_pulang->format('H:i') : null,
                'telat' => $s ? $keJamMenit($s->telat) : null,
                'awal' => $s ? $keJamMenit($s->pulang_awal) : null,
                'izin' => $izinHariIni ? $izinHariIni->labelJenis() : null,
                'izinKeterangan' => $izinHariIni ? $izinHariIni->keterangan : null,
                'izinFoto' => $izinHariIni ? $izinHariIni->foto : null,
            ];
        }

        $harian[$user->id] = $baris;
    }

    return [
        'users' => $userList,
        'days' => $days,
        'izins' => $izins,
        'harian' => $harian,
        'totalMasukBulan' => $totalMasukBulan,
        'totalIzinBulan' => $totalIzinBulan,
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

        {{-- ====== Tampilan Laporan Jadwal versi HP ====== --}}
        <style>
            /* Desktop & cetak: dokumen resmi. HP: daftar kartu. */
            .mobile-ui {
                display: none;
            }

            @media screen and (max-width: 639px) {
                .mobile-ui {
                    display: block;
                }

                .print-doc {
                    display: none !important;
                }
            }

            @media print {
                .mobile-ui {
                    display: none !important;
                }

                .print-doc {
                    display: block !important;
                }
            }

            .mobile-ui {
                min-height: 100vh;
                background: #eef2f7;
                padding-bottom: calc(84px + env(safe-area-inset-bottom));
                -webkit-tap-highlight-color: transparent;
            }

            .lp-top {
                position: sticky;
                top: 0;
                z-index: 30;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                padding: 12px 16px;
                background: #ffffff;
                border-bottom: 1px solid #e5e7eb;
            }

            .lp-brand {
                margin: 0;
                font-size: 10px;
                font-weight: 700;
                letter-spacing: .12em;
                text-transform: uppercase;
                color: #94a3b8;
            }

            .lp-title {
                margin: 2px 0 0;
                font-size: 17px;
                font-weight: 800;
                line-height: 1.2;
                color: #0f172a;
            }

            .lp-back {
                display: flex;
                align-items: center;
                justify-content: center;
                flex: none;
                width: 38px;
                height: 38px;
                border-radius: 12px;
                background: #f1f5f9;
                color: #334155;
                text-decoration: none;
            }

            .lp-wrap {
                display: flex;
                flex-direction: column;
                gap: 12px;
                padding: 14px 14px 0;
            }

            .lp-card {
                background: #ffffff;
                border: 1px solid #e6ebf2;
                border-radius: 16px;
                box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
            }

            .lp-filter {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 10px;
                padding: 12px;
            }

            .lp-field {
                display: flex;
                flex-direction: column;
                gap: 4px;
                min-width: 0;
            }

            .lp-field.lp-full {
                grid-column: 1 / -1;
            }

            .lp-field label {
                font-size: 10px;
                font-weight: 700;
                letter-spacing: .06em;
                text-transform: uppercase;
                color: #64748b;
            }

            .lp-field select {
                width: 100%;
                padding: 9px 10px;
                font-size: 13px;
                font-weight: 600;
                color: #0f172a;
                background: #f8fafc;
                border: 1px solid #d7dfe9;
                border-radius: 10px;
            }

            .lp-field input {
                width: 100%;
                padding: 9px 10px;
                font-size: 13px;
                font-weight: 600;
                color: #0f172a;
                background: #f8fafc;
                border: 1px solid #d7dfe9;
                border-radius: 10px;
            }

            .lp-field select:focus,
            .lp-field input:focus {
                outline: none;
                border-color: #93c5fd;
                box-shadow: 0 0 0 3px rgba(37, 99, 235, .12);
            }

            .lp-field input::placeholder {
                font-weight: 500;
                color: #94a3b8;
            }

            .lp-stats {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 8px;
            }

            .lp-stat {
                padding: 10px;
                border-radius: 14px;
                border: 1px solid transparent;
            }

            .lp-stat span {
                display: block;
                font-size: 9px;
                font-weight: 700;
                letter-spacing: .06em;
                text-transform: uppercase;
                opacity: .85;
            }

            .lp-stat strong {
                display: block;
                margin-top: 2px;
                font-size: 17px;
                font-weight: 800;
                line-height: 1.1;
            }

            .lp-stat-blue {
                color: #1d4ed8;
                background: #eff6ff;
                border-color: #bfdbfe;
            }

            .lp-stat-green {
                color: #047857;
                background: #ecfdf5;
                border-color: #a7f3d0;
            }

            .lp-stat-purple {
                color: #6d28d9;
                background: #f5f3ff;
                border-color: #ddd6fe;
            }

            .lp-user {
                overflow: hidden;
                background: #ffffff;
                border: 1px solid #e6ebf2;
                border-radius: 18px;
                box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
            }

            .lp-user > summary {
                display: flex;
                align-items: center;
                gap: 12px;
                padding: 12px;
                list-style: none;
                cursor: pointer;
            }

            .lp-user > summary::-webkit-details-marker {
                display: none;
            }

            .lp-avatar,
            .lp-avatar-initial {
                flex: none;
                width: 44px;
                height: 44px;
                border-radius: 14px;
            }

            .lp-avatar {
                object-fit: cover;
            }

            .lp-avatar-initial {
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 14px;
                font-weight: 700;
                color: #ffffff;
                background: #2563eb;
            }

            .lp-user-meta {
                flex: 1;
                min-width: 0;
            }

            .lp-user-name {
                margin: 0;
                font-size: 14px;
                font-weight: 700;
                color: #0f172a;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .lp-user-jabatan {
                margin: 1px 0 0;
                font-size: 11px;
                font-weight: 600;
                color: #64748b;
                text-transform: capitalize;
            }

            .lp-count {
                flex: none;
                padding: 4px 9px;
                font-size: 11px;
                font-weight: 700;
                color: #047857;
                background: #ecfdf5;
                border: 1px solid #a7f3d0;
                border-radius: 999px;
            }

            .lp-chevron {
                flex: none;
                color: #94a3b8;
                transition: transform .2s ease;
            }

            .lp-user[open] > summary .lp-chevron {
                transform: rotate(180deg);
            }

            .lp-user-body {
                display: flex;
                flex-direction: column;
                gap: 12px;
                padding: 12px;
                border-top: 1px solid #eef2f7;
            }

            .lp-daylist {
                display: flex;
                flex-direction: column;
            }

            .lp-day {
                display: flex;
                align-items: flex-start;
                gap: 10px;
                padding: 9px 0;
                border-bottom: 1px dashed #eef2f7;
            }

            .lp-day:last-child {
                border-bottom: 0;
                padding-bottom: 0;
            }

            .lp-day-date {
                flex: none;
                width: 44px;
                padding: 4px 0;
                text-align: center;
                background: #f8fafc;
                border: 1px solid #e6ebf2;
                border-radius: 10px;
            }

            .lp-day-today .lp-day-date {
                background: #eff6ff;
                border-color: #bfdbfe;
            }

            .lp-day-dow {
                display: block;
                font-size: 9px;
                font-weight: 700;
                letter-spacing: .06em;
                text-transform: uppercase;
                color: #94a3b8;
            }

            .lp-day-today .lp-day-dow {
                color: #2563eb;
            }

            .lp-day-num {
                display: block;
                font-size: 14px;
                font-weight: 800;
                line-height: 1.15;
                color: #0f172a;
            }

            .lp-day-today .lp-day-num {
                color: #1d4ed8;
            }

            .lp-day-main {
                flex: 1;
                min-width: 0;
            }

            .lp-day-title {
                display: flex;
                align-items: center;
                gap: 6px;
                margin: 0;
                font-size: 12px;
                font-weight: 700;
                color: #0f172a;
            }

            .lp-day-title-izin {
                color: #7e22ce;
            }

            .lp-emoji {
                font-size: 12px;
                line-height: 1;
            }

            .lp-day-time {
                display: flex;
                align-items: center;
                gap: 4px;
                margin: 2px 0 0;
                font-size: 11px;
                font-weight: 600;
                color: #475569;
                font-variant-numeric: tabular-nums;
            }

            .lp-arrow {
                color: #cbd5e1;
            }

            .lp-missing {
                color: #e11d48;
            }

            .lp-day-note {
                margin: 2px 0 0;
                font-size: 10px;
                line-height: 1.35;
                color: #64748b;
            }

            .lp-day-right {
                display: flex;
                flex-direction: column;
                align-items: flex-end;
                gap: 4px;
                flex: none;
            }

            .lp-chip {
                padding: 2px 7px;
                font-size: 9px;
                font-weight: 700;
                white-space: nowrap;
                border: 1px solid transparent;
                border-radius: 999px;
            }

            .lp-chip-amber {
                color: #b45309;
                background: #fffbeb;
                border-color: #fde68a;
            }

            .lp-chip-rose {
                color: #be123c;
                background: #fff1f2;
                border-color: #fecdd3;
            }

            .lp-chip-purple {
                color: #7e22ce;
                background: #faf5ff;
                border-color: #e9d5ff;
                cursor: pointer;
            }

            .lp-link-izin {
                display: block;
                padding: 8px;
                font-size: 11px;
                font-weight: 700;
                text-align: center;
                color: #7e22ce;
                text-decoration: none;
                background: #faf5ff;
                border: 1px solid #e9d5ff;
                border-radius: 12px;
            }

            .lp-none {
                margin: 0;
                padding: 14px;
                font-size: 12px;
                text-align: center;
                color: #94a3b8;
            }

            .lp-bottom {
                position: fixed;
                right: 0;
                bottom: 0;
                left: 0;
                z-index: 40;
                display: flex;
                gap: 8px;
                padding: 10px 14px calc(10px + env(safe-area-inset-bottom));
                background: rgba(255, 255, 255, .97);
                border-top: 1px solid #e5e7eb;
            }

            .lp-btn {
                display: flex;
                flex: 1;
                align-items: center;
                justify-content: center;
                height: 44px;
                font-size: 13px;
                font-weight: 700;
                text-align: center;
                text-decoration: none;
                border-radius: 12px;
            }

            .lp-btn-ghost {
                color: #334155;
                background: #f1f5f9;
                border: 1px solid #e2e8f0;
            }

            .lp-btn-print {
                color: #ffffff;
                background: #2563eb;
                border: 1px solid #2563eb;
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

            {{-- ================= TAMPILAN HP ================= --}}
            <div class="mobile-ui">
                <div class="lp-top">
                    <div>
                        <p class="lp-brand">Laporan Jadwal</p>
                        <h1 class="lp-title">
                            {{ \Carbon\Carbon::create($year, $month, 1)->translatedFormat('F') }} {{ $year }}
                        </h1>
                    </div>
                    {{-- Tombol kembali: manajemen tidak punya dashboard, arahkan ke daftar user --}}
                    @php
                        $kembaliKe = auth()->user()->jabatan == 'manajemen' ? route('users') : route('dashboard');
                    @endphp
                    <a href="{{ $kembaliKe }}" class="lp-back" aria-label="Kembali">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 12H5" />
                            <path d="M12 19l-7-7 7-7" />
                        </svg>
                    </a>
                </div>

                <div class="lp-wrap">
                    {{-- Filter bulan / tahun / jabatan --}}
                    <div class="lp-card lp-filter">
                        @if (auth()->user()->jabatan == 'manajemen')
                            <div class="lp-field lp-full">
                                <label for="lpCari">Cari pegawai</label>
                                <input id="lpCari" type="search" value="{{ $search }}"
                                    placeholder="Nama, email, atau jabatan"
                                    onchange="applyParam('search', this.value)">
                            </div>
                        @endif

                        <div class="lp-field">
                            <label for="lpBulan">Bulan</label>
                            <select id="lpBulan" onchange="applyParam('month', this.value)">
                                @foreach (range(1, 12) as $bulanOpsi)
                                    <option value="{{ $bulanOpsi }}"
                                        {{ (int) $month === (int) $bulanOpsi ? 'selected' : '' }}>
                                        {{ \Carbon\Carbon::create($year, $bulanOpsi, 1)->translatedFormat('F') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="lp-field">
                            <label for="lpTahun">Tahun</label>
                            <select id="lpTahun" onchange="applyParam('year', this.value)">
                                @foreach (range(now()->year - 3, now()->year + 2) as $tahunOpsi)
                                    <option value="{{ $tahunOpsi }}"
                                        {{ (int) $year === (int) $tahunOpsi ? 'selected' : '' }}>
                                        {{ $tahunOpsi }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        @if (auth()->user()->jabatan == 'manajemen')
                            <div class="lp-field lp-full">
                                <label for="lpJabatan">Jabatan</label>
                                <select id="lpJabatan" onchange="applyParam('filter', this.value)">
                                    @foreach ([
                                        '' => 'Semua jabatan',
                                        'ranap' => 'Ranap',
                                        'igd' => 'IGD',
                                        'lab' => 'Lab',
                                        'radiologi' => 'Radiologi',
                                        'cssd' => 'CSSD',
                                        'ambulan' => 'Supir Ambulan',
                                        'laundry' => 'Laundry',
                                        'satpam' => 'Satpam',
                                        'cs' => 'Cleaning Service',
                                        'manajemen' => 'Manajemen',
                                    ] as $nilaiFilter => $teksFilter)
                                        <option value="{{ $nilaiFilter }}"
                                            {{ (string) ($filter ?: request('filter')) === (string) $nilaiFilter ? 'selected' : '' }}>
                                            {{ $teksFilter }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>

                    {{-- Ringkasan bulan terpilih --}}
                    <div class="lp-stats">
                        <div class="lp-stat lp-stat-blue">
                            <span>Pegawai</span>
                            <strong>{{ $users->count() }}</strong>
                        </div>
                        <div class="lp-stat lp-stat-green">
                            <span>Hari masuk</span>
                            <strong>{{ $totalMasukBulan }}</strong>
                        </div>
                        <div class="lp-stat lp-stat-purple">
                            <span>Hari izin</span>
                            <strong>{{ $totalIzinBulan }}</strong>
                        </div>
                    </div>

                    {{-- Daftar pegawai (buka/tutup) --}}
                    @forelse ($users as $user)
                        @php
                            $barisUser = $harian[$user->id] ?? [];
                            $barisAda = collect($barisUser)->filter(fn ($h) => $h['shift'] || $h['izin'])->values();
                            $jumlahMasuk = collect($barisUser)->whereNotNull('shift')->count();
                        @endphp

                        <details class="lp-user" {{ $loop->first ? 'open' : '' }}>
                            <summary>
                                @if ($user->foto)
                                    <img class="lp-avatar" src="/storage/{{ $user->foto }}"
                                        alt="Foto {{ $user->name }}">
                                @else
                                    <span class="lp-avatar-initial">{{ $user->inisialNama() }}</span>
                                @endif

                                <div class="lp-user-meta">
                                    <p class="lp-user-name">{{ $user->name }}</p>
                                    <p class="lp-user-jabatan">{{ $user->jabatan ?: '-' }}</p>
                                </div>

                                <span class="lp-count">{{ $jumlahMasuk }} hari</span>

                                <svg class="lp-chevron" viewBox="0 0 24 24" width="18" height="18" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <path d="M6 9l6 6 6-6" />
                                </svg>
                            </summary>

                            <div class="lp-user-body">
                                <x-rekap-absensi :user="$user" :absens="$user->allabsen" :izins="$izins"
                                    :month="$month" :year="$year" />

                                @if ($barisAda->isEmpty())
                                    <p class="lp-none">Belum ada absensi pada bulan ini.</p>
                                @else
                                    <div class="lp-daylist">
                                        @foreach ($barisAda as $h)
                                            <div class="lp-day {{ $h['isToday'] ? 'lp-day-today' : '' }}">
                                                <div class="lp-day-date">
                                                    <span class="lp-day-dow">{{ $h['hari'] }}</span>
                                                    <span class="lp-day-num">{{ $h['tanggal'] }}</span>
                                                </div>

                                                <div class="lp-day-main">
                                                    @if ($h['shift'])
                                                        <p class="lp-day-title">
                                                            {{ $h['labelShift'] }}
                                                            <span class="lp-emoji">{{ $h['ikon'] }}</span>
                                                        </p>
                                                        <p class="lp-day-time">
                                                            {{ $h['masuk'] }}
                                                            <span class="lp-arrow">&rarr;</span>
                                                            <span
                                                                class="{{ $h['pulang'] ? '' : 'lp-missing' }}">{{ $h['pulang'] ?: 'belum pulang' }}</span>
                                                        </p>
                                                    @else
                                                        <p class="lp-day-title lp-day-title-izin">{{ $h['izin'] }}</p>
                                                        @if ($h['izinKeterangan'])
                                                            <p class="lp-day-note">
                                                                {{ \Illuminate\Support\Str::limit($h['izinKeterangan'], 70) }}
                                                            </p>
                                                        @endif
                                                    @endif
                                                </div>

                                                <div class="lp-day-right">
                                                    @if ($h['telat'])
                                                        <span class="lp-chip lp-chip-amber">Telat {{ $h['telat'] }}</span>
                                                    @endif
                                                    @if ($h['awal'])
                                                        <span class="lp-chip lp-chip-rose">Awal {{ $h['awal'] }}</span>
                                                    @endif
                                                    @if (! $h['shift'] && $h['izinFoto'])
                                                        <button type="button" class="lp-chip lp-chip-purple"
                                                            data-bukti="/storage/{{ $h['izinFoto'] }}">Bukti</button>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                @if (auth()->user()->jabatan == 'manajemen' || auth()->id() == $user->id)
                                    <a class="lp-link-izin"
                                        href="{{ route('izin.index', ['bulan' => $month, 'tahun' => $year, 'search' => $user->name]) }}">
                                        Lihat / Tambah Izin
                                    </a>
                                @endif
                            </div>
                        </details>
                    @empty
                        <div class="lp-card">
                            <p class="lp-none">Belum ada data pegawai pada filter ini.</p>
                        </div>
                    @endforelse
                </div>

                <div class="lp-bottom">
                    <a class="lp-btn lp-btn-ghost"
                        href="{{ route('izin.index', ['bulan' => $month, 'tahun' => $year]) }}">Izin / Sakit</a>
                    <button type="button" class="lp-btn lp-btn-print" onclick="window.print()">
                        Cetak Laporan
                    </button>
                </div>
            </div>

            <div class="print-doc">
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
            </div>{{-- /print-doc --}}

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
