<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0e7c46">
    <meta name="format-detection" content="telephone=no">

    <title>Presensi Pegawai Outsourcing · RSUD Malangbong</title>
    <link rel="icon" type="image/png" href="/assets/img/favicon.ico">

    {{-- Aset lokal (tanpa CDN) supaya tetap ringan di WebView Android / iPhone --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="/assets/js/sweatalert.min.js"></script>

    <style>
        :root {
            color-scheme: light;
        }

        * {
            -webkit-tap-highlight-color: transparent;
        }

        html {
            height: 100%;
        }

        body.auth-body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 22px 16px calc(22px + env(safe-area-inset-bottom));
            box-sizing: border-box;
            background:
                radial-gradient(120% 80% at 100% 0%, #e5f6ec 0%, rgba(229, 246, 236, 0) 55%),
                radial-gradient(120% 90% at 0% 100%, #eef7f1 0%, rgba(238, 247, 241, 0) 55%),
                #f6f9f7;
            color: #0f172a;
            font-family: "Segoe UI", system-ui, -apple-system, "Helvetica Neue", Arial, sans-serif;
            font-size: 15px;
            line-height: 1.45;
            -webkit-font-smoothing: antialiased;
        }

        [hidden] {
            display: none !important;
        }

        .auth-wrap {
            width: 100%;
            max-width: 430px;
            margin: 0 auto;
        }

        /* ---------- Branding ---------- */
        .auth-brand {
            text-align: center;
            margin-bottom: 16px;
        }

        .auth-brand a {
            display: inline-block;
            line-height: 0;
        }

        .auth-brand img {
            width: 62px;
            height: 62px;
            border-radius: 16px;
            object-fit: cover;
            background: #fff;
            box-shadow: 0 6px 18px rgba(6, 78, 59, .14);
        }

        .auth-brand-title {
            margin: 10px 0 1px;
            font-size: 19px;
            font-weight: 800;
            letter-spacing: -.01em;
            color: #0b3d2c;
        }

        .auth-brand-sub {
            margin: 0;
            font-size: 12.5px;
            letter-spacing: .02em;
            color: #52756a;
        }

        /* ---------- Kartu ---------- */
        .auth-card {
            background: #fff;
            border: 1px solid #e3ece7;
            border-radius: 18px;
            padding: 20px 18px;
            box-shadow: 0 10px 30px rgba(6, 78, 59, .07), 0 1px 2px rgba(15, 23, 42, .04);
        }

        .auth-title {
            margin: 0;
            font-size: 17px;
            font-weight: 800;
            color: #0f172a;
        }

        .auth-desc {
            margin: 3px 0 0;
            font-size: 12.5px;
            color: #64748b;
        }

        .auth-foot {
            margin: 14px 0 0;
            text-align: center;
            font-size: 11px;
            color: #8aa196;
        }

        .auth-note {
            margin: 12px 0 0;
            padding: 10px 12px;
            border: 1px solid #cfe8d9;
            background: #f1f9f4;
            border-radius: 10px;
            font-size: 12.5px;
            font-weight: 600;
            color: #14663f;
        }

        /* ---------- Form ---------- */
        .auth-form {
            margin-top: 16px;
        }

        .auth-field + .auth-field {
            margin-top: 12px;
        }

        .auth-label {
            display: block;
            margin-bottom: 6px;
            font-size: 12px;
            font-weight: 700;
            color: #334155;
        }

        .auth-input {
            display: block;
            width: 100%;
            box-sizing: border-box;
            padding: 13px 14px;
            border: 1.5px solid #d9e4dd;
            border-radius: 12px;
            background: #fbfdfc;
            color: #0f172a;
            font-family: inherit;
            font-size: 15px;
            line-height: 1.2;
            outline: none;
            transition: border-color .15s, box-shadow .15s, background .15s;
        }

        .auth-input::placeholder {
            color: #9aa8a1;
        }

        .auth-input:focus {
            border-color: #0e7c46;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(14, 124, 70, .12);
        }

        select.auth-input {
            appearance: none;
            -webkit-appearance: none;
            padding-right: 38px;
            background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'><polyline points='6 9 12 15 18 9'/></svg>");
            background-repeat: no-repeat;
            background-position: right 13px center;
        }

        .auth-input-wrap {
            position: relative;
        }

        .auth-input-wrap .auth-input {
            padding-right: 74px;
        }

        .auth-toggle {
            position: absolute;
            top: 50%;
            right: 6px;
            transform: translateY(-50%);
            border: 0;
            border-radius: 8px;
            background: transparent;
            padding: 8px 10px;
            color: #0e7c46;
            font-family: inherit;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
        }

        .auth-toggle:active {
            background: #eaf5ef;
        }

        .auth-error {
            margin: 6px 0 0;
            font-size: 11.5px;
            font-weight: 600;
            color: #dc2626;
        }

        .auth-hint {
            margin: 6px 0 0;
            font-size: 11px;
            color: #7b8f86;
        }

        .auth-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-top: 12px;
        }

        .auth-check {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 12.5px;
            color: #475569;
            cursor: pointer;
            user-select: none;
            -webkit-user-select: none;
        }

        .auth-check input {
            width: 16px;
            height: 16px;
            margin: 0;
            accent-color: #0e7c46;
        }

        .auth-link {
            color: #0e7c46;
            font-size: 12.5px;
            font-weight: 700;
            text-decoration: none;
            border-radius: 6px;
        }

        .auth-link:active {
            text-decoration: underline;
        }

        .auth-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            margin-top: 16px;
            padding: 14px;
            border: 0;
            border-radius: 12px;
            background: #0e7c46;
            color: #fff;
            font-family: inherit;
            font-size: 15px;
            font-weight: 800;
            letter-spacing: .01em;
            cursor: pointer;
            transition: transform .12s, background .15s, opacity .15s;
            box-shadow: 0 6px 14px rgba(14, 124, 70, .22);
        }

        .auth-btn:active {
            transform: scale(.99);
            background: #0a6839;
        }

        .auth-btn[disabled] {
            opacity: .72;
            box-shadow: none;
        }

        .auth-alt {
            margin: 14px 0 0;
            text-align: center;
            font-size: 12.5px;
            color: #64748b;
        }

        /* ---------- Akun tersimpan (Android / iPhone) ---------- */
        .auth-akun {
            margin-top: 14px;
            padding: 10px;
            border: 1px solid #d9e9e0;
            border-radius: 14px;
            background: #f6fbf8;
        }

        .auth-akun-judul {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 2px 4px 9px;
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #5b7a6b;
        }

        .auth-akun-hapus-semua {
            border: 0;
            background: transparent;
            padding: 2px 4px;
            color: #94a3b8;
            font-family: inherit;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0;
            text-transform: none;
            cursor: pointer;
        }

        .auth-akun-hapus-semua:active {
            color: #dc2626;
        }

        .auth-akun-item {
            display: flex;
            align-items: center;
            gap: 10px;
            width: 100%;
            box-sizing: border-box;
            padding: 9px 10px;
            border: 1px solid #e3ede7;
            border-radius: 12px;
            background: #fff;
            text-align: left;
            font-family: inherit;
            cursor: pointer;
            transition: background .12s, border-color .12s;
        }

        .auth-akun-item + .auth-akun-item {
            margin-top: 8px;
        }

        .auth-akun-item:active {
            background: #eef7f2;
            border-color: #c9e3d5;
        }

        .auth-akun-item.memproses {
            opacity: .75;
        }

        .auth-akun-avatar {
            flex: 0 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #0e7c46;
            color: #fff;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .02em;
        }

        .auth-akun-info {
            flex: 1 1 auto;
            min-width: 0;
        }

        .auth-akun-nama {
            display: block;
            font-size: 13.5px;
            font-weight: 700;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .auth-akun-sub {
            display: block;
            font-size: 11px;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .auth-akun-masuk {
            flex: 0 0 auto;
            font-size: 11.5px;
            font-weight: 800;
            color: #0e7c46;
        }

        .auth-akun-hapus {
            flex: 0 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border: 0;
            border-radius: 50%;
            background: #fff;
            color: #94a3b8;
            font-family: inherit;
            font-size: 14px;
            line-height: 1;
            cursor: pointer;
        }

        .auth-akun-hapus:active {
            background: #fee2e2;
            color: #dc2626;
        }

        .auth-akun-catatan {
            margin: 8px 4px 0;
            font-size: 10.5px;
            line-height: 1.45;
            color: #7d9489;
        }

        .auth-sep {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 16px 0 0;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #9bb0a6;
        }

        .auth-sep::before,
        .auth-sep::after {
            content: "";
            flex: 1 1 auto;
            height: 1px;
            background: #e5eee8;
        }

        /* ---------- Unggah foto (daftar) ---------- */
        .auth-upload {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            box-sizing: border-box;
            padding: 12px;
            border: 1.5px dashed #cfe0d6;
            border-radius: 14px;
            background: #fbfdfc;
            cursor: pointer;
        }

        .auth-upload:active {
            background: #f2f9f5;
        }

        .auth-upload-ikon {
            flex: 0 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: #eaf5ef;
            color: #0e7c46;
        }

        .auth-upload-teks {
            flex: 1 1 auto;
            min-width: 0;
        }

        .auth-upload-judul {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
        }

        .auth-upload-sub {
            display: block;
            font-size: 11px;
            color: #7b8f86;
        }

        .auth-avatar-pratinjau {
            display: block;
            width: 76px;
            height: 76px;
            margin: 10px auto 0;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #d9e9e0;
            background: #f6fbf8;
        }

        @media (max-width: 380px) {
            .auth-card {
                padding: 18px 14px;
                border-radius: 16px;
            }

            .auth-brand img {
                width: 54px;
                height: 54px;
            }
        }

        @media (min-width: 640px) {
            .auth-brand img {
                width: 70px;
                height: 70px;
            }

            .auth-card {
                padding: 24px 22px;
            }
        }
    </style>
</head>

<body class="auth-body">
    @include('components.notif-sukses')

    @if (session()->has('success') || session()->has('message'))
        <script>
            window.notifSukses(@js(session('success') ?: session('message')));
        </script>
    @endif

    <div class="auth-wrap">
        <header class="auth-brand">
            <a href="/" wire:navigate>
                <img src="/assets/img/logo.jpg" alt="Logo RSUD Malangbong">
            </a>
            <h1 class="auth-brand-title">Presensi Pegawai Outsourcing</h1>
            <p class="auth-brand-sub">RSUD Malangbong</p>
        </header>

        <main class="auth-card">
            {{ $slot }}
        </main>

        <p class="auth-foot">Aplikasi internal · RSUD Malangbong</p>
    </div>

    @include('components.auth-script')
</body>

</html>
