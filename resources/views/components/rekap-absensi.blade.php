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

<div {{ $attributes->merge(['class' => 'grid grid-cols-2 gap-1.5']) }}>
    {{-- Masuk --}}
    <div class="print-color rounded-lg border border-blue-200 bg-blue-50 px-2 py-1">
        <p class="text-[8px] font-semibold uppercase tracking-wide text-blue-500">Masuk</p>
        <p class="text-[11px] font-bold leading-tight text-blue-700">{{ $hariMasuk }} hari</p>
    </div>

    {{-- Telat --}}
    <div class="print-color rounded-lg border border-yellow-200 bg-yellow-50 px-2 py-1">
        <p class="text-[8px] font-semibold uppercase tracking-wide text-yellow-600">Telat</p>
        <p class="text-[11px] font-bold leading-tight text-yellow-700">{{ $formatMenit($totalTelatMenit) }}</p>
    </div>

    {{-- Jam kerja --}}
    <div class="print-color rounded-lg border border-emerald-200 bg-emerald-50 px-2 py-1">
        <p class="text-[8px] font-semibold uppercase tracking-wide text-emerald-600">Jam kerja</p>
        <p class="text-[11px] font-bold leading-tight text-emerald-700">{{ $formatMenit($totalKerjaMenit) }}</p>
    </div>

    {{-- Izin --}}
    <div class="print-color rounded-lg border border-purple-200 bg-purple-50 px-2 py-1">
        <p class="text-[8px] font-semibold uppercase tracking-wide text-purple-600">Izin</p>
        <p class="text-[11px] font-bold leading-tight text-purple-700">{{ $hariIzin }} hari</p>
    </div>

    @if ($totalPulangAwalMenit > 0)
        <div class="print-color col-span-2 rounded-lg border border-orange-200 bg-orange-50 px-2 py-1">
            <p class="text-[8px] font-semibold uppercase tracking-wide text-orange-600">Pulang awal</p>
            <p class="text-[11px] font-bold leading-tight text-orange-700">{{ $formatMenit($totalPulangAwalMenit) }}</p>
        </div>
    @endif

    @if ($hariBelumPulang > 0)
        <div class="print-color col-span-2 rounded-lg border border-red-200 bg-red-50 px-2 py-1">
            <p class="text-[8px] font-semibold uppercase tracking-wide text-red-600">Belum absen pulang</p>
            <p class="text-[11px] font-bold leading-tight text-red-700">{{ $hariBelumPulang }} hari</p>
        </div>
    @endif
</div>
