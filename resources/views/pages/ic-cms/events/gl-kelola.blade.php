@extends('layouts/ic-cms')
@section('content')
    @php
        // Warna lencana status (kelas Tailwind standar), sama dengan lencana di beranda CMS.
        $kelas = [
            'hijau' => 'border-emerald-400/30 bg-emerald-500/10 text-emerald-200',
            'kuning' => 'border-amber-400/30 bg-amber-500/10 text-amber-200',
            'merah' => 'border-red-400/30 bg-red-500/10 text-red-200',
            'netral' => 'border-white/15 bg-white/5 text-white/70',
        ];
        $pilihan = [
            'mendatang' => 'Hari ini dan seterusnya',
            'perhatian' => 'Perlu perhatian',
            'undian' => 'Undian',
            'rebutan' => 'Rebutan',
            'selesai' => 'Sudah selesai',
            'semua' => 'Semua',
        ];
        $kosong = [
            'mendatang' => 'Belum ada acara ber-GL dari hari ini dan seterusnya. Tambahkan kuota GL lewat Atur acara.',
            'perhatian' => 'Tidak ada GL yang perlu diurus. Semuanya berjalan sesuai jadwal.',
            'undian' => 'Belum ada acara dengan GL sistem Undian.',
            'rebutan' => 'Belum ada acara dengan GL sistem Rebutan.',
            'selesai' => 'Belum ada GL yang selesai.',
            'semua' => 'Belum ada acara yang punya kuota GL. Tambahkan kuota GL lewat Atur acara.',
        ];
        $kataUndian = ic_gl_kata('undian');
        $kataRebutan = ic_gl_kata('rebutan');
    @endphp

    <div class="relative w-full flex flex-col justify-center items-center overflow-hidden">
        @include('partials/cms/navbar')

        <div aria-hidden="true" class="pointer-events-none absolute -top-32 -right-24 w-96 h-96 rounded-full blur-3xl z-0"
            style="background: radial-gradient(circle, var(--cms-glow, #5e0006) 0%, transparent 70%); opacity: 0.35;"></div>

        <div class="relative z-10 w-full max-w-7xl mx-auto flex flex-col gap-8 px-5 md:px-10 pt-8 pb-28 text-white">

            @include('partials.ic-cms.header', [
                'aktif' => 'acara',
                'judul' => 'Acara: Kelola GL',
                'deskripsi' => 'Pantau semua GL gratis di semua acara. Tekan kartu acara untuk mengatur GL-nya.',
            ])

            @include('partials.ic-cms.event-tabs', ['aktifTab' => 'gl'])

            @include('partials/flash/errors')
            @include('partials/flash/success')

            {{-- ============ RINGKASAN ============ --}}
            <section aria-labelledby="judul-ringkas" class="flex flex-col gap-3">
                <h2 id="judul-ringkas" class="font-bold uppercase tracking-wide text-sm flex items-center gap-2">
                    <i class="bi bi-bar-chart-line text-white/50" aria-hidden="true"></i> Ringkasan GL
                </h2>
                <dl class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                        <dt class="text-xs font-semibold uppercase tracking-widest text-white/50">GL berjalan</dt>
                        <dd class="text-3xl font-bold">{{ $ringkas->acara_berjalan }}</dd>
                        <dd class="text-xs text-white/50">acara belum selesai</dd>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                        <dt class="text-xs font-semibold uppercase tracking-widest text-white/50">Sistem</dt>
                        <dd class="text-lg font-bold mt-1.5">{{ $ringkas->undian }} Undian</dd>
                        <dd class="text-lg font-bold">{{ $ringkas->rebutan }} Rebutan</dd>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                        <dt class="text-xs font-semibold uppercase tracking-widest text-white/50">Sudah antri</dt>
                        <dd class="text-3xl font-bold">{{ $ringkas->sedang_antre }}</dd>
                        <dd class="text-xs text-white/50">anggota di GL yang berjalan</dd>
                    </div>
                    <div
                        class="rounded-2xl border p-4 {{ $ringkas->perlu_perhatian > 0 ? $kelas['kuning'] : 'border-white/10 bg-white/5' }}">
                        <dt
                            class="text-xs font-semibold uppercase tracking-widest {{ $ringkas->perlu_perhatian > 0 ? '' : 'text-white/50' }}">
                            Perlu perhatian</dt>
                        <dd class="text-3xl font-bold">{{ $ringkas->perlu_perhatian }}</dd>
                        <dd class="text-xs {{ $ringkas->perlu_perhatian > 0 ? '' : 'text-white/50' }}">
                            {{ $ringkas->perlu_perhatian > 0 ? 'GL butuh tindakan tim' : 'semua sesuai jadwal' }}</dd>
                    </div>
                </dl>
            </section>

            {{-- ============ PENJELASAN DUA SISTEM ============ --}}
            <section aria-label="Beda Undian dan Rebutan" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach ([$kataUndian, $kataRebutan] as $k)
                    <div class="rounded-2xl border border-white/10 px-4 py-3 text-sm flex flex-col gap-2"
                        style="border-left:4px solid {{ $k['warna'] }}">
                        <span
                            class="inline-flex w-fit items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold uppercase tracking-wide leading-none"
                            style="background:{{ $k['warna'] }};color:#ffffff"><i class="bi {{ $k['ikon'] }}"
                                aria-hidden="true"></i> {{ $k['nama'] }}</span>
                        <p class="text-white/70">{{ $k['ringkas'] }}</p>
                    </div>
                @endforeach
            </section>

            {{-- ============ DAFTAR GL ============ --}}
            <section id="daftar" aria-labelledby="judul-daftar-gl" class="flex flex-col gap-4 scroll-mt-8">
                <h2 id="judul-daftar-gl" class="font-bold uppercase tracking-wide text-sm flex items-center gap-2">
                    <i class="bi bi-ticket-perforated text-white/50" aria-hidden="true"></i> GL per acara
                </h2>

                <nav aria-label="Saring GL" class="cms-chips">
                    @foreach ($pilihan as $kunci => $label)
                        @php $aktif = $kunci === $tampil; @endphp
                        <a href="{{ route('ic.admin.acara.gl.kelola', $kunci === 'mendatang' ? [] : ['tampil' => $kunci]) }}#daftar"
                            @if ($aktif) aria-current="page" @endif
                            class="cms-chip rounded-full border text-xs font-semibold transition-colors {{ $aktif ? 'bg-white text-black border-white' : 'border-white/15 text-white/70 hover:bg-white/10 hover:text-white' }}">
                            <span>{{ $label }}</span>
                            <span
                                class="{{ $aktif ? 'text-black/60' : 'text-white/50' }}">{{ $hitung[$kunci] ?? 0 }}</span>
                        </a>
                    @endforeach
                </nav>

                @if ($daftar->isEmpty())
                    @include('partials/cms/empty-state', [
                        'message' => $kosong[$tampil] ?? $kosong['mendatang'],
                    ])
                @else
                    <ul class="grid grid-cols-1 lg:grid-cols-2 gap-3">
                        @foreach ($daftar as $r)
                            @php
                                $e = $r->event;
                                $kata = ic_gl_kata($e->mode_gl);
                                $status = $e->statusGlLabel();
                                $warnaStatus = $r->selesai ? 'hijau' : ($r->perhatian ? 'kuning' : 'netral');
                                $persen =
                                    $e->kuota_gl > 0
                                        ? min(
                                            100,
                                            (int) round((($e->jumlah_antri + $e->jumlah_menang) / $e->kuota_gl) * 100),
                                        )
                                        : 0;
                            @endphp
                            <li class="min-w-0">
                                <a href="{{ route('ic.admin.acara.gl', $e->kode) }}"
                                    class="flex h-full flex-col gap-3 rounded-2xl border border-white/10 bg-white/5 p-4 transition-colors hover:border-white/25 hover:bg-white/10"
                                    style="border-left:4px solid {{ $kata['warna'] }}">
                                    <span class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 leading-none"
                                            style="background:{{ $kata['warna'] }};color:#ffffff"><i
                                                class="bi {{ $kata['ikon'] }}" aria-hidden="true"></i>
                                            {{ $kata['nama'] }}</span>
                                        <span
                                            class="rounded-full border px-2.5 py-1 {{ $kelas[$warnaStatus] }}">{{ $status }}</span>
                                        @if ($e->status_waktu === 'hari_ini')
                                            <span class="rounded-full border px-2.5 py-1 {{ $kelas['netral'] }}">Hari
                                                ini</span>
                                        @endif
                                    </span>

                                    <span class="min-w-0">
                                        <span class="block font-semibold truncate">{{ $e->venue ?? $e->kode }}</span>
                                        <span
                                            class="block text-xs text-white/50 truncate">{{ $e->kota ?? 'Kota belum diumumkan' }}
                                            · {{ $e->tanggal->locale('id')->translatedFormat('D, j M Y') }}</span>
                                    </span>

                                    <dl class="grid grid-cols-3 gap-2 text-sm">
                                        <div>
                                            <dt class="text-xs text-white/50">Kuota</dt>
                                            <dd class="font-bold">{{ $e->kuota_gl }}</dd>
                                        </div>
                                        @if ($r->selesai)
                                            <div>
                                                <dt class="text-xs text-white/50">{{ $kata['pemenang'] }}</dt>
                                                <dd class="font-bold">{{ $e->jumlah_menang }}</dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs text-white/50">{{ $kata['kalah'] }}</dt>
                                                <dd class="font-bold">{{ $e->jumlah_kalah }}</dd>
                                            </div>
                                        @else
                                            <div class="col-span-2">
                                                <dt class="text-xs text-white/50">
                                                    {{ $e->gl_rebutan ? 'Slot terisi' : 'Sudah antri' }}</dt>
                                                <dd class="font-bold">{{ $e->jumlah_antri }}
                                                    <span class="text-xs font-normal text-white/50">
                                                        {{ $e->gl_rebutan ? 'dari ' . $e->kuota_gl . ' slot' : 'anggota (diundi acak dari semuanya)' }}</span>
                                                </dd>
                                            </div>
                                        @endif
                                    </dl>

                                    @if ($e->gl_rebutan && !$r->selesai)
                                        <span class="block h-2 w-full overflow-hidden rounded-full bg-white/10"
                                            role="img" aria-label="Slot terisi {{ $persen }} persen">
                                            <span class="block h-full rounded-full"
                                                style="width:{{ $persen }}%;background:{{ $kata['warna'] }}"></span>
                                        </span>
                                    @endif

                                    <span class="text-xs text-white/50">
                                        @if ($e->gl_rebutan)
                                            Antrean dibuka {{ $e->antrean_buka_singkat }} WIB, tutup
                                            {{ $e->antrean_tutup_pada->format('H.i') }} WIB.
                                        @else
                                            Diundi {{ $e->undian_efektif->locale('id')->translatedFormat('D, j M') }} ·
                                            {{ $e->undian_efektif->format('H.i') }} WIB.
                                        @endif
                                    </span>

                                    @if ($r->tindakan)
                                        <span class="rounded-xl border px-3 py-2 text-xs {{ $kelas['kuning'] }}">
                                            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                                            {{ $r->tindakan }}</span>
                                    @endif

                                    <span
                                        class="mt-auto inline-flex items-center gap-1.5 text-xs font-semibold text-white/70">
                                        {{ $kata['tombol_panel'] }} <i class="bi bi-arrow-right"
                                            aria-hidden="true"></i></span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
@endsection
