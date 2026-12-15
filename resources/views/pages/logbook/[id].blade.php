<?php

use function Livewire\Volt\{state, form, rules, usesFileUploads, mount, updated, with};
usesFileUploads();
state([
    'name' => '',
    'foto' => '',
    'keterangan' => '',
    'edit' => false,
    'id' => '',
    // Referensi logbook sebelumnya yang sedang dipakai + nilai sebelum dipakai
    'refTerpakai' => null,
    'refSebelumnya' => null,
]);

// Daftar referensi: judul-judul logbook lain milik user ini (terbaru dulu, unik per judul)
with(function () {
    $referensi = App\Models\Logbook::query()
        ->where('user_id', auth()->id())
        ->when($this->id, fn ($q) => $q->where('id', '!=', $this->id))
        ->orderByDesc('tanggal')
        ->orderByDesc('id')
        ->limit(60)
        ->get()
        ->filter(fn ($log): bool => trim((string) $log->name) !== '')
        ->unique(fn ($log): string => mb_strtolower(trim((string) $log->name)))
        ->take(25)
        ->map(fn ($log): array => [
            'id' => $log->id,
            'name' => trim((string) $log->name),
            'keterangan' => trim((string) $log->keterangan),
            'tanggal' => $log->tanggal
                ? Carbon\Carbon::parse($log->tanggal)->translatedFormat('d M Y')
                : '-',
        ])
        ->values();

    return ['referensi' => $referensi];
});

// Pakai judul + uraian dari logbook sebelumnya (foto tetap seperti semula)
$pakaiReferensi = function ($id) {
    $ref = App\Models\Logbook::query()
        ->where('user_id', auth()->id())
        ->when($this->id, fn ($q) => $q->where('id', '!=', $this->id))
        ->find($id);

    if (! $ref) {
        return;
    }

    $this->refSebelumnya = [
        'name' => $this->name,
        'keterangan' => $this->keterangan,
    ];
    $this->name = $ref->name;
    $this->keterangan = $ref->keterangan;
    $this->refTerpakai = [
        'name' => $ref->name,
        'tanggal' => $ref->tanggal
            ? Carbon\Carbon::parse($ref->tanggal)->translatedFormat('d F Y')
            : null,
    ];

    $this->resetValidation(['name', 'keterangan']);
};

// Kembalikan isian sebelum memakai referensi
$urungkanReferensi = function () {
    if (is_array($this->refSebelumnya)) {
        $this->name = $this->refSebelumnya['name'] ?? '';
        $this->keterangan = $this->refSebelumnya['keterangan'] ?? '';
    }

    $this->refTerpakai = null;
    $this->refSebelumnya = null;
};

mount(function ($id){
    $this->id = $id;
    $data = App\Models\Logbook::findOrFail($id);
    $this->name = $data->name;
    $this->foto = $data->foto;
    $this->keterangan = $data->keterangan;
    $this->tanggal = $data->tanggal;
});

rules([
    'name' => 'required|min:6',
    
    'keterangan' => 'required',
]);

updated([
    // Foto diganti -> mode edit (unggah bukti baru)
    'foto' => function () {
        $this->edit = true;
    },
]);

$simpan = function () {
    $data = $this->validate();
    $data['user_id'] = auth()->user()->id;
    $data['tanggal'] = $this->tanggal;
    
    if($this->edit){ 
        $this->validate(['foto' => 'required|image|max:3024']);      
        $data['foto'] = $this->foto->store('logbook', 'public');
    }

    $log = App\Models\Logbook::find($this->id);
    $log->update($data);
    session()->flash('success', 'logbook user berhasil disimpan');
    return $this->redirect('/logbook');
};
state([
    'tanggal' => ''
])->url();
?>


