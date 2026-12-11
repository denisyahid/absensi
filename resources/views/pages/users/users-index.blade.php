{{-- <x-app-layout> --}}
<?php

use function Laravel\Folio\{middleware};
use function Livewire\Volt\{with, usesPagination, on, layout, state, updated};
layout('components.layouts.app');

// Wajib: mengaktifkan trait Livewire\WithPagination pada komponen ini.
// Tanpa ini, paginator tidak terikat ke state Livewire dan resetPage() tidak tersedia.
usesPagination();

on([
    'hapus' => function ($id) {
        $user = App\Models\User::findOrFail($id);
        $user->delete();
        return $this->redirect('/users', true);
    },
]);

state([
    'search' => '',
    'filter' => '',
])->url();

// Setiap kali pencarian / filter berubah, kembalikan ke halaman 1.
// Tanpa ini paginator tetap di halaman lama (sering kosong) sehingga
// tabel terlihat tidak berubah saat mencari.
updated([
    'search' => fn () => $this->resetPage(),
    'filter' => fn () => $this->resetPage(),
]);

with(function () {
    $users = App\Models\User::query();

    if (filled($this->search)) {
        $search = trim($this->search);

        // Dikelompokkan dalam satu closure supaya orWhere tidak "bocor"
        // dan tetap terikat (AND) dengan filter jabatan di bawah.
        $users->where(function ($query) use ($search) {
            $query->where('name', 'like', '%' . $search . '%')
                ->orWhere('email', 'like', '%' . $search . '%')
                ->orWhere('jabatan', 'like', '%' . $search . '%');
        });
    }

    if (filled($this->filter)) {
        $users->where('jabatan', $this->filter);
    }

    return [
        'users' => $users->latest()->paginate(10),
    ];
});

?>

{{-- Catatan penting: file ini adalah SATU komponen Volt utuh.
     Blok PHP di bagian atas adalah setup komponen, seluruh HTML di bawah adalah view-nya.
     Jangan membungkus template ini dengan direktif fragment Volt, karena isi halaman
     akan dirender sebagai komponen Livewire terpisah dari komponen yang memegang
     state search/filter -> URL berubah tapi tabel tidak ikut ter-refresh. --}}
