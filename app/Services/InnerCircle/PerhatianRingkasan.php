<?php

namespace App\Services\InnerCircle;

use App\Models\ic_claim;
use App\Models\ic_event;
use App\Models\ic_pemeriksaan;
use App\Models\ic_pengaduan;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Bahan "Perlu perhatian" di Ringkasan CMS Inner Circle: hal-hal yang menunggu tindakan tim, diurutkan dari yang paling
 * mendesak, ditambah acara 7 hari ke depan beserta kesiapannya (titik lokasi, GL, undian).
 *
 * Tingkat: `mendesak` (bisa menghambat acara atau ada masalah teknis), `penting` (antrean kerja biasa).
 * Hanya MEMBACA data; tidak mengubah apa pun.
 */
class PerhatianRingkasan
{
    public const HARI_KE_DEPAN = 7;

    /**
     * @return array{perhatian: array<int, array<string, mixed>>, acara: Collection<int, ic_event>}
     */
    public function susun(Carbon $sekarang, int $errorLogTerbuka = 0): array
    {
        $acara = $this->acaraDekat($sekarang);
        $butir = [];

        // Acara tanpa titik lokasi tidak bisa dibuka check-in-nya.
        $tanpaTitik = $acara->filter(fn(ic_event $e) => ! $e->lokasi_aktif)->values();
        if ($tanpaTitik->isNotEmpty()) {
            $hariIni = $tanpaTitik->contains(fn(ic_event $e) => $e->status_waktu === 'hari_ini');
            $butir[] = [
                'tingkat' => $hariIni ? 'mendesak' : 'penting',
                'ikon' => 'bi-geo-alt-fill',
                'judul' => $hariIni ? 'Acara hari ini belum diatur titik lokasi' : 'Acara mendatang belum diatur titik lokasi',
                'ket' => 'Check-in belum bisa dibuka tanpa titik lokasi: ' . $this->nama($tanpaTitik) . '.',
                'angka' => $tanpaTitik->count(),
                'href' => route('ic.admin.acara'),
                'cta' => 'Atur titik lokasi',
            ];
        }

        // GL punya kuota tetapi username atau sandi acara belum terisi: undian tidak bisa dijalankan.
        $glBelumLengkap = $acara->filter(
            fn(ic_event $e) => $e->punya_gl && ! $e->glLengkap() && $e->status_undian !== ic_event::UNDIAN_SELESAI
        )->values();
        if ($glBelumLengkap->isNotEmpty()) {
            $hariIni = $glBelumLengkap->contains(fn(ic_event $e) => $e->status_waktu === 'hari_ini');
            $butir[] = [
                'tingkat' => $hariIni ? 'mendesak' : 'penting',
                'ikon' => 'bi-ticket-perforated-fill',
                'judul' => 'Data GL belum lengkap',
                'ket' => 'Isi username dan sandi acara supaya GL gratisnya bisa jalan: ' . $this->nama($glBelumLengkap) . '.',
                'angka' => $glBelumLengkap->count(),
                'href' => route('ic.admin.acara'),
                'cta' => 'Lengkapi GL',
            ];
        }

        // Undian yang ditunda atau tertunda menunggu keputusan tim.
        $undianTertunda = ic_event::query()
            ->whereIn('status_undian', [ic_event::UNDIAN_DITUNDA, ic_event::UNDIAN_TERTUNDA])
            ->where('tanggal', '>=', $sekarang->copy()->subDay()->toDateString())
            ->orderBy('tanggal')
            ->get();
        if ($undianTertunda->isNotEmpty()) {
            $butir[] = [
                'tingkat' => 'mendesak',
                'ikon' => 'bi-hourglass-split',
                'judul' => $this->istilahGl($undianTertunda) . ' tertunda',
                'ket' => 'Anggota menunggu hasilnya: ' . $this->nama($undianTertunda) . '.',
                'angka' => $undianTertunda->count(),
                'href' => route('ic.admin.acara.harih.detail', $undianTertunda->first()->kode),
                'cta' => 'Buka Hari H',
            ];
        }

        if ($errorLogTerbuka > 0) {
            $butir[] = [
                'tingkat' => 'mendesak',
                'ikon' => 'bi-exclamation-triangle-fill',
                'judul' => 'Ada masalah di log',
                'ket' => $errorLogTerbuka . ' masalah belum ditandai selesai.',
                'angka' => $errorLogTerbuka,
                'href' => route('ic.admin.log.index'),
                'cta' => 'Cek log',
            ];
        }

        $pemeriksaan = ic_pemeriksaan::query()->where('status', ic_pemeriksaan::MENUNGGU)->count();
        if ($pemeriksaan > 0) {
            $butir[] = [
                'tingkat' => 'penting',
                'ikon' => 'bi-person-check-fill',
                'judul' => 'Pengajuan kehadiran menunggu',
                'ket' => 'Anggota yang GPS-nya gagal menunggu dicek.',
                'angka' => $pemeriksaan,
                'href' => route('ic.admin.acara.pemeriksaan'),
                'cta' => 'Periksa',
            ];
        }

        $klaim = ic_claim::query()->whereIn('status', ic_claim::statusMenunggu())->count();
        if ($klaim > 0) {
            $butir[] = [
                'tingkat' => 'penting',
                'ikon' => 'bi-inbox-fill',
                'judul' => 'Penukaran hadiah menunggu',
                'ket' => 'Poin anggota ditahan sampai penukarannya diproses.',
                'angka' => $klaim,
                'href' => route('ic.admin.klaim'),
                'cta' => 'Proses',
            ];
        }

        $pengaduan = ic_pengaduan::query()->whereIn('status', ic_pengaduan::statusTerbuka())->count();
        if ($pengaduan > 0) {
            $butir[] = [
                'tingkat' => 'penting',
                'ikon' => 'bi-chat-left-text-fill',
                'judul' => 'Ada keluhan dari anggota',
                'ket' => 'Pengaduan yang belum selesai ditangani.',
                'angka' => $pengaduan,
                'href' => route('ic.admin.anggota', ['pengaduan' => 'terbuka']),
                'cta' => 'Lihat keluhan',
            ];
        }

        // Yang mendesak dulu; urutan di dalam tingkat yang sama tetap seperti disusun di atas.
        usort($butir, fn($a, $b) => ($a['tingkat'] === 'mendesak' ? 0 : 1) <=> ($b['tingkat'] === 'mendesak' ? 0 : 1));

        return ['perhatian' => $butir, 'acara' => $acara];
    }

