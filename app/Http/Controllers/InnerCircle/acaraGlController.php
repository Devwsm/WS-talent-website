<?php

namespace App\Http\Controllers\InnerCircle;

use App\Http\Controllers\Concerns\PembantuHalamanAdminIc;
use App\Http\Controllers\Controller;
use App\Models\ic_event;
use App\Models\ic_gl_antrean;
use App\Services\AktivitasService;
use App\Services\InnerCircle\GlGagal;
use App\Services\InnerCircle\CheckinService;
use App\Services\InnerCircle\GlRingkasan;
use App\Services\InnerCircle\GlService;
use App\Services\InnerCircle\QrService;
use App\Services\InnerCircle\UndianService;
use App\Support\CsvEkspor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * CMS Inner Circle, panel undian GL satu acara (Fase 6B): antrean, pemenang, undi sekarang, tunda/lanjutkan,
 * ekspor CSV, daftar untuk WhatsApp, dan tanda "diterima tim Show".
 *
 * Username dan sandi acara TIDAK pernah tampil di halaman ini, di CSV, maupun di daftar WhatsApp (keputusan 7):
 * sandi hanya terlihat lewat tombol di Atur acara (tercatat di Log) dan di kartu pemenang.
 * Catatan Log untuk aksi undian ditulis UndianService (dengan alasan), jadi route-nya dikecualikan dari pencatat
 * otomatis (`ic.admin.acara.gl.*` di config/log_admin.php) supaya tidak tercatat dua kali.
 */
class acaraGlController extends Controller
{
    use PembantuHalamanAdminIc;

    /** Kelola GL: ringkasan semua GL di semua acara. ?tampil=mendatang|perhatian|undian|rebutan|selesai|semua. */
    public function kelola(Request $request, GlRingkasan $ringkasan)
    {
        $sekarang = now();
        $semua = $ringkasan->semua($sekarang);
        $tampil = $this->teks($request, 'tampil');
        $tampil = in_array($tampil, GlRingkasan::TAMPIL, true) ? $tampil : 'mendatang';

        return $this->tampil('events.gl-kelola', [
            'daftar' => $ringkasan->saring($semua, $tampil, $sekarang),
            'tampil' => $tampil,
            'hitung' => $ringkasan->hitung($semua, $sekarang),
            'ringkas' => $ringkasan->ringkas($semua, $sekarang),
        ]);
    }

    public function index(string $kode, Request $request)
    {
        $event = $this->acara($kode);
        $selesai = $event->status_undian === ic_event::UNDIAN_SELESAI;

        $tab = $this->teks($request, 'tab');
        $tab = in_array($tab, ['antrean', 'pemenang'], true) ? $tab : ($selesai ? 'pemenang' : 'antrean');

        $dasar = ic_gl_antrean::query()->where('event_id', $event->getKey());
        $hitung = fn(?string $status) => (clone $dasar)->when($status, fn($q) => $q->where('status', $status))->count();

        $daftar = (clone $dasar)
            ->with('anggota')
            ->when($tab === 'pemenang', fn($q) => $q->where('status', ic_gl_antrean::MENANG)->orderBy('urutan_undi'))
            ->when($tab === 'antrean', fn($q) => $q->orderBy('created_at')->orderBy('id_antrean'))
            ->paginate(25)
            ->withQueryString()
            ->fragment('daftar');

        $pemenang = (clone $dasar)->with('anggota')->where('status', ic_gl_antrean::MENANG)->orderBy('urutan_undi')->get();

        $kurang = array_keys(array_filter([
            'kuota GL' => ! $event->punya_gl,
            'username acara' => ! filled($event->username_acara),
            'sandi acara' => ! filled($event->sandi_acara),
        ]));

        return $this->tampil('events.guest-list', [
            'event' => $event,
            'namaAcara' => GlService::namaAcara($event),
            'statusLabel' => $event->statusGlLabel(),
            'selesai' => $selesai,
            'tab' => $tab,
            'daftar' => $daftar,
            'jumlahSemua' => $hitung(null),
            'jumlahAntri' => $hitung(ic_gl_antrean::ANTRI),
            'jumlahMenang' => $hitung(ic_gl_antrean::MENANG),
            'jumlahKalah' => $hitung(ic_gl_antrean::TIDAK_TERPILIH),
            'jumlahDiterima' => $pemenang->whereNotNull('diterima_show_pada')->count(),
            'jumlahKartuTerkirim' => $pemenang->whereNotNull('kartu_dikirim_pada')->count(),
            'dataKurang' => $kurang,
            'bisaUndi' => $event->punya_gl && ! $selesai,
            'bisaTunda' => in_array($event->status_undian, [ic_event::UNDIAN_BELUM, ic_event::UNDIAN_TERTUNDA], true),
            'bisaLanjutkan' => in_array($event->status_undian, [ic_event::UNDIAN_DITUNDA, ic_event::UNDIAN_TERTUNDA], true),
            'teksWhatsapp' => $selesai ? $this->teksWhatsapp($event, $pemenang) : null,
        ]);
    }

