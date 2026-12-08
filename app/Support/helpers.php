<?php

use App\Services\InnerCircle\IcKonten;
use App\Services\InnerCircle\IcPilihan;
use App\Services\InnerCircle\IcTampilan;
use Illuminate\Support\Collection;

/*
 * Fungsi bantu untuk view. Dimuat oleh AppServiceProvider (bukan lewat composer.json), jadi tidak perlu
 * `composer dump-autoload` setiap ada perubahan.
 */

if (! function_exists('ic_teks')) {
    /** Teks konten Inner Circle (dari CMS, atau teks bawaan). Tampilkan selalu dengan {{ }} supaya di-escape. */
    function ic_teks(string $kunci, array $isi = []): string
    {
        return app(IcKonten::class)->teks($kunci, $isi);
    }
}

if (! function_exists('ic_daftar')) {
    /** Daftar item aktif satu grup konten, urut. */
    function ic_daftar(string $grup): Collection
    {
        return app(IcKonten::class)->daftar($grup);
    }
}

if (! function_exists('ic_html')) {
    /**
     * Teks konten Inner Circle sebagai HTML aman (baris baru jadi <br>, {tautan} jadi tautan resmi). Hasilnya sudah
     * di-escape, jadi tetap ditulis {{ ic_html('kunci') }} (tidak perlu {!! !!}).
     */
    function ic_html(string $kunci, array $isi = []): Illuminate\Support\HtmlString
    {
        return app(IcKonten::class)->html($kunci, $isi);
    }
}

if (! function_exists('ic_html_daftar')) {
    /** Isi satu butir daftar (mis. jawaban FAQ) sebagai HTML aman; tulis {{ ic_html_daftar('faq', $butir->isi) }}. */
    function ic_html_daftar(string $grup, ?string $teks): Illuminate\Support\HtmlString
    {
        return app(IcKonten::class)->htmlDaftar($grup, $teks);
    }
}

if (! function_exists('ic_tipe_event')) {
    /** Tipe acara (kunci => label, ikon, warna) dari CMS atau config. */
    function ic_tipe_event(): array
    {
        return app(IcPilihan::class)->tipeEvent();
    }
}

if (! function_exists('ic_mode_gl_label')) {
    /** Nama sistem GL untuk tampilan: 'undian' => 'Undian', 'rebutan' => 'Rebutan' ($lengkap: dengan keterangan). Lihat config inner_circle.gl.mode. */
    function ic_mode_gl_label(?string $mode, bool $lengkap = false): string
    {
        $mode = $mode === 'rebutan' ? 'rebutan' : 'undian';

        return (string) config('inner_circle.gl.mode.' . $mode . ($lengkap ? '.lengkap' : '.label'));
    }
}

