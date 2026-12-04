<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    @php
        // Default SEO values dipakai kalau halaman nggak nge-override lewat @section.
        // @section('x', '...') sudah meng-escape isinya (& → &amp;), lalu {{ }} meng-escape lagi
        // sehingga tab browser menampilkan "&amp;" mentah. Decode dulu, biar {{ }} yang escape sekali.
        $seoTitle =
            html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES) ?:
            'Whisnu Santika — DJ & Produser Musik Indonesia';
        $seoDescription =
            html_entity_decode(trim($__env->yieldContent('meta_description')), ENT_QUOTES) ?:
            'Whisnu Santika — DJ & produser asal Jakarta, pionir Indonesian Bounce. Info tur, rilisan musik, merchandise, dan berita terbaru.';
        $seoImage =
            html_entity_decode(trim($__env->yieldContent('og_image')), ENT_QUOTES) ?: asset('aset/og/og-ws-artis.jpg');
    @endphp

    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDescription }}">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Open Graph — biar preview link di WA/IG/Twitter nggak kosong --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Whisnu Santika">
    <meta property="og:locale" content="id_ID">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Whisnu Santika, DJ & Produser Musik Indonesia">

    {{-- Twitter Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <meta name="twitter:image" content="{{ $seoImage }}">

    {{-- Font Sora kini dihosting sendiri lewat resources/css/app.css (@fontsource-variable/sora),
        jadi tidak perlu lagi preconnect/stylesheet Google Fonts yang memblokir render. --}}

    {{-- Warna universal (CMS: Warna Web) sebagai CSS variable — dipakai aksen yang sebelumnya hardcode merah --}}
    @php
        // Aksen situs publik v2 (--pb-accent). Warna Web dari CMS dipakai apa adanya selama punya warna yang jelas.
        // Kalau CMS memilih hitam/abu-abu/putih (nyaris tanpa warna), aksen jatuh ke abu arang netral supaya pita, tombol,
        // tiket Inner Circle, dan footer tetap tampak berbeda dari latar hitam.
        // Fallback sekarang abu arang netral (bukan merah lagi) supaya serasi dengan hitam-putih situs.
        // Hanya mengubah --pb-accent;
        // --theme-color tetap persis pilihan CMS.
        $pbHex = ltrim((string) ($color ?? '#000000'), '#');
        if (strlen($pbHex) === 3) {
            $pbHex = $pbHex[0] . $pbHex[0] . $pbHex[1] . $pbHex[1] . $pbHex[2] . $pbHex[2];
        }
        $pbAccent = '#2f2f2f';
        if (preg_match('/^[0-9a-fA-F]{6}$/', $pbHex)) {
            $pbRgb = array_map(fn($c) => hexdec($c) / 255, str_split($pbHex, 2));
            $pbTerang = max($pbRgb);
            $pbSelisih = $pbTerang - min($pbRgb);
            if ($pbTerang >= 0.22 && $pbSelisih >= 0.12) {
                $pbAccent = '#' . $pbHex;
            }
        }
    @endphp
    <style>
        :root {
            --theme-color: {{ $color ?? '#000000' }};
            --pb-accent: {{ $pbAccent }};
        }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-favicon merek="ws-artis" />

    {{-- Structured data (JSON-LD) — tiap halaman bisa push schema-nya sendiri --}}
    @stack('schema')
</head>

<body class="sora bg-black">
    <div id="scrollProgress" class="scroll-progress" aria-hidden="true"></div>
    <main>
        @yield('content')
    </main>

    {{-- Tombol roket "ke atas" (kanan bawah) --}}
    @include('components.to-top')

    @include('components.motion-script')
</body>

</html>
