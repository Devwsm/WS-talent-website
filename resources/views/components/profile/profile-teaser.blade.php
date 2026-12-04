{{-- Teaser profil v2: "lembar" krem yang naik menutupi hero. Foto + lencana berputar di kiri,
     nama, bio singkat, statistik angka besar, dan tautan ke /profile di kanan. Semua data dari CMS Profile. --}}
@php
    $heroFoto =
        $hero->foto ?? null
            ? \Illuminate\Support\Facades\Storage::url('profile-hero/' . $hero->foto)
            : asset('aset/logo/whisnuSantika.jpg');
    $heroNama = $hero->nama ?? 'Whisnu Santika';
    $heroJudul = $hero->judul_singkat ?? 'DJ & Producer';
@endphp
<section id="profile-teaser" class="pb-sheet" aria-labelledby="profile-teaser-heading">
    <div class="pb-wrap pb-section grid items-center gap-14 lg:grid-cols-[0.85fr_1.15fr] lg:gap-20">
        <figure class="pb-portrait mx-auto w-full max-w-md lg:max-w-none" data-motion="blur-up">
            <div class="pb-portrait-inner">
                <img src="{{ $heroFoto }}" loading="lazy" decoding="async" alt="{{ $heroNama }}">
            </div>
            <div class="pb-badge" aria-hidden="true">
                <svg viewBox="0 0 120 120">
                    <defs>
                        <path id="pb-badge-path" d="M60,60 m-44,0 a44,44 0 1,1 88,0 a44,44 0 1,1 -88,0" />
                    </defs>
                    <text font-size="10.5" font-weight="700" letter-spacing="2.4" fill="currentColor">
                        <textPath href="#pb-badge-path">{{ strtoupper($heroNama) }} ✦ {{ strtoupper($heroJudul) }} ✦
                        </textPath>
                    </text>
                </svg>
                <i class="bi bi-vinyl-fill" aria-hidden="true"></i>
            </div>
        </figure>
        <div class="flex flex-col gap-7">
            <div class="flex flex-col gap-3">
                <p class="pb-eyebrow text-(--pb-accent)" data-motion="fade-right">{{ $heroJudul }}</p>
                <h2 id="profile-teaser-heading" class="pb-display" data-split>{{ $heroNama }}</h2>
                <p class="text-lg font-semibold text-black/60" data-motion="fade-up">
                    {{ rtrim(trim($hero->tagline ?? 'Pionir Indonesian Bounce'), ' —–-') }}</p>
            </div>
            <div class="flex flex-wrap gap-2" data-motion-stagger="0.06" data-motion-children="pop">
                @forelse ($genre as $item)
                    <span class="pb-chip">{{ $item->nama_genre }}</span>
                @empty
                    <span class="pb-chip">Indonesian Bounce</span>
                @endforelse
            </div>
            <p class="max-w-2xl text-base leading-relaxed text-black/75 md:text-lg" data-motion="fade-up">
                {{ $bio->konten ?? null ? \Illuminate\Support\Str::limit(strip_tags($bio->konten), 220) : 'Pionir Indonesian Bounce — memadukan EDM, dancehall, hip hop, dan afrobeat dalam satu identitas bunyi yang khas. Tampil di Tomorrowland Belgium 2024 dan Djakarta Warehouse Project, menjadikan Whisnu Santika salah satu DJ Indonesia dengan jangkauan global.' }}
            </p>
            <div class="pb-stats" data-motion-stagger="0.12" data-motion-children="pop">
                @foreach ($statistik as $item)
                    <div class="pb-stat">
                        <b data-count>{{ $item->total }}</b>
                        <span>{{ $item->platform }}</span>
                    </div>
                @endforeach
            </div>
            <div data-motion="fade-up">
                <a href="{{ route('profile') }}" class="pb-btn pb-btn--ink">
                    Lihat profil lengkap <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </div>
</section>
