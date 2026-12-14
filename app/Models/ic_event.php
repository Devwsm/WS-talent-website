<?php

namespace App\Models;

use App\Casts\TokenAcara;
use App\Services\InnerCircle\IcAturan;
use App\Services\InnerCircle\IcPilihan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Jadwal acara WS Inner Circle + token QR check-in.
 *
 * Properti turunan (`status_waktu`, `bisa_checkin`, `jendela_buka`, `jendela_tutup`) dihitung dari
 * `now()` saat dibaca, jadi tidak butuh cron. `sudah_checkin` bukan kolom: controller anggota
 * mengisinya per anggota lewat setAttribute().
 */
class ic_event extends Model
{
    public const HURUF_TOKEN = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    protected $table = 'ic_events';
    protected $primaryKey = 'id_event';

    protected $fillable = [
        'kode',
        'tanggal',
        'kota',
        'venue',
        'tipe',
        'sumber',
        'bit_id',
        'bit_url',
        'disinkron_pada',
        'token',
        'token_dibuat_pada',
        'jendela_mulai',
        'jendela_selesai',
        'lokasi_lat',
        'lokasi_lng',
        'lokasi_radius',
        'lokasi_sumber',
        'lokasi_diatur_oleh',
        'lokasi_diatur_pada',
        'username_acara',
        'sandi_acara',
        'kuota_gl',
        'mode_gl',
        'undian_pada',
        'status_undian',
        'undian_selesai_pada',
        'poin_gl',
        'poin_mandiri',
        'poster',
        'deskripsi',
        'petunjuk_masuk',
        'tampil_anggota',
    ];

    /** Sistem GL acara: undian acak (bawaan) atau rebutan (first come, first served). Lihat config inner_circle.gl. */
    public const MODE_UNDIAN = 'undian';
    public const MODE_REBUTAN = 'rebutan';

    /** Status undian GL: belum dijalankan | ditunda admin | tertunda (data belum lengkap) | selesai (hasil terkunci). */
    public const UNDIAN_BELUM = 'belum';
    public const UNDIAN_DITUNDA = 'ditunda';
    public const UNDIAN_TERTUNDA = 'tertunda';
    public const UNDIAN_SELESAI = 'selesai';

    protected $hidden = ['token', 'sandi_acara'];

