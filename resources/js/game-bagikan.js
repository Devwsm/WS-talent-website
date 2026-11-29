/*
 * Kartu "pamer" skor Pineapple Catcher untuk dibagikan ke story (portrait 1080x1920, rasio 9:16).
 *
 * Kartu digambar di browser (kanvas) dari data tombol [data-gk-bagikan], jadi server tidak membuat atau menyimpan gambar
 * apa pun dan data anggota tidak ke mana-mana. Aset (latar pantai, tokoh, keranjang, nanas, botol) berasal dari
 * public/aset/game-mambo di domain yang sama, jadi kanvas tidak "tercemar" dan bisa diekspor jadi PNG.
 *
 * Area aman story: Instagram menutup kira-kira 250 px teratas dan terbawah (profil dan kolom balas), jadi semua isi
 * penting ditaruh di antara y = 230 dan y = 1690.
 */
const L = 1080;
const T = 1920;
const FONT =
    '"DM Sans Variable", "DM Sans", system-ui, -apple-system, "Segoe UI", sans-serif';
const KUNING = "#ffdb75";
const GELAP = "#0b303d";

function muatGambar(src) {
    return new Promise((selesai) => {
        const g = new Image();
        g.decoding = "async";
        g.onload = () => selesai(g);
        g.onerror = () => selesai(null);
        g.src = src;
    });
}

function kotakBulat(c, x, y, l, t, r) {
    c.beginPath();
    c.moveTo(x + r, y);
    c.arcTo(x + l, y, x + l, y + t, r);
    c.arcTo(x + l, y + t, x, y + t, r);
    c.arcTo(x, y + t, x, y, r);
    c.arcTo(x, y, x + l, y, r);
    c.closePath();
}

/**
 * Mewarnai logo (file aslinya hitam; di situs diwarnai biru lewat CSS) dengan satu warna, supaya menyatu dengan latar
 * gelap kartu, bukan tampil hitam di atas kapsul putih.
 */
function warnai(gambar, warna) {
    const lapis = document.createElement("canvas");
    lapis.width = gambar.width;
    lapis.height = gambar.height;
    const k = lapis.getContext("2d");
    k.drawImage(gambar, 0, 0);
    k.globalCompositeOperation = "source-in";
    k.fillStyle = warna;
    k.fillRect(0, 0, lapis.width, lapis.height);
    return lapis;
}

/** Mengecilkan ukuran huruf sampai teks muat di lebar maksimum; mengembalikan ukuran yang dipakai. */
function pasKan(c, teks, gaya, ukuran, lebarMaks, ukuranMin = 28) {
    let u = ukuran;
    c.font = `${gaya} ${u}px ${FONT}`;
    while (c.measureText(teks).width > lebarMaks && u > ukuranMin) {
        u -= 2;
        c.font = `${gaya} ${u}px ${FONT}`;
    }
    return u;
}

/** Memotong teks dengan "…" bila terlalu panjang untuk lebar tertentu. */
function potong(c, teks, lebarMaks) {
    if (c.measureText(teks).width <= lebarMaks) return teks;
    let t = teks;
    while (t.length > 1 && c.measureText(t + "…").width > lebarMaks)
        t = t.slice(0, -1);
    return t.trimEnd() + "…";
}

/** Membungkus teks ke beberapa baris (maks `maksBaris`) sesuai lebar. */
function bungkus(c, teks, lebarMaks, maksBaris) {
    const kata = teks.split(/\s+/);
    const baris = [];
    let sekarang = "";
    for (const k of kata) {
        const coba = sekarang ? `${sekarang} ${k}` : k;
        if (c.measureText(coba).width > lebarMaks && sekarang) {
            baris.push(sekarang);
            sekarang = k;
        } else {
            sekarang = coba;
        }
    }
    if (sekarang) baris.push(sekarang);
    if (baris.length > maksBaris) {
        baris.length = maksBaris;
        baris[maksBaris - 1] = potong(c, baris[maksBaris - 1] + "…", lebarMaks);
    }
    return baris;
}

