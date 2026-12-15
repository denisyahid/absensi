<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\WithFileUploads;
use Livewire\Volt\Component;

new #[Layout('components.layouts.guest')] class extends Component {
    use WithFileUploads;
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $jabatan = '';
    public  $foto ;

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
            'jabatan' => ['required', 'string'],
            'foto' => ['required', 'image'],
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['foto'] = $this->foto->store('foto', 'public');

        event(new Registered(($user = User::create($validated))));

        Auth::login($user);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <h2 class="auth-title">Buat akun</h2>
    <p class="auth-desc">Lengkapi data berikut untuk bisa melakukan presensi.</p>

    <form wire:submit="register" class="auth-form" data-simpan-akun>
        <div class="auth-field">
            <label class="auth-label" for="name">Nama lengkap</label>
            <input id="name" name="name" type="text" class="auth-input" wire:model="name" required autofocus
                autocomplete="name" placeholder="Nama sesuai data pegawai">
            @error('name')
                <p class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label class="auth-label" for="email">Email</label>
            <input id="email" name="email" type="email" class="auth-input" wire:model="email" required
                autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false"
                placeholder="nama@email.com">
            @error('email')
                <p class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label class="auth-label" for="jabatan">Jabatan / unit</label>
            <select id="jabatan" name="jabatan" class="auth-input" wire:model="jabatan" required>
                <option value="">Pilih jabatan / unit</option>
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
                <option value="ambulance">Supir Ambulance</option>
                <option value="laundry">Laundry</option>
                <option value="satpam">Satpam</option>
                <option value="cs">Cleaning Service</option>
            </select>
            @error('jabatan')
                <p class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label class="auth-label" for="dropzone-file">Foto pegawai</label>

            <label class="auth-upload" for="dropzone-file">
                <span class="auth-upload-ikon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round">
                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z" />
                        <circle cx="12" cy="13" r="4" />
                    </svg>
                </span>

                <span class="auth-upload-teks">
                    <span class="auth-upload-judul">{{ $foto ? 'Ganti foto' : 'Pilih foto' }}</span>
                    <span class="auth-upload-sub">Dipakai untuk verifikasi presensi (JPG / PNG)</span>
                </span>

                <span class="auth-akun-masuk" wire:loading.remove wire:target="foto">Pilih</span>
                <span class="auth-akun-masuk" wire:loading wire:target="foto">…</span>

                <input id="dropzone-file" wire:model="foto" type="file" accept="image/*" class="hidden"
                    style="display:none;">
            </label>

            @if ($foto)
                <img src="{{ str($foto->temporaryUrl())->replace('/livewire/preview-file/','/storage/tmp/') }}"
                    class="auth-avatar-pratinjau" alt="Pratinjau foto">
            @endif

            @error('foto')
                <p class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label class="auth-label" for="password">Kata sandi</label>
            <div class="auth-input-wrap">
                <input id="password" name="password" type="password" class="auth-input" wire:model="password" required
                    autocomplete="new-password" placeholder="Minimal 8 karakter">
                <button type="button" class="auth-toggle" data-toggle-password="password"
                    aria-label="Tampilkan kata sandi">Lihat</button>
            </div>
            <p class="auth-hint">Gunakan minimal 8 karakter, mudah diingat tapi sulit ditebak.</p>
            @error('password')
                <p class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label class="auth-label" for="password_confirmation">Ulangi kata sandi</label>
            <div class="auth-input-wrap">
                <input id="password_confirmation" name="password_confirmation" type="password" class="auth-input"
                    wire:model="password_confirmation" required autocomplete="new-password"
                    placeholder="Ketik ulang kata sandi">
                <button type="button" class="auth-toggle" data-toggle-password="password_confirmation"
                    aria-label="Tampilkan kata sandi">Lihat</button>
            </div>
            @error('password_confirmation')
                <p class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <button class="auth-btn" type="submit" wire:loading.attr="disabled" wire:target="register, foto">
            <span wire:loading.remove wire:target="register">Daftar</span>
            <span wire:loading wire:target="register">Mendaftar…</span>
        </button>
    </form>

    <p class="auth-alt">
        Sudah punya akun?
        <a class="auth-link" href="{{ route('login') }}" wire:navigate>Masuk di sini</a>
    </p>
</div>
