<?php

use function Livewire\Volt\{with, usesPagination, layout};

layout('components.layouts.app');

usesPagination();

with(function () {
    $user = auth()->user();

    $bulan = max(1, min(12, (int) request('bulan', now()->month)));
    $tahun = max(2020, min(2100, (int) request('tahun', now()->year)));
    $jenis = (string) request('jenis', '');
    $cari = trim((string) request('search', ''));

    $awal = \Carbon\Carbon::create($tahun, $bulan, 1)->startOfMonth();
    $akhir = (clone $awal)->endOfMonth();

    // Guard: halaman tetap jalan walau migration izins belum dijalankan
    $punyaTabel = \Illuminate\Support\Facades\Schema::hasTable('izins');

    $izins = null;
    $rekap = collect();

    if ($punyaTabel) {
        // Izin yang beririsan dengan bulan terpilih
        $dasar = App\Models\Izin::query()
            ->when($user->jabatan != 'manajemen', fn ($query) => $query->where('user_id', $user->id))
            ->whereDate('tanggal', '<=', $akhir->toDateString())
            ->where(function ($query) use ($awal) {
                $query->whereDate('tanggal_selesai', '>=', $awal->toDateString())
                    ->orWhere(function ($sub) use ($awal) {
                        $sub->whereNull('tanggal_selesai')
                            ->whereDate('tanggal', '>=', $awal->toDateString());
                    });
            })
            ->when($jenis !== '', fn ($query) => $query->where('jenis', $jenis))
            ->when($cari !== '', function ($query) use ($cari) {
                $query->whereHas('user', fn ($u) => $u->where('name', 'like', '%' . $cari . '%'));
            });

        $izins = (clone $dasar)
            ->with('user')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $rekap = (clone $dasar)
            ->selectRaw('jenis, COUNT(*) as jumlah')
            ->groupBy('jenis')
            ->pluck('jumlah', 'jenis');
    }

    $daftarUser = $user->jabatan == 'manajemen'
        ? App\Models\User::orderBy('name')->get(['id', 'name', 'jabatan'])
        : collect();

    return [
        'izins' => $izins,
        'rekap' => $rekap,
        'punyaTabel' => $punyaTabel,
        'daftarUser' => $daftarUser,
        'bulan' => $bulan,
        'tahun' => $tahun,
        'jenis' => $jenis,
        'cari' => $cari,
        'bisaKelola' => $user->jabatan == 'manajemen',
    ];
});

?>

