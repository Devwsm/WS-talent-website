<?php

namespace Tests\Feature\InnerCircle\Gl;

use App\Models\ic_event;
use App\Models\member;
use App\Services\InnerCircle\AcaraService;
use App\Services\InnerCircle\GlService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Halaman Kelola GL di CMS (menu Acara) dan teaser-nya di beranda CMS: daftar semua GL, bedanya Undian dan Rebutan,
 * angka antrean, status, tautan ke panel GL tiap acara, dan penyaringan.
 */
class KelolaGlCmsTest extends TestCase
{
    use RefreshDatabase;

    private int $nomor = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(now()->setTime(12, 0));
        Mail::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function admin(): static
    {
        return $this->withSession(['login' => true, 'user' => 'admin-uji']);
    }

    private function anggota(): member
    {
        $this->nomor++;
        $m = member::create(['nama' => 'Anggota ' . $this->nomor, 'email' => "k{$this->nomor}@contoh.test", 'password' => 'rahasia123']);
        $m->kode_member = sprintf('IC-%05d', $m->id_member);
        $m->email_verified_at = now();
        $m->save();

        return $m;
    }

    private function acara(string $venue, string $mode, array $lain = []): ic_event
    {
        $e = app(AcaraService::class)->buat(['tanggal' => now()->toDateString(), 'tipe' => 'club', 'venue' => $venue, 'kota' => 'Jakarta']);
        $e->forceFill($lain + ['kuota_gl' => 3, 'mode_gl' => $mode, 'username_acara' => 'wsgl', 'sandi_acara' => 'rahasia-acara'])->save();

        return $e->fresh();
    }

    public function test_halaman_memuat_undian_dan_rebutan_dengan_istilah_berbeda_dan_tautan_ke_panel(): void
    {
        $undian = $this->acara('Klub Undian Satu', 'undian');
        $rebutan = $this->acara('Klub Rebutan Dua', 'rebutan');

        $this->admin()->get(route('ic.admin.acara.gl.kelola'))->assertOk()
            ->assertSee('Kelola GL')
            ->assertSee('Klub Undian Satu')->assertSee('Klub Rebutan Dua')
            ->assertSee('Buka panel undian')->assertSee('Buka panel rebutan')
            ->assertSee('Belum diundi')->assertSee('Belum dibuka')
            ->assertSee(route('ic.admin.acara.gl', $undian->kode), false)
            ->assertSee(route('ic.admin.acara.gl', $rebutan->kode), false);
    }

    public function test_kartu_menampilkan_kuota_dan_jumlah_antrean(): void
    {
        $e = $this->acara('Klub Undian Satu', 'undian', ['kuota_gl' => 7]);
        Carbon::setTestNow(now()->setTime(10, 0));
        app(GlService::class)->antri($this->anggota(), $e);
        app(GlService::class)->antri($this->anggota(), $e);

        $this->admin()->get(route('ic.admin.acara.gl.kelola'))->assertOk()
            ->assertSee('Sudah antri')->assertSee('>7<', false)->assertSee('>2', false);
    }

    public function test_chip_perlu_perhatian_menyaring_gl_yang_datanya_belum_lengkap(): void
    {
        $this->acara('Klub Siap', 'undian');
        $this->acara('Klub Kurang Data', 'rebutan', ['username_acara' => null, 'sandi_acara' => null]);

        $this->admin()->get(route('ic.admin.acara.gl.kelola', ['tampil' => 'perhatian']))->assertOk()
            ->assertSee('Klub Kurang Data')->assertDontSee('Klub Siap')
            ->assertSee('Username atau sandi acara belum diisi');
    }

    public function test_chip_undian_dan_rebutan_menyaring_sistemnya(): void
    {
        $this->acara('Klub Undian Satu', 'undian');
        $this->acara('Klub Rebutan Dua', 'rebutan');

        $this->admin()->get(route('ic.admin.acara.gl.kelola', ['tampil' => 'rebutan']))->assertOk()
            ->assertSee('Klub Rebutan Dua')->assertDontSee('Klub Undian Satu');
        $this->admin()->get(route('ic.admin.acara.gl.kelola', ['tampil' => 'undian']))->assertOk()
            ->assertSee('Klub Undian Satu')->assertDontSee('Klub Rebutan Dua');
    }

    public function test_acara_tanpa_kuota_gl_tidak_masuk_daftar(): void
    {
        $this->acara('Klub Ada GL', 'undian');
        $e = $this->acara('Klub Tanpa GL', 'undian');
        $e->forceFill(['kuota_gl' => null])->save();

        $this->admin()->get(route('ic.admin.acara.gl.kelola'))->assertOk()
            ->assertSee('Klub Ada GL')->assertDontSee('Klub Tanpa GL');
    }

    public function test_navbar_acara_punya_kelola_gl_dan_beranda_cms_punya_teaser(): void
    {
        $this->admin()->get(route('ic.admin.acara'))->assertOk()
            ->assertSee(route('ic.admin.acara.gl.kelola'), false)->assertSee('Kelola GL');

        $this->admin()->get(route('ic.admin.ringkasan'))->assertOk()
            ->assertSee(route('ic.admin.acara.gl.kelola'), false)->assertSee('GL berjalan');
    }

    public function test_hari_h_menampilkan_acara_dari_hari_ini_dan_seterusnya(): void
    {
        $lampau = $this->acara('Klub Kemarin Lewat', 'undian');
        $lampau->forceFill(['tanggal' => now()->subDays(3)->toDateString()])->save();
        $this->acara('Klub Hari Ini', 'undian');

        // Yang diperiksa daftar acara-nya, bukan seluruh halaman: pilihan acara di pembuat QR memang memuat semua acara.
        $this->admin()->get(route('ic.admin.acara.harih'))->assertOk()
            ->assertViewHas('daftar', fn($d) => $d->pluck('venue')->contains('Klub Hari Ini')
                && ! $d->pluck('venue')->contains('Klub Kemarin Lewat'));
        $this->admin()->get(route('ic.admin.acara.harih', ['semua' => 1]))->assertOk()
            ->assertViewHas('daftar', fn($d) => $d->pluck('venue')->contains('Klub Kemarin Lewat'));
    }
}