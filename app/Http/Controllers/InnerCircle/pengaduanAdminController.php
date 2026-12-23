<?php

namespace App\Http\Controllers\InnerCircle;

use App\Http\Controllers\Concerns\PembantuHalamanAdminIc;
use App\Http\Controllers\Controller;
use App\Http\Requests\InnerCircle\ubahPengaduanRequest;
use App\Models\ic_pengaduan;
use App\Services\InnerCircle\EmailService;
use App\Services\InnerCircle\PengaduanBukti;
use App\Services\InnerCircle\PengaduanGagal;
use App\Services\InnerCircle\PengaduanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Halaman Pengaduan di CMS Inner Circle: antrean keluhan, data pembandingnya, dan tindak lanjut staf. */
class pengaduanAdminController extends Controller
{
    use PembantuHalamanAdminIc;

    private const PER_HALAMAN = 10;

    public function index(Request $request, PengaduanBukti $bukti, PengaduanService $layanan)
    {
        $pilihan = ['terbuka', 'baru', 'diproses', 'selesai', 'semua'];
        $status = in_array($this->teks($request, 'status'), $pilihan, true) ? $this->teks($request, 'status') : 'terbuka';
        $kategori = $this->teks($request, 'kategori');
        $kategori = array_key_exists($kategori, config('inner_circle.pengaduan.kategori')) ? $kategori : '';
        $q = mb_substr(trim($this->teks($request, 'q')), 0, 60);
        // Tautan dari detail anggota: satu pengaduan (?id=) atau semua milik satu anggota (?anggota=).
        $id = (int) $this->teks($request, 'id');
        $anggota = (int) $this->teks($request, 'anggota');

        if (($id > 0 || $anggota > 0) && $this->teks($request, 'status') === '') {
            $status = 'semua';
        }

        $query = ic_pengaduan::query()->with(['member', 'event'])
            ->when($id > 0, fn($s) => $s->whereKey($id))
            ->when($anggota > 0, fn($s) => $s->where('member_id', $anggota))
            ->when($kategori !== '', fn($s) => $s->where('kategori', $kategori))
            ->when($q !== '', fn($s) => $s->whereHas('member', function ($m) use ($q) {
                $pola = '%' . addcslashes($q, '%_\\') . '%';
                $m->where(fn($w) => $w->where('nama', 'like', $pola)->orWhere('email', 'like', $pola)->orWhere('kode_member', 'like', $pola));
            }));

        match ($status) {
            'terbuka' => $query->whereIn('status', ic_pengaduan::statusTerbuka()),
            'semua' => null,
            default => $query->where('status', $status),
        };

        // Antrean kerja: yang paling lama menunggu di atas. Arsip: yang terbaru di atas.
        $arah = in_array($status, ['selesai', 'semua'], true) ? 'desc' : 'asc';
        $daftar = $query->orderBy('created_at', $arah)->orderBy('id_pengaduan', $arah)
            ->paginate(self::PER_HALAMAN)->withQueryString();

        $hitung = ic_pengaduan::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return $this->tampil('complaints', [
            'daftar' => $daftar,
            'bukti' => $bukti->susun($daftar->getCollection()),
            'saran' => $daftar->getCollection()->mapWithKeys(fn($p) => [$p->id_pengaduan => $layanan->sarankanKompensasi($p)]),
            'status' => $status,
            'kategori' => $kategori,
            'q' => $q,
            'tersaring' => $id > 0 || $anggota > 0 || $q !== '' || $kategori !== '',
            'jumlah' => [
                'terbuka' => (int) $hitung->only(ic_pengaduan::statusTerbuka())->sum(),
                'baru' => (int) $hitung->get('baru', 0),
                'diproses' => (int) $hitung->get('diproses', 0),
                'selesai' => (int) $hitung->get('selesai', 0),
                'semua' => (int) $hitung->sum(),
            ],
        ]);
    }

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