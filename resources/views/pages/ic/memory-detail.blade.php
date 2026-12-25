@extends('layouts.ic')

@section('title', 'Kenangan dari ' . $kenangan->nama_member)

@php
    $kategori = ic_kategori_kenangan(true)[$kenangan->kategori] ?? ['label' => 'Kenangan', 'ikon' => 'sparkles'];
    $terverifikasi = $member->email_verified_at !== null;
    $urlFoto = $kenangan->foto ? \Illuminate\Support\Facades\Storage::url($kenangan->foto) : null;
@endphp

@section('content')
    <p class="ic-eyebrow"><a class="ic-tautan" href="{{ route('ic.komunitas', ['tab' => 'galeri']) }}"><i
                class="bi bi-arrow-left" aria-hidden="true"></i> Galeri Kenangan</a></p>

    {{-- HP: satu kolom (foto, cerita, komentar). Tab dan desktop: foto di kiri, percakapan di kanan. --}}
    <article class="ic-kenangan ic-pos">
        <div class="ic-pos__panggung {{ $urlFoto ? '' : 'ic-warna-' . $kenangan->warna }}" data-ic-ketuk-suka>
            @if ($urlFoto)
                {{-- Foto yang sama, diburamkan, mengisi ruang di samping foto. --}}
                <img class="ic-pos__latar" src="{{ $urlFoto }}" alt="" aria-hidden="true" decoding="async">
            @endif
            <div class="ic-kenangan__sampul ic-warna-{{ $kenangan->warna }}">
                @if ($urlFoto)
                    <img src="{{ $urlFoto }}" alt="Foto kenangan dari {{ $kenangan->nama_member }}" width="640"
                        height="800" decoding="async" fetchpriority="high">
                @else
                    <x-ic.icon :nama="$kenangan->ikon" kelas="ic-ikon--sampul" />
                    <span class="ic-kenangan__bintang" aria-hidden="true">✳</span>
                @endif
            </div>
            <i class="bi bi-heart-fill ic-pos__hati" aria-hidden="true"></i>
        </div>

        <div class="ic-pos__sisi">
            <header class="ic-kenangan__atas ic-pos__kepala">
                <x-ic.avatar :member="$kenangan->member" kelas="ic-avatar--kecil" />
                <div>
                    <b>{{ $kenangan->nama_member }}</b>
                    <small>{{ $kenangan->tempat ? $kenangan->tempat . ' · ' : '' }}{{ $kenangan->tanggal->locale('id')->translatedFormat('j M Y') }}</small>
                </div>
                @if ($kenangan->milik_saya)
                    <form method="POST" action="{{ route('ic.kenangan.hapus', $kenangan->id_memory) }}" data-ic-konfirmasi
                        data-ic-sekali data-ic-konfirmasi-judul="Hapus kenangan ini?" data-ic-konfirmasi-tombol="Ya, hapus"
                        data-judul="Foto, cerita, dan komentarnya akan dihapus dari galeri dan tidak bisa dikembalikan.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="ic-hapus">Hapus</button>
                    </form>
                @endif
            </header>

            <div class="ic-pos__utas" data-ic-utas>
                <p class="ic-kenangan__caption ic-pos__cerita">{{ $kenangan->caption }}</p>

                <section class="ic-pos__komentar" id="komentar" aria-labelledby="judul-komentar">
                    <h2 class="ic-pos__judul" id="judul-komentar">Komentar ({{ $kenangan->jumlah_komentar }})</h2>

                    @forelse ($komentar as $k)
                        <div class="ic-komentar__baris">
                            <x-ic.avatar :member="$k->member" kelas="ic-avatar--kecil" />
                            <div class="ic-komentar__isi">
                                <p><b>{{ $k->nama_member }}</b> {{ $k->isi }}</p>
                                <div class="ic-komentar__meta">
                                    <time datetime="{{ $k->created_at->toIso8601String() }}"
                                        title="{{ $k->created_at->locale('id')->translatedFormat('j M Y, H.i') }}">{{ $k->created_at->locale('id')->diffForHumans() }}</time>
                                    @if ($k->member_id === $member->getKey() || $kenangan->milik_saya)
                                        <form method="POST"
                                            action="{{ route('ic.kenangan.komentar.hapus', $k->id_komentar) }}"
                                            data-ic-konfirmasi data-ic-sekali data-ic-konfirmasi-judul="Hapus komentar ini?"
                                            data-ic-konfirmasi-tombol="Ya, hapus"
                                            data-judul="Komentar akan dihapus permanen.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="ic-hapus">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="ic-bantuan ic-pos__kosong">Belum ada komentar. Jadilah yang pertama menyapa.</p>
                    @endforelse

                    @if ($komentar->hasPages())
                        <nav class="ic-aksi-baris ic-aksi-baris--halaman" aria-label="Halaman komentar">
                            @if ($komentar->onFirstPage())
                                <span class="ic-tombol ic-tombol--kecil ic-tombol--terang"
                                    aria-disabled="true">Sebelumnya</span>
                            @else
                                <a class="ic-tombol ic-tombol--kecil ic-tombol--terang"
                                    href="{{ $komentar->previousPageUrl() }}#komentar" rel="prev">Sebelumnya</a>
                            @endif
                            <span class="ic-bantuan">Halaman {{ $komentar->currentPage() }} dari
                                {{ $komentar->lastPage() }}</span>
                            @if ($komentar->hasMorePages())
                                <a class="ic-tombol ic-tombol--kecil" href="{{ $komentar->nextPageUrl() }}#komentar"
                                    rel="next">Berikutnya</a>
                            @else
                                <span class="ic-tombol ic-tombol--kecil ic-tombol--terang"
                                    aria-disabled="true">Berikutnya</span>
                            @endif
                        </nav>
                    @endif
                </section>
            </div>

            <div class="ic-pos__aksi">
                <div class="ic-pos__tombol">
                    <button type="button" class="ic-suka {{ $kenangan->disukai_saya ? 'is-suka' : '' }}"
                        aria-pressed="{{ $kenangan->disukai_saya ? 'true' : 'false' }}" aria-label="Suka"
                        data-ic-suka="{{ $kenangan->id_memory }}"
                        data-ic-suka-url="{{ route('ic.kenangan.suka', $kenangan->id_memory) }}">
                        <i class="bi {{ $kenangan->disukai_saya ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
                        <span>{{ $kenangan->jumlah_like }}</span>
                    </button>
                    @if ($terverifikasi)
                        <label class="ic-suka" for="komentar-isi" aria-label="Tulis komentar">
                            <i class="bi bi-chat" aria-hidden="true"></i>
                            <span>{{ $kenangan->jumlah_komentar }}</span>
                        </label>
                    @endif
                    <span class="ic-kenangan__tag"><x-ic.icon :nama="$kategori['ikon']" kelas="ic-ikon--mini" />
                        {{ $kategori['label'] }}</span>
                </div>
                <x-ic.likes :kenangan="$kenangan" />
            </div>

            @if ($terverifikasi)
                <form method="POST" action="{{ route('ic.kenangan.komentar', $kenangan->id_memory) }}" data-ic-sekali
                    novalidate class="ic-tulis" data-ic-tulis>
                    @csrf
                    <x-ic.avatar :member="$member" kelas="ic-avatar--kecil" />
                    <label class="ic-sr-saja" for="komentar-isi">Tulis komentar</label>
                    <textarea id="komentar-isi" name="isi" rows="1" maxlength="{{ $maksKomentar }}" placeholder="Tulis komentar…"
                        enterkeyhint="send" required @error('isi') aria-invalid="true" @enderror>{{ old('isi') }}</textarea>
                    <button type="submit" class="ic-tulis__kirim">Kirim</button>
                    <span class="ic-tulis__hitung" data-ic-hitung aria-live="polite" hidden></span>
                    @error('isi')
                        <p class="ic-galat" role="alert">{{ $message }}</p>
                    @enderror
                </form>
            @else
                <p class="ic-bantuan ic-tulis">Verifikasi emailmu dulu untuk menulis komentar.</p>
            @endif
        </div>
    </article>
@endsection

@push('modal')
    <x-ic.likes-modal />
@endpush
