/*
 * Kartu "pamer" acara untuk dibagikan ke story (portrait 1080x1920, rasio 9:16), mengikuti kartu skor game.
 *
 * Kartu digambar di browser (kanvas) dari data tombol [data-ab-bagikan], jadi server tidak membuat atau menyimpan
 * gambar apa pun. Poster dan foto profil hanya dipakai bila satu domain dengan situs, supaya kanvas tidak "tercemar"
 * dan tetap bisa diekspor jadi PNG.
 *
 * Isi kartu menyesuaikan acara dan anggotanya:
 *  - acara tanpa GL            : ajakan ikut datang
 *  - acara dengan GL gratis    : penanda Undian atau Rebutan, dan teks ajakan + pamer
 *  - anggota yang belum antri  : ajak antri GL (atau tetap ajak datang bila antrean sudah tutup)
 *  - anggota yang sudah antri  : pamer sudah masuk antrean / sudah pegang slot
 *  - anggota yang menang       : pamer dapat GL gratis
 *  - anggota yang belum terpilih: tetap semangat, ajak yang lain mencoba
 * Tiap keadaan punya beberapa varian teks; tombol "Ganti teksnya" berpindah ke varian berikutnya.
 *
 * Area aman story: semua teks dan isi penting ditaruh di antara y = 170 dan y = 1730 (±9% dari tepi atas dan bawah);
 * sisanya diisi gambar latar supaya kartu tidak terlihat kosong.
 */
import {
    FONT,
    bungkus,
    kotakBulat,
    lipat,
    muatGambar,
    pasKan,
    potong,
    warnai,
} from "./kanvas-bantu.js";

const L = 1080;
const T = 1920;
const KUNING = "#ffdb75";

// Warna latar dan stiker menurut jenis acara: biru kehijauan (tanpa GL), biru (undian), ungu (rebutan, sama dengan penanda di daftar acara).
const TEMA = {
    tanpa_gl: {
        atas: "#11566b",
        bawah: "#0b303d",
        cahaya: "#8fe0f5",
        stiker: "✦ ACARA",
    },
    undian: {
        atas: "#1d5fae",
        bawah: "#0a2a52",
        cahaya: "#9fd0ff",
        stiker: "🎟 GL GRATIS · UNDIAN",
    },
    rebutan: {
        atas: "#6d28d9",
        bawah: "#2a0f5e",
        cahaya: "#d7c2ff",
        stiker: "⚡ GL GRATIS · REBUTAN",
    },
};

// Kapsul kecil di atas poster: keadaan anggota di acara ini.
const LABEL = {
    tanpa_gl: "GUE BAKAL DATENG KE",
    belum: "ADA GL GRATIS, GAS ANTRI!",
    tutup: "GL UDAH TUTUP, TETEP GAS",
    antri: { undian: "GUE UDAH MASUK UNDIAN", rebutan: "SLOT GL GUE AMAN" },
    menang: "GUE DAPET GL GRATIS!",
    kalah: "BELUM REZEKI, TETEP GAS",
};

/*
 * Teks kartu: [judul besar, kalimat kecil di bawahnya, teks pengantar saat dibagikan].
 * Pakai {venue} {kota} {hari} {tgl}. Bahasa santai, gaya "gue-lu" seperti kartu skor game.
 * Untuk status yang bunyinya beda antara Undian dan Rebutan, isinya dipisah { undian, rebutan }.
 */
