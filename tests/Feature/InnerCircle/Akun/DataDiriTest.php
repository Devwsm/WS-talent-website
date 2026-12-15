<?php

namespace Tests\Feature\InnerCircle\Akun;

use App\Models\ic_poin;
use App\Models\member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Data diri tambahan di Profil: domisili, nomor WhatsApp, pekerjaan atau kuliah. Sukarela; tiap data yang terisi
 * pertama kali memberi poin (sekali per data, hanya untuk email terverifikasi).
 */
class DataDiriTest extends TestCase
{
    use RefreshDatabase;

    private function anggota(bool $terverifikasi = true): member
    {
        $m = member::create(['nama' => 'Budi Santoso', 'email' => 'a@contoh.test', 'password' => 'rahasia123']);
        $m->kode_member = sprintf('IC-%05d', $m->id_member);
        $m->email_verified_at = $terverifikasi ? now() : null;
        $m->save();

        return $m;
    }

    private function lengkap(array $ganti = []): array
    {
        return $ganti + [
            'domisili' => 'Bandung',
            'no_wa' => '0812-3456-7890',
            'pekerjaan_jenis' => 'kuliah',
            'pekerjaan_detail' => 'Universitas Padjadjaran, Teknik Informatika',
        ];
    }

    private function kirim(member $m, array $data)
    {
        return $this->actingAs($m, 'member')->patch(route('ic.profil.data'), $data);
    }

    public function test_profil_menampilkan_panel_dan_form_dengan_kata_yang_jelas(): void
    {
        $html = $this->actingAs($this->anggota(), 'member')->get(route('ic.profil'))->assertOk()
            ->assertSee('Data dirimu')
            ->assertSee('+50 poin')
            ->assertSee('Isi data diri')
            ->assertSee('id="modal-data-diri"', false)
            ->assertSee(route('ic.profil.data'), false)
            // Label menyebut isi yang diminta, bukan sekadar nama kolom.
            ->assertSee('Domisili: kota atau kabupaten tempat tinggalmu sekarang')
            ->assertSee('Nomor WhatsApp aktif')
            ->assertSee('Kegiatan utamamu saat ini')
            ->assertSee('Bekerja sambil kuliah')
            ->assertSee('Contoh: Bandung', false)
            ->assertSee('Contoh: 081234567890', false)
            ->getContent();

        $this->assertSame(3, substr_count($html, 'ic-data-diri__baris"'));
        $this->assertStringContainsString('Belum diisi', $html);
    }

    public function test_semua_data_terisi_memberi_poin_per_data_dan_nomor_disimpan_dalam_format_62(): void
    {
        $m = $this->anggota();

        $this->kirim($m, $this->lengkap())
            ->assertRedirect(route('ic.profil') . '#data-diri')
            ->assertSessionHas('ic_toast', fn($t) => str_contains($t, '+150 poin'));

        $m = $m->fresh();
        $this->assertSame('Bandung', $m->domisili);
        $this->assertSame('6281234567890', $m->no_wa);
        $this->assertSame('kuliah', $m->pekerjaan_jenis);
        $this->assertSame('Universitas Padjadjaran, Teknik Informatika', $m->pekerjaan_detail);
        $this->assertSame(150, $m->poin_total);
        $this->assertEqualsCanonicalizing(['domisili', 'no_wa', 'pekerjaan'], $m->profil_poin_dapat);

        $baris = ic_poin::query()->where('member_id', $m->id_member)->where('sumber', 'profil')->get();
        $this->assertCount(3, $baris);
        $this->assertSame([50], $baris->pluck('jumlah')->unique()->values()->all());
        $this->assertEqualsCanonicalizing(
            ['Melengkapi data: Domisili', 'Melengkapi data: Nomor WhatsApp', 'Melengkapi data: Pekerjaan atau kuliah'],
            $baris->pluck('judul')->all(),
        );

        // Profil menampilkan isinya dan menandai poinnya sudah didapat; riwayat memberi lencana "Data profil".
        $this->actingAs($m, 'member')->get(route('ic.profil'))->assertOk()
            ->assertSee('Bandung')->assertSee('+6281234567890')->assertSee('Kuliah: Universitas Padjadjaran')
            ->assertSee('poin didapat')->assertSee('Ubah data diri')->assertSee('Data profil')
            ->assertSee('value="081234567890"', false);
    }

    public function test_isi_sebagian_hanya_memberi_poin_untuk_data_yang_terisi(): void
    {
        $m = $this->anggota();

        $this->kirim($m, ['domisili' => '  Kota   Bandung  '])->assertSessionHasNoErrors();

        $m = $m->fresh();
        $this->assertSame('Kota Bandung', $m->domisili);
        $this->assertNull($m->no_wa);
        $this->assertSame(50, $m->poin_total);
        $this->assertSame(['domisili'], $m->profil_poin_dapat);

        // Menyusul mengisi data lain: hanya data baru yang memberi poin.
        $this->kirim($m, ['domisili' => 'Kota Bandung', 'no_wa' => '081234567890'])->assertSessionHasNoErrors();
        $this->assertSame(100, $m->fresh()->poin_total);
    }

