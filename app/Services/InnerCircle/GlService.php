<?php

namespace App\Services\InnerCircle;

use App\Models\ic_event;
use App\Models\ic_gl_antrean;
use App\Models\ic_poin;
use App\Models\member;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Sisi anggota untuk GL gratis: ikut antrean, keluar antrean, keadaan tombol, dan kartu GL pemenang.
 *
 * Satu pendaftaran per anggota per acara (kunci unik event_id + member_id). Antrean ditutup oleh waktu undian
 * (bawaan hari H pukul 18.00 WIB) atau oleh hasil undian; mengundi sendiri ada di UndianService.
 */
class GlService
{
    /** Nama acara untuk kartu dan email: venue, ditambah kota bila ada. */
    public static function namaAcara(ic_event $event): string
    {
        return trim((string) $event->venue . (filled($event->kota) ? ', ' . $event->kota : '')) ?: (string) $event->kode;
    }

    /**
     * Antrean sudah tertutup? Setelah undian selesai atau tertunda: tertutup. Ditunda admin: tetap terbuka (belum ada
     * undian yang akan jalan). Selain itu menurut waktu undian acara.
     */
    public function antreanTutup(ic_event $event, ?Carbon $sekarang = null): bool
    {
        $sekarang ??= now();

        return match ($event->status_undian) {
            ic_event::UNDIAN_SELESAI, ic_event::UNDIAN_TERTUNDA => true,
            ic_event::UNDIAN_DITUNDA => false,
            default => $sekarang->greaterThanOrEqualTo($event->undian_efektif),
        };
    }

    /** Alasan anggota ini belum bisa ikut antrean acara itu, atau null bila boleh. */
    public function alasanTidakBisaAntri(member $anggota, ic_event $event, ?Carbon $sekarang = null): ?string
    {
        if (! $event->punya_gl) {
            return 'Acara ini tidak punya antrean GL gratis.';
        }
        if ($anggota->diblokir()) {
            return 'Akunmu sedang dinonaktifkan, jadi belum bisa ikut antrean GL.';
        }
        if ($anggota->email_verified_at === null) {
            return 'Verifikasi emailmu dulu untuk ikut antrean GL.';
        }
        if ($this->antreanTutup($event, $sekarang)) {
            return 'Antrean GL untuk acara ini sudah ditutup.';
        }

        return null;
    }

    /** Ikut antrean. Mengulang tidak membuat pendaftaran kedua. */
    public function antri(member $anggota, ic_event $event, ?Carbon $sekarang = null): ic_gl_antrean
    {
        if ($alasan = $this->alasanTidakBisaAntri($anggota, $event, $sekarang)) {
            throw new GlGagal($alasan);
        }

        $kunci = ['event_id' => $event->getKey(), 'member_id' => $anggota->getKey()];

        try {
            return ic_gl_antrean::query()->firstOrCreate($kunci, ['status' => ic_gl_antrean::ANTRI]);
        } catch (UniqueConstraintViolationException) {
            // Dua ketukan hampir bersamaan: yang kedua cukup memakai baris yang sudah dibuat yang pertama.
            return ic_gl_antrean::query()->where($kunci)->firstOrFail();
        }
    }

    /** Keluar antrean selama antrean belum ditutup. Pemenang dan yang sudah diundi tidak bisa keluar. */
    public function keluar(member $anggota, ic_event $event, ?Carbon $sekarang = null): void
    {
        if ($this->antreanTutup($event, $sekarang)) {
            throw new GlGagal('Antrean GL sudah ditutup, jadi tidak bisa keluar lagi.');
        }

        ic_gl_antrean::query()
            ->where('event_id', $event->getKey())
            ->where('member_id', $anggota->getKey())
            ->where('status', ic_gl_antrean::ANTRI)
            ->delete();
    }

    /**
     * Keadaan GL anggota di acara itu, untuk tombol dan kartu di halaman detail acara:
     * tidak_ada | buka | antri | ditutup | tertunda | menang | tidak_terpilih.
     */
    public function statusAnggota(member $anggota, ic_event $event, ?Carbon $sekarang = null): string
    {
        if (! $event->punya_gl) {
            return 'tidak_ada';
        }

        $baris = ic_gl_antrean::query()
            ->where('event_id', $event->getKey())
            ->where('member_id', $anggota->getKey())
            ->first();
        $tutup = $this->antreanTutup($event, $sekarang);

        if ($baris === null) {
            return $tutup ? 'ditutup' : 'buka';
        }

        return match ($baris->status) {
            ic_gl_antrean::MENANG => 'menang',
            ic_gl_antrean::TIDAK_TERPILIH => 'tidak_terpilih',
            default => $tutup ? 'tertunda' : 'antri',
        };
    }