<x-layouts.app>
    @volt
        <div>
            {{-- Judul + tombol Kembali hanya untuk layar lebar, di HP navigasi lewat menu --}}
            <div class="hidden mt-16 bg-white shadow-xl sm:block only-screen">
                <div class="flex justify-between p-3">
                    <h2 class="text-xl font-semibold leading-tight text-gray-800">
                        Lihat / Edit Logbook
                    </h2>
                    <a href="/logbook" wire:navigate class="p-2 text-xs text-white rounded bg-slate-500">Kembali</a>
                </div>
            </div>

            <div class="flex justify-center p-3 mt-2">
                
                <form wire:submit="simpan" class="w-full max-w-lg">
                    @php
                        // Keterangan tanggal logbook (kolom tanggal bertipe date, mis. 2026-12-11)
                        $tanggalIsi = null;
                        $nilaiTanggal = $tanggal ?? null;

                        if ($nilaiTanggal instanceof \DateTimeInterface) {
                            $tanggalIsi = \Carbon\Carbon::parse($nilaiTanggal);
                        } elseif (is_string($nilaiTanggal) && trim($nilaiTanggal) !== '') {
                            $teksTanggal = trim($nilaiTanggal);

                            if (preg_match('/^\d{1,2}-\d{1,2}-\d{4}$/', $teksTanggal)) {
                                // format dari query string: d-m-Y
                                $tanggalIsi = \Carbon\Carbon::createFromFormat('d-m-Y', $teksTanggal);
                            } else {
                                try {
                                    $tanggalIsi = \Carbon\Carbon::parse($teksTanggal);
                                } catch (\Throwable $e) {
                                    $tanggalIsi = null;
                                }
                            }
                        }

                        $tanggalIsi = $tanggalIsi ?: now();
                    @endphp

                    <div class="mb-2 mt-5 flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-slate-400" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Tanggal</span>
                        <span class="text-sm font-semibold text-gray-800">
                            {{ $tanggalIsi->translatedFormat('l, d F Y') }}
                        </span>
                    </div>

                    {{-- Nama kegiatan + referensi judul logbook sebelumnya --}}
                    <div class="lb-ref-wrap mt-5" data-lb-ref>
                        <div class="lb-ref-kepala">
                            <label class="lb-ref-label" for="namaKegiatan">Nama kegiatan</label>
                            <span class="lb-ref-petunjuk">Ambil dari logbook sebelumnya</span>
                        </div>

                        <div class="lb-ref-relatif">
                            <div @class(['lb-ref-kotak', 'lb-ref-kotak-salah' => $errors->has('name')])>
                                <svg class="lb-ref-ikon" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                    fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>

                                <input id="namaKegiatan" type="text" wire:model="name" data-lb-input
                                    class="lb-ref-input" placeholder="Contoh: Visite pasien rawat inap" autocomplete="off"
                                    spellcheck="false">

                                <button type="button" class="lb-ref-tombol" data-lb-buka aria-expanded="false"
                                    aria-label="Ambil judul dan uraian dari logbook sebelumnya"
                                    title="Ambil dari logbook sebelumnya">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
                                        <path d="M3 3v5h5" />
                                        <path d="M12 8v4l3 2" />
                                    </svg>
                                </button>
                            </div>

                            <x-logbook-referensi :referensi="$referensi" />
                        </div>

                        @if ($refTerpakai)
                            <div class="lb-ref-catatan">
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <path d="M22 11.1V12a10 10 0 1 1-5.9-9.1" />
                                    <path d="M22 4 12 14.1l-3-3" />
                                </svg>
                                <span class="lb-ref-catatan-teks">
                                    Judul &amp; uraian diambil dari logbook
                                    <b>{{ $refTerpakai['tanggal'] ?? 'sebelumnya' }}</b>. Foto tidak berubah.
                                </span>
                                <button type="button" class="lb-ref-batal" wire:click="urungkanReferensi">Urungkan</button>
                            </div>
                        @endif
                    </div>
                    @error('name')
                        <span class="mt-2 text-xs text-red-500 error">{{ $message }}</span>
                    @enderror

                    <label for="dropzone-file"
                        class="flex items-center px-3 py-3 mx-auto mt-6 text-center bg-white border-2 border-dashed rounded-lg cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-gray-300"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg>

                        <h2 class="mx-3 text-gray-400">Foto Kegiatan</h2>

                        <input id="dropzone-file" onchange="" wire:model="foto" type="file" class="hidden" />
                    </label>
                    @if ($foto && $edit)
                        <img src="{{ str($foto->temporaryUrl())->replace('/livewire/preview-file/','/storage/tmp/') }}" class="object-cover w-full border-2"
                            alt="">
                            
                    @else
                        <img src="/storage/{{ $foto }}" class="w-full" alt="">
                    @endif
                    @error('foto')
                        <span class="mt-2 text-xs text-red-500 error">{{ $message }}</span>
                    @enderror

                    <div class="mt-6">
                        <div class="lb-ref-kepala">
                            <label class="lb-ref-label" for="keteranganLogbook">Uraian kegiatan</label>
                            <span class="lb-ref-petunjuk">Terisi otomatis dari referensi</span>
                        </div>

                        <div class="relative flex items-center">
                            <span class="absolute top-1">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 mx-3 text-gray-300"
                                    fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                            </span>

                            <textarea id="keteranganLogbook" wire:model="keterangan" data-lb-isi
                                class="block w-full py-3 text-gray-700 bg-white border rounded-lg min-h-32 px-11 focus:border-blue-400 focus:ring-blue-300 focus:outline-none focus:ring focus:ring-opacity-40"
                                placeholder="Tuliskan uraian kegiatan, hasil, atau catatan penting"></textarea>
                        </div>
                    </div>
                    @error('keterangan')
                        <span class="mt-2 text-xs text-red-500 error">{{ $message }}</span>
                    @enderror
                    <div class="mt-6">
                        <button type="submit"
                            class="w-full px-6 py-3 text-sm font-medium tracking-wide text-white capitalize transition-colors duration-300 transform bg-blue-500 rounded-lg hover:bg-blue-400 focus:outline-none focus:ring focus:ring-blue-300 focus:ring-opacity-50">
                            Edit & Simpan
                        </button>

                    </div>
                </form>
            </div>

        </div>
    @endvolt
</x-layouts.app>
