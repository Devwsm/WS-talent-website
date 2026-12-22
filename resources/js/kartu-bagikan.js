/*
 * Kartu member untuk dibagikan: Story (1080x1920) atau Lanskap (1920x1080).
 * Digambar di browser (kanvas) dari data tombol [data-kb-bagikan]; server tidak membuat atau menyimpan gambar.
 * Sengaja tanpa email, nomor WhatsApp, dan kegiatan: gambar ini akan dilihat orang lain.
 */
import {
    FONT,
    kotakBulat,
    muatGambar,
    pasKan,
    potong,
    warnai,
} from "./kanvas-bantu.js";

const EMAS = "#ffbf57";
const MUDA = "#d3ecff";
const AKSEN_BAWAAN = "#1b68a0";

/** Mencampur dua warna hex, sama seperti color-mix() di CSS kartu. */
function campur(a, b, porsi) {
    const angka = (h, i) => parseInt(h.slice(1 + i * 2, 3 + i * 2), 16);
    return `#${[0, 1, 2]
        .map((i) =>
            Math.round(angka(a, i) * porsi + angka(b, i) * (1 - porsi))
                .toString(16)
                .padStart(2, "0"),
        )
        .join("")}`;
}

/** Tiga tingkat biru dari warna aksen tema, jadi gambar ikut berganti bila aksen diubah di CMS. */
function palet(aksen) {
    const a = /^#[0-9a-f]{6}$/i.test(aksen || "") ? aksen : AKSEN_BAWAAN;
    return {
        a,
        gelap: campur(a, "#02182e", 0.4),
        tengah: campur(a, "#032f55", 0.7),
    };
}

function gradasi(c, x0, y0, x1, y1, warna) {
    const g = c.createLinearGradient(x0, y0, x1, y1);
    warna.forEach((w, i) => g.addColorStop(i / (warna.length - 1), w));
    return g;
}

function kilau(c, x, y, r, warna, l, t) {
    const g = c.createRadialGradient(x, y, 0, x, y, r);
    g.addColorStop(0, `rgba(${warna},.8)`);
    g.addColorStop(1, `rgba(${warna},0)`);
    c.fillStyle = g;
    c.fillRect(0, 0, l, t);
}

function tulis(c, teks, x, y, gaya, warna, lebarMaks) {
    pasKan(c, teks, gaya.tebal, gaya.ukuran, lebarMaks, 22);
    c.fillStyle = warna;
    c.fillText(potong(c, teks, lebarMaks), x, y);
}

/** Latar malam dengan cahaya panggung dan alur piringan hitam. */
function latar(c, l, t, p) {
    c.fillStyle = gradasi(c, 0, 0, l, t, [p.gelap, p.tengah, p.a]);
    c.fillRect(0, 0, l, t);
    kilau(c, l, 0, l * 0.75, "255,191,87", l, t);
    kilau(c, 0, t, l * 0.75, "126,211,255", l, t);
    c.lineWidth = 2;
    for (let r = 60; r < 900; r += 36) {
        c.strokeStyle = `rgba(255,255,255,${0.2 * (1 - r / 900)})`;
        c.beginPath();
        c.arc(l - 60, 80, r, 0, Math.PI * 2);
        c.stroke();
    }
}

