<?php

namespace App\Http\Controllers\InnerCircle;

use App\Http\Controllers\Concerns\PembantuHalamanAdminIc;
use App\Http\Controllers\Controller;
use App\Http\Requests\InnerCircle\aturAcaraRequest;
use App\Http\Requests\InnerCircle\imporEventRequest;
use App\Http\Requests\InnerCircle\simpanEventRequest;
use App\Models\ic_event;
use App\Services\InnerCircle\AcaraService;
use App\Services\InnerCircle\BandsintownService;
use App\Services\InnerCircle\SinkronGagal;
use App\Support\GambarGagal;
use App\Support\ImageProcessor;
use App\Support\RincianPerubahan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * CMS Inner Circle, menu Acara bagian 1: Pengaturan acara (tambah satuan, impor CSV, sinkron Bandsintown, ubah,
 * hapus, dan daftar jadwal). QR dan titik lokasi ada di acaraHariHController.
 *
 * Alamat lama /acara?acara=KODE (panel QR sebelum menu Acara dibagi dua) dialihkan ke halaman Hari H.
 */
class acaraController extends Controller
{
    use PembantuHalamanAdminIc;

    private const PER_HALAMAN_ACARA = 10;

    /**
     * Filter jadwal lewat GET (?bulan=&tipe=&q=) seperti di area anggota. Jadwal dipaginasi (?page=).
     */
    public function index(Request $request)
    {
        $kodeLama = $this->teks($request, 'acara');
        if ($kodeLama !== '') {
            return redirect(route('ic.admin.acara.harih', ['acara' => $kodeLama]) . '#qr');
        }

        $bulan = $this->teks($request, 'bulan');
        $tipe = $this->teks($request, 'tipe');

        $bulanPilihan = ic_event::pilihanBulan();

        $filter = [
            'bulan' => $bulanPilihan->has($bulan) ? $bulan : 'all',
            'tipe' => array_key_exists($tipe, ic_tipe_event()) ? $tipe : 'all',
            'q' => mb_substr(trim($this->teks($request, 'q')), 0, 60),
        ];

        $jadwal = ic_event::query()
            ->withCount(['poin as jumlah_checkin' => fn($s) => $s->where('sumber', 'checkin')])
            ->orderBy('tanggal')
            ->orderBy('id_event');
        if ($filter['bulan'] !== 'all') {
            $jadwal->diBulan($filter['bulan']);
        }
        if ($filter['tipe'] !== 'all') {
            $jadwal->where('tipe', $filter['tipe']);
        }
        if ($filter['q'] !== '') {
            $like = '%' . addcslashes($filter['q'], '%_\\') . '%';
            $jadwal->where(function ($w) use ($like) {
                $w->where('kota', 'like', $like)
                    ->orWhere('venue', 'like', $like)
                    ->orWhere('tipe', 'like', $like);
            });
        }

        // Popup Atur acara terbuka otomatis dari ?atur=KODE (tautan dari halaman lain, atau setelah menambah acara),
        // atau dari kiriman form Atur acara yang gagal divalidasi (old('_atur')): isinya dirender langsung supaya
        // isian dan pesan galatnya ikut tampil. Selain itu isinya dimuat saat tombol Atur ditekan.
        $kodeAtur = (string) ($request->old('_atur') ?: $this->teks($request, 'atur'));
        $eventAtur = $kodeAtur !== '' ? ic_event::query()->where('kode', $kodeAtur)->first() : null;
        $aturInline = $eventAtur !== null && (string) $request->old('_atur') === $eventAtur->kode;

        return $this->tampil('events.settings', [
            'aturKode' => $eventAtur?->kode,
            'aturInline' => $aturInline,
            'aturEvent' => $aturInline ? $eventAtur : null,
            'aturPosterUrl' => $aturInline ? $this->urlPoster($eventAtur) : null,
            'jadwal' => $jadwal->paginate(self::PER_HALAMAN_ACARA)->withQueryString()->fragment('jadwal'),
            'totalAcara' => ic_event::query()->count(),
            'filter' => $filter,
            'bulanPilihan' => $bulanPilihan,
            'bitTersedia' => BandsintownService::tersedia(),
            'bitTerakhir' => ($terakhir = ic_event::query()->max('disinkron_pada')) ? \Carbon\Carbon::parse($terakhir) : null,
            'ikonPeta' => $this->ikonPeta(),
            'hapusMassal' => $this->ringkasHapusMassal(),
            'kembar' => $this->ringkasKembar(),
        ]);
    }

