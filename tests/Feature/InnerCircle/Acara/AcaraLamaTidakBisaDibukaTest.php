<?php

namespace Tests\Feature\InnerCircle\Acara;

use App\Models\ic_event;
use App\Models\ic_gl_antrean;
use App\Models\member;
use App\Services\InnerCircle\AcaraService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Acara yang sudah berlalu tidak bisa dibuka anggota lagi (halaman acara, antre GL, Kartu GL); riwayat GL tetap ada. */
class AcaraLamaTidakBisaDibukaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-15 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function anggota(): member
    {
        $m = member::create(['nama' => 'Anggota Uji', 'email' => 'a@contoh.test', 'password' => 'rahasia123']);
        $m->kode_member = sprintf('IC-%05d', $m->id_member);
        $m->email_verified_at = now();
        $m->save();

        return $m->fresh();
    }

    private function acara(string $tanggal, string $venue): ic_event
    {
        $e = app(AcaraService::class)->buat(['tanggal' => $tanggal, 'tipe' => 'club', 'venue' => $venue, 'kota' => 'Jakarta']);
        $e->forceFill(['kuota_gl' => 2, 'username_acara' => 'wsgl', 'sandi_acara' => 'rahasia-acara'])->save();

        return $e->fresh();
    }

    public function test_batas_acara_berlalu(): void
    {
        $this->assertTrue($this->acara('2026-12-10', 'Lama')->sudah_berlalu);
        $this->assertTrue($this->acara('2026-12-14', 'Kemarin')->sudah_berlalu === false, 'kemarin masih dalam batas 12 jam');
        $this->assertFalse($this->acara('2026-12-15', 'Hari ini')->sudah_berlalu);
        $this->assertFalse($this->acara('2026-12-20', 'Depan')->sudah_berlalu);
    }

    public function test_halaman_acara_lama_tidak_ada_karena_tersembunyi_otomatis(): void
    {
        $lama = $this->acara('2026-12-10', 'Klub Lama');

        $this->actingAs($this->anggota(), 'member')->get(route('ic.acara.detail', $lama->kode))->assertNotFound();
    }

    public function test_antre_gl_acara_lama_ditolak(): void
    {
        $lama = $this->acara('2026-12-10', 'Klub Lama');
        $m = $this->anggota();

        $this->actingAs($m, 'member')->post(route('ic.acara.gl.antri', $lama->kode))->assertNotFound();
        $this->assertSame(0, ic_gl_antrean::count());
    }

    public function test_kartu_gl_acara_lama_dialihkan_ke_catatan_gl_yang_tetap_bisa_dibuka(): void
    {
        $lama = $this->acara('2026-12-10', 'Klub Lama');
        $m = $this->anggota();
        // Baris menang hanya ada setelah undian selesai; hasilnya terbuka karena acaranya sudah lewat hari H 21.00.
        $lama->forceFill(['status_undian' => 'selesai'])->save();
        ic_gl_antrean::create(['event_id' => $lama->id_event, 'member_id' => $m->id_member, 'status' => ic_gl_antrean::MENANG]);

        $baris = ic_gl_antrean::query()->firstOrFail();
        $catatan = route('ic.riwayat-gl', $baris->id_antrean);

        // Kartu GL acara lama dialihkan ke catatan GL; riwayat menautkan ke catatan itu, bukan ke acara.
        $this->actingAs($m, 'member')->get(route('ic.kartu-gl', $lama->kode))->assertRedirect($catatan);

        $respons = $this->actingAs($m, 'member')->get(route('ic.profil'))->assertOk();
        $respons->assertSee($catatan, false);
        $teks = html_entity_decode(strip_tags($respons->getContent()));
        $this->assertStringContainsString('GL gratis · Klub Lama', preg_replace('/\s+/u', ' ', $teks));
        $respons->assertDontSee(route('ic.kartu-gl', $lama->kode), false);
        $respons->assertDontSee(route('ic.acara.detail', $lama->kode), false);

        // Tiket bergaya sama dengan Kartu GL, tanpa username dan sandi acara.
        $this->actingAs($m, 'member')->get($catatan)->assertOk()->assertSee('Klub Lama')->assertSee('ic-kartu-gl__stub', false)
            ->assertSee('Menang GL')->assertSee('Sudah selesai')->assertDontSee('rahasia-acara')->assertDontSee('wsgl');

        // Catatan GL milik anggota lain tidak bisa dibuka.
        $lain = member::create(['nama' => 'Lain', 'email' => 'b@contoh.test', 'password' => 'rahasia123']);
        $this->actingAs($lain, 'member')->get($catatan)->assertNotFound();
    }

    public function test_acara_hari_ini_dan_mendatang_tetap_bisa_dibuka(): void
    {
        $hariIni = $this->acara('2026-12-15', 'Klub Hari Ini');
        $depan = $this->acara('2026-12-20', 'Klub Depan');
        $m = $this->anggota();

        $this->actingAs($m, 'member')->get(route('ic.acara.detail', $hariIni->kode))->assertOk();
        $this->actingAs($m, 'member')->get(route('ic.acara.detail', $depan->kode))->assertOk();
    }

    public function test_acara_lama_tidak_tampil_di_daftar_acara_dan_yang_dipaksa_tampil_tidak_bisa_diklik(): void
    {
        $lama = $this->acara('2026-12-10', 'Klub Lama');
        $depan = $this->acara('2026-12-20', 'Klub Depan');
        $dipaksa = $this->acara('2026-12-09', 'Klub Dipaksa');
        $dipaksa->forceFill(['tampil_anggota' => true])->save();

        $respons = $this->actingAs($this->anggota(), 'member')->get(route('ic.checkin'))->assertOk();
        $respons->assertSee(route('ic.acara.detail', $depan->kode), false);
        // Acara lewat tersembunyi otomatis dari daftar.
        $respons->assertDontSee('Klub Lama');
        $respons->assertDontSee(route('ic.acara.detail', $lama->kode), false);
        // Yang sengaja dipaksa tampil admin tetap tidak bisa dibuka.
        $respons->assertSee('Klub Dipaksa');
        $respons->assertDontSee(route('ic.acara.detail', $dipaksa->kode), false);
    }
}