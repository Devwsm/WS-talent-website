@extends('layouts.ic')

@section('title', $event->venue ?? 'Acara')

@php
    $tipe = ic_tipe_event()[$event->tipe] ?? ['label' => 'Acara', 'ikon' => 'ticket', 'warna' => 'lilac'];
    $jamUndian = $waktuUndian->locale('id')->translatedFormat('D, j M \p\u\k\u\l H.i') . ' WIB';
    $jamBuka = $event->jendela_buka->locale('id')->translatedFormat('D, j M \p\u\k\u\l H.i') . ' WIB';

    // Lencana di atas poster: keadaan GL yang paling penting bagi anggota ini.
    // Jadwal GL ditanam di sistem (config inner_circle.gl), jadi kalimatnya tinggal membaca $jadwalGl (jam hari H, WIB).
    $namaMode = $modeRebutan ? 'Rebutan' : 'Undian';
    // Rebutan belum dibuka: selalu sebut tanggalnya (bukan hanya jam), supaya tidak dikira "hari ini 16.00".
    $bukaSingkat = $jadwalGl['buka_singkat'] ?? $jadwalGl['buka'] . ' WIB';
    $lencana = match ($statusGl) {
        'belum_buka' => 'Rebutan GL dibuka ' . $bukaSingkat . ' WIB',
        'buka' => $modeRebutan ? 'Rebutan GL dibuka · tutup ' . $jadwalGl['tutup'] : 'GL dibuka · diundi ' . $jamUndian,
        'penuh' => 'Antrean GL penuh',
        'antri' => $modeRebutan
            ? 'Kamu dapat slot GL · sandi dibuka ' . $jadwalGl['hasil'] . ' WIB'
            : 'Kamu dalam antrean · diundi ' . $jamUndian,
        'menunggu' => 'Sandi acara dibuka ' . $jadwalGl['hasil'] . ' WIB',
        'menang' => $modeRebutan ? 'Kamu dapat GL' : 'Kamu menang GL',
        'tidak_terpilih' => 'GL: tidak terpilih',
        'tertunda' => $namaMode . ' GL tertunda',
        'ditutup' => 'Antrean GL ditutup',
        default => null,
    };

    // Tombol yang belum bisa dipakai memuat dua baris: keterangan kecil di atas, hari + tanggal + jam di bawah.
    $waktuTombol = fn($w) => $w->locale('id')->translatedFormat('D, j M') . ' · ' . $w->format('H.i');
    $tombolCheckinDua = $statusCheckin === 'belum' ? ['Check-in dibuka', $waktuTombol($event->jendela_buka)] : null;
    $tombolGlDua = match ($statusGl) {
        'belum_buka' => ['GL dibuka', $bukaSingkat],
        'menunggu' => ['Sandi acara dibuka', $waktuTombol($event->hasil_dibuka_pada)],
        default => null,
    };

    $labelCheckin = [
        'sudah' => 'Sudah check-in',
        'belum' => 'Check-in dibuka ' . $event->jendela_buka->locale('id')->translatedFormat('j M H.i'),
        'tutup' => 'Check-in ditutup',
        'siap' => $pemenangGl ? 'Check-in (pindai QR)' : 'Check-in',
    ][$statusCheckin];

    $labelGlMati =
        [
            'tidak_ada' => 'Tidak ada GL',
            'belum_buka' => 'GL dibuka ' . $jadwalGl['buka'],
            'penuh' => 'Antrean penuh',
            'menunggu' => 'Sandi dibuka ' . $jadwalGl['hasil'],
            'ditutup' => 'Antrean GL ditutup',
            'tertunda' => $namaMode . ' tertunda',
            'menang' => 'Kamu menang GL',
            'tidak_terpilih' => 'Tidak terpilih',
        ][$statusGl] ?? null;
    $galatCheckin = $errors->first('kode');

    // Ajakan check-in di bawah penjelasan GL: anggota biasa dapat poin tanpa QR, pemenang GL dapat poin lewat pindai QR.
    $ajakCheckin =
        'Hadir di acaranya? Check-in di halaman ini dan dapatkan +' .
        ic_angka($poinMandiri) .
        ' poin. Pemenang GL dapat +' .
        ic_angka($poinGl) .
        ' poin lewat pindai QR dari staf.';
    $ajakPemenang = 'Setelah hadir, pindai QR acara dari staf dan dapatkan +' . ic_angka($poinGl) . ' poin.';
