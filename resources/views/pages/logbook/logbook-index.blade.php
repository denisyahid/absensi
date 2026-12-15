{{-- <x-app-layout> --}}
<?php

use function Laravel\Folio\{middleware};
use function Livewire\Volt\{with, usesPagination, on, layout, state, updated};

layout('components.layouts.app');

with(function () {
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
        'users' => $users->paginate(10),
        'days' => range(1, Carbon\Carbon::create(null, 1)->daysInMonth),
        'absen' => App\Models\Absen::get(),
        'logbook' => App\Models\Logbook::get(),
        // Guard: halaman tetap jalan walau migration izins belum dijalankan
        'izins' => \Illuminate\Support\Facades\Schema::hasTable('izins')
            ? App\Models\Izin::orderBy('tanggal')->get()
            : collect(),
    ];
});

state([
    'today' => Carbon\Carbon::now()->day,
    'month' => now()->month,
    'year' => now()->year,
    'types' => App\Models\UserType::get(),
    'search' => '',
    'filter' => '',
]);

updated(['month' => fn () => session(['month' => $this->month])]);
updated(['year' => fn () => session(['year' => $this->year])]);

$ganti = function ($userid, $day, $status) {
    $masuk = Carbon\Carbon::createFromFormat('d', $day)->format('Y-m-d');
    $pulang = $status === 'Malam' ? Carbon\Carbon::parse($masuk)->addDay()->format('Y-m-d') : $masuk;

    App\Models\Schedule::updateOrCreate(
        [
            'user_id' => $userid,
            'tanggal_masuk' => $masuk,
        ],
        [
            'tanggal_pulang' => $pulang,
            'status' => $status,
            'updated_at' => now(),
        ],
    );
};


