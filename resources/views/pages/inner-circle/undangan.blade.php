@extends('template.innerCirclePublikLayout')

@section('title', ic_teks('komunitas.game.undangan.judul'))
@section('deskripsi', ic_teks('komunitas.game.undangan.deskripsi'))
@section('og_gambar', asset('aset/og/og-ws-game.jpg'))

{{-- Halaman tujuan tautan yang dibagikan dari kartu story game. Teksnya bisa diubah di CMS menu Game (Halaman undangan);
     cara main memakai teks yang sama dengan tab Game. Gambar pratinjau link: public/aset/og/og-ws-game.jpg. --}}
@section('content')
    @php $aset = asset('aset/game-mambo'); @endphp
    <div class="ic-gk ic-gk--undangan">
        <section class="ic-gk__hero" aria-labelledby="judul-undangan">
            <div class="ic-gk__isi">
                <span class="ic-gk__stiker">{{ ic_teks('komunitas.game.undangan.stiker') }}</span>
                <h1 class="ic-gk__judul" id="judul-undangan">{{ ic_teks('komunitas.game.undangan.judul') }}</h1>
                <p class="ic-gk__intro">{{ ic_teks('komunitas.game.undangan.deskripsi') }}</p>
                <a class="ic-tombol ic-gk__tombol"
                    href="{{ route('ic.daftar') }}">{{ ic_teks('komunitas.game.undangan.tombol') }}
                    <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                <a class="ic-gk__masuk" href="{{ route('ic.masuk') }}">{{ ic_teks('komunitas.game.undangan.masuk') }}</a>
            </div>
            <div class="ic-gk__adegan" aria-hidden="true">
                <img class="ic-gk__latar" src="{{ $aset }}/cafe-beach.webp" width="320" height="280"
                    alt="" decoding="async">
                <img class="ic-gk__logo" src="{{ $aset }}/mambo-jambo-logo.webp" width="480" height="302"
                    alt="" decoding="async">
                <img class="ic-gk__jatuh ic-gk__jatuh--1" src="{{ $aset }}/pineapple.webp" width="21"
                    height="26" alt="">
                <img class="ic-gk__jatuh ic-gk__jatuh--2" src="{{ $aset }}/pineapple.webp" width="21"
                    height="26" alt="">
                <img class="ic-gk__jatuh ic-gk__jatuh--3" src="{{ $aset }}/beer.webp" width="19" height="29"
                    alt="">
                <span class="ic-gk__tokoh">
                    <img src="{{ $aset }}/dj-left.webp" width="100" height="147" alt="">
                    <img src="{{ $aset }}/basket.webp" width="100" height="147" alt="">
                </span>
            </div>
        </section>

        <section class="ic-gk__kartu ic-gk__kartu--cara" aria-labelledby="undangan-cara">
            <div class="ic-gk__kartu-kepala">
                <span class="ic-gk__kartu-ikon" aria-hidden="true"><img src="{{ $aset }}/pineapple.webp"
                        width="21" height="26" alt="" loading="lazy"></span>
                <h2 id="undangan-cara">{{ ic_teks('komunitas.game.cara.judul') }}</h2>
            </div>
            <ol class="ic-gk__daftar">
                <li>{{ ic_teks('komunitas.game.cara.satu') }}</li>
                <li>{{ ic_teks('komunitas.game.cara.dua') }}</li>
                <li>{{ ic_teks('komunitas.game.cara.tiga') }}</li>
                <li>{{ ic_teks('komunitas.game.cara.empat') }}</li>
            </ol>
        </section>
    </div>
@endsection