/** Tiket member: bingkai holografik, foto, nama, lencana, nomor, gelombang suara, angka. */
function tiket(c, data, foto, x, y, l, t, p) {
    c.save();
    c.shadowColor = "rgba(126,211,255,.6)";
    c.shadowBlur = 70;
    c.fillStyle = gradasi(c, x, y, x + l, y + t, [
        "#bfe8ff",
        p.a,
        "#ffe0a3",
        EMAS,
    ]);
    kotakBulat(c, x, y, l, t, 56);
    c.fill();
    c.restore();
    c.save();
    kotakBulat(c, x + 6, y + 6, l - 12, t - 12, 50);
    c.clip();
    c.fillStyle = gradasi(c, x, y, x + l, y + t, [p.gelap, p.tengah, p.a]);
    c.fillRect(x, y, l, t);
    const sinar = c.createLinearGradient(x, y, x + l, y + t);
    sinar.addColorStop(0.3, "rgba(255,255,255,0)");
    sinar.addColorStop(0.45, "rgba(255,255,255,.14)");
    sinar.addColorStop(0.6, "rgba(255,255,255,0)");
    c.fillStyle = sinar;
    c.fillRect(x, y, l, t);
    c.restore();

    const tengah = x + l / 2;
    const dalam = l - 120;
    const adaAngka = data.statistik.length > 0;
    const tinggi = t > 1000;
    const r = tinggi ? 150 : 108;
    let atas = y + (adaAngka ? (tinggi ? 56 : 36) : 100);

    // Foto dengan cincin warna.
    const cy = atas + r;
    c.fillStyle = gradasi(c, tengah - r, cy - r, tengah + r, cy + r, [
        EMAS,
        "#ffffff",
        "#7ed3ff",
    ]);
    c.beginPath();
    c.arc(tengah, cy, r, 0, Math.PI * 2);
    c.fill();
    c.save();
    c.beginPath();
    c.arc(tengah, cy, r - 12, 0, Math.PI * 2);
    c.fillStyle = "#cfeaf7";
    c.fill();
    c.clip();
    if (foto) {
        const d = (r - 12) * 2;
        const s = Math.max(d / foto.width, d / foto.height);
        c.drawImage(
            foto,
            tengah - (foto.width * s) / 2,
            cy - (foto.height * s) / 2,
            foto.width * s,
            foto.height * s,
        );
    } else {
        c.textBaseline = "middle";
        c.font = `700 ${r}px ${FONT}`;
        c.fillStyle = "#032f55";
        c.fillText(data.emoji || "😎", tengah, cy + 8);
        c.textBaseline = "alphabetic";
    }
    c.restore();

    atas = cy + r + (tinggi ? 90 : 84);
    tulis(
        c,
        data.nama,
        tengah,
        atas,
        { tebal: "800", ukuran: 84 },
        "#fff",
        dalam,
    );

    // Lencana urutan daftar.
    const lencana = `★  ${data.lencana.toUpperCase()}`;
    c.font = `800 30px ${FONT}`;
    const lp = c.measureText(lencana).width + 60;
    c.fillStyle = gradasi(c, tengah - lp / 2, 0, tengah + lp / 2, 0, [
        "#ffe0a3",
        EMAS,
    ]);
    kotakBulat(c, tengah - lp / 2, atas + 30, lp, 62, 31);
    c.fill();
    c.fillStyle = "#3b2200";
    c.fillText(lencana, tengah, atas + 72);

    atas += tinggi ? 220 : 200;
    c.font = `800 118px ${FONT}`;
    const lk = Math.min(dalam, c.measureText(data.kode).width);
    tulis(
        c,
        data.kode,
        tengah,
        atas,
        { tebal: "800", ukuran: 118 },
        gradasi(c, tengah - lk / 2, 0, tengah + lk / 2, 0, [
            "#fff",
            "#ffe0a3",
            EMAS,
            "#bfe8ff",
        ]),
        dalam,
    );
    const info = [`Anggota sejak ${data.sejak}`, data.kota]
        .filter(Boolean)
        .join(" · ");
    tulis(
        c,
        info,
        tengah,
        atas + 54,
        { tebal: "500", ukuran: 32 },
        MUDA,
        dalam,
    );

    // Gelombang suara khas anggota.
    const langkah = Math.min(18, dalam / data.gelombang.length);
    const awal = tengah - (langkah * data.gelombang.length) / 2;
    c.fillStyle = "rgba(255,255,255,.5)";
    data.gelombang.forEach((h, i) => {
        kotakBulat(
            c,
            awal + i * langkah,
            atas + 122 - h,
            langkah / 2,
            h * 2,
            langkah / 4,
        );
        c.fill();
    });

    if (!adaAngka) return;
    const lebarKotak = (dalam - 40) / 3;
    const total = data.statistik.length * (lebarKotak + 20) - 20;
    const dasar = y + t - 190;
    data.statistik.forEach(([label, angka], i) => {
        const kx = tengah - total / 2 + i * (lebarKotak + 20);
        c.fillStyle = "rgba(2,24,46,.45)";
        kotakBulat(c, kx, dasar, lebarKotak, 140, 28);
        c.fill();
        tulis(
            c,
            angka,
            kx + lebarKotak / 2,
            dasar + 68,
            { tebal: "800", ukuran: 58 },
            "#fff",
            lebarKotak - 20,
        );
        tulis(
            c,
            label,
            kx + lebarKotak / 2,
            dasar + 112,
            { tebal: "700", ukuran: 24 },
            MUDA,
            lebarKotak - 20,
        );
    });
}

