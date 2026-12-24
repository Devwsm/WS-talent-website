/*
 * Kamera kehadiran (halaman detail acara): pengganti check-in dengan foto langsung di acara.
 * Alur: info, izin kamera (pastikanIzin), bidik, pratinjau, kirim. Tidak ada pilih berkas dari galeri.
 */
import { pastikanIzin } from "./izin-perangkat.js";

const SISI_MAKS = 1280;

export function pasangKameraHadir(fire) {
    const modal = document.getElementById("modal-kamera");
    const akar = modal?.querySelector("[data-ic-kamera]");
    if (!akar) return;

    const el = (nama) => akar.querySelector(`[data-kamera-${nama}]`);
    const video = el("video");
    const kanvas = el("hasil");
    const galat = el("galat");
    const form = akar.querySelector("form");

    let aliran = null;
    let arah = "user"; // kamera depan (selfie) lebih dulu
    let urutan = 0; // membatalkan permintaan kamera yang selesai sesudah popup ditutup

    const tampil = (langkah) => {
        akar.querySelectorAll("[data-kamera-langkah]").forEach((k) => {
            k.hidden = k.dataset.kameraLangkah !== langkah;
        });
    };
    const pesan = (teks = "") => {
        galat.textContent = teks;
        galat.hidden = teks === "";
    };
    const matikan = () => {
        urutan++;
        aliran?.getTracks().forEach((t) => t.stop());
        aliran = null;
        video.srcObject = null;
    };

    async function nyalakan() {
        pesan();
        if (!navigator.mediaDevices?.getUserMedia) {
            pesan(
                "Browser ini tidak bisa membuka kamera. Buka halaman ini lewat Chrome atau Safari, ya.",
            );
            return;
        }

        const boleh = await pastikanIzin("kamera", fire, {
            isi: "Kamera dipakai untuk mengambil foto kehadiranmu. Foto baru terkirim setelah kamu menekan Kirim. Tekan Lanjut, lalu pilih Izinkan.",
            bantuLain:
                "Masih tidak bisa? Buka halaman ini lewat Chrome atau Safari.",
        });
        if (!boleh || modal.hidden) return;

        matikan();
        const giliran = urutan;
        try {
            const baru = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: arah,
                    width: { ideal: 1280 },
                    height: { ideal: 1280 },
                },
                audio: false,
            });
            if (giliran !== urutan || modal.hidden) {
                baru.getTracks().forEach((t) => t.stop());
                return;
            }
            aliran = baru;
            video.srcObject = baru;
            video.classList.toggle("ic-kamera__layar--cermin", arah === "user");
            tampil("bidik");
            await video.play();
        } catch (e) {
            if (giliran !== urutan) return;
            matikan();
            tampil("info");
            pesan(
                e?.name === "NotAllowedError"
                    ? "Akses kamera belum diizinkan. Tekan Buka kamera untuk melihat cara mengizinkannya."
                    : "Kamera tidak bisa dibuka. Tutup aplikasi lain yang memakai kamera, lalu coba lagi.",
            );
        }
    }

    function ambil() {
        const { videoWidth: l, videoHeight: t } = video;
        if (!l || !t) return; // gambar kamera belum siap
        const skala = Math.min(1, SISI_MAKS / Math.max(l, t));
        kanvas.width = Math.round(l * skala);
        kanvas.height = Math.round(t * skala);
        kanvas
            .getContext("2d")
            .drawImage(video, 0, 0, kanvas.width, kanvas.height);
        matikan();
        tampil("kirim");
    }

    el("buka").addEventListener("click", nyalakan);
    el("ambil").addEventListener("click", ambil);
    el("ulang").addEventListener("click", nyalakan);
    el("balik").addEventListener("click", () => {
        arah = arah === "user" ? "environment" : "user";
        nyalakan();
    });

    // Foto di kanvas dijadikan berkas saat dikirim, lalu form dikirim biasa (CSRF dan pesan balasan ikut jalan).
    form.addEventListener("submit", (e) => {
        e.preventDefault();
        const tombol = el("kirim");
        tombol.disabled = true;
        pesan();

        kanvas.toBlob(
            (blob) => {
                try {
                    const wadah = new DataTransfer();
                    wadah.items.add(
                        new File([blob], "kehadiran.jpg", {
                            type: "image/jpeg",
                        }),
                    );
                    el("berkas").files = wadah.files;
                    form.submit();
                } catch {
                    tombol.disabled = false;
                    pesan(
                        "Foto belum bisa dikirim dari browser ini. Buka lewat Chrome atau Safari, ya.",
                    );
                }
            },
            "image/jpeg",
            0.85,
        );
    });

    modal.addEventListener("ic:modal-tutup", () => {
        matikan();
        tampil("info");
        pesan();
        el("kirim").disabled = false;
    });
}
