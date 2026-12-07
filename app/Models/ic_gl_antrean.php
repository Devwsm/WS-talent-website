<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu pendaftaran antrean GL gratis: unik per acara per anggota.
 *
 * status: `antri` (menunggu undian) | `menang` | `tidak_terpilih`. Baris yang menang menjadi dasar kartu GL
 * (nama anggota, nama acara, username dan sandi acara). Baris tidak dihapus setelah undian supaya hasilnya bisa diaudit.
 *
 * Bila acaranya dihapus, `event_id` menjadi kosong tetapi barisnya tetap ada sebagai riwayat anggota. Ringkasan acara
 * (`event_kode`, `event_tanggal`, `event_venue`, `event_kota`) disalin sebelum acara dihapus; bacalah lewat
 * `acara_kode`, `acara_tanggal`, `acara_venue`, `acara_kota` yang otomatis memakai data acara bila masih ada.
 */
class ic_gl_antrean extends Model
{
    public const ANTRI = 'antri';
    public const MENANG = 'menang';
    public const TIDAK_TERPILIH = 'tidak_terpilih';

    protected $table = 'ic_gl_antrean';
    protected $primaryKey = 'id_antrean';

    protected $fillable = [
        'event_id',
        'member_id',
        'event_kode',
        'event_tanggal',
        'event_venue',
        'event_kota',
        'status',
        'mode',
        'urutan_undi',
        'kartu_dikirim_pada',
        'diterima_show_pada',
    ];

    protected function casts(): array
    {
        return [
            'event_tanggal' => 'date',
            'urutan_undi' => 'integer',
            'kartu_dikirim_pada' => 'datetime',
            'diterima_show_pada' => 'datetime',
        ];
    }

    /** Acara sudah dihapus: barisnya tinggal riwayat (tanpa kartu GL dan tanpa halaman acara). */
    protected function acaraDihapus(): Attribute
    {
        return Attribute::get(fn() => $this->event_id === null);
    }

    protected function acaraKode(): Attribute
    {
        return Attribute::get(fn() => $this->event?->kode ?? $this->event_kode);
    }

    protected function acaraTanggal(): Attribute
    {
        return Attribute::get(fn() => $this->event?->tanggal ?? $this->event_tanggal);
    }

    protected function acaraVenue(): Attribute
    {
        return Attribute::get(fn() => $this->event?->venue ?? $this->event_venue);
    }

    protected function acaraKota(): Attribute
    {
        return Attribute::get(fn() => $this->event?->kota ?? $this->event_kota);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(ic_event::class, 'event_id', 'id_event');
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(member::class, 'member_id', 'id_member');
    }

    /** Sistem GL saat anggota mendaftar: `undian` atau `rebutan` (tetap tercatat walau acaranya dihapus). */
    public function rebutan(): bool
    {
        return $this->mode === ic_event::MODE_REBUTAN;
    }

    /** Nama sistem untuk Riwayat aktivitas ('Undian' atau 'Rebutan'). */
    protected function modeLabel(): Attribute
    {
        return Attribute::get(fn() => ic_mode_gl_label($this->mode));
    }

    public function menang(): bool
    {
        return $this->status === self::MENANG;
    }
}