    public function test_poin_hanya_sekali_per_data_walau_dikosongkan_lalu_diisi_lagi(): void
    {
        $m = $this->anggota();
        $this->kirim($m, $this->lengkap());
        $this->assertSame(150, $m->fresh()->poin_total);

        // Mengubah isi tidak memberi poin lagi.
        $this->kirim($m, $this->lengkap(['domisili' => 'Jakarta']));
        $this->assertSame(150, $m->fresh()->poin_total);

        // Mengosongkan semua: data terhapus, poin yang sudah didapat tetap.
        $this->kirim($m, [])->assertSessionHasNoErrors();
        $kosong = $m->fresh();
        $this->assertNull($kosong->domisili);
        $this->assertNull($kosong->no_wa);
        $this->assertNull($kosong->pekerjaan_jenis);
        $this->assertNull($kosong->pekerjaan_detail);
        $this->assertSame(150, $kosong->poin_total);

        // Mengisi lagi: tidak ada poin tambahan dan tidak ada baris buku besar baru.
        $this->kirim($m, $this->lengkap());
        $this->assertSame(150, $m->fresh()->poin_total);
        $this->assertSame(3, ic_poin::query()->where('sumber', 'profil')->count());
    }

    /** Satu kasus per tes: rute ini dibatasi 5 permintaan per menit, jadi kasus tidak boleh ditumpuk di satu tes. */
    public static function tulisanNomorWa(): array
    {
        return [
            'lokal' => ['081234567890'],
            'spasi' => ['0812 3456 7890'],
            'plus 62' => ['+62 812-3456-7890'],
            '62' => ['6281234567890'],
            'tanpa nol' => ['81234567890'],
            'kurung dan titik' => ['(0812) 3456.7890'],
        ];
    }

    #[DataProvider('tulisanNomorWa')]
    public function test_nomor_whatsapp_dirapikan_dari_berbagai_cara_menulis(string $tulisan): void
    {
        $m = $this->anggota();

        $this->kirim($m, ['no_wa' => $tulisan])->assertSessionHasNoErrors();

        $this->assertSame('6281234567890', $m->fresh()->no_wa);
    }

    public static function isianTidakValid(): array
    {
        return [
            'nomor terlalu pendek' => [['no_wa' => '12345'], 'no_wa'],
            'nomor bukan HP (awalan 07)' => [['no_wa' => '0712345678901'], 'no_wa'],
            'nomor berisi huruf' => [['no_wa' => '08123abc7890'], 'no_wa'],
            'nomor 0812345' => [['no_wa' => '0812345'], 'no_wa'],
            'domisili berisi tag' => [['domisili' => '<script>alert(1)</script>'], 'domisili'],
            'domisili 81 karakter' => [['domisili' => str_repeat('a', 81)], 'domisili'],
            'kegiatan tidak dikenal' => [['pekerjaan_jenis' => 'astronot', 'pekerjaan_detail' => 'Bulan'], 'pekerjaan_jenis'],
            'detail 121 karakter' => [['pekerjaan_jenis' => 'bekerja', 'pekerjaan_detail' => str_repeat('a', 121)], 'pekerjaan_detail'],
        ];
    }

    #[DataProvider('isianTidakValid')]
    public function test_data_yang_tidak_valid_ditolak_dan_tidak_disimpan(array $data, string $kolomGalat): void
    {
        $m = $this->anggota();

        $this->kirim($m, $data)->assertSessionHasErrors($kolomGalat);

        $m = $m->fresh();
        $this->assertNull($m->no_wa);
        $this->assertNull($m->domisili);
        $this->assertNull($m->pekerjaan_jenis);
        $this->assertSame(0, $m->poin_total);
    }

    public function test_kegiatan_dan_detailnya_harus_diisi_berpasangan(): void
    {
        $m = $this->anggota();

        $this->kirim($m, ['pekerjaan_jenis' => 'bekerja'])
            ->assertSessionHasErrors(['pekerjaan_detail' => 'Tulis detailnya: pekerjaan atau kampus dan jurusanmu.']);
        $this->kirim($m, ['pekerjaan_detail' => 'Desainer grafis'])
            ->assertSessionHasErrors(['pekerjaan_jenis' => 'Pilih dulu kegiatan utamamu: bekerja, kuliah, atau lainnya.']);

        $this->assertSame(0, $m->fresh()->poin_total);

        $this->kirim($m, ['pekerjaan_jenis' => 'bekerja', 'pekerjaan_detail' => 'Desainer grafis'])->assertSessionHasNoErrors();
        $this->assertSame(50, $m->fresh()->poin_total);
    }

