<?php

namespace App\Http\Controllers\InnerCircle;

use App\Http\Controllers\Controller;
use App\Models\ic_event;
use App\Models\ic_gl_antrean;
use App\Models\ic_poin;
use App\Models\member;
use App\Services\InnerCircle\CheckinService;
use App\Services\InnerCircle\GlGagal;
use App\Services\InnerCircle\GlService;
use App\Services\InnerCircle\PemeriksaanService;
use App\Services\InnerCircle\UndianService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Halaman detail acara untuk anggota (Fase 7): poster, info, kartu GL pemenang, dan dua tombol di dasar layar,
 * kiri Antri GL dan kanan Check-in. Check-in tetap memakai lembar check-in (pemindai QR, lokasi) yang dibuka
 * dari tombol Check-in. Tampilan mengikuti docs/referensi-ui/ (README 6.8).
 */
class acaraAnggotaController extends Controller
{
    public function detail(string $kode, GlService $gl, CheckinService $checkin)
    {
        $anggota = $this->anggota();
        $event = $this->acara($kode);

        // Pengaman undian bila cron belum terpasang: anggota yang membuka acara sesudah 18.00 tetap melihat hasilnya.
        app(UndianService::class)->pengamanKunjungan();
        $event->refresh();

        $event->setAttribute('sudah_checkin', ic_poin::query()
            ->where('member_id', $anggota->getKey())
            ->where('event_id', $event->getKey())
            ->exists());

        $statusGl = $gl->statusAnggota($anggota, $event);
        $pemenang = $statusGl === 'menang';

        // Pemeriksaan kehadiran: status pengajuan yang sudah ada, dan apakah tombol kamera boleh dipakai.
        $ajukan = app(PemeriksaanService::class)->tawaran($anggota, $event);
        $pengajuan = $ajukan['pengajuan'];
        $bisaKamera = $anggota->email_verified_at !== null
            && $event->statusCheckin() === 'siap'
            && ($pengajuan === null || ($pengajuan->menunggu() && $pengajuan->foto === null));

        return view('pages.ic.event-detail', [
            'bisaKamera' => $bisaKamera,
            'member' => $anggota,
            'event' => $event,
            'statusGl' => $statusGl,
            'terverifikasi' => $anggota->email_verified_at !== null,
            'kartu' => $pemenang ? $gl->kartu($anggota, $event) : null,
            'statusCheckin' => $event->statusCheckin(),
            'pemenangGl' => $pemenang,
            // Keadaan anggota ini untuk teks kartu gambar bagikan acara (tanpa_gl | belum | tutup | antri | menang | kalah).
            'statusBagikan' => $this->statusBagikan($event, $statusGl),
            // Tombol mandiri hanya untuk non-pemenang; pemenang check-in dengan memindai QR di pintu.
            'bolehMandiri' => ! $pemenang,
            'waktuUndian' => $event->undian_efektif,
            // Jadwal GL (ditanam di sistem) untuk teks halaman: sistem acara ini, buka/tutup antrean, dan jam hasil.
            'modeRebutan' => $event->gl_rebutan,
            'jadwalGl' => $this->jadwalGl($event),
            // Rebutan yang belum dibuka: halaman memuat ulang sendiri saat jam buka tiba.
            'detikKeBuka' => $gl->antreanBelumBuka($event) ? max(0, (int) ceil(now()->diffInSeconds($event->antrean_buka_pada, false))) : null,
            'poinMandiri' => $checkin->poinUntuk($event, false),
            'poinGl' => $checkin->poinUntuk($event, true),
            // Pemeriksaan kehadiran (Fase 5B): formulir ajukan bila GPS barusan gagal, dan status pengajuan yang sudah ada.
            'ajukan' => $ajukan,
        ]);
    }

