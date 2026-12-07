<?php

namespace App\Services\InnerCircle;

use App\Models\ic_event;
use App\Models\ic_gl_antrean;
use App\Models\ic_poin;
use App\Models\member;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Sisi anggota untuk GL gratis: ikut antrean, keluar antrean, keadaan tombol, dan kartu GL pemenang.
 *
 * Satu pendaftaran per anggota per acara (kunci unik event_id + member_id). Ada dua sistem (ic_events.mode_gl):
 * - undian : antrean terbuka sampai hari H 17.30 WIB, diundi acak 18.00 WIB (UndianService).
 * - rebutan: first come, first served. Antrean dibuka hari H 16.00 sampai 18.00 WIB; selama kuota belum penuh
 *   siapa cepat dia dapat. Bila penuh anggota lain ditolak ("antrean penuh"); anggota yang batal melepas slotnya
 *   sehingga bisa diambil anggota lain. Pukul 18.00 slot dikunci jadi pemenang (UndianService).
 * Jadwal ditanam di config inner_circle.gl. Hasil kedua sistem baru terlihat anggota hari H 21.00 WIB.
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
     * undian yang akan jalan). Selain itu menurut jadwal sistem: undian tutup 17.30, rebutan tutup 18.00 (hari H).
     */
    public function antreanTutup(ic_event $event, ?Carbon $sekarang = null): bool
    {
        $sekarang ??= now();

        return match ($event->status_undian) {
            ic_event::UNDIAN_SELESAI, ic_event::UNDIAN_TERTUNDA => true,
            ic_event::UNDIAN_DITUNDA => false,
            default => $sekarang->greaterThanOrEqualTo($event->antrean_tutup_pada),
        };
    }

    /** Rebutan yang belum dibuka (sebelum hari H 16.00 WIB). Undian tidak punya jam buka, jadi selalu false. */
    public function antreanBelumBuka(ic_event $event, ?Carbon $sekarang = null): bool
    {
        $sekarang ??= now();
        $buka = $event->antrean_buka_pada;

        return $buka !== null && $sekarang->lessThan($buka) && $event->status_undian !== ic_event::UNDIAN_SELESAI;
    }

    /** Jumlah slot GL yang sedang dipegang anggota (antri atau menang) di acara itu. */
    public function slotTerisi(ic_event $event): int
    {
        return ic_gl_antrean::query()
            ->where('event_id', $event->getKey())
            ->whereIn('status', [ic_gl_antrean::ANTRI, ic_gl_antrean::MENANG])
            ->count();
    }

    /** Rebutan yang kuotanya sudah penuh sekarang. Undian tidak pernah penuh (siapa pun boleh antri, lalu diundi). */
    public function antreanPenuh(ic_event $event): bool
    {
        return $event->gl_rebutan && $event->punya_gl && $this->slotTerisi($event) >= (int) $event->kuota_gl;
    }

    /** Alasan anggota ini belum bisa ikut antrean acara itu, atau null bila boleh. */
    public function alasanTidakBisaAntri(member $anggota, ic_event $event, ?Carbon $sekarang = null): ?string
    {
        if (! $event->punya_gl) {
            return 'Acara ini tidak ada GL gratis.';
        }
        if ($anggota->diblokir()) {
            return 'Akunmu sedang nonaktif, jadi belum bisa antri GL.';
        }
        if ($anggota->email_verified_at === null) {
            return 'Verifikasi emailmu dulu untuk antri GL.';
        }
        if ($this->antreanTutup($event, $sekarang)) {
            return 'Antrean GL acara ini sudah ditutup.';
        }
        if ($this->antreanBelumBuka($event, $sekarang)) {
            return 'Rebutan GL dibuka hari H pukul ' . str_replace(':', '.', (string) config('inner_circle.gl.rebutan_buka')) . ' WIB.';
        }

        return null;
    }

    /**
     * Ikut antrean. Mengulang tidak membuat pendaftaran kedua.
     *
     * Rebutan: baris acara dikunci (lockForUpdate) selama menghitung slot dan mendaftar, jadi ratusan anggota yang
     * menekan tombol di detik yang sama tidak bisa melampaui kuota. Yang datang setelah kuota penuh ditolak dengan
     * "Antrean penuh"; slot yang dilepas anggota lain (keluar) bisa langsung diambil.
     */
    public function antri(member $anggota, ic_event $event, ?Carbon $sekarang = null): ic_gl_antrean
    {
        if ($alasan = $this->alasanTidakBisaAntri($anggota, $event, $sekarang)) {
            throw new GlGagal($alasan);
        }

        $kunci = ['event_id' => $event->getKey(), 'member_id' => $anggota->getKey()];

        try {
            return DB::transaction(function () use ($event, $kunci) {
                // Baca ulang acara di dalam kunci: mode, kuota, dan status undian yang dipakai adalah yang terbaru.
                $e = ic_event::query()->whereKey($event->getKey())->lockForUpdate()->firstOrFail();

                $sudah = ic_gl_antrean::query()->where($kunci)->first();
                if ($sudah) {
                    return $sudah;
                }

                if ($e->gl_rebutan && $this->antreanPenuh($e)) {
                    throw new GlGagal('Antrean penuh. Kuota GL sudah terisi; kalau ada yang membatalkan, slotnya bisa kamu ambil.');
                }

                return ic_gl_antrean::query()->create($kunci + [
                    'status' => ic_gl_antrean::ANTRI,
                    'mode' => $e->gl_rebutan ? ic_event::MODE_REBUTAN : ic_event::MODE_UNDIAN,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            // Dua ketukan hampir bersamaan: yang kedua cukup memakai baris yang sudah dibuat yang pertama.
            return ic_gl_antrean::query()->where($kunci)->firstOrFail();
        }
    }

    /**
     * Batalkan antrean selama antrean belum ditutup. Pemenang dan yang sudah diundi tidak bisa keluar. Di rebutan,
     * slot yang dilepas langsung bisa diambil anggota lain. Baris acara dikunci supaya pembatalan dan pendaftaran
     * yang bersamaan tidak saling menimpa hitungan slot.
     */
    public function keluar(member $anggota, ic_event $event, ?Carbon $sekarang = null): void
    {
        if ($this->antreanTutup($event, $sekarang)) {
            throw new GlGagal('Antrean GL sudah ditutup, jadi tidak bisa dibatalkan lagi.');
        }

        DB::transaction(function () use ($anggota, $event) {
            ic_event::query()->whereKey($event->getKey())->lockForUpdate()->first();

            ic_gl_antrean::query()
                ->where('event_id', $event->getKey())
                ->where('member_id', $anggota->getKey())
                ->where('status', ic_gl_antrean::ANTRI)
                ->delete();
        });
    }

    /**
     * Status satu pendaftaran GL seperti yang boleh dilihat anggota: antri | menunggu | menang | tidak_terpilih.
     * Hasil undian dan rebutan baru terbuka hari H pukul 21.00 WIB (ic_event::hasilTerbuka). Sebelum itu baris yang
     * sudah menang atau tidak terpilih tampil `menunggu`, supaya siapa yang menang tidak bocor lebih awal. Acara yang
     * sudah dihapus tidak punya jadwal lagi, jadi memakai status aslinya (hasilnya sudah lama final).
     */
    public function statusTampil(ic_gl_antrean $baris, ?Carbon $sekarang = null): string
    {
        $event = $baris->event;
        $final = in_array($baris->status, [ic_gl_antrean::MENANG, ic_gl_antrean::TIDAK_TERPILIH], true);

        if ($final && $event !== null && ! $event->hasilTerbuka($sekarang)) {
            return 'menunggu';
        }

        return $baris->status;
    }

    /**
     * Keadaan GL anggota di acara itu, untuk tombol dan kartu di halaman detail acara:
     * tidak_ada | belum_buka | buka | penuh | antri | menunggu | ditutup | tertunda | menang | tidak_terpilih.
     *
     * - belum_buka: rebutan sebelum hari H 16.00 WIB.   - penuh: rebutan, kuota terisi, anggota ini belum punya slot.
     * - menunggu : antrean sudah ditutup atau sudah diundi, hasil diumumkan hari H 21.00 WIB.
     * - tertunda : data GL acara belum lengkap saat undian, admin yang menyusulkan.
     */
    public function statusAnggota(member $anggota, ic_event $event, ?Carbon $sekarang = null): string
    {
        if (! $event->punya_gl) {
            return 'tidak_ada';
        }

        $baris = ic_gl_antrean::query()
            ->with('event')
            ->where('event_id', $event->getKey())
            ->where('member_id', $anggota->getKey())
            ->first();
        $tutup = $this->antreanTutup($event, $sekarang);

        if ($baris === null) {
            return match (true) {
                $tutup => 'ditutup',
                $this->antreanBelumBuka($event, $sekarang) => 'belum_buka',
                $this->antreanPenuh($event) => 'penuh',
                default => 'buka',
            };
        }

        return match ($this->statusTampil($baris, $sekarang)) {
            ic_gl_antrean::MENANG => 'menang',
            ic_gl_antrean::TIDAK_TERPILIH => 'tidak_terpilih',
            'menunggu' => 'menunggu',
            default => match (true) {
                $event->status_undian === ic_event::UNDIAN_TERTUNDA => 'tertunda',
                $tutup => 'menunggu',
                default => 'antri',
            },
        };
    }

    /** Jam "17.30" dari config inner_circle.gl.{kunci}, untuk kalimat ke anggota. */
    public static function jam(string $kunci): string
    {
        return str_replace(':', '.', (string) config('inner_circle.gl.' . $kunci));
    }

    /**
     * Data tiket untuk halaman riwayat GL: tampilan sama dengan Kartu GL, tetapi bisa dibuat dari catatan antrean saja,
     * jadi tetap ada setelah acara berlalu atau dihapus (kesan mengumpulkan tiket). Username dan sandi acara hanya ikut
     * selama acaranya masih berjalan dan hasilnya sudah terbuka (hari H 21.00 WIB); tiket acara yang sudah selesai
     * tampil tanpa akses.
     *
     * @return array<string, mixed>
     */
    public function tiket(member $anggota, ic_gl_antrean $baris): array
    {
        $event = $baris->event;
        $status = $this->statusTampil($baris);
        $menang = $status === ic_gl_antrean::MENANG;
        $rebutan = $baris->rebutan();
        // Acara dianggap selesai bila sudah dihapus, sudah lewat harinya, atau sudah melewati batas buka (ic_event::sudah_berlalu).
        $selesai = ! $event || $event->sudah_berlalu || $event->status_waktu === 'lewat';
        $jamHasil = self::jam('hasil_dibuka');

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
            'mode' => $rebutan ? ic_event::MODE_REBUTAN : ic_event::MODE_UNDIAN,
            'mode_label' => ic_mode_gl_label($baris->mode),
            'hasil_label' => $rebutan ? 'Hasil rebutan' : 'Hasil undian',
            'judul' => match ($status) {
                ic_gl_antrean::MENANG => $rebutan ? 'Kamu dapat GL gratis 🎉' : 'Kamu menang GL gratis 🎉',
                default => 'Catatan GL',
            },
            'lencana' => match ($status) {
                ic_gl_antrean::MENANG => 'GL gratis',
                ic_gl_antrean::TIDAK_TERPILIH => 'Tidak terpilih',
                'menunggu' => 'Hasil ' . $jamHasil,
                default => 'Dalam antrean',
            },
            'status_label' => match ($status) {
                ic_gl_antrean::MENANG => $rebutan ? 'Dapat GL' : 'Menang GL',
                ic_gl_antrean::TIDAK_TERPILIH => 'Tidak terpilih',
                'menunggu' => 'Menunggu hasil',
                default => 'Dalam antrean',
            },
            'status_acara' => match (true) {
                $selesai => 'Sudah selesai',
                $event->status_waktu === 'hari_ini' => 'Hari ini',
                default => 'Akan datang',
            },
            'catatan_tutup' => match (true) {
                $menang && ! $selesai => ($rebutan ? 'Kamu dapat GL gratis' : 'Kamu menang GL gratis') . '! Kartunya belum siap karena data akses acara belum lengkap. Kami kabari lewat email dan halaman ini.',
                $menang => 'Acara ini sudah selesai. Tiket GL gratismu tetap tersimpan di riwayat sebagai kenang-kenangan.',
                $status === ic_gl_antrean::TIDAK_TERPILIH => 'Kamu belum terpilih GL gratis untuk acara ini. Catatannya tetap tersimpan di riwayat.',
                $status === 'menunggu' => 'Hasil ' . ($rebutan ? 'rebutan' : 'undian') . ' GL diumumkan hari H pukul ' . $jamHasil . ' WIB. Cek lagi di halaman ini ya.',
                ! $selesai && $rebutan => 'Kamu memegang slot GL. Kartu GL dibuka hari H pukul ' . $jamHasil . ' WIB. Mau melepas slot? Batalkan antrean dari halaman acara sebelum pukul ' . self::jam('rebutan_tutup') . ' WIB.',
                ! $selesai => 'Kamu masih dalam antrean GL. Diundi hari H pukul ' . self::jam('undian_jam') . ' WIB, hasilnya diumumkan pukul ' . $jamHasil . ' WIB.',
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

    /**
     * Isi kartu GL, hanya untuk pemenang setelah hasil terbuka (undian atau rebutan sudah selesai DAN sudah hari H
     * pukul 21.00 WIB); selain itu null. Sandi acara hanya keluar lewat sini, jadi tidak pernah dikirim ke anggota
     * yang belum berhak.
     *
     * @return array{anggota: string, kode_member: string, acara: string, tanggal: string, username: string, sandi: string, petunjuk: ?string}|null
     */
    public function kartu(member $anggota, ic_event $event): ?array
    {
        if (! $event->hasilTerbuka()) {
            return null;
        }

        $baris = ic_gl_antrean::query()
            ->where('event_id', $event->getKey())
            ->where('member_id', $anggota->getKey())
            ->where('status', ic_gl_antrean::MENANG)
            ->first();

        if (! $baris || ! filled($event->username_acara) || ! filled($event->sandi_acara)) {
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
            'mode' => $baris->mode,
            'hasil_label' => $baris->rebutan() ? 'Hasil rebutan' : 'Hasil undian',
        ];
    }
}