<?php

namespace App\Models;

use App\Services\InnerCircle\EmailService;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Anggota WS Inner Circle. Dipakai guard `member` (config/auth.php).
 * Akun admin CMS tetap di model `account` dan tidak berhubungan dengan model ini.
 */
class member extends Authenticatable
{
    protected $table = 'members';
    protected $primaryKey = 'id_member';

    /** Cara anggota pertama kali mendaftar (kolom `daftar_via`). Tidak ikut fillable: diisi eksplisit oleh kode pendaftaran. */
    public const VIA_MANUAL = 'manual';
    public const VIA_GOOGLE = 'google';

    protected $fillable = [
        'nama',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** Sama dengan default kolom: anggota yang baru dibuat langsung punya 0 poin di memori, bukan null. */
    protected $attributes = [
        'poin_total' => 0,
        'sesi_versi' => 0,
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'email_verified_at' => 'datetime',
            'sesi_versi' => 'integer',
            'poin_total' => 'integer',
            // Terakhir membuka tab Pengumuman / Galeri di Komunitas (dasar lencana belum dibaca).
            'pengumuman_dibaca_pada' => 'datetime',
            'galeri_dibaca_pada' => 'datetime',
            // Akun dinonaktifkan admin (kosong = aktif).
            'diblokir_pada' => 'datetime',
            // Persetujuan Kebijakan Privasi saat mendaftar (kosong untuk anggota yang daftar sebelum 21 Nov 2026).
            'privasi_disetujui_pada' => 'datetime',
            // Alias hasil withMax() di tab Anggota dashboard.
            'terakhir_checkin' => 'datetime',
            // Kunci data diri (domisili, no_wa, pekerjaan) yang sudah pernah memberi poin; tiap data hanya sekali.
            'profil_poin_dapat' => 'array',
        ];
    }

    /** Data diri tambahan ini sudah terisi lengkap? Kunci: domisili | no_wa | pekerjaan. */
    public function dataDiriTerisi(string $kunci): bool
    {
        return match ($kunci) {
            'domisili' => filled($this->domisili),
            'no_wa' => filled($this->no_wa),
            'pekerjaan' => filled($this->pekerjaan_jenis) && filled($this->pekerjaan_detail),
            default => false,
        };
    }

    /** Label kegiatan utama ("Kuliah", "Bekerja"...), kosong bila belum diisi atau pilihannya sudah dihapus dari config. */
    protected function pekerjaanLabel(): Attribute
    {
        return Attribute::get(fn() => config('inner_circle.data_diri.kegiatan.' . $this->pekerjaan_jenis . '.label'));
    }

    /**
     * Dipanggil broker kata sandi `members` saat anggota meminta tautan atur ulang.
     * Email dikirim dengan format Inner Circle (EmailService), bukan notifikasi bawaan Laravel.
     */
    public function sendPasswordResetNotification($token): void
    {
        app(EmailService::class)->kirimResetSandi($this, (string) $token);
    }

    /** Avatar bawaan selama anggota belum mengunggah foto (kolom `avatar`, Fase 6): emoji seperti di prototype. */
    protected function avatarEmoji(): Attribute
    {
        return Attribute::get(fn() => '😎');
    }

    /** Akun sedang dinonaktifkan admin? Anggota ini tidak bisa masuk dan sesinya berakhir. */
    public function diblokir(): bool
    {
        return $this->diblokir_pada !== null;
    }

    /** Nama lain untuk created_at supaya view memakai istilah yang sama dengan data contoh. */
    protected function bergabungPada(): Attribute
    {
        return Attribute::get(fn() => $this->created_at);
    }

    public function poin(): HasMany
    {
        return $this->hasMany(ic_poin::class, 'member_id', 'id_member');
    }

    public function pengaduan(): HasMany
    {
        return $this->hasMany(ic_pengaduan::class, 'member_id', 'id_member');
    }

    public function klaim(): HasMany
    {
        return $this->hasMany(ic_claim::class, 'member_id', 'id_member');
    }

    public function kenangan(): HasMany
    {
        return $this->hasMany(ic_memory::class, 'member_id', 'id_member');
    }
}