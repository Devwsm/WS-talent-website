<?php

namespace Tests\Feature\Cms;

use App\Models\ic_pengaduan;
use App\Models\member;
use App\Services\InnerCircle\AcaraService;
use App\Services\InnerCircle\IcBagian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * CMS dibagi dua mode (Artis dan Inner Circle) dengan navbar yang sama; yang beda hanya menu dan tema.
 */
class ModeDanNavigasiTest extends TestCase
{
    use RefreshDatabase;

    private function admin()
    {
        return $this->withSession(['login' => true, 'user' => 'admin']);
    }

    private function halamanIc(): array
    {
        return [
            'ic.admin.ringkasan',
            'ic.admin.anggota',
            'ic.admin.acara',
            'ic.admin.acara.harih',
            'ic.admin.acara.gl.kelola',
            'ic.admin.klaim',
            'ic.admin.hadiah',
            'ic.admin.pengumuman',
            'ic.admin.kenangan',
            'ic.admin.konten',
            'ic.admin.email',
        ];
    }

    public function test_cms_artis_punya_saklar_ke_inner_circle_dan_tanpa_tema_ic(): void
    {
        $html = $this->admin()->get(route('banner'))->assertOk()->getContent();

        $this->assertStringContainsString('Pindah ke CMS Inner Circle', $html);
        $this->assertStringContainsString('href="' . route('ic.admin.ringkasan') . '"', $html);
        $this->assertStringNotContainsString('cms-ic', $html);
        // Inner Circle tidak lagi jadi satu item di menu artis: hanya lewat saklar.
        $this->assertStringNotContainsString('Menu CMS Inner Circle', $html);
        $this->assertStringContainsString('Menu Dashboard', $html);
    }

    public function test_semua_halaman_cms_inner_circle_memakai_tema_dan_saklar_ke_artis(): void
    {
        foreach ($this->halamanIc() as $nama) {
            $html = $this->admin()->get(route($nama))->assertOk()->getContent();

            $this->assertStringContainsString('class="cms-ic', $html, $nama);
            $this->assertStringContainsString('Pindah ke CMS Artis', $html, $nama);
            $this->assertStringContainsString('href="' . route('dashboard') . '"', $html, $nama);
            $this->assertStringContainsString('Menu CMS Inner Circle', $html, $nama);
        }
    }

    public function test_menu_inner_circle_memuat_semua_halaman_tanpa_bar_tab_ganda(): void
    {
        $html = $this->admin()->get(route('ic.admin.klaim'))->assertOk()->getContent();

        foreach (['ic.admin.anggota', 'ic.admin.acara', 'ic.admin.klaim', 'ic.admin.hadiah', 'ic.admin.pengumuman', 'ic.admin.kenangan', 'ic.admin.konten', 'ic.admin.email'] as $nama) {
            $this->assertStringContainsString('href="' . route($nama) . '"', $html, $nama);
        }
        // Bar tab lama dibuang: navigasi hanya satu, yaitu navbar bawah.
        $this->assertStringNotContainsString('aria-label="Bagian Inner Circle"', $html);
    }

    public function test_sidebar_inner_circle_punya_dropdown_acara_dan_konten(): void
    {
        $html = $this->admin()->get(route('ic.admin.ringkasan'))->assertOk()->getContent();

        $this->assertStringContainsString('id="cmsSidebar"', $html);
        $this->assertStringContainsString('data-sub-toggle', $html);
        foreach (['ic.admin.acara', 'ic.admin.acara.harih', 'ic.admin.acara.gl.kelola', 'ic.admin.acara.pemeriksaan'] as $nama) {
            $this->assertStringContainsString('href="' . route($nama) . '"', $html, $nama);
        }
        // Dropdown Konten memuat bagian-bagiannya, mis. Aturan check-in.
        $this->assertStringContainsString('Aturan check-in', $html);
    }

