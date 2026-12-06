<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Whisnu Santika</title>
    <meta name="robots" content="noindex, nofollow">
    <x-favicon merek="ws-artis" :manifest="false" />
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/dashboard.js'])
    @stack('head')
</head>

<body class="dash-theme bg-black text-white flex flex-col w-full sora">
    <div class="flex flex-col justify-center items-center">
        @yield('content')
    </div>
    {{-- Tombol panduan (?) di pojok kanan bawah; hanya tampil di halaman yang punya panduan (config/panduan_cms.php). --}}
    <x-dashboard.panduan />
    @stack('scripts')
</body>

</html>