@endphp

@section('content')
    {{-- Rebutan belum dibuka: halaman memuat ulang sendiri saat jam buka tiba (data-ic-muat-ulang-detik, lihat inner-circle.js). --}}
    <article class="ic-acara" @if ($detikKeBuka !== null && $detikKeBuka <= 21600) data-ic-muat-ulang-detik="{{ $detikKeBuka }}" @endif>
        <div class="ic-acara__poster ic-warna-{{ $tipe['warna'] }}">
            @if ($event->poster_url)
                <img class="ic-foto-poster" src="{{ $event->poster_url }}" alt="Poster {{ $event->venue }}" width="450"
                    height="800" decoding="async" fetchpriority="high">
            @else
                <x-ic.poster-placeholder :tipe="$tipe" besar />
            @endif
            <a class="ic-acara__kembali" href="{{ route('ic.checkin') }}" aria-label="Kembali ke daftar acara">
                <i class="bi bi-chevron-left" aria-hidden="true"></i></a>
            @if ($lencana)
                <span class="ic-acara__lencana" role="status">{{ $lencana }}</span>
            @endif
        </div>

        <div class="ic-acara__isi">
            <div class="ic-acara__judul-baris">
                <h1 class="ic-acara__judul">{{ $event->venue }}</h1>
                {{-- Satu tombol bagikan: membuka kartu gambar untuk di-pamer ke story (kanvas di browser, lihat
                     resources/js/acara-bagikan.js). Tautan di kartu langsung ke acara ini; tamu yang belum login diarahkan ke
                     halaman Masuk lalu dikembalikan ke acara ini setelah masuk atau daftar (redirect()->intended). Teksnya beda menurut keadaan GL anggota: belum antri, sudah antri,
                     menang, atau belum terpilih. --}}
                <button type="button" class="ic-acara__bagikan" data-ic-modal-buka="modal-bagikan-acara" data-ab-bagikan
                    data-ab-venue="{{ $event->venue }}" data-ab-kota="{{ $event->kota }}"
                    data-ab-hari="{{ $event->tanggal->locale('id')->translatedFormat('l') }}"
                    data-ab-tanggal="{{ $event->tanggal->locale('id')->translatedFormat('j M Y') }}"
                    data-ab-tipe="{{ $tipe['label'] }}" data-ab-poster="{{ $event->poster_url }}"
                    data-ab-gl="{{ $event->punya_gl ? '1' : '0' }}"
                    data-ab-mode="{{ $modeRebutan ? 'rebutan' : 'undian' }}" data-ab-status="{{ $statusBagikan }}"
                    data-ab-nama="{{ $member->nama }}"
                    data-ab-avatar="{{ !empty($member->avatar) ? \Illuminate\Support\Facades\Storage::url($member->avatar) : '' }}"
                    data-ab-emoji="{{ $member->avatar_emoji ?? '😎' }}"
                    data-ab-tautan="{{ route('ic.acara.detail', $event->kode) }}"
                    data-ab-logo="{{ asset('aset/inner-circle/logo/wsic-wordmark.webp') }}" aria-label="Bagikan acara ini"
                    title="Bagikan acara ini">
                    <i class="bi bi-box-arrow-up" aria-hidden="true"></i></button>
            </div>

            <ul class="ic-acara__meta">
                <li><i class="bi bi-calendar-event" aria-hidden="true"></i>
                    <span>{{ $event->tanggal->locale('id')->translatedFormat('l, j F Y') }}</span>
                </li>
                <li><i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
                    <span>{{ $event->venue }}{{ $event->kota ? ', ' . $event->kota : '' }}</span>
                </li>
                <li><i class="bi bi-tag-fill" aria-hidden="true"></i> <span>{{ $tipe['label'] }}</span></li>
            </ul>

            @if (filled($event->deskripsi))
                <p class="ic-acara__deskripsi">{{ $event->deskripsi }}</p>
            @endif

            <x-ic.verification-panel />

            @if ($galatCheckin)
                <p class="ic-galat ic-galat--blok" role="alert">{{ $galatCheckin }}</p>
            @endif

            {{-- Pemenang membuka Kartu GL lewat tombol "Cek pemenang GL" (popup); panel ini untuk yang lain. --}}
            @if ($event->punya_gl && $statusGl !== 'menang')
                <section class="ic-panel" aria-labelledby="judul-info-gl">
                    <h2 class="ic-panel__judul ic-panel__judul--baris" id="judul-info-gl">GL gratis
                        <span class="ic-tanda ic-tanda--gl {{ $modeRebutan ? 'ic-tanda--rebutan' : '' }}"><i
                                class="bi {{ $modeRebutan ? 'bi-lightning-charge-fill' : 'bi-ticket-perforated-fill' }}"
                                aria-hidden="true"></i> {{ $namaMode }}</span>
                    </h2>
                    <p class="ic-bantuan">
                        @switch($statusGl)
                            @case('belum_buka')
                                GL acara ini sistem <b>Rebutan</b> (first come, first served): siapa cepat dia dapat selama kuota
                                masih ada. Antrean baru dibuka
                                <b>{{ $event->tanggal->isToday() ? 'hari ini, ' : '' }}{{ $jadwalGl['buka_lengkap'] }}</b>
                                dan ditutup pukul {{ $jadwalGl['tutup'] }} WIB di hari yang sama. Pukul
                                {{ $jadwalGl['hasil'] }} WIB sandi acara dibuka lewat Kartu GL untuk yang dapat slot.
                                {{ $ajakCheckin }}
                            @break

                            @case('buka')
                                @if ($modeRebutan)
                                    GL acara ini sistem <b>Rebutan</b>: siapa cepat dia dapat selama kuota masih ada. Antri
                                    sekarang sampai pukul {{ $jadwalGl['tutup'] }} WIB. Pukul {{ $jadwalGl['hasil'] }} WIB sandi
                                    acara dibuka lewat Kartu GL untuk yang dapat slot. Mau melepas slot? Bisa dibatalkan selama
                                    antrean belum ditutup. {{ $ajakCheckin }}
                                @else
                                    GL acara ini sistem <b>Undian</b>. Antri sampai pukul {{ $jadwalGl['tutup'] }} WIB, pemenang
                                    diundi acak pukul {{ $jadwalGl['undian'] }} WIB. Pukul {{ $jadwalGl['hasil'] }} WIB sandi
                                    acara
                                    dibuka lewat Kartu GL untuk pemenang. Mau membatalkan? Bisa selama antrean belum ditutup.
                                    {{ $ajakCheckin }}
                                @endif
                            @break

                            @case('penuh')
                                <b>Antrean penuh.</b> Semua kuota GL rebutan sudah terisi. Kalau ada yang membatalkan, slotnya
                                terbuka lagi dan bisa kamu ambil sampai pukul {{ $jadwalGl['tutup'] }} WIB. Muat ulang halaman ini
                                untuk mengecek. {{ $ajakCheckin }}
                            @break

                            @case('antri')
                                @if ($modeRebutan)
                                    Kamu sudah dapat slot GL. Pukul {{ $jadwalGl['hasil'] }} WIB Kartu GL berisi sandi acara muncul
                                    di halaman ini dan dikirim lewat email. Tidak jadi ikut? Batalkan antrean sebelum pukul
                                    {{ $jadwalGl['tutup'] }} WIB supaya slotmu bisa diambil anggota lain. {{ $ajakPemenang }}
                                @else
                                    Kamu sudah di antrean. Diundi pukul {{ $jadwalGl['undian'] }} WIB. Pukul
                                    {{ $jadwalGl['hasil'] }} WIB pemenang dapat Kartu GL berisi sandi acara, di halaman ini dan
                                    lewat email. {{ $ajakCheckin }}
                                @endif
                            @break

                            @case('menunggu')
                                Antrean GL sudah ditutup. Pukul {{ $jadwalGl['hasil'] }} WIB sandi acara dibuka lewat Kartu GL
                                untuk {{ $modeRebutan ? 'yang dapat slot' : 'pemenang undian' }}. Cek lagi di halaman ini ya.
                                {{ $ajakCheckin }}
                            @break

                            @case('tidak_terpilih')
                                Kali ini belum terpilih. Kamu tetap bisa check-in saat dibuka dan dapat
                                {{ ic_angka($poinMandiri) }} poin. Tekan Check-in, tanpa QR.
                            @break

                            @case('tertunda')
                                {{ $namaMode }} GL acara ini tertunda, tim WSM sedang mengurusnya. Pantau halaman ini ya.
                                {{ $ajakCheckin }}
                            @break

                            @default
                                Antrean GL acara ini sudah ditutup. Kamu tetap bisa check-in saat dibuka dan dapat
                                +{{ ic_angka($poinMandiri) }} poin, tanpa QR.
                        @endswitch
                    </p>
                </section>
            @endif

            @php $pengajuan = $ajukan['pengajuan'] ?? null; @endphp
            @if ($pengajuan)
                <section class="ic-panel ic-pemeriksaan ic-pemeriksaan--{{ $pengajuan->status }}"
                    aria-labelledby="judul-pemeriksaan">
                    <h2 class="ic-panel__judul" id="judul-pemeriksaan">Pemeriksaan kehadiran</h2>
                    <p class="ic-bantuan">
                        @if ($pengajuan->status === 'menunggu')
                            <b>Menunggu tim WSM.</b> Pengajuanmu ({{ $pengajuan->labelAlasan() }}) sedang diperiksa.
                            Kalau disetujui, poin masuk otomatis.
                        @elseif ($pengajuan->status === 'disetujui')
                            <b>Disetujui.</b> Poin check-in sudah masuk ke akunmu.
                        @else
                            <b>Belum disetujui.</b>
                            {{ filled($pengajuan->catatan_admin) ? 'Alasan tim WSM: ' . $pengajuan->catatan_admin : '' }}
                        @endif
                    </p>
                </section>
            @endif

            <section class="ic-panel" aria-labelledby="judul-info-checkin">
                <h2 class="ic-panel__judul" id="judul-info-checkin">Check-in</h2>
                <p class="ic-bantuan">{{ $event->pesanCheckin($statusCheckin) }}
                    @if ($statusCheckin !== 'sudah')
                        @if ($pemenangGl)
                            Pemenang GL: tunjukkan Kartu GL ke staf untuk masuk. Mau +{{ ic_angka($poinGl) }} poin? Pindai
                            QR acara dari staf.
                        @else
                            Check-in dapat +{{ ic_angka($poinMandiri) }} poin, tanpa QR. Kehadiranmu dicek dari lokasi HP.
                            Check-in yang mencurigakan bisa dibatalkan.
                        @endif
                    @endif
                </p>
            </section>
        </div>

        {{-- Dua tombol di dasar layar (referensi 6.8): kiri Antri GL, kanan Check-in. Tombol yang belum bisa dipakai tampil abu-abu. --}}
        <div class="ic-acara__aksi {{ $event->punya_gl ? '' : 'ic-acara__aksi--satu' }}">
            {{-- Acara tanpa GL: hanya tombol Check-in (lebar penuh), tanpa tombol GL. --}}
            @if (!$event->punya_gl)
                {{-- tidak ada tombol GL --}}
            @elseif ($statusGl === 'buka')
                <form method="POST" action="{{ route('ic.acara.gl.antri', $event->kode) }}" data-ic-sekali>
                    @csrf
                    <button type="submit" class="ic-acara__tombol ic-acara__tombol--garis" @disabled(!$terverifikasi)
                        @if (!$terverifikasi) title="Verifikasi emailmu dulu" @endif>Antri GL</button>
                </form>
            @elseif ($statusGl === 'antri')
                {{-- Batalkan antrean minta konfirmasi dulu (popup, data-ic-konfirmasi) supaya tidak terpencet; tanpa JS form tetap terkirim. --}}
                <form method="POST" action="{{ route('ic.acara.gl.keluar', $event->kode) }}" data-ic-konfirmasi
                    data-ic-sekali data-ic-konfirmasi-judul="Batalkan antrean GL?" data-ic-konfirmasi-tombol="Ya, batalkan"
                    data-judul="{{ $modeRebutan ? 'Slot GL-mu dilepas dan bisa diambil anggota lain. Kamu bisa antri lagi selama kuota masih ada dan antrean belum ditutup.' : 'Kamu keluar dari undian GL. Kamu bisa antri lagi selama antrean belum ditutup.' }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="ic-acara__tombol ic-acara__tombol--garis">Batalkan antrean</button>
                </form>
            @elseif ($statusGl === 'penuh')
                {{-- Rebutan penuh: tombol memuat ulang halaman (GET biasa) supaya anggota bisa mengecek slot yang dilepas anggota lain. --}}
                <form method="GET" action="{{ route('ic.acara.detail', $event->kode) }}">
                    <button type="submit" class="ic-acara__tombol ic-acara__tombol--garis">Antrean penuh · cek
                        lagi</button>
                </form>
            @elseif (in_array($statusGl, ['menang', 'tidak_terpilih'], true))
                {{-- Sesudah diundi, tombol Antri GL berganti jadi Cek pemenang GL: popup Kartu GL untuk ditunjukkan ke staf. --}}
                <button type="button" class="ic-acara__tombol ic-acara__tombol--garis" data-ic-modal-buka="modal-gl">Cek
                    pemenang GL</button>
            @elseif ($tombolGlDua)
                <button type="button" class="ic-acara__tombol" disabled>
                    <span class="ic-acara__tombol-ket">{{ $tombolGlDua[0] }}</span>
                    <span class="ic-acara__tombol-waktu">{{ $tombolGlDua[1] }}</span>
                </button>
            @else
                <button type="button" class="ic-acara__tombol" disabled>{{ $labelGlMati }}</button>
            @endif

            @if ($statusCheckin === 'siap' && $terverifikasi)
                <button type="button" class="ic-acara__tombol ic-acara__tombol--utama"
                    data-ic-modal-buka="modal-checkin">{{ $labelCheckin }}</button>
            @elseif ($tombolCheckinDua)
                <button type="button" class="ic-acara__tombol" disabled>
                    <span class="ic-acara__tombol-ket">{{ $tombolCheckinDua[0] }}</span>
                    <span class="ic-acara__tombol-waktu">{{ $tombolCheckinDua[1] }}</span>
                </button>
            @else
                <button type="button" class="ic-acara__tombol" disabled>{{ $labelCheckin }}</button>
            @endif
        </div>
    </article>
