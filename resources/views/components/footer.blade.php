@php
    // Ikon Bootstrap Icons per platform — dicocokkan dari nama platform yang diisi di dashboard.
    $iconMap = [
        'instagram' => 'bi-instagram',
        'tiktok' => 'bi-tiktok',
        'youtube' => 'bi-youtube',
        'spotify' => 'bi-spotify',
        'soundcloud' => 'bi-soundcloud',
        'apple' => 'bi-apple',
        'facebook' => 'bi-facebook',
        'twitter' => 'bi-twitter-x',
        'x.com' => 'bi-twitter-x',
        'whatsapp' => 'bi-whatsapp',
        'linkedin' => 'bi-linkedin',
    ];
    $iconFor = function (string $platform) use ($iconMap): string {
        $name = strtolower($platform);
        foreach ($iconMap as $key => $icon) {
            if (str_contains($name, $key)) {
                return $icon;
            }
        }
        return 'bi-link-45deg';
    };

    $socials = ($footerSosial ?? collect())->isNotEmpty()
        ? $footerSosial->map(fn($s) => ['platform' => $s->platform, 'url' => $s->url])->all()
        : [
            // Fallback kalau belum ada data media sosial di dashboard.
            ['platform' => 'Instagram', 'url' => 'https://www.instagram.com/whisnusantika'],
            ['platform' => 'TikTok', 'url' => 'https://www.tiktok.com/@whisnusantika'],
            ['platform' => 'YouTube', 'url' => 'https://youtube.com/@whisnusantika'],
            ['platform' => 'Spotify', 'url' => 'https://open.spotify.com/artist/6gvsmDZKW5wRvjKCPnbHDh'],
        ];
@endphp

<footer class="pb-footer">
    <div class="pb-wrap flex flex-col gap-14 pt-16 pb-8 md:pt-24">
        @unless ($ringkas ?? false)
            {{-- Ajakan utama: booking. Email pertama jadi tautan besar; sisanya daftar kecil di bawahnya. --}}
            <div class="grid gap-12 lg:grid-cols-[1.2fr_1fr] lg:gap-20">
                <div class="flex flex-col gap-6" data-motion="fade-up">
                    <p class="pb-eyebrow text-white/75">Booking &amp; bisnis</p>
                    @if (($footerBooking ?? collect())->isNotEmpty())
                        <section aria-labelledby="footer-booking" class="flex flex-col gap-8">
                            <h2 id="footer-booking" class="pb-h2">Ayo kerja bareng.</h2>
                            <ul class="flex flex-col gap-6">
                                @foreach ($footerBooking as $item)
                                    <li class="flex flex-col gap-2">
                                        <span
                                            class="text-xs font-semibold uppercase tracking-widest text-white/70">{{ $item->label }}</span>
                                        <a href="mailto:{{ $item->email }}" class="pb-foot-mail">{{ $item->email }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @else
                        <h2 class="pb-h2">Ayo kerja bareng.</h2>
                    @endif
                </div>
                <div class="flex flex-col gap-10">
                    @if (($footerGenre ?? collect())->isNotEmpty())
                        <section aria-labelledby="footer-genre" data-motion="fade-up" data-motion-delay="0.05">
                            <h2 id="footer-genre" class="pb-foot-label">Genre</h2>
                            <ul class="flex flex-wrap gap-2">
                                @foreach ($footerGenre as $item)
                                    <li class="pb-foot-chip">{{ $item->nama_genre }}</li>
                                @endforeach
                            </ul>
                        </section>
                    @endif
                    @if (($footerMedia ?? collect())->isNotEmpty())
                        <section aria-labelledby="footer-media" data-motion="fade-up" data-motion-delay="0.1">
                            <h2 id="footer-media" class="pb-foot-label">Media coverage</h2>
                            <ul class="flex flex-wrap gap-2">
                                @foreach ($footerMedia as $item)
                                    <li class="pb-foot-chip">{{ $item->nama_media }}</li>
                                @endforeach
                            </ul>
                        </section>
                    @endif
                    <section aria-labelledby="footer-ikuti" data-motion="fade-up" data-motion-delay="0.15">
                        <h2 id="footer-ikuti" class="pb-foot-label">Ikuti</h2>
                        <nav aria-label="Media sosial" class="social-media flex flex-wrap gap-3">
                            @foreach ($socials as $social)
                                <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer"
                                    aria-label="{{ $social['platform'] }} Whisnu Santika" title="{{ $social['platform'] }}"
                                    class="pb-social">
                                    <i class="bi {{ $iconFor($social['platform']) }}" aria-hidden="true"></i>
                                </a>
                            @endforeach
                        </nav>
                    </section>
                </div>
            </div>

        @endunless

        <img src="{{ asset('aset/logo/Whisnu-Santika_Logo-2025-White.webp') }}" alt="" aria-hidden="true"
            width="960" height="137" loading="lazy" decoding="async" class="pb-wordmark">

        <div class="flex flex-col gap-4 border-t border-white/20 pt-6 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-white/75">Copyright &copy; {{ date('Y') }} wahsudahmonday. All rights reserved.
            </p>
            <nav aria-label="Tautan footer" class="flex flex-wrap items-center gap-x-6 gap-y-2">
                <a href="{{ route('privasi') }}" class="pb-link text-sm text-white/85">Kebijakan Privasi</a>
                <a href="{{ route('profile') }}" class="pb-link text-sm text-white/85">Profil lengkap →</a>
                <a href="#" class="pb-btn pb-btn--line min-h-11! px-4! text-[0.7rem]!">
                    Ke atas <i class="bi bi-arrow-up" aria-hidden="true"></i>
                </a>
            </nav>
        </div>
    </div>
</footer>
