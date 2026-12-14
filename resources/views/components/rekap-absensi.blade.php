@props([
    'user',
    'absens' => collect(),
    'izins' => collect(),
    'month' => null,
    'year' => null,
])

@php
    $bulan = (int) ($month ?: now()->month);
    $tahun = (int) ($year ?: now()->year);

    $awalBulan = \Carbon\Carbon::create($tahun, $bulan, 1)->startOfMonth();
    $akhirBulan = (clone $awalBulan)->endOfMonth();

    // Helper: "1 jam 5 menit" -> 65 menit
    $keMenit = function ($teks) {
        if (! $teks) {
            return 0;
        }

        preg_match('/(\d+)\s*jam/', (string) $teks, $jam);
        preg_match('/(\d+)\s*menit/', (string) $teks, $menit);

        return ((int) ($jam[1] ?? 0)) * 60 + ((int) ($menit[1] ?? 0));
    };

    // Helper: 65 -> "1 jam 5 mnt"
    $formatMenit = function (int $total) {
        if ($total <= 0) {
            return '0 mnt';
        }

        $jam = intdiv($total, 60);
        $menit = $total % 60;

        if ($jam > 0 && $menit > 0) {
            return "{$jam} jam {$menit} mnt";
        }

        if ($jam > 0) {
            return "{$jam} jam";
        }

        return "{$menit} mnt";
    };

    // Ambil absensi pada bulan yang dipilih
    $absensBulan = collect($absens)->filter(function ($absen) use ($awalBulan, $akhirBulan) {
        if (! $absen->jam_masuk) {
            return false;
        }

        return \Carbon\Carbon::parse($absen->jam_masuk)->betweenIncluded($awalBulan, $akhirBulan);
    });

    $hariMasuk = $absensBulan->count();
    $hariBelumPulang = $absensBulan->filter(fn ($absen) => ! $absen->jam_pulang)->count();
    $totalTelatMenit = (int) $absensBulan->sum(fn ($absen) => $keMenit($absen->telat));
    $totalPulangAwalMenit = (int) $absensBulan->sum(fn ($absen) => $keMenit($absen->pulang_awal));

    $totalKerjaMenit = (int) $absensBulan
        ->filter(fn ($absen) => $absen->jam_pulang)
        ->sum(fn ($absen) => (int) $absen->jam_masuk->diffInMinutes($absen->jam_pulang));

    // Izin yang beririsan dengan bulan ini
    $izinBulan = collect($izins)->filter(function ($izin) use ($user, $awalBulan, $akhirBulan) {
        if ($izin->user_id != $user->id) {
            return false;
        }

        $mulai = \Carbon\Carbon::parse($izin->tanggal)->startOfDay();
        $selesai = \Carbon\Carbon::parse($izin->tanggal_selesai ?: $izin->tanggal)->startOfDay();

        return $selesai->gte($awalBulan) && $mulai->lte($akhirBulan);
    });

    // Jumlah hari izin (setiap tanggal dalam rentang dihitung satu hari)
    $hariIzin = (int) $izinBulan->sum(function ($izin) use ($awalBulan, $akhirBulan) {
        $mulai = \Carbon\Carbon::parse($izin->tanggal)->startOfDay();
        $selesai = \Carbon\Carbon::parse($izin->tanggal_selesai ?: $izin->tanggal)->startOfDay();

        if ($mulai->lt($awalBulan)) {
            $mulai = (clone $awalBulan)->startOfDay();
        }

        if ($selesai->gt($akhirBulan)) {
            $selesai = (clone $akhirBulan)->startOfDay();
        }

        return $mulai->lte($selesai) ? ((int) $mulai->diffInDays($selesai)) + 1 : 0;
    });

    $izinPerJenis = $izinBulan->groupBy('jenis')->map(fn ($items) => $items->count());
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-wrap gap-1']) }}>
    <span
        class="print-color rounded-full bg-blue-100 px-2 py-0.5 text-[9px] font-semibold text-blue-700 dark:bg-blue-900 dark:text-blue-200">
        Masuk {{ $hariMasuk }} hari
    </span>

    <span
        class="print-color rounded-full bg-yellow-100 px-2 py-0.5 text-[9px] font-semibold text-yellow-700 dark:bg-yellow-900 dark:text-yellow-200">
        Telat {{ $formatMenit($totalTelatMenit) }}
    </span>

    <span
        class="print-color rounded-full bg-emerald-100 px-2 py-0.5 text-[9px] font-semibold text-emerald-700 dark:bg-emerald-900 dark:text-emerald-200">
        Jam kerja {{ $formatMenit($totalKerjaMenit) }}
    </span>

    <span
        class="print-color rounded-full bg-purple-100 px-2 py-0.5 text-[9px] font-semibold text-purple-700 dark:bg-purple-900 dark:text-purple-200">
        Izin {{ $hariIzin }} hari
    </span>

    @if ($totalPulangAwalMenit > 0)
        <span
            class="print-color rounded-full bg-orange-100 px-2 py-0.5 text-[9px] font-semibold text-orange-700 dark:bg-orange-900 dark:text-orange-200">
            Pulang awal {{ $formatMenit($totalPulangAwalMenit) }}
        </span>
    @endif

    @if ($hariBelumPulang > 0)
        <span
            class="print-color rounded-full bg-red-100 px-2 py-0.5 text-[9px] font-semibold text-red-700 dark:bg-red-900 dark:text-red-200">
            Belum absen pulang {{ $hariBelumPulang }} hari
        </span>
    @endif
</div>