const TEKS = {
    tanpa_gl: [
        [
            "Ketemu di sana, yuk!",
            "{hari}, {tgl} di {venue}, {kota}. Siapa yang mau ikut gue?",
            "Gue cabut ke {venue}, {kota}, {hari} {tgl}. Ada yang mau ikut? Gaskeun bareng-bareng! 🔥",
        ],
        [
            "Jangan cuma rebahan, ikut gue!",
            "{venue}, {kota}. Serunya jangan sampai kelewat.",
            "{hari} nanti gue ke {venue}, {kota}. Ayo ikut, makin rame makin seru! 🎶",
        ],
        [
            "Siapa yang bakal dateng?",
            "Udah gue catet: {hari}, {tgl} di {venue}. Lu gimana?",
            "Tanggalnya udah gue tandain: {hari}, {tgl} di {venue}, {kota}. Lu jadi dateng, kan? 😎",
        ],
        [
            "Nongkrong bareng gue, yuk!",
            "Gue ke {venue} ({kota}). Gabung aja, gak usah mikir lama.",
            "Gue ke {venue}, {kota}, {hari} {tgl}. Gabung aja bareng gue, kuy! ✨",
        ],
    ],
    belum: {
        undian: [
            [
                "Ada GL gratis, ikut undian yuk!",
                "Antri bareng gue buat {venue}, {kota}. Siapa tau hoki!",
                "Ada GL gratis ke {venue}, {kota}, {hari} {tgl}, sistemnya undian. Yuk antri bareng, siapa tau hoki! 🎟️",
            ],
            [
                "GL gratis, tinggal antri doang!",
                "Undiannya adil buat semua. Ikutan, siapa tau lu yang kepilih!",
                "GL gratis {venue} ({kota}) tinggal antri doang, nanti diundi. Ikutan yuk sebelum antreannya ditutup!",
            ],
            [
                "Mau masuk gratis? Antri GL!",
                "{venue}, {kota}. Daftar jadi member WS Inner Circle, terus antri bareng gue!",
                "Mau masuk {venue} gratis? Gabung WS Inner Circle terus antri GL-nya, diundi lho! 🙌",
            ],
        ],
        rebutan: [
            [
                "Rebutan GL gratis, buruan!",
                "Siapa cepat dia dapet. Adu cepet sama gue ke {venue}, {kota}!",
                "GL gratis {venue}, {kota} sistemnya rebutan, siapa cepat dia dapet! Siap-siap ya 🏃",
            ],
            [
                "GL gratis, siapa cepat dia dapet!",
                "Kuotanya terbatas. Jangan sampai lu kalah cepet dari gue!",
                "Kuota GL gratis {venue} terbatas dan sistemnya rebutan. Jari lu harus lebih cepat dari gue! ⚡",
            ],
            [
                "Gercep, GL gratis nungguin!",
                "{venue}, {kota}. Masuk WS Inner Circle, lalu rebutan bareng gue!",
                "Ada rebutan GL gratis ke {venue}, {kota}. Masuk WS Inner Circle dulu, terus gercep rebutan bareng gue! 🔥",
            ],
        ],
    },
    tutup: [
        [
            "GL udah tutup, tapi tetep gas!",
            "Gue tetep dateng ke {venue}, {kota}. Ketemu di sana ya!",
            "GL-nya udah gak bisa diantri, tapi gue tetep dateng ke {venue}, {kota}, {hari} {tgl}. Ketemu di sana ya! 🎉",
        ],
        [
            "Gak dapet GL? Gak masalah!",
            "{hari}, {tgl} di {venue}. Check-in aja, tetep dapet poin.",
            "GL udah gak bisa diantri, tapi {venue} tetep seru. Bisa check-in juga biar dapet poin! 💪",
        ],
        [
            "Antrean GL udah beres, nih",
            "Lain kali jangan telat antri ya. Gue tetep ke {venue}, {kota}!",
            "Antrean GL {venue} udah beres. Lain kali jangan telat antri ya, gue tetep ke sana kok! 😆",
        ],
    ],
    antri: {
        undian: [
            [
                "Gue udah masuk undian GL!",
                "Doain gue hoki ya. {venue}, {kota}, {hari} {tgl}. Lu ikutan juga?",
                "Gue udah masuk undian GL gratis ke {venue}, {kota}! Doain gue hoki ya. Lu udah antri juga belum? 🤞",
            ],
            [
                "Tinggal nunggu hoki nih!",
                "Gue udah antri GL ke {venue}. Ikutan sebelum antreannya ditutup!",
                "Gue udah antri GL gratis ke {venue}, tinggal nunggu undian. Lu ikutan dong, siapa tau kita sama-sama hoki! 🎟️",
            ],
            [
                "Gue udah antri, lu kapan?",
                "GL gratis ke {venue}, {kota}. Yuk antri bareng, siapa tau hoki!",
                "Gue udah antri GL gratis ke {venue}, {kota}. Gabung dan antri bareng gue yuk! 🙌",
            ],
        ],
        rebutan: [
            [
                "Slot GL gue udah aman!",
                "Gercep itu penting. Gue ngamanin GL ke {venue}, {kota}. Lu udah?",
                "Slot GL gratis ke {venue}, {kota} udah gue amankan duluan. Gercep itu penting, lu udah rebutan belum? ⚡",
            ],
            [
                "Gue udah kebagian slot GL!",
                "Jari gue lebih cepat. Kuotanya terbatas, buruan rebutan!",
                "Gue udah kebagian slot GL gratis ke {venue}. Kuotanya terbatas, buruan rebutan sebelum abis! 🏃",
            ],
            [
                "Gue menang cepet-cepetan!",
                "Slot GL ke {venue} udah di tangan gue. Lu jangan sampai ketinggalan!",
                "Menang cepet-cepetan! Slot GL gratis ke {venue}, {kota} udah di tangan gue 😎 Lu jangan ketinggalan ya!",
            ],
        ],
    },
    menang: {
        undian: [
            [
                "Gue menang GL gratis!",
                "Hoki lagi on fire. {venue}, {kota}. Lu coba antri juga, siapa tau!",
                "Gue menang undian GL gratis ke {venue}, {kota}! Lu coba antri juga di acara lain, siapa tau hoki! 🎉",
            ],
            [
                "Hoki gue lagi on fire!",
                "Kepilih GL gratis ke {venue}. Giliran lu buat nyobain!",
                "Kepilih dapet GL gratis ke {venue}! Hoki gue lagi on fire 🔥 Giliran lu buat nyobain antri!",
            ],
            [
                "GL gratis udah di tangan!",
                "Gue kepilih di undian. {hari}, {tgl}, ketemu di {venue}!",
                "Gue kepilih di undian GL ke {venue}, {kota}, {hari} {tgl}. Ketemu di sana ya! 🙌",
            ],
        ],
        rebutan: [
            [
                "GL gratis udah gue sikat!",
                "Rezeki orang gercep. {venue}, {kota}. Lu kapan?",
                "GL gratis ke {venue}, {kota} udah gue sikat! Rezeki orang gercep 😎 Lu kapan nyusul?",
            ],
            [
                "Gue dapet GL gratis, gercep!",
                "Siapa cepat dia dapet, dan itu gue. Ketemu di {venue}!",
                "Siapa cepat dia dapet, dan itu gue! GL gratis ke {venue}, {kota} aman ⚡ Lu jangan kalah cepat ya!",
            ],
            [
                "Kuota GL, gue yang dapet!",
                "{hari}, {tgl} di {venue}. Siap-siap, lu juga coba rebutan!",
                "Kebagian kuota GL gratis ke {venue}, {kota}, {hari} {tgl}! Lu juga coba rebutan di acara lain ya! 🎉",
            ],
        ],
    },
    kalah: [
        [
            "Belum hoki kali ini...",
            "Gak kepilih GL, tapi gue tetep dateng ke {venue}. Lu yang antri, siapa tau lu yang beruntung!",
            "Kali ini belum hoki dapet GL ke {venue}, tapi gue tetep dateng kok! Lu coba antri, siapa tau lu yang beruntung 🍀",
        ],
        [
            "Gagal GL, tetep gas!",
            "Check-in aja tetep dapet poin. Ketemu di {venue}, {kota}!",
            "Gagal dapet GL ke {venue}, tapi tetep gas! Check-in juga dapet poin kok. Ketemu di sana ya! 💪",
        ],
        [
            "GL lewat, semangat jalan terus",
            "Rezeki gak ke mana. Lu jangan nyerah, coba antri di acara lain!",
            "GL ke {venue} belum rezeki gue, tapi semangat jalan terus! Lu jangan nyerah, coba antri di acara lain ✌️",
        ],
    ],
};

