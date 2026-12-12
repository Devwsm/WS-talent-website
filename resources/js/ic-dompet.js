/**
 * Profil anggota: angka saldo dompet menghitung naik saat halaman dibuka, dan kartu dompet menggulir halus ke
 * Riwayat aktivitas (tanpa animasi ulang). Dimuat hanya bila halamannya punya [data-ic-hitung].
 * Dengan prefers-reduced-motion angka langsung tampil dan gulirnya instan.
 */
const kurangGerak = window.matchMedia(
    "(prefers-reduced-motion: reduce)",
).matches;

// ---------- Saldo menghitung naik ----------
function hitungNaik(el) {
    const target = Number(el.dataset.icHitung);
    if (kurangGerak || !Number.isFinite(target) || target <= 0) return;

    const format = new Intl.NumberFormat("id-ID");
    const durasi = Math.min(1400, 600 + Math.log10(target + 1) * 160);
    const mulai = performance.now();

    const langkah = (t) => {
        const p = Math.min(1, (t - mulai) / durasi);
        const halus = 1 - Math.pow(1 - p, 3);
        el.textContent = format.format(
            p < 1 ? Math.round(target * halus) : target,
        );
        if (p < 1) requestAnimationFrame(langkah);
    };
    requestAnimationFrame(langkah);
}

document.querySelectorAll("[data-ic-hitung]").forEach(hitungNaik);

// ---------- Kartu dompet: gulir halus ke Riwayat aktivitas ----------
document.addEventListener("click", (e) => {
    const tautan = e.target.closest('a[href="#riwayat"]');
    const tujuan = document.getElementById("riwayat");
    if (!tautan || !tujuan) return;

    e.preventDefault();
    tujuan.scrollIntoView({
        behavior: kurangGerak ? "auto" : "smooth",
        block: "start",
    });
    history.replaceState(null, "", "#riwayat");
});
