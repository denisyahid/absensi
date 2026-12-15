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

// Warna titik jenis (hex, dipakai inline style supaya konsisten walau CSS build lama)
$warnaJenis = [
    'sakit' => '#f43f5e',
    'izin' => '#f59e0b',
    'cuti' => '#0ea5e9',
    'dinas' => '#6366f1',
    'keperluan' => '#10b981',
    'lainnya' => '#9ca3af',
];

?>

<div class="min-h-screen pt-20" style="padding-top:5rem">
    <div class="px-4 pb-8 mx-auto max-w-6xl sm:px-6 lg:px-8">

        {{-- ================= JUDUL ================= --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">Izin / Sakit</h1>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    {{ \Carbon\Carbon::create($tahun, $bulan, 1)->translatedFormat('F Y') }}
                    <span class="mx-1 text-gray-300">·</span>
                    {{ $izins?->total() ?? 0 }} data
                </p>
            </div>

            <button type="button" onclick="openIzinModal()"
                class="inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs font-semibold text-white rounded-lg shadow-sm transition hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-blue-400 focus:ring-offset-2"
                style="background-color:#2563eb;color:#ffffff;border:1px solid #1d4ed8">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd"
                        d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z"
                        clip-rule="evenodd" />
                </svg>
                Tambah Izin
            </button>
        </div>

        @if ($errors->any())
            <div class="px-3 py-2 mt-4 text-xs border rounded-lg text-red-700 bg-red-50 border-red-200">
                <ul class="pl-4 list-disc">
                    @foreach ($errors->all() as $pesanError)
                        <li>{{ $pesanError }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @unless ($punyaTabel)
            <div class="px-3 py-2 mt-4 text-xs border rounded-lg text-amber-800 bg-amber-50 border-amber-200">
                Tabel <code>izins</code> belum ada. Jalankan <code>php artisan migrate</code> dulu.
            </div>
        @endunless

        @if ($punyaTabel)
            {{-- ================= FILTER ================= --}}
            <form method="get" action="{{ route('izin.index') }}"
                class="flex flex-wrap items-center gap-2 mt-4 text-xs">
                <select name="bulan" onchange="this.form.submit()"
                    class="px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg dark:bg-gray-800 dark:border-gray-700 dark:text-gray-200 focus:outline-none focus:border-gray-400">
                    @foreach (range(1, 12) as $opsiBulan)
                        <option value="{{ $opsiBulan }}" {{ (int) $bulan === $opsiBulan ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create(2000, $opsiBulan, 1)->translatedFormat('F') }}
                        </option>
                    @endforeach
                </select>

                <select name="tahun" onchange="this.form.submit()"
                    class="px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg dark:bg-gray-800 dark:border-gray-700 dark:text-gray-200 focus:outline-none focus:border-gray-400">
                    @foreach (range(now()->year - 3, now()->year + 2) as $opsiTahun)
                        <option value="{{ $opsiTahun }}" {{ (int) $tahun === $opsiTahun ? 'selected' : '' }}>
                            {{ $opsiTahun }}
                        </option>
                    @endforeach
                </select>

                <select name="jenis" onchange="this.form.submit()"
                    class="px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg dark:bg-gray-800 dark:border-gray-700 dark:text-gray-200 focus:outline-none focus:border-gray-400">
                    <option value="">Semua jenis</option>
                    @foreach (\App\Models\Izin::labelJenisSemua() as $kode => $label)
                        <option value="{{ $kode }}" {{ $jenis === $kode ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>

                <div class="relative">
                    <input type="text" name="search" value="{{ $cari }}" placeholder="Cari nama karyawan"
                        class="w-44 px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg dark:bg-gray-800 dark:border-gray-700 dark:text-gray-200 focus:outline-none focus:border-gray-400">
                </div>

                <button type="submit"
                    class="px-3 py-1.5 font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">
                    Cari
                </button>

                @if ($cari !== '' || $jenis !== '')
                    <a href="{{ route('izin.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}"
                        class="text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">Reset</a>
                @endif
            </form>

            {{-- ================= RINGKASAN (satu baris) ================= --}}
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-3 text-[11px] text-gray-500 dark:text-gray-400">
                @foreach (\App\Models\Izin::labelJenisSemua() as $kode => $label)
                    @if ((int) ($rekap[$kode] ?? 0) > 0)
                        <span class="inline-flex items-center gap-1.5">
                            <span
                                style="display:inline-block;width:6px;height:6px;border-radius:9999px;background-color:{{ $warnaJenis[$kode] ?? '#9ca3af' }}"></span>
                            {{ $label }}
                            <span class="font-semibold text-gray-700 dark:text-gray-200">{{ (int) $rekap[$kode] }}</span>
                        </span>
                    @endif
                @endforeach
            </div>

            {{-- ================= TABEL ================= --}}
            <div
                class="mt-3 overflow-hidden bg-white border border-gray-200 rounded-xl dark:bg-gray-800 dark:border-gray-700">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr
                                class="text-[11px] font-medium tracking-wide text-left text-gray-400 uppercase border-b border-gray-100 dark:border-gray-700 dark:text-gray-500">
                                <th class="px-4 py-2.5 font-medium">Tanggal</th>
                                @if ($bisaKelola)
                                    <th class="px-4 py-2.5 font-medium">Karyawan</th>
                                @endif
                                <th class="px-4 py-2.5 font-medium">Jenis</th>
                                <th class="px-4 py-2.5 font-medium">Keterangan</th>
                                <th class="px-4 py-2.5 font-medium text-center">Bukti</th>
                                <th class="px-4 py-2.5 font-medium text-right">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @forelse ($izins as $izin)
                                <tr class="transition hover:bg-gray-50/70 dark:hover:bg-gray-700/30">
                                    <td class="px-4 py-2.5 whitespace-nowrap">
                                        <span class="text-xs font-medium text-gray-800 dark:text-gray-100">
                                            {{ \Carbon\Carbon::parse($izin->tanggal)->translatedFormat('d M Y') }}
                                        </span>
                                        @if ($izin->tanggal_selesai)
                                            <span class="block text-[11px] text-gray-400">
                                                s.d. {{ \Carbon\Carbon::parse($izin->tanggal_selesai)->translatedFormat('d M Y') }}
                                            </span>
                                        @endif
                                    </td>

                                    @if ($bisaKelola)
                                        <td class="px-4 py-2.5">
                                            <span class="block text-xs text-gray-800 dark:text-gray-100">
                                                {{ $izin->user?->name ?? '-' }}
                                            </span>
                                            <span class="block text-[11px] text-gray-400">{{ $izin->user?->jabatan }}</span>
                                        </td>
                                    @endif

                                    <td class="px-4 py-2.5 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 text-xs text-gray-700 dark:text-gray-200">
                                            <span
                                                style="display:inline-block;width:6px;height:6px;border-radius:9999px;background-color:{{ $warnaJenis[$izin->jenis] ?? '#9ca3af' }}"></span>
                                            {{ $izin->labelJenis() }}
                                        </span>
                                    </td>

                                    <td class="px-4 py-2.5">
                                        <span class="block max-w-[240px] truncate text-xs text-gray-500 dark:text-gray-400"
                                            title="{{ $izin->keterangan }}">
                                            {{ $izin->keterangan ?: '—' }}
                                        </span>
                                    </td>

                                    <td class="px-4 py-2.5 text-center">
                                        <button type="button" data-bukti="{{ '/storage/' . $izin->foto }}"
                                            data-nama="{{ $izin->user?->name }}"
                                            onclick="bukaBuktiIzin(this.dataset.bukti, this.dataset.nama)"
                                            title="Lihat bukti"
                                            class="inline-block overflow-hidden border border-gray-200 rounded-md dark:border-gray-600 hover:opacity-80">
                                            <img src="/storage/{{ $izin->foto }}" alt="Bukti izin"
                                                class="object-cover w-9 h-9">
                                        </button>
                                    </td>

                                    <td class="px-4 py-2.5 text-right">
                                        @if ($bisaKelola || $izin->user_id == auth()->id())
                                            <form method="POST" action="{{ route('izin.destroy', $izin) }}">
                                                @csrf
                                                <input type="hidden" name="password" class="izin-hapus-password">
                                                <button type="button" onclick="hapusIzin(this)"
                                                    class="text-[11px] font-medium text-gray-400 hover:text-red-600">
                                                    Hapus
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-[11px] text-gray-300">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $bisaKelola ? 6 : 5 }}" class="px-4 py-12 text-center">
                                        <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada data izin / sakit.</p>
                                        <p class="mt-1 text-xs text-gray-400">
                                            Klik <span class="font-medium text-gray-600">Tambah Izin</span> untuk menambahkan.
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
        <div id="izinModal"
            class="fixed inset-0 z-50 items-start justify-center hidden p-4 overflow-y-auto"
            style="background:rgba(17,24,39,.45)">
            <div
                class="w-full max-w-md p-5 mt-16 bg-white border border-gray-200 shadow-xl rounded-xl dark:bg-gray-800 dark:border-gray-700">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-white">Tambah Izin / Sakit</h3>
                        <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                            Bukti foto <span class="font-medium text-red-500">wajib</span> diunggah.
                        </p>
                    </div>
                    <button type="button" onclick="closeIzinModal()"
                        class="px-1 -mt-1 text-xl leading-none text-gray-400 hover:text-gray-700">&times;</button>
                </div>

                <form method="POST" action="{{ route('izin.store') }}" enctype="multipart/form-data"
                    class="mt-4 space-y-3">
                    @csrf

                    @if ($bisaKelola)
                        <div>
                            <label class="block text-[11px] font-medium text-gray-500 dark:text-gray-400">Karyawan</label>
                            <select name="user_id"
                                class="w-full px-2.5 py-2 mt-1 text-xs bg-white border border-gray-200 rounded-lg dark:bg-gray-900 dark:text-gray-200 dark:border-gray-700 focus:outline-none focus:border-gray-400">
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

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-medium text-gray-500 dark:text-gray-400">Mulai</label>
                            <input type="date" name="tanggal" required value="{{ old('tanggal', now()->format('Y-m-d')) }}"
                                class="w-full px-2.5 py-2 mt-1 text-xs bg-white border border-gray-200 rounded-lg dark:bg-gray-900 dark:text-gray-200 dark:border-gray-700 focus:outline-none focus:border-gray-400">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-gray-500 dark:text-gray-400">Selesai
                                <span class="font-normal text-gray-400">(opsional)</span></label>
                            <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}"
                                class="w-full px-2.5 py-2 mt-1 text-xs bg-white border border-gray-200 rounded-lg dark:bg-gray-900 dark:text-gray-200 dark:border-gray-700 focus:outline-none focus:border-gray-400">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-gray-500 dark:text-gray-400">Jenis</label>
                        <select name="jenis" required
                            class="w-full px-2.5 py-2 mt-1 text-xs bg-white border border-gray-200 rounded-lg dark:bg-gray-900 dark:text-gray-200 dark:border-gray-700 focus:outline-none focus:border-gray-400">
                            @foreach (\App\Models\Izin::labelJenisSemua() as $kode => $label)
                                <option value="{{ $kode }}" {{ old('jenis') === $kode ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-gray-500 dark:text-gray-400">Keterangan</label>
                        <textarea name="keterangan" rows="2" placeholder="Contoh: demam, surat dokter tanggal ..."
                            class="w-full px-2.5 py-2 mt-1 text-xs bg-white border border-gray-200 rounded-lg dark:bg-gray-900 dark:text-gray-200 dark:border-gray-700 focus:outline-none focus:border-gray-400">{{ old('keterangan') }}</textarea>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-gray-500 dark:text-gray-400">
                            Foto bukti <span class="text-red-500">*</span>
                        </label>
                        <input type="file" name="foto" accept="image/*" required
                            class="w-full px-2.5 py-2 mt-1 text-xs bg-white border border-gray-200 rounded-lg dark:bg-gray-900 dark:text-gray-200 dark:border-gray-700 file:mr-2 file:rounded file:border-0 file:bg-gray-100 file:px-2 file:py-1 file:text-[11px] file:text-gray-600">
                        <p class="mt-1 text-[10px] text-gray-400">JPG/PNG, maksimal 5 MB.</p>
                    </div>

                    @if ($errors->any())
                        <div class="px-2.5 py-2 text-[11px] text-red-600 border border-red-200 rounded-lg bg-red-50">
                            <ul class="pl-3 list-disc">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="flex items-center justify-end gap-2 pt-1">
                        <button type="button" onclick="closeIzinModal()"
                            class="px-3 py-2 text-xs font-medium text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-4 py-2 text-xs font-semibold text-white rounded-lg shadow-sm hover:opacity-90"
                            style="background-color:#2563eb;color:#ffffff;border:1px solid #1d4ed8">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal bukti izin / sakit --}}
    <div id="buktiIzinModal"
        class="fixed inset-0 z-50 items-center justify-center hidden p-4"
        style="background:rgba(17,24,39,.85)" onclick="if (event.target === this) tutupBuktiIzin()">
        <div class="relative w-full max-w-lg">
            <img id="buktiIzinImg" src="" alt="Bukti izin"
                class="object-contain w-full max-h-[75vh] bg-white rounded-xl shadow-2xl">
            <p id="buktiIzinCaption" class="mt-2 text-xs font-medium text-center text-white/80"></p>
            <button type="button" onclick="tutupBuktiIzin()"
                class="absolute flex items-center justify-center w-8 h-8 text-xl leading-none bg-white rounded-full shadow -right-2 -top-2 text-gray-700">&times;</button>
        </div>
    </div>

    <script>
    // Disimpan di window supaya tetap ada setelah navigasi Livewire (wire:navigate)
    window.bukaBuktiIzin = function (src, nama) {
        const modal = document.getElementById('buktiIzinModal');
        const gambar = document.getElementById('buktiIzinImg');
        const keterangan = document.getElementById('buktiIzinCaption');

        if (!modal || !gambar) return;

        gambar.src = src || '';
        if (keterangan) keterangan.textContent = nama ? 'Bukti izin — ' + nama : 'Bukti izin';

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };

    window.tutupBuktiIzin = function () {
        const modal = document.getElementById('buktiIzinModal');

        if (!modal) return;

        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };

    // Klik Hapus: minta kata sandi lewat SweetAlert, lalu kirim form
    window.hapusIzin = function (tombol) {
        const form = tombol.closest('form');
        if (!form) return;

        const kirim = function (password) {
            const input = form.querySelector('.izin-hapus-password');
            if (input) input.value = password || '';
            form.submit();
        };

        if (typeof Swal === 'undefined') {
            const password = window.prompt('Masukkan kata sandi Anda untuk menghapus data izin ini:');
            if (password) kirim(password);
            return;
        }

        Swal.fire({
            title: 'Hapus data izin?',
            text: 'Anda yakin? Data izin beserta foto buktinya akan dihapus permanen.',
            input: 'password',
            inputPlaceholder: 'Kata sandi Anda',
            showCancelButton: true,
            confirmButtonText: 'Hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            focusConfirm: false,
            inputValidator: function (nilai) {
                return nilai ? null : 'Kata sandi wajib diisi.';
            }
        }).then(function (hasil) {
            if (hasil.isConfirmed) kirim(hasil.value);
        });
    };

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') tutupBuktiIzin();
    });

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

    @if ($errors->hasAny(['user_id', 'tanggal', 'tanggal_selesai', 'jenis', 'keterangan', 'foto']))
        openIzinModal();
    @endif
</script>
</div>