if (! function_exists('ic_gl_kata')) {
    /**
     * Istilah CMS untuk dua sistem GL gratis supaya staf tidak tertukar: `undian` (diundi acak) dan `rebutan`
     * (first come, first served). Satu sumber untuk semua halaman CMS, pesan, dan catatan Log. Mode yang tidak
     * dikenal dianggap undian. Jam jadwal dibaca dari config inner_circle.gl.
     *
     * @return array<string, mixed>
     */
    function ic_gl_kata(?string $mode): array
    {
        $jam = fn(string $kunci) => str_replace(':', '.', (string) config('inner_circle.gl.' . $kunci));

        if ($mode === 'rebutan') {
            return [
                'mode' => 'rebutan',
                'nama' => 'Rebutan',
                'judul' => 'Rebutan GL',
                'warna' => '#6d28d9',
                'ikon' => 'bi-lightning-charge-fill',
                'ikon_panel' => 'bi-lightning-charge',
                'ringkas' => 'Siapa cepat dia dapat. Antrean dibuka ' . $jam('rebutan_buka') . ' sampai ' . $jam('rebutan_tutup') . ' WIB hari H. Tidak ada acak: anggota yang memegang slot saat dikunci langsung jadi pemenang.',
                'status' => [
                    'belum' => 'Belum dikunci',
                    'ditunda' => 'Penguncian ditunda admin',
                    'tertunda' => 'Tertunda (data GL belum lengkap)',
                    'selesai' => 'Terkunci',
                ],
                'status_panjang' => [
                    'belum' => 'Belum dikunci',
                    'ditunda' => 'Penguncian ditunda admin',
                    'tertunda' => 'Tertunda (data GL belum lengkap)',
                    'selesai' => 'Terkunci (hasil final)',
                ],
                'label_status' => 'Status rebutan',
                'label_jadwal' => 'Waktu rebutan dikunci',
                'label_selesai' => 'Dikunci pada',
                'tombol_panel' => 'Buka panel rebutan',
                'kembali' => 'Panel rebutan GL',
                'panel' => 'Penguncian rebutan',
                'peserta' => 'Slot diambil',
                'antri' => 'Pegang slot',
                'menang' => 'Dapat GL',
                'pemenang' => 'Dapat GL',
                'kalah' => 'Tidak kebagian',
                'unit' => 'slot',
                'daftar_judul' => 'Slot dan yang dapat GL',
                'chip_semua' => 'Semua pemegang slot',
                'ekspor_pemenang' => 'Unduh yang dapat GL (CSV)',
                'ekspor_semua' => 'Unduh semua pemegang slot (CSV)',
                'terkunci' => 'Hasil rebutan sudah terkunci dan tidak bisa dikunci ulang.',
                'tertunda_info' => 'Rebutan belum terkunci karena data GL belum lengkap saat waktunya tiba; antrean sudah ditutup.',
                'lalu_proses' => 'lalu kunci sekarang dengan alasan.',
                'belum_lengkap_info' => 'Penguncian otomatis tidak akan jalan sebelum ini diisi di',
                'kosong_pemenang' => 'Belum ada yang dapat GL. Daftarnya muncul setelah rebutan dikunci.',
                'kosong_antrean' => 'Belum ada yang mengambil slot GL acara ini.',
                'kosong_wa' => '(belum ada yang dapat GL)',
                'aksi_proses' => 'Kunci sekarang',
                'aksi_tunda' => 'Tunda penguncian',
                'aksi_lanjut' => 'Lanjutkan sesuai jadwal',
                'tunda_judul' => 'Tunda penguncian rebutan?',
                'tunda_pesan' => 'Penguncian otomatis tidak akan jalan sampai kamu melanjutkannya lagi.',
                'lanjut_judul' => 'Lanjutkan penguncian sesuai jadwal?',
                'lanjut_pesan' => 'Rebutan akan terkunci otomatis pada waktu yang sudah diatur.',
                'proses_judul' => 'Kunci rebutan sekarang?',
                'proses_pesan' => 'Hasil langsung terkunci dan tidak bisa diulang. Semua anggota yang memegang slot jadi pemenang. Email kartu GL dikirim ke para pemenang setelah hasil dibuka (hari H pukul ' . $jam('hasil_dibuka') . ' WIB), atau langsung bila jamnya sudah lewat.',
                'proses_info' => 'Mengunci di luar jadwal biasa atau menyusul penguncian yang tertunda. Slot yang sedang dipegang anggota langsung jadi pemenang; email kartu GL dikirim setelah hasil dibuka (' . $jam('hasil_dibuka') . ' WIB hari H). Alasan wajib diisi dan tercatat di Log.',
                'proses_loading' => 'Mengunci...',
                'alasan' => 'penguncian rebutan',
                'sudah_selesai' => 'Rebutan acara ini sudah terkunci dan hasilnya tidak bisa diubah.',
                'tidak_ditunda' => 'Penguncian rebutan acara ini tidak sedang ditunda.',
                'log_tunda' => 'Tunda penguncian rebutan GL',
                'log_lanjut' => 'Lanjutkan penguncian rebutan GL',
                'flash_tunda' => 'Penguncian rebutan ditunda. Antrean tetap terbuka dan penguncian otomatis tidak jalan sampai dilanjutkan.',
                'flash_lanjut' => 'Penguncian rebutan dilanjutkan sesuai jadwal. Bila waktunya sudah lewat, rebutan terkunci dalam semenit.',
                'badge_selesai' => 'Rebutan terkunci',
                'badge_tertunda' => 'Rebutan tertunda',
                'badge_siap' => 'Rebutan siap',
                'urutan_csv' => 'Urutan slot',
            ];
        }

        return [
            'mode' => 'undian',
            'nama' => 'Undian',
            'judul' => 'Undian GL',
            'warna' => '#17629a',
            'ikon' => 'bi-ticket-perforated-fill',
            'ikon_panel' => 'bi-shuffle',
            'ringkas' => 'Pemenang diundi acak. Anggota bisa antri kapan saja sampai ' . $jam('undian_tutup_antri') . ' WIB hari H, lalu diundi pukul ' . $jam('undian_jam') . ' WIB. Urutan daftar tidak berpengaruh.',
            'status' => [
                'belum' => 'Belum diundi',
                'ditunda' => 'Ditunda admin',
                'tertunda' => 'Tertunda (data GL belum lengkap)',
                'selesai' => 'Selesai',
            ],
            'status_panjang' => [
                'belum' => 'Belum diundi',
                'ditunda' => 'Ditunda admin',
                'tertunda' => 'Tertunda (data GL belum lengkap)',
                'selesai' => 'Selesai (hasil terkunci)',
            ],
            'label_status' => 'Status undian',
            'label_jadwal' => 'Waktu undian terjadwal',
            'label_selesai' => 'Diundi pada',
            'tombol_panel' => 'Buka panel undian',
            'kembali' => 'Panel undian GL',
            'panel' => 'Undian',
            'peserta' => 'Pendaftar',
            'antri' => 'Antre',
            'menang' => 'Menang',
            'pemenang' => 'Pemenang',
            'kalah' => 'Tidak terpilih',
            'unit' => 'antre',
            'daftar_judul' => 'Antrean dan pemenang',
            'chip_semua' => 'Semua pendaftar',
            'ekspor_pemenang' => 'Unduh pemenang (CSV)',
            'ekspor_semua' => 'Unduh semua pendaftar (CSV)',
            'terkunci' => 'Hasil undian sudah terkunci dan tidak bisa diundi ulang.',
            'tertunda_info' => 'Undian belum jalan karena data GL belum lengkap saat waktunya tiba; antrean sudah ditutup.',
            'lalu_proses' => 'lalu undi sekarang dengan alasan.',
            'belum_lengkap_info' => 'Undian otomatis tidak akan jalan sebelum ini diisi di',
            'kosong_pemenang' => 'Belum ada pemenang. Pemenang muncul setelah undian selesai.',
            'kosong_antrean' => 'Belum ada yang mendaftar antrean GL acara ini.',
            'kosong_wa' => '(belum ada pemenang)',
            'aksi_proses' => 'Undi sekarang',
            'aksi_tunda' => 'Tunda undian',
            'aksi_lanjut' => 'Lanjutkan sesuai jadwal',
            'tunda_judul' => 'Tunda undian GL?',
            'tunda_pesan' => 'Undian otomatis tidak akan jalan sampai kamu melanjutkannya lagi.',
            'lanjut_judul' => 'Lanjutkan undian sesuai jadwal?',
            'lanjut_pesan' => 'Undian akan berjalan otomatis pada waktu yang sudah diatur.',
            'proses_judul' => 'Undi sekarang?',
            'proses_pesan' => 'Hasil langsung terkunci dan tidak bisa diulang. Email kartu GL dikirim ke para pemenang setelah hasil dibuka (hari H pukul ' . $jam('hasil_dibuka') . ' WIB), atau langsung bila jamnya sudah lewat.',
            'proses_info' => 'Mengundi di luar jadwal biasa atau menyusul undian yang tertunda. Hasilnya langsung terkunci; email kartu GL dikirim setelah hasil dibuka (' . $jam('hasil_dibuka') . ' WIB hari H). Alasan wajib diisi dan tercatat di Log.',
            'proses_loading' => 'Mengundi...',
            'alasan' => 'undian',
            'sudah_selesai' => 'Undian acara ini sudah selesai dan hasilnya terkunci.',
            'tidak_ditunda' => 'Undian acara ini tidak sedang ditunda.',
            'log_tunda' => 'Tunda undian GL',
            'log_lanjut' => 'Lanjutkan undian GL',
            'flash_tunda' => 'Undian ditunda. Antrean tetap terbuka dan undian otomatis tidak jalan sampai dilanjutkan.',
            'flash_lanjut' => 'Undian dilanjutkan sesuai jadwal. Bila waktunya sudah lewat, undian jalan dalam semenit.',
            'badge_selesai' => 'Undian selesai',
            'badge_tertunda' => 'Undian tertunda',
            'badge_siap' => 'GL siap',
            'urutan_csv' => 'Urutan undi',
        ];
    }
}

