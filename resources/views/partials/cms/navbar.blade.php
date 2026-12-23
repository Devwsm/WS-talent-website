@php
    /*
     * Navbar bersama CMS Artis dan CMS Inner Circle: bentuknya sama persis, yang beda hanya isi menu dan tema warna.
     * Mode ditentukan dari route (ic.admin.* = CMS Inner Circle), tidak disimpan di sesi.
     *
     * Bentuk: sidebar melayang yang dibuka lewat tombol "Menu". Di desktop (lg ke atas) terbuka dari KIRI; di tablet dan
     * HP terbuka dari KANAN supaya mudah dijangkau ibu jari. Menu yang punya sub-halaman (Acara, Konten) berisi dropdown.
     */
    $icAktif = config('inner_circle.aktif');
    $modeIc = $icAktif && request()->routeIs('ic.admin.*');

    if ($modeIc) {
        // Menu CMS Inner Circle diambil dari config('inner_circle.tab_admin'); Ringkasan jadi baris paling atas.
        $navLinks = [];
        foreach (config('inner_circle.tab_admin') as $kunci => $tab) {
            if ($kunci === 'ringkasan') {
                continue;
            }
            $navLinks[$kunci] = [
                'route' => $tab['route'],
                'pola' => $tab['route'] . '*',
                'icon' => $tab['ikon'],
                'label' => $tab['label'],
                // Penanda "perlu ditinjau" dari sisi anggota: penukaran (klaim), pengaduan (di Anggota), dan pemeriksaan (di Acara).
                'lencana' => match ($kunci) {
                    'klaim' => (int) ($jumlahKlaimMenunggu ?? 0),
                    'anggota' => (int) ($jumlahPengaduanTerbuka ?? 0),
                    default => 0,
                },
                'anak' => [],
            ];
        }
        // Game punya halaman CMS sendiri (aturan angka + semua teks tab Game). Seperti Log, bukan bagian tab_admin.
        $navLinks['game'] = [
            'route' => 'ic.admin.game',
            'pola' => 'ic.admin.game*',
            'icon' => 'bi-controller',
            'label' => 'Game',
            'lencana' => 0,
            'anak' => [],
        ];
        // Log CMS Inner Circle ada di ujung menu (bukan bagian tab_admin, supaya kartu pintasan di Dashboard tetap 9 tab).
        $navLinks['log'] = [
            'route' => 'ic.admin.log.index',
            'pola' => 'ic.admin.log.*',
            'icon' => 'bi-journal-text',
            'label' => 'Log',
            'lencana' => 0,
            'anak' => [],
        ];

        // Sub-halaman Acara: sama dengan bar chip di atas halaman Acara.
        $angkaPemeriksaan = (int) ($jumlahPemeriksaanMenunggu ?? 0);
        $aktifHarih = request()->routeIs('ic.admin.acara.harih*');
        $aktifGl = request()->routeIs('ic.admin.acara.gl*');
        $aktifPeriksa = request()->routeIs('ic.admin.acara.pemeriksaan*', 'ic.admin.acara.penanda*');
        $aktifAtur = request()->routeIs('ic.admin.acara*') && !($aktifHarih || $aktifGl || $aktifPeriksa);
        if (isset($navLinks['acara'])) {
            $navLinks['acara']['lencana'] = $angkaPemeriksaan;
            $navLinks['acara']['anak'] = [
                [
                    'label' => 'Pengaturan acara',
                    'icon' => 'bi-sliders',
                    'href' => route('ic.admin.acara'),
                    'aktif' => $aktifAtur,
                    'lencana' => 0,
                ],
                [
                    'label' => 'Hari H',
                    'icon' => 'bi-qr-code-scan',
                    'href' => route('ic.admin.acara.harih'),
                    'aktif' => $aktifHarih,
                    'lencana' => 0,
                ],
                [
                    'label' => 'Kelola GL',
                    'icon' => 'bi-ticket-perforated',
                    'href' => route('ic.admin.acara.gl.kelola'),
                    'aktif' => $aktifGl,
                    'lencana' => 0,
                ],
                [
                    'label' => 'Pemeriksaan',
                    'icon' => 'bi-shield-check',
                    'href' => route('ic.admin.acara.pemeriksaan'),
                    'aktif' => $aktifPeriksa,
                    'lencana' => $angkaPemeriksaan,
                ],
            ];
        }

        if (isset($navLinks['anggota'])) {
            // Pengaduan termasuk kelompok Anggota walau alamatnya sendiri.
            $navLinks['anggota']['pola'] = [$navLinks['anggota']['pola'], 'ic.admin.pengaduan*'];
            $aktifAnalisis = request()->routeIs('ic.admin.anggota.analisis');
            $navLinks['anggota']['anak'] = [
                [
                    'label' => 'Daftar anggota',
                    'icon' => 'bi-person-lines-fill',
                    'href' => route('ic.admin.anggota'),
                    'aktif' => request()->routeIs('ic.admin.anggota*') && !$aktifAnalisis,
                    'lencana' => 0,
                ],
                [
                    'label' => 'Pengaduan',
                    'icon' => 'bi-chat-left-text-fill',
                    'href' => route('ic.admin.pengaduan'),
                    'aktif' => request()->routeIs('ic.admin.pengaduan*'),
                    'lencana' => $navLinks['anggota']['lencana'] ?? 0,
                ],
                [
                    'label' => 'Analisis anggota',
                    'icon' => 'bi-bar-chart-line-fill',
                    'href' => route('ic.admin.anggota.analisis'),
                    'aktif' => $aktifAnalisis,
                    'lencana' => 0,
                ],
            ];
        }

        // Sub-halaman Konten: semua bagian teks dan pengaturan, dikelompokkan seperti bar chip di halaman Konten.
        // Game punya menu sendiri, jadi tidak diulang di sini.
        if (isset($navLinks['konten'])) {
            $anakKonten = [];
            $urlSekarang = rtrim(url()->current(), '/');
            // Alamat /konten langsung membuka bagian pertama (alamatnya tidak memuat nama bagian), jadi bagian yang
            // sedang dibuka diambil dari data halaman, bukan dari alamat.
            $slugKontenAktif = is_array($bagian ?? null) ? $bagian['slug'] ?? null : null;
            foreach (\App\Services\InnerCircle\IcBagian::berkelompok() as $kelompok) {
                $anakKonten[] = ['judul' => $kelompok['label']];
                foreach ($kelompok['bagian'] as $slug => $infoBagian) {
                    if ($slug === 'game') {
                        continue;
                    }
                    $alamat = \App\Services\InnerCircle\IcBagian::url($slug);
                    $anakKonten[] = [
                        'label' => $infoBagian['label'],
                        'icon' => $infoBagian['ikon'],
                        'href' => $alamat,
                        'aktif' => $slug === $slugKontenAktif || $urlSekarang === rtrim($alamat, '/'),
                        'lencana' => 0,
                    ];
                }
            }
            $navLinks['konten']['anak'] = $anakKonten;
        }

        $rumah = ['route' => 'ic.admin.ringkasan', 'label' => 'Ringkasan Inner Circle'];
        $judulMenu = 'Menu CMS Inner Circle';
        $saklar = [
            'route' => 'dashboard',
            'icon' => 'bi-music-note-beamed',
            'label' => 'CMS Artis',
            'judul' => 'Pindah ke CMS Artis',
        ];
    } else {
        $navLinks = [
            ['route' => 'banner', 'icon' => 'bi-images', 'label' => 'Banner'],
            ['route' => 'headers', 'icon' => 'bi-card-image', 'label' => 'Headers'],
            ['route' => 'dashboard.profile', 'icon' => 'bi-person-fill', 'label' => 'Profile'],
            ['route' => 'color_pages.index', 'icon' => 'bi-palette-fill', 'label' => 'Warna Web'],
            ['route' => 'albums', 'icon' => 'bi-disc-fill', 'label' => 'Albums'],
            ['route' => 'news', 'icon' => 'bi-newspaper', 'label' => 'News'],
            ['route' => 'merchandise', 'icon' => 'bi-basket-fill', 'label' => 'Merchandise'],
            ['route' => 'log.index', 'pola' => 'log.*', 'icon' => 'bi-journal-text', 'label' => 'Log'],
        ];
        $rumah = ['route' => 'dashboard', 'label' => 'Dashboard'];
        $judulMenu = 'Menu Dashboard';
        // Saklar ke CMS Inner Circle hanya ada bila flag INNER_CIRCLE_AKTIF menyala.
        $saklar = $icAktif
            ? [
                'route' => 'ic.admin.ringkasan',
                'icon' => 'bi-people-fill',
                'label' => 'CMS Inner Circle',
                'judul' => 'Pindah ke CMS Inner Circle',
            ]
            : null;
    }

    // Skrip dropdown hanya dimuat bila ada menu bersub-halaman (CMS Inner Circle); CMS Artis tanpa dropdown.
    $adaDropdown = collect($navLinks)->contains(fn($link) => !empty($link['anak']));
    $rumahAktif = request()->routeIs($rumah['route']);
    // Angka kecil di tombol Menu: total hal yang menunggu (penukaran hadiah dan pemeriksaan kehadiran).
    $lencanaTotal = $modeIc
        ? (int) ($jumlahKlaimMenunggu ?? 0) +
            (int) ($jumlahPemeriksaanMenunggu ?? 0) +
            (int) ($jumlahPengaduanTerbuka ?? 0)
        : 0;
