<?php

namespace App\Http\Controllers\InnerCircle;

use App\Http\Controllers\Controller;
use App\Http\Requests\InnerCircle\ubahPengaduanRequest;
use App\Models\ic_pengaduan;
use App\Services\InnerCircle\EmailService;
use App\Services\InnerCircle\PengaduanGagal;
use App\Services\InnerCircle\PengaduanService;
use Illuminate\Http\RedirectResponse;

/** Tindak lanjut pengaduan oleh admin (CMS Inner Circle). Daftarnya tampil di detail anggota dan pintasan Ringkasan. */
class pengaduanAdminController extends Controller
{
    public function proses(int $id, ubahPengaduanRequest $request, PengaduanService $pengaduan, EmailService $email): RedirectResponse
    {
        $baris = ic_pengaduan::query()->with('member')->findOrFail($id);

        // Kompensasi hanya dihitung bila dicentang DAN pengaduan diselesaikan; status lain mengabaikannya.
        $kompensasi = $request->boolean('beri_kompensasi') && $request->validated('status') === 'selesai' && $request->validated('kompensasi') !== null
            ? (int) $request->validated('kompensasi')
            : null;

        try {
            [$hasil, $berubah] = $pengaduan->proses(
                $baris,
                $request->validated('status'),
                $request->validated('dari'),
                $request->validated('catatan'),
                session('user'),
                $kompensasi,
            );
        } catch (PengaduanGagal $e) {
            return back()->with('error', $e->getMessage());
        }

        // Anggota dikabari saat statusnya berubah atau kompensasi baru masuk; mengubah catatan saja tidak mengirim email.
        $kompensasiBaru = $kompensasi !== null && $hasil->wasChanged('kompensasi_poin');
        if ($berubah || $kompensasiBaru) {
            $email->kirimStatusPengaduan($hasil);
        }

        return back()->with('success', 'Pengaduan ' . ($baris->member?->nama ?? 'anggota') . ' sekarang berstatus ' . $hasil->labelStatus() . '.'
            . ($kompensasiBaru ? ' Kompensasi ' . ic_angka($kompensasi) . ' poin sudah ditambahkan.' : ''));
    }
}