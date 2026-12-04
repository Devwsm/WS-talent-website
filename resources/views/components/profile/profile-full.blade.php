@extends('template.layout')

@section('title', ($hero->nama ?? 'Whisnu Santika') . ' — Profile | Whisnu Santika')
@section('meta_description',
    $hero->tagline ?? null ?:
    'Profile lengkap Whisnu Santika — genre, highlight, kolaborasi,
    media coverage, dan kontak booking.')
@section('og_image', $hero->foto ?? null ? \Illuminate\Support\Facades\Storage::url('profile-hero/' . $hero->foto) :
    asset('aset/og/og-ws-artis.jpg'))

    @push('schema')
        <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Person',
            'name' => $hero->nama ?? 'Whisnu Santika',
            'url' => url('/profile'),
            'image' => ($hero->foto ?? null)
                ? \Illuminate\Support\Facades\Storage::url('profile-hero/' . $hero->foto)
                : asset('aset/logo/whisnuSantika.jpg'),
            'jobTitle' => 'DJ & Produser Musik',
            'description' => isset($bio->konten) ? trim(strip_tags($bio->konten)) : null,
            'sameAs' => $mediaSosial->pluck('url')->values(),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
    @endpush

@section('content')
    @php
        $color = $color_pages->color ?? '#5E0006';
        $heroFoto =
            $hero->foto ?? null
                ? \Illuminate\Support\Facades\Storage::url('profile-hero/' . $hero->foto)
                : asset('aset/logo/whisnuSantika.jpg');
        $heroNama = $hero->nama ?? 'Whisnu Santika';
        // Ikon per platform media sosial (cocok-kan dari nama yang diisi di CMS).
        $ikonSosial = function (string $platform): string {
            $nama = strtolower($platform);
            foreach (
                [
                    'instagram' => 'bi-instagram',
                    'tiktok' => 'bi-tiktok',
                    'youtube' => 'bi-youtube',
                    'spotify' => 'bi-spotify',
                    'soundcloud' => 'bi-soundcloud',
                    'facebook' => 'bi-facebook',
                    'twitter' => 'bi-twitter-x',
                    'x.com' => 'bi-twitter-x',
                    'whatsapp' => 'bi-whatsapp',
                    'linkedin' => 'bi-linkedin',
                ]
                as $kunci => $ikon
            ) {
                if (str_contains($nama, $kunci)) {
                    return $ikon;
                }
            }
            return 'bi-link-45deg';
        };
    @endphp

    {{-- Profil v2 — tiap bagian sengaja punya gaya & gerak berbeda:
        hero gelap (kata muncul satu-satu) → bio krem bernomor (teks naik) → pita statistik aksen (angka naik) →
        highlight berderet bertahun besar (baris muncul bergantian) → kolaborasi di pasir (kartu miring "pop") →
        dinding media bergaris tepi (blur-up) → kartu booking bayangan keras (zoom) → tautan sosial (geser kanan). --}}
    <div class="relative">
        @include('components/navbar')
    </div>

    {{-- 1. HERO --}}
    <section class="pb-pf-hero" aria-label="Profil {{ $heroNama }}">
        <div class="pb-wrap relative grid items-end gap-14 pb-20 md:pb-28 lg:grid-cols-[1.1fr_0.9fr] lg:gap-16">
            <div class="hero-in relative z-10 flex flex-col gap-6">
                <p class="pb-eyebrow text-(--pb-accent-lift)">{{ $hero->judul_singkat ?? 'DJ & Producer' }}</p>
                <h1 class="pb-display" style="font-size: clamp(3.25rem, 12vw, 9rem)" data-split>{{ $heroNama }}</h1>
                <p class="max-w-md text-lg leading-relaxed text-white/75">
                    {{ $hero->tagline ?? 'Pionir Indonesian Bounce — ' }}</p>
                <div class="flex flex-wrap gap-2 pt-2" data-motion-stagger="0.06" data-motion-children="pop">
                    @forelse ($genre as $item)
                        <span class="pb-chip text-(--pb-paper)">{{ $item->nama_genre }}</span>
                    @empty
                        <span class="pb-chip text-(--pb-paper)">Indonesian Bounce</span>
                    @endforelse
                </div>
            </div>
            <figure class="pb-portrait mx-auto w-full max-w-md lg:max-w-none"
                style="box-shadow: 14px 14px 0 var(--pb-accent-lift)" data-motion="blur-up">
                <div class="pb-portrait-inner">
                    <img src="{{ $heroFoto }}" loading="eager" fetchpriority="high" decoding="async"
                        alt="{{ $heroNama }}">
                </div>
            </figure>
        </div>
    </section>

    {{-- 2. BIO — krem, label bernomor menempel di kiri --}}
    <section class="bg-(--pb-paper) text-(--pb-ink)" aria-labelledby="pf-bio">
        <div class="pb-wrap pb-section grid gap-8 lg:grid-cols-[0.38fr_1fr] lg:gap-16">
            <div class="lg:sticky lg:top-28 lg:self-start" data-motion="fade-right">
                <span class="pb-num" aria-hidden="true">01</span>
                <h2 id="pf-bio" class="pb-eyebrow mt-3 text-(--pb-accent)">Bio</h2>
            </div>
            <div class="pb-prose" data-motion="fade-up">
                {!! $bio->konten ?? '' ?:
                    '<p>Whisnu Santika adalah DJ dan produser rekaman asal Jakarta yang dikenal sebagai pionir <strong>Indonesian Bounce</strong> — sebuah pendekatan genre yang ia ciptakan sendiri dengan memadukan EDM, dancehall, moombahton, hip hop, bass, dan afrobeat.</p>' !!}
            </div>
        </div>
    </section>

    {{-- 3. PENCAPAIAN — pita aksen penuh, angka raksasa --}}
    <section class="pb-band" aria-labelledby="pf-stat">
        <div class="pb-wrap pb-section">
            <h2 id="pf-stat" class="pb-eyebrow text-white/80" data-motion="fade-right">Pencapaian</h2>
            <div class="pb-band-grid mt-8" data-motion-stagger="0.1" data-motion-children="pop">
                @foreach ($statistik as $item)
                    <div class="pb-band-stat">
                        <b data-count>{{ $item->total }}</b>
                        <span class="mt-2 block text-sm font-semibold text-white/85">{{ $item->platform }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4. HIGHLIGHT PENAMPILAN — daftar berderet, tahun besar --}}
    <section class="bg-(--pb-bone) text-(--pb-ink)" aria-labelledby="pf-hl">
        <div class="pb-wrap pb-section">
            <div class="mb-10 flex items-end justify-between gap-4">
                <h2 id="pf-hl" class="pb-h2" data-split>Highlight Penampilan</h2>
                <span class="pb-num hidden md:block" aria-hidden="true">02</span>
            </div>
            <div data-motion-stagger="0.08" data-motion-children="fade-up">
                @foreach ($highlight as $item)
                    <div class="pb-hl">
                        <span class="pb-hl-year">{{ $item->year }}</span>
                        <div class="flex flex-col gap-0.5">
                            <span class="text-lg font-extrabold tracking-tight md:text-xl">{{ $item->place }}</span>
                            <span class="text-sm text-black/65">{{ $item->description }}</span>
                        </div>
                        <i class="bi bi-arrow-up-right hidden text-xl text-black/30 md:block" aria-hidden="true"></i>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. KOLABORASI — kartu sedikit miring di atas pasir --}}
    <section class="bg-(--pb-sand) text-(--pb-ink)" aria-labelledby="pf-collab">
        <div class="pb-wrap pb-section">
            <h2 id="pf-collab" class="pb-h2 mb-10" data-motion="blur-up">Kolaborasi</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4" data-motion-stagger="0.08"
                data-motion-children="pop">
                @forelse ($collab as $item)
                    <div class="pb-collab">
                        <span class="text-lg font-extrabold tracking-tight">{{ $item->nama }}</span>
                        <span class="text-sm opacity-70">{{ $item->role }}</span>
                    </div>
                @empty
                    <span class="text-sm text-black/60">Belum ada data kolaborasi.</span>
                @endforelse
            </div>
        </div>
    </section>

    {{-- 6. MEDIA COVERAGE — dinding tipografi gelap --}}
    <section class="bg-(--pb-ink) text-(--pb-paper)" aria-labelledby="pf-media">
        <div class="pb-wrap pb-section">
            <h2 id="pf-media" class="pb-eyebrow mb-8 text-(--pb-accent-lift)" data-motion="fade-right">Media Coverage
            </h2>
            <div class="pb-wall" data-motion="blur-up">
                @forelse ($mediaCoverage as $item)
                    <span>{{ $item->nama_media }}</span>
                @empty
                    <p class="text-sm text-white/60">Belum ada data media coverage.</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- 7. BOOKING — kartu aksen bayangan keras --}}
    <section class="bg-(--pb-bone) text-(--pb-ink)" aria-labelledby="pf-booking">
        <div class="pb-wrap pb-section">
            <div class="pb-contact-card" data-motion="zoom">
                <h2 id="pf-booking" class="pb-h2">Booking &amp; Bisnis</h2>
                <p class="mt-4 max-w-xl text-base leading-relaxed text-white/85">
                    Untuk keperluan booking show, brand partnership, atau kolaborasi musik,
                    hubungi tim manajemen {{ $heroNama }}.
                </p>
                <div class="mt-8 flex flex-col md:mt-10" data-motion-stagger="0.1" data-motion-children="fade-up">
                    @forelse ($booking as $item)
                        <div
                            class="grid gap-1 border-t border-white/20 py-4 first:border-t-0 md:grid-cols-[13rem_1fr] md:items-baseline md:gap-6">
                            <span
                                class="text-xs font-bold uppercase tracking-widest text-white/75">{{ $item->label }}</span>
                            <a href="mailto:{{ $item->email }}" class="pb-mail-sm">{{ $item->email }}</a>
                        </div>
                    @empty
                        <span class="text-sm text-white/80">Belum ada data booking &amp; kontak.</span>
                    @endforelse
                </div>
            </div>
        </div>
    </section>

    {{-- 8. IKUTI — baris besar yang bergeser saat disentuh --}}
    <section id="ikuti" class="bg-(--pb-paper) text-(--pb-ink)" aria-labelledby="pf-ikuti">
        <div class="pb-wrap pb-section">
            <h2 id="pf-ikuti" class="pb-eyebrow mb-6 text-(--pb-accent)" data-motion="fade-right">Ikuti</h2>
            <div class="border-t border-(--pb-line)" data-motion-stagger="0.07" data-motion-children="fade-right">
                @forelse ($mediaSosial as $item)
                    <a href="{{ $item->url }}" target="_blank" rel="noopener noreferrer" class="pb-follow">
                        <span class="flex items-center gap-4">
                            <i class="bi {{ $ikonSosial($item->platform) }} text-[0.8em]" aria-hidden="true"></i>
                            {{ $item->platform }}
                        </span>
                        <i class="bi bi-arrow-up-right text-[0.8em]" aria-hidden="true"></i>
                    </a>
                @empty
                    <p class="py-4 text-sm text-black/60">Belum ada tautan media sosial.</p>
                @endforelse
            </div>
        </div>
    </section>

    @include('components/footer', ['ringkas' => true])
@endsection
