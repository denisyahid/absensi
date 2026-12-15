<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $email = '';

    public string $nomor_hp = '';

    /** Foto baru yang sedang diunggah (belum disimpan). */
    public $foto = null;

    public bool $tersimpan = false;

    public function mount(): void
    {
        $user = Auth::user();

        $this->name = (string) $user->name;
        $this->email = (string) $user->email;
        $this->nomor_hp = (string) ($user->nomor_hp ?? '');
    }

    /**
     * Pesan validasi (Bahasa Indonesia).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid (contoh: nama@email.com).',
            'email.max' => 'Alamat email maksimal 255 karakter.',
            'email.unique' => 'Alamat email ini sudah dipakai akun lain.',
            'nomor_hp.max' => 'Nomor HP maksimal 20 karakter.',
            'nomor_hp.regex' => 'Nomor HP hanya boleh berisi angka, spasi, tanda +, -, dan kurung.',
            'foto.image' => 'Berkas yang dipilih harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 5 MB.',
            'foto.uploaded' => 'Foto gagal diunggah. Pastikan ukurannya tidak lebih dari 5 MB.',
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
            'name' => 'nama lengkap',
            'email' => 'alamat email',
            'nomor_hp' => 'nomor HP',
            'foto' => 'foto profil',
        ];
    }

    /**
     * Perbarui data profil pengguna yang sedang login.
     */
    public function simpan(): void
    {
        $user = Auth::user();

        $this->name = trim($this->name);
        $this->email = Str::lower(trim($this->email));
        $this->nomor_hp = trim($this->nomor_hp);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($user->id)],
            'nomor_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]*$/'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->nomor_hp = ($validated['nomor_hp'] ?? '') !== '' ? $validated['nomor_hp'] : null;

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($this->foto) {
            $path = $this->foto->store('foto', 'public');

            if ($path) {
                if ($user->foto) {
                    Storage::disk('public')->delete($user->foto);
                }

                $user->foto = $path;
            }
        }

        $user->save();

        $this->reset('foto');
        $this->resetErrorBag();
        $this->tersimpan = true;

        $this->dispatch('profile-updated', name: $user->name, foto: $user->foto);
    }

    /**
     * Kirim ulang email verifikasi (dipakai bila model User memakai MustVerifyEmail).
     */
    public function sendVerification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        session()->flash('status', 'verification-link-sent');
    }

    /**
     * Hapus foto profil yang tersimpan.
     */
    public function hapusFoto(): void
    {
        $user = Auth::user();

        if ($user->foto) {
            Storage::disk('public')->delete($user->foto);
        }

        $user->foto = null;
        $user->save();

        $this->tersimpan = true;

        $this->dispatch('profile-updated', name: $user->name, foto: null);
    }
}; ?>