    /**
     * Isi dua tombol hapus massal: jumlah acara yang akan terhapus (belum punya check-in) dan yang dilewati
     * (sudah punya check-in anggota).
     *
     * @return array{tersembunyi: array{bisa: int, terkunci: int}, bulan_lalu: array{bisa: int, terkunci: int, nama: string}}
     */
    private function ringkasHapusMassal(): array
    {
        $hitung = fn($query) => [
            'bisa' => (clone $query)->whereDoesntHave('poin')->count(),
            'terkunci' => (clone $query)->whereHas('poin')->count(),
        ];

        return [
            'tersembunyi' => $hitung(ic_event::query()->tersembunyi()),
            'bulan_lalu' => $hitung(ic_event::query()->bulanLalu())
                + ['nama' => now()->subMonthNoOverflow()->locale('id')->translatedFormat('F Y')],
        ];
    }

    /**
     * Isi tombol Rapikan acara kembar: jumlah acara kembar yang akan dihapus dan yang dipertahankan karena sudah
     * dipakai anggota (check-in atau pendaftaran GL).
     *
     * `daftar` = nama acara per kelompok untuk popup konfirmasi (supaya admin bisa memeriksanya dulu).
     *
     * @return array{bisa: int, terkunci: int, daftar: array<int, array{judul: string, baris: array<int, array{0: string, 1: string}>}>}
     */
    private function ringkasKembar(): array
    {
        $layanan = app(AcaraService::class);
        $kelompok = $layanan->kelompokKembar();

        return [
            'bisa' => collect($kelompok)->sum(fn($k) => count($k['bisa_hapus'])),
            'terkunci' => collect($kelompok)->sum(fn($k) => count($k['terkunci'])),
            'daftar' => $layanan->daftarKonfirmasiKembar(),
        ];
    }

    /** Hapus acara kembar (tanggal dan venue sama) yang belum dipakai anggota; satu acara paling lengkap dipertahankan. */
    public function rapikanKembar(Request $request, AcaraService $acara): RedirectResponse
    {
        $hasil = $acara->rapikanKembar();
        $dilewati = $hasil['dilewati'] > 0
            ? " {$hasil['dilewati']} acara kembar dipertahankan karena sudah punya check-in atau pendaftaran GL anggota."
            : '';

        if ($hasil['dihapus'] === 0) {
            return back()->with($hasil['dilewati'] > 0 ? 'error' : 'success', $hasil['dilewati'] > 0
                ? "Tidak ada acara kembar yang dihapus.{$dilewati}"
                : 'Tidak ada acara kembar. Jadwal sudah rapi.');
        }

        $pesan = "{$hasil['dihapus']} acara kembar dihapus.{$dilewati}";
        $request->attributes->set('log_ket', $pesan);

        return back()->with('success', $pesan);
    }

    public function simpanAcara(simpanEventRequest $request, AcaraService $acara): RedirectResponse
    {
        $event = $acara->buat($request->validated());

        // Lanjut ke popup Atur acara (terbuka otomatis) supaya GL, poster, jendela, dan lokasi bisa langsung diisi.
        return redirect(route('ic.admin.acara', ['atur' => $event->kode]))
            ->with('success', 'Acara ' . ($event->venue ?? $event->kode) . ' ditambahkan. Lengkapi pengaturannya di popup Atur acara.');
    }

    /**
     * Atur acara sekarang berupa popup di halaman Pengaturan. Permintaan dari popup (fetch, atau ?fragmen=1) mendapat
     * isi popup saja; kunjungan biasa ke alamat ini (tautan lama dari halaman Hari H dan Undian GL, bookmark) dialihkan
     * ke daftar jadwal dengan popup terbuka. Sandi acara hanya dirender untuk satu acara yang sedang dibuka.
     */
    public function atur(string $kode, Request $request)
    {
        $event = ic_event::query()->where('kode', $kode)->firstOrFail();

        if (! $request->ajax() && ! $request->boolean('fragmen')) {
            return redirect(route('ic.admin.acara', ['atur' => $event->kode]));
        }

        return response()
            ->view('pages.ic-cms.events.edit-dialog', [
                'event' => $event,
                'posterUrl' => $this->urlPoster($event),
            ])
            ->header('Cache-Control', 'no-store, private');
    }

