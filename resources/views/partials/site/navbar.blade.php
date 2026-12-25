{{-- Navbar v2 (3 Des 2026, dirapikan 4 Des): pil kaca gelap yang melayang, sejajar dengan tepi konten. id #navbar, #menuBtn, #closeBtn, #mobileMenu,
    #menuOverlay dan class .menu-link dipakai script di bawah dan motion-script — jangan diganti. --}}
<div class="navbar-cover">
    <header id="navbar" class="pb-nav fixed top-0 left-0 w-full text-white z-50 transition-transform duration-300">
        <div class="pb-nav-pill">
            <!-- Mobile kiri: hamburger -->
            <div class="justify-self-start lg:hidden">
                <button id="menuBtn" type="button" aria-label="Buka menu navigasi" aria-expanded="false"
                    aria-controls="mobileMenu"
                    class="grid h-11 w-11 place-items-center rounded-full text-2xl leading-none transition hover:bg-white/10">
                    <i class="bi bi-list" aria-hidden="true"></i>
                </button>
            </div>
            <!-- Logo -->
            <div class="flex justify-center lg:justify-start">
                <a href="{{ route('home') }}" aria-label="Whisnu Santika — beranda">
                    <img src="{{ asset('aset/logo/Whisnu-Santika_Logo-2025-White.webp') }}" decoding="async"
                        width="960" height="137" alt="Logo Whisnu Santika"
                        class="h-auto object-contain w-24 sm:w-28 md:w-36 lg:w-40">
                </a>
            </div>
            <!-- Menu desktop -->
            <nav aria-label="Navigasi utama" class="pb-nav-menu hidden lg:flex items-center gap-1">
                <span class="pb-nav-sorot" aria-hidden="true"></span>
                <a href="{{ route('profile') }}" class="pb-nav-link">Profile</a>
                <a href="{{ route('home') }}#tour" class="pb-nav-link">Tour</a>
                @if ($adaBerita)
                    <a href="{{ route('home') }}#news" class="pb-nav-link">News</a>
                @endif
                <a href="{{ route('home') }}#new-music" class="pb-nav-link">Albums</a>
                @if (config('inner_circle.aktif'))
                    <a href="{{ route('ic.beranda') }}" class="pb-nav-link">Inner Circle</a>
                @endif
                {{-- Khusus tim (login CMS): tombol berbingkai dengan ikon dan label, bukan ikon polos yang tampak nyasar.
                    Label tampil mulai layar xl; di lg (1024-1279px) tinggal ikon supaya pil navbar tidak sesak. --}}
                @if (session('login'))
                    <a href="{{ route('dashboard') }}" title="Dashboard admin" aria-label="Dashboard admin"
                        class="pb-nav-link ml-1 inline-flex h-11 items-center justify-center gap-2 border border-white/15">
                        <i class="bi bi-grid-1x2-fill text-sm" aria-hidden="true"></i>
                        <span class="hidden xl:inline">Dashboard</span>
                    </a>
                @endif
                <a href="{{ config('site.mavnus_url') }}" target="_blank" rel="noopener noreferrer"
                    class="pb-nav-cta ml-2">Merch</a>
            </nav>
            <!-- Mobile kanan -->
            <div class="justify-self-end lg:hidden">
                <a href="{{ config('site.mavnus_url') }}" target="_blank" rel="noopener noreferrer"
                    class="pb-nav-cta">Merch</a>
            </div>
        </div>
    </header>
    <!-- Backdrop, tap luar drawer buat nutup -->
    <div id="menuOverlay" aria-hidden="true"
        class="fixed inset-0 bg-black/60 z-40 opacity-0 invisible transition-opacity duration-300 lg:hidden"></div>
    <!-- Drawer: 3/4 layar di mobile, 1/2 di tablet, disembunyikan total di desktop. Tersusun tiga bagian: kepala (logo + tutup),
        daftar menu di tengah, dan kaki untuk tautan Dashboard (khusus tim) supaya sejajar dan tidak bercampur dengan menu publik. -->
    <nav id="mobileMenu" aria-label="Navigasi mobile" inert style="background-color: {{ $color }};"
        class="fixed inset-y-0 left-0 w-3/4 md:w-1/2 max-w-sm text-white z-50 border-r border-white/15 shadow-2xl shadow-black
        flex flex-col -translate-x-full transition-transform duration-300 lg:hidden">
        <div class="flex items-center justify-between pl-8 pr-4 pt-4 pb-2">
            <a href="{{ route('home') }}" aria-label="Whisnu Santika — beranda" class="menu-link">
                <img src="{{ asset('aset/logo/Whisnu-Santika_Logo-2025-White.webp') }}" decoding="async" width="960"
                    height="137" alt="Logo Whisnu Santika" class="h-auto w-28 object-contain">
            </a>
            <button id="closeBtn" type="button" aria-label="Tutup menu navigasi"
                class="grid h-11 w-11 place-items-center rounded-full text-3xl leading-none transition hover:bg-white/10">
                <i class="bi bi-x" aria-hidden="true"></i>
            </button>
        </div>
        <div class="flex flex-1 flex-col items-start justify-center gap-7 overflow-y-auto px-8 py-4">
            <a href="{{ route('profile') }}" class="menu-link text-3xl font-extrabold tracking-tight">Profile</a>
            <a href="{{ route('home') }}#tour" class="menu-link text-3xl font-extrabold tracking-tight">Tour</a>
            @if ($adaBerita)
                <a href="{{ route('home') }}#news" class="menu-link text-3xl font-extrabold tracking-tight">News</a>
            @endif
            <a href="{{ route('home') }}#new-music" class="menu-link text-3xl font-extrabold tracking-tight">Albums</a>
            @if (config('inner_circle.aktif'))
                <a href="{{ route('ic.beranda') }}" class="menu-link text-3xl font-extrabold tracking-tight">Inner
                    Circle</a>
            @endif
            <a href="{{ config('site.mavnus_url') }}" target="_blank" rel="noopener noreferrer"
                class="menu-link text-3xl font-extrabold tracking-tight">Merch ↗</a>
        </div>
        @if (session('login'))
            <div class="border-t border-white/10 px-8 pt-4 pb-8">
                <a href="{{ route('dashboard') }}" aria-label="Dashboard admin"
                    class="menu-link flex w-full items-center justify-center gap-2 rounded-full border border-white/20 px-5 py-3 text-sm font-bold uppercase tracking-widest transition hover:bg-white/10">
                    <i class="bi bi-grid-1x2-fill" aria-hidden="true"></i> Dashboard
                </a>
            </div>
        @endif
    </nav>
</div>
<script>
    (function() {
        const menuBtn = document.getElementById("menuBtn");
        const closeBtn = document.getElementById("closeBtn");
        const mobileMenu = document.getElementById("mobileMenu");
        const menuOverlay = document.getElementById("menuOverlay");
        const menuLinks = document.querySelectorAll("#mobileMenu .menu-link");

        // Sorotan yang meluncur mengikuti tautan yang disentuh kursor atau fokus keyboard.
        const menu = document.querySelector(".pb-nav-menu");
        const sorot = menu?.querySelector(".pb-nav-sorot");
        if (sorot) {
            const pindah = (e) => {
                const tautan = e.target.closest(".pb-nav-link");
                if (!tautan) return;
                sorot.style.width = tautan.offsetWidth + "px";
                sorot.style.translate = tautan.offsetLeft + "px";
                sorot.style.opacity = 1;
            };
            menu.addEventListener("pointerover", pindah);
            menu.addEventListener("focusin", pindah);
            menu.addEventListener("pointerleave", () => sorot.style.opacity = 0);
        }

        if (!menuBtn || !mobileMenu) return;

        let scrollPosition = 0;
        let menuOpen = false;

        function openMenu() {
            if (menuOpen) return;
            menuOpen = true;
            scrollPosition = window.pageYOffset;

            // drawer baru boleh difokus keyboard saat terbuka
            mobileMenu.removeAttribute("inert");
            mobileMenu.classList.remove("-translate-x-full");
            menuOverlay.classList.remove("opacity-0", "invisible");
            menuBtn.setAttribute("aria-expanded", "true");

            document.body.style.position = "fixed";
            document.body.style.top = `-${scrollPosition}px`;
            document.body.style.width = "100%";

            closeBtn.focus({
                preventScroll: true
            });
        }

        function closeMenu(returnFocus = true) {
            // Kalau menu memang lagi tertutup, jangan ngapa-ngapain.
            // (Dulu Escape / klik link selalu scrollTo(0) walau menu nggak dibuka.)
            if (!menuOpen) return;
            menuOpen = false;

            mobileMenu.classList.add("-translate-x-full");
            menuOverlay.classList.add("opacity-0", "invisible");
            menuBtn.setAttribute("aria-expanded", "false");
            // drawer tertutup = nggak bisa dimasuki Tab / screen reader
            mobileMenu.setAttribute("inert", "");

            document.body.style.position = "";
            document.body.style.top = "";
            document.body.style.width = "";

            window.scrollTo({
                top: scrollPosition,
                behavior: "instant"
            });

            if (returnFocus) menuBtn.focus({
                preventScroll: true
            });
        }

        menuBtn.addEventListener("click", openMenu);
        closeBtn?.addEventListener("click", () => closeMenu());
        menuOverlay?.addEventListener("click", () => closeMenu());

        // klik link: tutup tanpa narik fokus balik ke tombol (biar fokus ikut ke tujuan link)
        menuLinks.forEach(link => {
            link.addEventListener("click", () => closeMenu(false));
        });

        document.addEventListener("keydown", (e) => {
            if (e.key === "Escape") closeMenu();
        });

        // Layar dilebarkan sampai mode desktop (mis. HP diputar) saat menu terbuka:
        // tutup, supaya halaman nggak "ngunci" dalam posisi fixed.
        window.matchMedia("(min-width: 1024px)").addEventListener("change", (e) => {
            if (e.matches) closeMenu(false);
        });
    })();
</script>
