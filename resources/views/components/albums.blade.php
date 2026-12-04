{{-- Album v2: latar hitam, heading besar bergaris tepi, cover dengan piringan hitam yang menyembul
    saat disentuh. #new-music + .musicSwiper dipakai app.js, navbar (#new-music) & CSS panah. --}}
<section id="new-music" class="pb-albums" aria-labelledby="albums-heading">
    <div class="pb-wrap pb-section">
        <div class="mb-10 flex flex-wrap items-end justify-between gap-5 md:mb-14">
            <div class="flex flex-col gap-4">
                <p class="pb-eyebrow text-(--pb-accent-lift)" data-motion="fade-right">Diskografi</p>
                <h2 id="albums-heading" class="pb-display" data-motion="blur-up">
                    Rilisan
                </h2>
            </div>
            <p class="max-w-xs text-sm leading-relaxed text-white/70" data-motion="fade-up">
                Sentuh cover untuk membuka lagunya di Spotify.
            </p>
        </div>
        <div class="swiper musicSwiper" data-motion="fade-up">
            <div class="swiper-wrapper">
                @foreach ($albums as $item)
                    <div class="swiper-slide">
                        <a href="{{ $item->link_spotify }}" target="_blank" rel="noopener noreferrer"
                            class="group block" aria-label="Dengarkan {{ $item->albums_name }} di Spotify">
                            <div class="pb-album-art">
                                <span class="pb-disc" aria-hidden="true"></span>
                                <img src="{{ Storage::url('albums/' . $item->albums_cover) }}"
                                    alt="{{ $item->albums_name }}" loading="lazy" decoding="async">
                            </div>
                            <p class="mt-4 flex items-center justify-between gap-3 text-sm font-bold">
                                <span class="line-clamp-1">{{ $item->albums_name }}</span>
                                <i class="bi bi-spotify text-(--pb-accent-lift)" aria-hidden="true"></i>
                            </p>
                        </a>
                    </div>
                @endforeach
            </div>
            <div class="swiper-pagination"></div>
            <div class="swiper-button-next text-white"></div>
            <div class="swiper-button-prev text-white"></div>
        </div>
    </div>
</section>
