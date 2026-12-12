{{-- Tour v2: judul besar bergaris tepi di kiri, panel putih bergaya "neo" di kanan yang memuat widget Bandsintown.
    Warna widget (teks hitam di latar putih) sengaja dibiarkan sama supaya terbaca di dalam panel. --}}
<div class="pb-tour">
    <section class="pb-wrap pb-section grid gap-10 lg:grid-cols-[0.8fr_1.2fr] lg:gap-16" aria-labelledby="tour-heading">
        <div class="flex flex-col items-start gap-6 lg:sticky lg:top-28 lg:self-start">
            <p class="pb-eyebrow text-(--pb-accent)" data-motion="fade-right">Jadwal show</p>
            <h2 id="tour-heading" class="pb-display" style="font-size: clamp(4rem, 14vw, 9rem)" data-motion="clip-up">Tour
            </h2>
            <p class="max-w-sm text-base leading-relaxed text-black/70" data-motion="fade-up">
                Jadwal show terbaru Whisnu Santika. Tekan <strong>Notify me</strong> di tiap tanggal supaya
                kamu dapat kabar langsung dari Bandsintown.
            </p>
            <div data-motion="fade-up" data-motion-delay="0.1">
                <a href="https://www.bandsintown.com/a/6784724" target="_blank" rel="noopener noreferrer"
                    class="pb-btn pb-btn--ink">
                    Lihat semua jadwal <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>
        <div class="pb-tour-panel" data-motion="fade-left">
            <div class="pb-tour-bar">
                <span class="pb-live">Live dari Bandsintown</span>
                <span aria-hidden="true" class="hidden sm:inline">5 tanggal terdekat</span>
            </div>
            <div class="px-4 py-6 text-center md:px-8" style="min-height: 16rem">
                <a class="bit-widget-initializer" data-artist-name="id_6784724"
                    data-app-id="2380980eaea24e40832c0c2abc88643d" data-display-limit="5" data-display-logo="false"
                    data-font="Sora" data-text-color="#000000" data-background-color="#ffffff"
                    data-separator-color="#e5e5e5"></a>
            </div>
        </div>
    </section>
</div>

<script>
    (function() {
        const bagian = document.getElementById("tour");
        if (!bagian) return;

        // Tautan buatan widget yang tidak punya teks diberi nama supaya terbaca screen reader.
        function beriNama() {
            bagian.querySelectorAll("a.bit-details:not([aria-label])").forEach((a) => {
                if (!a.textContent.trim()) a.setAttribute("aria-label", "Detail acara");
            });
            bagian.querySelectorAll("a.bit-logo-link:not([aria-label])").forEach((a) => {
                if (!a.textContent.trim()) a.setAttribute("aria-label", "Bandsintown");
            });
        }

        // Bandsintown kadang mengirim dua listing untuk satu acara (ID berbeda, tanggal dan venue sama), jadi widgetnya
        // menampilkan baris kembar. Baris kedua dan seterusnya disembunyikan (bukan dihapus) supaya widget tidak terganggu.
        function sembunyikanKembar() {
            const sudahAda = new Set();
            bagian.querySelectorAll(".bit-event").forEach((baris) => {
                const ambil = (kelas) => (baris.querySelector(kelas)?.textContent ?? "").replace(/\s+/g,
                        " ").trim()
                    .toLowerCase();
                const kunci = ambil(".bit-date") + "|" + ambil(".bit-venue");
                if (kunci === "|") return;
                if (sudahAda.has(kunci)) {
                    baris.style.display = "none";
                    baris.setAttribute("aria-hidden", "true");
                } else {
                    sudahAda.add(kunci);
                }
            });
        }

        let sudahMuat = false;

        function muatWidget() {
            if (sudahMuat) return;
            sudahMuat = true;

            const pengamat = new MutationObserver(() => {
                beriNama();
                sembunyikanKembar();
            });
            pengamat.observe(bagian, {
                childList: true,
                subtree: true
            });
            setTimeout(() => pengamat.disconnect(), 20000);

            const skrip = document.createElement("script");
            skrip.charset = "utf-8";
            skrip.async = true;
            skrip.src = "https://widgetv3.bandsintown.com/main.min.js";
            document.body.appendChild(skrip);
        }

        if ("IntersectionObserver" in window) {
            const io = new IntersectionObserver((entri) => {
                if (entri.some((e) => e.isIntersecting)) {
                    io.disconnect();
                    muatWidget();
                }
            }, {
                rootMargin: "600px 0px"
            });
            io.observe(bagian);
        } else {
            window.addEventListener("load", muatWidget, {
                once: true
            });
        }
    })();
</script>
