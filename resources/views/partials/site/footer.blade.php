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
    <div class="pb-wrap flex flex-col gap-10 pt-16 pb-24 min-[1400px]:pb-10 md:gap-12 md:pt-20">
        @unless ($ringkas ?? false)
            <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex min-w-0 flex-1 flex-col gap-5" data-motion="fade-up">
                    <p class="pb-foot-label">Booking &amp; bisnis</p>
                    <h2 id="footer-booking" class="pb-h2">Ayo kerja bareng.</h2>

                    {{-- Pilih keperluan, satu email tampil. Murni radio + CSS: tetap jalan tanpa JavaScript. --}}
                    @if (($footerBooking ?? collect())->isNotEmpty())
                        <fieldset class="pb-foot-pilih">
                            <legend class="sr-only">Pilih keperluan</legend>
                            @foreach ($footerBooking as $item)
                                <input type="radio" name="footer-keperluan" id="footer-k{{ $loop->index }}"
                                    class="sr-only" @checked($loop->first)>
                                <label for="footer-k{{ $loop->index }}">{{ $item->label }}</label>
                                <div class="pb-foot-panel">
                                    <a href="mailto:{{ $item->email }}"
                                        class="pb-foot-mail">{{ \Illuminate\Support\Str::before($item->email, '@') }}<wbr>{{ '@' . \Illuminate\Support\Str::after($item->email, '@') }}</a>
                                    <button type="button" class="pb-foot-salin" data-salin="{{ $item->email }}" hidden
                                        aria-label="Salin alamat {{ $item->email }}">
                                        <i class="bi bi-copy" aria-hidden="true"></i> <span aria-live="polite">Salin</span>
                                    </button>
                                </div>
                            @endforeach
                        </fieldset>
                    @endif
                </div>

                <nav aria-label="Media sosial" class="social-media flex shrink-0 flex-wrap gap-3" data-motion="fade-up"
                    data-motion-delay="0.1">
                    @foreach ($socials as $social)
                        <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer"
                            aria-label="{{ $social['platform'] }} Whisnu Santika" title="{{ $social['platform'] }}"
                            class="pb-social">
                            <i class="bi {{ $iconFor($social['platform']) }}" aria-hidden="true"></i>
                        </a>
                    @endforeach
                </nav>
            </div>

            {{-- Genre jadi pad ala DJ: tekan satu, irama gelombang di bawah ikut berubah. --}}
            @if (($footerGenre ?? collect())->isNotEmpty())
                <section aria-label="Genre" class="flex flex-col gap-3">
                    <p class="pb-foot-label">Tekan genre, lihat iramanya</p>
                    <div class="pb-foot-pad">
                        @foreach ($footerGenre as $item)
                            <button type="button" aria-pressed="false">{{ $item->nama_genre }}</button>
                        @endforeach
                    </div>
                </section>
            @endif

            @if (($footerMedia ?? collect())->isNotEmpty())
                <p class="pb-foot-liput">
                    <span>Diliput oleh</span>
                    @foreach ($footerMedia as $item)
                        <b>{{ $item->nama_media }}</b>
                    @endforeach
                </p>
            @endif
        @endunless

        {{-- Gelombang suara: naik mengikuti kursor atau jari. Hiasan saja. --}}
        <div class="pb-foot-gelombang" aria-hidden="true">
            @for ($i = 0; $i < 72; $i++)
                <i style="--t: {{ 18 + (($i * 37) % 53) }}%; --j: -{{ ($i % 9) * 0.17 }}s"></i>
            @endfor
        </div>

        <div class="flex flex-col gap-3 border-t border-white/15 pt-5 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-white/70">Copyright &copy; {{ date('Y') }} wahsudahmonday. All rights reserved.
            </p>
            <nav aria-label="Tautan footer" class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <a href="{{ route('privasi') }}" class="pb-link text-xs text-white/80">Kebijakan Privasi</a>
                <a href="{{ route('profile') }}" class="pb-link text-xs text-white/80">Profil lengkap →</a>
            </nav>
        </div>
    </div>
</footer>
<script>
    (function() {
        const footer = document.querySelector(".pb-footer");
        if (!footer) return;

        // Tombol "Salin" hanya muncul kalau browser mengizinkan menyalin.
        if (navigator.clipboard) {
            footer.querySelectorAll("[data-salin]").forEach(function(tombol) {
                const teks = tombol.querySelector("span");
                let jeda;
                tombol.hidden = false;
                tombol.addEventListener("click", function() {
                    navigator.clipboard.writeText(tombol.dataset.salin).then(function() {
                        teks.textContent = "Tersalin ✓";
                        clearTimeout(jeda);
                        jeda = setTimeout(function() {
                            teks.textContent = "Salin";
                        }, 1800);
                    }).catch(function() {
                        teks.textContent = "Gagal menyalin";
                    });
                });
            });
        }

        const gelombang = footer.querySelector(".pb-foot-gelombang");
        const batang = Array.from(gelombang.children);
        const pad = Array.from(footer.querySelectorAll(".pb-foot-pad button"));

        // Tiap pad punya bentuk dan tempo gelombang sendiri.
        pad.forEach(function(tombol, n) {
            tombol.addEventListener("click", function() {
                pad.forEach(function(lain) {
                    lain.setAttribute("aria-pressed", String(lain === tombol));
                });
                batang.forEach(function(b, i) {
                    const tinggi = 15 + 80 * Math.abs(Math.sin(i * (n + 2) * 0.11));
                    b.style.setProperty("--t", tinggi.toFixed(0) + "%");
                });
                gelombang.style.setProperty("--tempo", (0.5 + (n % 4) * 0.22) + "s");
            });
        });

        function angkat(x) {
            batang.forEach(function(b) {
                const kotak = b.getBoundingClientRect();
                const dekat = Math.max(0, 1 - Math.abs(x - kotak.left) / 90);
                b.style.setProperty("--naik", (1 + dekat * 0.9).toFixed(2));
                b.style.opacity = 0.35 + dekat * 0.65;
            });
        }
        gelombang.addEventListener("pointermove", function(e) {
            angkat(e.clientX);
        }, {
            passive: true
        });
        gelombang.addEventListener("pointerleave", function() {
            angkat(-999);
        });
    })();
</script>
