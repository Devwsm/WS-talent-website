@extends('template.innerCircleLayout')

@section('title', 'Kartu GL')

@php
    $labelCheckin = [
        'sudah' => 'Sudah check-in',
        'belum' => 'Check-in dibuka ' . $event->jendela_buka->locale('id')->translatedFormat('j M H.i'),
        'tutup' => 'Check-in ditutup',
        'siap' => 'Pindai QR acara',
    ][$statusCheckin];
@endphp

@section('content')
    {{-- Halaman sendiri untuk tiket pemenang GL: tujuan tautan di Riwayat aktivitas dan Beranda, tanpa lewat halaman acara. --}}
    <article class="ic-kartu-halaman">
        <a class="ic-tautan" href="{{ route('ic.profil') }}#riwayat">← Riwayat aktivitas</a>

        <header>
            <p class="ic-eyebrow">Kartu GL</p>
            <h1 class="ic-judul-bagian">Kamu menang GL gratis 🎉</h1>
        </header>

        @if ($kartu)
            <x-inner-circle.kartu-gl :kartu="$kartu" />

            @if ($acaraTerbuka)
                <section class="ic-kartu-gl__poin" aria-labelledby="judul-gl-poin">
                    <p class="ic-panel__judul" id="judul-gl-poin">Mau dapat +{{ ic_angka($poinGl) }} poin?</p>
                    <p class="ic-bantuan">Setelah masuk, minta staf menunjukkan QR acara, lalu pindai QR itu untuk
                        mencatat kehadiranmu.</p>
                    @if ($statusCheckin === 'siap' && $terverifikasi)
                        {{-- Pemindai QR ada di halaman acara, jadi tombol ini membukanya. --}}
                        <a class="ic-tombol ic-tombol--penuh" href="{{ route('ic.acara.detail', $event->kode) }}">
                            <i class="bi bi-qr-code-scan" aria-hidden="true"></i> Pindai QR acara</a>
                    @else
                        <button type="button" class="ic-tombol ic-tombol--penuh"
                            disabled>{{ $statusCheckin === 'siap' ? 'Verifikasi emailmu dulu' : $labelCheckin }}</button>
                    @endif
                </section>
            @endif
        @else
            <p class="ic-bantuan">Kamu terpilih GL gratis. Kartu GL-mu belum bisa ditampilkan karena data akses acara
                belum lengkap. Tim WSM akan mengabari lewat email dan halaman ini.</p>
        @endif
    </article>
@endsection
