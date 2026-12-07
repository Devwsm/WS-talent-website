<?php

namespace Tests\Feature\InnerCircle\Akun;

use App\Models\ic_event;
use App\Models\ic_gl_antrean;
use App\Models\ic_poin;
use App\Models\member;
use App\Services\InnerCircle\AcaraService;
use App\Services\InnerCircle\PoinService;
use App\Services\InnerCircle\UndianService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Halaman Riwayat aktivitas lengkap, teaser 5 terbaru di Profil, gaya per jenis poin, dan popup tiket GL. */
class RiwayatAktivitasLengkapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-24 23:00:00');
        Mail::fake();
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

    private function acara(string $tanggal, string $venue, array $o = []): ic_event
    {
        $e = app(AcaraService::class)->buat(['tanggal' => $tanggal, 'tipe' => 'club', 'venue' => $venue, 'kota' => 'Jakarta']);
        $e->forceFill($o)->save();

        return $e->fresh();
    }

    private function poin(member $m, string $sumber, string $judul, int $jumlah = 100, ?ic_event $e = null, ?Carbon $waktu = null): ic_poin
    {
        $p = app(PoinService::class)->tambah($m, $jumlah, $sumber, $judul, 'sparkles', $e);
        if ($waktu) {
            $p->forceFill(['created_at' => $waktu])->save();
        }

        return $p;
    }

    public function test_profil_hanya_menampilkan_5_terbaru_dengan_tautan_ke_riwayat_lengkap(): void
    {
        $m = $this->anggota();
        foreach (range(1, 8) as $i) {
            $this->poin($m, 'manual', "Poin ke-{$i}", 10, null, now()->subMinutes(10 - $i));
        }

        $respons = $this->actingAs($m, 'member')->get(route('ic.profil'))->assertOk();
        $respons->assertSee('Poin ke-8')->assertSee('Poin ke-4')->assertDontSee('Poin ke-3')->assertDontSee('Poin ke-1');
        $respons->assertSee(route('ic.riwayat'), false);
    }

    public function test_halaman_riwayat_menampilkan_semua_dengan_tanggal_dan_jam_dan_terbagi_halaman(): void
    {
        $m = $this->anggota();
        foreach (range(1, 20) as $i) {
            $this->poin($m, 'manual', "Poin ke-{$i}", 10, null, now()->subMinutes(30 - $i));
        }

        $hal1 = $this->actingAs($m, 'member')->get(route('ic.riwayat'))->assertOk();
        $hal1->assertSee('Poin ke-20')->assertSee('Poin ke-6')->assertDontSee('Poin ke-5')
            ->assertSee('Halaman 1 dari 2');
        // Tanggal disertai jam (WIB).
        $hal1->assertSee('22.50 WIB');

        $this->actingAs($m, 'member')->get(route('ic.riwayat', ['page' => 2]))->assertOk()
            ->assertSee('Poin ke-5')->assertSee('Poin ke-1')->assertDontSee('Poin ke-20');
    }

    public function test_riwayat_butuh_login_anggota(): void
    {
        $this->get(route('ic.riwayat'))->assertRedirect();
    }

    public function test_jenis_poin_dibedakan_gaya_dan_lencananya(): void
    {
        $m = $this->anggota();
        $biasa = $this->acara('2026-11-20', 'Klub Biasa');
        $gl = $this->acara('2026-11-21', 'Klub GL');
        ic_gl_antrean::create(['event_id' => $gl->id_event, 'member_id' => $m->id_member, 'status' => ic_gl_antrean::MENANG]);

        $this->poin($m, 'checkin', 'Check-in di Klub Biasa', 100, $biasa, now()->subHours(5));
        $this->poin($m, 'checkin', 'Check-in di Klub GL', 300, $gl, now()->subHours(4));
        $this->poin($m, 'game', 'Game Mambo Jambo', 200, null, now()->subHours(3));
        $this->poin($m, 'manual', 'Ikut kegiatan resmi', 500, null, now()->subHours(2));
        $this->poin($m, 'koreksi', 'Koreksi poin oleh tim WSM', -50, null, now()->subHour());

        $html = $this->actingAs($m, 'member')->get(route('ic.riwayat'))->assertOk()->getContent();

        foreach (['checkin', 'checkin-gl', 'game', 'manual', 'koreksi'] as $jenis) {
            $this->assertStringContainsString("ic-aktivitas--jenis-{$jenis}\"", $html, $jenis);
        }
        $this->assertStringContainsString('ic-aktivitas__jenis--checkin-gl">Check-in GL', preg_replace('/\s+/', ' ', $html));
        $this->assertSame(1, preg_match_all('/ic-aktivitas--jenis-checkin-gl"/', $html), 'hanya check-in di acara GL yang menang');
    }

    public function test_baris_gl_membuka_popup_tiket_dan_pemenang_acara_berjalan_bisa_check_in_dari_riwayat(): void
    {
        $e = $this->acara('2026-11-24', 'Klub Malam Ini', [
            'kuota_gl' => 1,
            'username_acara' => 'wsgl-rahasia',
            'sandi_acara' => 'sandi-rahasia-9',
        ]);
        $m = $this->anggota();

        Carbon::setTestNow('2026-11-24 12:00:00');
        $this->actingAs($m, 'member')->post(route('ic.acara.gl.antri', $e->kode));
        Carbon::setTestNow('2026-11-24 21:05:00'); // hasil baru dibuka pukul 21.00
        app(UndianService::class)->jalankanJatuhTempo();
        Carbon::setTestNow('2026-11-24 23:00:00');

        $id = ic_gl_antrean::query()->firstOrFail()->id_antrean;
        $respons = $this->actingAs($m, 'member')->get(route('ic.riwayat'))->assertOk();

        $respons->assertSee('data-ic-modal-buka="modal-gl-' . $id . '"', false)
            ->assertSee('id="modal-gl-' . $id . '"', false)
            ->assertSee('ic-kartu-gl__stub', false)
            ->assertSee('wsgl-rahasia')->assertSee('sandi-rahasia-9')
            ->assertSee(route('ic.acara.detail', $e->kode) . '?pindai=1', false)
            ->assertSee('Pindai QR acara');

        // Halaman acara membuka pemindai langsung bila datang dari tombol itu, dan tidak otomatis bila tidak.
        $tanpa = substr_count($this->actingAs($m, 'member')->get(route('ic.acara.detail', $e->kode))->getContent(), 'data-ic-buka-awal');
        $dengan = substr_count($this->actingAs($m, 'member')->get(route('ic.acara.detail', $e->kode) . '?pindai=1')->getContent(), 'data-ic-buka-awal');
        $this->assertGreaterThan($tanpa, $dengan);
    }

    public function test_popup_tiket_acara_selesai_tanpa_akses_dan_tanpa_tombol_check_in(): void
    {
        $lama = $this->acara('2026-11-10', 'Klub Lama', ['username_acara' => 'wsgl-lama', 'sandi_acara' => 'sandi-lama']);
        $m = $this->anggota();
        $baris = ic_gl_antrean::create(['event_id' => $lama->id_event, 'member_id' => $m->id_member, 'status' => ic_gl_antrean::MENANG]);

        $this->actingAs($m, 'member')->get(route('ic.riwayat'))->assertOk()
            ->assertSee('id="modal-gl-' . $baris->id_antrean . '"', false)
            ->assertSee('Sudah selesai')
            ->assertDontSee('wsgl-lama')->assertDontSee('sandi-lama')->assertDontSee('?pindai=1', false);
    }

    public function test_teaser_profil_juga_membuka_popup_gl(): void
    {
        $m = $this->anggota();
        $e = $this->acara('2026-12-20', 'Klub Depan');
        $baris = ic_gl_antrean::create(['event_id' => $e->id_event, 'member_id' => $m->id_member, 'status' => ic_gl_antrean::ANTRI]);

        $this->actingAs($m, 'member')->get(route('ic.profil'))->assertOk()
            ->assertSee('data-ic-modal-buka="modal-gl-' . $baris->id_antrean . '"', false)
            ->assertSee('id="modal-gl-' . $baris->id_antrean . '"', false);
    }
}