    /** Undi sekarang: wajib alasan (dicatat di Log oleh UndianService). */
    public function undi(string $kode, Request $request, UndianService $undian): RedirectResponse
    {
        $event = $this->acara($kode);
        $alasan = ic_gl_kata($event->mode_gl)['alasan'];
        $data = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:200']], [
            'alasan.required' => "Isi alasan {$alasan}, supaya tercatat di Log.",
            'alasan.min' => "Alasan {$alasan} minimal 5 huruf.",
            'alasan.max' => "Alasan {$alasan} maksimal 200 karakter.",
        ]);

        try {
            $hasil = $undian->undi($event, null, $data['alasan']);
        } catch (GlGagal $e) {
            return $this->kembali($event)->withErrors(['gl' => $e->getMessage()]);
        }

        $emailSekarang = $event->fresh()->hasilTerbuka();

        return $this->kembali($event)->with('success', ($event->gl_rebutan ? 'Rebutan terkunci' : 'Hasil terkunci') . ": {$hasil['peserta']} peserta, {$hasil['pemenang']} pemenang. "
            . ($emailSekarang
                ? 'Email kartu GL dikirim ke pemenang.'
                : 'Email kartu GL dikirim otomatis setelah hasil dibuka (hari H pukul ' . GlService::jam('hasil_dibuka') . ' WIB).'));
    }

    public function tunda(string $kode, UndianService $undian): RedirectResponse
    {
        $event = $this->acara($kode);

        try {
            $undian->tunda($event, null);
        } catch (GlGagal $e) {
            return $this->kembali($event)->withErrors(['gl' => $e->getMessage()]);
        }

        return $this->kembali($event)->with('success', ic_gl_kata($event->mode_gl)['flash_tunda']);
    }

    public function lanjutkan(string $kode, UndianService $undian): RedirectResponse
    {
        $event = $this->acara($kode);

        try {
            $undian->lanjutkan($event, null);
        } catch (GlGagal $e) {
            return $this->kembali($event)->withErrors(['gl' => $e->getMessage()]);
        }

        return $this->kembali($event)->with('success', ic_gl_kata($event->mode_gl)['flash_lanjut']);
    }

    /** Tandai semua pemenang yang belum bertanda sebagai "daftar sudah diterima tim Show". */
    public function diterima(string $kode, AktivitasService $aktivitas): RedirectResponse
    {
        $event = $this->acara($kode);

        if ($event->status_undian !== ic_event::UNDIAN_SELESAI) {
            return $this->kembali($event)->withErrors(['gl' => 'Daftar pemenang baru ada setelah undian selesai.']);
        }

        $jumlah = ic_gl_antrean::query()
            ->where('event_id', $event->getKey())
            ->where('status', ic_gl_antrean::MENANG)
            ->whereNull('diterima_show_pada')
            ->update(['diterima_show_pada' => now()]);

        if ($jumlah > 0) {
            $aktivitas->catat('Daftar GL diterima tim Show', GlService::namaAcara($event) . " ({$event->kode}): {$jumlah} pemenang ditandai sudah diterima tim Show.", 'berhasil', 'inner-circle', null, 'ic.admin.acara.gl.diterima');
        }

        return $this->kembali($event)->with('success', $jumlah > 0 ? "{$jumlah} pemenang ditandai sudah diterima tim Show." : 'Semua pemenang sudah bertanda diterima.');
    }

    /** CSV ?jenis=pemenang (bawaan setelah selesai) atau ?jenis=antrean (semua pendaftar). Tanpa username dan sandi acara. */
    public function ekspor(string $kode, Request $request, AktivitasService $aktivitas)
    {
        $event = $this->acara($kode);
        $jenis = $this->teks($request, 'jenis') === 'antrean' ? 'antrean' : 'pemenang';

        $query = ic_gl_antrean::query()
            ->with('anggota')
            ->where('event_id', $event->getKey())
            ->when($jenis === 'pemenang', fn($q) => $q->where('status', ic_gl_antrean::MENANG)->orderBy('urutan_undi'))
            ->when($jenis === 'antrean', fn($q) => $q->orderBy('created_at')->orderBy('id_antrean'));

        $aktivitas->catat('Daftar GL diunduh', 'Ekspor CSV ' . ($jenis === 'pemenang' ? 'pemenang' : 'antrean') . ' GL ' . GlService::namaAcara($event) . " ({$event->kode}): " . (clone $query)->count() . ' baris.', 'berhasil', 'inner-circle', null, 'ic.admin.acara.gl.ekspor');

        $kata = ic_gl_kata($event->mode_gl);
        $status = ['antri' => $kata['antri'], 'menang' => $kata['menang'], 'tidak_terpilih' => $kata['kalah']];
        $baris = (function () use ($query, $status) {
            $no = 0;
            foreach ($query->cursor() as $b) {
                yield [
                    ++$no,
                    $b->anggota?->kode_member,
                    $b->anggota?->nama,
                    $b->anggota?->email,
                    $status[$b->status] ?? $b->status,
                    $b->urutan_undi,
                    $b->created_at?->format('Y-m-d H:i:s'),
                    $b->kartu_dikirim_pada?->format('Y-m-d H:i:s'),
                    $b->diterima_show_pada?->format('Y-m-d H:i:s'),
                ];
            }
        })();

        return CsvEkspor::unduh(
            'gl-' . $jenis . '-' . $event->kode . '-' . $event->tanggal->toDateString() . '.csv',
            ['No', 'Kode anggota', 'Nama', 'Email', 'Status', $kata['urutan_csv'], 'Daftar pada', 'Kartu GL dikirim', 'Diterima tim Show'],
            $baris,
        );
    }

    /**
     * Kartu GL untuk vendor club/festival: pratinjau + PDF (dibuat di browser, lihat resources/js/kartu-gl-pdf.js) yang
     * berisi kartu acara (tempat, nama acara, tanggal, username dan sandi acara, QR acara) dan daftar pemenang GL.
     *
     * Berbeda dari CSV dan daftar WhatsApp, halaman ini SENGAJA memuat username dan sandi acara karena vendor
     * memakainya untuk memeriksa pemenang. Karena itu hanya terbuka setelah undian selesai dan setiap pembukaannya
     * dicatat di Log. Daftar pemenang hanya berisi nama dan Member ID (tanpa email).
     */
    public function vendor(string $kode, QrService $qr, CheckinService $checkin, AktivitasService $aktivitas)
    {
        $event = $this->acara($kode);

        if ($event->status_undian !== ic_event::UNDIAN_SELESAI) {
            return $this->kembali($event)->withErrors(['gl' => 'Kartu GL untuk vendor baru bisa dibuat setelah undian selesai.']);
        }

        $pemenang = ic_gl_antrean::query()
            ->with('anggota')
            ->where('event_id', $event->getKey())
            ->where('status', ic_gl_antrean::MENANG)
            ->orderBy('urutan_undi')
            ->get();

        $namaAcara = GlService::namaAcara($event);
        $poin = $checkin->poinUntuk($event, true);

        $aktivitas->catat('Kartu GL vendor dibuka', "Pratinjau kartu GL untuk vendor (memuat username dan sandi acara) {$namaAcara} ({$event->kode}): {$pemenang->count()} pemenang.", 'berhasil', 'inner-circle', null, 'ic.admin.acara.gl.vendor');

        $data = [
            'berkas' => 'kartu-gl-' . $event->kode . '-' . $event->tanggal->toDateString() . '.pdf',
            'acara' => $namaAcara,
            'tanggal' => $event->tanggal->locale('id')->translatedFormat('l, j F Y'),
            'username' => (string) $event->username_acara,
            'sandi' => (string) $event->sandi_acara,
            'petunjuk' => (string) $event->petunjuk_masuk,
            'kuota' => (int) $event->kuota_gl,
            'poin' => $poin,
            'dibuat' => now()->locale('id')->translatedFormat('j F Y, H.i') . ' WIB',
            'qr' => $qr->matriks($event),
            'pemenang' => $pemenang->values()->map(fn(ic_gl_antrean $b, int $i) => [
                'no' => $i + 1,
                'nama' => $b->anggota?->nama ?? 'Anggota dihapus',
                'kode' => (string) ($b->anggota?->kode_member ?? ''),
            ])->all(),
        ];

        return $this->tampil('events.guest-list-vendor', [
            'event' => $event,
            'data' => $data,
            'qrSvg' => $qr->svgInline($event, 300),
        ]);
    }

    /** Teks siap tempel ke WhatsApp. Hanya nama dan Member ID: tanpa username/sandi acara dan tanpa email. */
    private function teksWhatsapp(ic_event $event, $pemenang): string
    {
        $baris = $pemenang->values()->map(fn(ic_gl_antrean $b, int $i) => ($i + 1) . '. ' . ($b->anggota?->nama ?? 'Anggota dihapus') . ($b->anggota?->kode_member ? ' (' . $b->anggota->kode_member . ')' : ''));

        return implode("\n", [
            '*GL gratis: ' . GlService::namaAcara($event) . '*',
            $event->tanggal->locale('id')->translatedFormat('l, j F Y'),
            '',
            ic_gl_kata($event->mode_gl)['pemenang'] . ' (' . $pemenang->count() . ' dari kuota ' . (int) $event->kuota_gl . '):',
            ...($baris->isEmpty() ? [ic_gl_kata($event->mode_gl)['kosong_wa']] : $baris->all()),
        ]);
    }

    private function acara(string $kode): ic_event
    {
        $event = ic_event::query()->where('kode', $kode)->firstOrFail();
        abort_unless($event->bisa_checkin, 404);

        return $event;
    }

    private function kembali(ic_event $event): RedirectResponse
    {
        return redirect(route('ic.admin.acara.gl', $event->kode) . '#undian');
    }
}