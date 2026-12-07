/*
 * Alat gambar kanvas bersama untuk kartu bagikan (skor game: game-bagikan.js, acara: acara-bagikan.js).
 * Semua kartu digambar di browser, jadi server tidak membuat atau menyimpan gambar apa pun.
 */
export const FONT =
    '"DM Sans Variable", "DM Sans", system-ui, -apple-system, "Segoe UI", sans-serif';

export function muatGambar(src) {
    return new Promise((selesai) => {
        const g = new Image();
        g.decoding = "async";
        g.onload = () => selesai(g);
        g.onerror = () => selesai(null);
        g.src = src;
    });
}

export function kotakBulat(c, x, y, l, t, r) {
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
export function warnai(gambar, warna) {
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
export function pasKan(c, teks, gaya, ukuran, lebarMaks, ukuranMin = 28) {
    let u = ukuran;
    c.font = `${gaya} ${u}px ${FONT}`;
    while (c.measureText(teks).width > lebarMaks && u > ukuranMin) {
        u -= 2;
        c.font = `${gaya} ${u}px ${FONT}`;
    }
    return u;
}

/** Memotong teks dengan "…" bila terlalu panjang untuk lebar tertentu. */
export function potong(c, teks, lebarMaks) {
    if (c.measureText(teks).width <= lebarMaks) return teks;
    let t = teks;
    while (t.length > 1 && c.measureText(t + "…").width > lebarMaks)
        t = t.slice(0, -1);
    return t.trimEnd() + "…";
}

/** Membungkus teks ke beberapa baris (maks `maksBaris`) sesuai lebar. */
export function bungkus(c, teks, lebarMaks, maksBaris) {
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

/** Melipat teks ke baris-baris sesuai lebar tanpa memotong; dipakai untuk memilih ukuran huruf yang cukup. */
export function lipat(c, teks, lebarMaks) {
    const kata = teks.split(/\s+/).filter(Boolean);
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
    return baris;
}