/** QR ke halaman pendaftaran, digambar kotak demi kotak supaya tetap tajam. */
function qr(c, baris, x, y, sisi) {
    c.fillStyle = "#fff";
    kotakBulat(c, x, y, sisi, sisi, 30);
    c.fill();
    const modul = Math.floor((sisi - 40) / baris.length);
    const geser = Math.round((sisi - modul * baris.length) / 2);
    c.fillStyle = "#032f55";
    baris.forEach((teks, j) => {
        for (let i = 0; i < teks.length; i++) {
            if (teks[i] === "1")
                c.fillRect(
                    x + geser + i * modul,
                    y + geser + j * modul,
                    modul,
                    modul,
                );
        }
    });
}

export async function gambarKartu(kanvas, data, format = "story") {
    const story = format === "story";
    const L = story ? 1080 : 1920;
    const T = story ? 1920 : 1080;

    try {
        await Promise.all(
            [500, 700, 800].map((tebal) =>
                document.fonts.load(`${tebal} 60px ${FONT}`),
            ),
        );
    } catch {
        /* lanjut dengan huruf cadangan */
    }
    const sama = (u) =>
        u && new URL(u, location.href).origin === location.origin;
    const [logo, foto] = await Promise.all([
        data.logo ? muatGambar(data.logo) : Promise.resolve(null),
        sama(data.avatar) ? muatGambar(data.avatar) : Promise.resolve(null),
    ]);

    kanvas.width = L;
    kanvas.height = T;
    const c = kanvas.getContext("2d");
    c.textAlign = "center";
    const p = palet(data.aksen);
    latar(c, L, T, p);

    const taruhLogo = (cx, y, lebar) => {
        if (!logo) return;
        c.drawImage(
            warnai(logo, "#fff"),
            cx - lebar / 2,
            y,
            lebar,
            (logo.height / logo.width) * lebar,
        );
    };
    const emas = (y, x, lebar) =>
        gradasi(c, x - lebar / 2, y, x + lebar / 2, y, ["#ffe0a3", EMAS]);

    if (story) {
        taruhLogo(L / 2, 96, 360);
        tulis(
            c,
            "Aku udah masuk circle!",
            L / 2,
            325,
            { tebal: "800", ukuran: 86 },
            "#fff",
            L - 120,
        );
        tiket(c, data, foto, 70, 380, L - 140, 1100, p);
        qr(c, data.qr, 90, 1540, 270);
        c.textAlign = "left";
        tulis(
            c,
            "Kamu kapan nyusul?",
            410,
            1620,
            { tebal: "800", ukuran: 80 },
            emas(0, 700, 560),
            590,
        );
        tulis(
            c,
            "Scan aja, ambil nomormu ✌️",
            410,
            1690,
            { tebal: "700", ukuran: 36 },
            "#fff",
            590,
        );
        tulis(
            c,
            data.tautanPendek,
            410,
            1752,
            { tebal: "500", ukuran: 28 },
            MUDA,
            590,
        );
    } else {
        tiket(c, data, foto, 70, 60, 1100, 960, p);
        const x = 1545;
        taruhLogo(x, 90, 380);
        tulis(
            c,
            "Aku udah masuk circle!",
            x,
            390,
            { tebal: "800", ukuran: 68 },
            "#fff",
            620,
        );
        tulis(
            c,
            "Kamu kapan nyusul?",
            x,
            500,
            { tebal: "800", ukuran: 96 },
            emas(500, x, 520),
            620,
        );
        qr(c, data.qr, x - 170, 570, 340);
        tulis(
            c,
            "Scan aja, ambil nomormu ✌️",
            x,
            970,
            { tebal: "700", ukuran: 34 },
            "#fff",
            620,
        );
        tulis(
            c,
            data.tautanPendek,
            x,
            1018,
            { tebal: "500", ukuran: 26 },
            MUDA,
            620,
        );
    }
    c.textAlign = "left";
}

