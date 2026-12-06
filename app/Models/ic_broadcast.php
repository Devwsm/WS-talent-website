<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use App\Services\InnerCircle\IcGame;
use Illuminate\Support\Facades\Route;

/**
 * Satu pengumuman resmi WSM untuk anggota. Bentuk propertinya sama dengan data contoh Fase 2-3,
 * jadi komponen `pengumuman-unggulan` dan `item-pengumuman` dipakai apa adanya (anggota dan preview CMS).
 */
class ic_broadcast extends Model
{
    protected $table = 'ic_broadcasts';
    protected $primaryKey = 'id_broadcast';

    protected $fillable = [
        'judul',
        'isi',
        'tag',
        'ikon',
        'warna',
        'cta_label',
        'cta_tujuan',
        'cta_param',
        'unggulan',
        'terbit_pada',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'unggulan' => 'boolean',
            'aktif' => 'boolean',
            'terbit_pada' => 'date',
        ];
    }

    /**
     * Yang sudah boleh dilihat anggota: aktif dan tanggal terbitnya sudah tiba (zona Asia/Jakarta).
     * whereDate, bukan perbandingan teks, supaya benar untuk MySQL maupun SQLite (tes).
     */
    public function scopeTayang(Builder $query): Builder
    {
        return $query->where('aktif', true)->whereDate('terbit_pada', '<=', today()->toDateString());
    }

    /** Terjadwal: tanggal terbitnya belum tiba, jadi belum tampil ke anggota. */
    protected function terjadwal(): Attribute
    {
        return Attribute::get(fn() => $this->terbit_pada !== null && $this->terbit_pada->gt(today()));
    }

    /** Tombol tampil hanya bila tujuannya bukan `tanpa` dan teks tombolnya terisi. */
    protected function ctaAktif(): Attribute
    {
        return Attribute::get(fn() => $this->cta_tujuan !== 'tanpa' && filled($this->cta_label));
    }

    /**
     * Alamat tujuan tombol, atau null bila pengumuman tanpa tombol. Tujuan yang sudah tidak berlaku (route dihapus,
     * acara sudah dihapus atau berlalu, game dimatikan, link tidak aman) jatuh ke halaman yang masih ada, bukan error.
     */
    protected function ctaUrl(): Attribute
    {
        return Attribute::get(function () {
            $tujuan = (string) $this->cta_tujuan;

            return match (true) {
                $tujuan === 'tanpa' => null,
                $tujuan === 'tautan' => self::alamatAman($this->cta_param) ?? route('ic.komunitas'),
                $tujuan === 'kenangan' => route('ic.komunitas', ['tab' => 'galeri']),
                $tujuan === 'acara' => $this->urlAcara(),
                $tujuan === 'ic.game' => app(IcGame::class)->aktif() ? route('ic.game') : route('ic.komunitas'),
                Route::has($tujuan) => route($tujuan),
                default => route('ic.komunitas'),
            };
        });
    }

    /** Link sendiri yang mengarah ke luar situs dibuka di tab baru. */
    protected function ctaEksternal(): Attribute
    {
        return Attribute::get(function () {
            if ($this->cta_tujuan !== 'tautan' || ! preg_match('#^https?://#i', (string) $this->cta_param)) {
                return false;
            }

            return strcasecmp((string) parse_url((string) $this->cta_param, PHP_URL_HOST), request()->getHost()) !== 0;
        });
    }

    private function urlAcara(): string
    {
        $event = ic_event::query()->where('kode', $this->cta_param)->first();

        if ($event && $event->bisa_checkin && $event->tampil_di_anggota && ! $event->sudah_berlalu) {
            return route('ic.acara.detail', $event->kode);
        }

        return route('ic.checkin');
    }

    /** Hanya alamat http(s) yang valid atau alamat di situs ini (diawali satu garis miring); selain itu null. */
    public static function alamatAman(?string $alamat): ?string
    {
        $alamat = trim((string) $alamat);

        if ($alamat === '' || preg_match('/\s/', $alamat)) {
            return null;
        }
        if (str_starts_with($alamat, '/') && ! str_starts_with($alamat, '//')) {
            return url($alamat);
        }

        return preg_match('#^https?://#i', $alamat) && filter_var($alamat, FILTER_VALIDATE_URL) ? $alamat : null;
    }
}