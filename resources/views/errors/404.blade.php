@extends('template.layout')
@section('content')
    {{-- Halaman galat v2: angka besar bergaris tepi di atas latar gelap bersinar aksen. --}}
    <div
        class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-(--pb-ink) px-5 text-center text-white">
        <div class="pointer-events-none absolute -right-40 -top-40 h-160 w-160 rounded-full opacity-70"
            style="background: radial-gradient(closest-side, color-mix(in srgb, var(--pb-accent) 70%, transparent), transparent)">
        </div>
        <p class="pb-eyebrow relative text-(--pb-accent-lift)">Whisnu Santika</p>
        <h1 class="pb-display relative mt-4 text-(--pb-accent-lift)" style="font-size: clamp(7rem, 30vw, 17rem)">404</h1>
        <p class="relative mt-2 text-2xl font-extrabold tracking-tight md:text-3xl">Halaman tidak ditemukan</p>
        <p class="relative mt-3 max-w-md text-base leading-relaxed text-white/75">Halaman yang kamu cari tidak ada atau sudah
            dipindahkan.</p>
        <a href="{{ route('home') }}" class="pb-btn pb-btn--cream relative mt-8">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Beranda
        </a>
    </div>
@endsection