@endphp

{{-- ============== TOMBOL BUKA MENU ============== --}}
{{-- Desktop: tombol melayang di kiri bawah (sidebar terbuka dari kiri), dengan saklar mode di sebelahnya. --}}
<div data-sidebar-sembunyi
    class="hidden lg:flex fixed bottom-5 left-5 z-40 items-center gap-3 transition-opacity duration-200">
    <button type="button" data-sidebar-buka aria-label="Buka {{ $judulMenu }}" aria-expanded="false"
        aria-controls="cmsSidebar"
        class="cms-dock flex items-center gap-3 h-14 pl-4 pr-5 rounded-2xl bg-neutral-900 border border-white/10
        ring-1 ring-red-950/50 shadow-2xl shadow-black/70 text-sm font-semibold text-white hover:bg-neutral-800 transition-colors cursor-pointer">
        <i class="bi bi-layout-sidebar-inset text-xl" aria-hidden="true"></i>
        <span>Menu</span>
        @if ($lencanaTotal > 0)
            <span
                class="min-w-5 h-5 px-1.5 inline-flex items-center justify-center rounded-full cms-lencana text-xs font-bold">{{ $lencanaTotal }}</span>
        @endif
    </button>

    @if ($saklar)
        <a href="{{ route($saklar['route']) }}" title="{{ $saklar['judul'] }}" aria-label="{{ $saklar['judul'] }}"
            class="cms-dock flex items-center gap-2 h-14 px-4 rounded-2xl bg-neutral-900 border border-white/10
            ring-1 ring-red-950/50 shadow-2xl shadow-black/70 text-sm font-semibold whitespace-nowrap text-white/80
            hover:text-white hover:bg-neutral-800 transition-colors">
            <i class="bi bi-arrow-left-right text-xl" aria-hidden="true"></i>
            <span class="hidden xl:inline">{{ $saklar['label'] }}</span>
        </a>
    @endif