if (! function_exists('ic_kategori_kenangan')) {
    /** Kategori kenangan (kunci => label, ikon, sampul, warna). $semua = termasuk yang disembunyikan (untuk kenangan lama). */
    function ic_kategori_kenangan(bool $semua = false): array
    {
        return app(IcPilihan::class)->kategoriKenangan($semua);
    }
}

if (! function_exists('ic_tampilan')) {
    /** Tampilan dan merek Inner Circle (warna, logo kustom) dari CMS atau bawaan. */
    function ic_tampilan(): IcTampilan
    {
        return app(IcTampilan::class);
    }
}

if (! function_exists('ic_email')) {
    /** Subjek atau paragraf pembuka email Inner Circle (dari CMS atau bawaan), mis. ic_email('reset', 'subjek', ['nama' => $n]). */
    function ic_email(string $jenis, string $bagian, array $isi = []): string
    {
        return app(\App\Services\InnerCircle\IcEmailTeks::class)->teks($jenis, $bagian, $isi);
    }
}

if (! function_exists('ic_program')) {
    /** Nama program (bawaan "WS Inner Circle") dari CMS. Tampilkan dengan {{ }} supaya di-escape. */
    function ic_program(): string
    {
        return app(IcKonten::class)->namaProgram();
    }
}

if (! function_exists('ic_angka')) {
    /** Angka dengan pemisah ribuan gaya Indonesia (10000 jadi 10.000). Dipakai untuk poin. */
    function ic_angka(int|float|string|null $angka): string
    {
        return number_format((float) $angka, 0, ',', '.');
    }
}