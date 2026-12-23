@extends('layouts/ic-cms')
@section('content')
    @php
        $peta = config('peta_indonesia');
        $xy = fn($lat, $lng) => [
            round(($lng - $peta['barat']) * $peta['skala'], 1),
            round(($peta['utara'] - $lat) * $peta['skala'], 1),
        ];
        $maksKota = max(1, (int) $wilayah['kota']->max('jumlah'));
        $totalAnggota = $keterlibatan['total'];
        $persen = fn($n) => $totalAnggota > 0 ? (int) round(($n / $totalAnggota) * 100) : 0;
        $jam = fn($j) => sprintf('%02d.00–%02d.00', $j, ($j + 1) % 24);
        $tanggal = fn($t) => $t?->locale('id')->translatedFormat('j M Y');
        $panel = 'rounded-3xl border border-white/10 bg-white/5 p-5 md:p-6 min-w-0';
        $judul = 'font-bold uppercase tracking-wide text-sm mb-1';
        $ket = 'text-xs text-white/50 mb-4';
    @endphp
    <div class="relative w-full flex flex-col justify-center items-center overflow-hidden">
        @include('partials/cms/navbar')

        <div class="relative z-10 w-full max-w-7xl mx-auto flex flex-col gap-6 px-5 md:px-10 pt-8 pb-28 text-white">
            @include('partials.ic-cms.header', [
                'aktif' => 'anggota',
                'judul' => 'Analisis anggota',
                'deskripsi' =>
                    'Dari mana anggota berasal, seberapa terlibat, dan kapan mereka online. Akun yang dinonaktifkan tidak dihitung.',
                'pakaiCss' => false,
            ])

            <dl class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach ([['Anggota', ic_angka($totalAnggota), 'akun aktif'], ['Aktif 7 hari', ic_angka($keterlibatan['aktif7']), ic_angka($keterlibatan['aktif30']) . ' dalam 30 hari'], ['Domisili terpetakan', $persen($wilayah['terpetakan']) . '%', ic_angka($wilayah['terpetakan']) . ' anggota'], ['Kota terbanyak', $wilayah['kota']->first()['nama'] ?? '—', isset($wilayah['kota'][0]) ? ic_angka($wilayah['kota'][0]['jumlah']) . ' anggota' : 'belum ada data']] as [$label, $nilai, $sub])
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4 min-w-0">
                        <dt class="text-xs uppercase tracking-widest text-white/40">{{ $label }}</dt>
                        <dd class="text-xl md:text-2xl font-bold mt-1 wrap-anywhere">{{ $nilai }}</dd>
                        <p class="text-xs text-white/40 mt-1">{{ $sub }}</p>
                    </div>
                @endforeach
            </dl>

            <section class="{{ $panel }}" aria-labelledby="judul-kegiatan">
                <h2 class="{{ $judul }}" id="judul-kegiatan">Kegiatan utama</h2>
                <p class="{{ $ket }}">Apa kesibukan anggota. {{ ic_angka($kegiatan['terisi']) }} dari
                    {{ ic_angka($kegiatan['total']) }} anggota sudah mengisi
                    ({{ $persen($kegiatan['terisi']) }}%).</p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-start">
                    @forelse ($kegiatan['jenis'] as $k)
                        <div class="rounded-2xl border border-white/10 bg-white/5 p-4 min-w-0">
                            <div class="flex justify-between gap-3 text-sm font-semibold">
                                <h3>{{ $k['label'] }}</h3>
                                <span class="tabular-nums whitespace-nowrap">{{ ic_angka($k['jumlah']) }} ·
                                    {{ $k['persen'] }}%</span>
                            </div>
                            <div class="h-1.5 rounded-full bg-white/10 mt-1 mb-3" aria-hidden="true">
                                <div class="h-full rounded-full bg-white/60" style="width: {{ $k['persen'] }}%"></div>
                            </div>
                            <ul class="flex flex-col gap-1 text-sm text-white/70">
                                @foreach ($k['rincian']->take(5) as $r)
                                    <li class="flex justify-between gap-3">
                                        <span class="wrap-anywhere">{{ $r['teks'] }}</span>
                                        <span class="tabular-nums text-white/50">{{ $r['jumlah'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            @if ($k['rincian']->count() > 5)
                                <details class="mt-2 text-sm text-white/70">
                                    <summary class="cursor-pointer text-xs font-semibold text-white/50 hover:text-white">
                                        Lihat
                                        {{ $k['rincian']->count() - 5 }} isian lainnya</summary>
                                    <ul class="flex flex-col gap-1 mt-2 max-h-64 overflow-y-auto pr-2">
                                        @foreach ($k['rincian']->slice(5) as $r)
                                            <li class="flex justify-between gap-3">
                                                <span class="wrap-anywhere">{{ $r['teks'] }}</span>
                                                <span class="tabular-nums text-white/50">{{ $r['jumlah'] }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-white/50">Belum ada yang mengisi.</p>
                    @endforelse
                </div>
            </section>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
                <section class="{{ $panel }}">
                    <h2 class="{{ $judul }}">Acara paling ramai</h2>
                    <p class="{{ $ket }}">Berdasarkan jumlah check-in.</p>
                    <ol class="flex flex-col gap-2 text-sm">
                        @forelse ($sorotan['acara'] as $r)
                            <li class="flex justify-between gap-3">
                                <span class="wrap-anywhere">{{ $loop->iteration }}. {{ $r['acara']->venue }},
                                    {{ $r['acara']->kota }}
                                    <span class="text-white/40">· {{ $tanggal($r['acara']->tanggal) }}</span></span>
                                <span class="font-semibold tabular-nums">{{ $r['jumlah'] }}</span>
                            </li>
                        @empty
                            <li class="text-white/50">Belum ada check-in.</li>
                        @endforelse
                    </ol>
                </section>
                <section class="{{ $panel }}">
                    <h2 class="{{ $judul }}">Anggota paling rajin</h2>
                    <p class="{{ $ket }}">Paling sering check-in.</p>
                    <ol class="flex flex-col gap-2 text-sm">
                        @forelse ($sorotan['rajin'] as $r)
                            <li class="flex justify-between gap-3">
                                <a href="{{ route('ic.admin.anggota.detail', $r['anggota']->id_member) }}"
                                    class="wrap-anywhere hover:underline">{{ $loop->iteration }}.
                                    {{ $r['anggota']->nama }}</a>
                                <span class="font-semibold tabular-nums whitespace-nowrap">{{ $r['jumlah'] }}x</span>
                            </li>
                        @empty
                            <li class="text-white/50">Belum ada check-in.</li>
                        @endforelse
                    </ol>
                </section>
                <section class="{{ $panel }}">
                    <h2 class="{{ $judul }}">Cara daftar</h2>
                    <p class="{{ $ket }}">Pilihan anggota saat pertama mendaftar.</p>
                    <ul class="flex flex-col gap-2.5 text-sm">
                        @foreach ($sorotan['caraDaftar'] as $label => $n)
                            <li>
                                <div class="flex justify-between gap-3">
                                    <span>{{ $label }}</span>
                                    <span class="tabular-nums">{{ ic_angka($n) }} · {{ $persen($n) }}%</span>
                                </div>
                                <div class="h-1.5 rounded-full bg-white/10 mt-1" aria-hidden="true">
                                    <div class="h-full rounded-full bg-white/60" style="width: {{ $persen($n) }}%"></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
                <section class="{{ $panel }}">
                    <h2 class="{{ $judul }}">Keluhan yang sering masuk</h2>
                    <p class="{{ $ket }}">Semua pengaduan per kategori.</p>
                    <ul class="flex flex-col gap-2 text-sm">
                        @forelse ($sorotan['keluhan'] as $kat => $n)
                            <li class="flex justify-between gap-3">
                                <a href="{{ route('ic.admin.pengaduan', ['kategori' => $kat, 'status' => 'semua']) }}"
                                    class="hover:underline">{{ config('inner_circle.pengaduan.kategori.' . $kat, $kat) }}</a>
                                <span class="font-semibold tabular-nums">{{ $n }}</span>
                            </li>
                        @empty
                            <li class="text-white/50">Belum ada pengaduan.</li>
                        @endforelse
                    </ul>
                </section>
            </div>

            <section class="{{ $panel }}" aria-labelledby="judul-peta">
                <h2 class="{{ $judul }}" id="judul-peta">Peta sebaran anggota</h2>
                <p class="{{ $ket }}">Makin besar titiknya, makin banyak anggota. Arahkan kursor ke titik untuk
                    melihat jumlahnya.
                    @if ($wilayah['titikTengah'])
                        Tanda ◆ adalah titik tengah seluruh anggota, paling dekat
                        <b>{{ $wilayah['titikTengah']['kota'] }}</b>.
                    @endif
                </p>
                <div class="overflow-x-auto">
                    <svg viewBox="0 0 {{ $peta['lebar'] }} {{ $peta['tinggi'] }}" class="w-full min-w-160 h-auto"
                        role="img" aria-label="Peta Indonesia dengan titik sebaran anggota">
                        <path d="{{ $peta['garis'] }}" fill="currentColor" fill-opacity="0.12" stroke="currentColor"
                            stroke-opacity="0.3" stroke-width="0.6" />
                        @foreach ($wilayah['kota'] as $k)
                            @php([$x, $y] = $xy($k['lat'], $k['lng']))
                            <circle cx="{{ $x }}" cy="{{ $y }}"
                                r="{{ round(3.5 + 13 * sqrt($k['jumlah'] / $maksKota), 1) }}" fill="#1769a6"
                                fill-opacity="0.6" stroke="#0b4a78" stroke-width="1">
                                <title>{{ $k['nama'] }}: {{ $k['jumlah'] }} anggota ({{ $k['persen'] }}%)</title>
                            </circle>
                        @endforeach
                        @if ($wilayah['titikTengah'])
                            @php([$x, $y] = $xy($wilayah['titikTengah']['lat'], $wilayah['titikTengah']['lng']))
                            <path
                                d="M{{ $x }} {{ $y - 9 }}L{{ $x + 9 }} {{ $y }}L{{ $x }} {{ $y + 9 }}L{{ $x - 9 }} {{ $y }}Z"
                                fill="#f0a93b" stroke="#7a4b00" stroke-width="1.2">
                                <title>Titik tengah anggota, dekat {{ $wilayah['titikTengah']['kota'] }}</title>
                            </path>
                        @endif
                    </svg>
                </div>
                @if ($wilayah['terpetakan'] === 0)
                    <p class="text-sm text-white/50 mt-3">Belum ada anggota yang mengisi domisili.</p>
                @endif
                @if ($wilayah['takDikenal'])
                    <p class="text-xs text-white/50 mt-3">Isian domisili yang belum bisa dipetakan:
                        @foreach (array_slice($wilayah['takDikenal'], 0, 10, true) as $isi => $n)
                            {{ $isi }} ({{ $n }}){{ $loop->last ? '' : ', ' }}
                        @endforeach
                    </p>
                @endif
            </section>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
                <section class="{{ $panel }}" aria-labelledby="judul-usulan">
                    <h2 class="{{ $judul }}" id="judul-usulan">Kota potensial untuk acara</h2>
                    <p class="{{ $ket }}">Jumlah anggota dalam radius
                        {{ \App\Services\InnerCircle\AnalisisAnggota::RADIUS_KM }} km (garis lurus). Tiap anggota dihitung
                        sekali.</p>
                    <ol class="flex flex-col gap-3">
                        @forelse ($wilayah['usulan'] as $u)
                            <li class="rounded-2xl border border-white/10 bg-white/5 p-4">
                                <div class="flex items-baseline justify-between gap-3">
                                    <span class="font-semibold">{{ $loop->iteration }}. {{ $u['kota'] }}</span>
                                    <span class="text-sm font-bold whitespace-nowrap">{{ ic_angka($u['anggota']) }}
                                        anggota</span>
                                </div>
                                @if ($u['sekitar'])
                                    <p class="text-xs text-white/50 mt-1">Termasuk sekitarnya:
                                        {{ implode(', ', array_slice($u['sekitar'], 0, 4)) }}{{ count($u['sekitar']) > 4 ? ', dan lainnya' : '' }}
                                    </p>
                                @endif
                                <p class="text-xs mt-2 text-white/70">
                                    @if ($u['mendatang'])
                                        <i class="bi bi-calendar-check" aria-hidden="true"></i> Ada acara mendatang
                                        {{ $tanggal($u['mendatang']) }}
                                    @elseif ($u['terakhir'])
                                        <i class="bi bi-clock-history" aria-hidden="true"></i> Acara terakhir
                                        {{ $tanggal($u['terakhir']) }}, belum ada jadwal baru
                                    @else
                                        <i class="bi bi-stars" aria-hidden="true"></i> Belum ada acara tercatat di sekitar
                                        sini
                                    @endif
                                </p>
                            </li>
                        @empty
                            <li class="text-sm text-white/50">Menunggu anggota mengisi domisili.</li>
                        @endforelse
                    </ol>
                </section>

                <section class="{{ $panel }}" aria-labelledby="judul-kota">
                    <h2 class="{{ $judul }}" id="judul-kota">10 kota asal terbanyak</h2>
                    <p class="{{ $ket }}">Persentase dari anggota yang domisilinya terpetakan.</p>
                    <ul class="flex flex-col gap-2.5">
                        @forelse ($wilayah['kota']->take(10) as $k)
                            <li>
                                <div class="flex justify-between gap-3 text-sm">
                                    <span class="wrap-anywhere">{{ $k['nama'] }}</span>
                                    <span class="tabular-nums whitespace-nowrap">{{ ic_angka($k['jumlah']) }} ·
                                        {{ $k['persen'] }}%</span>
                                </div>
                                <div class="h-1.5 rounded-full bg-white/10 mt-1" aria-hidden="true">
                                    <div class="h-full rounded-full bg-white/60"
                                        style="width: {{ ($k['jumlah'] / $maksKota) * 100 }}%"></div>
                                </div>
                            </li>
                        @empty
                            <li class="text-sm text-white/50">Belum ada data.</li>
                        @endforelse
                    </ul>
                </section>
            </div>

            <section class="{{ $panel }}" aria-labelledby="judul-online">
                <h2 class="{{ $judul }}" id="judul-online">Jam online anggota (WIB)</h2>
                @if ($online['hari'] === 0)
                    <p class="text-sm text-white/50">Belum ada data. Pencatatan mulai berjalan sejak fitur ini terpasang.
                    </p>
                @else
                    <p class="{{ $ket }}">Rata-rata anggota online per jam, dari {{ $online['hari'] }} hari
                        terakhir. Makin pekat makin ramai.
                        @if ($online['hari'] < 14)
                            <b>Data masih sedikit, tunggu sekitar 2 minggu sebelum dipakai mengambil keputusan.</b>
                        @endif
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4 text-sm">
                        <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                            <p class="text-xs uppercase tracking-widest text-white/40">Jam ramai · untuk campaign</p>
                            <p class="font-semibold mt-1">
                                {{ collect($online['ramai'])->keys()->map($jam)->implode(', ') }}
                            </p>
                        </div>
                        <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                            <p class="text-xs uppercase tracking-widest text-white/40">Jam sepi · untuk update website</p>
                            <p class="font-semibold mt-1">{{ collect($online['sepi'])->keys()->map($jam)->implode(', ') }}
                            </p>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-160 table-fixed border-separate text-center text-[10px]"
                            style="border-spacing: 2px">
                            <thead>
                                <tr>
                                    <th scope="col" class="w-14"><span class="sr-only">Hari</span></th>
                                    @for ($j = 0; $j < 24; $j++)
                                        <th scope="col" class="font-medium text-white/40">{{ sprintf('%02d', $j) }}
                                        </th>
                                    @endfor
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($online['sel'] as $h => $baris)
                                    <tr>
                                        <th scope="row" class="text-left font-semibold text-white/60 pr-2">
                                            {{ $online['namaHari'][$h] }}</th>
                                        @foreach ($baris as $j => $nilai)
                                            <td class="h-6 rounded"
                                                title="{{ $online['namaHari'][$h] }} {{ $jam($j) }}: rata-rata {{ $nilai ?? 0 }} anggota"
                                                style="background: color-mix(in srgb, #1769a6 {{ $online['maks'] > 0 ? (int) round((($nilai ?? 0) / $online['maks']) * 90) + 6 : 6 }}%, transparent)">
                                                <span class="sr-only">{{ $nilai ?? 0 }}</span>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <div class="grid grid-cols-1 gap-6">
                <section class="{{ $panel }}" aria-labelledby="judul-tahap">
                    <h2 class="{{ $judul }}" id="judul-tahap">Keterlibatan anggota</h2>
                    <p class="{{ $ket }}">Dari daftar sampai rutin datang. Selisih terbesar adalah tempat
                        campaign
                        paling dibutuhkan.</p>
                    <ul class="flex flex-col gap-2.5">
                        @foreach ($keterlibatan['tahap'] as $label => $n)
                            <li>
                                <div class="flex justify-between gap-3 text-sm">
                                    <span>{{ $label }}</span>
                                    <span class="tabular-nums whitespace-nowrap">{{ ic_angka($n) }} ·
                                        {{ $persen($n) }}%</span>
                                </div>
                                <div class="h-1.5 rounded-full bg-white/10 mt-1" aria-hidden="true">
                                    <div class="h-full rounded-full bg-white/60" style="width: {{ $persen($n) }}%">
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <section class="{{ $panel }}" aria-labelledby="judul-daftar">
                    <h2 class="{{ $judul }}" id="judul-daftar">Pendaftaran per minggu</h2>
                    <p class="{{ $ket }}">12 minggu terakhir, Senin sampai Minggu.</p>
                    <x-ic-cms.bar-chart :data="$pendaftaran" satuan="pendaftar" kosong="Belum ada pendaftaran." />
                </section>
            </div>
        </div>
    </div>
@endsection
