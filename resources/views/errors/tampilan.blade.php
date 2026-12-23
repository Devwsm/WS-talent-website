{{--
    Tampilan bersama halaman galat. Sengaja berdiri sendiri (tanpa database, Vite, sesi, atau aset luar) supaya tetap
    tampil saat situs sedang bermasalah atau diperbarui. Jangan pernah menampilkan pesan exception di sini.

    Variabel: $kode, $judul, $pesan; opsional $tombol ('beranda' | 'ulang' | 'balik' | 'masuk'), $segarkan (detik).
--}}
@php
    $ic = request()->is('innercircle', 'innercircle/*');
    $beranda = $ic ? '/innercircle' : '/';
    $tombol ??= 'beranda';
    // Alamat ikon ditulis dari akar situs (bukan asset()) supaya sama persis di salinan statis .shtml.
    $ikon =
        '/aset/favicon/' .
        (request()->is('innercircle', 'innercircle/*', 'dashboard/inner-circle', 'dashboard/inner-circle/*')
            ? 'ws-inner-circle'
            : 'ws-artis');
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    @isset($segarkan)
        <meta http-equiv="refresh" content="{{ $segarkan }}">
    @endisset
    <link rel="icon" href="{{ $ikon }}/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ $ikon }}/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ $ikon }}/favicon-16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ $ikon }}/apple-touch-icon.png">
    <title>{{ $judul }} · {{ $ic ? 'WS Inner Circle' : 'Whisnu Santika' }}</title>
    <style>
        :root {
            --latar: #0a0a0a;
            --teks: #fff;
            --redup: #b8b8b8;
            --garis: rgba(255, 255, 255, .18);
            --cahaya: rgba(255, 255, 255, .14);
            --tombol: #fff;
            --tombol-teks: #0a0a0a;
            --label: #f0f0f0;
            --label-teks: #0a0a0a;
            --piringan: #151515;
            --alur: #2a2a2a;
        }

        .ic {
            --latar: #d6f4ff;
            --teks: #0b2a47;
            --redup: #4a6178;
            --garis: #b3d4ea;
            --cahaya: rgba(255, 255, 255, .9);
            --tombol: #17629a;
            --tombol-teks: #fff;
            --label: #ffbf57;
            --label-teks: #0b2a47;
            --piringan: #0b2a47;
            --alur: #1e4d75;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: max(24px, env(safe-area-inset-top)) max(20px, env(safe-area-inset-right)) max(24px, env(safe-area-inset-bottom)) max(20px, env(safe-area-inset-left));
            overflow-x: hidden;
            overflow-wrap: break-word;
            -webkit-text-size-adjust: 100%;
            text-align: center;
            color: var(--teks);
            background: radial-gradient(70% 55% at 50% 22%, var(--cahaya), transparent 70%), var(--latar);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }

        main {
            width: 100%;
            max-width: 460px;
        }

        .piringan {
            container-type: inline-size;
            position: relative;
            width: clamp(130px, min(55vw, 30vh), 230px);
            aspect-ratio: 1;
            margin: 0 auto 28px;
            border-radius: 50%;
            background: repeating-radial-gradient(circle, var(--piringan) 0 5px, var(--alur) 5px 6px);
            box-shadow: 0 24px 50px rgba(0, 0, 0, .35);
            animation: putar 9s linear infinite;
        }

        .piringan::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: 50%;
            background: conic-gradient(from 20deg, transparent 0 8%, rgba(255, 255, 255, .16) 13%, transparent 19% 55%, rgba(255, 255, 255, .1) 62%, transparent 70%);
        }

        .label {
            position: absolute;
            inset: 27%;
            z-index: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--label);
            color: var(--label-teks);
            font-weight: 900;
            font-size: 28px;
            font-size: 14cqw;
            letter-spacing: -1px;
        }

        .label i {
            width: 9px;
            height: 9px;
            margin-top: 4px;
            border-radius: 50%;
            background: var(--label-teks);
        }

        .merek {
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .24em;
            text-transform: uppercase;
            color: var(--redup);
        }

        h1 {
            margin-top: 10px;
            font-size: clamp(24px, 6.5vw, 32px);
            line-height: 1.2;
            letter-spacing: -.5px;
            text-wrap: balance;
        }

        p.pesan {
            margin-top: 12px;
            font-size: 16px;
            line-height: 1.65;
            color: var(--redup);
            text-wrap: pretty;
        }

        .aksi {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
            margin-top: 28px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 48px;
            padding: 0 24px;
            border: 1px solid var(--garis);
            border-radius: 999px;
            background: transparent;
            color: var(--teks);
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            line-height: 1;
            text-decoration: none;
            cursor: pointer;
        }

        .btn:hover {
            opacity: .85;
        }

        .btn:focus-visible {
            outline: 3px solid var(--teks);
            outline-offset: 3px;
        }

        .utama {
            border-color: var(--tombol);
            background: var(--tombol);
            color: var(--tombol-teks);
        }

        @keyframes putar {
            to {
                transform: rotate(360deg);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .piringan {
                animation: none;
            }
        }

        /* HP sempit: tombol selebar layar supaya mudah ditekan. */
        @media (max-width: 400px) {
            .btn {
                width: 100%;
            }
        }

        /* HP dimiringkan / layar pendek: piringan di kiri, teks di kanan, jadi tidak perlu digulir. */
        @media (orientation: landscape) and (max-height: 540px) and (min-width: 540px) {
            main {
                display: flex;
                align-items: center;
                gap: clamp(24px, 5vw, 56px);
                max-width: 760px;
                text-align: left;
            }

            .piringan {
                flex: none;
                width: clamp(130px, min(28vw, 55vh), 220px);
                margin: 0;
            }

            .isi {
                min-width: 0;
            }

            .aksi {
                justify-content: flex-start;
                margin-top: 18px;
            }

            .btn {
                width: auto;
            }
        }

        /* Monitor besar dan tablet tegak: diperbesar agar tidak terlihat mungil. */
        @media (min-width: 700px) and (min-height: 900px) {
            main {
                zoom: 1.2;
            }
        }

        @media (min-width: 1800px) and (min-height: 1000px) {
            main {
                zoom: 1.4;
            }
        }
    </style>
</head>

<body class="{{ $ic ? 'ic' : '' }}">
    <main>
        <div class="piringan" aria-hidden="true">
            <div class="label">{{ $kode }}<i></i></div>
        </div>
        <div class="isi">
            <p class="merek">{{ $ic ? 'WS Inner Circle' : 'Whisnu Santika' }}</p>
            <h1>{{ $judul }}</h1>
            <p class="pesan">{{ $pesan }}</p>
            <div class="aksi">
                @if ($tombol === 'ulang')
                    <a class="btn utama" href="">Coba lagi</a>
                @elseif ($tombol === 'balik')
                    {{-- Membuka ulang halaman asal (bukan "back"), supaya sesi dan token formulirnya baru. --}}
                    <button type="button" class="btn utama"
                        onclick="location.href = document.referrer || '{{ $beranda }}'">Muat ulang halaman
                        tadi</button>
                @elseif ($tombol === 'masuk' && $ic)
                    <a class="btn utama" href="/innercircle/masuk">Masuk</a>
                @endif
                <a class="btn {{ $tombol === 'beranda' || ($tombol === 'masuk' && !$ic) ? 'utama' : '' }}"
                    href="{{ $beranda }}">Kembali ke Beranda</a>
            </div>
        </div>
    </main>
</body>

</html>
