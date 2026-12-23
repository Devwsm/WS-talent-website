<?php

namespace Tests\Feature\Publik;

use Illuminate\Support\Facades\Route;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class HalamanGalatTest extends TestCase
{
    public function test_setiap_kode_galat_memakai_tampilan_sendiri_tanpa_membocorkan_pesan(): void
    {
        config(['app.debug' => false]);
        Route::get('/_galat/{kode}', fn(int $kode) => throw new HttpException($kode, 'RAHASIA-INTERNAL'));

        foreach ([400, 401, 403, 404, 405, 409, 419, 429, 500, 502, 503] as $kode) {
            $this->get('/_galat/' . $kode)->assertStatus($kode)
                ->assertSee('Kembali ke Beranda')->assertSee('class="piringan"', false)->assertDontSee('RAHASIA-INTERNAL');
        }
    }

    public function test_error_tak_terduga_tidak_membocorkan_isinya(): void
    {
        config(['app.debug' => false]);
        Route::get('/_galat-acak', fn() => throw new RuntimeException('SQLSTATE sandi=RAHASIA'));

        $this->get('/_galat-acak')->assertStatus(500)->assertSee('Ada kendala di sisi kami')->assertDontSee('SQLSTATE');
    }

    public function test_halaman_galat_punya_favicon_sesuai_merek(): void
    {
        foreach (['/tidak-ada' => 'ws-artis', '/innercircle/tidak-ada' => 'ws-inner-circle'] as $alamat => $merek) {
            $this->get($alamat)->assertNotFound()->assertSee("/aset/favicon/$merek/favicon-32x32.png", false);
        }
    }

    public function test_halaman_statis_server_sama_dengan_tampilan_laravel(): void
    {
        // Yang dibandingkan isinya, bukan tata letaknya: editor boleh merapikan spasi dan baris (format on save).
        $rapikan = fn(string $html) => preg_replace('/\s+/', '', $html);

        foreach ([400, 401, 403, 404, 500] as $kode) {
            $this->assertSame($rapikan(view("errors.$kode")->render()), $rapikan(file_get_contents(public_path("$kode.shtml"))), "$kode.shtml");
        }
    }
}