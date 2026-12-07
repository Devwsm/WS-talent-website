<?php

namespace Tests\Feature\InnerCircle\Gl;

use App\Mail\InnerCircle\KartuGlMail;
use App\Models\ic_event;
use App\Models\ic_gl_antrean;
use App\Models\member;
use App\Services\InnerCircle\AcaraService;
use App\Services\InnerCircle\EmailService;
use App\Services\InnerCircle\GlGagal;
use App\Services\InnerCircle\GlService;
use App\Services\InnerCircle\UndianService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * GL gratis sistem rebutan (first come, first served): dibuka hari H 16.00, ditutup 18.00, kuota tidak bisa dilampaui,
 * "antrean penuh", slot yang dibatalkan bisa diambil anggota lain, dikunci 18.00, hasil dibuka 21.00 (sama dengan undian).
 */
class RebutanGlTest extends TestCase
{
    use RefreshDatabase;

    private int $nomor = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(now()->setTime(16, 30)); // hari H, rebutan sedang dibuka
        Mail::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function jam(int $h, int $m = 0): void
    {
        Carbon::setTestNow(now()->setTime($h, $m));
    }

    private function anggota(): member
    {
        $this->nomor++;
        $m = member::create(['nama' => 'Anggota ' . $this->nomor, 'email' => "r{$this->nomor}@contoh.test", 'password' => 'rahasia123']);
        $m->kode_member = sprintf('IC-%05d', $m->id_member);
        $m->email_verified_at = now();
        $m->save();

        return $m;
    }

    private function acara(int $kuota = 2, string $mode = 'rebutan', string $venue = 'Black Owl'): ic_event
    {
        $e = app(AcaraService::class)->buat([
            'tanggal' => now()->toDateString(),
            'tipe' => 'club',
            'venue' => $venue,
            'kota' => 'Tangerang',
        ]);
        $e->forceFill(['kuota_gl' => $kuota, 'mode_gl' => $mode, 'username_acara' => 'wsgl', 'sandi_acara' => 'rahasia-acara'])->save();

        return $e->fresh();
    }

    private function gl(): GlService
    {
        return app(GlService::class);
    }

    public function test_rebutan_belum_dibuka_sebelum_1600(): void
    {
        $e = $this->acara();
        $m = $this->anggota();
        $this->jam(15, 59);

        $this->assertSame('belum_buka', $this->gl()->statusAnggota($m, $e));
        $this->expectException(GlGagal::class);
        $this->gl()->antri($m, $e);
    }

    public function test_siapa_cepat_dia_dapat_dan_antrean_penuh_setelah_kuota_habis(): void
    {
        $e = $this->acara(2);
        [$a, $b, $c] = [$this->anggota(), $this->anggota(), $this->anggota()];

        $this->assertSame('buka', $this->gl()->statusAnggota($c, $e));
        $this->gl()->antri($a, $e);
        $this->gl()->antri($b, $e);

        $this->assertSame('penuh', $this->gl()->statusAnggota($c, $e));
        try {
            $this->gl()->antri($c, $e);
            $this->fail('Seharusnya antrean penuh');
        } catch (GlGagal $x) {
            $this->assertStringContainsString('Antrean penuh', $x->getMessage());
        }
        $this->assertSame(2, ic_gl_antrean::query()->count());
        $this->assertSame('rebutan', ic_gl_antrean::query()->first()->mode);
        // Yang sudah memegang slot tetap 'antri', dan mengulang tidak memakai slot kedua.
        $this->assertSame('antri', $this->gl()->statusAnggota($a, $e));
        $this->gl()->antri($a, $e);
        $this->assertSame(2, ic_gl_antrean::query()->count());
    }

    public function test_slot_yang_dibatalkan_bisa_diambil_anggota_lain(): void
    {
        $e = $this->acara(1);
        [$a, $c] = [$this->anggota(), $this->anggota()];
        $this->gl()->antri($a, $e);
        $this->assertSame('penuh', $this->gl()->statusAnggota($c, $e));

        $this->gl()->keluar($a, $e);
        $this->assertSame('buka', $this->gl()->statusAnggota($c, $e));

        $this->gl()->antri($c, $e);
        $this->assertSame('antri', $this->gl()->statusAnggota($c, $e));
    }

