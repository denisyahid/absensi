<x-layouts.app>
    <div class="min-h-screen pt-20" style="padding-top:5rem">
        <div class="px-4 pb-12 mx-auto max-w-5xl sm:px-6 lg:px-8">

            {{-- Judul halaman --}}
            <div class="flex flex-col gap-2 mb-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-semibold tracking-tight text-gray-900 dark:text-white">Profil Saya</h1>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Kelola foto profil, data akun, dan kata sandi Anda.
                    </p>
                </div>

                <a href="{{ url()->previous() }}"
                    class="inline-flex items-center gap-1.5 self-start text-xs font-medium text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 sm:self-auto">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd"
                            d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z"
                            clip-rule="evenodd" />
                    </svg>
                    Kembali
                </a>
            </div>

            {{-- Kartu ringkas: avatar + identitas --}}
            <div class="flex items-center gap-3 p-4 mb-5 bg-white border border-gray-200 rounded-xl sm:p-5 dark:border-gray-700 dark:bg-gray-800">
                @if (auth()->user()->foto)
                    <img src="/storage/{{ auth()->user()->foto }}" alt="Foto profil"
                        class="object-cover w-12 h-12 rounded-full ring-1 ring-gray-200 dark:ring-gray-600">
                @else
                    <div class="flex items-center justify-center w-12 h-12 text-base font-semibold text-white rounded-full"
                        style="background-color:#2563eb">
                        {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                    </div>
                @endif

                <div class="min-w-0">
                    <p class="text-sm font-semibold text-gray-900 truncate dark:text-white">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-gray-500 truncate dark:text-gray-400">
                        {{ auth()->user()->jabatan ?: 'Karyawan' }}
                        <span class="mx-1 text-gray-300">·</span>
                        {{ auth()->user()->email }}
                    </p>
                </div>
            </div>

            {{-- Form --}}
            <div class="grid gap-5 lg:grid-cols-5">
                <div class="lg:col-span-3">
                    <livewire:profile.update-profile-information-form />
                </div>

                <div class="space-y-5 lg:col-span-2">
                    <livewire:profile.update-password-form />
                    <livewire:profile.delete-user-form />
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
