<?php

namespace App\Services\InnerCircle;

use App\Models\ic_event;
use App\Services\AktivitasService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;

/**
 * Pembuatan acara dan impor jadwal dari CSV (dipakai dashboard CMS dan seeder contoh).
 */
class AcaraService
{
    public const KOLOM_CSV = ['kode', 'tanggal', 'kota', 'venue', 'tipe'];

    /** Kode otomatis seperti di data contoh: WS26-1008 (tahun 2 digit, bulan, hari); kembar diberi akhiran -B, -C, ... */
    public function buatKode(Carbon $tanggal): string
    {
        $dasar = 'WS' . $tanggal->format('y') . '-' . $tanggal->format('md');
        $kode = $dasar;
        $akhiran = 'B';

        while (ic_event::query()->where('kode', $kode)->exists()) {
            $kode = $dasar . '-' . $akhiran++;
            if ($akhiran > 'Z') {
                throw new InvalidArgumentException('Terlalu banyak acara di tanggal yang sama.');
            }
        }

        return $kode;
    }

    /**
     * Hapus banyak acara sekaligus (tombol hapus massal di CMS dan hapus otomatis harian). Acara yang sudah punya
     * check-in anggota dilewati: riwayat poin anggota harus tetap ada (relasi ic_poin ke acara bersifat restrict,
     * sama seperti aturan hapus satu acara). Pemeriksaan dan penanda acara ikut terhapus bersama
     * acaranya. Antrean GL TIDAK ikut terhapus: barisnya tetap jadi riwayat anggota (lihat ic_event::booted).
     * Berkas poster ikut dibersihkan dari disk.
     *
     * @param  Builder<ic_event>  $acara
     * @return array{dihapus: int, dilewati: int}
     */
    public function hapusMassal(Builder $acara): array
    {
        $dihapus = 0;
        $dilewati = 0;

        foreach ($acara->orderBy('id_event')->get() as $event) {
            if ($event->poin()->exists()) {
                $dilewati++;

                continue;
            }

            $poster = $event->poster;

            try {
                $event->delete();
            } catch (QueryException) {
                // Check-in masuk tepat saat dihapus dan ditolak relasi poin: perlakukan sama dengan yang dilewati.
                $dilewati++;

                continue;
            }

            $dihapus++;

            if (filled($poster)) {
                try {
                    Storage::disk('public')->delete($poster);
                } catch (Throwable) {
                    // Berkas yatim tidak boleh menggagalkan penghapusan acara.
                }
            }
        }

        return ['dihapus' => $dihapus, 'dilewati' => $dilewati];
    }

    /**
     * Hapus otomatis (jadwal harian): acara yang lebih lama dari bulan lalu. Yang sudah punya check-in dipertahankan.
     * Bila ada yang terhapus, satu baris tercatat di Log aktivitas CMS Inner Circle (pelaku `sistem`).
     *
     * @return array{dihapus: int, dilewati: int}
     */
    public function hapusOtomatis(): array
    {
        $hasil = $this->hapusMassal(ic_event::query()->lewatDuaBulan());

        if ($hasil['dihapus'] > 0) {
            app(AktivitasService::class)->catat(
                'Acara lama dihapus otomatis',
                $hasil['dihapus'] . ' acara yang lebih lama dari bulan lalu dihapus otomatis'
                    . ($hasil['dilewati'] > 0 ? " ({$hasil['dilewati']} dipertahankan karena sudah punya check-in anggota)." : '.'),
                'berhasil',
                'inner-circle',
                'sistem',
            );
        }

        return $hasil;
    }

    /**
     * Acara kembar: lebih dari satu acara dengan tanggal dan venue yang sama (biasanya listing ganda dari Bandsintown,
     * lihat BandsintownService). Tiap kelompok dikembalikan dengan satu acara yang DIPERTAHANKAN (yang paling lengkap
     * pengaturannya) dan sisanya. Sisa yang sudah punya check-in atau pendaftaran GL anggota tidak boleh dihapus.
     *
     * @return array<int, array{pertahankan: ic_event, lainnya: array<int, ic_event>, bisa_hapus: array<int, ic_event>, terkunci: array<int, ic_event>}>
     */
    public function kelompokKembar(): array
    {
        $semua = ic_event::query()->withCount(['poin', 'antreanGl'])->orderBy('id_event')->get();
        $bit = app(BandsintownService::class);
        $kelompok = [];

        foreach ($semua->groupBy(fn(ic_event $e) => $e->tanggal->toDateString()) as $harian) {
            $dipakai = [];

            foreach ($harian as $e) {
                if (isset($dipakai[$e->getKey()])) {
                    continue;
                }

                $gugus = $harian->filter(fn(ic_event $x) => ! isset($dipakai[$x->getKey()])
                    && ($x->is($e) || $bit->mirip($x->venue, $e->venue)))->values();

                foreach ($gugus as $x) {
                    $dipakai[$x->getKey()] = true;
                }

                if ($gugus->count() < 2) {
                    continue;
                }

                // Yang dipertahankan: paling banyak dipakai anggota, lalu paling lengkap diatur, lalu yang paling awal dibuat.
                $urut = $gugus->sortBy([
                    fn($a, $b) => (int) ($b->poin_count > 0) <=> (int) ($a->poin_count > 0),
                    fn($a, $b) => (int) ($b->antrean_gl_count > 0) <=> (int) ($a->antrean_gl_count > 0),
                    fn($a, $b) => $this->kelengkapan($b) <=> $this->kelengkapan($a),
                    fn($a, $b) => $a->getKey() <=> $b->getKey(),
                ])->values();

                $lainnya = $urut->slice(1)->values();

                $kelompok[] = [
                    'pertahankan' => $urut->first(),
                    'lainnya' => $lainnya->all(),
                    'bisa_hapus' => $lainnya->filter(fn($x) => (int) $x->poin_count === 0 && (int) $x->antrean_gl_count === 0)->values()->all(),
                    'terkunci' => $lainnya->filter(fn($x) => (int) $x->poin_count > 0 || (int) $x->antrean_gl_count > 0)->values()->all(),
                ];
            }
        }

        return $kelompok;
    }

