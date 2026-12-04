{{-- Merch v2: rak produk di kartu aksen lembut. Gambar memakai mix-blend multiply supaya latar putih
    foto menyatu dengan kartu. #store + .merchSwiper dipakai app.js & CSS panah. --}}
<section id="store" class="pb-merch" aria-labelledby="merch-heading">
    <div class="pb-wrap pb-section">
        <div class="mb-10 flex flex-wrap items-end justify-between gap-5 md:mb-14">
            <div class="flex flex-col gap-4">
                <p class="pb-eyebrow text-(--pb-accent)" data-motion="fade-right">Official store</p>
                <h2 id="merch-heading" class="pb-h2" data-split>Merchandise</h2>
            </div>
            <div data-motion="fade-up">
                <a href="{{ config('site.mavnus_url') }}" target="_blank" rel="noopener noreferrer"
                    class="pb-btn pb-btn--accent">
                    Belanja di Mavnus <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>
        <div class="swiper merchSwiper" data-motion="fade-up">
            <div class="swiper-wrapper">
                @foreach ($merchandise as $item)
                    <div class="swiper-slide">
                        <a href="{{ config('site.mavnus_url') }}" target="_blank" rel="noopener noreferrer"
                            class="pb-merch-card" aria-label="Beli {{ $item->merchandise_name }} di Mavnus">
                            <img src="{{ Storage::url('merchandise/' . $item->merchandise_cover) }}"
                                alt="{{ $item->merchandise_name }}" loading="lazy" decoding="async">
                            <p class="mt-3 flex items-center justify-between gap-3 px-1 text-sm font-bold">
                                <span class="line-clamp-1">{{ $item->merchandise_name }}</span>
                                <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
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
