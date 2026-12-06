<?php

namespace Tests\Feature\InnerCircle\Komunitas;

use App\Models\ic_broadcast;
use App\Models\ic_event;
use App\Models\member;
use App\Services\InnerCircle\AcaraService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tombol "Lihat detail" pengumuman: opsional, dengan tujuan template (acara, game, kenangan, ...) atau link sendiri. */
class TombolPengumumanOpsionalTest extends TestCase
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

    private function admin(): static
    {
        return $this->withSession(['login' => true, 'user' => 'admin']);
    }

    private function acara(string $tanggal, string $venue = 'Black Owl'): ic_event
    {
        return app(AcaraService::class)->buat(['tanggal' => $tanggal, 'tipe' => 'club', 'venue' => $venue, 'kota' => 'Jakarta']);
    }

    private function siar(array $o = []): ic_broadcast
    {
        return ic_broadcast::create($o + [
            'judul' => 'Kabar uji',
            'isi' => 'Isi kabar uji.',
            'ikon' => 'sparkles',
            'warna' => 'kuning',
            'cta_label' => 'Tombol Uji',
            'cta_tujuan' => 'ic.checkin',
            'unggulan' => false,
            'terbit_pada' => today()->subDay()->toDateString(),
            'aktif' => true,
        ]);
    }

    private function data(array $o = []): array
    {
        return $o + [
            'terbit_pada' => today()->toDateString(),
            'judul' => 'Judul uji',
            'isi' => 'Isi uji.',
            'ikon' => 'cd',
            'warna' => 'biru',
            'cta_label' => 'Lihat',
            'cta_tujuan' => 'ic.hadiah',
        ];
    }

    private function halamanAnggota(): string
    {
        return $this->actingAs($this->anggota(), 'member')->get(route('ic.komunitas'))->assertOk()->getContent();
    }

    // ---------- opsional ----------

    public function test_pengumuman_tanpa_tombol_disimpan_tanpa_teks_tombol_dan_tidak_menampilkan_tombol(): void
    {
        $this->admin()->post(route('ic.admin.pengumuman.simpan'), $this->data(['cta_tujuan' => 'tanpa', 'cta_label' => '']))
            ->assertSessionHasNoErrors();

        $p = ic_broadcast::query()->firstOrFail();
        $this->assertSame('tanpa', $p->cta_tujuan);
        $this->assertNull($p->cta_label);
        $this->assertFalse($p->cta_aktif);
        $this->assertNull($p->cta_url);

        // Teks tombol yang tersisa di data lama tidak ikut tampil bila tujuannya `tanpa`.
        $this->siar(['judul' => 'Kabar Tanpa Tombol', 'cta_tujuan' => 'tanpa', 'cta_label' => 'TOMBOL-TERSEMBUNYI']);

        $html = $this->halamanAnggota();
        $this->assertStringContainsString('Judul uji', $html);
        $this->assertStringContainsString('Kabar Tanpa Tombol', $html);
        $this->assertStringNotContainsString('TOMBOL-TERSEMBUNYI', $html);
    }

    public function test_teks_tombol_wajib_bila_ada_tujuan(): void
    {
        $this->admin()->post(route('ic.admin.pengumuman.simpan'), $this->data(['cta_tujuan' => 'ic.game', 'cta_label' => '']))
            ->assertSessionHasErrors('cta_label');
    }

    public function test_tombol_lama_tetap_tampil(): void
    {
        $this->siar(['cta_tujuan' => 'ic.hadiah', 'cta_label' => 'Tombol Lama']);

        $html = $this->halamanAnggota();
        $this->assertStringContainsString('Tombol Lama', $html);
        $this->assertStringContainsString(route('ic.hadiah'), $html);
    }

    // ---------- template tujuan ----------

    public function test_tujuan_kenangan_mengarah_ke_tab_galeri(): void
    {
        $p = $this->siar(['cta_tujuan' => 'kenangan']);

        $this->assertSame(route('ic.komunitas', ['tab' => 'galeri']), $p->cta_url);
    }

    public function test_tujuan_game_mengarah_ke_game_bila_aktif_dan_ke_komunitas_bila_dimatikan(): void
    {
        $p = $this->siar(['cta_tujuan' => 'ic.game']);

        $aktif = app(\App\Services\InnerCircle\IcGame::class)->aktif();
        $this->assertSame($aktif ? route('ic.game') : route('ic.komunitas'), $p->cta_url);
    }

    public function test_tujuan_acara_tertentu_dan_cadangan_bila_acara_lewat_atau_dihapus(): void
    {
        $depan = $this->acara('2026-12-20');
        $lewat = $this->acara('2026-12-10', 'Klub Lama');

        $this->assertSame(route('ic.acara.detail', $depan->kode), $this->siar(['cta_tujuan' => 'acara', 'cta_param' => $depan->kode])->cta_url);
        $this->assertSame(route('ic.checkin'), $this->siar(['cta_tujuan' => 'acara', 'cta_param' => $lewat->kode])->cta_url);

        $p = $this->siar(['cta_tujuan' => 'acara', 'cta_param' => $depan->kode]);
        $depan->delete();
        $this->assertSame(route('ic.checkin'), $p->fresh()->cta_url);
    }

    public function test_simpan_acara_tertentu_lewat_form_dan_acara_tidak_dikenal_ditolak(): void
    {
        $depan = $this->acara('2026-12-20');

        $this->admin()->post(route('ic.admin.pengumuman.simpan'), $this->data([
            'cta_tujuan' => 'acara',
            'cta_acara' => $depan->kode,
            'cta_tautan' => 'diabaikan',
        ]))->assertSessionHasNoErrors();
        $p = ic_broadcast::query()->firstOrFail();
        $this->assertSame($depan->kode, $p->cta_param);

        $this->admin()->post(route('ic.admin.pengumuman.simpan'), $this->data(['cta_tujuan' => 'acara', 'cta_acara' => 'TIDAK-ADA']))
            ->assertSessionHasErrors('cta_param');
        $this->admin()->post(route('ic.admin.pengumuman.simpan'), $this->data(['cta_tujuan' => 'acara']))
            ->assertSessionHasErrors('cta_param');
    }

    // ---------- link sendiri ----------

    public function test_link_sendiri_luar_dibuka_di_tab_baru_dan_link_internal_biasa(): void
    {
        $this->admin()->post(route('ic.admin.pengumuman.simpan'), $this->data([
            'cta_tujuan' => 'tautan',
            'cta_tautan' => 'https://contoh.com/info',
            'judul' => 'Link Luar',
        ]))->assertSessionHasNoErrors();
        $this->admin()->post(route('ic.admin.pengumuman.simpan'), $this->data([
            'cta_tujuan' => 'tautan',
            'cta_tautan' => '/innercircle/hadiah',
            'judul' => 'Link Dalam',
        ]))->assertSessionHasNoErrors();

        $html = $this->halamanAnggota();
        $this->assertStringContainsString('href="https://contoh.com/info"', $html);
        $this->assertMatchesRegularExpression('#href="https://contoh\.com/info"\s+target="_blank" rel="noopener noreferrer"#', $html);
        $this->assertStringContainsString('href="' . url('/innercircle/hadiah') . '"', $html);
    }

    public function test_link_berbahaya_atau_tidak_valid_ditolak(): void
    {
        foreach (['javascript:alert(1)', '//jahat.com', 'contoh.com', 'https://a b.com', 'data:text/html,x'] as $link) {
            $this->admin()->post(route('ic.admin.pengumuman.simpan'), $this->data(['cta_tujuan' => 'tautan', 'cta_tautan' => $link]))
                ->assertSessionHasErrors('cta_param');
        }
        $this->assertSame(0, ic_broadcast::count());
    }

    public function test_link_berbahaya_yang_sudah_tersimpan_tidak_dirender(): void
    {
        $p = $this->siar(['cta_tujuan' => 'tautan', 'cta_param' => 'javascript:alert(1)']);

        $this->assertSame(route('ic.komunitas'), $p->cta_url);
    }

    // ---------- form CMS ----------

    public function test_form_cms_menawarkan_template_tujuan_dan_acara_yang_bisa_dibuka(): void
    {
        $this->acara('2026-12-20', 'Venue Depan');
        $this->acara('2026-12-10', 'Venue Lewat');

        $this->admin()->get(route('ic.admin.pengumuman'))->assertOk()
            ->assertSee('Tanpa tombol')->assertSee('Daftar acara')->assertSee('Acara tertentu')
            ->assertSee('Game')->assertSee('Galeri Kenangan')->assertSee('Link sendiri')
            ->assertSee('Venue Depan')->assertDontSee('Venue Lewat');
    }
}