    /**
     * Isi popup konfirmasi "Rapikan acara kembar": satu butir per kelompok kembar, berisi tanggal, acara yang
     * dipertahankan, yang akan dihapus, dan yang dilewati karena sudah dipakai anggota. Admin bisa memeriksa nama
     * acaranya dulu sebelum menekan "Ya, rapikan". Kelompok yang tidak ada yang bisa dihapus tidak ditampilkan.
     *
     * @return array<int, array{judul: string, baris: array<int, array{0: string, 1: string}>}>
     */
    public function daftarKonfirmasiKembar(): array
    {
        $daftar = [];

        foreach ($this->kelompokKembar() as $k) {
            if ($k['bisa_hapus'] === []) {
                continue;
            }

            $nama = fn(array $acara) => implode(', ', array_map(fn(ic_event $e) => $this->labelAcara($e), $acara));
            $baris = [
                ['Dipertahankan', $this->labelAcara($k['pertahankan'])],
                ['Dihapus', $nama($k['bisa_hapus'])],
            ];

            if ($k['terkunci'] !== []) {
                $baris[] = ['Tidak dihapus (sudah dipakai anggota)', $nama($k['terkunci'])];
            }

            $daftar[] = [
                'judul' => $k['pertahankan']->tanggal->locale('id')->translatedFormat('D, j M Y'),
                'baris' => $baris,
            ];
        }

        return $daftar;
    }

    /** "Nama venue · Kota · KODE": kode ikut supaya dua acara kembar yang namanya persis sama tetap bisa dibedakan. */
    private function labelAcara(ic_event $e): string
    {
        return collect([$e->venue ?: 'Tanpa nama venue', $e->kota, $e->kode])->filter()->implode(' · ');
    }

    /** Skor sederhana: makin banyak pengaturan acara yang sudah diisi admin, makin tinggi. */
    private function kelengkapan(ic_event $e): int
    {
        return (int) $e->punya_gl
            + (int) ($e->lokasi_lat !== null)
            + (int) filled($e->poster)
            + (int) filled($e->username_acara)
            + (int) filled($e->deskripsi)
            + (int) ($e->tampil_anggota !== null);
    }

    /**
     * Hapus acara kembar yang aman dihapus (belum punya check-in dan pendaftaran GL). Acara yang dipertahankan
     * menyimpan tautan Bandsintown bila sebelumnya kosong, dan pengaduan yang menunjuk ke acara kembar dipindahkan ke
     * acara yang dipertahankan supaya konteksnya tidak hilang.
     *
     * @return array{dihapus: int, dilewati: int}
     */
    public function rapikanKembar(): array
    {
        $dihapus = 0;
        $dilewati = 0;

        foreach ($this->kelompokKembar() as $k) {
            $dilewati += count($k['terkunci']);

            foreach ($k['bisa_hapus'] as $x) {
                $poster = $x->poster;

                try {
                    DB::transaction(function () use ($x, $k) {
                        $utama = $k['pertahankan'];

                        if ($utama->bit_id === null && $x->bit_id !== null) {
                            $bitId = $x->bit_id;
                            $bitUrl = $x->bit_url;
                            $x->forceFill(['bit_id' => null])->save();
                            $utama->forceFill(['bit_id' => $bitId, 'bit_url' => $bitUrl])->save();
                        }

                        \App\Models\ic_pengaduan::query()
                            ->where('event_id', $x->getKey())
                            ->update(['event_id' => $utama->getKey()]);

                        $x->delete();
                    });
                } catch (QueryException) {
                    $dilewati++;

                    continue;
                }

                $dihapus++;

                if (filled($poster) && $poster !== $k['pertahankan']->poster) {
                    try {
                        Storage::disk('public')->delete($poster);
                    } catch (Throwable) {
                        // Berkas yatim tidak boleh menggagalkan perapian.
                    }
                }
            }
        }

        return ['dihapus' => $dihapus, 'dilewati' => $dilewati];
    }