<section class="overflow-hidden bg-white border border-gray-200 rounded-xl dark:border-gray-700 dark:bg-gray-800">
    <header class="px-5 py-4 border-b border-gray-100 sm:px-6 dark:border-gray-700">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Informasi Akun</h2>
        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
            Perbarui foto profil, nama, email, dan nomor HP Anda.
        </p>
    </header>

    <form wire:submit="simpan" class="p-5 space-y-5 sm:p-6">
        {{-- ================= FOTO PROFIL ================= --}}
        <div class="flex items-center gap-4">
            <div class="relative flex-none">
                @if ($foto)
                    <img src="{{ $foto->temporaryUrl() }}" alt="Pratinjau foto profil"
                        class="object-cover w-20 h-20 border-2 border-white rounded-full shadow ring-1 ring-gray-200 dark:ring-gray-600">
                @elseif (auth()->user()->foto)
                    <img src="/storage/{{ auth()->user()->foto }}" alt="Foto profil {{ auth()->user()->name }}"
                        class="object-cover w-20 h-20 border-2 border-white rounded-full shadow ring-1 ring-gray-200 dark:ring-gray-600">
                @else
                    <div class="flex items-center justify-center w-20 h-20 text-2xl font-semibold text-white rounded-full shadow"
                        style="background-color:#2563eb">
                        {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                    </div>
                @endif

                <label for="foto"
                    class="absolute bottom-0 right-0 flex items-center justify-center w-7 h-7 text-white rounded-full shadow cursor-pointer"
                    style="background-color:#2563eb" title="Ganti foto">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                        <path
                            d="M4 5a2 2 0 00-2 2v8a2 2 0 002 2h12a2 2 0 002-2V7a2 2 0 00-2-2h-1.586l-1-1.414A2 2 0 0011.586 3H8.414a2 2 0 00-1.828 1.586L6.586 5H4zm6 3a4 4 0 100 8 4 4 0 000-8z" />
                    </svg>
                </label>

                <input wire:model="foto" id="foto" type="file" accept="image/*" class="hidden">
            </div>

            <div class="min-w-0 text-xs">
                <p class="font-medium text-gray-700 dark:text-gray-200">Foto profil</p>
                <p class="mt-0.5 text-gray-400">JPG, PNG, atau WEBP — maksimal 5 MB.</p>

                <div class="flex items-center gap-3 mt-2">
                    <label for="foto" class="font-semibold cursor-pointer" style="color:#2563eb">Pilih foto</label>

                    @if (auth()->user()->foto)
                        <button type="button" wire:click="hapusFoto" wire:confirm="Hapus foto profil Anda?"
                            class="font-medium text-gray-400 hover:text-red-600">Hapus</button>
                    @endif
                </div>

                <p wire:loading wire:target="foto" class="mt-1 text-gray-400">Mengunggah foto…</p>

                @error('foto')
                    <p class="mt-1 text-red-500">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- ================= NAMA ================= --}}
        <div>
            <label for="name" class="block text-[11px] font-medium text-gray-500 dark:text-gray-400">Nama lengkap</label>
            <input wire:model="name" id="name" type="text" autocomplete="name" required
                class="w-full px-3 py-2 mt-1 text-sm text-gray-800 bg-white border border-gray-200 rounded-lg dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-gray-400 focus:outline-none">
            @error('name')
                <p class="mt-1 text-[11px] text-red-500">{{ $message }}</p>
            @enderror
        </div>

        {{-- ================= EMAIL & HP ================= --}}
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="email" class="block text-[11px] font-medium text-gray-500 dark:text-gray-400">Alamat email</label>
                <input wire:model="email" id="email" type="email" autocomplete="username" required
                    class="w-full px-3 py-2 mt-1 text-sm text-gray-800 bg-white border border-gray-200 rounded-lg dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-gray-400 focus:outline-none">
                @error('email')
                    <p class="mt-1 text-[11px] text-red-500">{{ $message }}</p>
                @enderror

                @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
                    <p class="mt-1 text-[11px] text-amber-600">
                        Email belum diverifikasi.
                        <button wire:click.prevent="sendVerification"
                            class="font-medium underline">Kirim ulang tautan verifikasi</button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-1 text-[11px] text-green-600">Tautan verifikasi baru sudah dikirim ke email Anda.</p>
                    @endif
                @endif
            </div>

            <div>
                <label for="nomor_hp" class="block text-[11px] font-medium text-gray-500 dark:text-gray-400">
                    Nomor HP <span class="font-normal text-gray-400">(opsional)</span>
                </label>
                <input wire:model="nomor_hp" id="nomor_hp" type="tel" inputmode="tel" autocomplete="tel"
                    placeholder="08xxxxxxxxxx"
                    class="w-full px-3 py-2 mt-1 text-sm text-gray-800 bg-white border border-gray-200 rounded-lg dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-gray-400 focus:outline-none">
                @error('nomor_hp')
                    <p class="mt-1 text-[11px] text-red-500">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- ================= JABATAN (hanya baca) ================= --}}
        <div>
            <label for="jabatan" class="block text-[11px] font-medium text-gray-500 dark:text-gray-400">Jabatan</label>
            <input id="jabatan" type="text" value="{{ auth()->user()->jabatan ?: '-' }}" disabled
                class="w-full px-3 py-2 mt-1 text-sm text-gray-500 border border-gray-200 rounded-lg bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400">
            <p class="mt-1 text-[10px] text-gray-400">Jabatan hanya bisa diubah oleh manajemen melalui Daftar User.</p>
        </div>

        <div class="flex items-center justify-end gap-3 pt-1">
            @if ($tersimpan)
                <span class="text-[11px] font-medium" style="color:#16a34a">Perubahan tersimpan.</span>
            @endif

            <button type="submit" wire:loading.attr="disabled" wire:target="simpan,foto"
                class="px-4 py-2 text-xs font-semibold text-white rounded-lg shadow-sm hover:opacity-90 disabled:opacity-60"
                style="background-color:#2563eb;border:1px solid #1d4ed8">
                <span wire:loading.remove wire:target="simpan">Simpan perubahan</span>
                <span wire:loading wire:target="simpan">Menyimpan…</span>
            </button>
        </div>
    </form>
</section>