function isi(teks, d) {
    return teks
        .replaceAll("{venue}", d.venue)
        .replaceAll("{kota}", d.kota || "kotanya")
        .replaceAll("{hari}", d.hari)
        .replaceAll("{tgl}", d.tanggal);
}

/** Daftar varian [judul, kalimat, pengantar] untuk keadaan ini. */
function daftarVarian(d) {
    const sumber = TEKS[d.status] ?? TEKS.tanpa_gl;
    if (Array.isArray(sumber)) return sumber;
    return sumber[d.mode] ?? sumber.undian;
}

function labelKartu(d) {
    const l = LABEL[d.status] ?? LABEL.tanpa_gl;
    return typeof l === "string" ? l : (l[d.mode] ?? l.undian);
}

function temaKartu(d) {
    if (!d.gl) return TEMA.tanpa_gl;
    return d.mode === "rebutan" ? TEMA.rebutan : TEMA.undian;
}

/** Poster bawaan (acara belum punya gambar): kotak biru lembut dengan headphone, mirip tampilan di daftar acara. */
function gambarPosterKosong(c, x, y, w, h, tipe) {
    const g = c.createLinearGradient(x, y, x + w, y + h);
    g.addColorStop(0, "#a8cfe6");
    g.addColorStop(1, "#cfe7f5");
    c.fillStyle = g;
    c.fillRect(x, y, w, h);
    c.fillStyle = "rgba(255,255,255,.35)";
    c.beginPath();
    c.arc(x + w * 0.2, y + h * 0.1, w * 0.4, 0, Math.PI * 2);
    c.fill();
    c.beginPath();
    c.arc(x + w * 0.9, y + h * 0.9, w * 0.5, 0, Math.PI * 2);
    c.fill();
    c.fillStyle = "rgba(255,255,255,.7)";
    c.beginPath();
    c.arc(x + w / 2, y + h / 2 - 20, 118, 0, Math.PI * 2);
    c.fill();
    c.font = `700 110px ${FONT}`;
    c.textAlign = "center";
    c.textBaseline = "middle";
    c.fillStyle = "#05467c";
    c.fillText("🎧", x + w / 2, y + h / 2 - 16);
    c.textBaseline = "alphabetic";
    c.font = `800 30px ${FONT}`;
    c.fillStyle = "#05467c";
    c.fillText((tipe || "ACARA").toUpperCase(), x + w / 2, y + h / 2 + 176);
    c.textAlign = "left";
}

