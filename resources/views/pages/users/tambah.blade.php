<?php

use function Livewire\Volt\{state, rules, usesFileUploads};

usesFileUploads();

state([
    'name' => '',
    'email' => '',
    'jabatan' => '',
    'foto' => '',
    'nomor_hp' => '',
    'password' => '',
    'confirm_password' => '',
]);

rules([
    'name' => 'required|min:6',
    'email' => 'required|email|unique:users,email',
    'jabatan' => 'required',
    'foto' => 'required|image|max:1024',
    'nomor_hp' => 'required',
    'password' => 'required|min:6',
    'confirm_password' => 'required|same:password',
]);

$simpan = function () {
    $data = $this->validate();

    $data['password'] = Hash::make($data['password']);
    $data['foto'] = $this->foto->store('photos', 'public');

    App\Models\User::create($data);
    session()->flash('success', 'User berhasil ditambahkan');
    return $this->redirect('/users');
};

?>

{{-- Catatan: file ini halaman Folio (route otomatis /users/tambah).
     Halaman Folio WAJIB memakai direktif fragment volt; tanpa itu Volt melempar
     error "the directive is required when using Volt anonymous components in Folio pages".
     Karena komponennya fragment (bukan full-page component), layout dipasang lewat
     komponen layout app (bukan layout()).
     PENTING: jangan menulis token direktifnya (karakter @ diikuti "volt") maupun tag
     komponen layout di dalam komentar, karena precompiler Volt mengekstrak fragment
     memakai regex sehingga komentar bisa ikut terpotong dan view jadi rusak. --}}