export async function gambarKartu(kanvas, data) {
    const c = kanvas.getContext("2d");
    kanvas.width = L;
    kanvas.height = T;
    c.imageSmoothingEnabled = false;

    // Pastikan huruf sudah dimuat sebelum menggambar; kalau tidak, kanvas memakai huruf cadangan.
    try {
        await Promise.all([
            document.fonts.load(`800 80px ${FONT}`),
            document.fonts.load(`italic 800 80px ${FONT}`),
            document.fonts.load(`700 40px ${FONT}`),
        ]);
    } catch {
        /* lanjut dengan huruf cadangan */
    }

    const [pantai, tokoh, keranjang, nanas, botol, logo, foto] =
        await Promise.all([
            muatGambar(`${data.aset}/cafe-beach.webp`),
            muatGambar(`${data.aset}/dj-left.webp`),
            muatGambar(`${data.aset}/basket.webp`),
            muatGambar(`${data.aset}/pineapple.webp`),
            muatGambar(`${data.aset}/beer.webp`),
            data.logo ? muatGambar(data.logo) : Promise.resolve(null),
            // Foto dari domain lain akan "mencemari" kanvas (tidak bisa diekspor), jadi hanya foto satu domain yang dipakai.
            data.avatar &&
            new URL(data.avatar, location.href).origin === location.origin
                ? muatGambar(data.avatar)
                : Promise.resolve(null),
        ]);

    // ---- Latar: gradasi gelap + pantai pixel-art memudar ke atas ----
    const lat = c.createLinearGradient(0, 0, L, T);
    lat.addColorStop(0, "#11566b");
    lat.addColorStop(1, GELAP);
    c.fillStyle = lat;
    c.fillRect(0, 0, L, T);

    if (pantai) {
        // Pantai digambar di kanvas terpisah lalu "dipudarkan" ke atas dengan mask alfa, supaya menyatu dengan latar
        // tanpa garis sambungan (lapisan warna biasa akan terlihat beda dengan gradasi latar).
        const tinggiPantai = 1150;
        const lapis = document.createElement("canvas");
        lapis.width = L;
        lapis.height = tinggiPantai;
        const k = lapis.getContext("2d");
        k.imageSmoothingEnabled = false;
        const skala = Math.max(L / pantai.width, tinggiPantai / pantai.height);
        const w = pantai.width * skala;
        const h = pantai.height * skala;
        k.drawImage(pantai, (L - w) / 2, tinggiPantai - h, w, h);
        k.globalCompositeOperation = "destination-in";
        const mask = k.createLinearGradient(0, 0, 0, tinggiPantai);
        mask.addColorStop(0, "rgba(0,0,0,0)");
        mask.addColorStop(0.42, "rgba(0,0,0,1)");
        mask.addColorStop(1, "rgba(0,0,0,1)");
        k.fillStyle = mask;
        k.fillRect(0, 0, L, tinggiPantai);
        c.drawImage(lapis, 0, T - tinggiPantai);
    }

    // ---- Kepala: logo putih (tanpa kapsul sempit) + stiker ----
    if (logo) {
        const lw = 450;
        const lh = (logo.height / logo.width) * lw;
        c.imageSmoothingEnabled = true;
        c.drawImage(warnai(logo, "#ffffff"), 80, 222, lw, lh);
        c.imageSmoothingEnabled = false;
    } else {
        c.fillStyle = "#fff";
        c.font = `800 52px ${FONT}`;
        c.fillText("WS INNER CIRCLE", 80, 300);
    }
    c.fillStyle = KUNING;
    kotakBulat(c, 600, 262, 400, 78, 39);
    c.fill();
    c.fillStyle = "#3a2300";
    c.font = `800 31px ${FONT}`;
    c.textAlign = "center";
    c.fillText("✦ PINEAPPLE CATCHER", 800, 313);
    c.textAlign = "left";

    // ---- Skor besar ----
    c.fillStyle = "#8fe0f5";
    c.font = `800 44px ${FONT}`;
    c.fillText("REKOR GUE", 80, 500);

    c.save();
    c.shadowColor = "rgba(0,0,0,.35)";
    c.shadowBlur = 0;
    c.shadowOffsetY = 10;
    const ukuranSkor = pasKan(c, data.skor, "italic 800", 320, L - 160, 120);
    c.fillStyle = KUNING;
    c.fillText(data.skor, 74, 500 + ukuranSkor * 0.86);
    c.restore();

    const yPoin = 500 + ukuranSkor * 0.86 + 82;
    c.fillStyle = "#fff";
    c.font = `700 52px ${FONT}`;
    c.fillText("poin di Pineapple Catcher", 80, yPoin);

    if (data.peringkat) {
        const teksP = `PERINGKAT #${data.peringkat}`;
        c.font = `800 40px ${FONT}`;
        const lp = c.measureText(teksP).width + 80;
        c.fillStyle = "#ff8e58";
        kotakBulat(c, 80, yPoin + 50, lp, 84, 42);
        c.fill();
        c.fillStyle = "#2b1200";
        c.fillText(teksP, 120, yPoin + 50 + 57);
    }

    // ---- Baris anggota: foto/emoji + nama ----
    const yAng = 1110;
    c.save();
    c.beginPath();
    c.arc(140, yAng, 64, 0, Math.PI * 2);
    c.closePath();
    c.fillStyle = "#cfeaf7";
    c.fill();
    c.clip();
    if (foto) {
        const s = Math.max(128 / foto.width, 128 / foto.height);
        c.imageSmoothingEnabled = true;
        c.drawImage(
            foto,
            140 - (foto.width * s) / 2,
            yAng - (foto.height * s) / 2,
            foto.width * s,
            foto.height * s,
        );
        c.imageSmoothingEnabled = false;
    } else {
        c.font = `700 70px ${FONT}`;
        c.textAlign = "center";
        c.textBaseline = "middle";
        c.fillStyle = "#05467c";
        c.fillText(data.emoji || "😎", 140, yAng + 4);
        c.textBaseline = "alphabetic";
        c.textAlign = "left";
    }
    c.restore();
    c.lineWidth = 6;
    c.strokeStyle = KUNING;
    c.beginPath();
    c.arc(140, yAng, 67, 0, Math.PI * 2);
    c.stroke();

    pasKan(c, data.nama, "800", 60, L - 290, 34);
    c.fillStyle = "#fff";
    c.fillText(potong(c, data.nama, L - 290), 238, yAng + 4);
    c.fillStyle = "#b9e0dd";
    c.font = `600 36px ${FONT}`;
    c.fillText("Anggota WS Inner Circle", 238, yAng + 56);

    // ---- Tantangan (kiri) + tokoh dan keranjang (kanan) ----
    c.fillStyle = "#fff";
    c.shadowColor = "rgba(0,0,0,.45)";
    c.shadowBlur = 18;
    const ukuranAjak = pasKan(c, "Berani", "italic 800", 88, 540, 56);
    const barisAjak = bungkus(c, data.ajakan, 540, 3);
    let y = 1330;
    for (const b of barisAjak) {
        c.font = `italic 800 ${ukuranAjak}px ${FONT}`;
        c.fillText(b.toUpperCase(), 80, y);
        y += ukuranAjak * 1.05;
    }
    c.shadowBlur = 0;

    const skalaTokoh = 2.8;
    const tw = 100 * skalaTokoh;
    const th = 147 * skalaTokoh;
    const tx = 690;
    const ty = 1580 - th;
    // bayangan di pasir
    c.fillStyle = "rgba(0,0,0,.22)";
    c.beginPath();
    c.ellipse(tx + tw / 2, 1580 - 6, 105, 19, 0, 0, Math.PI * 2);
    c.fill();
    if (tokoh) c.drawImage(tokoh, tx, ty, tw, th);
    if (keranjang) c.drawImage(keranjang, tx, ty, tw, th);

    // nanas dan botol berjatuhan
    const jatuh = [
        [nanas, 700, 1340, 3.2, -0.2],
        [nanas, 930, 1410, 2.8, 0.25],
        [botol, 890, 1250, 3.0, 0.2],
        [nanas, 650, 1500, 2.4, 0.1],
    ];
    for (const [g, x, yy, s, rot] of jatuh) {
        if (!g) continue;
        c.save();
        c.translate(x + (g.width * s) / 2, yy + (g.height * s) / 2);
        c.rotate(rot);
        c.drawImage(
            g,
            (-g.width * s) / 2,
            (-g.height * s) / 2,
            g.width * s,
            g.height * s,
        );
        c.restore();
    }

    // ---- Ajakan bawah: tautan ----
    c.fillStyle = KUNING;
    kotakBulat(c, 80, 1595, L - 160, 92, 46);
    c.fill();
    c.fillStyle = "#3a2300";
    const ukuranUrl = pasKan(c, data.tautanPendek, "800", 42, L - 260, 26);
    c.textAlign = "center";
    c.fillText(data.tautanPendek, L / 2, 1595 + 46 + ukuranUrl * 0.35);
    c.textAlign = "left";
}

