<?php

namespace Tests\Feature\Publik;

use App\Models\color_pages;
use App\Models\news;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tampilan situs publik v2: aksen warna (--pb-accent), struktur heading, dan kerangka tiap bagian.
 * Yang dijaga: aksen jatuh ke abu arang netral bila Warna Web hitam/abu-abu, warna CMS yang jelas dipakai apa adanya,
 * satu <h1> per halaman, dan footer ringkas di /profile tidak menggandakan blok booking.
 */
class TampilanPublikV2Test extends TestCase
{
    use RefreshDatabase;

    public function test_aksen_jatuh_ke_abu_arang_bila_warna_web_hitam(): void
    {
        color_pages::create(['color' => '#000000']);

        $this->get(route('home'))->assertOk()
            ->assertSee('--theme-color: #000000', false)
            ->assertSee('--pb-accent: #2f2f2f', false);
    }

    public function test_warna_cms_yang_jelas_dipakai_sebagai_aksen(): void
    {
        color_pages::create(['color' => '#1d4ed8']);

        $this->get(route('home'))->assertOk()->assertSee('--pb-accent: #1d4ed8', false);
    }

    public function test_warna_abu_abu_dan_putih_tidak_dipakai_sebagai_aksen(): void
    {
        foreach (['#808080', '#ffffff'] as $warna) {
            color_pages::query()->delete();
            color_pages::create(['color' => $warna]);
            \App\Support\CachePublik::lupakan();

            $this->get(route('home'))->assertOk()->assertSee('--pb-accent: #2f2f2f', false);
        }
    }

    public function test_beranda_punya_satu_h1_dan_bagian_utama_berurutan(): void
    {
        news::create([
            'news_title' => 'Berita Uji Tampilan',
            'news_description' => '<p>Ringkasan</p>',
            'news_source' => 'Suara.com',
            'news_date' => '1 Des 2026',
            'news_cover' => 'x.jpg',
            'news_link' => 'https://example.com/a',
        ]);

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'), 'Beranda harus punya tepat satu <h1>.');
        foreach (['id="profile-teaser"', 'pb-tapes', 'id="tour-heading"', 'id="news-heading"', 'id="albums-heading"', 'id="merch-heading"', 'pb-footer'] as $penanda) {
            $this->assertStringContainsString($penanda, $html, "Bagian $penanda hilang dari beranda.");
        }
        $this->assertLessThan(strpos($html, 'id="news-heading"'), strpos($html, 'id="tour-heading"'));
        $this->assertLessThan(strpos($html, 'id="albums-heading"'), strpos($html, 'id="news-heading"'));
    }

    public function test_profil_punya_satu_h1_dan_footer_ringkas(): void
    {
        $html = $this->get(route('profile'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'), 'Halaman profil harus punya tepat satu <h1>.');
        $this->assertStringContainsString('id="ikuti"', $html);
        $this->assertStringContainsString('pb-footer', $html);
        // Blok booking footer disembunyikan di /profile (sudah ada kartu Booking & Bisnis di halaman itu).
        $this->assertStringNotContainsString('Ayo kerja bareng', $html);
    }

    public function test_beranda_footer_lengkap_memuat_ajakan_booking(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('Ayo kerja bareng');
    }

    public function test_halaman_404_memakai_tampilan_baru(): void
    {
        $this->get('/halaman-yang-tidak-ada')->assertNotFound()->assertSee('Kembali ke Beranda');
    }
}