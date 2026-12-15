<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/** Waktu online anggota per jam. Hanya untuk tim di CMS (detail anggota dan analisis anggota). */
class ic_aktivitas_online extends Model
{
    /** Data lebih lama dari ini dihapus otomatis (jadwal harian). */
    public const SIMPAN_HARI = 90;

    public $timestamps = false;

    protected $table = 'ic_aktivitas_online';
    protected $primaryKey = 'id_online';

    protected function casts(): array
    {
        return ['jam' => 'integer', 'menit' => 'integer', 'terakhir_pada' => 'datetime'];
    }

    /** Catat bahwa anggota aktif saat ini. Menit yang sama hanya dihitung sekali. */
    public static function catat(int $idAnggota, ?CarbonInterface $sekarang = null): void
    {
        $sekarang ??= now();
        $kunci = ['member_id' => $idAnggota, 'tanggal' => $sekarang->toDateString(), 'jam' => $sekarang->hour];

        $baru = static::query()->insertOrIgnore($kunci + ['menit' => 1, 'terakhir_pada' => $sekarang]);

        if ($baru === 0) {
            static::query()->where($kunci)
                ->where('terakhir_pada', '<', $sekarang->copy()->startOfMinute())
                ->increment('menit', 1, ['terakhir_pada' => $sekarang]);
        }
    }

    public static function bersihkanLama(?CarbonInterface $sekarang = null): int
    {
        $batas = ($sekarang ?? now())->copy()->subDays(self::SIMPAN_HARI)->toDateString();

        return static::query()->where('tanggal', '<', $batas)->delete();
    }
}