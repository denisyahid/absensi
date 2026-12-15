<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Component;

new class extends Component
{
    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $tersimpan = false;

    /**
     * Pesan validasi (Bahasa Indonesia).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Ulangi kata sandi baru tidak sama.',
            'password_confirmation.required' => 'Ulangi kata sandi baru wajib diisi.',
        ];
    }

    /**
     * Nama field pada pesan validasi.
     *
     * @return array<string, string>
     */
    public function validationAttributes(): array
    {
        return [
            'current_password' => 'kata sandi saat ini',
            'password' => 'kata sandi baru',
            'password_confirmation' => 'ulangi kata sandi baru',
        ];
    }

    /**
     * Perbarui kata sandi pengguna yang sedang login.
     */
    public function updatePassword(): void
    {
        $validated = $this->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = Auth::user();
        $user->password = Hash::make($validated['password']);
        $user->save();

        $this->reset('current_password', 'password', 'password_confirmation');
        $this->resetErrorBag();
        $this->tersimpan = true;

        $this->dispatch('password-updated');
    }
}; ?>

<section class="overflow-hidden bg-white border border-gray-200 rounded-xl dark:border-gray-700 dark:bg-gray-800">
    <header class="px-5 py-4 border-b border-gray-100 sm:px-6 dark:border-gray-700">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Kata Sandi</h2>
        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
            Gunakan kata sandi minimal 8 karakter agar akun tetap aman.
        </p>
    </header>

    <form wire:submit="updatePassword" class="p-5 space-y-4 sm:p-6" autocomplete="off">
        {{-- Kata sandi saat ini --}}
        <div x-data="{ tampil: false }">
            <label for="current_password" class="block text-[11px] font-medium text-gray-500 dark:text-gray-400">
                Kata sandi saat ini
            </label>
            <div class="relative mt-1">
                <input wire:model="current_password" id="current_password" :type="tampil ? 'text' : 'password'"
                    autocomplete="current-password"
                    class="w-full py-2 pl-3 pr-16 text-sm text-gray-800 bg-white border border-gray-200 rounded-lg dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-gray-400 focus:outline-none">
                <button type="button" @click="tampil = !tampil"
                    class="absolute inset-y-0 right-0 px-3 text-[10px] font-medium text-gray-400 hover:text-gray-700"
                    x-text="tampil ? 'Sembunyikan' : 'Lihat'">Lihat</button>
            </div>
            @error('current_password')
                <p class="mt-1 text-[11px] text-red-500">{{ $message }}</p>
            @enderror
        </div>

        {{-- Kata sandi baru --}}
        <div x-data="{ tampil: false }">
            <label for="password" class="block text-[11px] font-medium text-gray-500 dark:text-gray-400">
                Kata sandi baru
            </label>
            <div class="relative mt-1">
                <input wire:model="password" id="password" :type="tampil ? 'text' : 'password'"
                    autocomplete="new-password"
                    class="w-full py-2 pl-3 pr-16 text-sm text-gray-800 bg-white border border-gray-200 rounded-lg dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-gray-400 focus:outline-none">
                <button type="button" @click="tampil = !tampil"
                    class="absolute inset-y-0 right-0 px-3 text-[10px] font-medium text-gray-400 hover:text-gray-700"
                    x-text="tampil ? 'Sembunyikan' : 'Lihat'">Lihat</button>
            </div>
            @error('password')
                <p class="mt-1 text-[11px] text-red-500">{{ $message }}</p>
            @enderror
        </div>

        {{-- Ulangi kata sandi baru --}}
        <div x-data="{ tampil: false }">
            <label for="password_confirmation" class="block text-[11px] font-medium text-gray-500 dark:text-gray-400">
                Ulangi kata sandi baru
            </label>
            <div class="relative mt-1">
                <input wire:model="password_confirmation" id="password_confirmation"
                    :type="tampil ? 'text' : 'password'" autocomplete="new-password"
                    class="w-full py-2 pl-3 pr-16 text-sm text-gray-800 bg-white border border-gray-200 rounded-lg dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-gray-400 focus:outline-none">
                <button type="button" @click="tampil = !tampil"
                    class="absolute inset-y-0 right-0 px-3 text-[10px] font-medium text-gray-400 hover:text-gray-700"
                    x-text="tampil ? 'Sembunyikan' : 'Lihat'">Lihat</button>
            </div>
            @error('password_confirmation')
                <p class="mt-1 text-[11px] text-red-500">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-end gap-3 pt-1">
            @if ($tersimpan)
                <span class="text-[11px] font-medium" style="color:#16a34a">Kata sandi berhasil diubah.</span>
            @endif

            <button type="submit" wire:loading.attr="disabled" wire:target="updatePassword"
                class="px-4 py-2 text-xs font-semibold text-white rounded-lg shadow-sm hover:opacity-90 disabled:opacity-60"
                style="background-color:#2563eb;border:1px solid #1d4ed8">
                <span wire:loading.remove wire:target="updatePassword">Perbarui kata sandi</span>
                <span wire:loading wire:target="updatePassword">Menyimpan…</span>
            </button>
        </div>
    </form>
</section>
