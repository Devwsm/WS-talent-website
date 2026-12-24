<?php

namespace App\Http\Controllers\InnerCircle;

use App\Http\Controllers\Controller;
use App\Models\ic_event;
use App\Models\member;
use App\Services\InnerCircle\PemeriksaanGagal;
use App\Services\InnerCircle\PemeriksaanService;
use App\Support\SidikPerangkat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Anggota mengajukan pemeriksaan kehadiran bila GPS-nya gagal saat check-in (Fase 5B).
 * Tinjauan dan persetujuannya ada di CMS (acaraPemeriksaanController).
 */
class pemeriksaanController extends Controller
{
    public function ajukan(Request $request, PemeriksaanService $layanan): RedirectResponse
    {
        $data = $request->validate([
            'acara' => ['required', 'string', 'max:20'],
            'alasan' => ['nullable', 'string', 'max:20'],
            'catatan' => ['nullable', 'string', 'max:' . (int) config('inner_circle.pemeriksaan.catatan_maks', 300)],
        ], [
            'acara.required' => 'Pilih acara yang mau diajukan pemeriksaannya.',
            'catatan.max' => 'Catatan terlalu panjang. Tulis singkat saja.',
        ]);

        $event = ic_event::query()->where('kode', $data['acara'])->first();
        if (! $event || ! $event->bisa_checkin) {
            return redirect()->route('ic.checkin')->with('ic_toast_galat', 'Acara tidak ditemukan.');
        }

        // Alasan dan angka ukur dari server (kegagalan check-in barusan) lebih dipercaya daripada isian form.
        $gagal = $layanan->gagalSesi($event->kode);
        $alasan = (string) ($gagal['alasan'] ?? $data['alasan'] ?? '');

        try {
            $layanan->ajukan(
                $this->anggota(),
                $event,
                $alasan,
                $data['catatan'] ?? null,
                $gagal ? ['jarak' => $gagal['jarak'] ?? null, 'akurasi' => $gagal['akurasi'] ?? null] : null,
                SidikPerangkat::untuk($request),
            );
        } catch (PemeriksaanGagal $e) {
            return redirect()->route('ic.acara.detail', $event->kode)->with('ic_toast_galat', $e->getMessage());
        }

        $layanan->bersihkanGagalSesi($event->kode);

        return redirect()->route('ic.acara.detail', $event->kode)
            ->with('ic_toast', 'Pengajuan terkirim. Statusnya tampil di halaman acara ini.');
    }

    /** Kamera kehadiran: foto langsung di acara, masuk ke antrean Pemeriksaan di CMS. */
    public function foto(Request $request, PemeriksaanService $layanan): RedirectResponse
    {
        $data = $request->validate([
            'acara' => ['required', 'string', 'max:20'],
            'catatan' => ['nullable', 'string', 'max:' . (int) config('inner_circle.pemeriksaan.catatan_maks', 300)],
        ]);

        $event = ic_event::query()->where('kode', $data['acara'])->first();
        if (! $event) {
            return redirect()->route('ic.checkin')->with('ic_toast_galat', 'Acara tidak ditemukan.');
        }

        $kembali = redirect()->route('ic.acara.detail', $event->kode);
        $berkas = $request->file('foto');

        // Diperiksa di sini (bukan lewat validate) supaya galatnya tampil sebagai toast di halaman acara.
        if (! $berkas || ! $berkas->isValid() || $berkas->getSize() > 4 * 1024 * 1024) {
            return $kembali->with('ic_toast_galat', 'Foto belum terkirim. Ambil ulang fotonya lalu kirim lagi.');
        }

        try {
            $layanan->ajukanFoto($this->anggota(), $event, $berkas, $data['catatan'] ?? null, SidikPerangkat::untuk($request));
        } catch (PemeriksaanGagal $e) {
            return $kembali->with('ic_toast_galat', $e->getMessage());
        }

        return $kembali->with('ic_toast', 'Foto terkirim! Tim WSM akan mengeceknya, statusnya tampil di halaman ini.');
    }

    private function anggota(): member
    {
        return Auth::guard('member')->user();
    }
}