<?php

namespace App\Services\InnerCircle;

use App\Models\ic_aktivitas_online;
use App\Models\ic_event;
use App\Models\ic_pengaduan;
use App\Models\ic_poin;
use App\Models\member;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Angka untuk halaman Analisis anggota di CMS. Hanya menghitung. Anggota yang dinonaktifkan tidak ikut dihitung.
 */
class AnalisisAnggota
{
    /** Jarak "masih terjangkau" dari sebuah kota untuk datang ke acara (km, garis lurus). */
    public const RADIUS_KM = 75;

    private const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    /** Cocokkan isian domisili (dari daftar atau tulis sendiri, mis. "bekasi") dengan nama di daftar kota. */
    public function namaKota(?string $domisili): ?string
    {
        static $indeks = null;

        if ($indeks === null) {
            $indeks = [];
            $daftar = array_keys(config('kota_koordinat'));
            foreach ($daftar as $nama) {
                $indeks[$this->kunci($nama)] = $nama;
            }
            // Nama tanpa "Kota"/"Kabupaten": Kota didahulukan.
            foreach (['Kota ', 'Kabupaten '] as $awalan) {
                foreach ($daftar as $nama) {
                    if (str_starts_with($nama, $awalan)) {
                        $indeks[$this->kunci(substr($nama, strlen($awalan)))] ??= $nama;
                    }
                }
            }
        }

        return filled($domisili) ? ($indeks[$this->kunci($domisili)] ?? null) : null;
    }

    /**
     * Sebaran kota, titik tengah, dan usulan kota acara.
     *
     * @return array<string, mixed>
     */
    public function wilayah(?CarbonInterface $sekarang = null): array
    {
        $koordinat = config('kota_koordinat');
        $domisili = member::query()->whereNull('diblokir_pada')->whereNotNull('domisili')->pluck('domisili');

        $perKota = [];
        $takDikenal = [];
        foreach ($domisili as $isi) {
            $kota = $this->namaKota($isi);
            if ($kota === null) {
                $takDikenal[$isi] = ($takDikenal[$isi] ?? 0) + 1;
                continue;
            }
            $perKota[$kota] = ($perKota[$kota] ?? 0) + 1;
        }
        arsort($perKota);
        arsort($takDikenal);

        $jumlah = array_sum($perKota);
        $titikTengah = null;
        if ($jumlah > 0) {
            $lat = $lng = 0;
            foreach ($perKota as $kota => $n) {
                $lat += $koordinat[$kota][0] * $n / $jumlah;
                $lng += $koordinat[$kota][1] * $n / $jumlah;
            }
            $terdekat = collect($koordinat)->map(fn($k) => $this->jarak($lat, $lng, $k[0], $k[1]))->sort();
            $titikTengah = ['lat' => $lat, 'lng' => $lng, 'kota' => $terdekat->keys()->first()];
        }

        return [
            'kota' => collect($perKota)->map(fn($n, $kota) => [
                'nama' => $kota,
                'jumlah' => $n,
                'persen' => (int) round($n / $jumlah * 100),
                'lat' => $koordinat[$kota][0],
                'lng' => $koordinat[$kota][1],
            ])->values(),
            'terpetakan' => $jumlah,
            'takDikenal' => $takDikenal,
            'titikTengah' => $titikTengah,
            'usulan' => $this->usulanKota($perKota, $sekarang ?? now()),
        ];
    }

    /**
     * Kota dengan anggota terbanyak dalam radius. Anggota yang sudah masuk satu usulan tidak dihitung lagi, jadi usulan
     * berikutnya benar-benar wilayah lain (mis. Jabodetabek tidak muncul lima kali).
     *
     * @param  array<string, int>  $perKota
     */
    private function usulanKota(array $perKota, CarbonInterface $sekarang): array
    {
        $koordinat = config('kota_koordinat');
        $acara = ic_event::query()->where('tipe', '!=', 'private')->get(['tanggal', 'kota', 'lokasi_lat', 'lokasi_lng']);
        $sisa = $perKota;
        $hasil = [];

        while ($sisa !== [] && count($hasil) < 5) {
            $terbaik = null;
            foreach ($sisa as $pusat => $milikPusat) {
                $masuk = array_filter(
                    $sisa,
                    fn($kota) => $this->jarak(...$koordinat[$pusat], ...$koordinat[$kota]) <= self::RADIUS_KM,
                    ARRAY_FILTER_USE_KEY,
                );
                $skor = [array_sum($masuk), $milikPusat];
                if ($terbaik === null || $skor > $terbaik['skor']) {
                    $terbaik = ['pusat' => $pusat, 'skor' => $skor, 'masuk' => $masuk];
                }
            }

            $dekat = $acara->filter(fn(ic_event $e) => $this->acaraDekat($e, $terbaik['pusat']));
            $hariIni = $sekarang->toDateString();
            $hasil[] = [
                'kota' => $terbaik['pusat'],
                'anggota' => $terbaik['skor'][0],
                'sekitar' => array_values(array_diff(array_keys($terbaik['masuk']), [$terbaik['pusat']])),
                'mendatang' => $dekat->filter(fn($e) => $e->tanggal->toDateString() >= $hariIni)->min('tanggal'),
                'terakhir' => $dekat->filter(fn($e) => $e->tanggal->toDateString() < $hariIni)->max('tanggal'),
            ];
            $sisa = array_diff_key($sisa, $terbaik['masuk']);
        }

        return $hasil;
    }

