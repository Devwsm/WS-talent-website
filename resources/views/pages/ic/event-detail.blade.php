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

    // Kartu GL: kalimat utama sesuai keadaan, lalu daftar jadwal singkat (label | waktu) supaya jam tidak tenggelam di paragraf.
    // Poin di kartu GL hanya poin GL (pemenang pindai QR). Poin check-in biasa dijelaskan di kartu Check-in.
    $tglH = $event->tanggal->locale('id')->translatedFormat('D, j M');
    $jadwalKartuGl = $modeRebutan
        ? [
            [
                'Antrean',
                $tglH . ' · ' . $jadwalGl['buka'] . ' - ' . $jadwalGl['tutup'] . ' WIB (siapa cepat dia dapat)',
            ],
            ['Sandi acara dan Kartu GL', $tglH . ' · ' . $jadwalGl['hasil'] . ' WIB, untuk yang dapat slot'],
            ['Poin pemenang GL', '+' . ic_angka($poinGl) . ' poin, pindai QR dari staf saat hadir'],
        ]
        : [
            ['Antri sampai', $tglH . ' · ' . $jadwalGl['tutup'] . ' WIB'],
            ['Diundi acak', $tglH . ' · ' . $jadwalGl['undian'] . ' WIB'],
            ['Sandi acara dan Kartu GL', $tglH . ' · ' . $jadwalGl['hasil'] . ' WIB, untuk pemenang'],
            ['Poin pemenang GL', '+' . ic_angka($poinGl) . ' poin, pindai QR dari staf saat hadir'],
        ];
    $tampilJadwalGl = in_array($statusGl, ['belum_buka', 'buka', 'penuh', 'antri', 'menunggu', 'tertunda'], true);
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
                    <div class="ic-bantuan">
                        <p class="ic-info__utama">
                            @switch($statusGl)
                                @case('belum_buka')
                                    Antrean <b>Rebutan</b> belum dibuka. Baru dibuka
                                    <b>{{ $event->tanggal->isToday() ? 'hari ini, ' : '' }}{{ $jadwalGl['buka_lengkap'] }}</b>.
                                    Siapa cepat dia dapat selama kuota masih ada.
                                @break

                                @case('buka')
                                    @if ($modeRebutan)
                                        Antrean <b>Rebutan</b> sedang dibuka. Siapa cepat dia dapat selama kuota masih ada. Mau
                                        melepas slot? Batalkan selama antrean belum ditutup.
                                    @else
                                        Antrean <b>Undian</b> sedang dibuka. Antri dulu, pemenang dipilih acak. Mau batal? Bisa
                                        selama antrean belum ditutup.
                                    @endif
                                @break

                                @case('penuh')
                                    <b>Antrean penuh.</b> Kalau ada yang membatalkan, slotnya terbuka lagi dan bisa kamu ambil
                                    sampai pukul {{ $jadwalGl['tutup'] }} WIB. Muat ulang halaman ini untuk mengecek.
                                @break

                                @case('antri')
                                    @if ($modeRebutan)
                                        <b>Kamu sudah dapat slot GL.</b> Tidak jadi ikut? Batalkan sebelum pukul
                                        {{ $jadwalGl['tutup'] }} WIB supaya slotmu bisa diambil anggota lain.
                                    @else
                                        <b>Kamu sudah di antrean.</b> Pemenang dipilih acak. Hasilnya muncul di halaman ini dan
                                        dikirim lewat email.
                                    @endif
                                @break

                                @case('menunggu')
                                    <b>Antrean sudah ditutup.</b> Cek halaman ini lagi saat sandi acara dibuka.
                                @break

                                @case('tidak_terpilih')
                                    Kali ini belum terpilih. Tetap semangat, masih ada GL di acara lainnya.
                                @break

                                @case('tertunda')
                                    <b>{{ $namaMode }} GL acara ini tertunda.</b> Tim WSM sedang mengurusnya, pantau halaman
                                    ini
                                    ya.
                                @break

                                @default
                                    Antrean GL acara ini sudah ditutup.
                            @endswitch
                        </p>
                        @if ($tampilJadwalGl)
                            <ul class="ic-jadwal" aria-label="Jadwal GL">
                                @foreach ($jadwalKartuGl as [$labelJadwal, $isiJadwal])
                                    <li>
                                        <span class="ic-jadwal__label">{{ $labelJadwal }}</span>
                                        <span class="ic-jadwal__isi">{{ $isiJadwal }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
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
                            Kalau disetujui,
                            <b>+{{ ic_angka($pemenangGl ? $poinGl : $poinMandiri) }} poin</b>
                            ({{ $pemenangGl ? 'pemenang GL' : 'check-in mandiri' }}) masuk otomatis.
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
                <div class="ic-bantuan">
                    <p class="ic-info__utama">{{ $event->pesanCheckin($statusCheckin) }}</p>
                    @if ($statusCheckin !== 'sudah')
                        <ul class="ic-jadwal" aria-label="Aturan check-in">
                            @if ($pemenangGl)
                                <li>
                                    <span class="ic-jadwal__label">Masuk acara</span>
                                    <span class="ic-jadwal__isi">Tunjukkan Kartu GL ke staf</span>
                                </li>
                                <li>
                                    <span class="ic-jadwal__label">Poin pemenang GL</span>
                                    <span class="ic-jadwal__isi">+{{ ic_angka($poinGl) }} poin, pindai QR acara dari
                                        staf</span>
                                </li>
                            @else
                                <li>
                                    <span class="ic-jadwal__label">Poin check-in</span>
                                    <span class="ic-jadwal__isi">+{{ ic_angka($poinMandiri) }} poin, tanpa QR (tekan tombol
                                        Check-in)</span>
                                </li>
                            @endif
                            <li>
                                <span class="ic-jadwal__label">Syarat</span>
                                <span class="ic-jadwal__isi">HP berada di lokasi acara (dicek lewat lokasi HP)</span>
                            </li>
                            <li>
                                <span class="ic-jadwal__label">Catatan</span>
                                <span class="ic-jadwal__isi">Check-in yang mencurigakan bisa dibatalkan</span>
                            </li>
                        </ul>
                    @endif
                </div>
            </section>

            @if ($event->bisa_checkin && $statusCheckin !== 'sudah')
                <section class="ic-panel" aria-labelledby="judul-info-kamera">
                    <h2 class="ic-panel__judul" id="judul-info-kamera"><i class="bi bi-camera-fill" aria-hidden="true"></i>
                        Kamera kehadiran</h2>
                    <div class="ic-bantuan">
                        <p class="ic-info__utama">
                            {{ $pemenangGl ? 'QR tidak bisa dipindai?' : 'Check-in bermasalah?' }} Tenang, kirim foto
                            langsung dari acara lewat tombol kamera di bawah.</p>
                        <ul class="ic-jadwal" aria-label="Aturan kamera kehadiran">
                            <li>
                                <span class="ic-jadwal__label">Kapan</span>
                                <span class="ic-jadwal__isi">Selama check-in dibuka</span>
                            </li>
                            <li>
                                <span class="ic-jadwal__label">Biar cepat</span>
                                <span class="ic-jadwal__isi">Selfie dengan panggung atau suasana acara terlihat</span>
                            </li>
                        </ul>
                        <x-ic.attendance-points :event="$event" :pemenang="$pemenangGl" :status-gl="$statusGl" :poin-gl="$poinGl"
                            :poin-mandiri="$poinMandiri" />
                    </div>
                </section>
            @endif
        </div>

        {{-- Dua tombol di dasar layar (referensi 6.8): kiri Antri GL, kanan Check-in. Tombol yang belum bisa dipakai tampil abu-abu. --}}
        <div
            class="ic-acara__aksi {{ $event->punya_gl ? '' : 'ic-acara__aksi--satu' }} {{ $event->bisa_checkin ? 'ic-acara__aksi--kamera' : '' }}">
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
                    data-ic-sekali data-ic-konfirmasi-judul="Batalkan antrean GL?"
                    data-ic-konfirmasi-tombol="Ya, batalkan"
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

            {{-- Kamera kehadiran: pengganti check-in, fotonya diperiksa tim WSM. --}}
            @if ($event->bisa_checkin)
                <button type="button" class="ic-acara__tombol ic-acara__tombol--garis ic-acara__tombol--kamera"
                    data-ic-modal-buka="modal-kamera" aria-label="Kamera kehadiran" title="Kamera kehadiran"
                    @disabled(!$bisaKamera)><i class="bi bi-camera-fill" aria-hidden="true"></i></button>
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

    @if ($bisaKamera)
        <x-ic.kamera-hadir :event="$event" :pemenang="$pemenangGl" :status-gl="$statusGl" :poin-gl="$poinGl" :poin-mandiri="$poinMandiri" />
    @endif
@endpush
