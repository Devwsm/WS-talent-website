@props(['event', 'href' => null])
@php
    $tipe = ic_tipe_event()[$event->tipe] ?? ['label' => 'Acara', 'ikon' => 'ticket', 'warna' => 'lilac'];
    $bisaDibuka = $event->bisa_checkin && $href;
    $tag = $bisaDibuka ? 'a' : 'div';
    $catatan = $event->tipe === 'private' ? 'Tidak untuk umum' : (!$event->venue ? 'Venue belum diumumkan' : null);
    // Acara yang sudah lewat (batas sama dengan yang mengunci halaman acara): diberi lencana "Sudah lewat" dan dibuat kalem.
    $lewat = $event->sudah_berlalu;
@endphp
{{-- Kartu poster di daftar acara: poster tegak, lalu judul, tempat, dan tanggal. Acara privat atau tanpa venue tampil tanpa tautan. --}}
<{{ $tag }} @if ($bisaDibuka) href="{{ $href }}" @else aria-disabled="true" @endif
    class="ic-poster-kartu {{ $bisaDibuka ? '' : 'is-nonaktif' }} {{ $lewat ? 'is-lewat' : '' }}">
    <span class="ic-poster-kartu__gambar ic-warna-{{ $tipe['warna'] }}">
        @if ($event->poster_url)
            <img class="ic-foto-poster" src="{{ $event->poster_url }}" alt="Poster {{ $event->venue }}" width="300"
                height="533" loading="lazy" decoding="async">
        @else
            <x-ic.poster-placeholder :tipe="$tipe" />
        @endif
        @if ($event->sudah_checkin)
            <span class="ic-poster-kartu__lencana"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Sudah
                check-in</span>
        @elseif ($event->status_waktu === 'hari_ini')
            <span class="ic-poster-kartu__lencana">Hari ini</span>
        @endif
        {{-- Tanda info di pojok kiri atas: acara yang sudah lewat, check-in yang sedang dibuka, dan acara yang punya GL gratis.
             Acara yang sudah lewat tidak lagi menampilkan tanda check-in dan GL (keduanya sudah tidak bisa dipakai). --}}
        @php
            $tandaCheckin = !$lewat && $event->checkin_dibuka && !$event->sudah_checkin;
            $tandaGl = !$lewat && $event->punya_gl;
        @endphp
        @if ($lewat || $tandaCheckin || $tandaGl)
            <span class="ic-poster-kartu__tanda">
                @if ($lewat)
                    <span class="ic-tanda ic-tanda--lewat"><i class="bi bi-clock-history" aria-hidden="true"></i>
                        Sudah lewat</span>
                @endif
                @if ($tandaCheckin)
                    <span class="ic-tanda ic-tanda--buka"><i class="bi bi-broadcast" aria-hidden="true"></i>
                        {{ 'Check-in dibuka' }}</span>
                @endif
                @if ($tandaGl)
                    <span class="ic-tanda ic-tanda--gl {{ $event->gl_rebutan ? 'ic-tanda--rebutan' : '' }}"><i
                            class="bi {{ $event->gl_rebutan ? 'bi-lightning-charge-fill' : 'bi-ticket-perforated-fill' }}"
                            aria-hidden="true"></i>
                        GL gratis · {{ ic_mode_gl_label($event->gl_rebutan ? 'rebutan' : 'undian') }}</span>
                @endif
            </span>
        @endif
    </span>
    <b class="ic-poster-kartu__judul">{{ $event->venue ?? 'Venue belum diumumkan' }}</b>
    <span class="ic-poster-kartu__info">{{ $event->kota ?? 'Kota belum diumumkan' }}</span>
    <span
        class="ic-poster-kartu__info ic-poster-kartu__tanggal">{{ $event->tanggal->locale('id')->translatedFormat('D, j M Y') }}
        @if ($catatan)
            · {{ $catatan }}
        @endif
    </span>
    </{{ $tag }}>