    /** Acara di sekitar kota: pakai titik lokasi acara bila ada, kalau tidak cocokkan nama kotanya. */
    private function acaraDekat(ic_event $acara, string $kota): bool
    {
        $titik = config('kota_koordinat')[$kota];

        if ($acara->lokasi_lat !== null && $acara->lokasi_lng !== null) {
            return $this->jarak($titik[0], $titik[1], (float) $acara->lokasi_lat, (float) $acara->lokasi_lng) <= self::RADIUS_KM;
        }

        $namaAcara = $this->namaKota(preg_replace('/\s+city$/i', '', (string) $acara->kota));

        return $namaAcara !== null && $this->jarak(...$titik, ...config('kota_koordinat')[$namaAcara]) <= self::RADIUS_KM;
    }

    /** Dari terdaftar sampai rutin datang, plus keaktifan dan kegiatan utama. */
    public function keterlibatan(?CarbonInterface $sekarang = null): array
    {
        $sekarang ??= now();
        $aktif = fn() => member::query()->whereNull('diblokir_pada');
        $total = $aktif()->count();

        $checkin = ic_poin::query()->where('sumber', 'checkin')->whereIn('member_id', $aktif()->select('id_member'))
            ->selectRaw('member_id, count(*) as total')->groupBy('member_id')->pluck('total', 'member_id');

        $online = fn(int $hari) => ic_aktivitas_online::query()
            ->where('tanggal', '>', $sekarang->copy()->subDays($hari)->toDateString())
            ->whereIn('member_id', $aktif()->select('id_member'))
            ->distinct()->count('member_id');

        $kegiatan = $aktif()->whereNotNull('pekerjaan_jenis')->pluck('pekerjaan_jenis')->countBy()
            ->mapWithKeys(fn($n, $jenis) => [config("inner_circle.data_diri.kegiatan.{$jenis}.label", $jenis) => $n])
            ->sortDesc();

        return [
            'total' => $total,
            'tahap' => [
                'Terdaftar' => $total,
                'Email terverifikasi' => $aktif()->whereNotNull('email_verified_at')->count(),
                'Domisili diisi' => $aktif()->whereNotNull('domisili')->count(),
                'Nomor WhatsApp diisi' => $aktif()->whereNotNull('no_wa')->count(),
                'Pernah check-in' => $checkin->count(),
                'Check-in 2 kali atau lebih' => $checkin->filter(fn($n) => $n >= 2)->count(),
            ],
            'aktif7' => $online(7),
            'aktif30' => $online(30),
            'kegiatan' => $kegiatan,
        ];
    }

    /**
     * Apa kegiatan anggota: jumlah per jenis beserta isian pekerjaan atau kampusnya. Isian yang sama (beda huruf besar
     * atau spasi) digabung.
     *
     * @return array{terisi: int, total: int, jenis: array<int, array<string, mixed>>}
     */
    public function kegiatanUtama(): array
    {
        $aktif = member::query()->whereNull('diblokir_pada');
        $total = (clone $aktif)->count();
        $isian = $aktif->whereNotNull('pekerjaan_jenis')->toBase()->get(['pekerjaan_jenis', 'pekerjaan_detail']);
        $terisi = $isian->count();

        $jenis = $isian->groupBy('pekerjaan_jenis')->map(function (Collection $baris, string $kunci) use ($terisi) {
            $rincian = $baris->map(fn($b) => trim(preg_replace('/\s+/u', ' ', (string) $b->pekerjaan_detail)))
                ->filter()
                ->groupBy(fn(string $t) => mb_strtolower($t))
                ->map(fn(Collection $sama) => ['teks' => $sama->first(), 'jumlah' => $sama->count()])
                ->sortBy([['jumlah', 'desc'], ['teks', 'asc']])
                ->values();

            return [
                'label' => config("inner_circle.data_diri.kegiatan.{$kunci}.label", $kunci),
                'jumlah' => $baris->count(),
                'persen' => (int) round($baris->count() / $terisi * 100),
                'rincian' => $rincian,
            ];
        })->sortByDesc('jumlah')->values()->all();

        return ['terisi' => $terisi, 'total' => $total, 'jenis' => $jenis];
    }

