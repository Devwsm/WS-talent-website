{{-- Teaser Inner Circle v2: tiket keanggotaan bersobekan. Teks & poin dari CMS Inner Circle
     (tab Konten → "Teaser di beranda situs artis"). id="inner-circle" dipakai tes & tautan. --}}
@php
    $sudahMasuk = \Illuminate\Support\Facades\Auth::guard('member')->check();
    $poin = ic_daftar('teaser_poin');
@endphp
<section id="inner-circle" aria-labelledby="inner-circle-heading" class="pb-ic">
    <div class="pb-wrap pb-section relative">
        <div class="pb-pass" data-motion="zoom">
            <div class="pb-pass-main flex flex-col gap-5">
                <p class="pb-eyebrow text-white/75 wrap-break-word max-w-full">{{ ic_teks('teaser.eyebrow') }}</p>
                <h2 id="inner-circle-heading" class="pb-h2 max-w-full wrap-break-word" data-split>
                    {{ ic_teks('teaser.judul') }}
                </h2>
                <p class="max-w-xl wrap-break-word text-base leading-relaxed text-white/85">
                    {{ ic_html('teaser.deskripsi') }}
                </p>
                @if ($poin->isNotEmpty())
                    <ul class="flex flex-wrap gap-2" data-motion-stagger="0.08" data-motion-children="pop">
                        @foreach ($poin as $butir)
                            <li class="pb-pass-point">
                                <i class="bi bi-{{ $butir->ikon }} shrink-0" aria-hidden="true"></i>
                                <span class="min-w-0 wrap-break-word">{{ $butir->judul }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <div class="pb-pass-stub">
                <div class="pb-pass-seal" aria-hidden="true">
                    <svg viewBox="0 0 120 120">
                        <defs>
                            <path id="pb-seal-path" d="M60,60 m-44,0 a44,44 0 1,1 88,0 a44,44 0 1,1 -88,0" />
                        </defs>
                        <text font-size="10.5" font-weight="700" letter-spacing="2.6" fill="currentColor">
                            <textPath href="#pb-seal-path">WS INNER CIRCLE ✦ WS INNER CIRCLE ✦ </textPath>
                        </text>
                    </svg>
                    <i class="bi bi-stars"></i>
                </div>
                <div class="flex w-full flex-col gap-3">
                    @if ($sudahMasuk)
                        <a href="{{ route('ic.beranda') }}" class="pb-btn pb-btn--cream">
                            {{ ic_teks('teaser.tombol.buka') }}
                        </a>
                    @else
                        <a href="{{ route('ic.daftar') }}" class="pb-btn pb-btn--cream">
                            {{ ic_teks('teaser.tombol.gabung') }}
                        </a>
                        <a href="{{ route('ic.masuk') }}" class="pb-btn pb-btn--line">
                            {{ ic_teks('teaser.tombol.masuk') }}
                        </a>
                    @endif
                </div>
                <a href="{{ route('ic.tentang') }}" class="pb-link text-sm text-white/80">
                    {{ ic_teks('teaser.tautan') }}
                </a>
            </div>
        </div>
    </div>
</section>
