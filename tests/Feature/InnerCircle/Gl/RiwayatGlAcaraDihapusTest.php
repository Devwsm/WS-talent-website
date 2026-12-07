<?php

namespace Tests\Feature\InnerCircle\Gl;

use App\Models\ic_event;
use App\Models\ic_gl_antrean;
use App\Models\member;
use App\Services\InnerCircle\AcaraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** GL gratis tetap tersimpan di riwayat anggota walau acaranya dihapus (satu per satu maupun massal). */
class RiwayatGlAcaraDihapusTest extends TestCase
{
    use RefreshDatabase;

    private function anggota(string $email = 'a@contoh.test'): member
    {
        $m = member::create(['nama' => 'Anggota Uji', 'email' => $email, 'password' => 'rahasia123']);
        $m->kode_member = sprintf('IC-%05d', $m->id_member);
        $m->email_verified_at = now();
        $m->save();

        return $m->fresh();
    }

    private function acara(string $venue = 'Superhouse Satrio', ?string $tanggal = null): ic_event
    {
        $e = app(AcaraService::class)->buat([
            'tanggal' => $tanggal ?? now()->addDays(3)->toDateString(),
            'tipe' => 'club',
            'venue' => $venue,
            'kota' => 'Jakarta',
        ]);
        $e->forceFill(['kuota_gl' => 2, 'username_acara' => 'wsgl', 'sandi_acara' => 'rahasia-acara'])->save();

        return $e->fresh();
    }

    private function teks($respons): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($respons->getContent()), ENT_QUOTES | ENT_HTML5)));
    }

    public function test_hapus_acara_tidak_menghapus_baris_gl_dan_menyalin_ringkasannya(): void
    {
        $m = $this->anggota();
        $e = $this->acara('Black Owl');
        $tanggal = $e->tanggal->toDateString();
        ic_gl_antrean::create(['event_id' => $e->id_event, 'member_id' => $m->id_member, 'status' => ic_gl_antrean::MENANG]);

        $e->delete();

        $baris = ic_gl_antrean::query()->where('member_id', $m->id_member)->firstOrFail();
        $this->assertNull($baris->event_id);
        $this->assertTrue($baris->acara_dihapus);
        $this->assertSame('Black Owl', $baris->event_venue);
        $this->assertSame('Jakarta', $baris->event_kota);
        $this->assertSame($e->kode, $baris->event_kode);
        $this->assertSame($tanggal, $baris->event_tanggal->toDateString());
        $this->assertSame(ic_gl_antrean::MENANG, $baris->status);
    }

    public function test_riwayat_anggota_tetap_menampilkan_gl_acara_yang_dihapus_tanpa_tautan(): void
    {
        $m = $this->anggota();
        $e = $this->acara('Black Owl');
        ic_gl_antrean::create(['event_id' => $e->id_event, 'member_id' => $m->id_member, 'status' => ic_gl_antrean::MENANG]);
        $e->delete();

        $respons = $this->actingAs($m, 'member')->get(route('ic.profil'))->assertOk();
        $teks = $this->teks($respons);

        $this->assertStringContainsString('GL gratis · Black Owl', $teks);
        $this->assertStringContainsString('Menang GL', $teks);
        $this->assertStringContainsString('acara sudah dihapus', $teks);
        $respons->assertDontSee(route('ic.kartu-gl', $e->kode), false);

        // Acaranya sudah tidak ada, tetapi catatan GL tetap bisa dibuka lewat riwayat.
        $baris = ic_gl_antrean::query()->where('member_id', $m->id_member)->firstOrFail();
        $respons->assertSee(route('ic.riwayat-gl', $baris->id_antrean), false);
        $this->actingAs($m, 'member')->get(route('ic.riwayat-gl', $baris->id_antrean))
            ->assertOk()->assertSee('Black Owl')->assertSee('ic-kartu-gl__stub', false)->assertSee('Menang GL')->assertSee('Sudah selesai');
    }

    public function test_hapus_massal_juga_menyimpan_riwayat_gl(): void
    {
        $m = $this->anggota();
        $lama = $this->acara('Klub Lama', now()->subMonths(4)->toDateString());
        ic_gl_antrean::create(['event_id' => $lama->id_event, 'member_id' => $m->id_member, 'status' => ic_gl_antrean::TIDAK_TERPILIH]);

        $hasil = app(AcaraService::class)->hapusOtomatis();

        $this->assertSame(1, $hasil['dihapus']);
        $this->assertFalse(ic_event::query()->whereKey($lama->id_event)->exists());
        $baris = ic_gl_antrean::query()->where('member_id', $m->id_member)->firstOrFail();
        $this->assertNull($baris->event_id);
        $this->assertSame('Klub Lama', $baris->event_venue);
    }

    public function test_gl_acara_yang_dihapus_tidak_muncul_di_gl_aktif_anggota(): void
    {
        $m = $this->anggota();
        $e = $this->acara('Black Owl');
        ic_gl_antrean::create(['event_id' => $e->id_event, 'member_id' => $m->id_member, 'status' => ic_gl_antrean::ANTRI]);
        $e->delete();

        $this->actingAs($m, 'member')->get(route('ic.beranda'))->assertOk();
    }

    public function test_acara_yang_masih_ada_tetap_bertautan_dan_memakai_data_terbaru(): void
    {
        $m = $this->anggota();
        $e = $this->acara('Black Owl');
        ic_gl_antrean::create(['event_id' => $e->id_event, 'member_id' => $m->id_member, 'status' => ic_gl_antrean::ANTRI]);
        $e->update(['venue' => 'Black Owl Baru']);

        $respons = $this->actingAs($m, 'member')->get(route('ic.profil'))->assertOk();

        $this->assertStringContainsString('GL gratis · Black Owl Baru', $this->teks($respons));
        $respons->assertSee(route('ic.riwayat-gl', ic_gl_antrean::query()->first()->id_antrean), false);
    }

    public function test_tiket_antrean_acara_yang_belum_selesai_tidak_menulis_sudah_selesai(): void
    {
        $m = $this->anggota();
        $e = $this->acara('Black Owl');
        $baris = ic_gl_antrean::create(['event_id' => $e->id_event, 'member_id' => $m->id_member, 'status' => ic_gl_antrean::ANTRI]);

        $respons = $this->actingAs($m, 'member')->get(route('ic.riwayat-gl', $baris->id_antrean))->assertOk();

        $respons->assertSee('ic-kartu-gl__stub', false)->assertSee('Dalam antrean')->assertSee('Akan datang')
            ->assertSee('Diundi hari H pukul 18.00')->assertSee('diumumkan pukul 21.00')->assertDontSee('Sudah selesai');
    }
}