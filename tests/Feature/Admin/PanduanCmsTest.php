<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Tombol panduan (?) di pojok kanan bawah CMS Artis dan CMS Inner Circle. Isinya ada di config/panduan_cms.php,
 * dipilih menurut nama route halaman yang sedang dibuka.
 */
class PanduanCmsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): static
    {
        return $this->withSession(['login' => true, 'user' => 'admin']);
    }

    public function test_setiap_panduan_lengkap_dan_untuk_route_yang_ada(): void
    {
        $semua = config('panduan_cms.halaman');
        $this->assertNotEmpty($semua);

        foreach ($semua as $nama => $p) {
            $this->assertTrue(Route::has($nama), "Route {$nama} tidak ada, panduannya yatim.");
            $this->assertNotSame('', trim($p['judul'] ?? ''), "{$nama}: judul kosong.");
            $this->assertNotSame('', trim($p['fungsi'] ?? ''), "{$nama}: fungsi kosong.");
            $this->assertNotEmpty($p['langkah'] ?? [], "{$nama}: langkah kosong.");
            $this->assertLessThanOrEqual(4, count($p['langkah']), "{$nama}: terlalu banyak langkah, ringkas.");
            $this->assertLessThanOrEqual(3, count($p['ingat'] ?? []), "{$nama}: terlalu banyak catatan, ringkas.");

            foreach ([...$p['langkah'], ...($p['ingat'] ?? [])] as $teks) {
                $this->assertIsString($teks);
                $this->assertNotSame('', trim($teks), "{$nama}: ada baris kosong.");
            }
        }
    }

    public function test_semua_halaman_cms_punya_panduan(): void
    {
        $halamanCms = [
            // CMS Artis
            'dashboard',
            'banner',
            'headers',
            'dashboard.profile',
            'color_pages.index',
            'albums',
            'news',
            'merchandise',
            'log.index',
            // CMS Inner Circle
            'ic.admin.ringkasan',
            'ic.admin.anggota',
            'ic.admin.anggota.detail',
            'ic.admin.klaim',
            'ic.admin.hadiah',
            'ic.admin.pengumuman',
            'ic.admin.kenangan',
            'ic.admin.acara',
            'ic.admin.acara.harih',
            'ic.admin.acara.harih.detail',
            'ic.admin.acara.gl',
            'ic.admin.acara.gl.kelola',
            'ic.admin.acara.gl.vendor',
            'ic.admin.acara.pemeriksaan',
            'ic.admin.email',
            'ic.admin.konten',
            'ic.admin.konten.bagian',
            'ic.admin.game',
            'ic.admin.log.index',
        ];

        foreach ($halamanCms as $nama) {
            $this->assertArrayHasKey($nama, config('panduan_cms.halaman'), "Halaman {$nama} belum punya panduan.");
        }
    }

    public function test_tombol_dan_panduan_tampil_di_cms_artis(): void
    {
        $this->admin()->get(route('banner'))->assertOk()
            ->assertSee('data-panduan-buka', false)
            ->assertSee('id="dialogPanduan"', false)
            ->assertSee('Panduan halaman')
            ->assertSee('Mengatur banner promo di halaman utama website.')
            ->assertSee('Cara pakai')
            ->assertSee('Perlu diingat');
    }

    public function test_tombol_dan_panduan_tampil_di_cms_inner_circle(): void
    {
        $this->admin()->get(route('ic.admin.acara'))->assertOk()
            ->assertSee('data-panduan-buka', false)
            ->assertSee('Mengatur acara yang bisa di-check-in anggota.')
            ->assertSee('Tombol hapus sekaligus tidak menghapus acara yang sudah punya check-in.');

        $this->admin()->get(route('ic.admin.ringkasan'))->assertOk()
            ->assertSee('data-panduan-buka', false)
            ->assertSee('Gambaran komunitas Inner Circle hari ini.');
    }

    public function test_halaman_login_tidak_punya_tombol_panduan(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertDontSee('data-panduan-buka', false)
            ->assertDontSee('dialogPanduan', false);
    }
}