<x-layouts.app>
    @volt
        <div class="max-w-3xl px-4 pt-24 pb-8 mx-auto sm:px-6 lg:px-8">

    {{-- Judul halaman --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-xl font-semibold text-gray-800 dark:text-gray-200">
                Tambah Karyawan
            </h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Lengkapi data di bawah untuk menambahkan karyawan baru.
            </p>
        </div>

        <a href="/users" wire:navigate
            class="inline-flex items-center px-3 py-2 text-xs font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-600 dark:hover:bg-gray-700">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24"
                stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            Kembali
        </a>
    </div>

    <form wire:submit="simpan"
        class="p-6 space-y-6 bg-white border border-gray-200 shadow-sm rounded-xl dark:bg-gray-900 dark:border-gray-700">

        {{-- Foto --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
            @if ($foto)
                <img src="{{ $foto->temporaryUrl() }}" alt="Preview foto"
                    class="object-cover w-24 h-24 rounded-full ring-2 ring-blue-500/40 shrink-0">
            @else
                <div
                    class="flex items-center justify-center w-24 h-24 text-gray-400 bg-gray-100 rounded-full dark:bg-gray-800 dark:text-gray-600 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </div>
            @endif

            <div class="flex-1 min-w-0">
                <label for="dropzone-file"
                    class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">Foto</label>

                <input id="dropzone-file" wire:model="foto" type="file" accept="image/*"
                    class="block w-full text-xs text-gray-600 dark:text-gray-400
                        file:mr-3 file:px-3 file:py-2 file:text-xs file:font-medium file:text-white
                        file:bg-blue-500 file:border-0 file:rounded-lg file:cursor-pointer hover:file:bg-blue-600">

                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Format gambar, maksimal 1 MB.</p>

                <span wire:loading wire:target="foto" class="text-xs text-gray-500 dark:text-gray-400">
                    Mengunggah...
                </span>

                @error('foto')
                    <span class="block mt-1 text-xs text-red-500">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            {{-- Nama --}}
            <div>
                <label for="name" class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">
                    Nama Lengkap
                </label>
                <input id="name" type="text" wire:model="name" placeholder="Nama lengkap"
                    class="block w-full px-3 py-2 text-sm text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-900 dark:text-gray-300 dark:border-gray-600 focus:border-blue-400 focus:ring focus:ring-blue-300 focus:ring-opacity-40 focus:outline-none">
                @error('name')
                    <span class="block mt-1 text-xs text-red-500">{{ $message }}</span>
                @enderror
            </div>

            {{-- Email --}}
            <div>
                <label for="email" class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">
                    Email
                </label>
                <input id="email" type="email" wire:model="email" placeholder="nama@email.com"
                    class="block w-full px-3 py-2 text-sm text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-900 dark:text-gray-300 dark:border-gray-600 focus:border-blue-400 focus:ring focus:ring-blue-300 focus:ring-opacity-40 focus:outline-none">
                @error('email')
                    <span class="block mt-1 text-xs text-red-500">{{ $message }}</span>
                @enderror
            </div>

            {{-- Jabatan --}}
            <div class="sm:col-span-2">
                <label for="jabatan" class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">
                    Jabatan
                </label>
                <select id="jabatan" wire:model="jabatan"
                    class="block w-full px-3 py-2 text-sm text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-900 dark:text-gray-300 dark:border-gray-600 focus:border-blue-400 focus:ring focus:ring-blue-300 focus:ring-opacity-40 focus:outline-none">
                    <option value="">Pilih jabatan</option>
                    <option value="dokter_umum">Dokter Umum</option>
                    <option value="dokter_spesialis">Dokter Spesialis</option>
                    <option value="it">IT</option>
                    <option value="farmasi">Farmasi</option>
                    <option value="rawat_jalan">Rawat Jalan</option>
                    <option value="rekam_medis">Rekam Medis</option>
                    <option value="administrasi">Administrasi</option>
                    <option value="gizi">Gizi</option>
                    <option value="kesling">Kesling</option>
                    <option value="ranap">Ranap</option>
                    <option value="igd">Igd</option>
                    <option value="lab">Lab</option>
                    <option value="radiologi">Radiologi</option>
                    <option value="cssd">Cssd</option>
                    <option value="ambulan">Supir Ambulan</option>
                    <option value="laundry">Laundry</option>
                    <option value="satpam">Satpam</option>
                    <option value="cs">Cleaning Service</option>
                    <option value="manajemen">Manajemen</option>
                </select>
                @error('jabatan')
                    <span class="block mt-1 text-xs text-red-500">{{ $message }}</span>
                @enderror
            </div>

            {{-- Nomor HP --}}
            <div>
                <label for="nomor_hp" class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">
                    Nomor Handphone
                </label>
                <input id="nomor_hp" type="tel" wire:model="nomor_hp" placeholder="08xxxxxxxxxx"
                    class="block w-full px-3 py-2 text-sm text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-900 dark:text-gray-300 dark:border-gray-600 focus:border-blue-400 focus:ring focus:ring-blue-300 focus:ring-opacity-40 focus:outline-none">
                @error('nomor_hp')
                    <span class="block mt-1 text-xs text-red-500">{{ $message }}</span>
                @enderror
            </div>

            {{-- Password --}}
            <div>
                <label for="password" class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">
                    Password
                </label>
                <input id="password" type="password" wire:model="password" placeholder="Minimal 6 karakter"
                    class="block w-full px-3 py-2 text-sm text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-900 dark:text-gray-300 dark:border-gray-600 focus:border-blue-400 focus:ring focus:ring-blue-300 focus:ring-opacity-40 focus:outline-none">
                @error('password')
                    <span class="block mt-1 text-xs text-red-500">{{ $message }}</span>
                @enderror
            </div>

            {{-- Konfirmasi Password --}}
            <div class="sm:col-span-2">
                <label for="confirm_password"
                    class="block mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">
                    Konfirmasi Password
                </label>
                <input id="confirm_password" type="password" wire:model="confirm_password"
                    placeholder="Ulangi password"
                    class="block w-full px-3 py-2 text-sm text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-900 dark:text-gray-300 dark:border-gray-600 focus:border-blue-400 focus:ring focus:ring-blue-300 focus:ring-opacity-40 focus:outline-none">
                @error('confirm_password')
                    <span class="block mt-1 text-xs text-red-500">{{ $message }}</span>
                @enderror
            </div>
        </div>

        {{-- Aksi --}}
        <div
            class="flex flex-col-reverse gap-2 pt-4 border-t border-gray-100 sm:flex-row sm:justify-end dark:border-gray-800">
            <a href="/users" wire:navigate
                class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-600 dark:hover:bg-gray-700">
                Batal
            </a>

            <button type="submit" wire:loading.attr="disabled" wire:target="simpan"
                class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-white bg-blue-500 rounded-lg hover:bg-blue-600 focus:outline-none focus:ring focus:ring-blue-300 focus:ring-opacity-50 disabled:opacity-60">
                <svg wire:loading wire:target="simpan" class="w-4 h-4 mr-2 animate-spin" viewBox="0 0 24 24"
                    fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                        stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                Simpan
            </button>
        </div>
    </form>
        </div>
    @endvolt
</x-layouts.app>
