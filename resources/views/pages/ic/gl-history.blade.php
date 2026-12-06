@extends('layouts.ic')

@section('title', 'Tiket GL')

@section('content')
    {{-- Tiket GL dari riwayat: gaya sama dengan Kartu GL, tetap ada setelah acara selesai atau dihapus (kesan mengumpulkan tiket). --}}
    <article class="ic-kartu-halaman">
        <a class="ic-tautan" href="{{ route('ic.profil') }}#riwayat">← Riwayat aktivitas</a>

        <header>
            <p class="ic-eyebrow">Tiket GL</p>
            <h1 class="ic-judul-bagian">
                {{ $tiket['status_label'] === 'Menang GL' ? 'Kamu menang GL gratis 🎉' : 'Catatan GL' }}</h1>
        </header>

        <x-ic.guest-list-card :kartu="$tiket" />
    </article>
@endsection