</div>

{{-- Tablet dan HP: tombol bulat melayang di kanan bawah (sidebar terbuka dari kanan, searah ibu jari). --}}
<button type="button" data-sidebar-buka data-sidebar-sembunyi aria-label="Buka {{ $judulMenu }}"
    aria-expanded="false" aria-controls="cmsSidebar"
    class="cms-dock fixed z-40 bottom-5 right-5 lg:hidden flex justify-center items-center h-14 w-14 rounded-full bg-white text-black
    text-2xl shadow-lg shadow-black/40 transition-opacity duration-200 cursor-pointer">
    <i class="bi bi-list" aria-hidden="true"></i>
    @if ($lencanaTotal > 0)
        <span
            class="absolute -top-1 -right-1 min-w-5 h-5 px-1.5 inline-flex items-center justify-center rounded-full cms-lencana text-xs font-bold">{{ $lencanaTotal }}</span>
    @endif
</button>

@if ($saklar)
    <a data-sidebar-sembunyi href="{{ route($saklar['route']) }}" title="{{ $saklar['judul'] }}"
        aria-label="{{ $saklar['judul'] }}"
        class="cms-dock fixed z-40 bottom-24 right-6 lg:hidden flex justify-center items-center h-12 w-12 rounded-full
        bg-neutral-900 border border-white/15 text-white text-xl shadow-lg shadow-black/40 transition-opacity duration-200">
        <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
    </a>