    /** Kolom acara yang dibandingkan untuk rincian di Log > Aktivitas admin (urutan = urutan tampil). */
    private const LABEL_LOG = [
        'tanggal' => 'Tanggal show',
        'tipe' => 'Tipe acara',
        'venue' => 'Venue',
        'kota' => 'Kota',
        'deskripsi' => 'Deskripsi singkat',
        'poster' => 'Poster',
        'kuota_gl' => 'Kuota GL',
        'mode_gl' => 'Sistem GL',
        'username_acara' => 'Username acara',
        'sandi_acara' => 'Sandi acara',
        'petunjuk_masuk' => 'Petunjuk masuk pemenang',
        'jendela_mulai' => 'Check-in dibuka',
        'jendela_selesai' => 'Check-in ditutup',
        'poin_gl' => 'Poin GL',
        'poin_mandiri' => 'Poin check-in mandiri',
    ];

    private const FORMAT_LOG = [
        'tanggal' => 'date',
        'jendela_mulai' => 'datetime',
        'jendela_selesai' => 'datetime',
        'kuota_gl' => 'angka',
        'poin_gl' => 'angka',
        'poin_mandiri' => 'angka',
    ];

    /** Catat rincian perubahan acara (sebelum → sesudah) untuk Log. Sandi hanya "diganti", tulisan panjang hanya "diubah". */
    private function catatRincian(Request $request, array $sebelum, ic_event $event, string $ringkasan): void
    {
        $baris = RincianPerubahan::bandingkan(
            $sebelum,
            $event->only(array_keys(self::LABEL_LOG)),
            self::LABEL_LOG,
            self::FORMAT_LOG,
            rahasia: ['sandi_acara'],
            teks: ['deskripsi', 'petunjuk_masuk', 'poster'],
        );

        // Request global, bukan $request: FormRequest adalah salinan, sedangkan middleware CatatAktivitas membaca yang asli.
        $asli = request();
        $nama = $event->venue ?? $event->kode;
        $asli->attributes->set('log_ket', $baris === []
            ? "{$ringkasan} {$nama}: tidak ada yang berubah."
            : "{$ringkasan} {$nama}: " . RincianPerubahan::ringkas($baris) . ' diubah.');
        $asli->attributes->set('log_rincian', $baris);
    }

