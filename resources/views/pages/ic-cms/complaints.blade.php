@extends('layouts/ic-cms')
@section('content')
    @php
        $statusPengaduan = config('inner_circle.pengaduan.status');
        $kategoriPengaduan = config('inner_circle.pengaduan.kategori');
        $inputKelas =
            'bg-white/5 border border-white/15 text-white placeholder-white/30 p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition';
        $labelKelas = 'text-xs font-semibold uppercase tracking-widest text-white/60';
        $kelasStatus = [
            'baru' => 'border-amber-300/30 bg-amber-300/10 text-amber-200',
            'diproses' => 'border-sky-300/30 bg-sky-300/10 text-sky-200',
            'selesai' => 'border-emerald-300/30 bg-emerald-300/10 text-emerald-200',
        ];
        $kelasNada = [
            'aman' => ['border-emerald-300/30 bg-emerald-300/10 text-emerald-200', 'bi-check-circle-fill'],
            'awas' => ['border-amber-300/30 bg-amber-300/10 text-amber-200', 'bi-exclamation-triangle-fill'],
            'netral' => ['border-white/15 bg-white/5 text-white/80', 'bi-info-circle-fill'],
        ];
        $waktu = fn($t) => $t->locale('id')->translatedFormat('j M Y, H.i');
        $tautan = fn(array $ubah) => route(
            'ic.admin.pengaduan',
            array_filter($ubah + ['status' => $status, 'kategori' => $kategori, 'q' => $q]),
        );
    @endphp
    <div class="relative w-full flex flex-col justify-center items-center overflow-hidden">
        @include('partials/cms/navbar')

        <div class="relative z-10 w-full max-w-7xl mx-auto flex flex-col gap-5 px-5 md:px-10 pt-8 pb-28 text-white">
            @include('partials.ic-cms.header', [
                'aktif' => 'anggota',
                'judul' => 'Pengaduan anggota',
                'deskripsi' => 'Cek data acara, GL, dan check-in di satu tempat, lalu balas dan selesaikan.',
                'pakaiCss' => false,
            ])

            @include('partials/flash/errors')
            @include('partials/flash/success')

            <nav class="flex flex-wrap gap-2" aria-label="Saring status pengaduan">
                @foreach (['terbuka' => 'Perlu ditangani', 'baru' => 'Baru', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'semua' => 'Semua'] as $kunci => $label)
                    <a href="{{ $tautan(['status' => $kunci]) }}"
                        @if ($status === $kunci) aria-current="true" @endif
                        class="inline-flex items-center gap-1.5 h-10 px-4 rounded-full border text-xs font-semibold transition-colors {{ $status === $kunci ? 'border-white bg-white text-black' : 'border-white/15 text-white/70 hover:bg-white/10 hover:text-white' }}">
                        {{ $label }} <span class="opacity-60">{{ $jumlah[$kunci] }}</span>
                    </a>
                @endforeach
            </nav>

            <form method="GET" action="{{ route('ic.admin.pengaduan') }}" role="search"
                class="flex flex-col sm:flex-row gap-2">
                <input type="hidden" name="status" value="{{ $status }}">
                <input type="search" name="q" value="{{ $q }}" maxlength="60" aria-label="Cari anggota"
                    placeholder="Cari nama, email, atau kode anggota" class="{{ $inputKelas }} flex-1 min-w-0">
                <select name="kategori" aria-label="Kategori" class="{{ $inputKelas }} sm:w-56 scheme-dark">
                    <option class="bg-neutral-900" value="">Semua kategori</option>
                    @foreach ($kategoriPengaduan as $kunci => $label)
                        <option class="bg-neutral-900" value="{{ $kunci }}" @selected($kategori === $kunci)>
                            {{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit"
                    class="h-12 px-6 rounded-lg bg-red-950 hover:bg-red-900 text-white font-bold uppercase tracking-widest text-sm transition cursor-pointer">Cari</button>
                @if ($tersaring)
                    <a href="{{ route('ic.admin.pengaduan') }}"
                        class="h-12 px-5 inline-flex items-center justify-center rounded-lg border border-white/15 text-sm font-semibold text-white/70 hover:bg-white/10 transition-colors">Reset</a>
                @endif
            </form>

            @if ($daftar->isEmpty())
                @include('partials/cms/empty-state', [
                    'message' =>
                        $status === 'terbuka' && !$tersaring
                            ? 'Semua pengaduan sudah ditangani.'
                            : 'Tidak ada pengaduan yang cocok.',
                ])
            @else
                <ul class="flex flex-col gap-5">
                    @foreach ($daftar as $p)
                        @php
                            $idp = $p->id_pengaduan;
                            $m = $p->member;
                            $b = $bukti[$idp];
                            $gl = $b['gl'];
                            $cek = $b['checkin'];
                            [$warnaNada, $ikonNada] = $kelasNada[$b['nada']];
                            $labelGl = $gl
                                ? match ($gl->status) {
                                    'menang' => ($gl->rebutan() ? 'Dapat GL' : 'Menang GL') .
                                        ' (' .
                                        $gl->mode_label .
                                        ')',
                                    'tidak_terpilih' => 'Ikut, tidak terpilih (' . $gl->mode_label . ')',
                                    default => 'Dalam antrean (' . $gl->mode_label . ')',
                                }
                                : 'Tidak ikut antrean GL';
                        @endphp
                        <li class="rounded-3xl border border-white/10 bg-white/5 p-4 md:p-6 flex flex-col gap-4 min-w-0"
                            id="pengaduan-{{ $idp }}">
                            <div class="flex flex-wrap items-center gap-3">
                                @if ($m)
                                    <x-ic-cms.member-photo :member="$m" ukuran="w-12 h-12 text-2xl" />
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p class="font-bold wrap-anywhere">{{ $m?->nama ?? 'Anggota sudah tidak ada' }}</p>
                                    @if ($m)
                                        <p class="text-xs text-white/50 wrap-anywhere">{{ $m->kode_member }} ·
                                            {{ ic_angka($m->poin_total) }} poin ·
                                            {{ $b['totalCheckin'] }}x check-in ·
                                            <a href="{{ route('ic.admin.anggota.detail', $m->id_member) }}"
                                                class="underline underline-offset-2 hover:text-white">Lihat profil</a>
                                        </p>
                                    @endif
                                </div>
                                <span
                                    class="shrink-0 inline-flex items-center gap-1 rounded-full border px-3 py-1 text-xs font-semibold {{ $kelasStatus[$p->status] ?? 'border-white/15' }}">
                                    @if ($p->terkunci())
                                        <i class="bi bi-lock-fill" aria-hidden="true"></i>
                                    @endif
                                    {{ $statusPengaduan[$p->status]['label'] ?? $p->status }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
                                <div class="flex flex-col gap-3 min-w-0">
                                    <div class="rounded-2xl border border-white/10 bg-black/20 p-4">
                                        <p class="font-semibold">{{ $kategoriPengaduan[$p->kategori] ?? $p->kategori }}</p>
                                        <p class="text-xs text-white/50">Dikirim {{ $waktu($p->created_at) }}
                                            @unless ($p->terkunci())
                                                · {{ $p->created_at->locale('id')->diffForHumans() }}
                                            @endunless
                                        </p>
                                        <p class="text-sm whitespace-pre-line wrap-anywhere mt-3">{{ trim($p->isi) }}</p>
                                    </div>

                                    <div class="flex items-start gap-3 rounded-2xl border px-4 py-3 {{ $warnaNada }}">
                                        <i class="bi {{ $ikonNada }} mt-0.5 shrink-0" aria-hidden="true"></i>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-sm">{{ $b['ringkas'] }}</p>
                                            <p class="text-xs opacity-80">{{ $b['saran'] }}</p>
                                        </div>
                                    </div>

                                    @if ($p->event_id)
                                        <div class="rounded-2xl border border-white/10 bg-black/20 p-4">
                                            <p class="{{ $labelKelas }} mb-2">Catatan sistem untuk acara ini</p>
                                            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5 text-sm">
                                                <dt class="text-white/50">Acara</dt>
                                                <dd class="wrap-anywhere">{{ $p->event?->venue }}, {{ $p->event?->kota }}
                                                    · {{ $p->event?->tanggal?->locale('id')->translatedFormat('j M Y') }}
                                                </dd>
                                                <dt class="text-white/50">GL gratis</dt>
                                                <dd class="font-semibold">{{ $labelGl }}</dd>
                                                @if ($gl?->menang())
                                                    <dt class="text-white/50">Kartu GL</dt>
                                                    <dd>{{ $gl->kartu_dikirim_pada ? 'Dikirim ' . $waktu($gl->kartu_dikirim_pada) : 'Belum dikirim' }}
                                                    </dd>
                                                    <dt class="text-white/50">Di show</dt>
                                                    <dd>{{ $gl->diterima_show_pada ? 'Diterima ' . $waktu($gl->diterima_show_pada) : 'Belum tercatat' }}
                                                    </dd>
                                                @endif
                                                <dt class="text-white/50">Check-in</dt>
                                                <dd class="font-semibold">
                                                    {{ $cek ? 'Sudah, +' . ic_angka($cek->jumlah) . ' poin (' . $waktu($cek->created_at) . ')' : 'Belum ada check-in' }}
                                                </dd>
                                                @if ($b['pemeriksaan'])
                                                    <dt class="text-white/50">Pemeriksaan</dt>
                                                    <dd>{{ ucfirst($b['pemeriksaan']->status) }} ·
                                                        {{ $b['pemeriksaan']->labelAlasan() }}
                                                        @if ($b['pemeriksaan']->menunggu())
                                                            · <a href="{{ route('ic.admin.acara.pemeriksaan') }}"
                                                                class="underline">Periksa</a>
                                                        @endif
                                                    </dd>
                                                @endif
                                                @if ($b['penanda']->isNotEmpty())
                                                    <dt class="text-white/50">Penanda</dt>
                                                    <dd class="text-amber-200">
                                                        {{ $b['penanda']->map->labelJenis()->implode(', ') }}</dd>
                                                @endif
                                            </dl>
                                        </div>
                                    @endif

                                    @if ($b['klaim']->isNotEmpty())
                                        <div class="rounded-2xl border border-white/10 bg-black/20 p-4 text-sm">
                                            <p class="{{ $labelKelas }} mb-2">Penukaran hadiah terakhir</p>
                                            @foreach ($b['klaim'] as $k)
                                                <p class="wrap-anywhere">{{ $k->reward?->judul ?? 'Hadiah' }} ·
                                                    <span
                                                        class="text-white/50">{{ config('inner_circle.status_klaim.' . $k->status . '.label', $k->status) }},
                                                        {{ $k->created_at->locale('id')->translatedFormat('j M Y') }}</span>
                                                </p>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if ($b['pengaduanLain'] > 0 && $m)
                                        <a href="{{ route('ic.admin.pengaduan', ['anggota' => $m->id_member]) }}"
                                            class="w-fit text-xs text-white/60 underline underline-offset-2 hover:text-white">Lihat
                                            {{ $b['pengaduanLain'] }} pengaduan lain dari anggota ini</a>
                                    @endif
                                </div>

                                <div class="min-w-0">
                                    @if ($p->terkunci())
                                        <div
                                            class="flex flex-col gap-3 rounded-2xl border border-white/10 bg-black/20 p-4 text-sm">
                                            <div>
                                                <p class="{{ $labelKelas }}">Balasan untuk anggota</p>
                                                <p class="whitespace-pre-line wrap-anywhere mt-1">
                                                    {{ $p->catatan_admin ?: 'Tanpa catatan.' }}</p>
                                            </div>
                                            <p
                                                class="{{ $p->kompensasi_poin !== null ? 'font-semibold text-emerald-200' : 'text-white/60' }}">
                                                {{ $p->kompensasi_poin !== null ? 'Kompensasi +' . ic_angka($p->kompensasi_poin) . ' poin sudah masuk.' : 'Tanpa kompensasi poin.' }}
                                            </p>
                                            <p class="text-xs text-white/50">
                                                Diselesaikan{{ $p->diproses_oleh ? ' oleh ' . $p->diproses_oleh : '' }}
                                                · {{ $waktu($p->updated_at) }}. Terkunci, tidak bisa diubah lagi.</p>
                                        </div>
                                    @else
                                        <form method="POST" action="{{ route('ic.admin.pengaduan.proses', $idp) }}"
                                            class="flex flex-col gap-3 rounded-2xl border border-white/10 bg-black/20 p-4"
                                            data-pengaduan-form>
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="dari" value="{{ $p->status }}">

                                            <label for="p-catatan-{{ $idp }}" class="{{ $labelKelas }}">Balasan
                                                untuk anggota</label>
                                            <textarea id="p-catatan-{{ $idp }}" name="catatan" rows="3"
                                                maxlength="{{ config('inner_circle.pengaduan.catatan_maks') }}"
                                                placeholder="Tulis balasan singkat (boleh dikosongkan)" class="{{ $inputKelas }} w-full">{{ $p->catatan_admin }}</textarea>

                                            <label class="flex items-start gap-3 cursor-pointer">
                                                <input type="checkbox" name="beri_kompensasi" value="1"
                                                    @checked($b['beriPoin']) data-kompensasi-centang
                                                    class="mt-1 h-4 w-4 shrink-0 cursor-pointer">
                                                <span class="text-sm font-semibold">Beri poin kompensasi
                                                    <span class="block text-xs font-normal text-white/50">Masuk saat
                                                        ditekan Selesaikan, sekali per pengaduan.</span>
                                                </span>
                                            </label>
                                            <input type="number" name="kompensasi" min="1"
                                                aria-label="Jumlah poin"
                                                max="{{ config('inner_circle.poin.manual_maks') }}"
                                                value="{{ $saran[$idp]['jumlah'] }}" inputmode="numeric"
                                                data-kompensasi-jumlah
                                                class="{{ $inputKelas }} w-full sm:w-48 disabled:opacity-50">
                                            <p class="text-xs text-white/50">{{ $saran[$idp]['ket'] }} Bisa diubah.</p>

                                            <div class="flex flex-col-reverse sm:flex-row gap-2">
                                                {{-- Tombol pertama = yang dipakai saat Enter ditekan, jadi aman (tidak menyelesaikan). --}}
                                                <button type="submit" name="status" value="diproses"
                                                    class="h-11 px-5 inline-flex items-center justify-center gap-2 rounded-full border border-white/15 text-xs font-semibold text-white/70 hover:bg-white/10 hover:text-white transition-colors cursor-pointer">
                                                    <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                                                    {{ $p->status === 'baru' ? 'Tandai diproses' : 'Simpan balasan' }}
                                                </button>
                                                <button type="submit" name="status" value="selesai" data-swal-confirm
                                                    data-confirm-icon="question"
                                                    data-confirm-title="Selesaikan pengaduan ini?"
                                                    data-confirm-message="Setelah selesai, pengaduan terkunci dan tidak bisa diubah lagi."
                                                    data-confirm-button="Ya, selesaikan"
                                                    data-confirm-loading="Menyelesaikan..."
                                                    class="h-11 px-5 inline-flex items-center justify-center gap-2 rounded-full bg-white text-black text-xs font-semibold hover:bg-white/80 transition-colors cursor-pointer">
                                                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                                    <span data-selesai-teks>Selesaikan</span>
                                                </button>
                                            </div>
                                            @if ($m?->no_wa)
                                                <a href="https://wa.me/{{ $m->no_wa }}?text={{ rawurlencode('Halo ' . $m->nama . ', kami dari tim ' . ic_program() . ' soal pengaduanmu: ' . ($kategoriPengaduan[$p->kategori] ?? $p->kategori) . '.') }}"
                                                    target="_blank" rel="noopener noreferrer"
                                                    class="w-fit inline-flex items-center gap-2 text-xs text-white/60 hover:text-white">
                                                    <i class="bi bi-whatsapp" aria-hidden="true"></i> Hubungi lewat
                                                    WhatsApp
                                                </a>
                                            @endif
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
                @include('partials.cms.pagination', ['paginator' => $daftar])
            @endif
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-pengaduan-form]').forEach((form) => {
            const centang = form.querySelector('[data-kompensasi-centang]');
            const jumlah = form.querySelector('[data-kompensasi-jumlah]');
            const teks = form.querySelector('[data-selesai-teks]');

            // Jumlah poin hanya aktif bila kompensasi dicentang; teks tombol Selesaikan ikut menyesuaikan.
            const segarkan = () => {
                jumlah.disabled = !centang.checked;
                teks.textContent = centang.checked && Number(jumlah.value) > 0 ?
                    'Selesaikan dan beri +' + Number(jumlah.value).toLocaleString('id-ID') + ' poin' :
                    'Selesaikan tanpa poin';
            };

            form.addEventListener('change', segarkan);
            form.addEventListener('input', segarkan);
            segarkan();
        });
    </script>
@endsection
