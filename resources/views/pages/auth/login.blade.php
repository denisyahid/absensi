<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <h2 class="auth-title">Masuk</h2>
    <p class="auth-desc">Masuk untuk melakukan presensi masuk &amp; pulang.</p>

    @if (session('status'))
        <div class="auth-note">{{ session('status') }}</div>
    @endif

    {{-- Akun tersimpan di perangkat (Android / iPhone): tap nama = langsung masuk --}}
    <section id="akunTersimpan" class="auth-akun" hidden>
        <div class="auth-akun-judul">
            <span>Akun tersimpan</span>
            <span style="display:flex;align-items:center;gap:6px;">
                <span id="akunTersimpanJumlah"></span>
                <button type="button" class="auth-akun-hapus-semua" data-akun-hapus-semua>Hapus semua</button>
            </span>
        </div>

        <div id="akunTersimpanDaftar"></div>

        <p class="auth-akun-catatan">
            Tersimpan hanya di perangkat ini. Tap nama untuk langsung masuk tanpa mengetik kata sandi.
        </p>
    </section>

    <div id="akunPemisah" class="auth-sep" hidden>
        <span>atau masuk manual</span>
    </div>

    <form wire:submit="login" class="auth-form" data-simpan-akun>
        <div class="auth-field">
            <label class="auth-label" for="email">Email</label>
            <input id="email" name="email" type="email" class="auth-input" wire:model="form.email" required
                autofocus autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false"
                placeholder="nama@email.com">
            @error('form.email')
                <p class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label class="auth-label" for="password">Kata sandi</label>
            <div class="auth-input-wrap">
                <input id="password" name="password" type="password" class="auth-input" wire:model="form.password"
                    required autocomplete="current-password" placeholder="••••••••">
                <button type="button" class="auth-toggle" data-toggle-password="password"
                    aria-label="Tampilkan kata sandi">Lihat</button>
            </div>
            @error('form.password')
                <p class="auth-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-row">
            <label class="auth-check" for="remember">
                <input id="remember" name="remember" type="checkbox" wire:model="form.remember">
                Ingat saya
            </label>

            <a class="auth-link" href="{{ route('password.request') }}" wire:navigate>Lupa sandi?</a>
        </div>

        <div style="margin-top:12px;">
            <label class="auth-check" for="simpanAkun">
                <input id="simpanAkun" type="checkbox" checked>
                Simpan akun di perangkat ini
            </label>
            <p class="auth-hint">Berlaku di HP ini saja (Android / iPhone). Bisa dihapus kapan saja.</p>
        </div>

        <button class="auth-btn" type="submit" wire:loading.attr="disabled" wire:target="login">
            <span wire:loading.remove wire:target="login">Masuk</span>
            <span wire:loading wire:target="login">Memproses…</span>
        </button>
    </form>

    <p class="auth-alt">
        Belum punya akun?
        <a class="auth-link" href="/register" wire:navigate>Daftar di sini</a>
    </p>
</div>