?>
<div>
    {{-- Header halaman (judul + tombol Laporan) hanya untuk layar lebar;
         di HP seluruh header disembunyikan agar tidak menutupi konten. --}}
    <div class="hidden mt-16 bg-white shadow sm:block dark:bg-gray-800 only-screen">
        <div class="px-4 py-6 mx-auto max-w-7xl sm:px-6 lg:px-8">
            <div class="flex justify-between w-full">
                <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">
                    Daftar Jadwal Karyawan
                </h2>
                @unless (auth()->user()->jabatan === 'manajemen')
                    {{-- Sengaja tanpa wire:navigate: halaman cetak dimuat penuh agar script-nya ikut jalan --}}
                    <a href="/logbook/pdf" class="p-2 text-xs text-white bg-green-500 rounded">Laporan</a>
                @endunless
            </div>
        </div>
    </div>

    {{-- <div class="w-full text-white bg-blue-500 only-screen">
        <div class="container flex items-center justify-between px-6 py-4 mx-auto">
            <div class="flex">
                <svg viewBox="0 0 40 40" class="w-6 h-6 fill-current">
                    <path
                        d="M20 3.33331C10.8 3.33331 3.33337 10.8 3.33337 20C3.33337 29.2 10.8 36.6666 20 36.6666C29.2 36.6666 36.6667 29.2 36.6667 20C36.6667 10.8 29.2 3.33331 20 3.33331ZM21.6667 28.3333H18.3334V25H21.6667V28.3333ZM21.6667 21.6666H18.3334V11.6666H21.6667V21.6666Z">
                    </path>
                </svg>

                <p class="mx-3">Sedang Tahap Pengembangan .</p>
            </div>

            <button
                class="p-1 transition-colors duration-300 transform rounded-md hover:bg-opacity-25 hover:bg-gray-600 focus:outline-none">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M6 18L18 6M6 6L18 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" />
                </svg>
            </button>
        </div>
    </div> --}}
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

        <div class="p-3 pb-10 only-screen sm:p-6">
            <div class="relative">
                <div class="mb-3 flex w-full gap-2 md:w-64 md:ml-auto">
                    {{-- <input type="text" name="" value=" {{ $year }}" id=""> --}}
                    <select class="w-1/2 text-xs rounded-xl" wire:model.live="year" id="year">
                        <option value="2025">2025</option>
                        <option value="2026">2026</option>
                        <option value="2027">2027</option>
                        <option value="2028">2028</option>
                        <option value="2029">2029</option>
                        <option value="2030">2030</option>
                    </select>
                    <select class="w-1/2 text-xs rounded-xl" wire:model.live="month" id="month">
                        <option value="1">Januari</option>
                        <option value="2">Februari</option>
                        <option value="3">Maret</option>
                        <option value="4">April</option>
                        <option value="5">Mei</option>
                        <option value="6">Juni</option>
                        <option value="7">Juli</option>
                        <option value="8">Agustus</option>
                        <option value="9">September</option>
                        <option value="10">Oktober</option>
                        <option value="11">November</option>
                        <option value="12">Desember</option>
                    </select>
                </div>
                {{-- Tampilan desktop: matriks tanggal x karyawan --}}
                <div class="hidden md:block">
                    <div class="overflow-hidden bg-white border border-gray-200 rounded-xl dark:border-gray-700 dark:bg-gray-800">

                        {{-- Toolbar --}}
                        <div
                            class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 border-b border-gray-100 dark:border-gray-700">
                            <div class="flex flex-wrap items-center gap-3 text-[10px] text-gray-500 dark:text-gray-400">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full" style="background-color:#2563eb"></span> Hari ini
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full" style="background-color:#a855f7"></span> Izin / Sakit
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full" style="background-color:#10b981"></span> Ada logbook
                                </span>
                            </div>

                            <div class="flex items-center gap-1">
                                <button type="button" onclick="left()" title="Geser ke kiri"
                                    class="flex items-center justify-center w-7 h-7 text-[10px] text-gray-500 border border-gray-200 rounded-md hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">&#9664;</button>
                                <button type="button" onclick="right()" title="Geser ke kanan"
                                    class="flex items-center justify-center w-7 h-7 text-[10px] text-gray-500 border border-gray-200 rounded-md hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">&#9654;</button>
                            </div>
                        </div>

                        <div class="overflow-auto scroll-container" style="max-height: 72vh">
                            <div class="min-w-max">

                                {{-- Header tanggal (sticky saat scroll) --}}
                                <div
                                    class="sticky top-0 z-30 flex gap-1.5 px-2 py-2 bg-gray-50 border-b border-gray-100 dark:border-gray-700 dark:bg-gray-900">
                                    <div
                                        class="sticky left-0 z-40 flex items-end min-w-[236px] max-w-[236px] px-2 pb-1 text-[10px] font-medium tracking-wide uppercase bg-gray-50 text-gray-400 dark:bg-gray-900">
                                        Karyawan
                                    </div>

                                    @foreach ($days as $day)
                                        @php
                                            Carbon\Carbon::setLocale('id');
                                            $tanggalHeader = Carbon\Carbon::create($year, $month, $day);
                                            $akhirPekan = in_array($tanggalHeader->dayOfWeek, [0, 6]);
                                        @endphp
                                        <div class="min-w-[104px] max-w-[104px] px-1 py-1 text-center rounded-lg
                                                {{ $tanggalHeader->isToday() ? 'text-white shadow-sm' : 'bg-white dark:bg-gray-800' }}"
                                            @if ($tanggalHeader->isToday()) style="background-color:#2563eb" @endif>
                                            <div
                                                class="text-[9px] font-medium {{ $tanggalHeader->isToday() ? 'text-blue-100' : ($akhirPekan ? 'text-gray-400' : 'text-gray-500') }}">
                                                {{ $tanggalHeader->translatedFormat('l') }}
                                            </div>
                                            <div
                                                class="text-xs font-semibold leading-tight {{ $tanggalHeader->isToday() ? 'text-white' : 'text-gray-700 dark:text-gray-200' }}">
                                                {{ str_pad($day, 2, '0', STR_PAD_LEFT) }}
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                @foreach ($users as $user)
                                    <div
                                        class="flex gap-1.5 px-2 py-1.5 border-b border-gray-50 last:border-0 hover:bg-gray-50/60 dark:border-gray-700/60 dark:hover:bg-gray-700/20">

                                        {{-- Kolom karyawan (sticky di kiri) --}}
                                        <div
                                            class="sticky left-0 z-20 flex items-center gap-2 min-w-[236px] max-w-[236px] px-2 py-1 bg-white dark:bg-gray-800">
                                            @if ($user->foto)
                                                <img src="/storage/{{ $user->foto }}" alt="{{ $user->name }}"
                                                    class="object-cover w-8 h-8 rounded-full ring-1 ring-gray-200 dark:ring-gray-600">
                                            @else
                                                <span
                                                    class="flex items-center justify-center w-8 h-8 text-[11px] font-semibold text-white rounded-full"
                                                    style="background-color:#2563eb">
                                                    {{ $user->inisialNama() }}
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <p class="text-[11px] font-semibold text-gray-800 truncate dark:text-gray-100">
                                                    {{ $user->name }}</p>
                                                <p class="text-[10px] text-gray-400 truncate">{{ $user->jabatan ?: '-' }}</p>
                                            </div>
                                        </div>

                                        @foreach ($days as $day)
                                            @php
                                                $tanggal = Carbon\Carbon::create($year, $month, $day);
                                                $formattedTanggal = $tanggal->format('Y-m-d');

                                                $shift = $user->allabsen->filter(function ($absen) use ($formattedTanggal) {
                                                    return $absen->jam_masuk &&
                                                        Carbon\Carbon::parse($absen->jam_masuk)->format('Y-m-d') === $formattedTanggal;
                                                });

                                                // Izin / sakit pada tanggal ini
                                                $izinHariIni = $izins->first(function ($izin) use ($user, $tanggal) {
                                                    return $izin->user_id == $user->id && $izin->mencakupTanggal($tanggal);
                                                });

                                                // Ikon shift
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
                                            @endphp

                                            <div class="min-w-[104px] max-w-[104px] shrink-0">
                                                @if ($shift->count())
                                                    @foreach ($shift as $s)
                                                        <div
                                                            class="p-1.5 mb-1 text-start bg-white border rounded-lg shadow-sm border-gray-100 dark:border-gray-700 dark:bg-gray-800">

                                                            <div class="flex items-center justify-between gap-1">
                                                                <span
                                                                    class="text-[10px] font-semibold text-gray-800 dark:text-gray-100">
                                                                    {{ str_replace('Cs', 'CS', ucwords(str_replace('-', ' ', $s->status_shift))) }}
                                                                    <span class="ml-0.5">{{ $shiftIcons[$s->status_shift] ?? '' }}</span>
                                                                </span>

                                                                @if ($s->foto_masuk || $s->foto_pulang)
                                                                    <button type="button"
                                                                        onclick="document.getElementById('modal{{ $s->id }}').classList.remove('hidden')"
                                                                        class="shrink-0" title="Lihat foto absensi">
                                                                        <img src="/storage/{{ $s->foto_pulang ?: $s->foto_masuk }}"
                                                                            alt="Foto absensi"
                                                                            class="object-cover w-6 h-6 rounded-full ring-1 ring-gray-200 hover:ring-2 hover:ring-blue-400">
                                                                    </button>
                                                                @endif
                                                            </div>

                                                            {{-- Modal foto masuk & pulang --}}
                                                            <div id="modal{{ $s->id }}"
                                                                onclick="if (event.target === this) this.classList.add('hidden')"
                                                                class="fixed inset-0 z-50 hidden p-4 overflow-y-auto"
                                                                style="background:rgba(0,0,0,.75)">
                                                                <div class="flex items-center justify-center min-h-full">
                                                                    <div class="w-full max-w-2xl p-4 bg-white rounded-xl shadow-2xl">
                                                                        <div class="flex items-center justify-between mb-3">
                                                                            <h2 class="text-sm font-semibold text-gray-800">
                                                                                Foto Absensi — {{ $user->name }}
                                                                            </h2>
                                                                            <button type="button"
                                                                                onclick="document.getElementById('modal{{ $s->id }}').classList.add('hidden')"
                                                                                class="flex items-center justify-center w-7 h-7 text-lg leading-none text-gray-500 rounded-full hover:bg-gray-100">&times;</button>
                                                                        </div>

                                                                        <div class="grid gap-2 sm:grid-cols-2">
                                                                            <figure>
                                                                                <img src="/storage/{{ $s->foto_masuk }}"
                                                                                    alt="Foto masuk"
                                                                                    class="w-full rounded-lg">
                                                                                <figcaption
                                                                                    class="mt-1 text-[10px] text-center text-gray-500">
                                                                                    Masuk {{ $s->jam_masuk->format('H:i') }}
                                                                                </figcaption>
                                                                            </figure>

                                                                            @if ($s->foto_pulang)
                                                                                <figure>
                                                                                    <img src="/storage/{{ $s->foto_pulang }}"
                                                                                        alt="Foto pulang"
                                                                                        class="w-full rounded-lg">
                                                                                    <figcaption
                                                                                        class="mt-1 text-[10px] text-center text-gray-500">
                                                                                        Pulang {{ $s->jam_pulang?->format('H:i') }}
                                                                                    </figcaption>
                                                                                </figure>
                                                                            @endif
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            <p class="mt-1 text-[10px] font-medium text-gray-600 dark:text-gray-300"
                                                                style="font-variant-numeric: tabular-nums">
                                                                {{ $s->jam_masuk->format('H:i') }}
                                                                <span class="text-gray-300">-</span>
                                                                <span
                                                                    class="{{ $s->jam_pulang ? '' : 'text-rose-500' }}">{{ $s->jam_pulang ? $s->jam_pulang->format('H:i') : 'belum' }}</span>
                                                            </p>

                                                            @php
                                                                $text = $s->telat ?? '';
                                                                preg_match('/(\d+)\s*jam/', $text, $jam);
                                                                preg_match('/(\d+)\s*menit/', $text, $menit);
                                                                $telat = sprintf('%02d:%02d', isset($jam[1]) ? (int) $jam[1] : 0, isset($menit[1]) ? (int) $menit[1] : 0);

                                                                $text = $s->pulang_awal ?? '';
                                                                preg_match('/(\d+)\s*jam/', $text, $jam);
                                                                preg_match('/(\d+)\s*menit/', $text, $menit);
                                                                $awal = sprintf('%02d:%02d', isset($jam[1]) ? (int) $jam[1] : 0, isset($menit[1]) ? (int) $menit[1] : 0);

                                                                $log = $logbook
                                                                    ->where('user_id', $user->id)
                                                                    ->where('tanggal', $formattedTanggal)
                                                                    ->first();
                                                            @endphp

                                                            @if ($telat !== '00:00' || $awal !== '00:00')
                                                                <div class="mt-0.5 space-y-0.5">
                                                                    @if ($telat !== '00:00')
                                                                        <p
                                                                            class="flex items-center justify-between text-[9px] leading-none text-amber-600">
                                                                            <span>Telat</span>
                                                                            <span class="font-semibold"
                                                                                style="font-variant-numeric: tabular-nums">{{ $telat }}</span>
                                                                        </p>
                                                                    @endif
                                                                    @if ($awal !== '00:00')
                                                                        <p
                                                                            class="flex items-center justify-between text-[9px] leading-none text-rose-500">
                                                                            <span>Awal</span>
                                                                            <span class="font-semibold"
                                                                                style="font-variant-numeric: tabular-nums">{{ $awal }}</span>
                                                                        </p>
                                                                    @endif
                                                                </div>
                                                            @endif

                                                            <a href="{{ $log ? 'logbook/' . $log->id : '/logbook/isi?tanggal=' . $tanggal->format('d-m-Y') }}"
                                                                class="mt-1 block px-1 py-0.5 text-[9px] font-medium text-center rounded-md {{ $log ? 'bg-emerald-50 text-emerald-700' : 'bg-blue-50 text-blue-700' }}">
                                                                {{ $log ? 'Lihat Logbook' : 'Isi Logbook' }}
                                                            </a>
                                                        </div>
                                                    @endforeach
                                                @elseif ($izinHariIni)
                                                    {{-- Izin / sakit: tanggal + keterangan, klik untuk lihat bukti --}}
                                                    <button type="button"
                                                        data-bukti="/storage/{{ $izinHariIni->foto }}"
                                                        class="block w-full p-1.5 mb-1 text-left border rounded-lg bg-purple-50 border-purple-200 hover:border-purple-300">
                                                        <span
                                                            class="block text-[10px] font-semibold text-purple-700">{{ $izinHariIni->labelJenis() }}</span>

                                                        @if ($izinHariIni->keterangan)
                                                            <span
                                                                class="block mt-0.5 text-[9px] leading-tight text-gray-600">{{ $izinHariIni->keterangan }}</span>
                                                        @endif

                                                        <span class="block mt-1 text-[9px] font-medium text-purple-500">Lihat
                                                            bukti</span>
                                                    </button>
                                                @else
                                                    <div
                                                        class="flex items-center justify-center h-[60px] text-[9px] text-gray-300 border border-dashed border-gray-100 rounded-lg dark:border-gray-700">
                                                        {{ $tanggal->translatedFormat('l') }}
                                                        {{ str_pad($day, 2, '0', STR_PAD_LEFT) }}
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

            <!-- Tampilan HP: daftar harian (tanpa scroll ke samping) -->
            <div class="mt-3 space-y-4 md:hidden">
                @php
                    Carbon\Carbon::setLocale('id');
                    $shiftIconsMobile = [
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
                @endphp

                @forelse ($users as $user)
                    @php
                        $hariMobile = collect($days)->reverse()->filter(function ($day) use ($user, $year, $month, $logbook, $izins) {
                            $tanggal = Carbon\Carbon::create($year, $month, $day);
                            $formatted = $tanggal->format('Y-m-d');

                            $punyaAbsen = $user->allabsen->contains(function ($absen) use ($formatted) {
                                return $absen->jam_masuk &&
                                    Carbon\Carbon::parse($absen->jam_masuk)->format('Y-m-d') === $formatted;
                            });

                            $punyaLog = $logbook
                                ->where('user_id', $user->id)
                                ->where('tanggal', $formatted)
                                ->isNotEmpty();

                            $punyaIzin = $izins->contains(function ($izin) use ($user, $tanggal) {
                                return $izin->user_id == $user->id && $izin->mencakupTanggal($tanggal);
                            });

                            return $punyaAbsen || $punyaLog || $punyaIzin;
                        });
                    @endphp

                    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <div class="flex items-center gap-3 border-b border-gray-200 px-3 py-2 dark:border-gray-700">
                            <img class="h-10 w-10 flex-none rounded-full object-cover" src="/storage/{{ $user->foto }}"
                                alt="">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-gray-800 dark:text-white">
                                    {{ $user->name }}</p>
                                <p class="truncate text-xs text-yellow-600 dark:text-gray-400">{{ $user->jabatan }}</p>
                            </div>
                        </div>

                        <div class="divide-y divide-gray-100 dark:divide-gray-700">
                            @forelse ($hariMobile as $day)
                                @php
                                    $tanggal = Carbon\Carbon::create($year, $month, $day);
                                    $formattedTanggal = $tanggal->format('Y-m-d');

                                    $shift = $user->allabsen->filter(function ($absen) use ($formattedTanggal) {
                                        return $absen->jam_masuk &&
                                            Carbon\Carbon::parse($absen->jam_masuk)->format('Y-m-d') === $formattedTanggal;
                                    });

                                    $log = $logbook
                                        ->where('user_id', $user->id)
                                        ->where('tanggal', $formattedTanggal)
                                        ->first();

                                    $izinHariIni = $izins->first(function ($izin) use ($user, $tanggal) {
                                        return $izin->user_id == $user->id && $izin->mencakupTanggal($tanggal);
                                    });
                                @endphp

                                <div class="px-3 py-2.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-semibold text-gray-800 dark:text-white">
                                            {{ $tanggal->translatedFormat('l, d F Y') }}
                                        </p>
                                        @if ($tanggal->isToday())
                                            <span class="rounded-full bg-blue-500 px-2 py-0.5 text-[10px] font-semibold text-white">
                                                Hari ini
                                            </span>
                                        @endif
                                    </div>

                                    @foreach ($shift as $s)
                                        <p class="mt-1 text-[11px] text-gray-600 dark:text-gray-300">
                                            {{ $shiftIconsMobile[$s->status_shift] ?? '' }}
                                            {{ str_replace('Cs', 'CS', ucwords(str_replace('-', ' ', $s->status_shift))) }}
                                            ·
                                            {{ $s->jam_masuk->format('H:i') }}–{{ $s->jam_pulang ? $s->jam_pulang->format('H:i') : 'Belum' }}
                                        </p>
                                    @endforeach

                                    @if ($izinHariIni)
                                        <div class="mt-1 rounded-lg bg-purple-100 px-2 py-1 dark:bg-purple-900">
                                            <p class="text-[11px] font-semibold text-purple-800 dark:text-purple-200">
                                                {{ $izinHariIni->labelJenis() }}
                                            </p>
                                            @if ($izinHariIni->keterangan)
                                                <p class="text-[11px] text-purple-700 dark:text-purple-300">
                                                    {{ $izinHariIni->keterangan }}</p>
                                            @endif
                                            <button type="button" data-bukti="/storage/{{ $izinHariIni->foto }}"
                                                class="text-[11px] font-semibold text-purple-700 underline dark:text-purple-300">
                                                Lihat bukti
                                            </button>
                                        </div>
                                    @endif

                                    @if ($log)
                                        <a href="/logbook/{{ $log->id }}" wire:navigate
                                            class="mt-2 block w-full rounded-lg bg-green-500 px-3 py-2 text-center text-xs font-semibold text-white active:bg-green-600">
                                            Lihat Logbook
                                        </a>
                                    @else
                                        <a href="/logbook/isi?tanggal={{ $tanggal->format('d-m-Y') }}" wire:navigate
                                            class="mt-2 block w-full rounded-lg bg-blue-500 px-3 py-2 text-center text-xs font-semibold text-white active:bg-blue-600">
                                            Isi Logbook
                                        </a>
                                    @endif
                                </div>
                            @empty
                                <div class="px-3 py-4 text-center text-xs text-gray-500 dark:text-gray-400">
                                    Belum ada absensi / logbook bulan ini.
                                </div>
                            @endforelse
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl border border-gray-200 bg-white p-4 text-center text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                        Belum ada data karyawan.
                    </div>
                @endforelse
            </div>
            </div>
            <div>
                {{ $users->links() }}
            </div>

        </div>
    @if (auth()->user()->jabatan != 'manajemen')
        <div class="p-20 only-print">
            <div class="max-w-4xl p-6 mx-auto border">
                <div class="text-center">
                    <h1 class="text-lg font-bold uppercase">Pemerintah Kabupaten Garut</h1>
                    <h2 class="font-semibold text-md">Dinas Kesehatan</h2>
                    <h3 class="text-md">UOBK RSUD Malangbong</h3>
                    <p class="text-sm">Jl. Raya Malangbong – Ciawi, Sukamanah, Kec. Malangbong, Kabupaten Garut, Jawa
                        Barat - 44188</p>
                </div>

                <h2 class="mt-6 text-lg font-bold text-center">Laporan Kegiatan</h2>

                <table class="w-full mt-4 text-sm border">
                    <tr>
                        <td class="p-2 font-semibold border">Nama</td>
                        <td class="p-2 border">{{ auth()->user()->name }}</td>
                    </tr>
                    <tr>
                        <td class="p-2 font-semibold border">Jabatan / Unit</td>
                        <td class="p-2 border">{{ auth()->user()->jabatan }}</td>
                    </tr>
                </table>

                <table class="w-full mt-4 text-sm border">
                    <thead>
                        <tr class="bg-gray-200">
                            <th class="p-2 border">No.</th>
                            <th class="p-2 border">Hari / Tanggal</th>
                            <th class="p-2 border">Kegiatan</th>
                            <th class="p-2 border">Penjelasan Pelaksanaan Kegiatan</th>
                            <th class="p-2 border">Foto Kegiatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $tanggal = Carbon\Carbon::create(2026, $month, 1);
                            $awalBulan = $tanggal->startOfMonth()->toDateString();
                            $akhirBulan = $tanggal->endOfMonth()->toDateString();

                            $logbooks = App\Models\Logbook::where('user_id', auth()->user()->id)
                                ->whereBetween('tanggal', [$awalBulan, $akhirBulan])
                                ->get();
                        @endphp
                        @foreach ($logbooks as $logbook)
                            <tr>
                                <td class="p-2 text-center border">1</td>
                                <td class="p-2 border">
                                    {{ Carbon\Carbon::parse($logbook->tanggal)->translatedFormat('l, d F Y') }}</td>
                                <td class="p-2 border">{{ \App\Support\Nama::tampil($logbook->name) }}</td>
                                <td class="p-2 border">{{ $logbook->keterangan }}</td>
                                <td class="p-2 border"> <img src="/storage/{{ $logbook->foto }}" alt="">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="mt-6 text-right">
                    <p>Garut, 31 Januari 2025</p>
                    <p class="mt-4 font-semibold">Mengetahui,</p>
                    <p class="mt-2">Kepala Seksi Penunjang Medis dan Farmasi</p>
                    <p class="mt-6 font-bold">Rahmat Budiana, S.Kep., Ners, MSi</p>
                    <p class="text-sm">NIP: 198204092005011004</p>
                </div>
            </div>
        </div>
    @endif



    {{-- Lightbox bukti izin / sakit (klik kartu izin untuk membuka) --}}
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
</div>
