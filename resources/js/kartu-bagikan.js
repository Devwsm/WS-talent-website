/*
 * Kartu member untuk dibagikan, landscape 1920x1080, warnanya mengikuti kartu di Profil.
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

const L = 1920;
const T = 1080;
const BIRU = "#032f55";
const REDUP = "#1d4668";
const EMAS = "#ffbf57";

export async function gambarKartu(kanvas, data) {
    const c = kanvas.getContext("2d");
    kanvas.width = L;
    kanvas.height = T;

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

    // Latar biru muda, kilau, alur piringan hitam, bingkai dalam.
    const latar = c.createLinearGradient(0, 0, L, T);
    latar.addColorStop(0, "#e3f4ff");
    latar.addColorStop(0.48, "#b5ddf5");
    latar.addColorStop(1, "#85c3ec");
    c.fillStyle = latar;
    c.fillRect(0, 0, L, T);
    for (const [x, y, r, warna] of [
        [0, T, 900, "rgba(255,255,255,.75)"],
        [L, 0, 800, "rgba(255,191,87,.3)"],
    ]) {
        const kilau = c.createRadialGradient(x, y, 0, x, y, r);
        kilau.addColorStop(0, warna);
        kilau.addColorStop(1, "rgba(255,255,255,0)");
        c.fillStyle = kilau;
        c.fillRect(0, 0, L, T);
    }
    c.lineWidth = 3;
    for (let r = 40; r < 640; r += 34) {
        c.strokeStyle = `rgba(255,255,255,${0.85 * (1 - r / 640)})`;
        c.beginPath();
        c.arc(L - 180, 130, r, 0, Math.PI * 2);
        c.stroke();
    }
    c.strokeStyle = "rgba(255,255,255,.9)";
    kotakBulat(c, 34, 34, L - 68, T - 68, 48);
    c.stroke();

    // Logo dan label.
    if (logo) {
        const lebar = 390;
        c.drawImage(
            warnai(logo, "#05467c"),
            100,
            96,
            lebar,
            (logo.height / logo.width) * lebar,
        );
    }
    c.fillStyle = "#0b3a63";
    c.font = `800 28px ${FONT}`;
    c.textAlign = "right";
    c.fillText("KARTU KEANGGOTAAN DIGITAL", L - 100, 150);
    c.textAlign = "left";

    // Foto, nama, ID.
    const cx = 250;
    const cy = 455;
    c.save();
    c.beginPath();
    c.arc(cx, cy, 140, 0, Math.PI * 2);
    c.fillStyle = "#cfeaf7";
    c.fill();
    c.clip();
    if (foto) {
        const s = Math.max(280 / foto.width, 280 / foto.height);
        c.drawImage(
            foto,
            cx - (foto.width * s) / 2,
            cy - (foto.height * s) / 2,
            foto.width * s,
            foto.height * s,
        );
    } else {
        c.font = `700 150px ${FONT}`;
        c.textAlign = "center";
        c.textBaseline = "middle";
        c.fillStyle = BIRU;
        c.fillText(data.emoji || "😎", cx, cy + 8);
    }
    c.restore();
    c.textAlign = "left";
    c.textBaseline = "alphabetic";
    for (const [r, warna, tebal] of [
        [145, "#fff", 10],
        [155, EMAS, 10],
    ]) {
        c.strokeStyle = warna;
        c.lineWidth = tebal;
        c.beginPath();
        c.arc(cx, cy, r, 0, Math.PI * 2);
        c.stroke();
    }

    const x = 460;
    c.fillStyle = BIRU;
    pasKan(c, data.nama, "800", 104, L - x - 100, 56);
    c.fillText(potong(c, data.nama, L - x - 100), x, 440);
    c.fillStyle = "#05467c";
    c.font = `800 52px ${FONT}`;
    c.fillText(data.kode, x, 525);
    const lebarKode = c.measureText(data.kode).width;
    c.fillStyle = REDUP;
    c.font = `500 34px ${FONT}`;
    const info = [`Anggota sejak ${data.sejak}`, data.kota]
        .filter(Boolean)
        .join("  ·  ");
    c.fillText(
        potong(c, info, L - x - lebarKode - 150),
        x + lebarKode + 40,
        522,
    );

    // Angka keanggotaan.
    const atas = 680;
    const lebarKolom = (L - 200) / Math.max(1, data.statistik.length);
    c.strokeStyle = "rgba(3,47,85,.2)";
    c.lineWidth = 2;
    for (const y of [atas, atas + 190]) {
        c.beginPath();
        c.moveTo(100, y);
        c.lineTo(L - 100, y);
        c.stroke();
    }
    c.textAlign = "center";
    data.statistik.forEach(([label, angka], i) => {
        const tengah = 100 + lebarKolom * (i + 0.5);
        if (i > 0) {
            c.beginPath();
            c.moveTo(100 + lebarKolom * i, atas);
            c.lineTo(100 + lebarKolom * i, atas + 190);
            c.stroke();
        }
        c.fillStyle = BIRU;
        c.font = `800 82px ${FONT}`;
        c.fillText(angka, tengah, atas + 102);
        c.fillStyle = REDUP;
        c.font = `700 32px ${FONT}`;
        c.fillText(label, tengah, atas + 156);
    });

    c.fillStyle = "#05467c";
    c.font = `800 34px ${FONT}`;
    c.fillText(data.tautanPendek, L / 2, 965);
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
    const kanvas = modal.querySelector("[data-kb-kanvas]");
    const tombolBagikan = modal.querySelector("[data-kb-aksi-bagikan]");
    const tombolUnduh = modal.querySelector("[data-kb-aksi-unduh]");
    const status = modal.querySelector("[data-kb-status]");
    const namaBerkas = `kartu-member-${data.kode.toLowerCase()}.png`;
    let berjalan = false;

    const jadikanBlob = () =>
        new Promise((selesai, gagal) => {
            kanvas.toBlob(
                (b) => (b ? selesai(b) : gagal(new Error("kosong"))),
                "image/png",
            );
        });

    // Digambar ulang tiap dibuka supaya foto atau nama yang baru diganti ikut terpakai.
    modal.addEventListener("ic:modal-buka", async () => {
        if (berjalan) return;
        berjalan = true;
        tombolBagikan.disabled = tombolUnduh.disabled = true;
        status.textContent = "Lagi bikin kartunya…";
        try {
            await gambarKartu(kanvas, data);
            status.textContent = "";
            tombolBagikan.disabled = tombolUnduh.disabled = false;
        } catch {
            status.textContent =
                "Kartunya gagal dibuat. Coba muat ulang halaman.";
        }
        berjalan = false;
    });

    tombolUnduh.addEventListener("click", async () => {
        try {
            unduh(await jadikanBlob(), namaBerkas);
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
        const berkas = new File([blob], namaBerkas, { type: "image/png" });
        const isi = {
            text: "Gue anggota WS Inner Circle. Gabung bareng, yuk!",
            url: data.tautan,
        };
        try {
            if (navigator.canShare?.({ files: [berkas] })) {
                await navigator.share({ ...isi, files: [berkas] });
            } else if (navigator.share) {
                await navigator.share(isi);
            } else {
                unduh(blob, namaBerkas);
                status.textContent = "Gambar tersimpan di perangkatmu.";
            }
        } catch (e) {
            if (e?.name !== "AbortError") unduh(blob, namaBerkas);
        }
    });
}

pasang();
