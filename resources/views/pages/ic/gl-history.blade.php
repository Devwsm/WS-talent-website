@extends('layouts.ic')

@section('title', 'Catatan GL')

@section('content')
    {{-- Catatan GL gratis yang berdiri sendiri dari acaranya: tetap bisa dibuka walau acara sudah berlalu atau dihapus. --}}
    <article class="ic-kartu-halaman">
        <a class="ic-tautan" href="{{ route('ic.profil') }}#riwayat">← Riwayat aktivitas</a>

        <header>
            <p class="ic-eyebrow">Catatan GL</p>
            <h1 class="ic-judul-bagian">GL gratis · {{ $baris->acara_venue ?? ($baris->acara_kode ?? 'Acara') }}</h1>
        </header>

        <section class="ic-panel" aria-label="Rincian GL">
            <dl>
                <dt class="ic-bantuan">Hasil undian</dt>
                <dd><b>{{ $status }}</b></dd>

                <dt class="ic-bantuan">Tanggal acara</dt>
                <dd>{{ $baris->acara_tanggal?->locale('id')->translatedFormat('l, j F Y') ?? '-' }}</dd>

                <dt class="ic-bantuan">Tempat</dt>
                <dd>{{ $baris->acara_venue ?? '-' }}{{ $baris->acara_kota ? ', ' . $baris->acara_kota : '' }}</dd>

                <dt class="ic-bantuan">Mendaftar antrean</dt>
                <dd>{{ $baris->created_at?->locale('id')->translatedFormat('j F Y, H.i') }} WIB</dd>
            </dl>
        </section>

        <p class="ic-bantuan">
            @if ($baris->acara_dihapus)
                Acara ini sudah dihapus dari jadwal, tetapi catatan GL-mu tetap tersimpan di sini.
            @else
                Acara ini sudah lewat, jadi halaman acara dan Kartu GL tidak dibuka lagi. Catatan GL-mu tetap tersimpan di
                sini.
            @endif
        </p>
    </article>
@endsection