@endif

{{-- ============== LAPISAN GELAP + SIDEBAR ============== --}}
<div id="dashSheetOverlay" aria-hidden="true"
    class="cms-dock fixed inset-0 bg-black/60 z-40 opacity-0 invisible transition-opacity duration-300 motion-reduce:transition-none">
</div>

{{-- Sidebar melayang: kiri di desktop, kanan di tablet dan HP. Tertutup = tak terlihat dan tak bisa difokus (inert). --}}
<aside id="cmsSidebar" aria-label="Navigasi dashboard" inert
    class="cms-dock fixed z-50 top-4 bottom-4 right-4 lg:right-auto lg:left-4 w-72 sm:w-80 flex flex-col rounded-3xl
    bg-neutral-900 border border-white/10 ring-1 ring-red-950/50 shadow-2xl shadow-black/70 text-white
    transition-all duration-300 ease-out motion-reduce:transition-none invisible opacity-0 translate-x-full lg:-translate-x-full">

    <div class="flex shrink-0 items-center justify-between gap-3 px-5 pt-5 pb-3">
        <h1 class="text-lg font-bold uppercase leading-tight">{{ $judulMenu }}</h1>
        <button type="button" data-sidebar-tutup aria-label="Tutup menu"
            class="flex justify-center items-center h-11 w-11 shrink-0 rounded-full bg-white/10 text-white text-xl
            hover:bg-white/20 transition-colors cursor-pointer">
            <i class="bi bi-x" aria-hidden="true"></i>
        </button>
    </div>

    <nav aria-label="{{ $judulMenu }}"
        class="cms-scroll flex-1 min-h-0 overflow-y-auto overscroll-contain pl-3 pr-1.5 pb-3 flex flex-col gap-1">
        <a href="{{ route($rumah['route']) }}" title="{{ $rumah['label'] }}"
            @if ($rumahAktif) aria-current="page" @endif
            class="flex shrink-0 items-center gap-3 h-12 px-3.5 rounded-xl text-sm font-semibold transition-colors
            {{ $rumahAktif ? 'bg-white text-black' : 'text-white/60 hover:bg-white/10 hover:text-white' }}">
            <i class="bi bi-house-door-fill text-lg w-5 text-center" aria-hidden="true"></i>
            <span class="min-w-0 truncate">{{ $rumah['label'] }}</span>
        </a>

        @foreach ($navLinks as $nomor => $link)
            @php
                $anak = $link['anak'] ?? [];
                $adaAnak = $anak !== [];
                $aktifLink = request()->routeIs($link['pola'] ?? $link['route']);
                $idAnak = 'subMenu' . $nomor;
            @endphp

            @if (!$adaAnak)
                <a href="{{ route($link['route']) }}" title="{{ $link['label'] }}"
                    @if ($aktifLink) aria-current="page" @endif
                    class="flex shrink-0 items-center gap-3 h-12 px-3.5 rounded-xl text-sm font-semibold transition-colors
                    {{ $aktifLink ? 'bg-white text-black' : 'text-white/60 hover:bg-white/10 hover:text-white' }}">
                    <i class="bi {{ $link['icon'] }} text-lg w-5 text-center" aria-hidden="true"></i>
                    <span class="min-w-0 flex-1 truncate">{{ $link['label'] }}</span>
                    @if (($link['lencana'] ?? 0) > 0)
                        <span
                            class="min-w-5 h-5 px-1.5 inline-flex items-center justify-center rounded-full cms-lencana text-xs font-bold">{{ $link['lencana'] }}</span>
                    @endif
                </a>
            @else
                {{-- Menu dengan sub-halaman: baris dibagi dua. Label membuka halaman utamanya, panah membuka dropdown. --}}
                <div class="flex shrink-0 flex-col gap-1">
                    <div class="flex shrink-0 items-center gap-1">
                        <a href="{{ route($link['route']) }}" title="{{ $link['label'] }}"
                            @if ($aktifLink) aria-current="page" @endif
                            class="flex flex-1 min-w-0 items-center gap-3 h-12 px-3.5 rounded-xl text-sm font-semibold transition-colors
                            {{ $aktifLink ? 'bg-white/10 text-white' : 'text-white/60 hover:bg-white/10 hover:text-white' }}">
                            <i class="bi {{ $link['icon'] }} text-lg w-5 text-center" aria-hidden="true"></i>
                            <span class="min-w-0 flex-1 truncate">{{ $link['label'] }}</span>
                            @if (($link['lencana'] ?? 0) > 0)
                                <span
                                    class="min-w-5 h-5 px-1.5 inline-flex items-center justify-center rounded-full cms-lencana text-xs font-bold">{{ $link['lencana'] }}</span>
                            @endif
                        </a>
                        <button type="button" data-sub-toggle aria-controls="{{ $idAnak }}"
                            aria-expanded="{{ $aktifLink ? 'true' : 'false' }}"
                            aria-label="Sub-halaman {{ $link['label'] }}"
                            class="flex justify-center items-center h-12 w-11 shrink-0 rounded-xl text-white/60 hover:bg-white/10
                            hover:text-white transition-colors cursor-pointer">
                            <i class="bi bi-chevron-down transition-transform duration-200 {{ $aktifLink ? 'rotate-180' : '' }}"
                                aria-hidden="true"></i>
                        </button>
                    </div>

                    <ul id="{{ $idAnak }}"
                        class="{{ $aktifLink ? 'flex' : 'hidden' }} flex-col gap-0.5 ml-5 pl-3 border-l border-white/10">
                        @foreach ($anak as $sub)
                            @if (isset($sub['judul']))
                                <li class="shrink-0 px-3 pt-3 pb-1 text-xs font-semibold uppercase tracking-widest text-white/40"
                                    role="presentation">{{ $sub['judul'] }}</li>
                            @else
                                <li class="shrink-0">
                                    <a href="{{ $sub['href'] }}" title="{{ $sub['label'] }}"
                                        @if ($sub['aktif']) aria-current="page" @endif
                                        class="flex shrink-0 items-center gap-3 h-11 px-3 rounded-xl text-sm font-semibold transition-colors
                                        {{ $sub['aktif'] ? 'bg-white text-black' : 'text-white/60 hover:bg-white/10 hover:text-white' }}">
                                        <i class="bi {{ $sub['icon'] }} text-base w-5 text-center"
                                            aria-hidden="true"></i>
                                        <span class="min-w-0 flex-1 truncate">{{ $sub['label'] }}</span>
                                        @if (($sub['lencana'] ?? 0) > 0)
                                            <span
                                                class="min-w-5 h-5 px-1.5 inline-flex items-center justify-center rounded-full cms-lencana text-xs font-bold">{{ $sub['lencana'] }}</span>
                                        @endif
                                    </a>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach
    </nav>

    <div class="flex shrink-0 flex-col gap-1 border-t border-white/10 p-3">
        @if ($saklar)
            <a href="{{ route($saklar['route']) }}" title="{{ $saklar['judul'] }}"
                class="flex items-center gap-3 h-12 px-3.5 rounded-xl text-sm font-semibold text-white/70 hover:bg-white/10 hover:text-white transition-colors">
                <i class="bi {{ $saklar['icon'] }} text-lg w-5 text-center" aria-hidden="true"></i>
                <span class="min-w-0 flex-1 truncate">{{ $saklar['judul'] }}</span>
            </a>
        @endif

        <form action="{{ route('logout') }}" method="POST" class="contents" data-swal-confirm
            data-confirm-icon="question" data-confirm-tone="bahaya" data-confirm-loading="Keluar..."
            data-confirm-title="Keluar dari CMS?"
            data-confirm-message="Kamu harus masuk lagi (dengan kode verifikasi) untuk membuka CMS."
            data-confirm-button="Ya, keluar">
            @csrf
            <button type="submit"
                class="flex items-center gap-3 h-12 px-3.5 rounded-xl text-sm font-semibold text-red-500 hover:bg-red-500/10 transition-colors cursor-pointer">
                <i class="bi bi-box-arrow-right text-lg w-5 text-center" aria-hidden="true"></i>
                <span>Logout</span>
            </button>
        </form>
    </div>
