@extends('layouts/ic-cms')
@push('head')
    @vite('resources/js/atur-acara.js')
@endpush
@section('content')
    @php
        $tipeEvent = ic_tipe_event();
        $titikTipe = ['festival' => 'bg-orange-300', 'club' => 'bg-amber-300', 'private' => 'bg-fuchsia-300'];
        $labelWaktu = ['lewat' => 'Sudah lewat', 'hari_ini' => 'Hari ini', 'akan_datang' => 'Akan datang'];
    @endphp

    <div class="relative w-full flex flex-col justify-center items-center overflow-hidden">
        @include('partials/cms/navbar')

        {{-- Dekorasi abstrak, senada sama halaman lain --}}
        <div aria-hidden="true" class="pointer-events-none absolute -top-32 -right-24 w-96 h-96 rounded-full blur-3xl z-0"
            style="background: radial-gradient(circle, var(--cms-glow, #5e0006) 0%, transparent 70%); opacity: 0.35;"></div>

        <div class="relative z-10 w-full max-w-7xl mx-auto flex flex-col gap-8 px-5 md:px-10 pt-8 pb-28 text-white">

            @include('partials.ic-cms.header', [
                'aktif' => 'acara',
                'judul' => 'Acara: Pengaturan',
                'deskripsi' =>
                    'Tambah dan ubah jadwal pertunjukan, sembunyikan acara lama, dan sinkron dari Bandsintown.',
            ])

            @include('partials.ic-cms.event-tabs', ['aktifTab' => 'pengaturan'])

            @if ($aturInline)
                {{-- Galat validasi form Atur acara tampil di dalam popup-nya sendiri; di sini hanya pesan sistem. --}}
                @if (session('error'))
                    <script>
                        window.__swalError = @json(session('error'));
                    </script>
                @endif
            @else
                @include('partials/flash/errors')
            @endif
            @include('partials/flash/success')

            {{-- ============ 2. AKSI: TAMBAH ACARA (popup) + SINKRON BANDSINTOWN (terpisah) ============ --}}
            <section aria-label="Tambah acara dan sinkron jadwal" class="grid grid-cols-1 md:grid-cols-2 gap-4 items-stretch">
                <div class="rounded-3xl border border-white/10 bg-white/5 p-5 md:p-6 flex flex-col gap-3">
                    <h2 class="font-bold uppercase tracking-wide text-sm flex items-center gap-2">
                        <i class="bi bi-plus-circle text-white/50" aria-hidden="true"></i> Tambah acara
                    </h2>
                    <p class="text-xs text-white/40">Tambah satu acara, atau impor banyak acara sekaligus dari berkas
                        CSV.</p>
                    <button type="button" data-ic-acara-tambah
                        class="self-start h-11 px-5 inline-flex items-center gap-2 text-white font-bold uppercase tracking-widest text-xs bg-red-950 hover:bg-red-900 active:scale-95 transition rounded-lg">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah acara
                    </button>
                </div>

                {{-- Bandsintown: dipisah dari form tambah acara --}}
                <div class="rounded-3xl border border-white/10 bg-white/5 p-5 md:p-6 flex flex-col gap-3">
                    <h2 class="font-bold uppercase tracking-wide text-sm flex items-center gap-2">
                        <i class="bi bi-arrow-repeat text-white/50" aria-hidden="true"></i> Jadwal dari Bandsintown
                    </h2>
                    @if ($bitTersedia)
                        <p class="text-xs text-white/40">Menarik jadwal tour yang sama dengan widget Tour di situs
                            publik. Acara baru dibuat dengan QR sendiri, acara yang sudah ada tidak ditimpa dan
                            tidak dihapus. Tipe acara tebakan (festival atau club), ubah bila perlu.
                            @if ($bitTerakhir)
                                Terakhir sinkron:
                                {{ $bitTerakhir->locale('id')->translatedFormat('j M Y H.i') }} WIB.
                            @endif
                        </p>
                        <form method="POST" action="{{ route('ic.admin.acara.bandsintown') }}" data-swal-confirm
                            data-confirm-title="Sinkron jadwal sekarang?"
                            data-confirm-message="Jadwal tour terbaru ditarik dari Bandsintown. Acara baru ditambahkan, acara yang sudah ada tidak ditimpa dan tidak dihapus."
                            data-confirm-button="Ya, sinkron" data-confirm-loading="Menyinkronkan..."
                            data-confirm-icon="question">
                            @csrf
                            <button type="submit"
                                class="h-11 px-5 inline-flex items-center gap-2 rounded-lg border border-white/15 text-xs font-semibold uppercase tracking-widest text-white/70 hover:bg-white/10 hover:text-white transition-colors">
                                <i class="bi bi-arrow-repeat" aria-hidden="true"></i> Sinkron sekarang
                            </button>
                        </form>
                    @else
                        <p class="text-xs text-white/40">Belum aktif. Isi <code
                                class="text-white/60">BANDSINTOWN_APP_ID</code> di <code class="text-white/60">.env</code>
                            server untuk menarik jadwal otomatis (lihat
                            README, bagian Bandsintown).</p>
                    @endif
                </div>
            </section>

            {{-- ============ 3. DAFTAR JADWAL ============ --}}
            <section id="jadwal" aria-labelledby="judul-jadwal" class="flex flex-col gap-4 scroll-mt-8">
                <h2 id="judul-jadwal" class="font-bold uppercase tracking-wide text-sm flex items-center gap-2">
                    <i class="bi bi-calendar-event text-white/50" aria-hidden="true"></i> Jadwal acara
                    ({{ $jadwal->total() }} dari {{ $totalAcara }})
                </h2>

                {{-- Hapus sekaligus. Acara yang sudah punya check-in anggota dilewati (riwayat poin harus tetap ada).
                     Acara yang lebih lama dari bulan lalu juga dihapus otomatis tiap hari (jadwal ic:bersih-acara). --}}
                @php
                    $tombolMassal = [
                        [
                            'jenis' => 'tersembunyi',
                            'label' => 'Hapus yang disembunyikan',
                            'judul' => 'Hapus semua acara yang disembunyikan?',
                            'sebutan' =>
                                'yang disembunyikan dari anggota (manual, atau otomatis karena acaranya sudah lewat)',
                            'data' => $hapusMassal['tersembunyi'],
                        ],
                        [
                            'jenis' => 'bulan-lalu',
                            'label' => 'Hapus acara bulan lalu',
                            'judul' => 'Hapus semua acara ' . $hapusMassal['bulan_lalu']['nama'] . '?',
                            'sebutan' => 'bulan ' . $hapusMassal['bulan_lalu']['nama'],
                            'data' => $hapusMassal['bulan_lalu'],
                        ],
                    ];
                @endphp
                <div class="flex flex-col gap-2 rounded-3xl border border-white/10 bg-white/5 p-4 md:p-5">
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach ($tombolMassal as $t)
                            <form method="POST" action="{{ route('ic.admin.acara.hapus-massal', $t['jenis']) }}"
                                class="inline-flex" data-swal-confirm data-confirm-title="{{ $t['judul'] }}"
                                data-confirm-message="{{ $t['data']['bisa'] }} acara {{ $t['sebutan'] }} akan dihapus dari jadwal. Riwayat GL anggota tetap tersimpan.{{ $t['data']['terkunci'] > 0 ? ' ' . $t['data']['terkunci'] . ' acara yang sudah punya check-in anggota tidak ikut dihapus.' : '' }}"
                                data-confirm-button="Ya, hapus semua" data-confirm-loading="Menghapus...">
                                @csrf
                                <button type="submit" @disabled($t['data']['bisa'] === 0)
                                    class="h-11 px-4 inline-flex items-center gap-2 rounded-full border border-red-400/40 text-red-300 text-xs font-semibold hover:bg-red-500/10 transition-colors disabled:opacity-40 disabled:pointer-events-none">
                                    <i class="bi bi-trash-fill" aria-hidden="true"></i>
                                    {{ $t['label'] }}
                                    @if ($t['jenis'] === 'bulan-lalu')
                                        ({{ $t['data']['nama'] }})
                                    @endif
                                    · {{ $t['data']['bisa'] }}
                                </button>
                            </form>
                        @endforeach
                    </div>
                    <p class="text-xs text-white/50">
                        Acara yang sudah punya check-in anggota tidak ikut terhapus. Acara yang lebih lama dari bulan
                        lalu dihapus otomatis tiap hari pukul 03.30 WIB.
                    </p>

                    {{-- Acara kembar: tanggal dan venue sama (biasanya listing ganda dari Bandsintown). Yang paling lengkap
                         dipertahankan; yang sudah punya check-in atau pendaftaran GL anggota tidak disentuh. --}}
                    <div class="mt-2 flex flex-col gap-2 border-t border-white/10 pt-3">
                        <form method="POST" action="{{ route('ic.admin.acara.rapikan-kembar') }}" class="inline-flex"
                            data-swal-confirm data-confirm-icon="question" data-confirm-tone="bahaya"
                            data-confirm-title="Rapikan acara kembar?"
                            data-confirm-daftar="{{ json_encode($kembar['daftar'], JSON_UNESCAPED_UNICODE) }}"
                            data-confirm-message="{{ $kembar['bisa'] }} acara kembar (tanggal dan venue sama) dihapus. Satu acara yang paling lengkap pengaturannya tetap dipertahankan.{{ $kembar['terkunci'] > 0 ? ' ' . $kembar['terkunci'] . ' acara kembar yang sudah punya check-in atau pendaftaran GL anggota tidak ikut dihapus.' : '' }}"
                            data-confirm-button="Ya, rapikan" data-confirm-loading="Merapikan...">
                            @csrf
                            <button type="submit" @disabled($kembar['bisa'] === 0)
                                class="h-11 px-4 inline-flex items-center gap-2 rounded-full border border-white/20 text-white/80 text-xs font-semibold hover:bg-white/10 transition-colors disabled:opacity-40 disabled:pointer-events-none">
                                <i class="bi bi-copy" aria-hidden="true"></i>
                                Rapikan acara kembar · {{ $kembar['bisa'] }}
                            </button>
                        </form>
                        <p class="text-xs text-white/50">
                            Bandsintown kadang mengirim dua listing untuk satu acara. Sinkron berikutnya tidak lagi
                            membuat acara kembar, tombol ini membersihkan yang sudah terlanjur ada.
                        </p>
                    </div>
                </div>

                <form method="GET" action="{{ route('ic.admin.acara') }}#jadwal" role="search"
                    class="grid grid-cols-2 lg:grid-cols-[1fr_1fr_1.6fr_auto] gap-3 rounded-3xl border border-white/10 bg-white/5 p-4 md:p-5 items-end">
                    <div class="flex flex-col gap-1.5 min-w-0">
                        <label for="f-bulan"
                            class="text-sm font-semibold uppercase tracking-widest text-white/60">Bulan</label>
                        <select id="f-bulan" name="bulan"
                            class="w-full min-w-0 bg-white/5 border border-white/15 text-white p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition scheme-dark">
                            <option class="bg-neutral-900" value="all">Semua bulan</option>
                            @foreach ($bulanPilihan as $ym => $nama)
                                <option class="bg-neutral-900" value="{{ $ym }}" @selected($filter['bulan'] === $ym)>
                                    {{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-col gap-1.5 min-w-0">
                        <label for="f-tipe"
                            class="text-sm font-semibold uppercase tracking-widest text-white/60">Tipe</label>
                        <select id="f-tipe" name="tipe"
                            class="w-full min-w-0 bg-white/5 border border-white/15 text-white p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition scheme-dark">
                            <option class="bg-neutral-900" value="all">Semua tipe</option>
                            @foreach ($tipeEvent as $kunci => $t)
                                <option class="bg-neutral-900" value="{{ $kunci }}" @selected($filter['tipe'] === $kunci)>
                                    {{ $t['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-col gap-1.5 min-w-0 col-span-2 lg:col-span-1">
                        <label for="f-q"
                            class="text-sm font-semibold uppercase tracking-widest text-white/60">Cari</label>
                        <input type="search" id="f-q" name="q" value="{{ $filter['q'] }}" maxlength="60"
                            placeholder="Kota atau venue"
                            class="w-full min-w-0 bg-white/5 border border-white/15 text-white placeholder-white/30 p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition" />
                    </div>
                    <div class="flex gap-2 col-span-2 lg:col-span-1 *:flex-1 lg:*:flex-none *:justify-center">
                        <button type="submit"
                            class="h-12 px-6 text-white font-bold uppercase tracking-widest bg-red-950 hover:bg-red-900 active:scale-95 transition rounded-lg">
                            Terapkan
                        </button>
                        @if ($filter['bulan'] !== 'all' || $filter['tipe'] !== 'all' || $filter['q'] !== '')
                            <a href="{{ route('ic.admin.acara') }}#jadwal"
                                class="h-12 px-5 inline-flex items-center rounded-lg border border-white/15 text-sm font-semibold text-white/70 hover:bg-white/10 hover:text-white transition-colors">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>

                @if ($jadwal->isEmpty())
                    @include('partials/cms/empty-state', [
                        'message' => 'Tidak ada acara yang cocok dengan filter ini.',
                    ])
                @else
                    <ul class="grid grid-cols-1 xl:grid-cols-2 gap-3">
                        @foreach ($jadwal as $e)
                            <li
                                class="flex flex-col sm:flex-row sm:items-center gap-3 rounded-2xl border border-white/10 bg-white/5 p-4 transition-colors hover:border-white/20 min-w-0">
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <span aria-hidden="true"
                                        class="w-3 h-3 shrink-0 rounded-full {{ $titikTipe[$e->tipe] }}"></span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-white/50">
                                            {{ $e->tanggal->locale('id')->translatedFormat('D, j M Y') }} ·
                                            {{ $tipeEvent[$e->tipe]['label'] }}</p>
                                        <p class="font-semibold wrap-break-word sm:truncate">
                                            {{ $e->venue ?? 'Venue belum diumumkan' }}</p>
                                        <p class="text-xs text-white/50 wrap-break-word sm:truncate">
                                            {{ $e->kota ?? 'Kota belum diumumkan' }} ·
                                            {{ $labelWaktu[$e->status_waktu] }}
                                            @if ($e->bisa_checkin && $e->jumlah_checkin > 0)
                                                · {{ $e->jumlah_checkin }} check-in
                                            @elseif (!$e->bisa_checkin)
                                                · tanpa check-in
                                            @endif
                                            @if ($e->punya_gl)
                                                · GL {{ $e->kuota_gl }}
                                            @endif
                                        </p>
                                        <x-ic-cms.event-badge :acara="$e" tampil />
                                    </div>
                                </div>
                                <div
                                    class="flex flex-wrap items-center justify-end gap-1 sm:shrink-0 sm:flex-nowrap border-t border-white/10 pt-2 sm:border-0 sm:pt-0">
                                    @if ($e->bisa_checkin)
                                        <a href="{{ route('ic.admin.acara.harih', ['acara' => $e->kode]) }}#qr"
                                            class="h-11 px-3 inline-flex items-center gap-1.5 rounded-full bg-white text-black text-xs font-semibold hover:bg-white/80 transition-colors"
                                            aria-label="Buka QR untuk {{ $e->venue }}">
                                            <i class="bi bi-qr-code" aria-hidden="true"></i> QR
                                        </a>
                                    @endif
                                    <button type="button" data-atur-buka
                                        data-url="{{ route('ic.admin.acara.atur', ['kode' => $e->kode, 'fragmen' => 1]) }}"
                                        aria-haspopup="dialog"
                                        class="h-11 px-3 inline-flex items-center gap-1.5 rounded-full border border-white/20 text-white text-xs font-semibold hover:bg-white/10 transition-colors"
                                        aria-label="Atur acara {{ $e->venue ?? $e->kode }}">
                                        <i class="bi bi-gear-fill" aria-hidden="true"></i> Atur
                                    </button>
                                    @php $tampilSekarang = $e->tampil_di_anggota; @endphp
                                    <form method="POST" action="{{ route('ic.admin.acara.tampil', $e->kode) }}"
                                        class="inline-flex" data-swal-confirm data-confirm-icon="question"
                                        data-confirm-loading="Menyimpan..."
                                        data-confirm-title="{{ $tampilSekarang ? 'Sembunyikan acara ini?' : 'Tampilkan acara ini?' }}"
                                        data-confirm-message="{{ $tampilSekarang ? ($e->venue ?? $e->kode) . ' tidak akan tampil di daftar acara anggota. QR, check-in, dan kartu GL tetap berjalan.' : ($e->venue ?? $e->kode) . ' akan tampil lagi di daftar acara anggota.' }}"
                                        data-confirm-button="{{ $tampilSekarang ? 'Ya, sembunyikan' : 'Ya, tampilkan' }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                            title="{{ $tampilSekarang ? 'Sembunyikan dari daftar anggota' : 'Tampilkan di daftar anggota' }}"
                                            aria-label="{{ $tampilSekarang ? 'Sembunyikan' : 'Tampilkan' }} acara {{ $e->venue ?? $e->kode }} {{ $tampilSekarang ? 'dari' : 'di' }} daftar anggota"
                                            class="w-11 h-11 inline-flex items-center justify-center text-white/40 hover:text-white transition">
                                            <i class="bi {{ $tampilSekarang ? 'bi-eye-fill' : 'bi-eye-slash-fill' }}"
                                                aria-hidden="true"></i>
                                        </button>
                                    </form>
                                    <button type="button" data-ic-acara-ubah
                                        data-aksi="{{ route('ic.admin.acara.ubah', $e->kode) }}"
                                        data-tanggal="{{ $e->tanggal->format('Y-m-d') }}"
                                        data-tipe="{{ $e->tipe }}" data-venue="{{ $e->venue }}"
                                        data-kota="{{ $e->kota }}"
                                        data-mulai="{{ $e->jendela_mulai?->format('Y-m-d\TH:i') }}"
                                        data-selesai="{{ $e->jendela_selesai?->format('Y-m-d\TH:i') }}"
                                        aria-label="Ubah acara {{ $e->venue ?? $e->kode }}"
                                        class="w-11 h-11 inline-flex items-center justify-center text-white/40 hover:text-white transition">
                                        <i class="bi bi-pencil-fill" aria-hidden="true"></i>
                                    </button>
                                    <form method="POST" action="{{ route('ic.admin.acara.hapus', $e->kode) }}"
                                        class="inline-flex" data-swal-confirm
                                        data-confirm-message="Acara {{ $e->venue ?? $e->kode }} akan dihapus dari jadwal.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Hapus acara {{ $e->venue ?? $e->kode }}"
                                            class="w-11 h-11 inline-flex items-center justify-center text-white/40 hover:text-red-400 transition">
                                            <i class="bi bi-trash-fill" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    @include('partials.cms.pagination', ['paginator' => $jadwal])
                @endif
            </section>
        </div>
    </div>

    {{-- Dialog Atur acara: data acara, GL gratis, check-in dan poin, lokasi check-in. Isinya dimuat saat tombol Atur
         ditekan (atau dirender langsung bila form gagal divalidasi); perilakunya ada di resources/js/atur-acara.js.
         Sengaja tidak tertutup saat latar disentuh, supaya isian tidak hilang karena tersentuh di HP. --}}
    <dialog id="dialogAtur" aria-labelledby="dialogAturJudul"
        @if ($aturKode) data-buka-url="{{ route('ic.admin.acara.atur', ['kode' => $aturKode, 'fragmen' => 1]) }}" @endif
        @if ($aturInline) data-inline="1" @endif
        class="fixed inset-0 m-0 w-screen h-dvh max-w-none max-h-none bg-black/70 backdrop:bg-transparent p-0 overflow-hidden">
        <div class="h-dvh w-full flex items-center justify-center p-2 sm:p-4">
            <div id="atur-isi"
                class="w-full max-w-3xl max-h-full flex flex-col min-w-0 rounded-3xl border border-white/10 bg-black shadow-xl overflow-hidden">
                @if ($aturInline)
                    @include('pages.ic-cms.events.edit-dialog', [
                        'event' => $aturEvent,
                        'posterUrl' => $aturPosterUrl,
                    ])
                @endif
            </div>
        </div>
    </dialog>

    {{-- Dialog tambah acara: form satuan dan impor CSV. Terbuka otomatis bila form ini gagal divalidasi. --}}
    <dialog id="dialogTambah" aria-labelledby="dialogTambahJudul"
        class="fixed inset-0 m-0 w-screen h-dvh max-w-none max-h-none bg-black/70 backdrop:bg-transparent p-0 overflow-y-auto">
        <div class="min-h-dvh w-full flex items-center justify-center p-4">
            <div
                class="w-full max-w-lg max-h-[calc(100dvh-2rem)] flex flex-col min-w-0 rounded-3xl border border-white/10 bg-black shadow-xl overflow-hidden">
                <div
                    class="flex items-center justify-between gap-2 px-4 sm:px-6 py-4 border-b border-white/10 bg-white/5 shrink-0">
                    <h3 id="dialogTambahJudul" class="font-bold uppercase tracking-wide text-sm text-white">Tambah acara
                    </h3>
                    <button type="button" data-ic-dialog-tutup aria-label="Tutup"
                        class="text-white/40 hover:text-white transition">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="flex-1 min-h-0 p-4 sm:p-6 flex flex-col gap-5 overflow-y-auto">
                    <form id="form-acara" method="POST" action="{{ route('ic.admin.acara.simpan') }}"
                        class="flex flex-col gap-4">
                        @csrf
                        <input type="hidden" name="_form" value="tambah">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="flex flex-col gap-1.5 min-w-0">
                                <label for="acara-tanggal"
                                    class="text-sm font-semibold uppercase tracking-widest text-white/60">Tanggal show
                                    <span class="text-red-400">*</span></label>
                                <input type="date" id="acara-tanggal" name="tanggal" required
                                    value="{{ old('tanggal', \Carbon\Carbon::today()->addDays(7)->format('Y-m-d')) }}"
                                    class="w-full min-w-0 bg-white/5 border border-white/15 text-white p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition scheme-dark" />
                            </div>
                            <div class="flex flex-col gap-1.5 min-w-0">
                                <label for="acara-tipe"
                                    class="text-sm font-semibold uppercase tracking-widest text-white/60">Tipe <span
                                        class="text-red-400">*</span></label>
                                <select id="acara-tipe" name="tipe"
                                    class="w-full min-w-0 bg-white/5 border border-white/15 text-white p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition scheme-dark">
                                    @foreach ($tipeEvent as $kunci => $t)
                                        <option class="bg-neutral-900" value="{{ $kunci }}"
                                            @selected($kunci === old('tipe', 'club'))>{{ $t['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="flex flex-col gap-1.5 min-w-0">
                                <label for="acara-venue"
                                    class="text-sm font-semibold uppercase tracking-widest text-white/60">Venue</label>
                                <input type="text" id="acara-venue" name="venue" maxlength="80"
                                    value="{{ old('venue') }}" placeholder="Contoh: Superhouse Satrio"
                                    class="w-full min-w-0 bg-white/5 border border-white/15 text-white placeholder-white/30 p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition" />
                            </div>
                            <div class="flex flex-col gap-1.5 min-w-0">
                                <label for="acara-kota"
                                    class="text-sm font-semibold uppercase tracking-widest text-white/60">Kota</label>
                                <input type="text" id="acara-kota" name="kota" maxlength="60"
                                    value="{{ old('kota') }}" placeholder="Contoh: Jakarta"
                                    class="w-full min-w-0 bg-white/5 border border-white/15 text-white placeholder-white/30 p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition" />
                            </div>
                        </div>
                        <p class="text-xs text-white/30">Acara privat dan acara tanpa venue tampil di jadwal anggota,
                            tetapi tidak bisa dipakai check-in.</p>

                        <details class="rounded-2xl border border-white/10 bg-white/5 p-4"
                            @if (old('jendela_mulai') || old('jendela_selesai')) open @endif>
                            <summary class="cursor-pointer text-sm font-semibold text-white/70">Atur jendela check-in
                                (opsional)</summary>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                                <div class="flex flex-col gap-1.5 min-w-0">
                                    <label for="acara-mulai"
                                        class="text-sm font-semibold uppercase tracking-widest text-white/60">Dibuka</label>
                                    <input type="datetime-local" id="acara-mulai" name="jendela_mulai"
                                        value="{{ old('jendela_mulai') }}"
                                        class="w-full min-w-0 bg-white/5 border border-white/15 text-white p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition scheme-dark" />
                                </div>
                                <div class="flex flex-col gap-1.5 min-w-0">
                                    <label for="acara-selesai"
                                        class="text-sm font-semibold uppercase tracking-widest text-white/60">Ditutup</label>
                                    <input type="datetime-local" id="acara-selesai" name="jendela_selesai"
                                        value="{{ old('jendela_selesai') }}"
                                        class="w-full min-w-0 bg-white/5 border border-white/15 text-white p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition scheme-dark" />
                                </div>
                            </div>
                            <p class="text-xs text-white/30 mt-3">Kosongkan keduanya untuk memakai bawaan:
                                {{ app(\App\Services\InnerCircle\IcAturan::class)->ringkasan() }}.</p>
                        </details>

                        <button type="submit"
                            class="w-full text-white font-bold uppercase tracking-widest p-3 bg-red-950 hover:bg-red-900 active:scale-95 transition rounded-lg">
                            Simpan acara
                        </button>
                    </form>

                    {{-- Impor CSV: bagian dari menambah acara, dilipat supaya popup tetap ringkas --}}
                    <details class="rounded-2xl border border-white/10 bg-white/5 p-4"
                        @if ($errors->has('csv')) open @endif>
                        <summary class="cursor-pointer text-sm font-semibold text-white/70">Impor jadwal dari CSV
                        </summary>
                        <form method="POST" action="{{ route('ic.admin.acara.impor') }}" enctype="multipart/form-data"
                            class="mt-4 flex flex-col gap-2">
                            @csrf
                            <label for="acara-csv"
                                class="text-sm font-semibold uppercase tracking-widest text-white/60">Berkas
                                CSV</label>
                            <input type="file" id="acara-csv" name="csv" accept=".csv,text/csv" required
                                class="w-full bg-white/5 border border-white/15 border-dashed text-white/50 p-3 rounded-lg cursor-pointer
                                file:mr-4 file:py-1.5 file:px-3 file:rounded-md file:border-0
                                file:text-sm file:font-semibold file:bg-red-950 file:text-white
                                hover:file:bg-red-900 transition" />
                            <p class="text-xs text-white/30">Kolom: <code class="text-white/50">kode, tanggal, kota,
                                    venue, tipe</code>. Tanggal berformat YYYY-MM-DD. Tipe: festival, club, atau
                                private. Kode yang sudah ada diperbarui (QR-nya tetap), kode kosong dibuat otomatis.
                                Satu baris salah membatalkan seluruh impor.</p>
                            <button type="submit"
                                class="self-start h-11 px-5 rounded-lg border border-white/15 text-xs font-semibold uppercase tracking-widest text-white/70 hover:bg-white/10 hover:text-white transition-colors">
                                Impor
                            </button>
                        </form>
                    </details>
                </div>
            </div>
        </div>
    </dialog>

    {{-- Dialog ubah acara: satu dialog dipakai semua baris, isinya diisi lewat JS dari tombol yang diklik --}}
    <dialog id="dialogAcara" aria-labelledby="dialogAcaraJudul"
        class="fixed inset-0 m-0 w-screen h-dvh max-w-none max-h-none bg-black/70 backdrop:bg-transparent p-0 overflow-y-auto">
        <div class="min-h-dvh w-full flex items-center justify-center p-4">
            <div
                class="w-full max-w-lg max-h-[calc(100dvh-2rem)] flex flex-col min-w-0 rounded-3xl border border-white/10 bg-black shadow-xl overflow-hidden">
                <div
                    class="flex items-center justify-between gap-2 px-4 sm:px-6 py-4 border-b border-white/10 bg-white/5 shrink-0">
                    <h3 id="dialogAcaraJudul" class="font-bold uppercase tracking-wide text-sm text-white">Ubah acara</h3>
                    <button type="button" onclick="document.getElementById('dialogAcara').close()" aria-label="Tutup"
                        class="text-white/40 hover:text-white transition">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                </div>

                <form method="POST" action="#" id="formUbahAcara"
                    class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf
                    @method('PUT')
                    <div class="flex-1 min-h-0 p-4 sm:p-6 flex flex-col gap-4 overflow-y-auto">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="flex flex-col gap-1.5 min-w-0">
                                <label for="ubah-tanggal"
                                    class="text-sm font-semibold uppercase tracking-widest text-white/60">Tanggal show
                                    <span class="text-red-400">*</span></label>
                                <input type="date" id="ubah-tanggal" name="tanggal" required
                                    class="w-full min-w-0 bg-white/5 border border-white/15 text-white p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition scheme-dark" />
                            </div>
                            <div class="flex flex-col gap-1.5 min-w-0">
                                <label for="ubah-tipe"
                                    class="text-sm font-semibold uppercase tracking-widest text-white/60">Tipe <span
                                        class="text-red-400">*</span></label>
                                <select id="ubah-tipe" name="tipe"
                                    class="w-full min-w-0 bg-white/5 border border-white/15 text-white p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition scheme-dark">
                                    @foreach ($tipeEvent as $kunci => $t)
                                        <option class="bg-neutral-900" value="{{ $kunci }}">{{ $t['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="flex flex-col gap-1.5 min-w-0">
                                <label for="ubah-venue"
                                    class="text-sm font-semibold uppercase tracking-widest text-white/60">Venue</label>
                                <input type="text" id="ubah-venue" name="venue" maxlength="80"
                                    class="w-full min-w-0 bg-white/5 border border-white/15 text-white p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition" />
                            </div>
                            <div class="flex flex-col gap-1.5 min-w-0">
                                <label for="ubah-kota"
                                    class="text-sm font-semibold uppercase tracking-widest text-white/60">Kota</label>
                                <input type="text" id="ubah-kota" name="kota" maxlength="60"
                                    class="w-full min-w-0 bg-white/5 border border-white/15 text-white p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition" />
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="flex flex-col gap-1.5 min-w-0">
                                <label for="ubah-mulai"
                                    class="text-sm font-semibold uppercase tracking-widest text-white/60">Check-in
                                    dibuka</label>
                                <input type="datetime-local" id="ubah-mulai" name="jendela_mulai"
                                    class="w-full min-w-0 bg-white/5 border border-white/15 text-white p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition scheme-dark" />
                            </div>
                            <div class="flex flex-col gap-1.5 min-w-0">
                                <label for="ubah-selesai"
                                    class="text-sm font-semibold uppercase tracking-widest text-white/60">Check-in
                                    ditutup</label>
                                <input type="datetime-local" id="ubah-selesai" name="jendela_selesai"
                                    class="w-full min-w-0 bg-white/5 border border-white/15 text-white p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition scheme-dark" />
                            </div>
                        </div>
                        <p class="text-xs text-white/30">Kosongkan kedua jendela untuk memakai bawaan
                            ({{ app(\App\Services\InnerCircle\IcAturan::class)->ringkasan() }}). Token dan QR acara tidak
                            berubah.</p>
                    </div>
                    <div class="flex justify-end gap-2 px-4 sm:px-6 py-4 border-t border-white/10 bg-white/5 shrink-0">
                        <button type="button" onclick="document.getElementById('dialogAcara').close()"
                            class="h-11 px-5 rounded-lg border border-white/15 text-sm font-semibold text-white/70 hover:bg-white/10 hover:text-white transition-colors">
                            Batal
                        </button>
                        <button type="submit"
                            class="h-11 px-5 text-white font-bold uppercase tracking-widest text-sm bg-red-950 hover:bg-red-900 active:scale-95 transition rounded-lg">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </dialog>

    @push('scripts')
        <script>
            window.icIkonPeta = @json($ikonPeta);

            const $ = (id) => document.getElementById(id);

            // ---------- 1. Dialog ubah acara ----------
            const dialogAcara = $('dialogAcara');
            document.addEventListener('click', (e) => {
                const tombol = e.target.closest('[data-ic-acara-ubah]');
                if (!tombol || !dialogAcara) return;
                const d = tombol.dataset;
                $('formUbahAcara').action = d.aksi;
                $('ubah-tanggal').value = d.tanggal || '';
                $('ubah-tipe').value = d.tipe || 'club';
                $('ubah-venue').value = d.venue || '';
                $('ubah-kota').value = d.kota || '';
                $('ubah-mulai').value = d.mulai || '';
                $('ubah-selesai').value = d.selesai || '';
                dialogAcara.showModal();
                $('ubah-venue').focus();
            });

            // ---------- 2. Dialog tambah acara ----------
            const dialogTambah = $('dialogTambah');
            document.addEventListener('click', (e) => {
                if (dialogTambah && e.target.closest('[data-ic-acara-tambah]')) {
                    dialogTambah.showModal();
                    $('acara-venue').focus();
                }
                if (e.target.closest('[data-ic-dialog-tutup]')) {
                    e.target.closest('dialog')?.close();
                }
            });
            // Form tambah acara gagal divalidasi: buka lagi dengan isiannya supaya galatnya terlihat.
            @if (old('_form') === 'tambah' && $errors->any())
                dialogTambah?.showModal();
            @endif
        </script>
    @endpush
@endsection