<div class="min-h-screen px-4 py-6 mx-auto max-w-7xl sm:px-6 lg:px-8">

    {{-- ================= JUDUL + TOMBOL TAMBAH ================= --}}
    <div class="flex flex-col gap-3 mb-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">Izin / Sakit</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Daftar izin, sakit, cuti, dan dinas luar —
                <span class="font-semibold">{{ \Carbon\Carbon::create($tahun, $bulan, 1)->translatedFormat('F Y') }}</span>
            </p>
        </div>

        <button type="button" onclick="openIzinModal()"
            class="inline-flex items-center justify-center gap-2 px-5 py-3 text-sm font-semibold text-white transition rounded-xl shadow-lg bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 focus:outline-none focus:ring-2 focus:ring-purple-400 focus:ring-offset-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd"
                    d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z"
                    clip-rule="evenodd" />
            </svg>
            Tambah Izin / Sakit
        </button>
    </div>

    @unless ($punyaTabel)
        <div class="px-4 py-3 mb-4 text-sm text-amber-800 border rounded-lg bg-amber-50 border-amber-200">
            Tabel <code>izins</code> belum ada. Jalankan <code>php artisan migrate</code> dulu.
        </div>
    @endunless

    {{-- ================= RINGKASAN ================= --}}
    @if ($punyaTabel)
        <div class="grid grid-cols-2 gap-2 mb-5 sm:grid-cols-3 lg:grid-cols-6">
            @foreach (['sakit' => ['Sakit', 'bg-rose-50 border-rose-200 text-rose-700'], 'izin' => ['Izin', 'bg-amber-50 border-amber-200 text-amber-700'], 'cuti' => ['Cuti', 'bg-blue-50 border-blue-200 text-blue-700'], 'dinas' => ['Dinas Luar', 'bg-indigo-50 border-indigo-200 text-indigo-700'], 'keperluan' => ['Keperluan', 'bg-emerald-50 border-emerald-200 text-emerald-700'], 'lainnya' => ['Lainnya', 'bg-gray-50 border-gray-200 text-gray-700']] as $kode => $info)
                <div class="px-3 py-2 border rounded-xl {{ $info[1] }}">
                    <p class="text-[10px] font-semibold uppercase tracking-wide opacity-80">{{ $info[0] }}</p>
                    <p class="text-lg font-bold leading-tight">{{ (int) ($rekap[$kode] ?? 0) }}</p>
                </div>
            @endforeach
        </div>

        {{-- ================= FILTER ================= --}}
        <form method="get" action="{{ route('izin.index') }}"
            class="grid grid-cols-2 gap-3 p-4 mb-5 bg-white border border-gray-200 shadow-sm rounded-xl dark:bg-gray-800 dark:border-gray-700 sm:grid-cols-5">
            <div>
                <label class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400">Bulan</label>
                <select name="bulan"
                    class="w-full px-2 py-1.5 mt-1 text-sm border border-gray-300 rounded-lg dark:bg-gray-900 dark:text-gray-200 dark:border-gray-700">
                    @foreach (range(1, 12) as $opsiBulan)
                        <option value="{{ $opsiBulan }}" {{ (int) $bulan === $opsiBulan ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create(2000, $opsiBulan, 1)->translatedFormat('F') }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400">Tahun</label>
                <select name="tahun"
                    class="w-full px-2 py-1.5 mt-1 text-sm border border-gray-300 rounded-lg dark:bg-gray-900 dark:text-gray-200 dark:border-gray-700">
                    @foreach (range(now()->year - 3, now()->year + 2) as $opsiTahun)
                        <option value="{{ $opsiTahun }}" {{ (int) $tahun === $opsiTahun ? 'selected' : '' }}>
                            {{ $opsiTahun }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400">Jenis</label>
                <select name="jenis"
                    class="w-full px-2 py-1.5 mt-1 text-sm border border-gray-300 rounded-lg dark:bg-gray-900 dark:text-gray-200 dark:border-gray-700">
                    <option value="">Semua</option>
                    @foreach (\App\Models\Izin::labelJenisSemua() as $kode => $label)
                        <option value="{{ $kode }}" {{ $jenis === $kode ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400">Cari nama</label>
                <input type="text" name="search" value="{{ $cari }}" placeholder="nama karyawan"
                    class="w-full px-2 py-1.5 mt-1 text-sm border border-gray-300 rounded-lg dark:bg-gray-900 dark:text-gray-200 dark:border-gray-700">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                    class="w-full px-3 py-2 text-sm font-semibold text-white bg-gray-800 rounded-lg hover:bg-gray-900">Terapkan</button>
                <a href="{{ route('izin.index') }}"
                    class="px-3 py-2 text-sm font-semibold text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200">Reset</a>
            </div>
        </form>

        {{-- ================= TABEL ================= --}}
        <div class="overflow-hidden bg-white border border-gray-200 shadow-sm rounded-xl dark:bg-gray-800 dark:border-gray-700">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900/40">
                        <tr class="text-[11px] font-semibold tracking-wider text-left text-gray-500 uppercase dark:text-gray-400">
                            <th class="px-4 py-3">Tanggal</th>
                            @if ($bisaKelola)
                                <th class="px-4 py-3">Karyawan</th>
                            @endif
                            <th class="px-4 py-3">Jenis</th>
                            <th class="px-4 py-3">Keterangan</th>
                            <th class="px-4 py-3 text-center">Bukti</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($izins as $izin)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <p class="font-semibold text-gray-800 dark:text-gray-100">
                                        {{ \Carbon\Carbon::parse($izin->tanggal)->translatedFormat('d M Y') }}
                                    </p>
                                    @if ($izin->tanggal_selesai)
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400">
                                            s.d. {{ \Carbon\Carbon::parse($izin->tanggal_selesai)->translatedFormat('d M Y') }}
                                        </p>
                                    @endif
                                </td>

                                @if ($bisaKelola)
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2">
                                            <img class="object-cover w-8 h-8 rounded-full"
                                                src="/storage/{{ $izin->user?->foto }}" alt="">
                                            <div class="min-w-0">
                                                <p class="font-medium text-gray-800 truncate dark:text-gray-100">
                                                    {{ $izin->user?->name ?? '-' }}
                                                </p>
                                                <p class="text-[11px] text-gray-500 truncate dark:text-gray-400">
                                                    {{ $izin->user?->jabatan }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                @endif

                                <td class="px-4 py-3">
                                    @php
                                        $warna = match ($izin->jenis) {
                                            'sakit' => 'bg-rose-100 text-rose-700 ring-rose-200',
                                            'izin' => 'bg-amber-100 text-amber-700 ring-amber-200',
                                            'cuti' => 'bg-blue-100 text-blue-700 ring-blue-200',
                                            'dinas' => 'bg-indigo-100 text-indigo-700 ring-indigo-200',
                                            'keperluan' => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
                                            default => 'bg-gray-100 text-gray-700 ring-gray-200',
                                        };
                                    @endphp
                                    <span
                                        class="inline-flex items-center px-2.5 py-1 text-[11px] font-semibold rounded-full ring-1 {{ $warna }}">
                                        {{ $izin->labelJenis() }}
                                    </span>
                                </td>

                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                                    {{ $izin->keterangan ?: '—' }}
                                </td>

                                <td class="px-4 py-3 text-center">
                                    <a href="/storage/{{ $izin->foto }}" target="_blank" rel="noopener">
                                        <img src="/storage/{{ $izin->foto }}" alt="Bukti izin"
                                            class="object-cover w-12 h-12 mx-auto border border-gray-200 rounded-lg shadow-sm ring-1 ring-gray-100 hover:ring-purple-400">
                                    </a>
                                </td>

                                <td class="px-4 py-3 text-right">
                                    @if ($bisaKelola || $izin->user_id == auth()->id())
                                        <form method="POST" action="{{ route('izin.destroy', $izin) }}"
                                            onsubmit="return confirm('Hapus data izin ini?')">
                                            @csrf
                                            <button type="submit"
                                                class="px-3 py-1.5 text-[11px] font-semibold text-red-600 border border-red-200 rounded-lg hover:bg-red-50">
                                                Hapus
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-[11px] text-gray-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $bisaKelola ? 6 : 5 }}" class="px-4 py-10 text-center">
                                    <p class="text-sm font-semibold text-gray-600 dark:text-gray-300">
                                        Belum ada data izin / sakit pada bulan ini
                                    </p>
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                        Klik tombol <b>Tambah Izin / Sakit</b> di kanan atas untuk menambahkan.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($izins && $izins->hasPages())
                <div class="px-4 py-3 border-t border-gray-100 dark:border-gray-700">
                    {{ $izins->links() }}
                </div>
            @endif
        </div>
    @endif
    {{-- ================= MODAL TAMBAH IZIN ================= --}}
<div id="izinModal" class="fixed inset-0 z-50 items-start justify-center hidden p-4 overflow-y-auto bg-black/50">
    <div class="w-full max-w-lg p-5 mt-10 bg-white border border-gray-200 shadow-2xl rounded-2xl dark:bg-gray-800 dark:border-gray-700">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 class="text-lg font-bold text-gray-800 dark:text-white">Tambah Izin / Sakit</h3>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Bukti foto <span class="font-semibold text-red-500">wajib</span> — surat sakit atau foto keperluan.
                </p>
            </div>
            <button type="button" onclick="closeIzinModal()"
                class="px-2 text-2xl leading-none text-gray-400 hover:text-gray-700">&times;</button>
        </div>

        <form method="POST" action="{{ route('izin.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3">
            @csrf

            @if ($bisaKelola)
                <div>
                    <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">Karyawan</label>
                    <select name="user_id"
                        class="w-full p-2 mt-1 text-sm border border-gray-300 rounded-lg dark:bg-gray-900 dark:text-gray-200 dark:border-gray-700">
                        @foreach ($daftarUser as $opsiUser)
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

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">Tanggal mulai</label>
                    <input type="date" name="tanggal" required value="{{ old('tanggal', now()->format('Y-m-d')) }}"
                        class="w-full p-2 mt-1 text-sm border border-gray-300 rounded-lg dark:bg-gray-900 dark:text-gray-200 dark:border-gray-700">
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Tanggal selesai <span class="font-normal text-gray-400">(opsional)</span>
                    </label>
                    <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}"
                        class="w-full p-2 mt-1 text-sm border border-gray-300 rounded-lg dark:bg-gray-900 dark:text-gray-200 dark:border-gray-700">
                </div>
            </div>

            <div>
                <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">Jenis</label>
                <select name="jenis" required
                    class="w-full p-2 mt-1 text-sm border border-gray-300 rounded-lg dark:bg-gray-900 dark:text-gray-200 dark:border-gray-700">
                    @foreach (\App\Models\Izin::labelJenisSemua() as $kode => $label)
                        <option value="{{ $kode }}" {{ old('jenis') === $kode ? 'selected' : '' }}>{{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">Keterangan</label>
                <textarea name="keterangan" rows="2" placeholder="Contoh: demam, surat dokter tanggal ..."
                    class="w-full p-2 mt-1 text-sm border border-gray-300 rounded-lg dark:bg-gray-900 dark:text-gray-200 dark:border-gray-700">{{ old('keterangan') }}</textarea>
            </div>

            <div>
                <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                    Foto bukti <span class="text-red-500">*wajib</span>
                </label>
                <input type="file" name="foto" accept="image/*" required
                    class="w-full p-2 mt-1 text-sm border border-gray-300 rounded-lg dark:bg-gray-900 dark:text-gray-200 dark:border-gray-700">
                <p class="mt-1 text-[10px] text-gray-500">JPG/PNG, maksimal 5 MB.</p>
            </div>

            @if ($errors->any())
                <div class="px-3 py-2 text-xs text-red-700 border border-red-200 rounded-lg bg-red-50">
                    <ul class="pl-4 list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" onclick="closeIzinModal()"
                    class="px-4 py-2 text-sm font-semibold text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200">Batal</button>
                <button type="submit"
                    class="px-4 py-2 text-sm font-semibold text-white rounded-lg shadow bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700">
                    Simpan Izin
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Disimpan di window supaya tetap ada setelah navigasi Livewire (wire:navigate)
    window.openIzinModal = function () {
        const modal = document.getElementById('izinModal');

        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    };

    window.closeIzinModal = function () {
        const modal = document.getElementById('izinModal');

        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    };

    // Buka otomatis kalau ada error validasi supaya pesan langsung terlihat
    @if ($errors->any())
        openIzinModal();
    @endif
</script>
</div>
