<?php

use function Livewire\Volt\{with, usesFileUploads, on, layout, state, mount};
use Carbon\Carbon;
layout('components.layouts.app');
usesFileUploads();
Carbon::setLocale('id');
$data = App\Models\Absen::whereUserId(auth()->user()->id)
    ->latest()
    ->first();

if ($data && $data->jam_masuk) {
    if ($data->jam_pulang) {
        // Absen lama yang sudah lengkap (masuk & pulang) -> mulai absen baru hari ini
        if ($data->foto_masuk && $data->foto_pulang && $data->updated_at->toDateString() !== now()->toDateString()) {
            $data = null;
        }
    } elseif (! $data->masihBisaDipulangkan()) {
        // Absen masuk kemarin yang belum dipulangkan dan bukan shift malam:
        // tidak boleh dilanjutkan, supaya tidak "masuk sekarang lalu pulang besok"
        $data = null;
    }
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

$capture = function ($data, $keterangan = null) {
    // Mode izin: foto surat/bukti disimpan sebagai data izin, bukan absensi
    if (array_key_exists($this->selectedShift, $this->jenisIzin)) {
        // Keterangan dikirim dari input di atas kamera (biar tidak bergantung sync Livewire)
        if ($keterangan !== null) {
            $this->izinKeterangan = trim((string) $keterangan);
        }

        return $this->simpanIzinKamera($data);
    }

    // Guard absen pulang: absen masuk kemarin tidak boleh dipulangkan hari ini,
    // kecuali shift malam / shift lintas hari yang masih berjalan.
    $barisAktif = null;

    if ($this->status == 'pulang') {
        $barisAktif = $this->data ? App\Models\Absen::find($this->data->id) : null;

        if (! $barisAktif || ! $barisAktif->masihBisaDipulangkan()) {
            session()->flash('error', 'Absen pulang ditolak. Absen masuk tercatat pada ' . ($barisAktif ? $barisAktif->tanggalMasukTampil() : 'tanggal sebelumnya') . '. Absen pulang hanya bisa dilakukan pada hari yang sama, kecuali shift malam. Silakan lakukan absen masuk terlebih dahulu.');

            return $this->redirect('/dashboard');
        }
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

        // Pakai baris absen yang sudah divalidasi di atas (bukan asal baris terakhir)
        $data = $barisAktif;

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

$masuklagi = function () {
    $this->data = null;
    $this->masuk = false;
    $this->pulang = false;
    $this->status = 'masuk';
};
?>

<div >
    <div class="relative w-full overflow-hidden bg-slate-200 pt-0 sm:pt-16">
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
            @if ($selectedShift && array_key_exists($selectedShift, $jenisIzin) && !$masuk)
                {{-- Mode izin: keterangan menggantikan kartu Masuk/Pulang, posisinya di atas kamera --}}
                <div class="flex mt-2 overflow-hidden bg-white border-2 border-purple-500 rounded-lg shadow dark:bg-gray-800">
                    <div class="flex items-center justify-center w-8 text-white bg-purple-600">📄</div>
                    <div class="flex-1 px-2 py-1">
                        <p class="text-sm font-semibold text-purple-700 dark:text-purple-300">
                            {{ $jenisIzin[$selectedShift] }}
                        </p>

                        <input type="text" id="izinKeteranganInput" wire:model="izinKeterangan"
                            oninput="sembunyikanPesanIzin()"
                            placeholder="Keterangan: contoh demam / surat dokter"
                            class="w-full px-2 py-1 mt-1 text-xs text-gray-800 border border-gray-300 rounded dark:bg-gray-900 dark:text-gray-200">

                        <p id="izinKeteranganPesan" class="hidden text-[11px] font-semibold text-red-500">
                            Keterangan wajib diisi dulu, baru tekan tombol kamera.
                        </p>

                        @error('izinKeterangan')
                            <span class="block text-[11px] font-semibold text-red-500">{{ $message }}</span>
                        @enderror

                        <p class="mt-1 text-[10px] text-gray-500 dark:text-gray-400">
                            Tekan tombol kamera di bawah untuk foto surat sakit / bukti keperluan.
                        </p>
                    </div>
                </div>
            @elseif ($izinHariIni)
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
            @elseif ($selectedShift)
                @php
                    // Ringkasan kartu Masuk / Pulang
                    $jamMasukShift = $shiftTime[$selectedShift][0] ?? '-';
                    $jamPulangShift = $shiftTime[$selectedShift][1] ?? '-';

                    $tanggalMasuk = $masuk ? $masuk->translatedFormat('l, d F Y') : null;
                    $pukulMasuk = $masuk ? $masuk->format('H:i') : null;
                    $tanggalPulang = $pulang ? $pulang->translatedFormat('l, d F Y') : null;
                    $pukulPulang = $pulang ? $pulang->format('H:i') : null;

                    $warnaMasuk = ! $masuk
                        ? '#e11d48'
                        : ($data && $data->telat ? '#f59e0b' : '#2563eb');
                    $warnaPulang = ! $pulang
                        ? '#e11d48'
                        : ($data && $data->pulang_awal ? '#f59e0b' : '#2563eb');
                @endphp

                <div class="absen-grid">
                    {{-- Kartu Masuk --}}
                    <div class="absen-kartu {{ $status == 'masuk' ? 'absen-kartu-aktif' : '' }}">
                        <span class="absen-aksen" style="background-color: {{ $warnaMasuk }}"></span>

                        <div class="absen-isi">
                            <div class="absen-kepala">
                                <p class="absen-label">Masuk</p>
                                @if ($data && $data->foto_masuk)
                                    <img class="absen-foto" src="/storage/{{ $data->foto_masuk }}"
                                        alt="Foto absen masuk">
                                @endif
                            </div>

                            <p class="absen-shift">{{ $jamMasukShift }}</p>

                            @if ($masuk)
                                <p class="absen-jam">{{ $pukulMasuk }}</p>
                                <p class="absen-tanggal">{{ $tanggalMasuk }}</p>

                                @if ($data && $data->telat)
                                    <span class="absen-chip absen-chip-telat">Telat {{ $data->telat }}</span>
                                @endif
                            @else
                                <p class="absen-belum">Belum tap</p>
                            @endif
                        </div>
                    </div>

                    {{-- Kartu Pulang --}}
                    <div class="absen-kartu {{ $status == 'pulang' ? 'absen-kartu-aktif' : '' }}">
                        <span class="absen-aksen" style="background-color: {{ $warnaPulang }}"></span>

                        <div class="absen-isi">
                            <div class="absen-kepala">
                                <p class="absen-label">Pulang</p>
                                @if ($data && $data->foto_pulang)
                                    <img class="absen-foto" src="/storage/{{ $data->foto_pulang }}"
                                        alt="Foto absen pulang">
                                @endif
                            </div>

                            <p class="absen-shift">{{ $jamPulangShift }}</p>

                            @if ($pulang)
                                <p class="absen-jam">{{ $pukulPulang }}</p>
                                <p class="absen-tanggal">{{ $tanggalPulang }}</p>

                                @if ($data && $data->pulang_awal)
                                    <span class="absen-chip absen-chip-awal">Pulang awal {{ $data->pulang_awal }}</span>
                                @endif
                            @else
                                <p class="absen-belum">Belum tap</p>
                            @endif
                        </div>
                    </div>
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



        @if (session()->has('error'))
            <script>
                Swal.fire({
                    title: "Absen Ditolak",
                    text: @js(session('error')),
                    icon: "error"
                });
            </script>
        @endif
    </div>
    <script>
        // setWebcamSize();
       </script>

    {{-- Style kamera: di dalam root agar tetap ikut saat navigasi SPA --}}
    <style>
        #camera video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Kartu Masuk & Pulang: 2 kolom kiri-kanan, ringkas */
        .absen-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin: 8px 8px 0 0;
        }

        .absen-kartu {
            display: flex;
            overflow: hidden;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .05);
        }

        .absen-kartu-aktif {
            box-shadow: 0 0 0 2px #cbd5e1;
        }

        .absen-aksen {
            flex: 0 0 auto;
            width: 4px;
        }

        .absen-isi {
            flex: 1 1 auto;
            min-width: 0;
            padding: 8px 10px;
        }

        .absen-kepala {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 6px;
        }

        .absen-label {
            margin: 0;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .absen-foto {
            flex: 0 0 auto;
            width: 24px;
            height: 24px;
            border: 1px solid #e5e7eb;
            border-radius: 9999px;
            object-fit: cover;
        }

        .absen-shift {
            margin: 2px 0 0;
            font-size: 14px;
            font-weight: 800;
            line-height: 1.2;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
        }

        .absen-jam {
            margin: 0;
            font-size: 12px;
            font-weight: 700;
            color: #334155;
            font-variant-numeric: tabular-nums;
        }

        .absen-tanggal {
            margin: 0;
            font-size: 10px;
            line-height: 1.3;
            color: #64748b;
        }

        .absen-belum {
            margin: 0;
            font-size: 12px;
            font-weight: 600;
            color: #9ca3af;
        }

        .absen-chip {
            display: inline-block;
            margin-top: 4px;
            padding: 1px 6px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: 700;
            line-height: 1.5;
        }

        .absen-chip-telat {
            background: #fef3c7;
            color: #b45309;
        }

        .absen-chip-awal {
            background: #ffedd5;
            color: #c2410c;
        }

        @media (prefers-color-scheme: dark) {
            .absen-kartu {
                background: #1f2937;
                border-color: #374151;
            }

            .absen-kartu-aktif {
                box-shadow: 0 0 0 2px #475569;
            }

            .absen-shift {
                color: #f3f4f6;
            }

            .absen-jam {
                color: #e5e7eb;
            }

            .absen-tanggal {
                color: #9ca3af;
            }

            .absen-foto {
                border-color: #4b5563;
            }
        }
    </style>
</div>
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

            // Sembunyikan pesan wajib keterangan saat user mulai mengetik
            window.sembunyikanPesanIzin = function () {
                const pesan = document.getElementById('izinKeteranganPesan');
                const input = document.getElementById('izinKeteranganInput');

                if (pesan) {
                    pesan.classList.add('hidden');
                }

                if (input) {
                    input.classList.remove('border-red-500');
                }
            };

            // Tombol kamera memanggil fungsi ini.
            // Pada mode izin, tombol kamera sekaligus menjadi tombol simpan:
            // keterangan wajib diisi dulu, baru foto diambil dan data disimpan.
            window.takeSnapshot = function () {
                const inputKeterangan = document.getElementById('izinKeteranganInput');
                let keterangan = null;

                if (inputKeterangan) {
                    keterangan = inputKeterangan.value;

                    if (keterangan.trim().length < 3) {
                        const pesan = document.getElementById('izinKeteranganPesan');
                        inputKeterangan.classList.add('border-red-500');

                        if (pesan) {
                            pesan.classList.remove('hidden');
                        }

                        inputKeterangan.focus();

                        return; // jangan ambil foto sebelum keterangan diisi
                    }
                }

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
                        komponen.capture(data_uri, keterangan);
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
