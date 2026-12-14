<?php

namespace Tests\Feature\InnerCircle\Anggota;

use App\Models\ic_event;
use App\Models\ic_gl_antrean;
use App\Models\member;
use App\Services\InnerCircle\AcaraService;
use App\Services\InnerCircle\UndianService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Kartu gambar bagikan acara (popup di halaman detail acara, digambar di browser oleh acara-bagikan.js) dan lencana
 * "Sudah lewat" di daftar acara. Gambarnya sendiri dibuat di browser; di sini yang dicek adalah data yang dikirim
 * server ke tombolnya: jenis GL (undian/rebutan), keadaan anggota (belum antri, sudah antri, menang, belum terpilih),
 * dan bahwa username/sandi acara tidak ikut tertanam.
 */
class BagikanAcaraTest extends TestCase
{
    use RefreshDatabase;

    private int $nomor = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(now()->setTime(12, 0)); // siang hari H: antrean GL terbuka, check-in belum dibuka
        Mail::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function anggota(): member
    {
        $this->nomor++;
        $m = member::create(['nama' => 'Pamer ' . $this->nomor, 'email' => "pamer{$this->nomor}@contoh.test", 'password' => 'rahasia123']);
        $m->kode_member = sprintf('IC-%05d', $m->id_member);
        $m->email_verified_at = now();
        $m->save();

        return $m;
    }

    private function acara(array $o = []): ic_event
    {
        $e = app(AcaraService::class)->buat(['tanggal' => now()->toDateString(), 'tipe' => 'club', 'venue' => 'Superhouse Satrio', 'kota' => 'Jakarta']);
        $e->forceFill($o + [
            'kuota_gl' => 1,
            'username_acara' => 'wsgl-rahasia',
            'sandi_acara' => 'sandi-rahasia-9',
        ])->save();

        return $e->fresh();
    }

    private function sebagai(member $m): static
    {
        return $this->actingAs($m, 'member');
    }

    private function sesudahUndian(): void
    {
        Carbon::setTestNow(now()->setTime(21, 5)); // undian 18.00 sudah lewat dan hasil sudah dibuka (21.00)
        app(UndianService::class)->jalankanJatuhTempo();
    }

    // ---------- kartu bagikan di detail acara ----------

    public function test_detail_punya_tombol_dan_popup_kartu_pamer_dengan_data_acara(): void
    {
        $e = $this->acara();
        $m = $this->anggota();

        $this->sebagai($m)->get(route('ic.acara.detail', $e->kode))
            ->assertOk()
            ->assertSee('data-ab-bagikan', false)
            ->assertSee('id="modal-bagikan-acara"', false)
            ->assertSee('data-ab-venue="Superhouse Satrio"', false)
            ->assertSee('data-ab-kota="Jakarta"', false)
            ->assertSee('data-ab-nama="' . $m->nama . '"', false)
            // Tautan di kartu langsung ke acaranya, bukan ke halaman ajakan umum.
            ->assertSee('data-ab-tautan="' . route('ic.acara.detail', $e->kode) . '"', false)
            // Tombol bagikan tautan yang lama sudah diganti; hanya ada satu tombol bagikan (kartu gambar).
            ->assertDontSee('data-ic-bagikan', false)
            // Data akses acara tidak boleh ikut tertanam di kartu.
            ->assertDontSee('wsgl-rahasia')
            ->assertDontSee('sandi-rahasia-9');
    }

    public function test_acara_gl_undian_yang_belum_diantri_ditandai_undian_dan_belum(): void
    {
        $e = $this->acara();

        $this->sebagai($this->anggota())->get(route('ic.acara.detail', $e->kode))
            ->assertOk()
            ->assertSee('data-ab-gl="1"', false)
            ->assertSee('data-ab-mode="undian"', false)
            ->assertSee('data-ab-status="belum"', false);
    }

