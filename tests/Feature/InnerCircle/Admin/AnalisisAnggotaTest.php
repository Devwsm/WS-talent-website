<?php

namespace Tests\Feature\InnerCircle\Admin;

use App\Models\ic_aktivitas_online;
use App\Models\ic_event;
use App\Models\member;
use App\Services\InnerCircle\AnalisisAnggota;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalisisAnggotaTest extends TestCase
{
    use RefreshDatabase;

    private array $admin = ['login' => true, 'user' => 'admin-uji'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['inner_circle.aktif' => true]);
    }

    private function anggota(string $email, ?string $domisili = null): member
    {
        $m = member::create(['nama' => 'Uji ' . $email, 'email' => $email, 'password' => 'rahasia123']);
        $m->kode_member = 'IC-' . str_pad((string) $m->getKey(), 5, '0', STR_PAD_LEFT);
        $m->email_verified_at = now();
        $m->domisili = $domisili;
        $m->save();

        return $m;
    }

    public function test_setiap_kota_di_daftar_punya_koordinat_di_indonesia(): void
    {
        $koordinat = config('kota_koordinat');

        $this->assertSame([], array_diff(config('kota_indonesia'), array_keys($koordinat)));
        foreach ($koordinat as [$lat, $lng]) {
            $this->assertTrue($lat > -11.5 && $lat < 6.5 && $lng > 94.5 && $lng < 141.5);
        }
    }

    public function test_domisili_tulis_sendiri_dicocokkan_ke_daftar(): void
    {
        $analisis = app(AnalisisAnggota::class);

        $this->assertSame('Kota Bekasi', $analisis->namaKota(' bekasi '));
        $this->assertSame('Kabupaten Bekasi', $analisis->namaKota('Kab. Bekasi'));
        $this->assertNull($analisis->namaKota('Atlantis'));
    }

    public function test_wilayah_menghitung_kota_titik_tengah_dan_usulan_tanpa_anggota_nonaktif(): void
    {
        $this->anggota('a@t.test', 'Kota Bekasi');
        $this->anggota('b@t.test', 'Kota Bekasi');
        $this->anggota('c@t.test', 'Kota Jakarta Selatan');
        $this->anggota('d@t.test', 'Kota Surabaya');
        $this->anggota('e@t.test', 'Atlantis');
        $blokir = $this->anggota('f@t.test', 'Kota Medan');
        $blokir->diblokir_pada = now();
        $blokir->save();
        ic_event::create(['kode' => 'SBY-1', 'tanggal' => now()->addWeek(), 'kota' => 'Surabaya', 'venue' => 'X', 'tipe' => 'club', 'token' => 'x']);

        $w = app(AnalisisAnggota::class)->wilayah();

        $this->assertSame(4, $w['terpetakan']);
        $this->assertSame('Kota Bekasi', $w['kota'][0]['nama']);
        $this->assertSame(['Atlantis' => 1], $w['takDikenal']);
        $this->assertSame('Kota Bekasi', $w['usulan'][0]['kota']);
        $this->assertSame(3, $w['usulan'][0]['anggota']);
        $this->assertNull($w['usulan'][0]['mendatang']);
        $this->assertSame('Kota Surabaya', $w['usulan'][1]['kota']);
        $this->assertNotNull($w['usulan'][1]['mendatang']);
    }

    public function test_waktu_online_tercatat_sekali_per_menit_dan_hanya_untuk_anggota(): void
    {
        $m = $this->anggota('a@t.test');

        $this->get(route('ic.tentang'))->assertOk();
        $this->assertSame(0, ic_aktivitas_online::query()->count());

        Carbon::setTestNow('2026-12-15 20:10:05');
        $this->actingAs($m, 'member')->get(route('ic.profil'))->assertOk();
        $this->actingAs($m, 'member')->get(route('ic.profil'))->assertOk();
        Carbon::setTestNow('2026-12-15 20:11:30');
        $this->actingAs($m, 'member')->get(route('ic.profil'))->assertOk();

        $baris = ic_aktivitas_online::query()->get();
        $this->assertCount(1, $baris);
        $this->assertSame(20, $baris[0]->jam);
        $this->assertSame(2, $baris[0]->menit);
    }

    public function test_pola_online_dan_pembersihan_data_lama(): void
    {
        $m = $this->anggota('a@t.test');
        ic_aktivitas_online::catat($m->getKey(), Carbon::parse('2026-08-01 10:00'));
        ic_aktivitas_online::catat($m->getKey(), Carbon::parse('2026-12-14 21:00'));
        $sekarang = Carbon::parse('2026-12-15 09:00');

        $pola = app(AnalisisAnggota::class)->polaOnline($sekarang);
        $this->assertSame(2, $pola['hari']);
        $this->assertSame([21], array_keys($pola['ramai']));
        $this->assertSame(1, ic_aktivitas_online::bersihkanLama($sekarang));
        $this->assertSame(1, ic_aktivitas_online::query()->count());
    }

    public function test_halaman_analisis_dan_detail_hanya_untuk_admin(): void
    {
        $m = $this->anggota('a@t.test', 'Kota Bekasi');
        ic_aktivitas_online::catat($m->getKey());

        $this->get(route('ic.admin.anggota.analisis'))->assertRedirect();

        $this->withSession($this->admin)->get(route('ic.admin.anggota.analisis'))->assertOk()
            ->assertSee('Peta sebaran anggota')->assertSee('Kota potensial untuk acara')
            ->assertSee('Jam online anggota')->assertSee('Pendaftaran per minggu')->assertSee('Kota Bekasi');
        $this->withSession($this->admin)->get(route('ic.admin.anggota.detail', $m->getKey()))->assertOk()
            ->assertSee('Terakhir online');
    }

    public function test_menghapus_anggota_ikut_menghapus_waktu_online(): void
    {
        $m = $this->anggota('a@t.test');
        ic_aktivitas_online::catat($m->getKey());

        $m->delete();

        $this->assertSame(0, ic_aktivitas_online::query()->count());
    }

    public function test_kegiatan_utama_digabung_per_jenis_dan_tampil_di_halaman(): void
    {
        foreach ([['a@t.test', 'Desainer'], ['b@t.test', ' desainer '], ['c@t.test', 'Barista']] as [$email, $isi]) {
            $m = $this->anggota($email);
            $m->pekerjaan_jenis = 'bekerja';
            $m->pekerjaan_detail = $isi;
            $m->save();
        }

        $k = app(AnalisisAnggota::class)->kegiatanUtama();

        $this->assertSame(3, $k['terisi']);
        $this->assertSame(['teks' => 'Desainer', 'jumlah' => 2], $k['jenis'][0]['rincian'][0]);
        $this->withSession($this->admin)->get(route('ic.admin.anggota.analisis'))->assertOk()
            ->assertSee('Kegiatan utama')->assertSee('Barista');
    }
}