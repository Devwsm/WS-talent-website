@php
    // Tanpa banner, hero berada tepat di bawah navbar melayang, jadi isinya perlu ruang atas lebih besar.
    $adaBanner = isset($banner) && $banner->isNotEmpty();
@endphp
<div id="header" class="videos-cover w-full h-full">
    <div class="swiper videosSwiper h-full">
        <div class="swiper-wrapper">

            @foreach ($headers as $item)
                @php
                    $bgExtension = strtolower(pathinfo($item->header_background, PATHINFO_EXTENSION));
                    $isVideo = in_array($bgExtension, ['mp4', 'webm', 'mov']);
                @endphp

                <div class="swiper-slide relative flex flex-col overflow-hidden">
                    @if ($isVideo)
                        <video muted loop playsinline data-video="{{ $loop->iteration }}" preload="none"
                            class="bg-video hero-bg absolute w-full h-full object-cover z-0 bg-black">
                        </video>
                    @else
                        <img src="{{ Storage::url('header/background/' . $item->header_background) }}"
                            alt="{{ $item->header_name }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                            @if ($loop->first) fetchpriority="high" @endif decoding="async"
                            class="hero-bg absolute w-full h-full object-cover z-0 bg-black">
                    @endif

                    <div
                        class="content pb-hero-veil absolute inset-0 z-10
                        flex flex-col justify-center items-center text-white text-center gap-3 px-5 pb-24 md:gap-4 md:px-12 {{ $adaBanner ? 'pt-6 md:pt-8' : 'pt-24' }}">
                        <span style="border-color: {{ $item->header_color }}99;"
                            class="inline-flex items-center gap-2 w-fit bg-white/15 backdrop-blur border rounded-full px-3 py-1 text-white text-xs">
                            <span style="background-color: {{ $item->header_color }}99;" aria-hidden="true"
                                class="w-2 h-2 rounded-full animate-pulse"></span>
                            <span class="eq" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                            {{ $item->header_title }}
                        </span>
                        <img src="{{ Storage::url('header/img/' . $item->header_img) }}"
                            loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                            @if ($loop->first) fetchpriority="high" @endif decoding="async"
                            alt="{{ $item->header_name }}"
                            class="h-auto object-cover w-28 sm:w-40 md:w-52 lg:w-64 xl:w-72 rounded-lg">
                        <div class="flex flex-col gap-2">
                            <h2
                                class="mx-auto max-w-4xl text-balance text-3xl md:text-5xl lg:text-6xl font-extrabold text-white tracking-tight leading-[1.02]">
                                {{ $item->header_name }}
                            </h2>
                            <p class="text-sm md:text-base text-white/80 max-w-xl mx-auto text-pretty">
                                {{ $item->header_description }}</p>
                            <div class="flex gap-3 justify-center pt-2">
                                <a href="{{ $item->link_header }}" target="_blank" rel="noopener noreferrer"
                                    data-magnetic class="pb-btn pb-btn--cream">
                                    <i class="bi bi-play-fill text-lg" aria-hidden="true"></i>
                                    <span>Watch Video</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

        </div>
        <div class="swiper-pagination"></div>
        <div class="swiper-button-next text-white"></div>
        <div class="swiper-button-prev text-white"></div>
        {{-- Penghitung slide + petunjuk scroll (dekoratif; angka diperbarui app.js) --}}
        <div class="pb-hero-meta" aria-hidden="true">
            <span class="pb-counter"><b data-hero-now>01</b> / <span
                    data-hero-total>{{ str_pad($headers->count(), 2, '0', STR_PAD_LEFT) }}</span></span>
            <span class="pb-cue">Scroll</span>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        const videosEl = document.querySelector(".videosSwiper");
        if (!videosEl) return;

        const videoSources = {
            @foreach ($headers as $item)
                @php
                    $bgExtension = strtolower(pathinfo($item->header_background, PATHINFO_EXTENSION));
                    $isVideo = in_array($bgExtension, ['mp4', 'webm', 'mov']);
                @endphp
                @if ($isVideo)
                    {{ $loop->iteration }}: "{{ Storage::url('header/background/' . $item->header_background) }}",
                @endif
            @endforeach
        };

        const videos = videosEl.querySelectorAll(".bg-video");

        function playVideo(index) {
            videos.forEach(video => {
                video.pause();
                if (video.dataset.loaded === "true") {
                    video.currentTime = 0;
                }
            });

            const activeVideo = videosEl.querySelector(`[data-video="${index}"]`);
            if (!activeVideo) return;
            if (!activeVideo.dataset.loaded && videoSources[index]) {
                const source = document.createElement("source");
                source.src = videoSources[index];
                source.type = "video/mp4";
                activeVideo.appendChild(source);
                activeVideo.load();
                activeVideo.dataset.loaded = "true";
            }
            activeVideo.play().catch(() => {});
        }

        // Video latar berukuran besar (belasan MB): mulai diunduh SETELAH halaman selesai dimuat, supaya tidak
        // berebut bandwidth dengan gambar yang tampil pertama (LCP). Mode Hemat Data: video pertama tidak diputar.
        if (videos.length > 0) {
            const hematData = navigator.connection && navigator.connection.saveData;
            if (!hematData) {
                if (document.readyState === "complete") {
                    playVideo(1);
                } else {
                    window.addEventListener("load", () => playVideo(1), {
                        once: true
                    });
                }
            }
        }

        const swiper = videosEl.swiper;
        if (!swiper) return;
        swiper.on("slideChange", function() {
            playVideo(swiper.realIndex + 1);
        });

    });
</script>
