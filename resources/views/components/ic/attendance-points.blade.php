@props(['event', 'pemenang', 'statusGl', 'poinGl', 'poinMandiri'])
{{-- Poin kamera kehadiran: pemenang GL dan check-in mandiri ditampilkan berdampingan, baris milik anggota ini
     ditandai. Poin baru masuk setelah disetujui tim WSM. --}}
@php
    // Hasil GL belum keluar: anggota masih bisa pindah ke baris pemenang GL.
    $bisaMenang = in_array($statusGl, ['belum_buka', 'buka', 'antri', 'menunggu', 'tertunda'], true);
    $baris = [];
    if ($event->punya_gl) {
        $baris[] = ['gl', 'Pemenang GL', 'Menang GL gratis', 'bi-ticket-perforated-fill', $poinGl, $pemenang];
    }
    $baris[] = [
        'mandiri',
        'Check-in mandiri',
        $event->punya_gl ? 'Tidak dapat GL' : 'Hadir di acara',
        'bi-geo-alt-fill',
        $poinMandiri,
        !$pemenang,
    ];
@endphp
<div class="ic-poin-hadir">
    <p class="ic-poin-hadir__judul">Poin setelah disetujui tim WSM</p>
    <ul>
        @foreach ($baris as [$jenis, $nama, $siapa, $ikon, $poin, $milikmu])
            <li
                class="ic-poin-hadir__baris ic-poin-hadir__baris--{{ $jenis }} {{ $milikmu ? 'ic-poin-hadir__baris--kamu' : '' }}">
                <i class="bi {{ $ikon }}" aria-hidden="true"></i>
                <span class="ic-poin-hadir__nama">{{ $nama }}
                    <small>{{ $siapa }}@if ($milikmu && $event->punya_gl)
                            · <b>{{ $bisaMenang ? 'kamu saat ini' : 'ini kamu' }}</b>
                        @endif
                    </small></span>
                <strong>+{{ ic_angka($poin) }}</strong>
            </li>
        @endforeach
    </ul>
    @if ($event->punya_gl)
        <p class="ic-poin-hadir__catatan">Satu acara cuma dapat salah satu, tidak dijumlah.</p>
    @endif
</div>