    public function test_dropdown_konten_menandai_bagian_yang_sedang_dibuka(): void
    {
        $pertama = array_key_first(IcBagian::semua());

        // /konten langsung membuka bagian pertama; sidebar harus menandainya walau alamatnya tidak memuat nama bagian.
        $html = $this->admin()->get(route('ic.admin.konten'))->assertOk()->getContent();
        preg_match('/<aside id="cmsSidebar".*?<\/aside>/s', $html, $sidebar);
        $this->assertNotEmpty($sidebar);
        $this->assertMatchesRegularExpression(
            '/<a href="' . preg_quote(IcBagian::url($pertama), '/') . '"[^>]*aria-current="page"/s',
            $sidebar[0],
        );

        // Bagian lain yang dibuka lewat alamatnya sendiri ikut ditandai, dan bagian pertama tidak lagi.
        $kedua = array_keys(IcBagian::semua())[1];
        $html = $this->admin()->get(IcBagian::url($kedua))->assertOk()->getContent();
        preg_match('/<aside id="cmsSidebar".*?<\/aside>/s', $html, $sidebar);
        $this->assertMatchesRegularExpression(
            '/<a href="' . preg_quote(IcBagian::url($kedua), '/') . '"[^>]*aria-current="page"/s',
            $sidebar[0],
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<a href="' . preg_quote(IcBagian::url($pertama), '/') . '"[^>]*aria-current="page"/s',
            $sidebar[0],
        );
    }

    public function test_sidebar_menandai_pengaduan_terbuka_di_halaman_cms_mana_pun(): void
    {
        $m = member::create(['nama' => 'Anggota Uji', 'email' => 'a@contoh.test', 'password' => 'rahasia123']);
        ic_pengaduan::create(['member_id' => $m->getKey(), 'kategori' => 'checkin', 'isi' => 'Check-in saya gagal', 'status' => ic_pengaduan::BARU]);
        ic_pengaduan::create(['member_id' => $m->getKey(), 'kategori' => 'checkin', 'isi' => 'Sudah beres', 'status' => ic_pengaduan::SELESAI]);

        // Halaman yang controllernya tidak mengirim angka apa pun (Email, Konten) tetap memuat penandanya: 1 yang terbuka.
        foreach (['ic.admin.email', 'ic.admin.konten', 'ic.admin.kenangan', 'ic.admin.ringkasan'] as $nama) {
            $html = $this->admin()->get(route($nama))->assertOk()->getContent();
            preg_match('/<aside id="cmsSidebar".*?<\/aside>/s', $html, $sidebar);
            $this->assertNotEmpty($sidebar, $nama);
            $this->assertMatchesRegularExpression(
                '/<a href="' . preg_quote(route('ic.admin.anggota'), '/') . '"[^>]*>(?:(?!<\/a>).)*?cms-lencana[^>]*>\s*1\s*<\/span>/s',
                $sidebar[0],
                $nama,
            );
        }
    }

    public function test_lencana_tidak_memakai_text_white_agar_terbaca_di_tema_terang(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertMatchesRegularExpression('/\.cms-lencana\s*\{[^}]*background-color:\s*#dc2626[^}]*color:\s*#fff/s', $css);

        $html = $this->admin()->get(route('ic.admin.ringkasan'))->assertOk()->getContent();
        $this->assertStringNotContainsString('bg-red-500 text-white', $html);
    }

    public function test_daftar_menu_sidebar_memakai_scrollbar_tipis(): void
    {
        $html = $this->admin()->get(route('banner'))->assertOk()->getContent();

        $this->assertStringContainsString('cms-scroll', $html);
        $this->assertStringContainsString('.cms-scroll', file_get_contents(resource_path('css/app.css')));
    }

    public function test_sidebar_cms_artis_tanpa_dropdown(): void
    {
        $html = $this->admin()->get(route('banner'))->assertOk()->getContent();

        $this->assertStringContainsString('id="cmsSidebar"', $html);
        $this->assertStringNotContainsString('data-sub-toggle', $html);
    }

    public function test_saklar_hilang_bila_inner_circle_dimatikan(): void
    {
        config(['inner_circle.aktif' => false]);

        $this->admin()->get(route('banner'))
            ->assertOk()
            ->assertDontSee('Pindah ke CMS Inner Circle');
    }

    public function test_halaman_cetak_qr_tetap_berdiri_sendiri(): void
    {
        $e = app(AcaraService::class)->buat(['tanggal' => now()->toDateString(), 'tipe' => 'club', 'venue' => 'Klub Uji', 'kota' => 'Jakarta']);

        $this->admin()->get(route('ic.admin.acara.cetak', $e->kode))
            ->assertOk()
            ->assertDontSee('cms-ic');
    }

    public function test_halaman_cms_tetap_butuh_login(): void
    {
        foreach ($this->halamanIc() as $nama) {
            $this->get(route($nama))->assertRedirect(route('login'));
        }
    }
}