@php
    $penggunaNav = auth()->user();
    $manajemenNav = $penggunaNav && $penggunaNav->jabatan === 'manajemen';
@endphp

{{-- Navigasi HP: kartu profil + menu (hanya tampil di layar kecil) --}}
<div class="relative w-full max-w-sm mx-auto">
    <div class="flex overflow-hidden bg-white rounded-lg shadow-md dark:bg-gray-800">
        <div class="w-2 shrink-0 bg-gray-800 dark:bg-gray-900"></div>

        <div class="flex items-center flex-1 min-w-0 px-2 py-3">
            @if ($penggunaNav?->foto)
                <img class="object-cover w-20 h-20 border-2 border-gray-600 rounded-full shrink-0"
                    src="/storage/{{ $penggunaNav->foto }}" alt="Foto {{ $penggunaNav->name }}">
            @else
                <span
                    class="flex items-center justify-center flex-none text-xl font-semibold text-white rounded-full w-20 h-20"
                    style="background-color:#2563eb">
                    {{ $penggunaNav?->inisialNama() ?? '?' }}
                </span>
            @endif

            <div class="flex-1 min-w-0 mx-3">
                <p class="text-xl text-gray-900 truncate dark:text-gray-200">
                    {{ $penggunaNav?->name }}
                </p>
                <p class="text-gray-600 truncate dark:text-gray-200"
                    style="max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                    {{ $penggunaNav?->email }}
                </p>
                <p class="text-gray-600 truncate dark:text-gray-200">{{ $penggunaNav?->jabatan ?: '-' }}</p>
            </div>
        </div>

        <div class="flex items-center pr-2">
            <button type="button" onclick="document.getElementById('navDropMobile').classList.toggle('hidden')"
                class="inline-flex items-center justify-center p-2 text-gray-400 transition duration-150 ease-in-out rounded-md dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-900 focus:outline-none"
                aria-label="Menu navigasi">
                <svg class="w-5 h-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
            </button>
        </div>
    </div>

    {{-- Dropdown menu --}}
    <div id="navDropMobile"
        class="absolute left-0 right-0 z-50 hidden mt-2 overflow-hidden bg-white border border-gray-100 shadow-lg top-full rounded-xl dark:border-gray-700 dark:bg-gray-800">
        <nav class="p-2 space-y-0.5 text-xs">
            @unless ($manajemenNav)
                <a href="{{ route('dashboard') }}"
                    class="block px-3 py-2 text-gray-700 rounded-lg dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">
                    Dashboard
                </a>
            @endunless

            <a href="{{ route('izin.index') }}"
                class="block px-3 py-2 text-gray-700 rounded-lg dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">
                Izin / Sakit
            </a>

            <a href="/logbook"
                class="block px-3 py-2 text-gray-700 rounded-lg dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">
                Logbook
            </a>

            <a href="{{ route('laporan-jadwal') }}"
                class="block px-3 py-2 text-gray-700 rounded-lg dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">
                Laporan Jadwal
            </a>

            @if ($manajemenNav)
                <a href="/users"
                    class="block px-3 py-2 text-gray-700 rounded-lg dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">
                    Daftar User
                </a>

                <a href="/rujukan"
                    class="block px-3 py-2 text-gray-700 rounded-lg dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">
                    SPPD
                </a>
            @endif

            <div class="my-1 border-t border-gray-100 dark:border-gray-700"></div>

            <a href="{{ route('profile') }}"
                class="block px-3 py-2 text-gray-700 rounded-lg dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">
                Profil
            </a>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit"
                    class="w-full px-3 py-2 text-start text-gray-700 rounded-lg dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">
                    Keluar
                </button>
            </form>
        </nav>
    </div>
</div>
