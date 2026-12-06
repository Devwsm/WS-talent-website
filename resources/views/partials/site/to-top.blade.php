{{-- Tombol roket "ke atas". Muncul setelah halaman digulir; klik = roket menyala, meluncur, halaman naik ke puncak.
     id #toTopRocket dipakai script di bawah. Animasi ada di resources/css/app.css (bagian ROKET KE ATAS). --}}
<button id="toTopRocket" type="button" class="pb-rocket" aria-label="Kembali ke atas halaman" title="Ke atas">
    <span class="pb-rocket-puff" aria-hidden="true"></span>
    <span class="pb-rocket-puff" aria-hidden="true"></span>
    <span class="pb-rocket-puff" aria-hidden="true"></span>
    <span class="pb-rocket-ship" aria-hidden="true">
        <span class="pb-rocket-trail"></span>
        <svg viewBox="0 0 40 52" focusable="false">
            <g class="pb-rocket-flame">
                <path d="M13 38 C13 46 17 50 20 52 C23 50 27 46 27 38 Z" fill="#ff7a1a" />
                <path d="M16.5 38 C16.5 43 18.5 46 20 47.5 C21.5 46 23.5 43 23.5 38 Z" fill="#ffd54a" />
            </g>
            <path d="M11 22 C6 26 3.5 31 3 37 L10.5 36 Z" fill="#cfcfcf" />
            <path d="M29 22 C34 26 36.5 31 37 37 L29.5 36 Z" fill="#cfcfcf" />
            <path d="M20 0 C29 7 31 19 29.5 36 L10.5 36 C9 19 11 7 20 0 Z" fill="#ffffff" />
            <circle cx="20" cy="15" r="4.2" fill="#0a0a0a" stroke="#d4d4d4" stroke-width="1.4" />
            <rect x="14" y="36" width="12" height="2.5" rx="1" fill="#8a8a8a" />
        </svg>
    </span>
</button>
<script>
    (function() {
        const btn = document.getElementById("toTopRocket");
        if (!btn) return;
        const ship = btn.querySelector(".pb-rocket-ship");
        const reduce = window.matchMedia("(prefers-reduced-motion: reduce)");
        const SHOW_AFTER = 480; // px gulir sebelum tombol muncul
        let launching = false;
        let ticking = false;

        function update() {
            ticking = false;
            btn.classList.toggle("is-visible", window.scrollY > SHOW_AFTER);
        }

        window.addEventListener("scroll", function() {
            if (ticking) return;
            ticking = true;
            requestAnimationFrame(update);
        }, {
            passive: true
        });
        update();

        function finish() {
            if (!launching) return;
            launching = false;
            const hadFocus = document.activeElement === btn;
            btn.classList.remove("is-launching");
            btn.classList.add("is-landing");
            setTimeout(function() {
                btn.classList.remove("is-landing");
            }, 600);
            update();
            // pengguna keyboard: pindahkan fokus ke logo di navbar supaya tidak "hilang"
            if (hadFocus) {
                const first = document.querySelector("#navbar a");
                if (first) first.focus({
                    preventScroll: true
                });
            }
        }

        btn.addEventListener("click", function() {
            if (launching) return;
            // "reduce motion": langsung naik, tanpa animasi roket
            if (reduce.matches) {
                window.scrollTo({
                    top: 0,
                    behavior: "auto"
                });
                return;
            }
            launching = true;
            btn.classList.add("is-launching");
            setTimeout(function() {
                window.scrollTo({
                    top: 0,
                    behavior: "smooth"
                });
            }, 280);
            // cadangan kalau animationend tidak terpanggil
            setTimeout(finish, 1500);
        });

        ship.addEventListener("animationend", function(e) {
            if (e.animationName === "pb-launch") finish();
        });
    })();
</script>
