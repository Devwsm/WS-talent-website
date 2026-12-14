@extends('layouts.ic')

@section('title', 'Riwayat aktivitas')

@section('content')
    {{-- Riwayat aktivitas lengkap: semua poin dan GL dengan tanggal dan jam. Baris GL membuka popup tiket. --}}
    <a class="ic-tautan" href="{{ route('ic.profil') }}#riwayat">← Profil</a>

    <h1 class="ic-judul-bagian">Riwayat aktivitas</h1>
    <p class="ic-bantuan">Semua poin dan GL gratismu, terbaru di atas. Tekan baris GL untuk membuka tiketnya. GL punya dua
        tipe: Undian (diundi acak) dan Rebutan (siapa cepat dia dapat).</p>

    {{-- Legenda jenis poin: gaya baris dan lencananya berbeda supaya mudah dikenali. --}}
    <div class="ic-aktivitas__legenda" aria-label="Jenis riwayat">
        <span class="ic-aktivitas__jenis ic-aktivitas__jenis--checkin">Check-in</span>
        <span class="ic-aktivitas__jenis ic-aktivitas__jenis--checkin-gl">Check-in GL</span>
        <span class="ic-aktivitas__jenis ic-aktivitas__jenis--game">Game</span>
        <span class="ic-aktivitas__jenis ic-aktivitas__jenis--profil">Data profil</span>
        <span class="ic-aktivitas__jenis ic-aktivitas__jenis--manual">Poin dari tim</span>
        <span class="ic-aktivitas__jenis ic-aktivitas__jenis--hadiah">Penukaran hadiah</span>
        <span class="ic-aktivitas__jenis ic-aktivitas__jenis--koreksi">Koreksi</span>
        <span class="ic-aktivitas__jenis ic-aktivitas__jenis--gl-undian">GL {{ ic_mode_gl_label('undian') }}</span>
        <span class="ic-aktivitas__jenis ic-aktivitas__jenis--gl-rebutan">GL {{ ic_mode_gl_label('rebutan') }}</span>
    </div>

    <div class="ic-panel ic-daftar ic-daftar--rapat">
        @forelse ($riwayat as $a)
            <x-ic.activity-row :aktivitas="$a" lengkap />
        @empty
            <p class="ic-bantuan">Belum ada aktivitas. Check-in di acara atau antri GL untuk memulai.</p>
        @endforelse
    </div>

    @if ($riwayat->hasPages())
        <nav class="ic-aksi-baris ic-aksi-baris--halaman" aria-label="Halaman riwayat">
            @if ($riwayat->onFirstPage())
                <span class="ic-tombol ic-tombol--kecil ic-tombol--terang" aria-disabled="true">← Lebih baru</span>
            @else
                <a class="ic-tombol ic-tombol--kecil ic-tombol--terang" href="{{ $riwayat->previousPageUrl() }}"
                    rel="prev">← Lebih baru</a>
            @endif
            <span class="ic-bantuan">Halaman {{ $riwayat->currentPage() }} dari {{ $riwayat->lastPage() }}</span>
            @if ($riwayat->hasMorePages())
                <a class="ic-tombol ic-tombol--kecil" href="{{ $riwayat->nextPageUrl() }}" rel="next">Lebih lama →</a>
            @else
                <span class="ic-tombol ic-tombol--kecil" aria-disabled="true">Lebih lama →</span>
            @endif
        </nav>
    @endif
@endsection
