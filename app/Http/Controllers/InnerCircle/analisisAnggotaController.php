<?php

namespace App\Http\Controllers\InnerCircle;

use App\Http\Controllers\Concerns\PembantuHalamanAdminIc;
use App\Http\Controllers\Controller;
use App\Services\InnerCircle\AnalisisAnggota;
use App\Services\InnerCircle\TrenRingkasan;

/** Halaman Analisis anggota di CMS Inner Circle. */
class analisisAnggotaController extends Controller
{
    use PembantuHalamanAdminIc;

    public function index(AnalisisAnggota $analisis, TrenRingkasan $tren)
    {
        $sekarang = now();

        return $this->tampil('member-analytics', [
            'wilayah' => $analisis->wilayah($sekarang),
            'keterlibatan' => $analisis->keterlibatan($sekarang),
            'online' => $analisis->polaOnline($sekarang),
            'kegiatan' => $analisis->kegiatanUtama(),
            'sorotan' => $analisis->sorotan(),
            'pendaftaran' => $tren->pendaftaranMingguan(12, $sekarang),
        ]);
    }
}