    public function antri(string $kode, GlService $gl): RedirectResponse
    {
        $event = $this->acara($kode);

        try {
            $gl->antri($this->anggota(), $event);
        } catch (GlGagal $e) {
            return $this->kembali($event)->with('ic_toast_galat', $e->getMessage());
        }

        $jam = GlService::jam('hasil_dibuka');

        return $this->kembali($event)->with('ic_toast', $event->gl_rebutan
            ? "Slot GL kamu aman. Hasilnya diumumkan hari H pukul {$jam} WIB. Mau melepas slot? Batalkan antrean sebelum pukul " . GlService::jam('rebutan_tutup') . ' WIB.'
            : 'Kamu masuk antrean GL. Diundi hari H pukul ' . GlService::jam('undian_jam') . " WIB, hasil diumumkan pukul {$jam} WIB.");
    }

    public function keluar(string $kode, GlService $gl): RedirectResponse
    {
        $event = $this->acara($kode);

        try {
            $gl->keluar($this->anggota(), $event);
        } catch (GlGagal $e) {
            return $this->kembali($event)->with('ic_toast_galat', $e->getMessage());
        }

        return $this->kembali($event)->with('ic_toast', $event->gl_rebutan
            ? 'Antrean GL dibatalkan. Slotmu dilepas dan bisa diambil anggota lain.'
            : 'Antrean GL dibatalkan.');
    }

    /**
     * Ringkasan keadaan anggota untuk teks kartu gambar bagikan acara (resources/js/acara-bagikan.js): isi kartunya
     * beda untuk acara tanpa GL, anggota yang belum antri (antrean masih bisa dimasuki atau sudah tutup), yang sudah
     * antri atau menunggu hasil, yang menang, dan yang belum terpilih.
     */
    private function statusBagikan(ic_event $event, string $statusGl): string
    {
        if (! $event->punya_gl) {
            return 'tanpa_gl';
        }

        return match ($statusGl) {
            'menang' => 'menang',
            'tidak_terpilih' => 'kalah',
            'antri', 'menunggu', 'tertunda' => 'antri',
            'belum_buka', 'buka' => 'belum',
            default => 'tutup', // ditutup atau penuh: antrean tidak bisa dimasuki lagi
        };
    }

    /**
     * Jadwal GL acara ini (jam hari H, WIB) dalam bentuk "17.30", dibaca dari config inner_circle.gl.
     *
     * @return array<string, string>
     */
    private function jadwalGl(ic_event $event): array
    {
        return [
            'buka' => GlService::jam('rebutan_buka'),
            // Rebutan: tanggal buka lengkap supaya anggota tidak mengira "16.00" itu hari ini (nilai null untuk undian).
            'buka_singkat' => $event->antrean_buka_singkat,
            'buka_lengkap' => $event->antrean_buka_lengkap,
            'tutup' => $event->gl_rebutan ? GlService::jam('rebutan_tutup') : GlService::jam('undian_tutup_antri'),
            'undian' => GlService::jam('undian_jam'),
            'hasil' => GlService::jam('hasil_dibuka'),
        ];
    }

    /**
     * Catatan satu GL gratis milik anggota (hasil undian, tanggal, tempat). Berdiri sendiri dari acaranya: tetap bisa
     * dibuka setelah acara berlalu atau dihapus, memakai ringkasan acara yang disalin ke baris antrean. Hanya pemiliknya
     * yang bisa membuka; username dan sandi acara tidak pernah ditampilkan di sini.
     */
    public function riwayatGl(int $id, GlService $gl, CheckinService $checkin)
    {
        $anggota = $this->anggota();
        $baris = ic_gl_antrean::query()->where('member_id', $anggota->getKey())->with('event')->findOrFail($id);

        // Pemenang yang acaranya masih berjalan: halaman Kartu GL yang sama persis (akses acara dan ajakan check-in),
        // hanya dibuka dari riwayat. Selain itu (acara selesai atau dihapus, atau belum menang): tiket bergaya sama tanpa akses.
        if ($baris->status === ic_gl_antrean::MENANG && $baris->event && ! $baris->event->sudah_berlalu) {
            return $this->halamanKartu($anggota, $baris->event, $gl, $checkin);
        }

        return view('pages.ic.gl-history', [
            'member' => $anggota,
            'tiket' => $gl->tiket($anggota, $baris),
        ]);
    }