@endsection

@push('modal')
    {{-- Popup kartu pamer acara: kanvas 9:16 untuk story. Teks, tema warna, dan penanda GL diatur acara-bagikan.js. --}}
    <div class="ic-modal" id="modal-bagikan-acara" hidden>
        <div class="ic-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="modal-bagikan-acara-judul"
            tabindex="-1">
            <div class="ic-modal__kepala">
                <div>
                    <p class="ic-eyebrow">Acara</p>
                    <h2 class="ic-modal__judul" id="modal-bagikan-acara-judul">Kartu pamer acara</h2>
                </div>
                <button type="button" class="ic-modal__tutup" data-ic-modal-tutup aria-label="Tutup">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
            <p class="ic-bantuan">Simpan atau kirim ke story, biar temen-temenmu ikut meramaikan!</p>
            <div class="ic-bagikan__bingkai">
                <canvas class="ic-bagikan__kanvas" width="1080" height="1920" data-ab-kanvas role="img"
                    aria-label="Pratinjau kartu pamer acara {{ $event->venue }}"></canvas>
            </div>
            <p class="ic-bantuan" role="status" aria-live="polite" data-ab-status></p>
            <div class="ic-bagikan__aksi">
                <button type="button" class="ic-tombol ic-tombol--terang ic-bagikan__acak" data-ab-aksi-acak disabled>
                    <i class="bi bi-shuffle" aria-hidden="true"></i> Ganti teksnya</button>
                <button type="button" class="ic-tombol ic-tombol--terang" data-ab-aksi-unduh disabled>
                    <i class="bi bi-download" aria-hidden="true"></i> Simpan gambar</button>
                <button type="button" class="ic-tombol" data-ab-aksi-bagikan disabled>
                    <i class="bi bi-share-fill" aria-hidden="true"></i> Bagikan ke story</button>
            </div>
        </div>
    </div>

    @if (in_array($statusGl, ['menang', 'tidak_terpilih'], true))
        <x-ic.modal id="modal-gl" class="ic-modal--tiket" :judul="$statusGl === 'menang' ? ($modeRebutan ? 'Kamu dapat GL gratis 🎉' : 'Kamu menang GL gratis 🎉') : 'Hasil ' . strtolower($namaMode) . ' GL'" :eyebrow="$statusGl === 'menang' ? 'Kartu GL' : 'Hasil ' . strtolower($namaMode)" lembar :terbuka="$statusGl === 'menang' && request()->boolean('kartu')">
            @if ($kartu)
                <x-ic.guest-list-card :kartu="$kartu" />

                <section class="ic-kartu-gl__poin" aria-labelledby="judul-gl-poin">
                    <p class="ic-panel__judul" id="judul-gl-poin">Mau dapat +{{ ic_angka($poinGl) }} poin?</p>
                    <p class="ic-bantuan">Setelah masuk, pindai QR acara dari staf untuk mencatat kehadiranmu.</p>
                    @if ($statusCheckin === 'sudah')
                        <button type="button" class="ic-tombol ic-tombol--penuh" disabled>Sudah check-in</button>
                    @elseif ($statusCheckin === 'siap' && $terverifikasi)
                        <button type="button" class="ic-tombol ic-tombol--penuh" data-ic-modal-buka="modal-checkin">
                            <i class="bi bi-qr-code-scan" aria-hidden="true"></i> Pindai QR acara</button>
                    @else
                        <button type="button" class="ic-tombol ic-tombol--penuh" disabled>{{ $labelCheckin }}</button>
                    @endif
                </section>
            @elseif ($statusGl === 'menang')
                <p class="ic-bantuan">Kamu menang GL gratis! Kartunya belum siap karena data akses acara belum lengkap.
                    Kami
                    kabari lewat email dan halaman ini.</p>
            @else
                <p class="ic-bantuan">Kali ini belum terpilih. Kamu tetap bisa check-in saat dibuka dan dapat
                    {{ ic_angka($poinMandiri) }} poin. Tekan Check-in, tanpa QR.</p>
                <button type="button" class="ic-tombol ic-tombol--terang ic-tombol--penuh"
                    data-ic-modal-tutup>Mengerti</button>
            @endif
        </x-ic.modal>
    @endif

    <x-ic.checkin-sheet :event-dipilih="$event" :galat-halaman="$galatCheckin" :boleh-mandiri="$bolehMandiri" :buka-awal="(bool) $galatCheckin || (request()->boolean('pindai') && $statusCheckin === 'siap' && $terverifikasi)" :ajukan="$ajukan"
        kembali-ke-detail />
@endpush