function ambilData(tombol) {
    const d = tombol.dataset;
    const url = d.gkTautan || location.origin;
    return {
        nama: d.gkNama || "Anggota",
        skor: d.gkSkor || "0",
        peringkat: d.gkPeringkat || "",
        avatar: d.gkAvatar || "",
        emoji: d.gkEmoji || "",
        ajakan: d.gkAjakan || "Berani ngalahin gue?",
        teks: d.gkTeks || "",
        tautan: url,
        tautanPendek: url.replace(/^https?:\/\//, "").replace(/\/$/, ""),
        aset: d.gkAset,
        logo: d.gkLogo || "",
    };
}

function unduh(blob) {
    const a = document.createElement("a");
    a.href = URL.createObjectURL(blob);
    a.download = "rekor-pineapple-catcher.png";
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(a.href), 4000);
}

export function pasang() {
    const tombol = document.querySelector("[data-gk-bagikan]");
    const modal = document.getElementById("modal-bagikan-game");
    if (!tombol || !modal) return;
    const kanvas = modal.querySelector("[data-gk-kanvas]");
    const tombolBagikan = modal.querySelector("[data-gk-aksi-bagikan]");
    const tombolUnduh = modal.querySelector("[data-gk-aksi-unduh]");
    const status = modal.querySelector("[data-gk-status]");
    const data = ambilData(tombol);
    let siap = false;

    const aturStatus = (t) => {
        if (status) status.textContent = t;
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

    async function siapkan() {
        if (siap) return;
        tombolBagikan.disabled = true;
        tombolUnduh.disabled = true;
        aturStatus("Lagi bikin kartumu…");
        try {
            await gambarKartu(kanvas, data);
            siap = true;
            aturStatus("");
        } catch {
            aturStatus("Kartunya gagal dibuat. Coba muat ulang halaman.");
            return;
        }
        tombolBagikan.disabled = false;
        tombolUnduh.disabled = false;
    }

    modal.addEventListener("ic:modal-buka", siapkan);

    tombolUnduh.addEventListener("click", async () => {
        try {
            unduh(await jadikanBlob());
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
        const berkas = new File([blob], "rekor-pineapple-catcher.png", {
            type: "image/png",
        });
        const isi = { text: data.teks, url: data.tautan };
        try {
            if (navigator.canShare?.({ files: [berkas] })) {
                await navigator.share({ ...isi, files: [berkas] });
            } else if (navigator.share) {
                await navigator.share(isi);
            } else {
                unduh(blob);
                aturStatus("Gambar tersimpan. Tinggal posting ke story-mu!");
            }
        } catch (e) {
            // Pengguna menutup lembar bagikan: bukan galat.
            if (e?.name !== "AbortError") unduh(blob);
        }
    });

    // ?bagikan=1 (mis. dari layar "rekor baru" di game) langsung membuka kartunya.
    const url = new URL(location.href);
    if (url.searchParams.get("bagikan") === "1") {
        url.searchParams.delete("bagikan");
        history.replaceState(null, "", url);
        tombol.click();
    }
}

pasang();