    /** Cara daftar, acara paling ramai, anggota paling rajin, dan jenis keluhan yang paling sering. */
    public function sorotan(): array
    {
        $aktif = fn() => member::query()->whereNull('diblokir_pada');
        $checkin = fn() => ic_poin::query()->where('sumber', 'checkin')->whereIn('member_id', $aktif()->select('id_member'));

        $perAcara = $checkin()->whereNotNull('event_id')->selectRaw('event_id, count(*) as total')
            ->groupBy('event_id')->orderByDesc('total')->limit(5)->pluck('total', 'event_id');
        $acara = ic_event::query()->whereKey($perAcara->keys()->all())->get()->keyBy('id_event');

        $perAnggota = $checkin()->selectRaw('member_id, count(*) as total')
            ->groupBy('member_id')->orderByDesc('total')->orderBy('member_id')->limit(5)->pluck('total', 'member_id');
        $orang = member::query()->whereKey($perAnggota->keys()->all())->get()->keyBy('id_member');

        $google = $aktif()->where('daftar_via', member::VIA_GOOGLE)->count();

        return [
            'caraDaftar' => ['Google' => $google, 'Manual (sandi)' => $aktif()->count() - $google],
            'acara' => $perAcara->map(fn($n, $id) => ['acara' => $acara->get($id), 'jumlah' => $n])
                ->filter(fn($r) => $r['acara'])->values(),
            'rajin' => $perAnggota->map(fn($n, $id) => ['anggota' => $orang->get($id), 'jumlah' => $n])
                ->filter(fn($r) => $r['anggota'])->values(),
            'keluhan' => ic_pengaduan::query()->selectRaw('kategori, count(*) as total')->groupBy('kategori')
                ->orderByDesc('total')->pluck('total', 'kategori'),
        ];
    }

    /**
     * Pola jam online 30 hari terakhir. Nilai tiap sel = rata-rata jumlah anggota yang online pada hari dan jam itu,
     * dihitung sejak pencatatan pertama supaya hari sebelum fitur ini ada tidak dianggap sepi.
     */
    public function polaOnline(?CarbonInterface $sekarang = null): array
    {
        $sekarang = Carbon::instance($sekarang ?? now());
        $batas = $sekarang->copy()->subDays(29)->startOfDay();

        $baris = ic_aktivitas_online::query()
            ->where('tanggal', '>=', $batas->toDateString())
            ->whereIn('member_id', member::query()->whereNull('diblokir_pada')->select('id_member'))
            ->toBase()->get(['tanggal', 'jam']);

        if ($baris->isEmpty()) {
            return ['hari' => 0, 'sel' => [], 'maks' => 0, 'ramai' => [], 'sepi' => [], 'namaHari' => self::HARI];
        }

        $mulai = Carbon::parse($baris->min('tanggal'))->startOfDay();
        $jumlahHari = (int) $mulai->diffInDays($sekarang->copy()->startOfDay()) + 1;
        $kali = array_fill(0, 7, 0);
        for ($i = 0; $i < $jumlahHari; $i++) {
            $kali[$mulai->copy()->addDays($i)->dayOfWeekIso - 1]++;
        }

        $hitung = array_fill(0, 7, array_fill(0, 24, 0));
        $perJam = array_fill(0, 24, 0);
        foreach ($baris as $b) {
            $hitung[Carbon::parse($b->tanggal)->dayOfWeekIso - 1][(int) $b->jam]++;
            $perJam[(int) $b->jam]++;
        }

        $sel = [];
        foreach ($hitung as $h => $jam) {
            $sel[$h] = array_map(fn($n) => $kali[$h] > 0 ? round($n / $kali[$h], 1) : null, $jam);
        }

        $rata = collect($perJam)->map(fn($n) => round($n / $jumlahHari, 1));

        return [
            'hari' => $jumlahHari,
            'sel' => $sel,
            'maks' => max(array_map(fn($j) => max(array_map('floatval', $j)), $sel)),
            'ramai' => $rata->filter()->sortDesc()->take(3)->all(),
            'sepi' => $rata->sort()->take(3)->all(),
            'namaHari' => self::HARI,
        ];
    }

    /** Ringkasan online satu anggota untuk halaman detail (30 hari terakhir). */
    public function onlineAnggota(member $anggota, ?CarbonInterface $sekarang = null): array
    {
        $sekarang ??= now();
        $semua = ic_aktivitas_online::query()->where('member_id', $anggota->getKey())->get();
        $bulan = $semua->filter(fn($b) => $b->tanggal > $sekarang->copy()->subDays(30)->toDateString());

        return [
            'terakhir' => $semua->max('terakhir_pada'),
            'hariAktif' => $bulan->pluck('tanggal')->unique()->count(),
            'menit' => (int) $bulan->sum('menit'),
            'jam' => $bulan->groupBy('jam')->map(fn(Collection $b) => $b->sum('menit'))->sortDesc()->take(3)->keys()->all(),
        ];
    }

    private function kunci(string $nama): string
    {
        return preg_replace('/[^a-z]/', '', mb_strtolower(preg_replace('/^\s*kab\.?\s/i', 'kabupaten ', $nama)));
    }

    /** Jarak garis lurus (haversine) dalam km. */
    private function jarak(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;

        return 12742 * asin(min(1, sqrt($a)));
    }
}