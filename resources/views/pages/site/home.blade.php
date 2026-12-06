@extends('layouts.site')

@section('title', 'Whisnu Santika — DJ & Produser Musik Indonesia | Pionir Indonesian Bounce')
@section('meta_description',
    'Whisnu Santika — DJ & produser asal Jakarta, pionir Indonesian Bounce. Info tur, rilisan
    musik, merchandise, dan berita terbaru.')
@section('og_image', asset('aset/og/og-ws-artis.jpg'))

@push('schema')
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'MusicGroup',
            'name' => 'Whisnu Santika',
            'url' => url('/'),
            'image' => ($hero->foto ?? null)
                ? \Illuminate\Support\Facades\Storage::url('profile-hero/' . $hero->foto)
                : asset('aset/logo/Whisnu-Santika_Logo-2025-White.png'),
            'description' => isset($bio->konten)
                ? trim(strip_tags($bio->konten))
                : 'Whisnu Santika — DJ & produser asal Jakarta, pionir Indonesian Bounce.',
            'genre' => $genre->pluck('nama_genre')->values(),
            'sameAs' => [
                'https://www.instagram.com/whisnusantika',
                'https://www.tiktok.com/@whisnusantika',
                'https://youtube.com/@whisnusantika',
                'https://open.spotify.com/artist/6gvsmDZKW5wRvjKCPnbHDh',
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
@endpush

@section('content')
    <div>
        {{-- Satu-satunya <h1> di halaman ini — bagian lain pakai heading level di bawahnya biar struktur
            halaman nggak flat buat screen reader & SEO. Disembunyikan visual (sr-only) karena nama artis
            sudah tampil besar di teaser profil, cuma perlu ada di DOM. --}}
        <h1 class="sr-only">{{ $hero->nama ?? 'Whisnu Santika' }}</h1>

        {{-- Urutan & gaya tiap bagian (Situs publik v2): banner (kartu putih di latar hitam) → hero video (gelap) →
             profil (lembar krem) → pita genre (aksen) → Inner Circle (tiket gelap) → tour (neo putih) →
             berita (pasir, editorial) → album (hitam, piringan) → merch (tulang, rak) → footer (aksen pekat). --}}
        <div class="main-section flex flex-col">
            <div class="relative">
                @include('partials/site/navbar')
                @include('partials/site/home/banner')
            </div>
            {{-- Slot hero: mengisi sisa tinggi layar di bawah banner (lihat .main-section / .pb-hero-slot di app.css),
                 jadi banner + hero pas satu layar saat pertama dibuka. --}}
            <div class="pb-hero-slot">
                @include('partials/site/home/header')
            </div>
        </div>
        <div id="profile" class="profile flex flex-col w-full">
            @include('partials/site/home/profile-teaser')
        </div>

        {{-- Pita genre — dua pita menyilang yang berjalan berlawanan arah; dekoratif (disembunyikan dari screen reader) --}}
        @php
            $pitaKata = $genre->count() ? $genre->pluck('nama_genre')->all() : ['Indonesian Bounce', 'DJ & Producer'];
            // Cukup ±6 kata per grup — lebih panjang dari itu cuma bikin layer animasi raksasa & berat di HP.
            $reps = max(1, (int) ceil(6 / max(1, count($pitaKata))));
        @endphp
        <div class="pb-tapes" aria-hidden="true">
            @foreach (['a', 'b'] as $pita)
                <div class="pb-tape pb-tape--{{ $pita }}">
                    <div class="pb-tape-track">
                        @for ($g = 0; $g < 2; $g++)
                            <div class="pb-tape-group">
                                @for ($r = 0; $r < $reps; $r++)
                                    @foreach ($pita === 'a' ? $pitaKata : array_reverse($pitaKata) as $word)
                                        <span>{{ $word }}</span>
                                        <span>✦</span>
                                    @endforeach
                                @endfor
                            </div>
                        @endfor
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Teaser komunitas WS Inner Circle — hanya tampil bila flag INNER_CIRCLE_AKTIF menyala --}}
        @if (config('inner_circle.aktif'))
            @include('partials/site/home/ic-teaser')
        @endif
        {{-- Jadwal tour — widget Bandsintown --}}
        <div id="tour" class="schedule flex flex-col w-full">
            @include('partials/site/home/tour')
        </div>

        @if ($news->isNotEmpty())
            <div id="news" class="news flex flex-col w-full">
                @include('partials/site/home/news')
            </div>
        @endif
        <div class="product flex flex-col w-full">
            @include('partials/site/home/albums')
            @include('partials/site/home/merchandise')
        </div>
        @include('partials/site/footer')
    </div>
@endsection
