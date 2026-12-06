<?php

namespace Tests\Feature\InnerCircle\Acara;

use App\Models\ic_event;
use App\Models\ic_poin;
use App\Models\log_aktivitas;
use App\Models\member;
use App\Services\InnerCircle\AcaraService;
use App\Services\InnerCircle\PenjadwalService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Hapus acara sekaligus di CMS Acara (yang disembunyikan, dan acara bulan lalu) serta hapus otomatis acara yang
 * lebih lama dari bulan lalu. Acara yang sudah punya check-in anggota selalu dipertahankan.
 */
class HapusAcaraLamaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Awal Desember: bulan lalu = November, "lebih lama dari bulan lalu" = Oktober dan sebelumnya.
        Carbon::setTestNow('2026-12-05 10:00:00');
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

    private function acara(string $tanggal, string $venue, array $o = []): ic_event
    {
        $e = app(AcaraService::class)->buat(['tanggal' => $tanggal, 'tipe' => 'club', 'venue' => $venue, 'kota' => 'Jakarta']);
        $e->forceFill($o)->save();

        return $e->fresh();
    }

    /** Acara yang sudah punya check-in anggota (riwayat poin yang tidak boleh hilang). */
    private function acaraDenganCheckin(string $tanggal, string $venue): ic_event
    {
        $e = $this->acara($tanggal, $venue);
        $m = member::create(['nama' => 'Anggota ' . $venue, 'email' => strtolower(str_replace(' ', '', $venue)) . '@contoh.test', 'password' => 'rahasia123']);
        ic_poin::create(['member_id' => $m->id_member, 'jumlah' => 1000, 'sumber' => 'checkin', 'event_id' => $e->id_event, 'judul' => 'Check-in ' . $venue]);

        return $e;
    }

    private function ada(ic_event $e): bool
    {
        return ic_event::query()->whereKey($e->id_event)->exists();
    }

    public function test_dua_tombol_hapus_massal_tampil_di_cms_dengan_jumlahnya(): void
    {
        $this->acara('2026-10-20', 'Klub Oktober');
        $this->acara('2026-11-10', 'Klub November');
        $this->acaraDenganCheckin('2026-11-20', 'Klub Ramai');
        $this->acara('2026-12-20', 'Klub Desember');

        $this->admin()->get(route('ic.admin.acara'))->assertOk()
            ->assertSee('Hapus yang disembunyikan')
            ->assertSee('Hapus acara bulan lalu')
            ->assertSee('November 2026')
            ->assertSee(route('ic.admin.acara.hapus-massal', 'tersembunyi'), false)
            ->assertSee(route('ic.admin.acara.hapus-massal', 'bulan-lalu'), false)
            ->assertSee('tidak ikut dihapus');
    }

    public function test_hapus_yang_disembunyikan_menghapus_manual_dan_otomatis_kecuali_yang_punya_check_in(): void
    {
        $lama = $this->acara('2026-10-20', 'Klub Oktober');                                   // tersembunyi otomatis
        $bulanLaluCek = $this->acaraDenganCheckin('2026-11-10', 'Klub Ramai');                // tersembunyi, tapi ada check-in
        $manual = $this->acara('2026-12-20', 'Klub Desember', ['tampil_anggota' => false]);   // disembunyikan admin
        $tampil = $this->acara('2026-12-25', 'Klub Natal');                                   // tampil
        $dipaksaTampil = $this->acara('2026-10-05', 'Klub Dipaksa', ['tampil_anggota' => true]); // lama tapi dipaksa tampil

        $this->admin()->post(route('ic.admin.acara.hapus-massal', 'tersembunyi'))
            ->assertSessionHas('success');

        $this->assertFalse($this->ada($lama));
        $this->assertFalse($this->ada($manual));
        $this->assertTrue($this->ada($bulanLaluCek));
        $this->assertTrue($this->ada($tampil));
        $this->assertTrue($this->ada($dipaksaTampil));
        $this->assertSame(1, ic_poin::query()->where('event_id', $bulanLaluCek->id_event)->count());
    }

    public function test_hapus_acara_bulan_lalu_menghapus_semua_acara_november_kecuali_yang_punya_check_in(): void
    {
        $nov1 = $this->acara('2026-11-10', 'Klub November');
        $nov2 = $this->acara('2026-11-20', 'Klub Dipaksa', ['tampil_anggota' => true]); // dipaksa tampil pun ikut terhapus
        $novCek = $this->acaraDenganCheckin('2026-11-25', 'Klub Ramai');
        $okt = $this->acara('2026-10-30', 'Klub Oktober');
        $des = $this->acara('2026-12-05', 'Klub Hari Ini');

        $this->admin()->post(route('ic.admin.acara.hapus-massal', 'bulan-lalu'))
            ->assertSessionHas('success');

        $this->assertFalse($this->ada($nov1));
        $this->assertFalse($this->ada($nov2));
        $this->assertTrue($this->ada($novCek));
        $this->assertTrue($this->ada($okt));
        $this->assertTrue($this->ada($des));
    }

    public function test_hapus_massal_menyisakan_antrean_gl_acaranya_sebagai_riwayat(): void
    {
        $e = $this->acara('2026-11-10', 'Klub November', ['kuota_gl' => 5]);
        $m = member::create(['nama' => 'Peserta', 'email' => 'peserta@contoh.test', 'password' => 'rahasia123']);
        \App\Models\ic_gl_antrean::create(['event_id' => $e->id_event, 'member_id' => $m->id_member, 'status' => \App\Models\ic_gl_antrean::ANTRI]);

        $this->admin()->post(route('ic.admin.acara.hapus-massal', 'bulan-lalu'))->assertSessionHas('success');

        $this->assertFalse($this->ada($e));
        $this->assertSame(1, \App\Models\ic_gl_antrean::query()->count());
        $this->assertNull(\App\Models\ic_gl_antrean::query()->first()->event_id);
        $this->assertNotNull(member::find($m->id_member));
    }

    public function test_hapus_massal_tanpa_yang_bisa_dihapus_memberi_pesan_dan_tidak_menghapus_apa_pun(): void
    {
        $cek = $this->acaraDenganCheckin('2026-11-25', 'Klub Ramai');

        $this->admin()->post(route('ic.admin.acara.hapus-massal', 'bulan-lalu'))->assertSessionHas('error');
        $this->assertTrue($this->ada($cek));

        $this->admin()->post(route('ic.admin.acara.hapus-massal', 'tersembunyi'))->assertSessionHas('error');
        $this->assertTrue($this->ada($cek));
    }

    public function test_hapus_massal_hanya_untuk_admin_dan_jenis_asing_404(): void
    {
        $e = $this->acara('2026-10-20', 'Klub Oktober');

        $this->post(route('ic.admin.acara.hapus-massal', 'tersembunyi'))->assertRedirect();
        $this->assertTrue($this->ada($e));

        $this->admin()->post('/dashboard/inner-circle/acara/hapus-massal/semua')->assertNotFound();
        $this->assertTrue($this->ada($e));
    }

    public function test_hapus_massal_tercatat_di_log_aktivitas_dengan_jumlahnya(): void
    {
        $this->acara('2026-10-20', 'Klub Oktober');
        $this->acara('2026-10-21', 'Klub Oktober Dua');

        $this->admin()->post(route('ic.admin.acara.hapus-massal', 'tersembunyi'))->assertSessionHas('success');

        $baris = log_aktivitas::query()->where('rute', 'ic.admin.acara.hapus-massal')->firstOrFail();
        $this->assertSame('Acara dihapus sekaligus', $baris->aksi);
        $this->assertStringContainsString('2 acara yang disembunyikan dihapus', $baris->keterangan);
    }

    public function test_hapus_otomatis_menghapus_acara_lebih_lama_dari_bulan_lalu_kecuali_yang_punya_check_in(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('inner-circle/acara/lama.webp', 'x');

        $lama = $this->acara('2026-10-31', 'Klub Oktober', ['poster' => 'inner-circle/acara/lama.webp']);
        $sangatLama = $this->acara('2026-05-01', 'Klub Mei');
        $lamaCek = $this->acaraDenganCheckin('2026-10-15', 'Klub Ramai');
        $nov = $this->acara('2026-11-01', 'Klub November');   // bulan lalu: belum
        $des = $this->acara('2026-12-20', 'Klub Desember');

        $hasil = app(AcaraService::class)->hapusOtomatis();

        $this->assertSame(['dihapus' => 2, 'dilewati' => 1], $hasil);
        $this->assertFalse($this->ada($lama));
        $this->assertFalse($this->ada($sangatLama));
        $this->assertTrue($this->ada($lamaCek));
        $this->assertTrue($this->ada($nov));
        $this->assertTrue($this->ada($des));
        $this->assertFalse(Storage::disk('public')->exists('inner-circle/acara/lama.webp'));

        $baris = log_aktivitas::query()->where('aksi', 'Acara lama dihapus otomatis')->firstOrFail();
        $this->assertSame('sistem', $baris->pelaku);
        $this->assertStringContainsString('2 acara', $baris->keterangan);
        $this->assertStringContainsString('1 dipertahankan', $baris->keterangan);
    }

    public function test_hapus_otomatis_tanpa_acara_lama_tidak_mencatat_apa_pun(): void
    {
        $this->acara('2026-11-01', 'Klub November');

        app(PenjadwalService::class)->bersihkanAcaraLama();

        $this->assertSame(1, ic_event::query()->count());
        $this->assertSame(0, log_aktivitas::query()->where('aksi', 'Acara lama dihapus otomatis')->count());
    }
}