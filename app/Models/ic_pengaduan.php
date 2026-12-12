<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengaduan satu anggota. Status: baru, diproses, selesai (daftar baku di config/inner_circle.php `pengaduan`).
 * Perubahan status lewat PengaduanService. Pengaduan yang sudah selesai terkunci: tidak bisa diubah atau dibuka lagi.
 */
class ic_pengaduan extends Model
{
    public const BARU = 'baru';
    public const DIPROSES = 'diproses';
    public const SELESAI = 'selesai';

    protected $table = 'ic_pengaduan';
    protected $primaryKey = 'id_pengaduan';

    protected $fillable = [
        'member_id',
        'kategori',
        'event_id',
        'isi',
        'status',
        'catatan_admin',
        'kompensasi_poin',
        'kompensasi_poin_id',
        'diproses_oleh',
    ];

    /** Pengaduan yang belum selesai (dasar angka di Ringkasan dan filter anggota). */
    public static function statusTerbuka(): array
    {
        return [self::BARU, self::DIPROSES];
    }

    /** Sudah selesai = terkunci (catatan, status, dan kompensasi tidak bisa diubah lagi). */
    public function terkunci(): bool
    {
        return $this->status === self::SELESAI;
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(member::class, 'member_id', 'id_member');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(ic_event::class, 'event_id', 'id_event');
    }

    public function labelKategori(): string
    {
        return (string) config('inner_circle.pengaduan.kategori.' . $this->kategori, $this->kategori);
    }

    public function labelStatus(): string
    {
        return (string) config('inner_circle.pengaduan.status.' . $this->status . '.label', $this->status);
    }
}