    public function simpanAtur(string $kode, aturAcaraRequest $request, ImageProcessor $gambar): RedirectResponse
    {
        $event = ic_event::query()->where('kode', $kode)->firstOrFail();
        $sebelum = $event->only(array_keys(self::LABEL_LOG));
        $d = $request->validated();

        $data = [
            'tanggal' => $d['tanggal'],
            'tipe' => $d['tipe'],
            'venue' => $d['venue'] ?? null,
            'kota' => $d['kota'] ?? null,
            'deskripsi' => $d['deskripsi'] ?? null,
            'petunjuk_masuk' => $d['petunjuk_masuk'] ?? null,
            'username_acara' => $d['username_acara'] ?? null,
            'poin_gl' => $d['poin_gl'] ?? null,
            'poin_mandiri' => $d['poin_mandiri'] ?? null,
            'jendela_mulai' => $d['jendela_mulai'] ?? null,
            'jendela_selesai' => $d['jendela_selesai'] ?? null,
        ];

        // Setelah undian selesai hasilnya terkunci: kuota dan sistem GL tidak lagi diubah dari sini. Jadwal GL ditanam
        // di sistem (config inner_circle.gl), jadi tidak ada isian waktu undian.
        if ($event->status_undian !== ic_event::UNDIAN_SELESAI) {
            $kuota = (int) ($d['kuota_gl'] ?? 0) > 0 ? (int) $d['kuota_gl'] : null;
            $mode = $d['mode_gl'] ?? $event->mode_gl ?? ic_event::MODE_UNDIAN;
            $terisi = $event->antreanGl()->count();

            // Sistem GL tidak bisa diganti setelah ada anggota yang antri (aturan mainnya beda, hasilnya bisa tidak adil).
            if ($mode !== ($event->mode_gl ?? ic_event::MODE_UNDIAN) && $terisi > 0) {
                return back()->withInput()->withErrors(['mode_gl' => "Sistem GL tidak bisa diganti karena sudah ada {$terisi} anggota yang antri."]);
            }
            // Rebutan: kuota tidak boleh di bawah slot yang sudah dipegang anggota.
            if ($mode === ic_event::MODE_REBUTAN && $terisi > (int) $kuota) {
                return back()->withInput()->withErrors(['kuota_gl' => "Kuota tidak boleh di bawah {$terisi}: sudah segitu slot yang dipegang anggota."]);
            }

            $data['kuota_gl'] = $kuota;
            $data['mode_gl'] = $mode;
        }

        // Sandi tampil apa adanya di form (kode yang bisa dibaca tim): kosong = tidak berubah, centang hapus = dikosongkan.
        if (! empty($d['hapus_sandi'])) {
            $data['sandi_acara'] = null;
        } elseif (filled($d['sandi_acara'] ?? null)) {
            $data['sandi_acara'] = $d['sandi_acara'];
        }

        // Begitu admin mengubah tanggal, kota, atau venue acara hasil Bandsintown, sinkron berikutnya tidak menimpanya lagi.
        if (
            $event->sumber === 'bandsintown'
            && ($event->tanggal->toDateString() !== $data['tanggal'] || $event->kota !== $data['kota'] || $event->venue !== $data['venue'])
        ) {
            $data['sumber'] = 'manual';
        }

        $posterBaru = null;
        $posterLama = $event->poster;
        if ($request->hasFile('poster')) {
            try {
                // Poster acara selalu 9:16 (dipotong dari tengah); sisi terpanjang 1600 px = 900 x 1600.
                $posterBaru = $gambar->simpanWebp($request->file('poster'), 'inner-circle/acara', 1600, 82, 9 / 16);
            } catch (GambarGagal $e) {
                return back()->withInput()->withErrors(['poster' => $e->getMessage()]);
            }
            $data['poster'] = $posterBaru;
        } elseif (! empty($d['hapus_poster'])) {
            $data['poster'] = null;
        }

        $event->update($data);

        // Data GL yang tadinya kurang kini lengkap: antrean tidak lagi berstatus tertunda.
        $event->refresh();
        if ($event->status_undian === ic_event::UNDIAN_TERTUNDA && $event->glLengkap()) {
            $event->update(['status_undian' => ic_event::UNDIAN_BELUM]);
        }

        if ($posterLama && ($posterBaru || ! empty($d['hapus_poster']))) {
            Storage::disk('public')->delete($posterLama);
        }

        $this->catatRincian($request, $sebelum, $event->refresh(), 'Pengaturan acara');

        return redirect($this->urlDaftarAcara($request))
            ->with('success', 'Pengaturan acara ' . ($event->venue ?? $event->kode) . ' disimpan.');
    }

    private function urlPoster(ic_event $event): ?string
    {
        return $event->poster && Storage::disk('public')->exists($event->poster) ? Storage::url($event->poster) : null;
    }

    public function ubahAcara(string $kode, simpanEventRequest $request): RedirectResponse
    {
        $event = ic_event::query()->where('kode', $kode)->firstOrFail();
        $sebelum = $event->only(array_keys(self::LABEL_LOG));

        // Token dan kode tidak ikut berubah: QR yang sudah dicetak tetap berlaku.
        $data = $request->validated();

        // Begitu admin mengubah tanggal, kota, atau venue acara hasil Bandsintown, sinkron berikutnya tidak menimpanya lagi.
        if (
            $event->sumber === 'bandsintown'
            && ($event->tanggal->toDateString() !== $data['tanggal'] || $event->kota !== $data['kota'] || $event->venue !== $data['venue'])
        ) {
            $data['sumber'] = 'manual';
        }

        $event->update($data);
        $this->catatRincian($request, $sebelum, $event->refresh(), 'Data acara');

        return back()->with('success', 'Acara ' . ($event->venue ?? $event->kode) . ' diperbarui.');
    }

    public function hapusAcara(string $kode): RedirectResponse
    {
        $event = ic_event::query()->where('kode', $kode)->firstOrFail();

        if ($event->poin()->exists()) {
            return back()->with('error', 'Acara ini sudah punya check-in anggota, jadi tidak bisa dihapus. Ubah datanya saja bila ada yang salah.');
        }

        $event->delete();

        return back()->with('success', 'Acara dihapus.');
    }

