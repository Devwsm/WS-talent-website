{{-- Banner v2: bingkai kartu di atas krem. #banner-slider + .bannerSwiper dipakai app.js (Swiper). --}}
@if ($banner->isNotEmpty())
    <section id="banner-slider" aria-label="Sorotan rilisan" class="pb-banner w-full">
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
@endif
