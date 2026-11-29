<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{-- Halaman publik penjelasan program: boleh diindeks (area anggota tetap noindex). --}}
    <meta name="robots" content="index, follow">
    <title>@yield('title', ic_program()) — Whisnu Santika</title>
    <meta name="description" content="@yield('deskripsi')">
    <link rel="canonical" href="{{ url()->current() }}">
    <x-inner-circle.meta-sosial :judul="trim($__env->yieldContent('title', ic_program())) . ' — Whisnu Santika'" :deskripsi="trim($__env->yieldContent('deskripsi'))" :gambar="trim($__env->yieldContent('og_gambar')) ?: null" />
    <meta name="theme-color" content="{{ ic_tampilan()->warnaKartu() }}">

    @vite(['resources/css/inner-circle.css', 'resources/js/inner-circle.js'])
    <x-favicon merek="ws-inner-circle" />
    <x-inner-circle.tema />
    @stack('head')
</head>

<body class="ic-app">
    <a class="ic-lewati" href="#konten">Lewati ke konten</a>

    <div class="ic-shell ic-shell--publik">
        <header class="ic-bar">
            <a href="{{ route('ic.tentang') }}" class="ic-bar__logo" aria-label="{{ ic_program() }}, halaman utama">
                <x-inner-circle.logo ukuran="md" />
            </a>
            <div class="ic-bar__aksi">
                @if ($sudahMasuk)
                    <a href="{{ route('ic.beranda') }}" class="ic-tombol">Buka Inner Circle</a>
                @else
                    <a href="{{ route('ic.masuk') }}" class="ic-tombol ic-tombol--garis">Masuk</a>
                    <a href="{{ route('ic.daftar') }}" class="ic-tombol">Daftar</a>
                @endif
            </div>
        </header>

        <main class="ic-konten ic-konten--publik" id="konten">
            @yield('content')
        </main>

        <footer class="ic-footer-publik">
            <p>&copy; {{ date('Y') }} Whisnu Santika ·
                <a href="{{ route('home') }}">Situs resmi</a> ·
                <a href="{{ route('privasi') }}">Kebijakan Privasi</a>
            </p>
        </footer>
    </div>
</body>

</html>