    public function test_antrean_rebutan_ditutup_1800_dan_tidak_bisa_batal(): void
    {
        $e = $this->acara(3);
        [$a, $b] = [$this->anggota(), $this->anggota()];
        $this->gl()->antri($a, $e);

        $this->jam(17, 59);
        $this->assertFalse($this->gl()->antreanTutup($e));
        $this->jam(18, 0);
        $this->assertTrue($this->gl()->antreanTutup($e));
        $this->assertSame('ditutup', $this->gl()->statusAnggota($b, $e));
        $this->assertSame('menunggu', $this->gl()->statusAnggota($a, $e));

        $this->expectException(GlGagal::class);
        $this->gl()->keluar($a, $e);
    }

    public function test_pukul_1800_slot_dikunci_urut_datang_dan_hasil_baru_terbuka_2100(): void
    {
        $e = $this->acara(2);
        $semua = collect([1, 2, 3])->map(fn() => $this->anggota());
        $this->gl()->antri($semua[0], $e);
        $this->gl()->antri($semua[1], $e);
        $this->assertSame('penuh', $this->gl()->statusAnggota($semua[2], $e));

        $this->jam(18, 1);
        $this->assertSame([$e->kode => 'selesai'], app(UndianService::class)->jalankanJatuhTempo());

        $this->assertSame(2, ic_gl_antrean::query()->where('status', 'menang')->count());
        $this->assertSame([1, 2], ic_gl_antrean::query()->orderBy('urutan_undi')->pluck('urutan_undi')->all());
        $this->assertSame($semua[0]->id_member, ic_gl_antrean::query()->orderBy('urutan_undi')->first()->member_id);
        Mail::assertNothingSent();

        // 18.01: belum ada yang tahu hasilnya, kartu belum keluar.
        $this->assertSame('menunggu', $this->gl()->statusAnggota($semua[0], $e->fresh()));
        $this->assertNull($this->gl()->kartu($semua[0], $e->fresh()));

        $this->jam(21, 0);
        $this->assertSame('menang', $this->gl()->statusAnggota($semua[0], $e->fresh()));
        $this->assertSame('rahasia-acara', $this->gl()->kartu($semua[0], $e->fresh())['sandi']);
        app(EmailService::class)->kirimSisaKartuGl();
        Mail::assertSent(KartuGlMail::class, 2);
    }

    public function test_undian_biasa_tetap_diundi_1800_dan_antrean_tutup_1730(): void
    {
        $e = $this->acara(1, 'undian');
        $m = $this->anggota();
        $this->gl()->antri($m, $e); // 16.30: undian sudah terbuka

        $this->jam(17, 30);
        $this->assertTrue($this->gl()->antreanTutup($e));
        $this->assertSame('menunggu', $this->gl()->statusAnggota($m, $e));
        $this->assertSame('undian', ic_gl_antrean::query()->first()->mode);

        $this->jam(18, 1);
        $this->assertSame([$e->kode => 'selesai'], app(UndianService::class)->jalankanJatuhTempo());
    }

    public function test_halaman_acara_menampilkan_antrean_penuh_dan_popup_batalkan(): void
    {
        $e = $this->acara(1);
        [$a, $c] = [$this->anggota(), $this->anggota()];
        $this->gl()->antri($a, $e);

        $this->actingAs($c, 'member')->get(route('ic.acara.detail', $e->kode))->assertOk()->assertSee('Antrean penuh');

        $this->actingAs($a, 'member')->get(route('ic.acara.detail', $e->kode))->assertOk()
            ->assertSee('Batalkan antrean')->assertSee('data-ic-konfirmasi', false)->assertSee('Batalkan antrean GL?');

        $this->actingAs($c, 'member')->post(route('ic.acara.gl.antri', $e->kode))->assertSessionHas('ic_toast_galat');
        $this->assertSame(1, ic_gl_antrean::query()->count());
    }

    public function test_riwayat_aktivitas_membedakan_tipe_undian_dan_rebutan(): void
    {
        $r = $this->acara(1);
        $u = $this->acara(1, 'undian', 'Superhouse Satrio');
        $m = $this->anggota();
        $this->gl()->antri($m, $r);
        $this->gl()->antri($m, $u);

        $this->actingAs($m, 'member')->get(route('ic.riwayat'))->assertOk()
            ->assertSee('ic-aktivitas__jenis--gl-rebutan', false)->assertSee('ic-aktivitas__jenis--gl-undian', false)
            ->assertSee('GL Rebutan')->assertSee('GL Undian');
    }
}