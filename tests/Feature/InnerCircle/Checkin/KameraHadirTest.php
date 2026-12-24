<?php

namespace Tests\Feature\InnerCircle\Checkin;

use App\Models\ic_event;
use App\Models\ic_pemeriksaan;
use App\Models\ic_poin;
use App\Models\member;
use App\Services\InnerCircle\AcaraService;
use App\Support\ImageProcessor;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Kamera kehadiran: foto di acara masuk ke Pemeriksaan, poin baru masuk setelah disetujui admin.
 */
class KameraHadirTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(now()->setTime(23, 0));
        Storage::fake('local');
        // Pengolahan gambar diganti supaya tes tidak bergantung pada ekstensi GD.
        $this->app->instance(ImageProcessor::class, new class extends ImageProcessor
        {
            public function keWebp(string $sumber, int $sisiMaks, int $kualitas = 82, ?float $rasio = null, bool $potong = true): string
            {
                return 'webp-uji';
            }
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function siapkan(): array
    {
        $m = member::create(['nama' => 'Foto Uji', 'email' => 'f@contoh.test', 'password' => 'rahasia123']);
        $m->kode_member = sprintf('IC-%05d', $m->id_member);
        $m->email_verified_at = now();
        $m->save();
        $e = app(AcaraService::class)->buat(['tanggal' => now()->toDateString(), 'tipe' => 'club', 'venue' => 'Eterna', 'kota' => 'Lombok']);

        return [$m, $e];
    }

    private function kirim(member $m, ic_event $e)
    {
        return $this->actingAs($m, 'member')->post(route('ic.pemeriksaan.foto'), [
            'acara' => $e->kode,
            'foto' => UploadedFile::fake()->create('kehadiran.jpg', 100, 'image/jpeg'),
        ]);
    }

    public function test_foto_masuk_pemeriksaan_dan_poin_baru_masuk_setelah_disetujui(): void
    {
        [$m, $e] = $this->siapkan();

        $this->kirim($m, $e)->assertSessionHas('ic_toast');

        $p = ic_pemeriksaan::firstOrFail();
        $this->assertSame(ic_pemeriksaan::FOTO, $p->alasan);
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        $disk->assertExists($p->foto);
        $this->assertSame(0, ic_poin::count());

        $admin = $this->withSession(['login' => true, 'user' => 'admin-uji']);
        $admin->get(route('ic.admin.acara.pemeriksaan'))->assertOk()->assertSee(route('ic.admin.acara.pemeriksaan.foto', $p->id_pemeriksaan));
        $admin->get(route('ic.admin.acara.pemeriksaan.foto', $p->id_pemeriksaan))->assertOk();
        $admin->post(route('ic.admin.acara.pemeriksaan.setujui', $p->id_pemeriksaan))->assertSessionHas('success');

        $this->assertSame(2000, $m->fresh()->poin_total);
    }

    public function test_foto_hanya_bisa_dikirim_satu_kali_dan_tidak_meninggalkan_berkas_sisa(): void
    {
        [$m, $e] = $this->siapkan();

        $this->kirim($m, $e);
        $this->kirim($m, $e)->assertSessionHas('ic_toast_galat');

        $this->assertSame(1, ic_pemeriksaan::count());
        $this->assertCount(1, Storage::disk('local')->files('ic-kehadiran'));
    }

    public function test_foto_ditolak_di_luar_jam_check_in(): void
    {
        [$m, $e] = $this->siapkan();
        Carbon::setTestNow(now()->setTime(12, 0));

        $this->kirim($m, $e)->assertSessionHas('ic_toast_galat');

        $this->assertSame(0, ic_pemeriksaan::count());
    }

    public function test_foto_tidak_bisa_dibuka_tanpa_login_admin(): void
    {
        [$m, $e] = $this->siapkan();
        $this->kirim($m, $e);
        $this->app['auth']->guard('member')->logout();
        $this->flushSession();

        $this->get(route('ic.admin.acara.pemeriksaan.foto', ic_pemeriksaan::firstOrFail()->id_pemeriksaan))->assertRedirect();
    }

    public function test_poin_gl_dan_mandiri_dibedakan_di_acara_dan_pemeriksaan(): void
    {
        [$m, $e] = $this->siapkan();
        $e->update(['kuota_gl' => 5]);

        $this->actingAs($m, 'member')->get(route('ic.acara.detail', $e->kode))->assertOk()
            ->assertSeeInOrder(['Pemenang GL', '+1.000', 'Check-in mandiri', '+2.000']);

        $this->kirim($m, $e);
        $this->withSession(['login' => true, 'user' => 'admin-uji'])->get(route('ic.admin.acara.pemeriksaan'))
            ->assertOk()->assertSee('Setujui sebagai check-in mandiri?')->assertSee('+2.000 poin');
    }

    public function test_tombol_kamera_tampil_di_halaman_acara(): void
    {
        [$m, $e] = $this->siapkan();

        $this->actingAs($m, 'member')->get(route('ic.acara.detail', $e->kode))
            ->assertOk()->assertSee('Kamera kehadiran')->assertSee('id="modal-kamera"', false);
    }
}