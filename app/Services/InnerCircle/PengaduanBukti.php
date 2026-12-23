<?php

namespace App\Services\InnerCircle;

use App\Models\ic_claim;
use App\Models\ic_gl_antrean;
use App\Models\ic_pemeriksaan;
use App\Models\ic_penanda;
use App\Models\ic_pengaduan;
use App\Models\ic_poin;
use Illuminate\Support\Collection;

/**
 * Data pembanding untuk halaman Pengaduan di CMS: apakah anggota ikut antrean GL, sudah check-in, mengajukan
 * pemeriksaan, atau sudah pernah diberi kompensasi untuk acara yang diadukan, plus kesimpulan singkatnya.
 * Hanya MEMBACA data. Keputusan tetap di tangan staf.
 */
class PengaduanBukti
{
    /**
     * @param  Collection<int, ic_pengaduan>  $daftar  sudah memuat relasi member dan event
     * @return array<int, array<string, mixed>> kunci = id_pengaduan
     */
    public function susun(Collection $daftar): array
    {
        $anggota = $daftar->pluck('member_id')->unique()->values();
        $milik = fn(string $model) => $model::query()->whereIn('member_id', $anggota);

        $poin = $milik(ic_poin::class)->where('sumber', 'checkin')->orderBy('id_poin')->get();
        $gl = $milik(ic_gl_antrean::class)->with('event')->get();
        $periksa = $milik(ic_pemeriksaan::class)->get();
        $penanda = $milik(ic_penanda::class)->get();
        $semua = $milik(ic_pengaduan::class)->get();
        $klaim = $milik(ic_claim::class)->with('reward')->orderByDesc('id_claim')->get();

        $hasil = [];
        foreach ($daftar as $p) {
            $cocok = fn(Collection $c) => $c->where('member_id', $p->member_id)->where('event_id', $p->event_id);
            $adaAcara = $p->event_id !== null;
            $lain = $semua->where('member_id', $p->member_id)->where('id_pengaduan', '!=', $p->id_pengaduan);

            $data = [
                'gl' => $adaAcara ? $cocok($gl)->first() : null,
                'checkin' => $adaAcara ? $cocok($poin)->first() : null,
                'pemeriksaan' => $adaAcara ? $cocok($periksa)->first() : null,
                'penanda' => $adaAcara ? $cocok($penanda)->values() : collect(),
                'kompensasiLain' => $adaAcara ? (int) $lain->where('event_id', $p->event_id)->sum('kompensasi_poin') : 0,
                'totalCheckin' => $poin->where('member_id', $p->member_id)->count(),
                'pengaduanLain' => $lain->count(),
                'klaim' => $p->kategori === 'hadiah' ? $klaim->where('member_id', $p->member_id)->take(3)->values() : collect(),
            ];

            $hasil[$p->id_pengaduan] = $data + $this->kesimpulan($p, $data);
        }

        return $hasil;
    }

    /**
     * @param  array<string, mixed>  $d
     * @return array{nada: string, ringkas: string, saran: string, beriPoin: bool}
     */
    private function kesimpulan(ic_pengaduan $p, array $d): array
    {
        $buat = fn(string $nada, string $ringkas, string $saran, bool $beriPoin = true) => compact('nada', 'ringkas', 'saran', 'beriPoin');
        $soalHadir = in_array($p->kategori, ['checkin', 'gl'], true);

        if ($d['kompensasiLain'] > 0) {
            return $buat('awas', 'Sudah pernah diberi kompensasi untuk acara ini', 'Sudah masuk ' . ic_angka($d['kompensasiLain']) . ' poin lewat pengaduan lain. Hindari memberi dua kali.', false);
        }

        if ($p->event_id === null) {
            return $buat('netral', 'Tidak terkait acara tertentu', 'Baca isi pengaduan, lalu cocokkan dengan riwayat anggota bila perlu.');
        }

        if ($d['checkin']) {
            return $buat('aman', 'Sudah check-in di acara ini', '+' . ic_angka($d['checkin']->jumlah) . ' poin sudah masuk. Poin tambahan hanya bila memang ada kerugian lain.', ! $soalHadir);
        }

        if ($d['pemeriksaan']?->menunggu()) {
            return $buat('awas', 'Ada pengajuan kehadiran yang belum diperiksa', 'Putuskan dulu di menu Pemeriksaan supaya poinnya tidak dobel.', false);
        }

        if ($d['gl']?->menang()) {
            return $d['gl']->diterima_show_pada
                ? $buat('aman', 'Menang GL dan tercatat diterima di show', 'Kehadirannya terbukti, tetapi check-in belum tercatat.')
                : $buat('awas', 'Menang GL, belum check-in', 'Pastikan anggota benar hadir sebelum memberi poin.');
        }

        if ($d['gl']) {
            return $buat('awas', 'Ikut antrean GL, tidak tercatat menang', 'Belum ada check-in. Minta bukti hadir sebelum memberi poin.');
        }

        return $buat('awas', 'Tidak ada jejak di sistem untuk acara ini', 'Tidak ikut antrean GL dan belum check-in. Minta bukti hadir sebelum memberi poin.');
    }
}