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
            'password.current_password' => 'Kata sandi tidak sesuai. Akun tidak dihapus.',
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
        <button type="button" x-data="{}"
            x-on:click="
                Swal.fire({
                    title: 'Hapus akun?',
                    text: 'Anda yakin? Seluruh data akun dan riwayat absensi akan dihapus permanen.',
                    input: 'password',
                    inputPlaceholder: 'Kata sandi Anda',
                    inputAttributes: { autocapitalize: 'off', autocorrect: 'off' },
                    showCancelButton: true,
                    confirmButtonText: 'Ya, hapus akun',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#6b7280',
                    focusConfirm: false,
                    inputValidator: (nilai) => nilai ? null : 'Kata sandi wajib diisi.'
                ).then((hasil) => {
                    if (hasil.isConfirmed) {
                        $wire.set('password', hasil.value).then(() => $wire.deleteUser());
                    }
                });
            "
            class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white rounded-lg shadow-sm hover:opacity-90"
            style="background-color:#e11d48;border:1px solid #be123c">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd"
                    d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z"
                    clip-rule="evenodd" />
            </svg>
            Hapus akun saya
        </button>

        @error('password')
            <p class="mt-2 text-[11px] font-medium" style="color:#be123c">{{ $message }}</p>
        @enderror
    </div>
</section>
