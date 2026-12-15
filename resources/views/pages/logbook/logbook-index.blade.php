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
<x-slot name="header">
    <div class="flex justify-between w-full only-screen">
        <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">
            Daftar Jadwal Karyawan
        </h2>
        {{-- Sengaja tanpa wire:navigate: halaman cetak dimuat penuh agar script-nya ikut jalan --}}
        <a href="/logbook/pdf" class="p-2 text-xs text-white bg-green-500 rounded">Laporan</a>
    </div>
</x-slot>

<div>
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
                <!-- Tombol Geser Kiri (hanya desktop) -->
                <button onclick="left()"
                    class="absolute left-0 z-10 hidden p-2 bg-gray-200 rounded-full shadow-md -top-2 md:block">
                    ◀
                </button>

                <div class="mb-3 flex w-full gap-2 md:absolute md:mb-0 md:w-1/3 md:-top-2 md:left-1/3">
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
                <!-- Tombol Geser Kanan (hanya desktop) -->
                <button onclick="right()"
                    class="absolute right-0 z-10 hidden p-2 bg-gray-200 rounded-full shadow-md -top-2 md:block">
                    ▶
                </button>

                {{-- Tampilan desktop: grid horizontal --}}
                <div class="hidden p-4 overflow-x-auto scroll-container md:block">
                    <div class="flex gap-2 whitespace-nowrap">
                        <div class="p-3 min-w-[300px] max-w-[300px] text-center font-semibold rounded-md"></div>
                        @foreach ($days as $day)
                            @php
                                Carbon\Carbon::setLocale('id');
                                $tanggal = Carbon\Carbon::create($year, $month, $day);
                            @endphp
                            <div
                                class="p-3 min-w-[110px] max-w-[110px] text-center font-semibold border rounded-md 
                                {{ $day == $today ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-800' }}">
                                {{ $tanggal->translatedFormat('l') }}
                                {{ str_pad($day, 2, '0', STR_PAD_LEFT) }}
                            </div>
                        @endforeach
                    </div>
                    @foreach ($users as $user)
                        <div class="flex gap-2 mt-5 whitespace-nowrap">
                            <div class="p-2 min-w-[300px] max-w-[300px] text-start text-xs font-semibold border rounded-md">
                                <div class="flex items-center gap-x-3">
                                    <img class="object-cover w-10 h-10 rounded-full" src="/storage/{{ $user->foto }}"
                                        alt="">
                                    <div>
                                        <h2 class="text-gray-800 dark:text-white">{{ $user->name }}</h2>
                                        <p class="text-sm text-yellow-600 dark:text-gray-400">
                                            {{ $user->jabatan }}</p>
                                    </div>
                                </div>
                            </div>
                            @foreach ($days as $day)
                                @php
                                    $tanggal = Carbon\Carbon::create($year, $month, $day);
                                    $hari = $tanggal->dayOfWeek;
                                    $formattedTanggal = $tanggal->format('Y-m-d');

                                    $shift = $user->allabsen->filter(function ($absen) use ($formattedTanggal) {
                                        return Carbon\Carbon::parse($absen->jam_masuk)->format('Y-m-d') ===
                                            $formattedTanggal;
                                    });

                                    // Izin / sakit pada tanggal ini
                                    $izinHariIni = $izins->first(function ($izin) use ($user, $tanggal) {
                                        return $izin->user_id == $user->id && $izin->mencakupTanggal($tanggal);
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
                                @endphp

                                <div class="relative">
                                    <div
                                        class="px-1 pt-3  min-w-[110px] max-w-[110px] text-center font-semibold border rounded-md 
                {{ $tanggal->isToday() ? 'bg-blue-300 ' : 'bg-gray-200 text-gray-800' }} cursor-pointer">
                                        <small class="absolute top-0 left-0 text-[8px] text-start px-1">
                                            {{ $user->name }}
                                        </small>

                                        @if ($shift->count())
                                            @foreach ($shift as $s)
                                                <div
                                                    class="relative w-full p-2 mb-1 text-xs bg-white border border-gray-200 rounded-xl text-start">

                                                    <p class="absolute -right-4 -top-4">
                                                        <img id="openModal{{ $s->id }}"
                                                            class="object-cover w-8 h-8 border-2 border-blue-300 rounded-full cursor-pointer"
                                                            onclick="document.getElementById('modal{{ $s->id }}').classList.remove('hidden')"
                                                            src="/storage/{{ $s->foto_pulang ? $s->foto_pulang : $s->foto_masuk }}"
                                                            alt="">
                                                    </p>

                                                    <!-- Modal -->
                                                    <div id="modal{{ $s->id }}"
                                                        onclick="if (event.target === this) this.classList.add('hidden')"
                                                        class="fixed inset-0 z-10 hidden overflow-y-auto bg-black bg-opacity-50">
                                                        <div class="flex items-center justify-center min-h-screen">
                                                            <div class="p-6 bg-white rounded-lg shadow-lg">
                                                                <h2 class="text-lg font-semibold">Foto Masuk dan Pulang</h2>
                                                                <div class="justify-between w-full">
                                                                    <img src="/storage/{{ $s->foto_masuk }}" class="w-full"
                                                                        alt="">
                                                                    <img src="/storage/{{ $s->foto_pulang }}"
                                                                        class="w-full" alt="">
                                                                </div>
                                                                <button id="closeModal{{ $s->id }}"
                                                                    onclick="document.getElementById('modal{{ $s->id }}').classList.add('hidden')"
                                                                    class="px-4 py-2 mt-4 text-white bg-red-500 rounded">Tutup</button>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <p class="w-full mb-1 text-center border-b">
                                                        {{ str_replace('Cs', 'CS', ucwords(str_replace('-', ' ', $s->status_shift))) }}
                                                        {{ $shiftIcons[$s->status_shift] ?? '' }}
                                                    </p>
                                                    <p class="mb-2">
                                                        <span class="p-[2px] bg-blue-300 rounded-full">
                                                            {{ $s->jam_masuk->format('H:i') }} </span>
                                                        -
                                                        <span
                                                            class="p-[2px] @if ($s->jam_pulang) bg-blue-300 @else bg-red-300 @endif rounded-full">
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

                                                            $log = $logbook
                                                                ->where('user_id', $user->id)
                                                                ->where('tanggal', $formattedTanggal)
                                                                ->first();
                                                        @endphp
                                                        @if ($log)
                                                            <a href="logbook/{{ $log->id }}"
                                                                class="p-2 mt-3 text-white bg-green-500 rounded-xl">Lihat
                                                                Logbook</a>
                                                        @else
                                                            <a href="/logbook/isi?tanggal={{ $tanggal->format('d-m-Y') }}"
                                                                class="p-2 mt-3 text-white bg-blue-500 rounded-xl">Isi
                                                                Logbook</a>
                                                        @endif
                                                    </p>
                                                </div>
                                            @endforeach
                                        @elseif ($izinHariIni)
                                            {{-- Izin / sakit: tanggal + keterangan saja, klik untuk lihat bukti --}}
                                            <button type="button" data-bukti="/storage/{{ $izinHariIni->foto }}"
                                                class="block w-full p-2 mb-1 text-left bg-purple-50 border border-purple-200 rounded-xl">
                                                <span class="block mb-0.5 text-[8px] font-semibold text-purple-700">
                                                    {{ $izinHariIni->labelJenis() }}
                                                </span>
                                                <span class="block text-[8px] font-medium text-gray-500">
                                                    {{ $tanggal->translatedFormat('l') }}
                                                    {{ str_pad($day, 2, '0', STR_PAD_LEFT) }}
                                                </span>

                                                @if ($izinHariIni->keterangan)
                                                    <span class="block mt-0.5 text-[8px] leading-tight text-gray-600">
                                                        {{ $izinHariIni->keterangan }}
                                                    </span>
                                                @endif

                                                <span class="block mt-1 text-[8px] font-medium text-purple-500">Lihat bukti</span>
                                            </button>
                                        @else
                                            <div class="p-5 text-xs text-gray-400">
                                                {{ $tanggal->translatedFormat('l') }}
                                                {{ str_pad($day, 2, '0', STR_PAD_LEFT) }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach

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
                                <td class="p-2 border">{{ $logbook->name }}</td>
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
