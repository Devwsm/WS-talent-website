{{-- Panggung pembuka: satu layar penuh berisi media header, judul, daftar slide, dan kartu banner.
     #header + .videosSwiper + .content + .hero-bg dipakai app.js dan motion.blade.php. --}}
@php
    $isVideoFile = fn($file) => in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['mp4', 'webm', 'mov']);
    // Warna teks/ikon di atas warna aksen: gelap untuk warna terang, putih untuk warna gelap.
    $tinta = function (?string $hex) {
        [$r, $g, $b] = sscanf((string) $hex, '#%02x%02x%02x') + [0, 0, 0];

        return 0.299 * $r + 0.587 * $g + 0.114 * $b > 150 ? '#111111' : '#ffffff';
    };
    $pertama = $headers->first();
@endphp

{{-- Tirai pembuka, hanya pada kunjungan pertama di tab ini. Tanpa JavaScript tidak pernah muncul. --}}
<div class="pb-tirai" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div>
<script>
    (function() {
        try {
            if (sessionStorage.getItem("ws-tirai") || matchMedia("(prefers-reduced-motion: reduce)").matches)
        return;
            sessionStorage.setItem("ws-tirai", "1");
            document.documentElement.classList.add("pb-buka");
            setTimeout(function() {
                document.documentElement.classList.remove("pb-buka");
            }, 1800);
        } catch (e) {}
    })();
</script>

<div id="header" class="pb-stage" style="--aksen: {{ $pertama?->header_color ?? '#ffffff' }}">
    <div class="swiper videosSwiper">
        <div class="swiper-wrapper">
            @foreach ($headers as $item)
                <div class="swiper-slide relative overflow-hidden"
                    style="--warna: {{ $item->header_color }}; --tinta: {{ $tinta($item->header_color) }}">
                    @if ($isVideoFile($item->header_background))
                        <video muted loop playsinline data-video="{{ $loop->iteration }}" preload="none"
                            class="bg-video hero-bg absolute w-full h-full object-cover z-0">
                        </video>
                        @if ($item->header_poster)
                            {{-- Gambar HD menutupi video selagi dimuat atau tersendat. --}}
                            <img src="{{ Storage::url('header/poster/' . $item->header_poster) }}" alt=""
                                loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                @if ($loop->first) fetchpriority="high" @endif decoding="async"
                                class="hero-bg hero-poster absolute w-full h-full object-cover z-0">
                        @endif
                    @else
                        <img src="{{ Storage::url('header/background/' . $item->header_background) }}"
                            alt="{{ $item->header_name }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                            @if ($loop->first) fetchpriority="high" @endif decoding="async"
                            class="hero-bg absolute w-full h-full object-cover z-0">
                    @endif

                    <div class="content pb-stage-isi absolute inset-0 z-10">
                        <p class="pb-stage-label">
                            <img src="{{ Storage::url('header/img/' . $item->header_img) }}" alt=""
                                loading="{{ $loop->first ? 'eager' : 'lazy' }}" decoding="async">
                            <span>{{ $item->header_title }}</span>
                        </p>
                        <h2 @class([
                            'pb-stage-judul',
                            'is-panjang' => mb_strlen($item->header_name) > 18,
                        ])>{{ $item->header_name }}</h2>
                        <div class="pb-stage-aksi">
                            <a href="{{ $item->link_header }}" target="_blank" rel="noopener noreferrer" data-magnetic
                                class="pb-stage-putar">
                                <span><i class="bi bi-play-fill" aria-hidden="true"></i></span>
                                Watch Video
                            </a>
                            <p>{{ $item->header_description }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="pb-stage-dek">
        {{-- Daftar slide: garisnya terisi mengikuti waktu putar, bisa ditekan untuk loncat. --}}
        @if ($headers->count() > 1)
            <div class="pb-lagu" role="group" aria-label="Pilih sorotan">
                <button type="button" class="pb-lagu-jeda" data-jeda aria-label="Jeda putaran otomatis">
                    <i class="bi bi-pause-fill" aria-hidden="true"></i>
                </button>
                @foreach ($headers as $item)
                    <button type="button" class="pb-lagu-item" data-slide="{{ $loop->index }}"
                        style="--warna: {{ $item->header_color }}"
                        @if ($loop->first) aria-current="true" @endif>
                        <span>{{ $item->header_title }}</span>
                    </button>
                @endforeach
            </div>
        @endif

        @include('partials/site/home/banner')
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

        // Video lancar = gambar cadangan memudar. Tersendat lebih dari 0,4 detik = gambar tampil lagi.
        videos.forEach(video => {
            const slide = video.closest(".swiper-slide");
            let jeda;
            video.addEventListener("playing", () => {
                clearTimeout(jeda);
                slide.classList.add("is-lancar");
            });
            video.addEventListener("waiting", () => {
                clearTimeout(jeda);
                jeda = setTimeout(() => slide.classList.remove("is-lancar"), 400);
            });
        });

        function playVideo(index) {
            videos.forEach(video => {
                video.pause();
                if (video.dataset.loaded === "true") {
                    video.currentTime = 0;
                }
            });

            const activeVideo = videosEl.querySelector(`[data-video="${index}"]`);
            if (!activeVideo) return;
            // mulai dari gambar cadangan lagi sampai video benar-benar berjalan
            activeVideo.closest(".swiper-slide").classList.remove("is-lancar");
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
