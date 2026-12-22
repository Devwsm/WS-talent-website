@extends('layouts.ic')

@section('title', 'Beranda')

@section('content')
    <x-ic.verification-panel />

    <div class="ic-beranda">
        <section class="ic-hero ic-hero--beranda" aria-labelledby="judul-beranda">
            <p class="ic-eyebrow">{{ ic_teks('beranda.eyebrow') }}</p>
            <h1 class="ic-judul" id="judul-beranda">Beranda<span>.</span></h1>
            <h2 class="ic-hero__salam">
                {{ ic_teks('beranda.salam', ['nama' => \Illuminate\Support\Str::of($member->nama)->before(' ')]) }}</h2>
            <div class="ic-hero__tangan" aria-hidden="true">
                <x-ic.icon nama="ok-hand" kelas="ic-ikon--tangan" />
                <x-ic.icon nama="ok-hand" kelas="ic-ikon--tangan" />
            </div>
            <p class="ic-hero__teks">{{ ic_html('beranda.terima_kasih') }}</p>
            <a class="ic-hero__stiker" href="{{ route('ic.checkin') }}">{{ ic_teks('beranda.stiker') }}</a>
            <span class="ic-hero__bintang" aria-hidden="true">✳</span>
            <span class="ic-hero__cakram" aria-hidden="true"><span><img
                        src="{{ asset('aset/inner-circle/logo/wsic-wordmark-kompak.webp') }}" alt="" width="420"
                        height="185" decoding="async"></span></span>
        </section>

        <div class="ic-beranda__sisi">
            <x-ic.member-card :member="$member" />
            <x-ic.points-bar :member="$member" :berikutnya="$berikutnya" />
        </div>
    </div>

    @php $gameAktif = app(\App\Services\InnerCircle\IcGame::class)->aktif(); @endphp
    {{-- Pintasan: game (kalau aktif) lebih lebar, lalu Hadiah dan Galeri kenangan. --}}
    <div class="ic-pintasan {{ $gameAktif ? '' : 'ic-pintasan--tanpa-game' }}">
        @if (app(\App\Services\InnerCircle\IcGame::class)->aktif())
            {{-- Ajakan main game: kartu ringkas satu baris, tanpa kueri (batas poin dari pengaturan CMS). --}}
            <section class="ic-ajakan-game" aria-labelledby="judul-game-beranda">
                <a class="ic-ajakan-game__tautan" href="{{ route('ic.komunitas', ['tab' => 'game']) }}">
                    <span class="ic-ajakan-game__ikon" aria-hidden="true">
                        <img src="{{ asset('aset/game-mambo/pineapple.webp') }}" width="21" height="26"
                            alt="" loading="lazy" decoding="async">
                    </span>
                    <span class="ic-ajakan-game__isi">
                        <span class="ic-ajakan-game__label">{{ ic_teks('beranda.game.stiker') }}</span>
                        <b id="judul-game-beranda" class="ic-ajakan-game__judul">{{ ic_teks('beranda.game.judul') }}</b>
                        <span
                            class="ic-ajakan-game__teks">{{ ic_teks('beranda.game.deskripsi', app(\App\Services\InnerCircle\IcGame::class)->untukTeks()) }}</span>
                    </span>
                    <span class="ic-ajakan-game__tombol">{{ ic_teks('beranda.game.tombol') }} <i class="bi bi-arrow-right"
                            aria-hidden="true"></i></span>
                </a>
            </section>
        @endif

        <a class="ic-pintas ic-pintas--hadiah" href="{{ route('ic.hadiah') }}">
            <i class="bi bi-gift-fill" aria-hidden="true"></i>
            <span><b>Tukar poinmu</b><small>Cek hadiah yang bisa dibawa pulang</small></span>
        </a>
        <a class="ic-pintas ic-pintas--galeri" href="{{ route('ic.komunitas', ['tab' => 'galeri']) }}">
            <i class="bi bi-camera-fill" aria-hidden="true"></i>
            <span><b>Spill momenmu</b><small>Bagikan kenangan di galeri</small></span>
        </a>
    </div>

    @if ($glSaya->isNotEmpty())
        <div class="ic-bagian-kepala">
            <h2 class="ic-judul-bagian">GL gratis saya</h2>
            <a class="ic-tautan" href="{{ route('ic.checkin') }}">Semua acara →</a>
        </div>
        <div class="ic-gl-deret">
            @foreach ($glSaya as $gl)
                {{-- Pemenang langsung ke Kartu GL; yang masih antre ke halaman acara (tanpa tautan bila acaranya disembunyikan). --}}
                @php
                    $tautanGl =
                        $gl->tampil === 'menang'
                            ? route('ic.kartu-gl', $gl->event->kode)
                            : ($gl->event->bisa_checkin && $gl->event->tampil_di_anggota
                                ? route('ic.acara.detail', $gl->event->kode)
                                : null);
                @endphp
                @if ($tautanGl)
                <a class="ic-gl-saya" href="{{ $tautanGl }}">@else<div class="ic-gl-saya">
                @endif
                <span class="ic-gl-saya__tanggal" aria-hidden="true">
                    <b>{{ $gl->event->tanggal->format('d') }}</b>
                    <small>{{ $gl->event->tanggal->locale('id')->translatedFormat('M') }}</small>
                </span>
                <span class="ic-gl-saya__isi">
                    <b>{{ $gl->event->venue }}</b>
                    <span
                        class="ic-bantuan">{{ $gl->event->tanggal->locale('id')->translatedFormat('D, j M Y') }}{{ $gl->event->kota ? ' · ' . $gl->event->kota : '' }}</span>
                </span>
                <span
                    class="ic-gl-saya__status {{ $gl->tampil === 'menang' ? 'is-menang' : '' }}">{{ match ($gl->tampil) {'menang' => $gl->rebutan() ? 'Dapat · lihat kartu' : 'Menang · lihat kartu','menunggu' => 'Sandi dibuka ' . \App\Services\InnerCircle\GlService::jam('hasil_dibuka'),default => 'Dalam antrean'} }}</span>
                @if ($tautanGl)
                    </a>
                @else
        </div>
    @endif
    @endforeach
    </div>
    @endif

    <div class="ic-bagian-kepala">
        <h2 class="ic-judul-bagian">{{ ic_teks('beranda.aktivitas.judul') }}</h2>
        <a class="ic-tautan" href="{{ route('ic.profil') }}#riwayat">Lihat semua →</a>
    </div>
    <div class="ic-panel ic-daftar ic-daftar--rapat ic-linimasa">
        @forelse ($aktivitas as $a)
            <x-ic.activity-row :aktivitas="$a" />
        @empty
            <p class="ic-bantuan">{{ ic_html('beranda.aktivitas.kosong') }}</p>
        @endforelse
    </div>
@endsection