/**
 * Memilih ukuran huruf terbesar (dari ukMaks turun ke ukMin) supaya teks muat dalam `maksBaris` baris dan tiap baris
 * (termasuk satu kata panjang) tidak melebihi `lebar`. Bila tetap tidak muat, dipotong dengan "…" di ukuran terkecil.
 * `muat` false berarti terpaksa dipotong. Font kanvas dibiarkan di ukuran yang dipilih.
 */
function muatkan(c, teks, gaya, ukMaks, ukMin, lebar, maksBaris) {
    for (let u = ukMaks; u >= ukMin; u -= 2) {
        c.font = `${gaya} ${u}px ${FONT}`;
        const baris = lipat(c, teks, lebar);
        if (
            baris.length <= maksBaris &&
            baris.every((b) => c.measureText(b).width <= lebar)
        ) {
            return { ukuran: u, baris, muat: true };
        }
    }
    c.font = `${gaya} ${ukMin}px ${FONT}`;
    return {
        ukuran: ukMin,
        baris: bungkus(c, teks, lebar, maksBaris).map((b) =>
            potong(c, b, lebar),
        ),
        muat: false,
    };
}

export async function gambarKartu(kanvas, data, varian) {
    const c = kanvas.getContext("2d");
    kanvas.width = L;
    kanvas.height = T;
    c.imageSmoothingEnabled = false;

    const tema = temaKartu(data);
    const sama = (u) =>
        u && new URL(u, location.href).origin === location.origin;

    // Pastikan huruf sudah dimuat sebelum menggambar; kalau tidak, kanvas memakai huruf cadangan.
    try {
        await Promise.all([
            document.fonts.load(`800 80px ${FONT}`),
            document.fonts.load(`italic 800 80px ${FONT}`),
            document.fonts.load(`700 40px ${FONT}`),
            document.fonts.load(`600 30px ${FONT}`),
        ]);
    } catch {
        /* lanjut dengan huruf cadangan */
    }

    const [logo, poster, foto] = await Promise.all([
        data.logo ? muatGambar(data.logo) : Promise.resolve(null),
        sama(data.poster) ? muatGambar(data.poster) : Promise.resolve(null),
        sama(data.avatar) ? muatGambar(data.avatar) : Promise.resolve(null),
    ]);

    // ---- Latar: gradasi + lingkaran lembut + kilau bintang ----
    const lat = c.createLinearGradient(0, 0, L, T);
    lat.addColorStop(0, tema.atas);
    lat.addColorStop(1, tema.bawah);
    c.fillStyle = lat;
    c.fillRect(0, 0, L, T);

    c.fillStyle = "rgba(255,255,255,.07)";
    for (const [x, y, r] of [
        [930, 470, 300],
        [90, 1380, 360],
        [980, 1560, 220],
        [540, 1950, 420],
        [120, 40, 240],
    ]) {
        c.beginPath();
        c.arc(x, y, r, 0, Math.PI * 2);
        c.fill();
    }
    c.fillStyle = "rgba(255,255,255,.55)";
    c.font = `700 40px ${FONT}`;
    for (const [x, y, s] of [
        [560, 520, 1],
        [1000, 1130, 1.3],
        [470, 1190, 0.8],
        [1000, 1290, 1.1],
    ]) {
        c.font = `700 ${Math.round(36 * s)}px ${FONT}`;
        c.fillText("✦", x, y);
    }

    // ---- Kepala: logo putih + stiker jenis acara ----
    if (logo) {
        const lw = 450;
        const lh = (logo.height / logo.width) * lw;
        c.imageSmoothingEnabled = true;
        c.drawImage(warnai(logo, "#ffffff"), 80, 170, lw, lh);
        c.imageSmoothingEnabled = false;
    } else {
        c.fillStyle = "#fff";
        c.font = `800 52px ${FONT}`;
        c.fillText("WS INNER CIRCLE", 80, 300);
    }
    c.font = `800 31px ${FONT}`;
    const ukStiker = pasKan(c, tema.stiker, "800", 31, 340, 22);
    const lebarStiker = c.measureText(tema.stiker).width + 56;
    const xStiker = L - 80 - lebarStiker;
    c.fillStyle = KUNING;
    kotakBulat(c, xStiker, 210, lebarStiker, 78, 39);
    c.fill();
    c.fillStyle = "#3a2300";
    c.font = `800 ${ukStiker}px ${FONT}`;
    c.textAlign = "center";
    c.fillText(tema.stiker, xStiker + lebarStiker / 2, 261);
    c.textAlign = "left";

    // ---- Kapsul keadaan anggota ----
    const label = labelKartu(data);
    const ukLabel = pasKan(c, label, "800", 40, L - 160 - 72, 26);
    const lebarLabel = c.measureText(label).width + 72;
    c.fillStyle = "#ff8e58";
    kotakBulat(c, 80, 340, lebarLabel, 80, 40);
    c.fill();
    c.fillStyle = "#2b1200";
    c.font = `800 ${ukLabel}px ${FONT}`;
    c.fillText(label, 80 + 36, 340 + 40 + ukLabel * 0.35);

    // ---- Poster (sedikit miring, bergaya tempelan) ----
    const px = 80;
    const py = 450;
    const pw = 400;
    const ph = 711;
    c.save();
    c.translate(px + pw / 2, py + ph / 2);
    c.rotate(-0.035);
    c.translate(-pw / 2, -ph / 2);
    c.shadowColor = "rgba(0,0,0,.4)";
    c.shadowBlur = 40;
    c.shadowOffsetY = 18;
    c.fillStyle = "#ffffff";
    kotakBulat(c, 0, 0, pw, ph, 34);
    c.fill();
    c.shadowColor = "transparent";
    c.save();
    kotakBulat(c, 0, 0, pw, ph, 34);
    c.clip();
    if (poster) {
        const s = Math.max(pw / poster.width, ph / poster.height);
        c.imageSmoothingEnabled = true;
        c.drawImage(
            poster,
            (pw - poster.width * s) / 2,
            (ph - poster.height * s) / 2,
            poster.width * s,
            poster.height * s,
        );
        c.imageSmoothingEnabled = false;
    } else {
        gambarPosterKosong(c, 0, 0, pw, ph, data.tipe);
    }
    c.restore();
    c.lineWidth = 8;
    c.strokeStyle = "#ffffff";
    kotakBulat(c, 0, 0, pw, ph, 34);
    c.stroke();
    c.restore();

    // ---- Kolom kanan: tanggal, nama venue, kota, tipe (blok ditaruh di tengah tinggi poster) ----
    // Teks panjang tidak dipotong sembarangan: hurufnya dikecilkan dulu sampai muat, lalu dilipat ke beberapa baris.
    const kx = 530;
    const kl = L - 80 - kx;
    const teksTanggal = `${data.hari}, ${data.tanggal}`.toUpperCase();
    c.font = `800 38px ${FONT}`;
    const ukHari = pasKan(c, teksTanggal, "800", 38, kl, 22);

    const venue = muatkan(c, data.venue.toUpperCase(), "800", 64, 30, kl, 3);
    const ukVenue = venue.ukuran;
    const kota = data.kota
        ? muatkan(c, data.kota, "700", 40, 26, kl - 52, 2)
        : null;
    const ukKota = kota ? kota.ukuran : 0;

    const tinggiBlok =
        50 +
        ukVenue +
        (venue.baris.length - 1) * ukVenue * 1.13 +
        (kota
            ? ukKota * 1.25 + 6 + (kota.baris.length - 1) * ukKota * 1.2
            : 0) +
        20 +
        66;
    let yv = py + Math.max(0, (ph - tinggiBlok) / 2);

    c.fillStyle = tema.cahaya;
    c.font = `800 ${ukHari}px ${FONT}`;
    c.fillText(teksTanggal, kx, yv + 38);
    yv += 50 + ukVenue;

    c.fillStyle = "#fff";
    c.font = `800 ${ukVenue}px ${FONT}`;
    venue.baris.forEach((b, n) => {
        if (n > 0) yv += ukVenue * 1.13;
        c.fillText(b, kx, yv);
    });

    if (kota) {
        yv += ukKota * 1.25 + 6;
        c.font = `700 ${ukKota}px ${FONT}`;
        c.fillText("📍", kx, yv);
        kota.baris.forEach((b, n) => {
            if (n > 0) yv += ukKota * 1.2;
            c.fillText(b, kx + 52, yv);
        });
    }
    yv += 20;

    const tipe = potong(c, (data.tipe || "Acara").toUpperCase(), kl - 56);
    c.font = `800 28px ${FONT}`;
    const lt = Math.min(c.measureText(tipe).width + 56, kl);
    c.fillStyle = "rgba(255,255,255,.18)";
    kotakBulat(c, kx, yv, lt, 62, 31);
    c.fill();
    c.fillStyle = "#fff";
    c.fillText(tipe, kx + 28, yv + 31 + 10);

    // ---- Baris anggota: foto/emoji + nama ----
    const yAng = 1260;
    c.save();
    c.beginPath();
    c.arc(132, yAng, 52, 0, Math.PI * 2);
    c.closePath();
    c.fillStyle = "#cfeaf7";
    c.fill();
    c.clip();
    if (foto) {
        const s = Math.max(104 / foto.width, 104 / foto.height);
        c.imageSmoothingEnabled = true;
        c.drawImage(
            foto,
            132 - (foto.width * s) / 2,
            yAng - (foto.height * s) / 2,
            foto.width * s,
            foto.height * s,
        );
        c.imageSmoothingEnabled = false;
    } else {
        c.font = `700 58px ${FONT}`;
        c.textAlign = "center";
        c.textBaseline = "middle";
        c.fillStyle = "#05467c";
        c.fillText(data.emoji || "😎", 132, yAng + 3);
        c.textBaseline = "alphabetic";
        c.textAlign = "left";
    }
    c.restore();
    c.lineWidth = 5;
    c.strokeStyle = KUNING;
    c.beginPath();
    c.arc(132, yAng, 54, 0, Math.PI * 2);
    c.stroke();

    pasKan(c, data.nama, "800", 48, L - 206 - 80, 30);
    c.fillStyle = "#fff";
    c.fillText(potong(c, data.nama, L - 206 - 80), 206, yAng - 2);
    c.fillStyle = "#b9e0dd";
    c.font = `600 30px ${FONT}`;
    c.fillText("Anggota WS Inner Circle", 206, yAng + 38);

    // ---- Judul ajakan/pamer + kalimat kecil ----
    // Judul diusahakan dua baris (huruf besar); bila terlalu panjang, tiga baris dengan huruf lebih kecil.
    // Kalimat kecil mengisi sisa ruang di atas tombol tautan: hurufnya mengecil dulu sebelum baris dipotong.
    const [judul, kalimat] = varian.map((t) => isi(t, data));
    let hJudul = muatkan(
        c,
        judul.toUpperCase(),
        "italic 800",
        84,
        52,
        L - 160,
        2,
    );
    if (!hJudul.muat) {
        hJudul = muatkan(
            c,
            judul.toUpperCase(),
            "italic 800",
            50,
            40,
            L - 160,
            3,
        );
    }
    const ukJudul = hJudul.ukuran;
    c.font = `italic 800 ${ukJudul}px ${FONT}`;
    c.fillStyle = "#fff";
    c.shadowColor = "rgba(0,0,0,.45)";
    c.shadowBlur = 18;
    let y = 1340 + ukJudul * 0.8;
    for (const b of hJudul.baris) {
        c.fillText(b, 80, y);
        y += ukJudul * 1.05;
    }
    c.shadowBlur = 0;
    c.shadowColor = "transparent";

    const ySub = y - ukJudul * 1.05 + 62;
    const batasSub = 1612; // baris terakhir kalimat kecil harus selesai sebelum tombol tautan (y = 1636)
    let sub = null;
    for (let u = 40; u >= 28; u -= 2) {
        c.font = `600 ${u}px ${FONT}`;
        const lh = u * 1.3;
        const muatBaris = Math.max(1, Math.floor((batasSub - ySub) / lh) + 1);
        const baris = lipat(c, kalimat, L - 160);
        if (
            baris.length <= muatBaris &&
            baris.every((b) => c.measureText(b).width <= L - 160)
        ) {
            sub = { u, lh, baris };
            break;
        }
    }
    if (!sub) {
        const u = 28;
        const lh = u * 1.3;
        c.font = `600 ${u}px ${FONT}`;
        const muatBaris = Math.max(1, Math.floor((batasSub - ySub) / lh) + 1);
        sub = {
            u,
            lh,
            baris: bungkus(c, kalimat, L - 160, muatBaris).map((b) =>
                potong(c, b, L - 160),
            ),
        };
    }
    c.font = `600 ${sub.u}px ${FONT}`;
    c.fillStyle = "#e6f6ff";
    let ys = ySub;
    for (const b of sub.baris) {
        c.fillText(b, 80, ys);
        ys += sub.lh;
    }

    // ---- Ajakan bawah: tautan ----
    c.fillStyle = KUNING;
    kotakBulat(c, 80, 1636, L - 160, 92, 46);
    c.fill();
    c.fillStyle = "#3a2300";
    const ukuranUrl = pasKan(c, data.tautanPendek, "800", 42, L - 260, 26);
    c.textAlign = "center";
    c.fillText(data.tautanPendek, L / 2, 1636 + 46 + ukuranUrl * 0.35);
    c.textAlign = "left";
}

