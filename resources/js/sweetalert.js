import Swal from "sweetalert2";
import "sweetalert2/dist/sweetalert2.min.css";

// CMS Inner Circle memakai tema biru terang (class cms-ic di <body>); CMS Artis memakai tema gelap emas.
const temaIc = document.body.classList.contains("cms-ic");
const latarPopup = temaIc ? "#ffffff" : "#151515";
const warnaTeks = temaIc ? "#0b4778" : "#f5f5f5";

// Kelas popup dipakai bersama; tombol aksi berbahaya (hapus, undi, keluar) merah supaya tidak tertukar dengan Batal.
// Tombol: tinggi minimal 44 px supaya mudah ditekan di HP.
const kelasPopup = {
    popup: "rounded-3xl border border-white/10 max-w-[92vw]",
    title: "text-white",
    htmlContainer: "text-white/80",

    confirmButton:
        "min-h-11 px-5 py-2 rounded-lg bg-(--cms-aksen) hover:bg-(--cms-aksen)/80 text-(--cms-aksen-teks) font-semibold transition",

    cancelButton:
        "min-h-11 px-5 py-2 rounded-lg bg-white/5 hover:bg-white/10 text-white/85 font-semibold transition ml-2",
};
const kelasBahaya = {
    ...kelasPopup,
    confirmButton:
        "min-h-11 px-5 py-2 rounded-lg bg-red-700 hover:bg-red-600 text-[#ffffff] font-semibold transition",
};

const swal = Swal.mixin({
    background: latarPopup,
    color: warnaTeks,
    buttonsStyling: false,

    // Penguncian scroll halaman (dan penjagaan lebar scrollbar) ditangani CSS di app.css; padding-right bawaan
    // SweetAlert dimatikan supaya tidak dobel dan konten tidak bergeser.
    scrollbarPadding: false,

    customClass: kelasPopup,
});

/**
 * Popup yang dipanggil dari dalam <dialog> modal (mis. popup Atur acara) harus ikut berada di dalam dialog itu:
 * dialog modal tampil di "top layer" browser, di atas apa pun yang ada di <body>, sehingga popup di <body> akan
 * tertutup dan tidak bisa ditekan. Di luar dialog tidak ada yang berubah.
 */
function dialogTerbuka() {
    const daftar = document.querySelectorAll("dialog[open]");

    return daftar.length ? daftar[daftar.length - 1] : null;
}
const tampilkanAsli = swal.fire.bind(swal);
swal.fire = (...args) => {
    const opsi = args[0];
    const dialog = dialogTerbuka();
    if (
        dialog &&
        opsi &&
        typeof opsi === "object" &&
        !opsi.toast &&
        !opsi.target
    ) {
        return tampilkanAsli({ ...opsi, target: dialog });
    }

    return tampilkanAsli(...args);
};

const Toast = Swal.mixin({
    toast: true,
    position: "top-end",
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,

    background: latarPopup,
    color: warnaTeks,

    customClass: {
        popup: "rounded-2xl border border-white/10",
    },
});

// Make SweetAlert available globally.
window.Swal = swal;
window.Toast = Toast;

/**
 * Escape HTML before inserting validation messages.
 */
function escapeHtml(value) {
    const div = document.createElement("div");

    div.textContent = value ?? "";

    return div.innerHTML;
}

/**
 * Isi popup konfirmasi yang membawa daftar rincian (data-confirm-daftar = JSON):
 * [{ judul: "Jum, 30 Okt 2026", baris: [["Dihapus", "Nama acara"], ...] }, ...].
 * Semua teks di-escape; daftar panjang bisa digulir di dalam popup. Tanpa atribut itu, popup memakai teks biasa.
 */
function isiKonfirmasi(form) {
    const pesan =
        form.dataset.confirmMessage ||
        "Data yang dihapus tidak dapat dikembalikan.";
    let daftar = [];

    try {
        daftar = JSON.parse(form.dataset.confirmDaftar || "[]");
    } catch {
        daftar = [];
    }

    if (!Array.isArray(daftar) || daftar.length === 0) {
        return { text: pesan };
    }

    const butir = daftar
        .map((item) => {
            const baris = (Array.isArray(item.baris) ? item.baris : [])
                .map(
                    ([label, nilai]) =>
                        `<p style="margin:2px 0"><b>${escapeHtml(label)}:</b> ${escapeHtml(nilai)}</p>`,
                )
                .join("");

            return `<li style="padding:10px 12px;border:1px solid color-mix(in srgb, currentColor 18%, transparent);border-radius:12px"><p style="margin:0 0 4px;font-weight:700">${escapeHtml(item.judul)}</p>${baris}</li>`;
        })
        .join("");

    return {
        html: `<p>${escapeHtml(pesan)}</p><ul style="list-style:none;margin:14px 0 0;padding:0;display:grid;gap:8px;max-height:45vh;overflow-y:auto;text-align:left;font-size:0.875rem">${butir}</ul>`,
    };
}

/**
 * Show delete confirmation dialog.
 */
