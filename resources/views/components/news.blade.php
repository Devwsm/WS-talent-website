{{-- Berita v2: editorial di atas pasir. Berita pertama (terbaru) jadi kartu utama besar; sisanya rel kartu
     kecil (geser di HP, 3 kolom di desktop). Urutan DOM = urutan terbaru → lama (dijaga tes). --}}
@php
    $beritaUtama = $news->first();
    $beritaLain = $news->slice(1)->values();
@endphp
<section class="pb-news" aria-labelledby="news-heading">
    <div class="pb-wrap pb-section flex flex-col gap-10">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex flex-col gap-3">
                <p class="pb-eyebrow text-(--pb-accent)" data-motion="fade-right">Kabar terbaru</p>
                <h2 id="news-heading" class="pb-h2" data-split>Berita Terbaru</h2>
            </div>
            <p class="max-w-xs text-sm leading-relaxed text-black/65" data-motion="fade-up">
                Liputan dan kabar seputar Whisnu Santika dari berbagai media.
            </p>
        </div>

        <a href="{{ $beritaUtama->news_link }}" target="_blank" rel="noopener noreferrer"
            aria-label="Baca berita: {{ $beritaUtama->news_title }}" class="group block" data-motion="clip-up">
            <article class="pb-feature">
                <div class="pb-media aspect-square md:aspect-auto md:min-h-104">
                    <img src="{{ Storage::url('news/' . $beritaUtama->news_cover) }}"
                        alt="{{ $beritaUtama->news_title }}" loading="lazy" decoding="async">
                </div>
                <div class="flex flex-col justify-center gap-5 p-6 md:p-10 lg:p-14">
                    <div class="flex flex-wrap items-center gap-3">
                        <span
                            class="text-sm font-extrabold uppercase tracking-wider">{{ $beritaUtama->news_source }}</span>
                        <span class="pb-date">{{ $beritaUtama->news_date }}</span>
                    </div>
                    <h3
                        class="text-2xl font-extrabold leading-tight tracking-tight line-clamp-4 md:text-3xl xl:text-4xl">
                        {{ $beritaUtama->news_title }}
                    </h3>
                    <p class="text-base leading-relaxed text-black/70 line-clamp-4">{!! $beritaUtama->news_description !!}</p>
                    <span aria-hidden="true" class="pb-btn pb-btn--ink w-fit">
                        Baca selengkapnya <i class="bi bi-arrow-up-right"></i>
                    </span>
                </div>
            </article>
        </a>

        @if ($beritaLain->isNotEmpty())
            <div class="pb-rail hide-scrollbar" data-motion-stagger="0.1" data-motion-children="fade-up">
                @foreach ($beritaLain as $item)
                    <a href="{{ $item->news_link }}" target="_blank" rel="noopener noreferrer"
                        aria-label="Baca berita: {{ $item->news_title }}" class="group block">
                        <article class="pb-card">
                            <div class="pb-media aspect-4/3">
                                <img src="{{ Storage::url('news/' . $item->news_cover) }}"
                                    alt="{{ $item->news_title }}" loading="lazy" decoding="async">
                            </div>
                            <div class="flex flex-1 flex-col gap-3 p-5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="text-xs font-extrabold uppercase tracking-wider">{{ $item->news_source }}</span>
                                    <span class="pb-date">{{ $item->news_date }}</span>
                                </div>
                                <h3 class="text-lg font-extrabold leading-snug tracking-tight line-clamp-3">
                                    {{ $item->news_title }}
                                </h3>
                                <p class="text-sm leading-relaxed text-black/65 line-clamp-3">{!! $item->news_description !!}
                                </p>
                                <span aria-hidden="true"
                                    class="mt-auto pt-2 text-xs font-bold uppercase tracking-widest text-(--pb-accent)">
                                    Baca <i class="bi bi-arrow-right"></i>
                                </span>
                            </div>
                        </article>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</section>