function unduh(blob, nama) {
    const a = document.createElement("a");
    a.href = URL.createObjectURL(blob);
    a.download = nama;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(a.href), 4000);
}

function pasang() {
    const tombol = document.querySelector("[data-kb-bagikan]");
    const modal = document.getElementById("modal-bagikan-kartu");
    if (!tombol || !modal) return;

    const data = JSON.parse(tombol.dataset.kbBagikan);
    data.tautanPendek = data.tautan.replace(/^https?:\/\//, "");
    data.aksen = getComputedStyle(tombol).getPropertyValue("--ic-aksen").trim();
    const kanvas = modal.querySelector("[data-kb-kanvas]");
    const tombolBagikan = modal.querySelector("[data-kb-aksi-bagikan]");
    const tombolUnduh = modal.querySelector("[data-kb-aksi-unduh]");
    const tombolFormat = modal.querySelectorAll("[data-kb-format]");
    const status = modal.querySelector("[data-kb-status]");
    let format = "story";
    let urutan = 0;

    const namaBerkas = () =>
        `kartu-member-${data.kode.toLowerCase()}-${format}.png`;
    const jadikanBlob = () =>
        new Promise((selesai, gagal) => {
            kanvas.toBlob(
                (b) => (b ? selesai(b) : gagal(new Error("kosong"))),
                "image/png",
            );
        });

    // Digambar ulang tiap dibuka atau ganti bentuk. Gambar di kanvas cadangan dulu, supaya permintaan lama
    // yang selesai belakangan tidak menimpa pilihan terbaru.
    async function gambar() {
        const ini = ++urutan;
        tombolBagikan.disabled = tombolUnduh.disabled = true;
        status.textContent = "Lagi bikin kartunya…";
        kanvas.classList.toggle(
            "ic-bagikan__kanvas--lebar",
            format === "lebar",
        );
        try {
            const cadangan = document.createElement("canvas");
            await gambarKartu(cadangan, data, format);
            if (ini !== urutan) return;
            kanvas.width = cadangan.width;
            kanvas.height = cadangan.height;
            kanvas.getContext("2d").drawImage(cadangan, 0, 0);
            status.textContent = "";
            tombolBagikan.disabled = tombolUnduh.disabled = false;
        } catch {
            if (ini === urutan)
                status.textContent =
                    "Kartunya gagal dibuat. Coba muat ulang halaman.";
        }
    }

    modal.addEventListener("ic:modal-buka", gambar);
    tombolFormat.forEach((t) =>
        t.addEventListener("click", () => {
            format = t.dataset.kbFormat;
            tombolFormat.forEach((x) =>
                x.setAttribute("aria-pressed", String(x === t)),
            );
            gambar();
        }),
    );

    tombolUnduh.addEventListener("click", async () => {
        try {
            unduh(await jadikanBlob(), namaBerkas());
        } catch {
            status.textContent = "Gambar belum bisa disimpan di perangkat ini.";
        }
    });

    tombolBagikan.addEventListener("click", async () => {
        let blob;
        try {
            blob = await jadikanBlob();
        } catch {
            status.textContent =
                "Gambar belum bisa dibagikan di perangkat ini.";
            return;
        }
        const berkas = new File([blob], namaBerkas(), { type: "image/png" });
        const isi = {
            text: `Aku udah resmi masuk WS Inner Circle (${data.kode}) 🎉 Yuk nyusul, biar kita se-circle! Daftar di sini:`,
            url: data.tautan,
        };
        try {
            if (navigator.canShare?.({ files: [berkas] })) {
                await navigator.share({ ...isi, files: [berkas] });
            } else if (navigator.share) {
                await navigator.share(isi);
            } else {
                unduh(blob, namaBerkas());
                status.textContent = "Gambar tersimpan di perangkatmu.";
            }
        } catch (e) {
            if (e?.name !== "AbortError") unduh(blob, namaBerkas());
        }
    });
}

pasang();