    /**
     * Sesaat sebelum acara dihapus, ringkasannya (kode, tanggal, venue, kota) disalin ke semua pendaftaran GL-nya.
     * Kunci asing `ic_gl_antrean.event_id` nullOnDelete, jadi barisnya tetap ada dan Riwayat aktivitas anggota
     * masih bisa menampilkan GL gratis itu. Username dan sandi acara sengaja tidak disalin.
     */
    protected static function booted(): void
    {
        static::deleting(function (ic_event $event) {
            ic_gl_antrean::query()->where('event_id', $event->getKey())->update([
                'event_kode' => $event->kode,
                'event_tanggal' => $event->tanggal?->toDateString(),
                'event_venue' => $event->venue,
                'event_kota' => $event->kota,
            ]);
        });
    }

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'token' => TokenAcara::class,
            'disinkron_pada' => 'datetime',
            'token_dibuat_pada' => 'datetime',
            'jendela_mulai' => 'datetime',
            'jendela_selesai' => 'datetime',
            'lokasi_lat' => 'float',
            'lokasi_lng' => 'float',
            'lokasi_radius' => 'integer',
            'lokasi_diatur_pada' => 'datetime',
            // Sandi acara terenkripsi seperti token; sandi yang tidak terbaca (APP_KEY berbeda) jadi null, bukan galat.
            'sandi_acara' => TokenAcara::class,
            'kuota_gl' => 'integer',
            'undian_pada' => 'datetime',
            'undian_selesai_pada' => 'datetime',
            'poin_gl' => 'integer',
            'poin_mandiri' => 'integer',
            'tampil_anggota' => 'boolean',
        ];
    }

    /**
     * Pilihan filter bulan dari tanggal acara yang ada: '2026-10' => 'Oktober 2026', urut naik. Bukan daftar tetap,
     * jadi acara tahun berikutnya otomatis ikut bisa difilter.
     *
     * @return \Illuminate\Support\Collection<string, string>
     */
    public static function pilihanBulan(bool $hanyaTampilDiAnggota = false): \Illuminate\Support\Collection
    {
        return static::query()
            ->when($hanyaTampilDiAnggota, fn($q) => $q->tampilDiAnggota())
            ->pluck('tanggal')
            ->map(fn($t) => Carbon::parse($t)->format('Y-m'))
            ->unique()
            ->sort()
            ->mapWithKeys(fn($ym) => [$ym => Carbon::createFromFormat('Y-m-d', $ym . '-01')->locale('id')->translatedFormat('F Y')]);
    }

    /** Acara pada satu bulan; $ym berformat '2026-10' dan harus sudah divalidasi lewat pilihanBulan(). */
    public function scopeDiBulan($query, string $ym)
    {
        $awal = Carbon::createFromFormat('Y-m-d', $ym . '-01')->startOfMonth();

        return $query->whereBetween('tanggal', [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()]);
    }

    /** Acara ini punya titik lokasi, jadi check-in hanya sah dari dalam radiusnya. */
    /**
     * Tanggal paling awal (format Y-m-d) yang acaranya BELUM dianggap berlalu. Acara dengan tanggal lebih awal dari ini
     * sudah berlalu: tidak bisa dibuka anggota dan tersembunyi otomatis dari daftar. Diberi kelonggaran 12 jam, karena
     * check-in klub bisa lewat tengah malam (acara kemarin tetap tampil sampai tengah hari).
     */
    public static function batasBerlalu(): string
    {
        return now()->subHours(12)->toDateString();
    }

    /**
     * Acara yang tampil di daftar anggota: yang dipaksa tampil admin, ditambah yang belum diatur (otomatis) dan
     * belum berlalu (lihat batasBerlalu). Acara yang sudah lewat tersembunyi sendiri.
     */
    public function scopeTampilDiAnggota($query)
    {
        return $query->where(function ($w) {
            $w->where('tampil_anggota', true)
                ->orWhere(fn($x) => $x->whereNull('tampil_anggota')
                    ->whereDate('tanggal', '>=', static::batasBerlalu()));
        });
    }

    /** Kebalikan scopeTampilDiAnggota: acara yang disembunyikan admin, atau tersembunyi sendiri karena sudah lewat. */
    public function scopeTersembunyi($query)
    {
        return $query->where(function ($w) {
            $w->where('tampil_anggota', false)
                ->orWhere(fn($x) => $x->whereNull('tampil_anggota')
                    ->whereDate('tanggal', '<', static::batasBerlalu()));
        });
    }

    /** Acara yang tanggalnya jatuh di bulan kalender sebelum bulan ini (apa pun status tampilnya). */
    public function scopeBulanLalu($query)
    {
        return $query->diBulan(now()->subMonthNoOverflow()->format('Y-m'));
    }

    /** Acara yang lebih lama dari bulan lalu (dua bulan lalu dan sebelumnya): sasaran hapus otomatis. */
    public function scopeLewatDuaBulan($query)
    {
        return $query->whereDate('tanggal', '<', now()->subMonthNoOverflow()->startOfMonth()->toDateString());
    }

    /**
     * Tanggal acara ini mulai terhapus otomatis: awal bulan kedua setelah bulan acara (acara Des 2026 → 1 Feb 2027).
     * Sama dengan aturan scopeLewatDuaBulan; dipakai untuk himbauan batas tinjau di halaman Pemeriksaan.
     */
    protected function tanggalHapusOtomatis(): Attribute
    {
        return Attribute::get(fn() => $this->tanggal->copy()->startOfMonth()->addMonthsNoOverflow(2));
    }

    protected function tampilDiAnggota(): Attribute
    {
        return Attribute::get(fn() => $this->tampil_anggota ?? ! $this->sudah_berlalu);
    }

    /** 'tampil', 'sembunyi_manual' (admin), atau 'sembunyi_otomatis' (acaranya sudah lewat). */
    protected function statusTampil(): Attribute
    {
        return Attribute::get(function () {
            if ($this->tampil_di_anggota) {
                return 'tampil';
            }

            return $this->tampil_anggota === false ? 'sembunyi_manual' : 'sembunyi_otomatis';
        });
    }

    /** Balik tampil/sembunyi. Bila hasilnya sama dengan aturan otomatis, kembali ke otomatis (null). */
    public function balikTampilAnggota(): void
    {
        $otomatis = ! $this->sudah_berlalu;
        $tujuan = ! $this->tampil_di_anggota;

        $this->forceFill(['tampil_anggota' => $tujuan === $otomatis ? null : $tujuan])->save();
    }

    /** Check-in sedang terbuka sekarang (acaranya bisa check-in dan jendelanya berjalan). */
    protected function checkinDibuka(): Attribute
    {
        return Attribute::get(fn() => $this->bisa_checkin && $this->dalamJendela());
    }

    protected function lokasiAktif(): Attribute
    {
        return Attribute::get(fn() => $this->lokasi_lat !== null && $this->lokasi_lng !== null);
    }

    /** Radius yang dipakai (meter): isian petugas, atau bawaan dari config; selalu di dalam batas config. */
    protected function radiusEfektif(): Attribute
    {
        return Attribute::get(function () {
            $cfg = config('inner_circle.lokasi');
            $radius = $this->lokasi_radius ?: app(IcAturan::class)->radiusBawaan();

            return max((int) $cfg['radius_min_m'], min((int) $cfg['radius_maks_m'], $radius));
        });
    }

    /** Token acak 12 karakter (tanpa huruf/angka yang mudah tertukar), mis. WS-7K2MQ9XH4TBD. */
    public static function buatToken(): string
    {
        $huruf = self::HURUF_TOKEN;
        $token = '';
        for ($i = 0; $i < 12; $i++) {
            $token .= $huruf[random_int(0, strlen($huruf) - 1)];
        }

        return 'WS-' . $token;
    }

    /**
     * Token tersimpan tetapi tidak bisa dibuka: hampir selalu karena APP_KEY di server berbeda dari saat token dibuat.
     * QR acara ini tidak bisa dibuat sampai tokennya diganti (dashboard: Acara & QR, tombol Perbaiki token).
     */
    public function tokenRusak(): bool
    {
        return filled($this->attributes['token'] ?? null) && $this->token === null;
    }

    /** Alamat poster di disk publik, atau null bila belum diunggah atau berkasnya hilang. */
    protected function posterUrl(): Attribute
    {
        return Attribute::get(fn() => filled($this->poster) && Storage::disk('public')->exists($this->poster)
            ? Storage::url($this->poster)
            : null);
    }

    /** Event privat dan event tanpa venue tampil di jadwal tetapi tidak bisa dipakai check-in. */
    protected function bisaCheckin(): Attribute
    {
        return Attribute::get(fn() => $this->tipe !== 'private' && filled($this->venue));
    }

    /**
     * Acara sudah berlalu dan tidak boleh dibuka lagi oleh anggota (halaman acara dan Kartu GL). Batasnya sama dengan
     * GL aktif di Beranda: tanggal acara lebih awal dari 12 jam yang lalu, karena check-in klub bisa lewat tengah malam.
     * Riwayat GL tetap tampil di Riwayat aktivitas sebagai catatan, tanpa tautan.
     */
    protected function sudahBerlalu(): Attribute
    {
        return Attribute::get(fn() => $this->tanggal->toDateString() < static::batasBerlalu());
    }

    /** lewat | hari_ini | akan_datang, menurut tanggal show (zona Asia/Jakarta). */
    protected function statusWaktu(): Attribute
    {
        return Attribute::get(function () {
            if ($this->tanggal->isToday()) {
                return 'hari_ini';
            }

            return $this->tanggal->isPast() ? 'lewat' : 'akan_datang';
        });
    }

    /**
     * Bawaan: aturan jendela dari CMS (cadangan config: tanggal show pukul 22.00 WIB). Bisa diganti per acara lewat
     * kolom jendela_mulai. Lihat IcAturan: mengubah bawaan tidak menggeser acara yang sudah ada.
     */
    protected function jendelaBuka(): Attribute
    {
        return Attribute::get(fn() => $this->jendela_mulai ?? app(IcAturan::class)->bukaUntuk($this->tanggal));
    }

    /** Bawaan: aturan jendela dari CMS (cadangan config: H+1 pukul 04.00 WIB, karena show klub selesai lewat tengah malam). */
    protected function jendelaTutup(): Attribute
    {
        return Attribute::get(fn() => $this->jendela_selesai ?? app(IcAturan::class)->tutupUntuk($this->tanggal));
    }

    /**
     * Keadaan check-in untuk lembar check-in anggota: siap | belum | tutup | sudah.
     * `sudah` dibaca dari properti `sudah_checkin` yang diisi controller per anggota (bukan kolom).
     */
    public function statusCheckin(?Carbon $sekarang = null): string
    {
        $sekarang ??= now();

        if ($this->getAttribute('sudah_checkin')) {
            return 'sudah';
        }
        if ($sekarang->lessThan($this->jendela_buka)) {
            return 'belum';
        }

        return $sekarang->greaterThan($this->jendela_tutup) ? 'tutup' : 'siap';
    }

    /** Kalimat siap tampil untuk tiap keadaan check-in. */
    public function pesanCheckin(string $status): string
    {
        $format = fn(Carbon $w) => $w->locale('id')->translatedFormat('D, j M Y \p\u\k\u\l H.i') . ' WIB';

        return match ($status) {
            'sudah' => 'Kamu sudah check-in di acara ini. Poin acara hanya diberikan sekali.',
            'belum' => 'Check-in belum dibuka. Dibuka ' . $format($this->jendela_buka) . '.',
            'tutup' => 'Check-in acara ini sudah ditutup.',
            default => 'Check-in dibuka sampai ' . $format($this->jendela_tutup) . '.',
        };
    }

    /**
     * Atribut data-* yang dibaca JavaScript untuk mengisi lembar check-in tanpa memuat ulang halaman.
     * Titik lokasi acara sengaja TIDAK ikut: anggota hanya tahu apakah lokasinya diperiksa, bukan di mana titiknya.
     *
     * @return array<string, string>
     */
    public function atributCheckin(): array
    {
        $tipe = app(IcPilihan::class)->tipeEvent()[$this->tipe] ?? null;

        return [
            'data-kode' => (string) $this->kode,
            'data-venue' => (string) $this->venue,
            'data-kota' => (string) $this->kota,
            'data-tanggal' => $this->tanggal->locale('id')->translatedFormat('D, j M Y'),
            'data-tipe' => (string) ($tipe['label'] ?? ''),
            'data-status' => $this->statusCheckin(),
            'data-pesan' => $this->pesanCheckin($this->statusCheckin()),
            'data-lokasi' => $this->lokasi_aktif ? '1' : '0',
        ];
    }

    /** Apakah jendela check-in sedang terbuka pada waktu $sekarang (bawaan: saat ini). */
    public function dalamJendela(?Carbon $sekarang = null): bool
    {
        $sekarang ??= now();

        return $sekarang->greaterThanOrEqualTo($this->jendela_buka)
            && $sekarang->lessThanOrEqualTo($this->jendela_tutup);
    }

    public function poin(): HasMany
    {
        return $this->hasMany(ic_poin::class, 'event_id', 'id_event');
    }

    /** Jam "HH:MM" dari config inner_circle.gl.{kunci} dipasang ke tanggal acara (hari H, WIB). */
    private function jamHariH(string $kunci): Carbon
    {
        [$jam, $menit] = array_map('intval', explode(':', (string) config('inner_circle.gl.' . $kunci)));

        return $this->tanggal->copy()->setTime($jam, $menit);
    }

    /**
     * Waktu undian GL (dan penguncian rebutan): hari H pukul 18.00 WIB. DITANAM di sistem (config inner_circle.gl),
     * tidak diisi per acara; kolom `undian_pada` tidak dipakai lagi. Acara baru otomatis punya jadwal.
     */
    protected function undianEfektif(): Attribute
    {
        return Attribute::get(fn() => $this->jamHariH('undian_jam'));
    }

    /** GL acara ini memakai sistem rebutan (first come, first served), bukan undian. */
    protected function glRebutan(): Attribute
    {
        return Attribute::get(fn() => $this->mode_gl === self::MODE_REBUTAN);
    }

    /** Label sistem GL ('Undian' atau 'Rebutan') untuk tampilan. */
    protected function modeGlLabel(): Attribute
    {
        return Attribute::get(fn() => ic_mode_gl_label($this->gl_rebutan ? self::MODE_REBUTAN : self::MODE_UNDIAN));
    }

    /**
     * Status GL untuk staf CMS. Rebutan yang belum dikunci dibaca dari jam: belum dibuka, sedang dibuka, atau
     * menunggu dikunci (jam tutup sudah lewat, kunci otomatis jalan sebentar lagi). Selain itu dari istilah ic_gl_kata().
     * $panjang = versi dengan keterangan, dipakai di dialog Atur acara.
     */
    public function statusGlLabel(?Carbon $sekarang = null, bool $panjang = false): string
    {
        if ($this->gl_rebutan && $this->status_undian === self::UNDIAN_BELUM) {
            $sekarang ??= now();

            return match (true) {
                $sekarang->lt($this->antrean_buka_pada) => 'Belum dibuka',
                $sekarang->lt($this->antrean_tutup_pada) => 'Sedang dibuka',
                default => 'Menunggu dikunci',
            };
        }

        $kata = ic_gl_kata($this->mode_gl);

        return ($kata[$panjang ? 'status_panjang' : 'status'][$this->status_undian] ?? null) ?: (string) $this->status_undian;
    }

    /** Antrean GL mulai menerima anggota: rebutan hari H 16.00 WIB; undian terbuka sejak acara dibuat (null). */
    protected function antreanBukaPada(): Attribute
    {
        return Attribute::get(fn() => $this->gl_rebutan ? $this->jamHariH('rebutan_buka') : null);
    }

    /** Rebutan: "Rab, 9 Des · 16.00" (hari, tanggal, bulan, jam buka) untuk tombol dan lencana; null bila bukan rebutan. */
    protected function antreanBukaSingkat(): Attribute
    {
        return Attribute::get(function () {
            $buka = $this->antrean_buka_pada;

            return $buka ? $buka->locale('id')->translatedFormat('D, j M') . ' · ' . $buka->format('H.i') : null;
        });
    }

    /** Rebutan: "Rabu, 9 Des 2026 pukul 16.00 WIB" untuk kalimat penjelasan; null bila bukan rebutan. */
    protected function antreanBukaLengkap(): Attribute
    {
        return Attribute::get(function () {
            $buka = $this->antrean_buka_pada;

            return $buka ? $buka->locale('id')->translatedFormat('l, j M Y \p\u\k\u\l H.i') . ' WIB' : null;
        });
    }

    /** Antrean GL ditutup: undian hari H 17.30 WIB (30 menit sebelum undian), rebutan hari H 18.00 WIB. */
    protected function antreanTutupPada(): Attribute
    {
        return Attribute::get(fn() => $this->jamHariH($this->gl_rebutan ? 'rebutan_tutup' : 'undian_tutup_antri'));
    }

    /**
     * Hasil GL (Kartu GL, status menang, email kartu) baru terbuka untuk anggota pada hari H pukul 21.00 WIB, untuk
     * kedua sistem, supaya username dan sandi acara tidak tersebar sebelum waktunya.
     */
    protected function hasilDibukaPada(): Attribute
    {
        return Attribute::get(fn() => $this->jamHariH('hasil_dibuka'));
    }

    /** Undian/penguncian sudah selesai DAN jam pengumuman hasil sudah tiba. */
    public function hasilTerbuka(?Carbon $sekarang = null): bool
    {
        $sekarang ??= now();

        return $this->status_undian === self::UNDIAN_SELESAI && $sekarang->greaterThanOrEqualTo($this->hasil_dibuka_pada);
    }

    /** Acara ini punya antrean GL (kuota diisi dan lebih dari nol). */
    protected function punyaGl(): Attribute
    {
        return Attribute::get(fn() => ($this->kuota_gl ?? 0) > 0);
    }

    /** Data yang dibutuhkan pemenang sudah lengkap: kuota, username, dan sandi acara terisi (sandi harus terbaca). */
    public function glLengkap(): bool
    {
        return $this->punya_gl && filled($this->username_acara) && filled($this->sandi_acara);
    }

    /** Sandi tersimpan tetapi tidak bisa dibuka (APP_KEY berbeda); admin perlu mengisinya ulang. */
    public function sandiRusak(): bool
    {
        return filled($this->attributes['sandi_acara'] ?? null) && $this->sandi_acara === null;
    }

    /** Pendaftar antrean GL acara ini. */
    public function antreanGl(): HasMany
    {
        return $this->hasMany(ic_gl_antrean::class, 'event_id', 'id_event');
    }
}