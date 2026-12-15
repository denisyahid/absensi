<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component {
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>
<nav x-data="{ open: false }" @toggle-nav.window="open = !open"
    class="fixed top-0 z-50 w-full sm:bg-white sm:border-b sm:border-gray-100 dark:sm:bg-gray-800 dark:sm:border-gray-700">
    <!-- Primary Navigation Menu -->
    <div class="hidden px-4 mx-auto max-w-7xl sm:block sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="hidden sm:flex items-center shrink-0">
                    <a href="{{ route('dashboard') }}">
                        <x-application-logo class="block w-auto text-gray-800 fill-current h-9 dark:text-gray-200" />
                    </a>
                </div>

                @if (auth()->user()->jabatan != 'manajemen')
                    <!-- Dashboard absensi: bukan untuk manajemen -->
                    <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                        <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                            {{ __('Dashboard') }}
                        </x-nav-link>
                    </div>
                @endif


                @if (auth()->user()->jabatan == 'manajemen')
                    <!-- Daftar User: hanya manajemen -->
                    <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                        <x-nav-link :href="route('users')" :active="request()->routeIs('users')">
                            {{ __('Daftar User') }}
                        </x-nav-link>
                    </div>
                @endif

                <!-- Navigation Links -->
                {{-- <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link href="/jadwal" :active="request()->routeIs('jadwal')" >
                        {{ __('Jadwal') }}
                    </x-nav-link>
                </div> --}}
                @if (auth()->user()->jabatan == 'manajemen')
                    <!-- SPPD: hanya manajemen -->
                    <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                        <x-nav-link href="/rujukan" :active="request()->routeIs('rujukan')">
                            {{ __('SPPD') }}
                        </x-nav-link>
                    </div>
                @endif
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link href="/izin" :active="request()->routeIs('izin.index')">
                        {{ __('Izin / Sakit') }}
                    </x-nav-link>
                </div>

                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link href="/logbook" :active="request()->routeIs('logbook')">
                        {{ __('Logbook') }}
                    </x-nav-link>
                </div>

                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('laporan-jadwal')" :active="request()->routeIs('laporan-jadwal')">
                        {{ __('Laporan Jadwal') }}
                    </x-nav-link>
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button
                            class="inline-flex items-center gap-2 px-2 py-1.5 text-sm font-medium leading-4 text-gray-600 transition duration-150 ease-in-out bg-white border border-transparent rounded-lg dark:text-gray-300 dark:bg-gray-800 hover:text-gray-900 dark:hover:text-white focus:outline-none">
                            <div class="flex items-center gap-2"
                                x-data="{
                                    foto: @js(auth()->user()->foto ? '/storage/' . auth()->user()->foto : ''),
                                    nama: @js(auth()->user()->name),
                                }"
                                x-on:profile-updated.window="nama = $event.detail.name; foto = $event.detail.foto ? '/storage/' + $event.detail.foto : ''">

                                <template x-if="foto">
                                    <img :src="foto" :alt="nama"
                                        class="object-cover w-7 h-7 rounded-full ring-1 ring-gray-200 dark:ring-gray-600">
                                </template>

                                <template x-if="!foto">
                                    <span class="flex items-center justify-center w-7 h-7 text-[11px] font-semibold text-white rounded-full"
                                        style="background-color:#2563eb" x-text="nama.substring(0, 1).toUpperCase()"></span>
                                </template>

                                <span x-text="nama" class="max-w-[10rem] truncate"></span>
                            </div>

                            <div class="ms-1">
                                <svg class="w-4 h-4 fill-current" xmlns="http://www.w3.org/2000/svg"
                                    viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                        clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link href="{{ route('profile') }}">
                            Profil Saya
                        </x-dropdown-link>
                        <!-- Authentication -->
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="w-full text-start">
                                <x-dropdown-link>
                                    Keluar
                                </x-dropdown-link>
                            </button>
                        </form>


                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="flex items-center -me-2 sm:hidden">
                <button @click="open = ! open"
                    class="inline-flex items-center justify-center p-2 text-gray-400 transition duration-150 ease-in-out rounded-md dark:text-gray-500 hover:text-gray-500 dark:hover:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-900 focus:outline-none focus:bg-gray-100 dark:focus:bg-gray-900 focus:text-gray-500 dark:focus:text-gray-400">
                    <svg class="w-6 h-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{ 'hidden': open, 'inline-flex': !open }" class="inline-flex"
                            stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{ 'hidden': !open, 'inline-flex': open }" class="hidden" stroke-linecap="round"
                            stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{ 'block': open, 'hidden': !open }" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            @if (auth()->user()->jabatan != 'manajemen')
                <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    {{ __('Dashboard') }}
                </x-responsive-nav-link>
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200 dark:border-gray-600">
            <div class="flex items-center gap-3 px-4"
                x-data="{
                    foto: @js(auth()->user()->foto ? '/storage/' . auth()->user()->foto : ''),
                    nama: @js(auth()->user()->name),
                }"
                x-on:profile-updated.window="nama = $event.detail.name; foto = $event.detail.foto ? '/storage/' + $event.detail.foto : ''">

                <template x-if="foto">
                    <img :src="foto" :alt="nama"
                        class="object-cover w-10 h-10 rounded-full ring-1 ring-gray-200 dark:ring-gray-600">
                </template>

                <template x-if="!foto">
                    <span class="flex items-center justify-center w-10 h-10 text-sm font-semibold text-white rounded-full"
                        style="background-color:#2563eb" x-text="nama.substring(0, 1).toUpperCase()"></span>
                </template>

                <div class="min-w-0">
                    <div class="text-sm font-medium text-gray-800 dark:text-gray-200 truncate" x-text="nama"></div>
                    <div class="text-xs font-medium text-gray-500 truncate">{{ auth()->user()->email }}</div>
                </div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link href="{{ route('profile') }}">
                    Profil Saya
                </x-responsive-nav-link>
                <x-responsive-nav-link href="/izin">
                    {{ __('Izin / Sakit') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link href="/logbook">
                    {{ __('Logbook') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('laporan-jadwal')">
                    {{ __('Laporan Jadwal') }}
                </x-responsive-nav-link>
                @if (auth()->user()->jabatan == 'manajemen')
                    <x-responsive-nav-link href="/users">
                        {{ __('Daftar User') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link href="/rujukan">
                        {{ __('SPPD') }}
                    </x-responsive-nav-link>
                @endif
                <!-- Authentication -->
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-start">
                        <x-responsive-nav-link>
                            {{ __('Log Out') }}
                        </x-responsive-nav-link>
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>
