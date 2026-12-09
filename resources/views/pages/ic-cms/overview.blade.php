@extends('layouts/ic-cms')
@section('content')
    @php
        $sapaan = match (true) {
            now()->hour < 11 => 'Selamat pagi',
            now()->hour < 15 => 'Selamat siang',
            now()->hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
        $lencana = [
            'hijau' => 'border-emerald-300/30 bg-emerald-300/10 text-emerald-200',
            'merah' => 'border-red-400/30 bg-red-400/10 text-red-300',
            'kuning' => 'border-amber-300/30 bg-amber-300/10 text-amber-200',
            'netral' => 'border-white/15 text-white/60',
        ];
        $kartu = [
            [
                'ikon' => 'bi-people-fill',
                'angka' => $ringkasan->anggota_total,
                'label' => 'Anggota',
                'href' => route('ic.admin.anggota'),
            ],
            [
                'ikon' => 'bi-patch-check-fill',
                'angka' => $ringkasan->kehadiran_terverifikasi,
                'label' => 'Kehadiran terverifikasi',
                'href' => route('ic.admin.anggota'),
            ],
            [
                'ikon' => 'bi-megaphone-fill',
                'angka' => $angka->pengumuman_tayang,
                'label' => 'Pengumuman tayang',
                'href' => route('ic.admin.pengumuman'),
            ],
            [
                'ikon' => 'bi-images',
                'angka' => $angka->kenangan_tayang,
                'label' => 'Kenangan tayang',
                'href' => route('ic.admin.kenangan'),
            ],
        ];
    @endphp

    <div class="relative w-full flex flex-col justify-center items-center overflow-hidden">
        @include('partials/cms/navbar')

        {{-- Dekorasi abstrak: titik-titik halus + dua blob hangat, senada dengan Dashboard CMS Artis --}}
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 z-0 opacity-5"
            style="background-image: radial-gradient(circle, var(--color-white) 1px, transparent 1px); background-size: 26px 26px;">
        </div>
        <div aria-hidden="true" class="pointer-events-none absolute -top-40 -right-32 w-96 h-96 rounded-full blur-3xl z-0"
            style="background: radial-gradient(circle, var(--cms-glow, #5e0006) 0%, transparent 70%); opacity: 0.45;"></div>
        <div aria-hidden="true" class="pointer-events-none absolute top-1/2 -left-40 w-80 h-80 rounded-full blur-3xl z-0"
            style="background: radial-gradient(circle, var(--cms-glow, #5e0006) 0%, transparent 70%); opacity: 0.3;"></div>

        <div
            class="relative z-10 w-full max-w-7xl mx-auto flex flex-col gap-6 px-4 sm:px-5 md:px-10 pt-6 md:pt-8 pb-28 text-white">

            {{-- Sapaan + pintasan ke Inner Circle --}}
            <div
                class="relative rounded-3xl border border-white/10 bg-white/5 overflow-hidden px-5 py-5 md:px-8 md:py-6
                flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-widest text-white/40 mb-1">{{ ic_program() }}</p>
                    <h1 class="text-xl md:text-2xl lg:text-3xl font-bold uppercase wrap-anywhere">
                        {{ $sapaan }}, <span class="normal-case text-white/80">{{ session('user', 'Admin') }}</span>
                        👋
                    </h1>
                    <p class="text-white/50 mt-1 text-sm md:text-base">
                        {{ now()->locale('id')->translatedFormat('l, j F Y') }}. Ini yang perlu kamu urus dulu.
                    </p>
                </div>
                <a href="{{ route('ic.beranda') }}" target="_blank" rel="noopener noreferrer"
                    class="inline-flex items-center justify-center gap-2 shrink-0 px-4 py-2 rounded-full border border-white/15
                    text-sm font-semibold text-white/80 hover:bg-white/10 hover:text-white transition-colors">
                    <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Buka Inner Circle
                </a>
            </div>

            @include('partials/flash/errors')
            @include('partials/flash/success')

            {{-- 1. Yang menunggu tindakan, urut dari paling mendesak --}}
            @include('partials/cms/perhatian', [
                'perhatian' => $perhatian,
                'kosong' => 'Acara, GL, dan antrean kerja sudah aman.',
            ])

            {{-- 2. Acara 7 hari ke depan beserta kesiapannya --}}
            @component('components.cms.card', [
                'title' => 'Acara 7 hari ke depan',
                'href' => route('ic.admin.acara'),
                'icon' => 'bi-calendar-event-fill',
            ])
                @if ($acaraDekat->isEmpty())
                    @include('partials/cms/empty-state', [
                        'message' => 'Belum ada acara dalam 7 hari ke depan.',
                        'cta_href' => route('ic.admin.acara'),
                        'cta_label' => 'Kelola acara',
                    ])
                @else
                    <ul class="flex flex-col gap-3">
                        @foreach ($acaraDekat as $e)
                            <li class="min-w-0">
                                <a href="{{ route('ic.admin.acara.harih.detail', $e->kode) }}"
                                    class="flex flex-col gap-2 rounded-2xl border border-white/10 bg-white/5 p-3 md:p-4 transition-colors hover:border-white/20 hover:bg-white/10">
                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold truncate">{{ $e->venue }}
                                            @if ($e->kota)
                                                <span class="text-white/40 font-normal">· {{ $e->kota }}</span>
                                            @endif
                                        </span>
                                        <span class="block text-xs text-white/50">
                                            {{ $e->tanggal->locale('id')->translatedFormat('D, j M') }}@if ($e->status_waktu === 'hari_ini')
                                                · Hari ini
                                            @endif
                                        </span>
                                    </span>
                                    <span class="flex flex-wrap gap-2 text-xs font-semibold">
                                        <span
                                            class="rounded-full border px-2.5 py-1 {{ $e->lokasi_aktif ? $lencana['hijau'] : $lencana['merah'] }}">
                                            {{ $e->lokasi_aktif ? 'Titik lokasi siap' : 'Belum ada titik lokasi' }}</span>
                                        @php $kataGl = ic_gl_kata($e->mode_gl); @endphp
                                        @if (!$e->punya_gl)
                                            <span class="rounded-full border px-2.5 py-1 {{ $lencana['netral'] }}">Tanpa
                                                GL</span>
                                        @elseif ($e->status_undian === \App\Models\ic_event::UNDIAN_SELESAI)
                                            <span
                                                class="rounded-full border px-2.5 py-1 {{ $lencana['hijau'] }}">{{ $kataGl['badge_selesai'] }}</span>
                                        @elseif (in_array($e->status_undian, [\App\Models\ic_event::UNDIAN_DITUNDA, \App\Models\ic_event::UNDIAN_TERTUNDA], true))
                                            <span
                                                class="rounded-full border px-2.5 py-1 {{ $lencana['merah'] }}">{{ $kataGl['badge_tertunda'] }}</span>
                                        @elseif ($e->glLengkap())
                                            <span
                                                class="rounded-full border px-2.5 py-1 {{ $lencana['hijau'] }}">{{ $e->gl_rebutan ? 'Rebutan ' . lcfirst($e->statusGlLabel()) : $kataGl['badge_siap'] }}
                                                ·
                                                {{ $e->antrean_gl_count }} {{ $kataGl['unit'] }}</span>
                                        @else
                                            <span
                                                class="rounded-full border px-2.5 py-1 {{ $lencana['kuning'] }}">{{ $kataGl['judul'] }}
                                                belum lengkap
                                                · {{ $e->antrean_gl_count }} {{ $kataGl['unit'] }}</span>
                                        @endif
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endcomponent

            {{-- 2b. Teaser GL: ringkasan singkat, tombol Kelola menuju halaman Kelola GL --}}
            @component('components.cms.card', [
                'title' => 'GL gratis',
                'href' => route('ic.admin.acara.gl.kelola'),
                'icon' => 'bi-ticket-perforated-fill',
            ])
                <a href="{{ route('ic.admin.acara.gl.kelola') }}"
                    class="flex flex-col gap-3 rounded-2xl border border-white/10 bg-white/5 p-4 transition-colors hover:border-white/20 hover:bg-white/10">
                    <span class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
                        <span><b class="block text-2xl">{{ $glRingkas->acara_berjalan }}</b><span
                                class="text-xs text-white/50">GL berjalan</span></span>
                        <span><b class="block text-2xl">{{ $glRingkas->undian }} · {{ $glRingkas->rebutan }}</b><span
                                class="text-xs text-white/50">Undian · Rebutan</span></span>
                        <span><b class="block text-2xl">{{ $glRingkas->sedang_antre }}</b><span
                                class="text-xs text-white/50">sudah antri</span></span>
                        <span><b class="block text-2xl">{{ $glRingkas->perlu_perhatian }}</b><span
                                class="text-xs text-white/50">perlu perhatian</span></span>
                    </span>
                    <span class="text-xs text-white/60">
                        {{ $glRingkas->perlu_perhatian > 0 ? 'Ada GL yang butuh tindakan tim. Buka Kelola GL untuk melihatnya.' : 'Semua GL sesuai jadwal. Buka Kelola GL untuk memantau antrean tiap acara.' }}
                    </span>
                </a>
            @endcomponent

            {{-- 3. Angka singkat --}}
            <ul class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach ($kartu as $k)
                    <li class="min-w-0">
                        <a href="{{ $k['href'] }}"
                            class="flex h-full items-center gap-3 rounded-2xl border border-white/10 bg-white/5 p-4 transition-colors hover:border-white/20 hover:bg-white/10">
                            <i class="bi {{ $k['ikon'] }} text-white/40 text-xl" aria-hidden="true"></i>
                            <span class="min-w-0">
                                <span
                                    class="block text-xl md:text-2xl font-bold">{{ number_format($k['angka'], 0, ',', '.') }}</span>
                                <span class="block text-xs text-white/50 truncate">{{ $k['label'] }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>

            {{-- 4. Anggota baru dan aktivitas tim --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">
                @component('components.cms.card', [
                    'title' => 'Anggota baru',
                    'href' => route('ic.admin.anggota'),
                    'icon' => 'bi-people-fill',
                ])
                    @if ($anggotaBaru->isEmpty())
                        @include('partials/cms/empty-state', [
                            'message' => 'Belum ada anggota yang mendaftar.',
                        ])
                    @else
                        <ul class="flex flex-col gap-3">
                            @foreach ($anggotaBaru as $m)
                                <li class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/5 p-3 min-w-0">
                                    <x-ic-cms.member-photo :member="$m" ukuran="w-10 h-10 text-lg" />
                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold text-sm truncate">{{ $m->nama }}
                                            <span class="text-white/40 font-normal">· {{ $m->kode_member }}</span>
                                        </p>
                                        <p class="text-xs text-white/50 truncate">
                                            Daftar
                                            {{ $m->daftar_via === \App\Models\member::VIA_GOOGLE ? 'lewat Google' : 'dengan email' }}
                                            · {{ $m->created_at->locale('id')->translatedFormat('j M Y') }}</p>
                                    </div>
                                    <span
                                        class="shrink-0 text-xs font-semibold text-white/70">{{ number_format($m->poin_total, 0, ',', '.') }}
                                        poin</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endcomponent

                @component('components.cms.card', [
                    'title' => 'Log Inner Circle',
                    'href' => route('ic.admin.log.index'),
                    'icon' => 'bi-journal-text',
                ])
                    <a href="{{ route('ic.admin.log.index') }}"
                        class="flex items-center gap-3 rounded-2xl border p-3 mb-4 {{ $logRingkas->error_terbuka > 0 ? $lencana['merah'] : $lencana['hijau'] }}">
                        <i class="bi {{ $logRingkas->error_terbuka > 0 ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill' }}"
                            aria-hidden="true"></i>
                        <span class="text-sm font-semibold">
                            {{ $logRingkas->error_terbuka > 0 ? $logRingkas->error_terbuka . ' masalah masih terbuka' : 'Tidak ada masalah yang terbuka' }}
                        </span>
                    </a>
                    @if ($logRingkas->aktivitas->isEmpty())
                        <p class="text-sm text-white/50">Belum ada perubahan yang tercatat.</p>
                    @else
                        <ul class="flex flex-col gap-3">
                            @foreach ($logRingkas->aktivitas as $a)
                                <li class="min-w-0">
                                    <p class="text-sm font-semibold truncate">{{ $a->aksi }}</p>
                                    <p class="text-xs text-white/50 truncate">
                                        {{ $a->created_at->locale('id')->translatedFormat('j M Y, H.i') }} ·
                                        {{ $a->pelaku ?? 'tidak dikenal' }}@if ($a->perangkat)
                                            · {{ $a->perangkat }}
                                        @endif
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endcomponent
            </div>

            {{-- 5. Tren: dilipat supaya ringkasan tidak penuh grafik --}}
            <details class="group rounded-3xl border border-white/10 bg-white/5 overflow-hidden">
                <summary
                    class="flex cursor-pointer list-none items-center justify-between gap-3 px-6 py-4 text-sm font-bold uppercase tracking-wide">
                    <span class="flex items-center gap-2"><i class="bi bi-graph-up text-white/50" aria-hidden="true"></i>
                        Lihat tren</span>
                    <i class="bi bi-chevron-down text-white/50 transition-transform group-open:rotate-180"
                        aria-hidden="true"></i>
                </summary>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch px-4 pb-4 md:px-6 md:pb-6">
                    @component('components.cms.card', [
                        'title' => 'Pendaftaran per minggu',
                        'icon' => 'bi-person-plus-fill',
                        'href' => route('ic.admin.anggota'),
                    ])
                        <x-ic-cms.bar-chart :data="$tren->pendaftaran" satuan="pendaftar" kosong="Belum ada pendaftaran." />
                        <p class="text-xs text-white/30 mt-3">12 minggu terakhir, Senin sampai Minggu.</p>
                    @endcomponent

                    @component('components.cms.card', [
                        'title' => 'Check-in per acara',
                        'icon' => 'bi-geo-alt-fill',
                        'href' => route('ic.admin.acara'),
                    ])
                        <x-ic-cms.bar-chart :data="$tren->checkin" satuan="check-in"
                            kosong="Belum ada acara yang sudah berlangsung." />
                        <p class="text-xs text-white/30 mt-3">8 acara terakhir yang tanggalnya sudah tiba, lama ke baru.</p>
                    @endcomponent
                </div>
            </details>

            {{-- 6. Pintasan --}}
            @component('components.cms.card', ['title' => 'Pintasan', 'icon' => 'bi-lightning-charge-fill'])
                <ul class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    @foreach ([['route' => 'ic.admin.konten', 'ikon' => 'bi-pencil-square', 'judul' => 'Konten', 'ket' => 'Teks halaman, aturan check-in, dan tampilan.'], ['route' => 'ic.admin.email', 'ikon' => 'bi-envelope-fill', 'judul' => 'Email', 'ket' => 'Isi email ke anggota dan kirim email tes.'], ['route' => 'ic.admin.hadiah', 'ikon' => 'bi-gift-fill', 'judul' => 'Hadiah', 'ket' => 'Tahap hadiah dan stoknya.']] as $t)
                        <li>
                            <a href="{{ route($t['route']) }}"
                                class="flex h-full flex-col gap-2 rounded-2xl border border-white/10 bg-white/5 p-4 text-white/70
                                hover:border-white/20 hover:bg-white/10 hover:text-white transition-colors">
                                <i class="bi {{ $t['ikon'] }} text-2xl" aria-hidden="true"></i>
                                <span class="text-sm font-semibold">{{ $t['judul'] }}</span>
                                <span class="text-xs text-white/50">{{ $t['ket'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endcomponent
        </div>
    </div>
@endsection