    /**
     * Kartu GL pemenang sebagai halaman sendiri: tujuan tautan di Riwayat aktivitas dan Beranda, jadi pemenang
     * langsung melihat tiketnya tanpa lewat halaman acara. Sengaja tidak memeriksa apakah acaranya disembunyikan dari
     * daftar anggota: pemenang tetap harus bisa menunjukkan kartu di pintu. Selain pemenang = 404.
     */
    public function kartu(string $kode, GlService $gl, CheckinService $checkin)
    {
        $anggota = $this->anggota();
        $event = ic_event::query()->where('kode', $kode)->firstOrFail();

        // Acara sudah berlalu: kartunya tidak dibuka lagi, tetapi catatan GL-nya tetap ada di halaman riwayat GL.
        if ($event->sudah_berlalu) {
            $milik = ic_gl_antrean::query()->where('event_id', $event->getKey())->where('member_id', $anggota->getKey())->first();
            if ($milik) {
                return redirect()->route('ic.riwayat-gl', $milik->getKey());
            }
        }
        $this->tolakBilaBerlalu($event);

        // Sama seperti halaman acara: anggota yang membuka sesudah jam undian tetap melihat hasilnya.
        return $this->halamanKartu($anggota, $event, $gl, $checkin);
    }

    /** Halaman Kartu GL pemenang (dipakai ic.kartu-gl dan riwayat GL). */
    private function halamanKartu(member $anggota, ic_event $event, GlService $gl, CheckinService $checkin)
    {
        app(UndianService::class)->pengamanKunjungan();
        $event->refresh();

        abort_unless($gl->statusAnggota($anggota, $event) === 'menang', 404);

        return view('pages.ic.guest-list-card', [
            'member' => $anggota,
            'event' => $event,
            'kartu' => $gl->kartu($anggota, $event),
            // Tombol check-in di halaman ini hanya menuju halaman acara, jadi hanya ditawarkan bila acaranya terbuka untuk anggota.
            'acaraTerbuka' => $event->bisa_checkin && $event->tampil_di_anggota,
            'terverifikasi' => $anggota->email_verified_at !== null,
            'statusCheckin' => $event->statusCheckin(),
            'poinGl' => $checkin->poinUntuk($event, true),
        ]);
    }

    /**
     * Acara privat, acara tanpa venue, dan acara yang disembunyikan dari anggota (manual, atau otomatis karena
     * acaranya sudah lewat) tidak punya halaman detail: sama seperti daftar acara. Kartu GL pemenang tetap bisa
     * dibuka lewat kartu().
     */
    private function acara(string $kode): ic_event
    {
        $event = ic_event::query()->where('kode', $kode)->firstOrFail();
        abort_unless($event->bisa_checkin && $event->tampil_di_anggota, 404);
        $this->tolakBilaBerlalu($event);

        return $event;
    }

    /**
     * Acara yang sudah berlalu tidak bisa dibuka lagi (halaman acara, antre/keluar GL, dan Kartu GL). Anggota dibawa
     * ke daftar acara dengan pesan singkat; riwayat GL-nya tetap ada di Riwayat aktivitas.
     */
    private function tolakBilaBerlalu(ic_event $event): void
    {
        if ($event->sudah_berlalu) {
            throw new HttpResponseException(
                redirect()->route('ic.checkin')->with('ic_toast_galat', 'Acara ini sudah lewat dan tidak bisa dibuka lagi.')
            );
        }
    }

    private function kembali(ic_event $event): RedirectResponse
    {
        return redirect()->route('ic.acara.detail', $event->kode);
    }

    private function anggota(): member
    {
        return Auth::guard('member')->user();
    }
}