    public function test_galat_validasi_membuka_lagi_popup_dan_mempertahankan_isian(): void
    {
        $m = $this->anggota();

        $this->actingAs($m, 'member')->from(route('ic.profil'))
            ->patch(route('ic.profil.data'), ['domisili' => 'Bandung', 'no_wa' => '0812'])
            ->assertRedirect(route('ic.profil'));

        $this->actingAs($m, 'member')->get(route('ic.profil'))->assertOk()
            ->assertSee('Nomor WhatsApp tidak valid. Tulis nomor HP Indonesia yang aktif di WhatsApp, contoh: 081234567890.')
            ->assertSee('id="modal-data-diri"', false)
            ->assertSee('data-ic-buka-awal', false)
            ->assertSee('value="Bandung"', false)
            ->assertSee('value="0812"', false);
    }

    public function test_email_belum_terverifikasi_boleh_menyimpan_tapi_poin_menunggu_verifikasi(): void
    {
        $m = $this->anggota(false);

        $this->kirim($m, $this->lengkap())
            ->assertSessionHas('ic_toast', fn($t) => str_contains($t, 'Verifikasi emailmu dulu'));

        $m = $m->fresh();
        $this->assertSame('Bandung', $m->domisili);
        $this->assertSame(0, $m->poin_total);
        $this->assertNull($m->profil_poin_dapat);

        // Sesudah verifikasi, menyimpan lagi memberi poinnya.
        $m->forceFill(['email_verified_at' => now()])->save();
        $this->kirim($m, $this->lengkap())->assertSessionHas('ic_toast', fn($t) => str_contains($t, '+150 poin'));
        $this->assertSame(150, $m->fresh()->poin_total);
    }

    public function test_butuh_login(): void
    {
        $this->patch(route('ic.profil.data'), $this->lengkap())->assertRedirect(route('ic.masuk'));
    }

    public function test_cms_menampilkan_data_diri_di_detail_anggota_dan_ekspor_csv(): void
    {
        $m = $this->anggota();
        $this->kirim($m, $this->lengkap());

        $admin = $this->withSession(['login' => true, 'user' => 'admin']);
        $admin->get(route('ic.admin.anggota.detail', $m->id_member))->assertOk()
            ->assertSee('Bandung')
            ->assertSee('https://wa.me/6281234567890', false)
            ->assertSee('+6281234567890')
            ->assertSee('Kuliah: Universitas Padjadjaran, Teknik Informatika')
            ->assertSee('Melengkapi data profil');

        $csv = $this->withSession(['login' => true, 'user' => 'admin'])->get(route('ic.admin.anggota.ekspor'))->streamedContent();
        $this->assertStringContainsString('Bandung;6281234567890;"Kuliah: Universitas Padjadjaran, Teknik Informatika"', str_replace("\r\n", "\n", $csv));
    }

    public function test_domisili_dipilih_dari_daftar_kota_dan_disimpan_sebagai_nama_daftar(): void
    {
        $m = $this->anggota();

        $this->kirim($m, ['domisili_pilih' => 'Kota Bandung', 'domisili_lain' => ''])->assertSessionHasNoErrors();

        $this->assertSame('Kota Bandung', $m->fresh()->domisili);
        $this->assertSame(50, $m->fresh()->poin_total);
    }

    public function test_domisili_tulis_sendiri_bila_kota_tidak_ada_di_daftar(): void
    {
        $m = $this->anggota();

        $this->kirim($m, ['domisili_pilih' => '__lainnya', 'domisili_lain' => '  Pulau   Kecil '])->assertSessionHasNoErrors();

        $this->assertSame('Pulau Kecil', $m->fresh()->domisili);

        // Tulisan sendiri tampil lagi sebagai "tidak ada di daftar" dengan isinya di kolom tulis sendiri.
        $html = $this->actingAs($m->fresh(), 'member')->get(route('ic.profil'))->assertOk()->getContent();
        $this->assertStringContainsString('value="Pulau Kecil"', $html);
        $this->assertMatchesRegularExpression('/<option value="__lainnya"\s+selected>/', $html);
    }

    public function test_pilihan_kota_tersimpan_tampil_terpilih_di_form(): void
    {
        $m = $this->anggota();
        $this->kirim($m, ['domisili_pilih' => 'Kota Bandung']);

        $html = $this->actingAs($m->fresh(), 'member')->get(route('ic.profil'))->assertOk()
            ->assertSee('data-ic-kota', false)
            ->assertSee('Kota saya tidak ada di daftar')
            ->getContent();

        $this->assertMatchesRegularExpression('/<option value="Kota Bandung"\s+selected>/', $html);
        $this->assertStringContainsString('data-ic-tersimpan="Kota Bandung"', $html);
        $this->assertStringContainsString('data-ic-telepon', $html);
    }