    /** Acara non-privat berikutnya: hari ini sampai 7 hari ke depan. */
    private function acaraDekat(Carbon $sekarang): Collection
    {
        return ic_event::query()
            ->withCount('antreanGl')
            ->whereBetween('tanggal', [$sekarang->toDateString(), $sekarang->copy()->addDays(self::HARI_KE_DEPAN)->toDateString()])
            ->orderBy('tanggal')
            ->orderBy('id_event')
            ->get()
            ->filter(fn(ic_event $e) => $e->bisa_checkin)
            ->values();
    }

    /** 'Undian GL', 'Rebutan GL', atau 'Undian/Rebutan GL' bila acaranya campur, supaya staf tahu sistem mana yang tertunda. */
    private function istilahGl(Collection $acara): string
    {
        $nama = $acara->map(fn(ic_event $e) => ic_gl_kata($e->mode_gl)['nama'])->unique()->sort()->values();

        return $nama->count() === 1 ? $nama->first() . ' GL' : 'Undian/Rebutan GL';
    }

    /** Dua nama venue pertama, sisanya diringkas. */
    private function nama(Collection $acara): string
    {
        $nama = $acara->take(2)->map(fn(ic_event $e) => $e->venue ?: $e->kode)->implode(', ');
        $sisa = $acara->count() - 2;

        return $sisa > 0 ? $nama . ' +' . $sisa . ' lainnya' : $nama;
    }
}