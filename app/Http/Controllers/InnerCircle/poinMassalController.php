<?php

namespace App\Http\Controllers\InnerCircle;

use App\Http\Controllers\Controller;
use App\Http\Requests\InnerCircle\poinMassalRequest;
use App\Models\member;
use App\Services\InnerCircle\PoinService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/** CMS Inner Circle > Anggota: tambah poin ke banyak anggota sekaligus. */
class poinMassalController extends Controller
{
    private const HASIL_CARI = 20;

    /** Saran anggota (JSON) berdasarkan nama, email, atau kode. Akun yang dinonaktifkan tidak ikut. */
    public function cari(Request $request): JsonResponse
    {
        $q = $request->query('q');
        $q = is_string($q) ? mb_substr(trim($q), 0, 60) : '';

        if (mb_strlen($q) < 2) {
            return response()->json(['anggota' => [], 'total' => 0]);
        }

        $like = '%' . addcslashes($q, '%_\\') . '%';
        $query = member::query()
            ->whereNull('diblokir_pada')
            ->where(fn($w) => $w->where('nama', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('kode_member', 'like', $like));

        $total = (clone $query)->count();

        return response()->json([
            'total' => $total,
            'anggota' => $query->orderBy('nama')->orderBy('id_member')->limit(self::HASIL_CARI)->get()
                ->map(fn(member $m) => [
                    'id' => $m->id_member,
                    'nama' => $m->nama,
                    'kode' => $m->kode_member,
                    'email' => $m->email,
                    'poin' => (int) $m->poin_total,
                ]),
        ]);
    }

    /** Semua anggota terpilih mendapat poin, atau tidak sama sekali (satu transaksi). */
    public function simpan(poinMassalRequest $request, PoinService $poin): RedirectResponse
    {
        $data = $request->validated();
        $jumlah = (int) $data['jumlah'];

        // Satu formulir hanya boleh diproses sekali: klik ganda atau kirim ulang tidak menggandakan poin.
        $kunci = 'ic-poin-massal:' . $data['token'];
        if (! Cache::add($kunci, 1, now()->addDay())) {
            return back()->with('error', 'Kiriman ini sudah diproses. Cek total poin anggota sebelum mengirim lagi.');
        }

        try {
            $anggota = DB::transaction(function () use ($data, $jumlah, $poin) {
                // Urut berdasarkan id supaya dua admin yang mengirim bersamaan tidak saling mengunci.
                $daftar = member::query()->whereKey($data['anggota'])->orderBy('id_member')->get();
                foreach ($daftar as $m) {
                    $poin->tambahManual($m, $jumlah, $data['catatan'], session('user'));
                }

                return $daftar;
            });
        } catch (Throwable $e) {
            Cache::forget($kunci);
            throw $e;
        }

        $ringkas = ic_angka($jumlah) . ' poin ditambahkan ke ' . $anggota->count() . ' anggota';
        $request->attributes->set('log_ket', $ringkas . '. Alasan: ' . $data['catatan']);
        $request->attributes->set('log_rincian', $anggota->map(fn($m) => "{$m->nama} ({$m->kode_member})")->all());

        return back()->with('success', $ringkas . '.');
    }
}