    /**
     * Isi kartu GL, hanya untuk pemenang setelah undian selesai (selain itu null). Sandi acara hanya keluar lewat
     * sini, jadi tidak pernah dikirim ke anggota yang belum berhak.
     *
     * @return array{anggota: string, kode_member: string, acara: string, tanggal: string, username: string, sandi: string, petunjuk: ?string}|null
     */
    /**
     * Data tiket untuk halaman riwayat GL: tampilan sama dengan Kartu GL, tetapi bisa dibuat dari catatan antrean saja,
     * jadi tetap ada setelah acara berlalu atau dihapus (kesan mengumpulkan tiket). Username dan sandi acara hanya ikut
     * selama acaranya masih berjalan; tiket acara yang sudah selesai tampil tanpa akses.
     *
     * @return array<string, mixed>
     */
    public function tiket(member $anggota, ic_gl_antrean $baris): array
    {
        $event = $baris->event;
        $menang = $baris->status === ic_gl_antrean::MENANG;
        // Acara dianggap selesai bila sudah dihapus, sudah lewat harinya, atau sudah melewati batas buka (ic_event::sudah_berlalu).
        $selesai = ! $event || $event->sudah_berlalu || $event->status_waktu === 'lewat';

        $tiket = [
            'anggota' => (string) $anggota->nama,
            'kode_member' => (string) $anggota->kode_member,
            'acara' => $event
                ? self::namaAcara($event)
                : (trim((string) $baris->event_venue . (filled($baris->event_kota) ? ', ' . $baris->event_kota : '')) ?: (string) ($baris->event_kode ?? 'Acara')),
            'tanggal' => $baris->acara_tanggal?->locale('id')->translatedFormat('l, j F Y') ?? '-',
            'username' => null,
            'sandi' => null,
            'petunjuk' => null,
            'terbuka' => false,
            'lencana' => match ($baris->status) {
                ic_gl_antrean::MENANG => 'GL gratis',
                ic_gl_antrean::TIDAK_TERPILIH => 'Tidak terpilih',
                default => 'Dalam antrean',
            },
            'status_label' => match ($baris->status) {
                ic_gl_antrean::MENANG => 'Menang GL',
                ic_gl_antrean::TIDAK_TERPILIH => 'Tidak terpilih',
                default => 'Dalam antrean',
            },
            'status_acara' => match (true) {
                $selesai => 'Sudah selesai',
                $event->status_waktu === 'hari_ini' => 'Hari ini',
                default => 'Akan datang',
            },
            'catatan_tutup' => match (true) {
                $menang && ! $selesai => 'Kamu terpilih GL gratis. Kartu GL-mu belum bisa ditampilkan karena data akses acara belum lengkap. Tim WSM akan mengabari lewat email dan halaman ini.',
                $menang => 'Acara ini sudah selesai. Tiket GL gratismu tetap tersimpan di riwayat sebagai kenang-kenangan.',
                $baris->status === ic_gl_antrean::TIDAK_TERPILIH => 'Kamu belum terpilih GL gratis untuk acara ini. Catatannya tetap tersimpan di riwayat.',
                ! $selesai => 'Kamu masih dalam antrean GL. Hasil undian diumumkan ' . $event->undian_efektif->locale('id')->translatedFormat('D, j M \\p\\u\\k\\u\\l H.i') . ' WIB.',
                default => 'Catatan antreanmu untuk acara ini tersimpan di riwayat.',
            },
        ];

        if ($menang && $event && ! $event->sudah_berlalu && ($kartu = $this->kartu($anggota, $event))) {
            // Info check-in untuk tombol di popup tiket: pemenang yang masih dalam waktu acara bisa check-in dari riwayat
            // maupun dari halaman acara (tombolnya membuka pemindai QR di halaman acara).
            $event->setAttribute('sudah_checkin', ic_poin::query()
                ->where('member_id', $anggota->getKey())
                ->where('event_id', $event->getKey())
                ->exists());
            $statusCheckin = $event->statusCheckin();
            $kartu['checkin'] = [
                'status' => $statusCheckin,
                'label' => match ($statusCheckin) {
                    'sudah' => 'Sudah check-in',
                    'belum' => 'Check-in dibuka ' . $event->jendela_buka->locale('id')->translatedFormat('j M H.i'),
                    'tutup' => 'Check-in ditutup',
                    default => 'Pindai QR acara',
                },
                'poin' => app(CheckinService::class)->poinUntuk($event, true),
                'url' => route('ic.acara.detail', $event->kode) . '?pindai=1',
            ];

            return $kartu + ['terbuka' => true, 'lencana' => 'GL gratis'] + $tiket;
        }

        return $tiket;
    }

    public function kartu(member $anggota, ic_event $event): ?array
    {
        if ($event->status_undian !== ic_event::UNDIAN_SELESAI) {
            return null;
        }

        $menang = ic_gl_antrean::query()
            ->where('event_id', $event->getKey())
            ->where('member_id', $anggota->getKey())
            ->where('status', ic_gl_antrean::MENANG)
            ->exists();

        if (! $menang || ! filled($event->username_acara) || ! filled($event->sandi_acara)) {
            return null;
        }

        return [
            'anggota' => (string) $anggota->nama,
            'kode_member' => (string) $anggota->kode_member,
            'acara' => self::namaAcara($event),
            'tanggal' => $event->tanggal->locale('id')->translatedFormat('l, j F Y'),
            'username' => (string) $event->username_acara,
            'sandi' => (string) $event->sandi_acara,
            'petunjuk' => $event->petunjuk_masuk,
        ];
    }
}