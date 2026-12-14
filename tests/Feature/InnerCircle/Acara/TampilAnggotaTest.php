<?php

namespace Tests\Feature\InnerCircle\Acara;

use App\Models\ic_event;
use App\Models\ic_gl_antrean;
use App\Models\member;
use App\Services\InnerCircle\AcaraService;
use App\Services\InnerCircle\UndianService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Sembunyikan acara dari anggota (otomatis menurut bulan, atau manual dari CMS; halaman acaranya ikut 404), tanda info
 * "Check-in dibuka" dan "Undian GL gratis", serta pintasan Kartu GL dari Riwayat aktivitas (halaman Kartu GL sendiri).
 */
class TampilAnggotaTest extends TestCase
{
    use RefreshDatabase;

    private int $nomor = 0;

    protected function setUp(): void
    {
        parent::setUp();
        // Pertengahan November, malam hari: jendela check-in bawaan acara hari ini (22.00 s.d. 04.00) sedang terbuka.
        Carbon::setTestNow('2026-11-24 23:00:00');
        Mail::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function admin(): static
    {
        return $this->withSession(['login' => true, 'user' => 'admin']);
    }

    private function anggota(): member
    {
        $this->nomor++;
        $m = member::create(['nama' => 'Anggota ' . $this->nomor, 'email' => "t{$this->nomor}@contoh.test", 'password' => 'rahasia123']);
        $m->kode_member = sprintf('IC-%05d', $m->id_member);
        $m->email_verified_at = now();
        $m->save();

        return $m;
    }

    private function acara(string $tanggal, string $venue, array $o = []): ic_event
    {
        $e = app(AcaraService::class)->buat(['tanggal' => $tanggal, 'tipe' => 'club', 'venue' => $venue, 'kota' => 'Jakarta']);
        $e->forceFill($o)->save();

        return $e->fresh();
    }

    /** Spasi dan baris baru dirapatkan supaya tes tidak bergantung pada cara editor membungkus baris Blade. */
    private function rapat(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', $html));
    }

    private function daftarAnggota(): string
    {
        return $this->actingAs($this->anggota(), 'member')->get(route('ic.checkin'))->assertOk()->getContent();
    }

    public function test_acara_yang_sudah_lewat_tersembunyi_otomatis_walau_masih_bulan_ini(): void
    {
        $this->acara('2026-10-31', 'Klub Oktober');
        $this->acara('2026-11-02', 'Klub Awal November'); // sudah lewat, tapi masih bulan ini
        $this->acara('2026-11-23', 'Klub Kemarin');       // malam tadi, tapi sekarang sudah lewat tengah hari
        $this->acara('2026-11-24', 'Klub Malam Ini');
        $this->acara('2026-12-20', 'Klub Desember');

        $html = $this->daftarAnggota();

        $this->assertStringNotContainsString('Klub Oktober', $html);
        $this->assertStringNotContainsString('Oktober 2026', $html, 'bulan yang seluruhnya tersembunyi tidak jadi pilihan filter');
        $this->assertStringNotContainsString('Klub Awal November', $html);
        $this->assertStringNotContainsString('Klub Kemarin', $html);
        $this->assertStringContainsString('Klub Malam Ini', $html);
        $this->assertStringContainsString('Klub Desember', $html);
    }

    public function test_acara_kemarin_tetap_tampil_sampai_tengah_hari_karena_check_in_klub_bisa_lewat_tengah_malam(): void
    {
        Carbon::setTestNow('2026-11-24 09:00:00');
        $e = $this->acara('2026-11-23', 'Klub Kemarin');

        $this->assertFalse($e->sudah_berlalu);
        $this->assertSame('tampil', $e->status_tampil);
        $this->assertStringContainsString('Klub Kemarin', $this->daftarAnggota());

        // Lewat tengah hari: acaranya berlalu dan hilang dari daftar tanpa ada yang menekan tombol apa pun.
        Carbon::setTestNow('2026-11-24 12:00:00');
        $this->assertTrue($e->fresh()->sudah_berlalu);
        $this->assertSame('sembunyi_otomatis', $e->fresh()->status_tampil);
        $this->assertStringNotContainsString('Klub Kemarin', $this->daftarAnggota());
    }

    public function test_acara_lewat_ikut_dihitung_sebagai_tersembunyi_di_cms_dan_bisa_dipaksa_tampil_admin(): void
    {
        $lewat = $this->acara('2026-11-02', 'Klub Awal November');
        $depan = $this->acara('2026-12-20', 'Klub Desember');

        $this->assertSame([$lewat->id_event], ic_event::query()->tersembunyi()->pluck('id_event')->all());
        $this->assertSame([$depan->id_event], ic_event::query()->tampilDiAnggota()->pluck('id_event')->all());

        // Admin menampilkan acara yang sudah lewat: dipaksa tampil, lalu kembali ke aturan otomatis (tersembunyi).
        $this->admin()->patch(route('ic.admin.acara.tampil', $lewat->kode))->assertSessionHas('success');
        $this->assertTrue($lewat->fresh()->tampil_anggota);
        $this->assertStringContainsString('Klub Awal November', $this->daftarAnggota());

        $this->admin()->patch(route('ic.admin.acara.tampil', $lewat->kode));
        $this->assertNull($lewat->fresh()->tampil_anggota);
        $this->assertStringNotContainsString('Klub Awal November', $this->daftarAnggota());
    }

    public function test_admin_menyembunyikan_lalu_menampilkan_lagi_acara_mendatang(): void
    {
        $e = $this->acara('2026-12-20', 'Klub Desember');

        $this->admin()->patch(route('ic.admin.acara.tampil', $e->kode))->assertSessionHas('success');
        $this->assertFalse($e->fresh()->tampil_anggota);
        $this->assertSame('sembunyi_manual', $e->fresh()->status_tampil);
        $this->assertStringNotContainsString('Klub Desember', $this->daftarAnggota());

        // Kembali ke aturan otomatis (acara mendatang tampil), bukan dipaksa tampil.
        $this->admin()->patch(route('ic.admin.acara.tampil', $e->kode))->assertSessionHas('success');
        $this->assertNull($e->fresh()->tampil_anggota);
        $this->assertStringContainsString('Klub Desember', $this->daftarAnggota());
    }

    public function test_acara_lama_bisa_dipaksa_tampil_dan_dikembalikan_ke_otomatis(): void
    {
        $e = $this->acara('2026-10-31', 'Klub Oktober');

        $this->admin()->patch(route('ic.admin.acara.tampil', $e->kode))->assertSessionHas('success');
        $this->assertTrue($e->fresh()->tampil_anggota);
        $this->assertStringContainsString('Klub Oktober', $this->daftarAnggota());

        $this->admin()->patch(route('ic.admin.acara.tampil', $e->kode));
        $this->assertNull($e->fresh()->tampil_anggota);
        $this->assertStringNotContainsString('Klub Oktober', $this->daftarAnggota());
    }

    public function test_sembunyikan_hanya_untuk_admin_dan_kode_asing_404(): void
    {
        $e = $this->acara('2026-12-20', 'Klub Desember');

        $this->patch(route('ic.admin.acara.tampil', $e->kode))->assertRedirect();
        $this->assertNull($e->fresh()->tampil_anggota);

        $this->admin()->patch(route('ic.admin.acara.tampil', 'TIDAK-ADA'))->assertNotFound();
    }

    public function test_acara_tersembunyi_tidak_bisa_dibuka_dan_tidak_bisa_diantri_lewat_tautan_langsung(): void
    {
        // Tersembunyi otomatis (bulan sudah lewat).
        $lama = $this->acara('2026-10-31', 'Klub Oktober', ['kuota_gl' => 5]);
        $a = $this->anggota();

        $this->actingAs($a, 'member')->get(route('ic.acara.detail', $lama->kode))->assertNotFound();
        $this->actingAs($a, 'member')->post(route('ic.acara.gl.antri', $lama->kode))->assertNotFound();
        $this->actingAs($a, 'member')->delete(route('ic.acara.gl.keluar', $lama->kode))->assertNotFound();

        // Tersembunyi manual oleh admin: sama, dan terbuka lagi begitu ditampilkan.
        $depan = $this->acara('2026-12-20', 'Klub Desember', ['kuota_gl' => 5]);
        $this->actingAs($a, 'member')->get(route('ic.acara.detail', $depan->kode))->assertOk();

        $this->admin()->patch(route('ic.admin.acara.tampil', $depan->kode))->assertSessionHas('success');
        $this->actingAs($a, 'member')->get(route('ic.acara.detail', $depan->kode))->assertNotFound();

        $this->admin()->patch(route('ic.admin.acara.tampil', $depan->kode))->assertSessionHas('success');
        $this->actingAs($a, 'member')->get(route('ic.acara.detail', $depan->kode))->assertOk();
    }

    public function test_tanda_check_in_dibuka_dan_undian_gl_tampil_di_daftar_anggota(): void
    {
        $this->acara('2026-11-24', 'Klub Malam Ini', ['kuota_gl' => 5]);
        $this->acara('2026-12-20', 'Klub Desember');

        $html = $this->rapat($this->daftarAnggota());

        $this->assertStringContainsString('Check-in dibuka', $html);
        $this->assertStringContainsString('GL gratis', $html);
        // Hanya satu acara yang jendelanya terbuka dan hanya satu yang punya GL.
        $this->assertSame(1, substr_count($html, 'ic-tanda--buka'));
        $this->assertSame(1, substr_count($html, 'ic-tanda--gl'));
    }

    public function test_tanda_dan_status_tampil_muncul_di_cms_pengaturan_dan_hari_h(): void
    {
        $this->acara('2026-11-24', 'Klub Malam Ini', ['kuota_gl' => 5]);
        $this->acara('2026-10-31', 'Klub Oktober');

        $pengaturan = $this->rapat($this->admin()->get(route('ic.admin.acara'))->assertOk()->getContent());
        $this->assertStringContainsString('Check-in dibuka', $pengaturan);
        $this->assertStringContainsString('Undian GL gratis', $pengaturan);
        $this->assertStringContainsString('Tersembunyi otomatis', $pengaturan);

        $harih = $this->rapat($this->admin()->get(route('ic.admin.acara.harih'))->assertOk()->getContent());
        $this->assertStringContainsString('Check-in dibuka', $harih);
        $this->assertStringContainsString('Undian GL gratis', $harih);
    }

    public function test_tanpa_gl_dan_check_in_belum_dibuka_tidak_ada_tanda(): void
    {
        Carbon::setTestNow('2026-11-24 12:00:00'); // siang: jendela check-in belum dibuka
        $this->acara('2026-11-24', 'Klub Biasa');

        $html = $this->daftarAnggota();

        $this->assertStringNotContainsString('ic-tanda--buka', $html);
        $this->assertStringNotContainsString('ic-tanda--gl', $html);
    }

    public function test_riwayat_gl_pemenang_membuka_kartu_gl_langsung(): void
    {
        $e = $this->acara('2026-11-24', 'Klub Malam Ini', [
            'kuota_gl' => 1,
            'username_acara' => 'wsgl-rahasia',
            'sandi_acara' => 'sandi-rahasia-9',
            'lokasi_lat' => -6.2088,
            'lokasi_lng' => 106.8456,
            'lokasi_radius' => 150,
        ]);
        $a = $this->anggota();

        Carbon::setTestNow('2026-11-24 12:00:00');
        $this->actingAs($a, 'member')->post(route('ic.acara.gl.antri', $e->kode));
        Carbon::setTestNow('2026-11-24 21:05:00'); // hasil baru dibuka pukul 21.00
        app(UndianService::class)->jalankanJatuhTempo();
        $this->assertSame(ic_gl_antrean::MENANG, ic_gl_antrean::query()->first()->status);

        // Riwayat membuka GL dari halaman riwayat GL (bukan halaman acara), yang menampilkan Kartu GL yang sama.
        $idAntrean = ic_gl_antrean::query()->first()->id_antrean;
        $this->actingAs($a, 'member')->get(route('ic.profil'))->assertOk()
            ->assertSee(route('ic.riwayat-gl', $idAntrean), false)
            ->assertDontSee(route('ic.acara.detail', $e->kode), false);
        $this->actingAs($a, 'member')->get(route('ic.riwayat-gl', $idAntrean))->assertOk()
            ->assertSee('wsgl-rahasia')->assertSee('sandi-rahasia-9');

        $this->actingAs($a, 'member')->get(route('ic.kartu-gl', $e->kode))->assertOk()
            ->assertSee('wsgl-rahasia')->assertSee('sandi-rahasia-9');

        // Popup di halaman acara tetap ada: dengan ?kartu=1 terbuka otomatis, tanpa itu tertutup seperti biasa.
        $this->actingAs($a, 'member')->get(route('ic.acara.detail', ['kode' => $e->kode, 'kartu' => 1]))->assertOk()
            ->assertSee('data-ic-buka-awal', false)->assertSee('sandi-rahasia-9');
        $this->actingAs($a, 'member')->get(route('ic.acara.detail', $e->kode))->assertOk()
            ->assertDontSee('data-ic-buka-awal', false);
    }

    public function test_kartu_gl_pemenang_tetap_terbuka_walau_acara_disembunyikan_dan_selain_pemenang_404(): void
    {
        $e = $this->acara('2026-11-24', 'Klub Malam Ini', [
            'kuota_gl' => 1,
            'username_acara' => 'wsgl-rahasia',
            'sandi_acara' => 'sandi-rahasia-9',
            'lokasi_lat' => -6.2088,
            'lokasi_lng' => 106.8456,
            'lokasi_radius' => 150,
        ]);
        $a = $this->anggota();

        Carbon::setTestNow('2026-11-24 12:00:00');
        $this->actingAs($a, 'member')->post(route('ic.acara.gl.antri', $e->kode));
        Carbon::setTestNow('2026-11-24 21:05:00'); // hasil baru dibuka pukul 21.00
        app(UndianService::class)->jalankanJatuhTempo();
        $this->assertSame(ic_gl_antrean::MENANG, ic_gl_antrean::query()->first()->status);

        // Admin menyembunyikan acaranya: halaman acara tertutup, tetapi pemenang masih bisa menunjukkan kartunya di pintu.
        $e->forceFill(['tampil_anggota' => false])->save();

        $this->actingAs($a, 'member')->get(route('ic.acara.detail', $e->kode))->assertNotFound();
        $this->actingAs($a, 'member')->get(route('ic.kartu-gl', $e->kode))->assertOk()
            ->assertSee('wsgl-rahasia')->assertSee('sandi-rahasia-9');
        $this->actingAs($a, 'member')->get(route('ic.profil'))->assertOk()
            ->assertSee(route('ic.riwayat-gl', ic_gl_antrean::query()->first()->id_antrean), false);

        // Anggota yang tidak menang, dan kode acara asing, dianggap tidak ada.
        $this->actingAs($this->anggota(), 'member')->get(route('ic.kartu-gl', $e->kode))->assertNotFound();
        $this->actingAs($a, 'member')->get(route('ic.kartu-gl', 'TIDAK-ADA'))->assertNotFound();
    }

    public function test_riwayat_gl_acara_tersembunyi_yang_belum_menang_tampil_tanpa_tautan(): void
    {
        $e = $this->acara('2026-10-31', 'Klub Oktober', ['kuota_gl' => 5]);
        $a = $this->anggota();
        ic_gl_antrean::create(['event_id' => $e->id_event, 'member_id' => $a->id_member, 'status' => ic_gl_antrean::ANTRI]);

        $this->actingAs($a, 'member')->get(route('ic.profil'))->assertOk()
            ->assertSee('GL gratis · Klub Oktober')
            ->assertSee('Dalam antrean')
            ->assertDontSee(route('ic.acara.detail', $e->kode), false);
    }
}