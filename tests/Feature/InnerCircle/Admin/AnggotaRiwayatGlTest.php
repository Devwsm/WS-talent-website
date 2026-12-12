<?php

namespace Tests\Feature\InnerCircle\Admin;

use App\Models\ic_gl_antrean;
use App\Models\ic_pengaduan;
use App\Models\member;
use App\Services\InnerCircle\AcaraService;
use App\Services\InnerCircle\PoinService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Detail anggota di CMS Inner Circle: riwayat poin dan GL dalam satu daftar, plus bukti sistem di kartu pengaduan. */
class AnggotaRiwayatGlTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): static
    {
        return $this->withSession(['login' => true, 'user' => 'admin']);
    }

    private function siapkan(): array
    {
        $m = member::create(['nama' => 'Anggota Uji', 'email' => 'a@contoh.test', 'password' => 'rahasia123']);
        $m->kode_member = sprintf('IC-%05d', $m->id_member);
        $m->email_verified_at = now();
        $m->save();
        $e = app(AcaraService::class)->buat(['tanggal' => now()->addDays(2)->toDateString(), 'tipe' => 'club', 'kota' => 'Jakarta', 'venue' => 'RED HARE BAR']);
        app(PoinService::class)->tambahManual($m, 1000, 'Poin uji', 'admin');
        ic_gl_antrean::create(['event_id' => $e->id_event, 'member_id' => $m->id_member, 'status' => ic_gl_antrean::MENANG, 'mode' => 'rebutan']);

        return [$m->fresh(), $e];
    }

    private function teks($respons): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($respons->getContent()), ENT_QUOTES | ENT_HTML5)));
    }

    public function test_detail_anggota_menampilkan_riwayat_gl_bersama_poin(): void
    {
        [$m] = $this->siapkan();

        $teks = $this->teks($this->admin()->get(route('ic.admin.anggota.detail', $m->id_member))->assertOk());

        $this->assertStringContainsString('Riwayat aktivitas (2)', $teks);
        $this->assertStringContainsString('GL gratis · RED HARE BAR', $teks);
        $this->assertStringContainsString('Dapat GL', $teks);
        $this->assertStringContainsString('Poin uji', $teks);
    }

    public function test_filter_gl_dan_poin_memisahkan_jenis_riwayat(): void
    {
        [$m] = $this->siapkan();

        $gl = $this->teks($this->admin()->get(route('ic.admin.anggota.detail', ['id' => $m->id_member, 'jenis' => 'gl']))->assertOk());
        $this->assertStringContainsString('GL gratis · RED HARE BAR', $gl);
        $this->assertStringNotContainsString('Poin uji', $gl);

        $poin = $this->teks($this->admin()->get(route('ic.admin.anggota.detail', ['id' => $m->id_member, 'jenis' => 'poin']))->assertOk());
        $this->assertStringContainsString('Poin uji', $poin);
        $this->assertStringNotContainsString('GL gratis · RED HARE BAR', $poin);
    }

    public function test_pengaduan_menampilkan_catatan_sistem_gl_dan_checkin_acara(): void
    {
        [$m, $e] = $this->siapkan();
        ic_pengaduan::create(['member_id' => $m->id_member, 'kategori' => 'gl', 'event_id' => $e->id_event, 'isi' => 'Petugas menolak kartu GL saya', 'status' => ic_pengaduan::BARU]);

        $teks = $this->teks($this->admin()->get(route('ic.admin.anggota.detail', $m->id_member))->assertOk());

        $this->assertStringContainsString('Catatan sistem untuk acara ini', $teks);
        $this->assertStringContainsString('GL gratis: Dapat GL (Rebutan)', $teks);
        $this->assertStringContainsString('Check-in: belum ada check-in', $teks);
    }
}