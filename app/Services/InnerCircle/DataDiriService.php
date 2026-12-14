<?php

namespace App\Services\InnerCircle;

use App\Models\member;
use Illuminate\Support\Facades\DB;

/**
 * Data diri tambahan anggota (domisili, nomor WhatsApp, pekerjaan atau kuliah). Menyimpan isian dan memberi poin untuk
 * tiap data yang terisi PERTAMA kali, lewat PoinService (satu-satunya pintu penambah poin). Tiap data hanya memberi poin
 * sekali seumur akun (dicatat di `members.profil_poin_dapat`), jadi mengosongkan lalu mengisi lagi tidak menambah poin.
 * Poin hanya masuk untuk email yang sudah terverifikasi, supaya akun kosong tidak bisa dipakai menumpuk poin.
 */
class DataDiriService
{
    /** Kunci data => nama yang tampil di Riwayat aktivitas. */
    public const BIDANG = [
        'domisili' => 'Domisili',
        'no_wa' => 'Nomor WhatsApp',
        'pekerjaan' => 'Pekerjaan atau kuliah',
    ];

    public function __construct(private readonly PoinService $poin) {}

    /**
     * Rapikan isian nomor WhatsApp ke bentuk simpanan (628xxxxxxxxx): buang spasi, titik, strip, dan kurung, lalu
     * 0812... / +62812... / 812... dijadikan 62812.... Hasilnya BELUM tentu valid; pemeriksaannya ada di request.
     */
    public static function rapikanNoWa(?string $nilai): ?string
    {
        $bersih = preg_replace('/[\s.\-()]+/u', '', (string) $nilai);

        if ($bersih === '' || $bersih === null) {
            return null;
        }

        $bersih = ltrim($bersih, '+');

        return match (true) {
            str_starts_with($bersih, '0') => '62' . substr($bersih, 1),
            str_starts_with($bersih, '8') => '62' . $bersih,
            default => $bersih,
        };
    }

    /** Bentuk yang biasa diketik di kolom (0812...) dari bentuk simpanan 62812...; nilai lain dikembalikan apa adanya. */
    public static function lokal(?string $noWa): ?string
    {
        return filled($noWa) && str_starts_with($noWa, '62') ? '0' . substr($noWa, 2) : $noWa;
    }

    /**
     * Simpan data diri (nilai kosong = dihapus) dan beri poin untuk data yang baru terisi pertama kali.
     *
     * @param  array{domisili: ?string, no_wa: ?string, pekerjaan_jenis: ?string, pekerjaan_detail: ?string}  $data
     * @return array{poin: int, bidang: array<int, string>, perlu_verifikasi: bool}
     */
    public function simpan(member $anggota, array $data): array
    {
        return DB::transaction(function () use ($anggota, $data) {
            // Dibaca ulang dengan kunci baris: dua pengiriman bersamaan tidak boleh memberi poin dua kali.
            $terkini = member::query()->whereKey($anggota->getKey())->lockForUpdate()->firstOrFail();

            $terkini->forceFill([
                'domisili' => $data['domisili'] ?? null,
                'no_wa' => $data['no_wa'] ?? null,
                'pekerjaan_jenis' => $data['pekerjaan_jenis'] ?? null,
                'pekerjaan_detail' => $data['pekerjaan_detail'] ?? null,
            ]);

            $terverifikasi = $terkini->email_verified_at !== null;
            $sudah = $terkini->profil_poin_dapat ?? [];
            $baru = [];

            if ($terverifikasi) {
                foreach (array_keys(self::BIDANG) as $kunci) {
                    if (! in_array($kunci, $sudah, true) && $terkini->dataDiriTerisi($kunci)) {
                        $baru[] = $kunci;
                    }
                }
                $terkini->profil_poin_dapat = array_values(array_merge($sudah, $baru));
            }

            $terkini->save();

            $perData = max(0, (int) config('inner_circle.data_diri.poin_per_data'));
            $total = 0;

            if ($perData > 0) {
                foreach ($baru as $kunci) {
                    $this->poin->tambah(
                        $terkini,
                        $perData,
                        'profil',
                        'Melengkapi data: ' . self::BIDANG[$kunci],
                        'ok-hand',
                    );
                    $total += $perData;
                }
            }

            $anggota->setRawAttributes($terkini->getAttributes(), true);

            return [
                'poin' => $total,
                'bidang' => array_map(fn(string $k) => self::BIDANG[$k], $baru),
                'perlu_verifikasi' => ! $terverifikasi,
            ];
        });
    }

    /**
     * Tiga baris ringkasan untuk panel "Data dirimu" di Profil: label, nilai (null bila kosong), dan apakah poinnya sudah didapat.
     *
     * @return array<int, array{kunci: string, label: string, nilai: ?string, terisi: bool, poin_didapat: bool}>
     */
    public function ringkasan(member $anggota): array
    {
        $dapat = $anggota->profil_poin_dapat ?? [];
        $nilai = [
            'domisili' => $anggota->domisili,
            'no_wa' => filled($anggota->no_wa) ? '+' . $anggota->no_wa : null,
            'pekerjaan' => $anggota->dataDiriTerisi('pekerjaan')
                ? trim(($anggota->pekerjaan_label ? $anggota->pekerjaan_label . ': ' : '') . $anggota->pekerjaan_detail)
                : null,
        ];

        return array_map(fn(string $kunci, string $label) => [
            'kunci' => $kunci,
            'label' => $label,
            'nilai' => $nilai[$kunci],
            'terisi' => $nilai[$kunci] !== null,
            'poin_didapat' => in_array($kunci, $dapat, true),
        ], array_keys(self::BIDANG), array_values(self::BIDANG));
    }
}