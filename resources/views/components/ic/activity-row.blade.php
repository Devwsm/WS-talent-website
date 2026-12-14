@props(['aktivitas', 'lengkap' => false])
@php
    // Dua jenis baris Riwayat aktivitas: poin (model ic_poin, dengan `kategori`) dan GL gratis (`jenis = gl`, membuka popup tiket).
    // `lengkap` = halaman Riwayat aktivitas (tanggal + jam); tanpa itu = teaser di Profil dan Beranda (hanya tanggal).
    $jenis = data_get($aktivitas, 'jenis');
    $kategori = data_get($aktivitas, 'kategori', 'checkin');
    $labelJenis =
        [
            'checkin' => 'Check-in',
            'checkin_gl' => 'Check-in GL',
            'game' => 'Game',
            'profil' => 'Data profil',
            'manual' => 'Poin dari tim',
            'hadiah' => 'Penukaran hadiah',
            'koreksi' => 'Koreksi',
            // Dua tipe GL gratis: undian (acak) dan rebutan (first come, first served).
            'gl_undian' => 'GL ' . ic_mode_gl_label('undian'),
            'gl_rebutan' => 'GL ' . ic_mode_gl_label('rebutan'),
        ][$kategori] ?? 'Poin';
    $kelasJenis = 'ic-aktivitas__jenis--' . str_replace('_', '-', $kategori);
    $waktu =
        $aktivitas->tanggal->locale('id')->translatedFormat($lengkap ? 'D, j M Y · H.i' : 'j M Y') .
        ($lengkap ? ' WIB' : '');
@endphp
@if ($jenis === 'gl')
    {{-- Tanpa JavaScript tautan ini membuka catatan GL di halaman sendiri; dengan JavaScript jadi popup tiket supaya staf acara fokus ke tiketnya. --}}
    <a class="ic-aktivitas ic-aktivitas--gl ic-aktivitas--jenis-gl" href="{{ $aktivitas->tautan }}"
        data-ic-modal-buka="modal-gl-{{ $aktivitas->id }}">
        <span class="ic-aktivitas__ikon"><x-ic.icon :nama="$aktivitas->ikon" kelas="ic-ikon--kecil" /></span>
        <div>
            <b>{{ $aktivitas->judul }}</b>
            <small><span class="ic-aktivitas__jenis {{ $kelasJenis }}">{{ $labelJenis }}</span>
                {{ $aktivitas->keterangan }}</small>
            @if ($lengkap)
                <small>Dicatat {{ $waktu }}</small>
            @endif
        </div>
        <span
            class="ic-gl-saya__status ic-aktivitas__pil {{ $aktivitas->menang ? 'is-menang' : '' }}">{{ $aktivitas->status }}</span>
    </a>

    @if ($aktivitas->tiket)
        @push('modal')
            @php
                $tiket = $aktivitas->tiket;
                $ci = $tiket['checkin'] ?? null;
                $terverifikasi = auth('member')->user()?->email_verified_at !== null;
            @endphp
            <x-ic.modal :id="'modal-gl-' . $aktivitas->id" class="ic-modal--tiket" lembar :judul="$tiket['judul'] ?? 'Catatan GL'" eyebrow="Tiket GL">
                <x-ic.guest-list-card :kartu="$tiket" />

                {{-- Pemenang yang masih dalam waktu acara bisa check-in dari sini; pemindai QR dibuka di halaman acaranya. --}}
                @if ($ci)
                    <section class="ic-kartu-gl__poin" aria-label="Check-in acara">
                        <p class="ic-panel__judul">Mau dapat +{{ ic_angka($ci['poin']) }} poin?</p>
                        <p class="ic-bantuan">Setelah masuk, pindai QR acara dari staf untuk mencatat kehadiranmu.</p>
                        @if ($ci['status'] === 'sudah')
                            <button type="button" class="ic-tombol ic-tombol--penuh" disabled>Sudah check-in</button>
                        @elseif ($ci['status'] === 'siap' && $terverifikasi)
                            <a class="ic-tombol ic-tombol--penuh" href="{{ $ci['url'] }}">
                                <i class="bi bi-qr-code-scan" aria-hidden="true"></i> Pindai QR acara</a>
                        @else
                            <button type="button" class="ic-tombol ic-tombol--penuh"
                                disabled>{{ $terverifikasi ? $ci['label'] : 'Verifikasi emailmu dulu' }}</button>
                        @endif
                    </section>
                @endif
            </x-ic.modal>
        @endpush
    @endif
@else
    <div class="ic-aktivitas ic-aktivitas--jenis-{{ str_replace('_', '-', $kategori) }}">
        <span class="ic-aktivitas__ikon"><x-ic.icon :nama="$aktivitas->ikon" kelas="ic-ikon--kecil" /></span>
        <div>
            <b>{{ $aktivitas->judul }}</b>
            <small><span
                    class="ic-aktivitas__jenis ic-aktivitas__jenis--{{ str_replace('_', '-', $kategori) }}">{{ $labelJenis }}</span>
                {{ $waktu }} ·
                {{ match ($aktivitas->sumber ?? null) {'tukar' => 'Ditahan','kembali' => 'Dikembalikan',default => $aktivitas->jumlah < 0 ? 'Koreksi' : 'Terverifikasi'} }}</small>
        </div>
        <span
            class="ic-aktivitas__poin">{{ $aktivitas->jumlah > 0 ? '+' : '−' }}{{ ic_angka(abs($aktivitas->jumlah)) }}
            ✦</span>
    </div>
@endif