<div wire:key="users-page" class="pt-20">
    <div class="flex flex-wrap items-center justify-between w-full gap-3 px-10 mt-6">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">
                Daftar Karyawan
            </h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Kelola data karyawan, pencarian dan filter jabatan.
            </p>
        </div>

        @if (auth()->user()->jabatan == 'manajemen')
            {{-- Tombol tambah -> route /users/tambah --}}
            <a href="/users/tambah" wire:navigate
                class="inline-flex items-center px-4 py-2 text-sm font-medium text-white transition-colors bg-blue-500 rounded-lg shadow-sm hover:bg-blue-600 focus:outline-none focus:ring focus:ring-blue-300 focus:ring-opacity-50">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Tambah Karyawan
            </a>
        @endif
    </div>
    @if (auth()->user()->jabatan == 'manajemen')
        <script>
            function hapus(id, name) {
                Swal.fire({
                    title: "Anda yakin?",
                    html: `<b>${name}</b> akan dihapus!`,
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#3085d6",
                    cancelButtonColor: "#d33",
                    confirmButtonText: "Ya, hapus!",
                    cancelButtonText: "Batal",
                    showLoaderOnConfirm: true,
                    allowOutsideClick: () => !Swal.isLoading(),
                    preConfirm: () => {
                        return new Promise((resolve) => {
                            Livewire.dispatch('hapus', [id]);
                            resolve();
                        });
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({
                            title: "Terhapus!",
                            html: `<b>${name}</b> berhasil dihapus.`,
                            icon: "success",
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                });
            }
        </script>


        <section class="container mx-auto">
            <div class="px-10 mt-6">
                <div class="flex items-center justify-between w-full gap-2 p-2">
                    <div class="flex w-1/2 gap-2">
                        <input type="text" name="search" wire:model.live.debounce.400ms="search"
                            class="w-full px-4 py-2 rounded-xl" placeholder="cari nama, email atau jabatan..."
                            id="search" autocomplete="off">

                        {{-- Tombol cadangan: kalau perlu, pencarian tetap bisa dipaksa tanpa refresh browser --}}
                        <button type="button" wire:click="$refresh"
                            class="px-3 py-2 text-xs text-white bg-blue-500 rounded-md whitespace-nowrap">
                            Cari
                        </button>
                    </div>

                    <select name="filter" wire:model.live="filter" class="w-1/2 px-4 py-2 rounded-xl" id="filter">
                        <option value="">Semua </option>
                        <option value="ranap">Ranap</option>
                        <option value="rawat_jalan">Rawat jalan</option>
                        <option value="farmasi">Farmasi</option>
                        <option value="administrasi">Administrasi</option>
                        <option value="igd">Igd</option>
                        <option value="lab">Lab</option>
                        <option value="radiologi">Radiologi</option>
                        <option value="cssd">Cssd</option>
                        <option value="ambulance">Supir Ambulance</option>
                        <option value="laundry">Laundry</option>
                        <option value="satpam">Satpam</option>
                        <option value="cs">Cleaning Service</option>
                        <option value="manajemen">Manajemen</option>
                    </select>
                </div>
                <p class="px-2 pb-2 text-xs text-gray-500 dark:text-gray-400">
                    @if ($users->total())
                        Menampilkan {{ $users->firstItem() }}&ndash;{{ $users->lastItem() }} dari
                        {{ $users->total() }} karyawan
                        <span wire:loading class="animate-pulse">&middot; memuat...</span>
                    @else
                        Tidak ada karyawan yang cocok dengan pencarian / filter.
                    @endif
                </p>
                <div class="overflow-hidden border rounded-lg dark:border-gray-700" wire:loading.class="opacity-50">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="px-4 py-3.5 text-sm font-normal text-left text-gray-500 dark:text-gray-400">
                                    Nama</th>
                                <th class="px-4 py-3.5 text-sm font-normal text-left text-gray-500 dark:text-gray-400">
                                    Email</th>
                                <th class="relative py-3.5 px-4"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200 dark:bg-gray-900"
                            wire:key="users-tbody-{{ md5($search . '|' . $filter . '|' . $users->currentPage()) }}">
                            @forelse ($users as $user)
                                <tr wire:key="user-row-{{ $user->id }}">
                                    <td class="px-4 py-4 text-sm font-medium text-gray-700">
                                        <div class="flex items-center gap-x-3">
                                            @if ($user->foto)
                                                <img class="object-cover w-10 h-10 rounded-full shrink-0"
                                                    src="/storage/{{ $user->foto }}" alt="{{ $user->name }}">
                                            @else
                                                <span
                                                    class="flex items-center justify-center w-10 h-10 text-sm font-semibold text-blue-600 bg-blue-100 rounded-full shrink-0 dark:bg-blue-900/40 dark:text-blue-300">
                                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                                </span>
                                            @endif
                                            <div>
                                                <h2 class="text-gray-800 dark:text-white">{{ $user->name }}</h2>
                                                <p class="mt-0.5">
                                                    <span
                                                        class="inline-flex px-2 py-0.5 text-xs font-medium text-yellow-700 bg-yellow-100 rounded-full dark:bg-yellow-500/10 dark:text-yellow-400">
                                                        {{ $user->jabatan ?: 'Belum ada jabatan' }}
                                                    </span>
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-gray-500 dark:text-gray-300">{{ $user->email }}
                                    </td>
                                    <td class="flex justify-start px-4 py-4 text-sm whitespace-nowrap">
                                        <a wire:navigate href="/users/{{ $user->id }}"
                                            class="text-gray-500 transition-colors duration-200 me-3 dark:hover:text-yellow-500 dark:text-gray-300 hover:text-yellow-500 focus:outline-none">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                                            </svg>
                                        </a>

                                        <button type="button"
                                            onclick="hapus({{ $user->id }}, '{{ $user->name }}')"
                                            class="text-red-500 hover:text-red-600 dark:text-gray-300 dark:hover:text-red-500">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none"
                                                viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                    d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="px-4 py-12 text-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 mx-auto text-gray-300 dark:text-gray-600"
                                        fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                                    </svg>

                                    @if (filled($search) || filled($filter))
                                        <p class="mt-3 text-sm font-medium text-gray-600 dark:text-gray-300">
                                            Tidak ada karyawan yang cocok
                                        </p>
                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                            Coba ubah kata kunci pencarian atau pilih jabatan lain.
                                        </p>
                                    @else
                                        <p class="mt-3 text-sm font-medium text-gray-600 dark:text-gray-300">
                                            Belum ada data karyawan
                                        </p>
                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                            Tambahkan karyawan pertama lewat tombol di bawah.
                                        </p>
                                    @endif

                                    @if (auth()->user()->jabatan == 'manajemen')
                                        <a href="/users/tambah" wire:navigate
                                            class="inline-flex items-center mt-4 px-3 py-2 text-xs font-medium text-white bg-blue-500 rounded-lg hover:bg-blue-600">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mr-1" fill="none"
                                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                            </svg>
                                            Tambah Karyawan
                                        </a>
                                    @endif
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-5" wire:key="users-pagination-{{ md5($search . '|' . $filter) }}">
                    {{ $users->links() }}
                </div>
            </div>
        </section>
    @else
        <section class="container mx-auto">
            <div class="w-full text-white bg-red-500">
                <div class="container flex items-center justify-between px-6 py-4 mx-auto">
                    <div class="flex">
                        <svg viewBox="0 0 40 40" class="w-6 h-6 fill-current">
                            <path
                                d="M20 3.36667C10.8167 3.36667 3.3667 10.8167 3.3667 20C3.3667 29.1833 10.8167 36.6333 20 36.6333C29.1834 36.6333 36.6334 29.1833 36.6334 20C36.6334 10.8167 29.1834 3.36667 20 3.36667ZM19.1334 33.3333V22.9H13.3334L21.6667 6.66667V17.1H27.25L19.1334 33.3333Z">
                            </path>
                        </svg>

                        <p class="mx-3">Anda Tidak Punya Akses.</p>
                    </div>

                    <button
                        class="p-1 transition-colors duration-300 transform rounded-md hover:bg-opacity-25 hover:bg-gray-600 focus:outline-none">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M6 18L18 6M6 6L18 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </button>
                </div>
            </div>
        </section>
    @endif
</div>
