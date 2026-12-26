<?php

namespace Tests\Feature\InnerCircle\Admin;

use App\Models\ic_poin;
use App\Models\log_aktivitas;
use App\Models\member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Tambah poin ke banyak anggota sekaligus (CMS > Anggota). */
class PoinMassalTest extends TestCase
{
    use RefreshDatabase;

    private function admin()
    {
        return $this->withSession(['login' => true, 'user' => 'admin-uji']);
    }

    private function anggota(string $nama, string $email): member
    {
        return member::create(['nama' => $nama, 'email' => $email, 'password' => 'rahasia123']);
    }

    private function isian(array $id, array $o = []): array
    {
        return $o + ['token' => (string) Str::uuid(), 'anggota' => $id, 'jumlah' => 500, 'catatan' => 'Acara privat'];
    }

    public function test_cari_tidak_menyertakan_akun_nonaktif(): void
    {
        $this->anggota('Budi Satu', 'b1@contoh.test');
        $this->anggota('Budi Dua', 'b2@contoh.test')->forceFill(['diblokir_pada' => now()])->save();

        $this->admin()->getJson(route('ic.admin.anggota.cari', ['q' => 'budi']))
            ->assertOk()->assertJsonPath('total', 1)->assertJsonPath('anggota.0.nama', 'Budi Satu');
    }

    public function test_poin_masuk_ke_semua_pilihan_dan_tidak_dobel(): void
    {
        $a = $this->anggota('Ani', 'ani@contoh.test');
        $b = $this->anggota('Beni', 'beni@contoh.test');
        $data = $this->isian([$a->id_member, $b->id_member]);

        $this->admin()->post(route('ic.admin.anggota.poin-massal'), $data)->assertSessionHas('success');
        $this->admin()->post(route('ic.admin.anggota.poin-massal'), $data)->assertSessionHas('error');

        $this->assertSame(500, (int) $a->fresh()->poin_total);
        $this->assertSame(500, (int) $b->fresh()->poin_total);
        $this->assertSame(2, ic_poin::query()->where('sumber', 'manual')->count());
        $this->assertTrue(log_aktivitas::query()->where('rute', 'ic.admin.anggota.poin-massal')->exists());
    }

    public function test_satu_anggota_bermasalah_membatalkan_semuanya(): void
    {
        $a = $this->anggota('Ani', 'ani@contoh.test');

        $this->admin()->post(route('ic.admin.anggota.poin-massal'), $this->isian([$a->id_member, 999999]))
            ->assertSessionHasErrors('anggota.1');

        $this->assertSame(0, (int) $a->fresh()->poin_total);
    }
}