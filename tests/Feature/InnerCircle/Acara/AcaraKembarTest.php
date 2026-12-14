<?php

namespace Tests\Feature\InnerCircle\Acara;

use App\Models\ic_event;
use App\Models\ic_gl_antrean;
use App\Models\ic_pengaduan;
use App\Models\member;
use App\Services\InnerCircle\AcaraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Acara kembar: Bandsintown kadang mengirim dua listing (ID beda) untuk satu acara. Sinkron tidak boleh membuat acara
 * ganda, dan tombol Rapikan membersihkan yang sudah terlanjur ada tanpa menyentuh acara yang sudah dipakai anggota.
 */
class AcaraKembarTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): static
    {
        return $this->withSession(['login' => true, 'user' => 'admin']);
    }

    private function acara(string $venue = 'Black Owl - Medan', string $tanggal = '2030-05-17'): ic_event
    {
        return app(AcaraService::class)->buat(['tanggal' => $tanggal, 'tipe' => 'club', 'kota' => 'Kota Medan', 'venue' => $venue]);
    }

    private function anggota(): member
    {
        $m = member::create(['nama' => 'Anggota Uji', 'email' => 'a@contoh.test', 'password' => 'rahasia123']);
        $m->kode_member = sprintf('IC-%05d', $m->id_member);
        $m->email_verified_at = now();
        $m->save();

        return $m->fresh();
    }

    private function itemBit(string $id, string $tgl, string $venue): array
    {
        return [
            'id' => $id,
            'datetime' => $tgl . 'T22:00:00',
            'title' => '',
            'url' => "https://www.bandsintown.com/e/{$id}?app_id=rahasia",
            'venue' => ['name' => $venue, 'city' => 'Medan'],
        ];
    }

    public function test_sinkron_melewati_listing_kembar_dari_bandsintown(): void
    {
        config(['services.bandsintown.app_id' => 'abc', 'services.bandsintown.artist' => 'id_1']);
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['rest.bandsintown.com/*' => Http::response([
            $this->itemBit('101', '2030-05-17', 'Black Owl - Medan'),
            $this->itemBit('102', '2030-05-17', 'Black Owl – Medan'),
            $this->itemBit('103', '2030-05-18', 'Southbank Club Bandung'),
        ])]);

        $this->admin()->post(route('ic.admin.acara.bandsintown'))->assertRedirect()
            ->assertSessionHas('success', fn($pesan) => str_contains($pesan, '1 listing kembar'));
        $this->assertSame(2, ic_event::count());

        // Sinkron berikutnya tetap tidak membuat acara ganda.
        $this->admin()->post(route('ic.admin.acara.bandsintown'));
        $this->assertSame(2, ic_event::count());
    }

    public function test_rapikan_menghapus_kembar_dan_mempertahankan_yang_paling_lengkap(): void
    {
        $polos = $this->acara();
        $lengkap = $this->acara();
        $lengkap->forceFill(['kuota_gl' => 10])->save();
        $lain = $this->acara('Southbank Club Bandung', '2030-05-18');

        $this->admin()->post(route('ic.admin.acara.rapikan-kembar'))->assertRedirect()->assertSessionHas('success');

        $this->assertNull(ic_event::find($polos->id_event));
        $this->assertNotNull(ic_event::find($lengkap->id_event));
        $this->assertNotNull(ic_event::find($lain->id_event));
    }

    public function test_popup_rapikan_memuat_nama_acara_yang_dipertahankan_dihapus_dan_dilewati(): void
    {
        $m = $this->anggota();
        $polos = $this->acara();
        $lengkap = $this->acara();
        $lengkap->forceFill(['kuota_gl' => 10])->save();
        $dipakai = $this->acara();
        ic_gl_antrean::create(['event_id' => $dipakai->id_event, 'member_id' => $m->id_member, 'status' => ic_gl_antrean::ANTRI]);
        $this->acara('Southbank Club Bandung', '2030-05-18'); // bukan kembar: tidak ikut di daftar

        $daftar = app(AcaraService::class)->daftarKonfirmasiKembar();

        // Yang dipertahankan: acara yang sudah dipakai anggota. Yang dihapus: sisanya, yang paling lengkap lebih dulu.
        $this->assertCount(1, $daftar);
        $this->assertSame(\Carbon\Carbon::parse('2030-05-17')->locale('id')->translatedFormat('D, j M Y'), $daftar[0]['judul']);
        $label = fn($e) => "Black Owl - Medan · Kota Medan · {$e->kode}";
        $this->assertSame(['Dipertahankan', $label($dipakai)], $daftar[0]['baris'][0]);
        $this->assertSame(['Dihapus', $label($lengkap) . ', ' . $label($polos)], $daftar[0]['baris'][1]);
        $this->assertCount(2, $daftar[0]['baris'], 'tanpa acara terkunci, tidak ada baris "Tidak dihapus"');

        // Daftar itu ikut terkirim ke tombol Rapikan di halaman CMS, jadi muncul di popup konfirmasinya.
        $html = $this->admin()->get(route('ic.admin.acara'))->assertOk()->getContent();
        $this->assertStringContainsString('data-confirm-daftar=', $html);
        $this->assertStringContainsString($label($polos), $html);
        $this->assertStringContainsString($label($lengkap), $html);
    }

    public function test_popup_rapikan_kosong_bila_tidak_ada_acara_kembar(): void
    {
        $this->acara('Black Owl - Medan', '2030-05-17');
        $this->acara('Southbank Club Bandung', '2030-05-18');

        $this->assertSame([], app(AcaraService::class)->daftarKonfirmasiKembar());
        $this->admin()->get(route('ic.admin.acara'))->assertOk()->assertSee('data-confirm-daftar="[]"', false);
    }

    public function test_rapikan_tidak_menghapus_acara_kembar_yang_sudah_dipakai_anggota(): void
    {
        $m = $this->anggota();
        $a = $this->acara();
        $b = $this->acara();
        $c = $this->acara();
        ic_gl_antrean::create(['event_id' => $b->id_event, 'member_id' => $m->id_member, 'status' => ic_gl_antrean::ANTRI]);
        ic_gl_antrean::create(['event_id' => $c->id_event, 'member_id' => $this->anggotaLain()->id_member, 'status' => ic_gl_antrean::ANTRI]);
        ic_pengaduan::create(['member_id' => $m->id_member, 'kategori' => 'gl', 'event_id' => $a->id_event, 'isi' => 'GL saya hilang dari daftar', 'status' => ic_pengaduan::BARU]);

        $this->admin()->post(route('ic.admin.acara.rapikan-kembar'))->assertRedirect();

        // B dipertahankan (paling dulu punya antrean), C ikut dipertahankan karena punya antrean, A dihapus.
        $this->assertNull(ic_event::find($a->id_event));
        $this->assertNotNull(ic_event::find($b->id_event));
        $this->assertNotNull(ic_event::find($c->id_event));
        $this->assertSame($b->id_event, ic_pengaduan::query()->first()->event_id);
        $this->assertSame(2, ic_gl_antrean::count());
    }

    private function anggotaLain(): member
    {
        $m = member::create(['nama' => 'Anggota Dua', 'email' => 'b@contoh.test', 'password' => 'rahasia123']);
        $m->kode_member = sprintf('IC-%05d', $m->id_member);
        $m->email_verified_at = now();
        $m->save();

        return $m->fresh();
    }
}