    /** @param  array{tanggal: string, tipe: string, kota?: ?string, venue?: ?string, jendela_mulai?: ?string, jendela_selesai?: ?string}  $data */
    public function buat(array $data, ?string $kode = null): ic_event
    {
        $tanggal = Carbon::parse($data['tanggal'])->startOfDay();

        return ic_event::create([
            'kode' => $kode ?: $this->buatKode($tanggal),
            'tanggal' => $tanggal->toDateString(),
            'kota' => $data['kota'] ?? null,
            'venue' => $data['venue'] ?? null,
            'tipe' => $data['tipe'],
            'token' => ic_event::buatToken(),
            'token_dibuat_pada' => now(),
            'jendela_mulai' => $data['jendela_mulai'] ?? null,
            'jendela_selesai' => $data['jendela_selesai'] ?? null,
        ]);
    }

    /**
     * Impor jadwal dari CSV (kolom: kode, tanggal, kota, venue, tipe). Semua atau tidak sama sekali:
     * satu baris salah membatalkan seluruh impor. Kode yang sudah ada diperbarui (token tidak berubah).
     *
     * @return array{dibuat: int, diperbarui: int, galat: array<int, string>}
     */
    public function imporCsv(string $jalur, int $maksBaris = 500): array
    {
        $buka = fopen($jalur, 'r');
        if ($buka === false) {
            return ['dibuat' => 0, 'diperbarui' => 0, 'galat' => ['Berkas tidak bisa dibaca.']];
        }

        $baris = [];
        $galat = [];
        $judul = null;
        $nomor = 0;

        while (($kolom = fgetcsv($buka, 0, ',', '"', '\\')) !== false) {
            $nomor++;
            if ($kolom === [null] || $kolom === []) {
                continue;
            }

            if ($judul === null) {
                // Buang tanda urutan byte (BOM) yang sering ditambahkan Excel di awal berkas.
                $kolom[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $kolom[0]);
                $judul = array_map(fn($k) => strtolower(trim((string) $k)), $kolom);
                $hilang = array_diff(self::KOLOM_CSV, $judul);
                if ($hilang) {
                    fclose($buka);

                    return ['dibuat' => 0, 'diperbarui' => 0, 'galat' => ['Kolom wajib belum lengkap. Harus ada: ' . implode(', ', self::KOLOM_CSV) . '.']];
                }

                continue;
            }

            if (count($baris) >= $maksBaris) {
                $galat[] = "Terlalu banyak baris (maksimal {$maksBaris}).";
                break;
            }

            $kolom = array_pad($kolom, count($judul), '');
            $data = array_combine($judul, array_slice($kolom, 0, count($judul)));
            $data = array_map(fn($v) => trim((string) $v), $data);

            $tanggal = null;
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['tanggal'])) {
                try {
                    $tanggal = Carbon::createFromFormat('!Y-m-d', $data['tanggal']);
                } catch (\Throwable) {
                    $tanggal = null;
                }
            }

            if (! $tanggal || $tanggal->format('Y-m-d') !== $data['tanggal']) {
                $galat[] = "Baris {$nomor}: tanggal harus berformat YYYY-MM-DD.";
            }
            if (! array_key_exists(strtolower($data['tipe']), app(IcPilihan::class)->tipeEvent())) {
                $galat[] = "Baris {$nomor}: tipe harus festival, club, atau private.";
            }
            if (mb_strlen($data['kode']) > 20 || mb_strlen($data['kota']) > 60 || mb_strlen($data['venue']) > 80) {
                $galat[] = "Baris {$nomor}: kode, kota, atau venue terlalu panjang.";
            }

            $baris[] = [
                'kode' => $data['kode'],
                'tanggal' => $tanggal,
                'kota' => $data['kota'] !== '' ? $data['kota'] : null,
                'venue' => $data['venue'] !== '' ? $data['venue'] : null,
                'tipe' => strtolower($data['tipe']),
            ];
        }
        fclose($buka);

        if ($judul === null) {
            return ['dibuat' => 0, 'diperbarui' => 0, 'galat' => ['Berkas kosong.']];
        }
        if (! $baris && ! $galat) {
            return ['dibuat' => 0, 'diperbarui' => 0, 'galat' => ['Tidak ada baris jadwal di berkas ini.']];
        }
        if ($galat) {
            return ['dibuat' => 0, 'diperbarui' => 0, 'galat' => $galat];
        }

        $dibuat = 0;
        $diperbarui = 0;

        DB::transaction(function () use ($baris, &$dibuat, &$diperbarui) {
            foreach ($baris as $b) {
                $ada = $b['kode'] !== '' ? ic_event::query()->where('kode', $b['kode'])->first() : null;

                if ($ada) {
                    $ada->update([
                        'tanggal' => $b['tanggal']->toDateString(),
                        'kota' => $b['kota'],
                        'venue' => $b['venue'],
                        'tipe' => $b['tipe'],
                    ]);
                    $diperbarui++;
                } else {
                    $this->buat($b, $b['kode'] !== '' ? $b['kode'] : null);
                    $dibuat++;
                }
            }
        });

        return ['dibuat' => $dibuat, 'diperbarui' => $diperbarui, 'galat' => []];
    }
}