</aside>

<script>
    (function() {
        const panel = document.getElementById('cmsSidebar');
        const overlay = document.getElementById('dashSheetOverlay');
        if (!panel || !overlay) return;

        const pembuka = document.querySelectorAll('[data-sidebar-buka]');
        const penutup = document.querySelectorAll('[data-sidebar-tutup]');
        const disembunyikan = document.querySelectorAll('[data-sidebar-sembunyi]');

        // Tertutup: tak terlihat, bergeser ke tepi (kanan di HP/tablet, kiri di desktop). Terbuka: tampil di tempatnya.
        const TUTUP = ['invisible', 'opacity-0', 'translate-x-full', 'lg:-translate-x-full'];
        const BUKA = ['visible', 'opacity-100', 'translate-x-0', 'lg:translate-x-0'];
        let pemicuTerakhir = null;
        // Diisi oleh skrip dropdown di bawah: mengembalikan semua dropdown ke keadaan awal halaman.
        let resetDropdown = () => {};

        // Gulir ke menu aktif yang paling dalam (sub-halaman bila ada, kalau tidak menu utamanya).
        function gulirKeAktif() {
            const daftarAktif = panel.querySelectorAll('[aria-current="page"]');
            daftarAktif[daftarAktif.length - 1]?.scrollIntoView({
                block: 'nearest'
            });
        }

        function setTerbuka(terbuka, pemicu) {
            panel.classList.remove(...(terbuka ? TUTUP : BUKA));
            panel.classList.add(...(terbuka ? BUKA : TUTUP));
            panel.inert = !terbuka;
            overlay.classList.toggle('opacity-0', !terbuka);
            overlay.classList.toggle('invisible', !terbuka);
            document.body.classList.toggle('overflow-hidden', terbuka);
            pembuka.forEach((b) => b.setAttribute('aria-expanded', terbuka ? 'true' : 'false'));
            // Tombol pembuka dan saklar melayang minggir selama sidebar terbuka, supaya tidak menumpuk.
            disembunyikan.forEach((el) => {
                el.classList.toggle('opacity-0', terbuka);
                el.classList.toggle('pointer-events-none', terbuka);
            });

            if (terbuka) {
                // Setiap sidebar dibuka, dropdown kembali ke awal (hanya menu aktif yang terbuka), bukan sisa pemakaian sebelumnya.
                resetDropdown();
                gulirKeAktif();
                pemicuTerakhir = pemicu || document.activeElement;
                panel.querySelector('[data-sidebar-tutup]')?.focus();
            } else {
                pemicuTerakhir?.focus?.();
            }
        }

        pembuka.forEach((b) => b.addEventListener('click', () => setTerbuka(true, b)));
        penutup.forEach((b) => b.addEventListener('click', () => setTerbuka(false)));
        overlay.addEventListener('click', () => setTerbuka(false));
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !panel.inert) setTerbuka(false);
        });

        @if ($adaDropdown)
            // Dropdown sub-halaman: panah di kanan tiap menu membuka atau menutup daftarnya.
            const aturDropdown = [];
            panel.querySelectorAll('[data-sub-toggle]').forEach((tombol) => {
                const daftar = document.getElementById(tombol.getAttribute('aria-controls'));
                const panah = tombol.querySelector('i');
                const awal = tombol.getAttribute('aria-expanded') === 'true';

                function atur(buka) {
                    tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
                    daftar.classList.toggle('hidden', !buka);
                    daftar.classList.toggle('flex', buka);
                    panah?.classList.toggle('rotate-180', buka);
                }

                aturDropdown.push(() => atur(awal));
                tombol.addEventListener('click', () => {
                    const buka = tombol.getAttribute('aria-expanded') !== 'true';
                    atur(buka);
                    if (buka) tombol.closest('.flex-col')?.scrollIntoView({
                        block: 'start',
                        behavior: 'smooth'
                    });
                });
            });
            resetDropdown = () => aturDropdown.forEach((kembali) => kembali());
        @endif
    })();
</script>