function ambilData(tombol) {
    const d = tombol.dataset;
    const url = d.abTautan || location.origin;
    return {
        venue: d.abVenue || "Acara seru",
        kota: d.abKota || "",
        hari: d.abHari || "",
        tanggal: d.abTanggal || "",
        tipe: d.abTipe || "Acara",
        poster: d.abPoster || "",
        gl: d.abGl === "1",
        mode: d.abMode === "rebutan" ? "rebutan" : "undian",
        status: d.abStatus || "tanpa_gl",
        nama: d.abNama || "Anggota",
        avatar: d.abAvatar || "",
        emoji: d.abEmoji || "",
        logo: d.abLogo || "",
        tautan: url,
        tautanPendek: url.replace(/^https?:\/\//, "").replace(/\/$/, ""),
    };
}

function namaBerkas(data) {
    const slug = data.venue
        .toLowerCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .replace(/[^a-z0-9]+/g, "-")
        .replace(/^-+|-+$/g, "")
        .slice(0, 40);
    return `acara-${slug || "wsic"}.png`;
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

export function pasang() {
    const tombol = document.querySelector("[data-ab-bagikan]");
    const modal = document.getElementById("modal-bagikan-acara");
    if (!tombol || !modal) return;
    const kanvas = modal.querySelector("[data-ab-kanvas]");
    const tombolBagikan = modal.querySelector("[data-ab-aksi-bagikan]");
    const tombolUnduh = modal.querySelector("[data-ab-aksi-unduh]");
    const tombolAcak = modal.querySelector("[data-ab-aksi-acak]");
    const status = modal.querySelector("[data-ab-status]");
    const data = ambilData(tombol);
    const varian = daftarVarian(data);
    // Mulai dari varian acak supaya tiap anggota (dan tiap kali dibuka) terasa beda; "Ganti teksnya" lanjut ke berikutnya.
    let urutan = Math.floor(Math.random() * varian.length);
    let sedangMenggambar = false;
    let sudahAdaGambar = false;

    const aturStatus = (t) => {
        if (status) status.textContent = t;
    };
    const kunci = (nilai) => {
        tombolBagikan.disabled = nilai;
        tombolUnduh.disabled = nilai;
        if (tombolAcak) tombolAcak.disabled = nilai || varian.length < 2;
    };
    const jadikanBlob = () =>
        new Promise((selesai, gagal) => {
            try {
                kanvas.toBlob(
                    (b) => (b ? selesai(b) : gagal(new Error("kosong"))),
                    "image/png",
                );
            } catch (e) {
                gagal(e);
            }
        });
    const teksPengantar = () => isi(varian[urutan][2], data);

    async function gambar() {
        if (sedangMenggambar) return;
        sedangMenggambar = true;
        kunci(true);
        aturStatus("Lagi bikin kartunya…");
        try {
            await gambarKartu(kanvas, data, varian[urutan]);
            sudahAdaGambar = true;
            aturStatus("");
        } catch {
            aturStatus("Kartunya gagal dibuat. Coba muat ulang halaman.");
            sedangMenggambar = false;
            return;
        }
        sedangMenggambar = false;
        kunci(false);
    }

    modal.addEventListener("ic:modal-buka", () => {
        if (!sudahAdaGambar) gambar();
    });

    tombolAcak?.addEventListener("click", () => {
        urutan = (urutan + 1) % varian.length;
        gambar();
    });

    tombolUnduh.addEventListener("click", async () => {
        try {
            unduh(await jadikanBlob(), namaBerkas(data));
        } catch {
            aturStatus("Gambar belum bisa disimpan di perangkat ini.");
        }
    });

    tombolBagikan.addEventListener("click", async () => {
        let blob;
        try {
            blob = await jadikanBlob();
        } catch {
            aturStatus("Gambar belum bisa dibagikan di perangkat ini.");
            return;
        }
        const berkas = new File([blob], namaBerkas(data), {
            type: "image/png",
        });
        const isiBagi = { text: teksPengantar(), url: data.tautan };
        try {
            if (navigator.canShare?.({ files: [berkas] })) {
                await navigator.share({ ...isiBagi, files: [berkas] });
            } else if (navigator.share) {
                await navigator.share(isiBagi);
            } else {
                unduh(blob, namaBerkas(data));
                aturStatus("Gambar tersimpan. Tinggal posting ke story-mu!");
            }
        } catch (e) {
            // Pengguna menutup lembar bagikan: bukan galat.
            if (e?.name !== "AbortError") unduh(blob, namaBerkas(data));
        }
    });
}

pasang();
