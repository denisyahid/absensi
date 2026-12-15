<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $password = '';

    /**
     * Pesan validasi (Bahasa Indonesia).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.required' => 'Kata sandi wajib diisi untuk menghapus akun.',
            'password.current_password' => 'Kata sandi tidak sesuai.',
        ];
    }

    /**
     * Hapus akun pengguna yang sedang login.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => ['required', 'string', 'current_password'],
        ]);

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<section class="overflow-hidden bg-white border rounded-xl border-rose-200 dark:border-rose-900 dark:bg-gray-800">
    <header class="px-5 py-4 border-b border-rose-100 sm:px-6 dark:border-rose-900">
        <h2 class="text-sm font-semibold" style="color:#be123c">Hapus Akun</h2>
        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
            Setelah dihapus, seluruh data akun dan riwayat absensi tidak bisa dikembalikan.
        </p>
    </header>

    <div class="p-5 sm:p-6">
        <button type="button" x-data=""
            x-on:click.prevent="$dispatch('open-modal', 'konfirmasi-hapus-akun')"
            class="px-4 py-2 text-xs font-semibold text-white rounded-lg shadow-sm hover:opacity-90"
            style="background-color:#e11d48;border:1px solid #be123c">
            Hapus akun saya
        </button>
    </div>

    <x-modal name="konfirmasi-hapus-akun" :show="$errors->isNotEmpty()" focusable>
        <form wire:submit="deleteUser" class="p-6">
            <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">
                Yakin ingin menghapus akun?
            </h2>

            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                Tindakan ini permanen. Masukkan kata sandi Anda untuk konfirmasi.
            </p>

            <div class="mt-4">
                <label for="hapus_akun_password" class="sr-only">Kata sandi</label>
                <input wire:model="password" id="hapus_akun_password" type="password" placeholder="Kata sandi"
                    autocomplete="current-password"
                    class="w-full px-3 py-2 text-sm text-gray-800 bg-white border border-gray-200 rounded-lg dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-gray-400 focus:outline-none">

                @error('password')
                    <p class="mt-1 text-[11px] text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end gap-2 mt-5">
                <button type="button" x-on:click="$dispatch('close')"
                    class="px-3 py-2 text-xs font-medium text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200">
                    Batal
                </button>

                <button type="submit" wire:loading.attr="disabled" wire:target="deleteUser"
                    class="px-3 py-2 text-xs font-semibold text-white rounded-lg shadow-sm hover:opacity-90 disabled:opacity-60"
                    style="background-color:#e11d48;border:1px solid #be123c">
                    Ya, hapus akun
                </button>
            </div>
        </form>
    </x-modal>
</section>
