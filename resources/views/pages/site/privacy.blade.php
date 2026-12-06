@extends('layouts.site')

@section('title', 'Kebijakan Privasi — Whisnu Santika')
@section('meta_description',
    'Kebijakan privasi situs whisnusantika.com dan komunitas WS Inner Circle: data apa yang
    dikumpulkan, untuk apa, dan cara menghapus akunmu.')

@section('content')
    @include('partials/site/navbar')

    @php
        // Isi dari CMS (Konten > Kebijakan privasi) bila ada; kalau tidak, teks bawaan di partials/legal/privacy-default.blade.php.
        $privasi = app(\App\Services\InnerCircle\IcPrivasi::class);
        $isiKustom = $privasi->isi();
        $kontak = config('site.kontak_privasi');
        $diperbarui = \Illuminate\Support\Carbon::parse($privasi->diperbarui())
            ->locale('id')
            ->translatedFormat('j F Y');
    @endphp

    <article class="bg-(--pb-ink) text-white pt-32 pb-20">
        <div class="pb-wrap max-w-4xl">
            <p class="pb-eyebrow text-(--pb-accent-lift)">Diperbarui {{ $diperbarui }}</p>
            <h1 class="pb-display mt-5 mb-10" style="font-size: clamp(2.5rem, 8vw, 5rem)">Kebijakan Privasi</h1>
            @if ($isiKustom)
                {{-- Isi dari editor (sudah disaring HtmlSanitizer): hanya tag aman, jadi aman ditulis mentah. --}}
                <div
                    class="pb-doc text-white/80 leading-relaxed wrap-break-word [&_p]:mb-3 [&_h1]:text-3xl [&_h1]:font-bold [&_h1]:text-white [&_h1]:mt-12 [&_h1]:mb-3 [&_h2]:text-xl md:[&_h2]:text-2xl [&_h2]:font-bold [&_h2]:text-white [&_h2]:mt-12 [&_h2]:mb-3 [&_h3]:text-lg [&_h3]:font-semibold [&_h3]:text-white [&_h3]:mt-8 [&_h3]:mb-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-2 [&_ul]:mb-3 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:space-y-2 [&_ol]:mb-3 [&_a]:underline hover:[&_a]:text-white [&_strong]:text-white [&_blockquote]:border-l-2 [&_blockquote]:border-white/20 [&_blockquote]:pl-4 [&_blockquote]:mb-3">
                    {!! $isiKustom !!}
                </div>
            @else
                <div class="pb-doc">
                    @include('partials.legal.privacy-default', ['kontak' => $kontak])
                </div>
            @endif
        </div>
    </article>

    @include('partials/site/footer')
@endsection
