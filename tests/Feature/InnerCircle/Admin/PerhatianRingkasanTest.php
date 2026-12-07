<?php

namespace Tests\Feature\InnerCircle\Admin;

use App\Models\ic_event;
use App\Models\ic_pemeriksaan;
use App\Models\log_error;
use App\Services\InnerCircle\AcaraService;
use App\Services\InnerCircle\PerhatianRingkasan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Bagian "Perlu perhatian" di Ringkasan CMS Inner Circle: apa yang tampil, urutannya, dan acara 7 hari ke depan. */
class PerhatianRingkasanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-07 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function admin()
    {
        return $this->withSession(['login' => true, 'user' => 'staff@ws']);
    }

    private function acara(string $tanggal, string $venue, array $o = []): ic_event
    {
        $e = app(AcaraService::class)->buat(['tanggal' => $tanggal, 'tipe' => 'club', 'venue' => $venue, 'kota' => 'Jakarta']);
        $e->forceFill($o)->save();

        return $e->fresh();
    }

    private function judul(array $hasil): array
    {
        return array_column($hasil['perhatian'], 'judul');
    }

    public function test_tanpa_masalah_tampil_semua_beres(): void
    {
        $hasil = app(PerhatianRingkasan::class)->susun(now());

        $this->assertSame([], $hasil['perhatian']);
        $this->admin()->get(route('ic.admin.ringkasan'))->assertOk()->assertSee('Semua beres')->assertDontSee('Segera');
    }

    public function test_acara_hari_ini_tanpa_titik_lokasi_mendesak_dan_acara_mendatang_penting(): void
    {
        $this->acara('2026-12-07', 'Klub Hari Ini');
        $hari = app(PerhatianRingkasan::class)->susun(now());
        $this->assertSame('mendesak', $hari['perhatian'][0]['tingkat']);
        $this->assertSame('Acara hari ini belum diatur titik lokasi', $hari['perhatian'][0]['judul']);

        ic_event::query()->delete();
        $this->acara('2026-12-10', 'Klub Nanti');
        $nanti = app(PerhatianRingkasan::class)->susun(now());
        $this->assertSame('penting', $nanti['perhatian'][0]['tingkat']);
        $this->assertSame('Acara mendatang belum diatur titik lokasi', $nanti['perhatian'][0]['judul']);
    }

    public function test_acara_dengan_titik_lokasi_tidak_dilaporkan_dan_acara_jauh_diabaikan(): void
    {
        $this->acara('2026-12-07', 'Klub Siap', ['lokasi_lat' => -6.2, 'lokasi_lng' => 106.8]);
        $this->acara('2026-12-30', 'Klub Jauh');

        $this->assertSame([], app(PerhatianRingkasan::class)->susun(now())['perhatian']);
    }

    public function test_gl_belum_lengkap_dan_undian_tertunda_dilaporkan(): void
    {
        $this->acara('2026-12-08', 'Klub GL', ['lokasi_lat' => -6.2, 'lokasi_lng' => 106.8, 'kuota_gl' => 5]);
        $this->acara('2026-12-07', 'Klub Tunda', ['lokasi_lat' => -6.2, 'lokasi_lng' => 106.8, 'status_undian' => ic_event::UNDIAN_TERTUNDA]);

        $judul = $this->judul(app(PerhatianRingkasan::class)->susun(now()));

        $this->assertContains('Data GL belum lengkap', $judul);
        $this->assertContains('Undian GL tertunda', $judul);
    }

    public function test_yang_mendesak_selalu_di_atas_yang_penting(): void
    {
        $this->acara('2026-12-09', 'Klub Nanti');          // penting
        log_error::create(['fingerprint' => 'a', 'area' => 'inner-circle', 'kelas' => 'RuntimeException', 'pesan' => 'x', 'jumlah' => 1, 'selesai' => false, 'terakhir_pada' => now()]); // mendesak

        $hasil = app(PerhatianRingkasan::class)->susun(now(), 1);

        $this->assertSame(['mendesak', 'penting'], array_column($hasil['perhatian'], 'tingkat'));
        $this->assertSame('Ada masalah di log', $hasil['perhatian'][0]['judul']);
    }

    public function test_ringkasan_menampilkan_butir_dan_kesiapan_acara(): void
    {
        $this->acara('2026-12-07', 'Klub Hari Ini');

        $this->admin()->get(route('ic.admin.ringkasan'))->assertOk()
            ->assertSee('Perlu perhatian')->assertSee('Segera')
            ->assertSee('Acara hari ini belum diatur titik lokasi')->assertSee('Atur titik lokasi')
            ->assertSee('Klub Hari Ini')->assertSee('Belum ada titik lokasi')->assertSee('Hari ini');
    }
}