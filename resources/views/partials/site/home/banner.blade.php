{{-- Banner sebagai kartu melayang di dalam panggung pembuka. #banner-slider + .bannerSwiper dipakai app.js (Swiper). --}}
@if ($banner->isNotEmpty())
    <section id="banner-slider" aria-label="Sorotan rilisan" class="pb-kartu">
        <div class="swiper bannerSwiper">
            <div class="swiper-wrapper">
                @foreach ($banner as $item)
                    <div class="swiper-slide">
                        <a href="{{ $item->link_banner }}" target="_blank" rel="noopener noreferrer" class="block">
                            <img src="{{ Storage::url('banner/' . $item->banner_cover) }}"
                                alt="{{ $item->banner_name }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                decoding="async" class="w-full object-cover">
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