    public function test_acara_gl_rebutan_ditandai_rebutan(): void
    {
        $e = $this->acara(['mode_gl' => 'rebutan']);

        $this->sebagai($this->anggota())->get(route('ic.acara.detail', $e->kode))
            ->assertOk()
            ->assertSee('data-ab-gl="1"', false)
            ->assertSee('data-ab-mode="rebutan"', false)
            ->assertSee('data-ab-status="belum"', false);
    }

    public function test_acara_tanpa_gl_ditandai_tanpa_gl(): void
    {
        $e = $this->acara(['kuota_gl' => null]);

        $this->sebagai($this->anggota())->get(route('ic.acara.detail', $e->kode))
            ->assertOk()
            ->assertSee('data-ab-gl="0"', false)
            ->assertSee('data-ab-status="tanpa_gl"', false);
    }

    public function test_anggota_yang_sudah_antri_ditandai_antri(): void
    {
        $e = $this->acara();
        $m = $this->anggota();
        $this->sebagai($m)->post(route('ic.acara.gl.antri', $e->kode));

        $this->sebagai($m)->get(route('ic.acara.detail', $e->kode))
            ->assertOk()
            ->assertSee('data-ab-status="antri"', false);
    }

    public function test_antrean_yang_sudah_tutup_dan_belum_diantri_ditandai_tutup(): void
    {
        $e = $this->acara();
        Carbon::setTestNow(now()->setTime(19, 0)); // antrean undian sudah ditutup

        $this->sebagai($this->anggota())->get(route('ic.acara.detail', $e->kode))
            ->assertOk()
            ->assertSee('data-ab-status="tutup"', false);
    }

    public function test_pemenang_dan_yang_belum_terpilih_punya_status_masing_masing(): void
    {
        $e = $this->acara(['kuota_gl' => 1]);
        $a = $this->anggota();
        $b = $this->anggota();
        $this->sebagai($a)->post(route('ic.acara.gl.antri', $e->kode));
        $this->sebagai($b)->post(route('ic.acara.gl.antri', $e->kode));
        $this->sesudahUndian();

        $pemenang = ic_gl_antrean::query()->where('status', 'menang')->first()->anggota;
        $kalah = $pemenang->is($a) ? $b : $a;

        $this->sebagai($pemenang)->get(route('ic.acara.detail', $e->kode))
            ->assertOk()
            ->assertSee('data-ab-status="menang"', false);
        $this->sebagai($kalah)->get(route('ic.acara.detail', $e->kode))
            ->assertOk()
            ->assertSee('data-ab-status="kalah"', false);
    }

    public function test_tamu_yang_membuka_tautan_kartu_diarahkan_masuk_lalu_dikembalikan_ke_acara(): void
    {
        $e = $this->acara();
        $tujuan = route('ic.acara.detail', $e->kode);

        $this->get($tujuan)->assertRedirect(route('ic.masuk'));
        $this->assertSame($tujuan, session('url.intended'));
    }

    // ---------- lencana acara yang sudah lewat ----------

    public function test_daftar_acara_memberi_lencana_sudah_lewat_hanya_pada_acara_lewat_yang_dipaksa_tampil(): void
    {
        Carbon::setTestNow('2026-12-15 12:00:00');
        // Acara yang sudah lewat tersembunyi otomatis; lencana hanya muncul bila admin sengaja menampilkannya lagi.
        $this->acara(['tanggal' => '2026-12-10', 'venue' => 'Klub Kemarin', 'tampil_anggota' => true]);
        $this->acara(['tanggal' => '2026-12-20', 'venue' => 'Klub Besok']);

        $html = $this->sebagai($this->anggota())->get(route('ic.checkin'))
            ->assertOk()
            ->assertSee('Klub Kemarin')
            ->assertSee('Klub Besok')
            ->assertSee('Sudah lewat')
            ->getContent();

        $this->assertSame(1, substr_count($html, 'ic-tanda--lewat'));
        $this->assertSame(1, substr_count($html, 'is-lewat'));
        // Penanda GL hanya untuk acara yang masih jalan; acara yang sudah lewat tidak lagi menawarkan GL.
        $this->assertSame(1, substr_count($html, 'ic-tanda--gl'));
    }
}