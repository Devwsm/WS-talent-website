<?php

namespace App\Services\InnerCircle;

use App\Models\ic_event;
use App\Models\ic_gl_antrean;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Bahan halaman Kelola GL di CMS Inner Circle dan teaser di beranda CMS: semua acara yang punya kuota GL, jumlah
 * antrean tiap acara, dan catatan "apa yang perlu diurus staf". Hanya membaca, tidak mengubah apa pun.
 */
class GlRingkasan
{
    /** Pilihan tampilan di halaman Kelola GL (?tampil=). */
    public const TAMPIL = ['mendatang', 'perhatian', 'undian', 'rebutan', 'selesai', 'semua'];

    /**
     * Semua acara ber-GL, urut tanggal. Tiap baris: event, jumlah antrean per status, selesai (undian atau rebutan
     * sudah final), perhatian (perlu tindakan staf), dan tindakan (kalimat singkat apa yang perlu dilakukan).
     *
     * @return Collection<int, object>
     */
    public function semua(?Carbon $sekarang = null): Collection
    {
        $sekarang ??= now();

        return ic_event::query()
            ->where('kuota_gl', '>', 0)
            ->withCount([
                'antreanGl as jumlah_semua',
                'antreanGl as jumlah_antri' => fn($q) => $q->where('status', ic_gl_antrean::ANTRI),
                'antreanGl as jumlah_menang' => fn($q) => $q->where('status', ic_gl_antrean::MENANG),
                'antreanGl as jumlah_kalah' => fn($q) => $q->where('status', ic_gl_antrean::TIDAK_TERPILIH),
            ])
            ->orderBy('tanggal')
            ->orderBy('id_event')
            ->get()
            ->map(fn(ic_event $e) => $this->baris($e, $sekarang))
            ->values();
    }

    private function baris(ic_event $e, Carbon $sekarang): object
    {
        $selesai = $e->status_undian === ic_event::UNDIAN_SELESAI;
        $rebutan = (bool) $e->gl_rebutan;
        $aksiJalan = $rebutan ? 'kunci' : 'undi';
        $tindakan = null;

        if (! $selesai) {
            $lewatHari = $e->tanggal->copy()->startOfDay()->lt($sekarang->copy()->startOfDay());

            if ($e->status_undian === ic_event::UNDIAN_DITUNDA) {
                $tindakan = ($rebutan ? 'Penguncian' : 'Undian') . ' ditunda admin. Lanjutkan di panel supaya jalan sesuai jadwal.';
            } elseif ($e->status_undian === ic_event::UNDIAN_TERTUNDA) {
                $tindakan = 'Data GL belum lengkap saat waktunya tiba. Lengkapi dulu, lalu ' . $aksiJalan . ' sekarang dari panel.';
            } elseif (! $e->glLengkap()) {
                $tindakan = 'Username atau sandi acara belum diisi. Lengkapi di Atur acara supaya GL bisa jalan.';
            } elseif ($lewatHari) {
                $tindakan = 'Acara sudah lewat tapi GL belum selesai. Buka panel untuk ' . $aksiJalan . ' sekarang.';
            }
        }

        return (object) [
            'event' => $e,
            'selesai' => $selesai,
            'perhatian' => $tindakan !== null,
            'tindakan' => $tindakan,
        ];
    }

    /** Masih relevan untuk dipantau: acara hari ini dan seterusnya, atau yang perlu tindakan staf. */
    private function mendatang(object $r, Carbon $sekarang): bool
    {
        return $r->perhatian || $r->event->tanggal->copy()->startOfDay()->gte($sekarang->copy()->startOfDay());
    }

    /** Saring daftar menurut ?tampil=. */
    public function saring(Collection $semua, string $tampil, ?Carbon $sekarang = null): Collection
    {
        $sekarang ??= now();

        return $semua->filter(fn(object $r) => match ($tampil) {
            'perhatian' => $r->perhatian,
            'undian' => ! $r->event->gl_rebutan && $this->mendatang($r, $sekarang),
            'rebutan' => (bool) $r->event->gl_rebutan && $this->mendatang($r, $sekarang),
            'selesai' => $r->selesai,
            'semua' => true,
            default => $this->mendatang($r, $sekarang),
        })->values();
    }

    /** Angka di chip tiap tampilan. */
    public function hitung(Collection $semua, ?Carbon $sekarang = null): array
    {
        $sekarang ??= now();

        return collect(self::TAMPIL)
            ->mapWithKeys(fn(string $t) => [$t => $this->saring($semua, $t, $sekarang)->count()])
            ->all();
    }

    /**
     * Angka singkat untuk teaser beranda CMS dan kartu di atas halaman Kelola GL. Hanya acara yang masih berjalan
     * (belum final) dan masih relevan.
     */
    public function ringkas(Collection $semua, ?Carbon $sekarang = null): object
    {
        $sekarang ??= now();
        $berjalan = $semua->filter(fn(object $r) => ! $r->selesai && $this->mendatang($r, $sekarang));

        return (object) [
            'acara_berjalan' => $berjalan->count(),
            'undian' => $berjalan->filter(fn($r) => ! $r->event->gl_rebutan)->count(),
            'rebutan' => $berjalan->filter(fn($r) => (bool) $r->event->gl_rebutan)->count(),
            'perlu_perhatian' => $semua->filter(fn($r) => $r->perhatian)->count(),
            'sedang_antre' => (int) $berjalan->sum(fn($r) => $r->event->jumlah_antri),
        ];
    }
}