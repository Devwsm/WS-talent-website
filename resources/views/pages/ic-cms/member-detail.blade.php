@extends('layouts/ic-cms')
@section('content')
    @php
        $statusKlaim = config('inner_circle.status_klaim');
        $inputKelas =
            'bg-white/5 border border-white/15 text-white placeholder-white/30 p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition';
        $labelKelas = 'text-sm font-semibold uppercase tracking-widest text-white/60';
        $sumberLabel = [
            'checkin' => 'Check-in',
            'manual' => 'Poin manual',
            'koreksi' => 'Koreksi admin',
            'profil' => 'Melengkapi data profil',
            'tukar' => 'Poin ditahan (tukar hadiah)',
            'kembali' => 'Poin dikembalikan',
        ];
    @endphp
    <div class="relative w-full flex flex-col justify-center items-center overflow-hidden">
        @include('partials/cms/navbar')

        <div aria-hidden="true" class="pointer-events-none absolute -top-32 -right-24 w-96 h-96 rounded-full blur-3xl z-0"
            style="background: radial-gradient(circle, var(--cms-glow, #5e0006) 0%, transparent 70%); opacity: 0.35;"></div>

        <div class="relative z-10 w-full max-w-7xl mx-auto flex flex-col gap-6 px-5 md:px-10 pt-8 pb-28 text-white">

            @include('partials.ic-cms.header', [
                'aktif' => 'anggota',
                'judul' => 'Detail anggota',
                'deskripsi' =>
                    'Riwayat poin dan GL, penukaran hadiah, pengaduan, dan pengaturan akun satu anggota.',
                'pakaiCss' => false,
            ])

            @include('partials/flash/errors')
            @include('partials/flash/success')

            <a href="{{ route('ic.admin.anggota') }}"
                class="inline-flex w-fit items-center gap-2 text-sm text-white/60 hover:text-white transition-colors">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke daftar anggota
            </a>

            {{-- Akun dinonaktifkan: tampil jelas di atas, lengkap dengan tombol mengaktifkan kembali --}}
            @if ($anggota->diblokir())
                <div
                    class="flex flex-col sm:flex-row sm:items-center gap-3 rounded-2xl border border-red-400/30 bg-red-400/10 px-5 py-4">
                    <i class="bi bi-slash-circle-fill text-red-300 text-xl shrink-0" aria-hidden="true"></i>
                    <div class="min-w-0 flex-1 text-sm">
                        <p class="font-semibold text-red-200">Akun ini dinonaktifkan</p>
                        <p class="text-red-100/70 wrap-anywhere">
                            Sejak {{ $anggota->diblokir_pada->locale('id')->translatedFormat('j F Y, H.i') }}
                            @if ($anggota->diblokir_oleh)
                                oleh {{ $anggota->diblokir_oleh }}
                            @endif
                            @if ($anggota->alasan_blokir)
                                · Alasan: {{ $anggota->alasan_blokir }}
                            @endif
                        </p>
                        <p class="text-red-100/50 text-xs mt-0.5">Anggota tidak bisa masuk. Alasan ini hanya terlihat oleh
                            admin.</p>
                    </div>
                    <form method="POST" action="{{ route('ic.admin.anggota.aktifkan', $anggota->id_member) }}"
                        data-swal-confirm data-confirm-icon="question" data-confirm-loading="Mengaktifkan..."
                        data-confirm-title="Aktifkan akun ini kembali?"
                        data-confirm-message="Anggota bisa masuk dan memakai akunnya lagi."
                        data-confirm-button="Ya, aktifkan">
                        @csrf @method('PATCH')
                        <button type="submit"
                            class="h-11 px-5 inline-flex items-center gap-2 rounded-lg bg-white text-black text-xs font-semibold uppercase tracking-widest hover:bg-white/80 transition-colors">
                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Aktifkan kembali
                        </button>
                    </form>
                </div>
            @endif

            {{-- Profil ringkas --}}
            <div class="rounded-3xl border border-white/10 bg-white/5 p-5 md:p-6 flex flex-col gap-5">
                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                    <x-ic-cms.member-photo :member="$anggota" ukuran="w-20 h-20 text-4xl" />
                    <div class="min-w-0 flex-1">
                        <h2 class="text-xl font-bold wrap-anywhere">{{ $anggota->nama }}</h2>
                        <p class="text-sm text-white/50 wrap-anywhere">{{ $anggota->kode_member }} · {{ $anggota->email }}
                        </p>
                        <p class="flex flex-wrap items-center gap-1.5 mt-2">
                            @if ($anggota->email_verified_at)
                                <span
                                    class="inline-flex items-center gap-1 rounded-full border border-emerald-300/30 bg-emerald-300/10 px-2 py-0.5 text-xs font-semibold text-emerald-200"><i
                                        class="bi bi-patch-check-fill" aria-hidden="true"></i> Terverifikasi</span>
                            @else
                                <span
                                    class="inline-flex items-center gap-1 rounded-full border border-amber-300/30 bg-amber-300/10 px-2 py-0.5 text-xs font-semibold text-amber-200"><i
                                        class="bi bi-exclamation-circle-fill" aria-hidden="true"></i> Belum
                                    verifikasi</span>
                            @endif
                            <span
                                class="inline-flex items-center gap-1 rounded-full border border-white/15 bg-white/5 px-2 py-0.5 text-xs font-semibold text-white/70">
                                @if ($anggota->daftar_via === \App\Models\member::VIA_GOOGLE)
                                    <i class="bi bi-google" aria-hidden="true"></i> Daftar via Google
                                @else
                                    <i class="bi bi-pencil-square" aria-hidden="true"></i> Daftar manual
                                @endif
                            </span>
                            @unless ($anggota->diblokir())
                                <span
                                    class="inline-flex items-center gap-1 rounded-full border border-white/15 bg-white/5 px-2 py-0.5 text-xs font-semibold text-white/70">Akun
                                    aktif</span>
                            @endunless
                        </p>
                    </div>
                </div>

                <dl class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-sm">
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                        <dt class="text-xs uppercase tracking-widest text-white/40">Saldo poin</dt>
                        <dd class="text-2xl font-bold mt-1">{{ ic_angka($anggota->poin_total) }}</dd>
                        <p class="text-xs text-white/40 mt-1">{{ ic_angka($dompet->tertahan) }} ditahan ·
                            {{ ic_angka($dompet->dipakai) }} terpakai</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                        <dt class="text-xs uppercase tracking-widest text-white/40">Check-in</dt>
                        <dd class="text-2xl font-bold mt-1">{{ $anggota->total_checkin }}</dd>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                        <dt class="text-xs uppercase tracking-widest text-white/40">Bergabung</dt>
                        <dd class="mt-1 font-semibold">
                            {{ $anggota->bergabung_pada->locale('id')->translatedFormat('j M Y') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                        <dt class="text-xs uppercase tracking-widest text-white/40">Check-in terakhir</dt>
                        <dd class="mt-1 font-semibold">
                            {{ $anggota->terakhir_checkin ? $anggota->terakhir_checkin->locale('id')->translatedFormat('j M Y') : '—' }}
                        </dd>
                    </div>
                </dl>

                {{-- Aktivitas online (30 hari) dan data diri yang diisi anggota, dalam satu daftar ringkas. --}}
                <dl
                    class="grid grid-cols-1 md:grid-cols-2 gap-x-8 rounded-2xl border border-white/10 bg-black/20 px-4 py-2 text-sm">
                    @foreach ([
            'Domisili' => $anggota->domisili ?: '—',
            'Terakhir online' => $online['terakhir']?->locale('id')->translatedFormat('j M Y, H.i') ?? '—',
            'Kegiatan' => $anggota->dataDiriTerisi('pekerjaan') ? ($anggota->pekerjaan_label ? $anggota->pekerjaan_label . ': ' : '') . $anggota->pekerjaan_detail : '—',
            'Aktif (30 hari)' => $online['hariAktif'] . ' hari · ' . ic_angka($online['menit']) . ' menit',
            'Nomor WhatsApp' => $anggota->no_wa ? '+' . $anggota->no_wa : '—',
            'Jam tersering' => $online['jam'] ? implode(', ', array_map(fn($j) => sprintf('%02d.00', $j), $online['jam'])) : '—',
        ] as $label => $nilai)
                        <div class="flex justify-between gap-4 py-2 border-b border-white/5 min-w-0">
                            <dt class="shrink-0 text-white/50">{{ $label }}</dt>
                            <dd class="font-semibold text-right wrap-anywhere">
                                @if ($label === 'Nomor WhatsApp' && $anggota->no_wa)
                                    <a href="https://wa.me/{{ $anggota->no_wa }}" target="_blank" rel="noopener noreferrer"
                                        class="underline underline-offset-2 hover:text-white/80">{{ $nilai }}</a>
                                @else
                                    {{ $nilai }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>

                <div class="flex flex-wrap gap-2">
                    <button type="button" onclick="document.getElementById('dialogTambah').showModal()"
                        class="h-11 px-5 inline-flex items-center gap-2 rounded-full bg-white text-black text-xs font-semibold hover:bg-white/80 transition-colors">
                        <i class="bi bi-plus-circle-fill" aria-hidden="true"></i> Tambah poin
                    </button>
                    <button type="button" onclick="document.getElementById('dialogKurangi').showModal()"
                        @disabled($anggota->poin_total < 1)
                        class="h-11 px-5 inline-flex items-center gap-2 rounded-full border border-white/15 text-xs font-semibold text-white/70 hover:bg-white/10 hover:text-white transition-colors disabled:opacity-40 disabled:pointer-events-none">
                        <i class="bi bi-dash-circle-fill" aria-hidden="true"></i> Kurangi poin
                    </button>
                    @unless ($anggota->diblokir())
                        <button type="button" onclick="document.getElementById('dialogNonaktif').showModal()"
                            class="h-11 px-5 inline-flex items-center gap-2 rounded-full border border-red-400/30 text-xs font-semibold text-red-300 hover:bg-red-400/10 transition-colors">
                            <i class="bi bi-slash-circle" aria-hidden="true"></i> Nonaktifkan akun
                        </button>
                    @endunless
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                {{-- Riwayat aktivitas: poin (termasuk koreksi) dan GL gratis dalam satu garis waktu, supaya staf bisa
                     mencocokkan pengaduan dengan kejadian sebenarnya. --}}
                <div class="lg:col-span-2 min-w-0 scroll-mt-8" id="riwayat">
                    <h2 class="font-bold uppercase tracking-wide text-sm mb-3 flex items-center gap-2">
                        <i class="bi bi-stars text-white/50" aria-hidden="true"></i> Riwayat aktivitas
                        ({{ $riwayat->total() }})
                    </h2>

                    @php
                        $chipRiwayat = [
                            'semua' => ['Semua', $jumlahPoin + $jumlahGl],
                            'poin' => ['Poin', $jumlahPoin],
                            'gl' => ['GL gratis', $jumlahGl],
                        ];
                        $kelasStatusGl = [
                            'menang' => 'border-emerald-300/30 bg-emerald-300/10 text-emerald-200',
                            'antri' => 'border-sky-300/30 bg-sky-300/10 text-sky-200',
                            'tidak_terpilih' => 'border-white/15 bg-white/5 text-white/60',
                        ];
                    @endphp
                    <nav class="flex flex-wrap gap-2 mb-4" aria-label="Saring riwayat">
                        @foreach ($chipRiwayat as $kunci => [$label, $jumlah])
                            <a href="{{ route('ic.admin.anggota.detail', ['id' => $anggota->id_member, 'jenis' => $kunci === 'semua' ? null : $kunci]) }}#riwayat"
                                @if ($jenisRiwayat === $kunci) aria-current="true" @endif
                                class="inline-flex items-center gap-1.5 h-9 px-4 rounded-full border text-xs font-semibold transition-colors {{ $jenisRiwayat === $kunci ? 'border-white bg-white text-black' : 'border-white/15 text-white/70 hover:bg-white/10 hover:text-white' }}">
                                {{ $label }} <span class="opacity-60">{{ $jumlah }}</span>
                            </a>
                        @endforeach
                    </nav>

                    @if ($riwayat->isEmpty())
                        @include('partials/cms/empty-state', [
                            'message' => 'Belum ada riwayat untuk ditampilkan.',
                        ])
                    @else
                        <ul class="flex flex-col gap-3">
                            @foreach ($riwayat as $r)
                                @if ($r->jenis === 'poin')
                                    @php $s = $r->poin; @endphp
                                    <li
                                        class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/5 p-4 min-w-0">
                                        <div class="min-w-0 flex-1">
                                            <p class="font-semibold text-sm wrap-anywhere">{{ $s->judul }}</p>
                                            <p class="text-xs text-white/50">
                                                {{ $s->created_at->locale('id')->translatedFormat('j M Y, H.i') }} ·
                                                {{ $sumberLabel[$s->sumber] ?? $s->sumber }}
                                                @if ($s->event)
                                                    · {{ $s->event->venue }}, {{ $s->event->kota }}
                                                @endif
                                                @if ($s->dicatat_oleh)
                                                    · oleh {{ $s->dicatat_oleh }}
                                                @endif
                                            </p>
                                            @if ($s->catatan)
                                                <p class="text-xs text-white/40 mt-0.5 wrap-anywhere">Catatan:
                                                    {{ $s->catatan }}</p>
                                            @endif
                                        </div>
                                        <span
                                            class="shrink-0 text-lg font-bold tabular-nums {{ $s->koreksi() ? 'text-red-300' : 'text-emerald-200' }}">
                                            {{ $s->jumlah > 0 ? '+' : '−' }}{{ ic_angka(abs($s->jumlah)) }}
                                        </span>
                                    </li>
                                @else
                                    @php
                                        $g = $r->gl;
                                        $labelGl = match ($g->status) {
                                            'menang' => $g->rebutan() ? 'Dapat GL' : 'Menang GL',
                                            'tidak_terpilih' => 'Tidak terpilih',
                                            default => 'Dalam antrean',
                                        };
                                    @endphp
                                    <li
                                        class="flex flex-col gap-2 rounded-2xl border border-white/10 border-l-4 border-l-sky-300/60 bg-white/5 p-4 min-w-0">
                                        <div class="flex items-start gap-3">
                                            <div class="min-w-0 flex-1">
                                                <p class="font-semibold text-sm wrap-anywhere flex items-center gap-2">
                                                    <i class="bi bi-ticket-perforated-fill text-sky-200 shrink-0"
                                                        aria-hidden="true"></i>
                                                    GL gratis · {{ $g->acara_venue ?? ($g->acara_kode ?? 'Acara') }}
                                                </p>
                                                <p class="text-xs text-white/50">
                                                    {{ $g->acara_tanggal?->locale('id')->translatedFormat('D, j M Y') ?? '-' }}
                                                    @if ($g->acara_kota)
                                                        · {{ $g->acara_kota }}
                                                    @endif
                                                    · {{ $g->mode_label }}
                                                </p>
                                            </div>
                                            <span
                                                class="shrink-0 inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold {{ $kelasStatusGl[$g->status] ?? 'border-white/15' }}">{{ $labelGl }}</span>
                                        </div>
                                        <ul class="text-xs text-white/50 flex flex-col gap-0.5">
                                            <li>Daftar antre:
                                                {{ $g->created_at->locale('id')->translatedFormat('j M Y, H.i') }}</li>
                                            @if ($g->status !== 'antri')
                                                <li>Hasil keluar:
                                                    {{ $g->updated_at->locale('id')->translatedFormat('j M Y, H.i') }}
                                                </li>
                                            @endif
                                            @if ($g->status === 'menang')
                                                <li>Kartu GL dikirim:
                                                    {{ $g->kartu_dikirim_pada ? $g->kartu_dikirim_pada->locale('id')->translatedFormat('j M Y, H.i') : 'belum' }}
                                                </li>
                                                <li>Diterima di show:
                                                    {{ $g->diterima_show_pada ? $g->diterima_show_pada->locale('id')->translatedFormat('j M Y, H.i') : 'belum' }}
                                                </li>
                                                <li class="{{ $r->checkin ? 'text-emerald-200/80' : '' }}">
                                                    Check-in acara ini:
                                                    {{ $r->checkin ? '+' . ic_angka($r->checkin->jumlah) . ' poin · ' . $r->checkin->created_at->locale('id')->translatedFormat('j M Y, H.i') : 'belum ada' }}
                                                </li>
                                            @endif
                                            @if ($r->anggota_melihat_menunggu)
                                                <li class="text-amber-200/80">Anggota masih melihat "Menunggu hasil"
                                                    sampai hasil dibuka hari H.</li>
                                            @endif
                                            @if ($g->acara_dihapus)
                                                <li>Acara ini sudah dihapus dari jadwal.</li>
                                            @endif
                                        </ul>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                        @include('partials.cms.pagination', ['paginator' => $riwayat])
                    @endif
                </div>

                <div class="min-w-0 flex flex-col gap-6">
                    {{-- Pengaduan: ringkasan saja. Menanggapi dilakukan di halaman Pengaduan. --}}
                    <section class="min-w-0 scroll-mt-8" id="pengaduan" aria-labelledby="judul-pengaduan">
                        @php
                            $daftarPengaduan = $pengaduanAnggota->sortBy(fn($x) => $x->terkunci() ? 1 : 0)->values();
                            $pengaduanTerbuka = $pengaduanAnggota
                                ->whereIn('status', \App\Models\ic_pengaduan::statusTerbuka())
                                ->count();
                        @endphp
                        <h2 id="judul-pengaduan"
                            class="font-bold uppercase tracking-wide text-sm mb-4 flex flex-wrap items-center gap-2">
                            <i class="bi bi-chat-left-text-fill text-white/50" aria-hidden="true"></i> Pengaduan
                            ({{ $pengaduanAnggota->count() }})
                            @if ($pengaduanTerbuka > 0)
                                <span
                                    class="rounded-full border border-amber-300/40 bg-amber-300/15 px-2.5 py-0.5 text-xs font-bold normal-case tracking-normal text-amber-200">{{ $pengaduanTerbuka }}
                                    belum selesai</span>
                            @endif
                        </h2>
                        @if ($pengaduanAnggota->isEmpty())
                            @include('partials/cms/empty-state', [
                                'message' => 'Belum ada pengaduan dari anggota ini.',
                            ])
                        @else
                            <ul class="flex flex-col gap-3">
                                @foreach ($daftarPengaduan->take(5) as $p)
                                    <li>
                                        <a href="{{ route('ic.admin.pengaduan', ['id' => $p->id_pengaduan]) }}"
                                            class="block rounded-2xl border bg-white/5 p-4 min-w-0 hover:bg-white/10 transition-colors {{ $p->terkunci() ? 'border-white/10' : 'border-amber-300/50' }}">
                                            <span class="flex items-start justify-between gap-2">
                                                <span
                                                    class="font-semibold text-sm wrap-anywhere">{{ config('inner_circle.pengaduan.kategori.' . $p->kategori, $p->kategori) }}</span>
                                                <span
                                                    class="shrink-0 text-xs {{ $p->terkunci() ? 'text-emerald-200' : 'text-amber-200' }}">{{ $p->labelStatus() }}</span>
                                            </span>
                                            <span
                                                class="block text-xs text-white/50 wrap-anywhere">{{ $p->created_at->locale('id')->translatedFormat('j M Y') }}{{ $p->event ? ' · ' . $p->event->venue : '' }}</span>
                                            <span
                                                class="block text-xs text-white/70 mt-1 line-clamp-2 wrap-anywhere">{{ $p->isi }}</span>
                                            <span
                                                class="block text-xs font-semibold mt-2">{{ $p->terkunci() ? 'Lihat' : 'Tanggapi' }}
                                                →</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                            <a href="{{ route('ic.admin.pengaduan', ['anggota' => $anggota->id_member]) }}"
                                class="inline-block mt-3 text-xs text-white/50 hover:text-white transition-colors">Buka di
                                halaman Pengaduan →</a>
                        @endif
                    </section>

                    {{-- Klaim hadiah anggota --}}
                    <div class="min-w-0">
                        <h2 class="font-bold uppercase tracking-wide text-sm mb-4 flex items-center gap-2">
                            <i class="bi bi-gift-fill text-white/50" aria-hidden="true"></i> Penukaran hadiah
                            ({{ $klaimAnggota->count() }})
                        </h2>
                        @if ($klaimAnggota->isEmpty())
                            @include('partials/cms/empty-state', [
                                'message' => 'Belum ada penukaran hadiah.',
                            ])
                        @else
                            <ul class="flex flex-col gap-3">
                                @foreach ($klaimAnggota as $k)
                                    <li class="rounded-2xl border border-white/10 bg-white/5 p-4 min-w-0">
                                        <p class="font-semibold text-sm wrap-anywhere">
                                            {{ $k->reward?->judul ?? 'Hadiah' }}
                                        </p>
                                        <p class="text-xs text-white/50">
                                            {{ ic_angka($k->poin_ditahan ?: $k->reward?->harga_poin) }} poin ·
                                            {{ $k->created_at->locale('id')->translatedFormat('j M Y') }} ·
                                            {{ $statusKlaim[$k->status]['label'] ?? $k->status }}</p>
                                    </li>
                                @endforeach
                            </ul>
                            <a href="{{ route('ic.admin.klaim') }}"
                                class="inline-block mt-3 text-xs text-white/50 hover:text-white transition-colors">Kelola
                                di
                                tab
                                Penukaran →</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <x-ic-cms.action-dialog id="dialogTambah" judul="Tambah poin manual" :aksi="route('ic.admin.anggota.poin', $anggota->id_member)" tombol="Tambah">
        <div class="flex flex-col gap-1.5">
            <label for="tambah-jumlah" class="{{ $labelKelas }}">Jumlah poin <span
                    class="text-red-400">*</span></label>
            <input type="number" id="tambah-jumlah" name="jumlah" min="1"
                max="{{ config('inner_circle.poin.manual_maks') }}" value="1000" required
                class="{{ $inputKelas }}" />
            <p class="text-xs text-white/30">Maksimal {{ ic_angka(config('inner_circle.poin.manual_maks')) }} poin per
                penambahan.</p>
        </div>
        <div class="flex flex-col gap-1.5">
            <label for="tambah-catatan" class="{{ $labelKelas }}">Alasan <span class="text-red-400">*</span></label>
            <textarea id="tambah-catatan" name="catatan" rows="3" maxlength="160" required
                placeholder="Mis. kehadiran di acara privat yang diverifikasi tim WSM" class="{{ $inputKelas }}"></textarea>
        </div>
    </x-ic-cms.action-dialog>

    <x-ic-cms.action-dialog id="dialogKurangi" judul="Kurangi poin (koreksi)" :aksi="route('ic.admin.anggota.kurangi', $anggota->id_member)" tombol="Kurangi">
        <p class="text-sm text-white/60">Dipakai untuk memperbaiki poin yang salah dicatat. Pengurangan ditulis sebagai
            baris
            koreksi di riwayat; baris lama tidak dihapus. Check-in yang sudah tercatat tetap ada, jadi anggota tidak bisa
            check-in ulang di acara yang sama.</p>
        <div class="flex flex-col gap-1.5">
            <label for="kurangi-jumlah" class="{{ $labelKelas }}">Jumlah dikurangi <span
                    class="text-red-400">*</span></label>
            <input type="number" id="kurangi-jumlah" name="jumlah" min="1"
                max="{{ max(1, min((int) config('inner_circle.poin.koreksi_maks'), $anggota->poin_total)) }}"
                value="1" required class="{{ $inputKelas }}" />
            <p class="text-xs text-white/30">Anggota ini punya {{ ic_angka($anggota->poin_total) }} poin.</p>
        </div>
        <div class="flex flex-col gap-1.5">
            <label for="kurangi-catatan" class="{{ $labelKelas }}">Alasan koreksi <span
                    class="text-red-400">*</span></label>
            <textarea id="kurangi-catatan" name="catatan" rows="3" maxlength="160" required
                placeholder="Mis. salah input, seharusnya 1.000 poin bukan 3.000" class="{{ $inputKelas }}"></textarea>
        </div>
    </x-ic-cms.action-dialog>

    <x-ic-cms.action-dialog id="dialogNonaktif" judul="Nonaktifkan akun" method="PATCH" bahaya :aksi="route('ic.admin.anggota.nonaktifkan', $anggota->id_member)"
        tombol="Nonaktifkan">
        <p class="text-sm text-white/60">{{ $anggota->nama }} tidak akan bisa masuk (kata sandi maupun Google) dan sesi
            yang
            sedang berjalan berakhir. Poin, kenangan, dan klaimnya tidak dihapus; akun bisa diaktifkan kembali kapan
            saja.</p>
        <div class="flex flex-col gap-1.5">
            <label for="nonaktif-alasan" class="{{ $labelKelas }}">Alasan <span class="text-red-400">*</span></label>
            <textarea id="nonaktif-alasan" name="alasan" rows="3" maxlength="160" required
                placeholder="Mis. akun ganda atau penyalahgunaan check-in" class="{{ $inputKelas }}"></textarea>
            <p class="text-xs text-white/30">Hanya terlihat oleh admin, tidak ditampilkan ke anggota.</p>
        </div>
    </x-ic-cms.action-dialog>
@endsection
