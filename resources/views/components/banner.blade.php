{{-- Banner v2: bingkai kartu di atas latar hitam, dengan cahaya latar (blur gambar banner aktif) di kiri-kanan kartu. #banner-slider + .bannerSwiper dipakai app.js (Swiper). --}}
@if ($banner->isNotEmpty())
    <section id="banner-slider" aria-label="Sorotan rilisan" class="pb-banner w-full">
        {{-- Cahaya latar: gambar banner yang sama, di-blur lewat CSS. Dekoratif; yang aktif mengikuti slide (script di bawah). --}}
        <div class="pb-banner-ambient" aria-hidden="true">
            @foreach ($banner as $item)
                <img src="{{ Storage::url('banner/' . $item->banner_cover) }}" alt=""
                    loading="{{ $loop->first ? 'eager' : 'lazy' }}" decoding="async"
                    class="pb-banner-glow{{ $loop->first ? ' is-active' : '' }}">
            @endforeach
        </div>
        <div class="pb-banner-frame" data-motion="clip-up">
            <div class="swiper bannerSwiper w-full">
                <div class="swiper-wrapper">
                    @foreach ($banner as $item)
                        <div class="swiper-slide">
                            <a href="{{ $item->link_banner }}" target="_blank" rel="noopener noreferrer" class="block">
                                <img src="{{ Storage::url('banner/' . $item->banner_cover) }}"
                                    alt="{{ $item->banner_name }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                    decoding="async" @if ($loop->first) fetchpriority="high" @endif
                                    class="object-cover w-full">
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const swiper = document.querySelector(".bannerSwiper")?.swiper;
            const glows = document.querySelectorAll(".pb-banner-glow");
            if (!swiper || glows.length < 2) return;
            swiper.on("realIndexChange", () => {
                glows.forEach((g, i) => g.classList.toggle("is-active", i === swiper.realIndex));
            });
        });
    </script>
@endif