    public function test_tulis_sendiri_wajib_diisi_dan_pilihan_di_luar_daftar_ditolak(): void
    {
        $m = $this->anggota();

        $this->kirim($m, ['domisili_pilih' => '__lainnya', 'domisili_lain' => ''])
            ->assertSessionHasErrors(['domisili_lain' => 'Tulis nama kota atau kabupaten tempat tinggalmu.']);
        $this->kirim($m, ['domisili_pilih' => 'Kota Khayalan'])->assertSessionHasErrors('domisili_pilih');
        $this->kirim($m, ['domisili_pilih' => '__lainnya', 'domisili_lain' => '<b>x</b>'])->assertSessionHasErrors('domisili_lain');

        $this->assertNull($m->fresh()->domisili);
    }

    public function test_mengosongkan_pilihan_kota_menghapus_domisili(): void
    {
        $m = $this->anggota();
        $this->kirim($m, ['domisili_pilih' => 'Kota Bandung']);

        $this->kirim($m, ['domisili_pilih' => '', 'domisili_lain' => ''])->assertSessionHasNoErrors();

        $this->assertNull($m->fresh()->domisili);
    }

    public function test_daftar_kota_lengkap_dan_tanpa_duplikat(): void
    {
        $daftar = config('kota_indonesia');

        $this->assertCount(514, $daftar);
        $this->assertSame($daftar, array_values(array_unique($daftar)));
        $this->assertContains('Kota Bandung', $daftar);
        $this->assertContains('Kabupaten Bandung Barat', $daftar);
        $this->assertContains('Kota Jakarta Selatan', $daftar);
    }

    public function test_galat_domisili_tulis_sendiri_menampilkan_isian_tadi_dan_membuka_popup(): void
    {
        $m = $this->anggota();

        $this->actingAs($m, 'member')->from(route('ic.profil'))
            ->patch(route('ic.profil.data'), ['domisili_pilih' => '__lainnya', 'domisili_lain' => '<b>x</b>'])
            ->assertRedirect(route('ic.profil'));

        $html = $this->actingAs($m, 'member')->get(route('ic.profil'))->assertOk()
            ->assertSee('data-ic-buka-awal', false)
            ->assertSee('Domisili hanya boleh berisi huruf')
            ->getContent();
        $this->assertMatchesRegularExpression('/<option value="__lainnya"\s+selected>/', $html);
    }

    public function test_kartu_member_menampilkan_data_diri_yang_menaut_ke_bagiannya(): void
    {
        $m = $this->anggota();

        $html = $this->actingAs($m, 'member')->get(route('ic.profil'))->assertOk()->getContent();
        $this->assertSame(3, substr_count($html, 'href="#data-diri"'));
        $this->assertSame(3, substr_count($html, 'ic-kartu-data__tautan is-kosong'));

        $this->kirim($m, ['domisili' => 'Kota Bekasi']);

        $html = $this->actingAs($m->fresh(), 'member')->get(route('ic.profil'))->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'ic-kartu-data__tautan is-kosong'));
        $this->assertMatchesRegularExpression('/<small>Domisili<\/small>\s*<b>Kota Bekasi<\/b>/', $html);
    }

    public function test_kartu_member_menampilkan_angka_keanggotaan(): void
    {
        $html = $this->actingAs($this->anggota(), 'member')->get(route('ic.profil'))->assertOk()->getContent();

        foreach (['Acara dihadiri', 'GL didapat', 'Kenangan dibagikan'] as $label) {
            $this->assertMatchesRegularExpression('/<dt>' . $label . '<\/dt>\s*<dd>0<\/dd>/', $html);
        }
    }

    public function test_kartu_yang_dibagikan_tidak_memuat_email_dan_nomor_whatsapp(): void
    {
        $m = $this->anggota();
        $this->kirim($m, ['no_wa' => '081234567890', 'domisili' => 'Kota Bekasi']);
        $m = $m->fresh();

        $html = $this->actingAs($m, 'member')->get(route('ic.profil'))->assertOk()->getContent();
        preg_match('/data-kb-bagikan="([^"]+)"/', $html, $cocok);
        $isi = json_decode(html_entity_decode($cocok[1], ENT_QUOTES), true);

        $this->assertSame($m->kode_member, $isi['kode']);
        $this->assertSame('Kota Bekasi', $isi['kota']);
        $this->assertStringNotContainsString($m->email, json_encode($isi));
        $this->assertStringNotContainsString($m->no_wa, json_encode($isi));
    }
}