window.confirmDelete = async function (form) {
    // `form` boleh juga tombol kirim yang membawa atribut data-confirm-* (lihat initDeleteConfirmation).
    const result = await swal.fire({
        // Judul dan tombol bisa diganti per form (data-confirm-title / -button / -loading) untuk aksi yang bukan hapus.
        title: form.dataset.confirmTitle || "Hapus data?",

        // Teks biasa, atau daftar rincian bila form membawa data-confirm-daftar.
        ...isiKonfirmasi(form),

        icon: form.dataset.confirmIcon || "warning",

        showCancelButton: true,

        confirmButtonText: form.dataset.confirmButton || "Ya, hapus",
        cancelButtonText: form.dataset.confirmBatal || "Batal",

        // data-confirm-tone="bahaya" = tombol konfirmasi merah (hapus, undi, keluar, tarik poin).
        customClass:
            form.dataset.confirmTone === "bahaya" ? kelasBahaya : kelasPopup,

        reverseButtons: true,
        // Fokus awal di Batal, jadi Enter yang tidak sengaja tidak menjalankan aksinya.
        focusCancel: true,
    });

    if (!result.isConfirmed) {
        return false;
    }

    // Popup "memuat" TIDAK boleh di-await: promise-nya baru selesai saat popup ditutup, padahal tidak ada yang menutupnya
    // (halaman berpindah setelah form terkirim), sehingga kode berhenti di sini dan layar macet di "Menghapus...".
    // Popup ini juga baru ditampilkan bila server butuh lebih dari 0,7 detik: aksi yang cepat langsung berpindah
    // halaman tanpa kedipan popup, sedangkan aksi yang lambat tetap memberi tanda bahwa prosesnya berjalan.
    const timerMemuat = setTimeout(() => {
        void swal.fire({
            title: form.dataset.confirmLoading || "Menghapus...",

            text: "Mohon tunggu.",

            allowOutsideClick: false,
            allowEscapeKey: false,

            showConfirmButton: false,

            didOpen: () => {
                Swal.showLoading();
            },
        });
    }, 700);
    window.addEventListener("pagehide", () => clearTimeout(timerMemuat), {
        once: true,
    });

    return true;
};

/**
 * Show Laravel flash messages.
 */
function showFlashMessages() {
    // Success
    if (window.__swalSuccess) {
        Toast.fire({
            icon: "success",
            title: window.__swalSuccess,
        });
    }

    // Validation errors
    if (Array.isArray(window.__swalErrors) && window.__swalErrors.length) {
        swal.fire({
            icon: "error",

            title: "Data belum valid",

            html: `
                <ul class="text-left list-disc pl-5 space-y-1">
                    ${window.__swalErrors
                        .map((error) => `<li>${escapeHtml(error)}</li>`)
                        .join("")}
                </ul>
            `,
        });
    }

    // General error
    if (window.__swalError) {
        swal.fire({
            icon: "error",

            title: "Terjadi kesalahan",

            text: window.__swalError,
        });
    }

    // Warning
    if (window.__swalWarning) {
        swal.fire({
            icon: "warning",

            title: "Perhatian",

            text: window.__swalWarning,
        });
    }

    // Info
    if (window.__swalInfo) {
        Toast.fire({
            icon: "info",

            title: window.__swalInfo,
        });
    }
}

/**
 * Konfirmasi untuk semua form bertanda data-swal-confirm. Memakai delegasi event di document, jadi form yang baru
 * muncul belakangan (mis. isi popup yang dimuat lewat fetch) ikut terlindungi tanpa perlu dipasang ulang.
 *
 * Atribut (di <form>, atau di tombol kirimnya bila satu form punya beberapa aksi): data-swal-confirm,
 * data-confirm-title, data-confirm-message, data-confirm-button, data-confirm-loading, data-confirm-icon
 * (warning|question|info), data-confirm-tone (bahaya = tombol merah), data-confirm-batal, data-confirm-daftar
 * (JSON rincian yang ditampilkan di bawah pesan, lihat isiKonfirmasi).
 */
function initDeleteConfirmation() {
    document.addEventListener("submit", async (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        // Teks konfirmasi boleh ada di form, atau di tombol kirimnya (form dengan beberapa tombol beraksi beda,
        // mis. "Tarik poin" di sebelah "Tandai aman"); yang di tombol menang.
        const pengirimKonfirmasi =
            event.submitter instanceof HTMLElement &&
            event.submitter.hasAttribute("data-swal-confirm")
                ? event.submitter
                : null;
        const sumberKonfirmasi =
            pengirimKonfirmasi ??
            (form.hasAttribute("data-swal-confirm") ? form : null);

        if (!sumberKonfirmasi) {
            return;
        }

        // Kiriman kedua setelah dikonfirmasi lolos begitu saja.
        if (form.dataset.swalConfirmed === "true") {
            return;
        }

        event.preventDefault();

        // Sedang menunggu jawaban popup: tekan ganda diabaikan.
        if (form.dataset.swalMenunggu === "true") {
            return;
        }
        form.dataset.swalMenunggu = "true";

        let confirmed = false;
        try {
            confirmed = await window.confirmDelete(sumberKonfirmasi);
        } finally {
            delete form.dataset.swalMenunggu;
        }

        if (!confirmed) {
            return;
        }

        form.dataset.swalConfirmed = "true";

        // requestSubmit() menjaga tombol yang menekan (name/value) ikut terkirim; cadangan: submit().
        const pengirim =
            event.submitter instanceof HTMLElement
                ? event.submitter
                : undefined;
        try {
            form.requestSubmit(pengirim);
        } catch {
            form.submit();
        }
    });
}

/**
 * Initialize all SweetAlert features.
 */
function initSweetAlert() {
    showFlashMessages();
    initDeleteConfirmation();
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initSweetAlert, {
        once: true,
    });
} else {
    initSweetAlert();
}
