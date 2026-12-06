/**
 * Panduan halaman CMS (tombol ? di pojok kanan bawah). Isi panduan dirender server (components/dashboard/panduan),
 * file ini hanya membuka dan menutup <dialog>-nya. Dipasang sekali di document (delegasi), seperti kunci-popup.js.
 *
 * Ditutup lewat tombol X, tombol Esc (bawaan <dialog>), atau menyentuh area gelap di luar kotak.
 */
const dialogPanduan = () => document.getElementById("dialogPanduan");

document.addEventListener("click", (e) => {
    const buka = e.target.closest("[data-panduan-buka]");

    if (buka) {
        const dialog = dialogPanduan();

        if (dialog && !dialog.open) {
            dialog.showModal();
            // Selalu mulai dari atas, walau panduan sebelumnya digulir sampai bawah.
            dialog.querySelector("[data-panduan-isi]")?.scrollTo(0, 0);
            buka.setAttribute("aria-expanded", "true");
        }

        return;
    }

    const dialog = e.target.closest("#dialogPanduan");

    if (!dialog) return;

    if (
        e.target.closest("[data-panduan-tutup]") ||
        e.target.hasAttribute("data-panduan-latar")
    ) {
        dialog.close();
    }
});

// Peristiwa "close" tidak menggelembung, jadi didengar di fase tangkap. Cukup untuk semua cara menutup (X, Esc, latar).
document.addEventListener(
    "close",
    (e) => {
        if (e.target.id !== "dialogPanduan") return;

        document
            .querySelector("[data-panduan-buka]")
            ?.setAttribute("aria-expanded", "false");
    },
    true,
);
