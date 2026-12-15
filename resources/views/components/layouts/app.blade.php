<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Identitas untuk fitur "akun tersimpan di perangkat" (Android / iPhone) --}}
    @auth
        <meta name="app-user" content="{{ auth()->user()->email }}">
        <meta name="app-user-nama" content="{{ auth()->user()->name }}">
        <meta name="app-user-jabatan" content="{{ auth()->user()->jabatan }}">
    @endauth

    <title>Presensi</title>
    <link rel="icon" type="image/png" href="/assets/img/favicon.ico">
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            color-scheme: light;
        }

        @media print {
            .only-screen {
                display: none !important;
            }

            .only-print {
                display: block !important;
            }
        }

        @media screen {
            .only-print {
                display: none;
            }
        }
    </style>
    @livewireStyles
    <script src="/assets/js/sweatalert.min.js"></script>

    @stack('script')
    @stack('style')
</head>

<body class="font-sans antialiased">
    @include('components.notif-sukses')

    <div class="bg-gray-100">
        <livewire:components.layouts.navigation />

        <!-- Page Heading -->
        @if (isset($header))
            <header class="mt-16 bg-white shadow">
                <div class="px-4 py-6 mx-auto max-w-7xl sm:px-6 lg:px-8">
                    {{ $header }}
                </div>
            </header>
        @endif
        {{-- Semua proses yang berhasil: toast sukses yang hilang otomatis --}}
        @if (session()->has('success') || session()->has('message'))
            <script>
                window.notifSukses(@js(session('success') ?: session('message')));
            </script>
        @endif
        <!-- Navigasi HP (tampil di semua halaman, hanya layar kecil) -->
        <div class="px-3 pt-3 sm:hidden only-screen">
            <x-nav-mobile />
        </div>

        <!-- Page Content -->
        <main>
            {{ $slot }}
        </main>
    </div>
    @livewireScripts
    @include('components.auth-script')
    @stack('script-bottom')

</body>

</html>