    /**
     * Hapus sekaligus acara yang disembunyikan dari anggota (`tersembunyi`) atau semua acara bulan lalu (`bulan-lalu`).
     * Acara yang sudah punya check-in anggota dilewati supaya riwayat poin tetap ada.
     */
    public function hapusMassal(string $jenis, Request $request, AcaraService $acara): RedirectResponse
    {
        [$query, $sebutan] = match ($jenis) {
            'tersembunyi' => [ic_event::query()->tersembunyi(), 'yang disembunyikan'],
            'bulan-lalu' => [ic_event::query()->bulanLalu(), 'bulan ' . now()->subMonthNoOverflow()->locale('id')->translatedFormat('F Y')],
            default => abort(404),
        };

        $hasil = $acara->hapusMassal($query);
        $dilewati = $hasil['dilewati'] > 0
            ? " {$hasil['dilewati']} acara dipertahankan karena sudah punya check-in anggota."
            : '';

        if ($hasil['dihapus'] === 0) {
            return back()->with('error', $hasil['dilewati'] > 0
                ? "Tidak ada acara {$sebutan} yang dihapus.{$dilewati}"
                : "Tidak ada acara {$sebutan} untuk dihapus.");
        }

        $pesan = "{$hasil['dihapus']} acara {$sebutan} dihapus.{$dilewati}";
        $request->attributes->set('log_ket', $pesan);

        return back()->with('success', $pesan);
    }

    /** Sembunyikan atau tampilkan acara di daftar anggota (bukan menghapus; QR dan check-in tidak berubah). */
    public function ubahTampil(string $kode, Request $request): RedirectResponse
    {
        $event = ic_event::query()->where('kode', $kode)->firstOrFail();
        $event->balikTampilAnggota();

        $nama = $event->venue ?? $event->kode;
        $request->attributes->set('log_ket', $event->tampil_di_anggota
            ? "Acara {$nama} ditampilkan lagi di daftar anggota."
            : "Acara {$nama} disembunyikan dari daftar anggota.");

        return back()->with('success', $event->tampil_di_anggota
            ? "Acara {$nama} tampil lagi di daftar anggota."
            : "Acara {$nama} disembunyikan dari daftar anggota.");
    }

    /** Tarik jadwal tour dari Bandsintown. Hasilnya dirangkum dalam satu pesan. */
    public function sinkronBandsintown(BandsintownService $bit): RedirectResponse
    {
        if (! BandsintownService::tersedia()) {
            return back()->with('error', 'BANDSINTOWN_APP_ID belum diisi di .env (lihat README, bagian Bandsintown).');
        }

        try {
            $hasil = $bit->sinkron();
        } catch (SinkronGagal $e) {
            return back()->with('error', $e->getMessage());
        }

        $pesan = "Bandsintown: {$hasil['total']} acara dibaca, {$hasil['dibuat']} baru, {$hasil['diperbarui']} diperbarui, {$hasil['terhubung']} ditautkan ke acara yang sudah ada.";
        if ($hasil['kembar'] > 0) {
            $pesan .= " {$hasil['kembar']} listing kembar dari Bandsintown dilewati (tanggal dan venue sama dengan acara yang sudah ada).";
        }
        if ($hasil['hilang']) {
            $pesan .= ' Tidak lagi ada di Bandsintown (cek manual, tidak dihapus otomatis): ' . implode('; ', array_slice($hasil['hilang'], 0, 5)) . '.';
        }

        return redirect(route('ic.admin.acara') . '#jadwal')->with('success', $pesan);
    }

    public function imporAcara(imporEventRequest $request, AcaraService $acara): RedirectResponse
    {
        $hasil = $acara->imporCsv($request->file('csv')->getRealPath());

        if ($hasil['galat']) {
            $galat = array_slice($hasil['galat'], 0, 10);
            if (count($hasil['galat']) > 10) {
                $galat[] = 'Dan ' . (count($hasil['galat']) - 10) . ' galat lainnya. Tidak ada jadwal yang diimpor.';
            } else {
                $galat[] = 'Tidak ada jadwal yang diimpor. Perbaiki berkasnya lalu coba lagi.';
            }

            return back()->withErrors(['csv' => $galat]);
        }

        return redirect(route('ic.admin.acara') . '#jadwal')
            ->with('success', "Impor selesai: {$hasil['dibuat']} acara baru, {$hasil['diperbarui']} diperbarui.");
    }
}