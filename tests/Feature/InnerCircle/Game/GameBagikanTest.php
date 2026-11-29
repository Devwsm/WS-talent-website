<?php

namespace Tests\Feature\InnerCircle\Game;

use App\Models\ic_game;
use App\Models\member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Berbagi skor game: halaman undangan publik (tujuan tautan di kartu story, dengan gambar Open Graph game) dan tombol
 * kartu pamer di tab Game (hanya untuk anggota yang sudah punya rekor).
 */
class GameBagikanTest extends TestCase
{
    use RefreshDatabase;

    private function anggota(): member
    {
        $m = member::create(['nama' => 'Pemain Uji', 'email' => 'k@contoh.test', 'password' => 'rahasia123']);
        $m->kode_member = sprintf('IC-%05d', $m->id_member);
        $m->email_verified_at = now();
        $m->save();

        return $m;
    }

    private function ronde(member $m, int $skor): void
    {
        ic_game::create(['member_id' => $m->id_member, 'kode' => bin2hex(random_bytes(16)), 'seed' => 1, 'tanggal' => now()->toDateString(), 'status' => 'selesai', 'skor' => $skor]);
    }

    public function test_tamu_melihat_undangan_dengan_gambar_og_game_dan_ajakan_daftar(): void
    {
        $html = $this->get(route('ic.undangan'))->assertOk()
            ->assertSee('Yuk adu skor di Pineapple Catcher!')->assertSee('Gabung & mulai main')->assertSee('Sudah punya akun? Masuk')
            ->assertSee(route('ic.daftar'), false)->getContent();

        $this->assertStringContainsString('<meta property="og:image" content="' . asset('aset/og/og-ws-game.jpg') . '">', $html);
        $this->assertStringContainsString('<meta name="twitter:image" content="' . asset('aset/og/og-ws-game.jpg') . '">', $html);
        $this->assertStringContainsString('<meta property="og:title" content="Yuk adu skor di Pineapple Catcher! — Whisnu Santika">', $html);
        $this->assertFileExists(public_path('aset/og/og-ws-game.jpg'));
    }

    public function test_halaman_lain_tetap_memakai_gambar_og_bawaan(): void
    {
        $this->get(route('ic.tentang'))->assertOk()->assertSee(asset('aset/og/og-ws-inner-circle.jpg'), false)->assertDontSee('og-ws-game.jpg', false);
    }

    public function test_anggota_diteruskan_ke_tab_game_dan_game_mati_404(): void
    {
        $this->actingAs($this->anggota(), 'member')->get(route('ic.undangan'))->assertRedirect(route('ic.komunitas', ['tab' => 'game']));

        auth('member')->logout();
        config(['inner_circle.game.aktif' => false]);
        $this->get(route('ic.undangan'))->assertNotFound();
    }

    public function test_robots_mengizinkan_halaman_undangan_sebelum_disallow(): void
    {
        $robots = $this->get('/robots.txt')->getContent();
        $this->assertStringContainsString('Allow: /innercircle/main', $robots);
        $this->assertLessThan(strpos($robots, 'Disallow: /innercircle'), strpos($robots, 'Allow: /innercircle/main'));
    }

    public function test_tombol_kartu_pamer_hanya_muncul_untuk_yang_punya_rekor(): void
    {
        $m = $this->anggota();

        $this->actingAs($m, 'member')->get(route('ic.komunitas', ['tab' => 'game']))->assertOk()
            ->assertDontSee('data-gk-bagikan', false)->assertDontSee('modal-bagikan-game', false);

        $this->ronde($m, 970);
        $html = $this->actingAs($m, 'member')->get(route('ic.komunitas', ['tab' => 'game']))->assertOk()
            ->assertSee('Pamerin skormu')->assertSee('id="modal-bagikan-game"', false)->assertSee('data-gk-kanvas', false)->getContent();

        foreach (['data-gk-skor="970"', 'data-gk-peringkat="1"', 'data-gk-nama="Pemain Uji"', 'data-gk-tautan="' . route('ic.undangan') . '"', 'data-gk-ajakan="Berani ngalahin gue?"', 'Rekor gue 970 di Pineapple Catcher'] as $teks) {
            $this->assertStringContainsString($teks, $html, $teks);
        }
    }

    public function test_layar_game_punya_tautan_pamer_rekor_baru_yang_tersembunyi_awalnya(): void
    {
        $this->actingAs($this->anggota(), 'member')->get(route('ic.game'))->assertOk()
            ->assertSee('data-gm-bagikan', false)->assertSee(e(route('ic.komunitas', ['tab' => 'game', 'bagikan' => 1])), false);
    }
}