<?php

return [

    /*
    | Flag fitur WS Inner Circle.
    | Selama false, semua route /innercircle mengembalikan 404 (lihat middleware IcAktif).
    | Nyalakan lewat INNER_CIRCLE_AKTIF=true di .env (lokal/preview dulu, produksi belakangan).
    */
    'aktif' => (bool) env('INNER_CIRCLE_AKTIF', false),

    /*
    | Isi jadwal contoh (database/data/ic_events_contoh.csv) ke database lewat `php artisan db:seed`.
    | Hanya untuk lokal/preview: di produksi biarkan false dan isi jadwal asli lewat CMS atau impor CSV.
    */
    'seed_contoh' => (bool) env('IC_SEED_CONTOH', false),

    /*
    | Login dengan Google (Fase 8). Tombol dan route hanya hidup bila flag ini true DAN GOOGLE_CLIENT_ID serta
    | GOOGLE_CLIENT_SECRET terisi (lihat App\Services\InnerCircle\GoogleOAuth::tersedia()).
    */
    'google' => [
        'aktif' => (bool) env('INNER_CIRCLE_GOOGLE_AKTIF', false),
    ],

    /* Fase terakhir yang sudah tersambung ke database. Tab dashboard dengan `fase` lebih besar masih memakai data contoh. */
    'fase_tersambung' => 6,

    /* Batas percobaan check-in per anggota per menit (lihat RateLimiter `ic-checkin` di AppServiceProvider). */
    'batas_checkin_per_menit' => 8,

    /*
    | Poin (menggantikan stempel; 1 stempel lama = 1.000 poin).
    | - gl: poin kehadiran pemenang GL gratis (dicatat lewat pemindaian QR di pintu). bawaan 1.000.
    | - mandiri: poin kehadiran yang tidak menang GL (beli tiket sendiri). bawaan 2.000.
    |   Keduanya hanya cadangan: nilai dari CMS (Konten > Aturan check-in) yang dipakai bila ada (IcAturan), dan acara
    |   boleh punya poin sendiri (ic_events.poin_gl / poin_mandiri). Poin yang sudah diberikan tidak pernah berubah.
    | - manual_maks: batas sekali tambah manual oleh admin. koreksi_maks: batas sekali kurangi (koreksi).
    */
    'poin' => [
        'gl' => 1000,
        'mandiri' => 2000,
        'manual_maks' => 10000,
        'massal_maks' => 100, // jumlah anggota dalam sekali tambah poin massal
        'koreksi_maks' => 100000,
    ],

    /*
    | Data diri tambahan di Profil (domisili, nomor WhatsApp, pekerjaan atau kuliah), diisi sukarela.
    | - poin_per_data: poin untuk tiap data yang terisi PERTAMA kali (sekali per data; mengosongkan lalu mengisi lagi
    |   tidak memberi poin lagi). Poin hanya masuk untuk anggota yang emailnya sudah terverifikasi.
    | - kegiatan: pilihan "kegiatan utama" beserta label dan contoh isian kolom detailnya (dipakai form dan JavaScript).
    */
    'data_diri' => [
        'poin_per_data' => 50,
        'kegiatan' => [
            'bekerja' => ['label' => 'Bekerja', 'label_detail' => 'Pekerjaanmu', 'contoh' => 'Contoh: Desainer grafis'],
            'kuliah' => ['label' => 'Kuliah', 'label_detail' => 'Kampus dan jurusanmu', 'contoh' => 'Contoh: Universitas Indonesia, Ilmu Komunikasi'],
            'bekerja_kuliah' => ['label' => 'Bekerja sambil kuliah', 'label_detail' => 'Pekerjaan dan kampusmu', 'contoh' => 'Contoh: Admin toko online, kuliah di Universitas Padjadjaran'],
            'lainnya' => ['label' => 'Kegiatan lain', 'label_detail' => 'Kegiatan utamamu', 'contoh' => 'Contoh: Freelancer, wirausaha, atau ibu rumah tangga'],
        ],
    ],

    /*
    | Check-in dengan lokasi. Lokasi WAJIB: acara hanya bisa check-in bila punya titik lokasi (CMS > Acara > Atur acara)
    | dan HP anggota berada di dalam radius titik itu. Acara tanpa titik tidak membuka check-in.
    | - radius_bawaan_m: radius bila petugas tidak mengisi (meter), selalu dijepit antara radius_min_m dan radius_maks_m.
    | - akurasi_maks_m: tolak bila HP melaporkan akurasi GPS lebih buruk dari ini (sinyal terlalu kasar untuk dipercaya).
    | - toleransi_akurasi_m: keringanan untuk GPS kasar di dalam gedung. Jarak dikurangi akurasi HP (paling banyak sebesar
    |   angka ini) sebelum dibandingkan dengan radius.
    | - geser_konfirmasi_m: titik yang sudah tersimpan hanya bisa dipindah lebih jauh dari ini bila petugas menegaskannya.
    */
    'lokasi' => [
        'radius_bawaan_m' => 150,
        'radius_min_m' => 30,
        'radius_maks_m' => 2000,
        'akurasi_maks_m' => 150,
        'toleransi_akurasi_m' => 50,
        'geser_konfirmasi_m' => 1000,
        // Batas isian "akurasi GPS maksimal" di CMS (Konten > Aturan check-in), supaya tidak diisi terlalu longgar/ketat.
        'akurasi_isian_min_m' => 30,
        'akurasi_isian_maks_m' => 500,
    ],

    /*
    | Penanda mencurigakan pada check-in (Fase 5B). Check-in TIDAK ditahan: penanda hanya masuk antrean tinjauan admin
    | (CMS > Acara > Pemeriksaan). Semua angka bisa disesuaikan tanpa mengubah kode.
    | - akurasi_janggal_m: akurasi GPS HP biasa jarang lebih baik dari ini; angka di bawahnya khas aplikasi lokasi palsu.
    | - titik_pas_jarak_m / titik_pas_akurasi_m: berada tepat di titik acara (jarak sekecil ini) dengan akurasi sebaik ini.
    | - perjalanan_*: check-in lain milik anggota yang sama dalam `perjalanan_jam` jam terakhir; ditandai bila jaraknya
    |   minimal `perjalanan_km_min` km dan kecepatan yang dibutuhkan melebihi `perjalanan_kecepatan_kmj`.
    | - gagal_banyak: jumlah percobaan lokasi gagal (di acara yang sama) sebelum akhirnya berhasil; hitungannya disimpan
    |   di cache `gagal_simpan_jam` jam, bukan di database.
    | - cookie_hari: umur cookie perangkat. Isinya token acak; yang tersimpan di database hanya hash HMAC-nya.
    */
    'penanda' => [
        'akurasi_janggal_m' => 3,
        'titik_pas_jarak_m' => 3,
        'titik_pas_akurasi_m' => 10,
        'perjalanan_jam' => 8,
        'perjalanan_km_min' => 20,
        'perjalanan_kecepatan_kmj' => 200,
        'gagal_banyak' => 6,
        'gagal_simpan_jam' => 12,
        'cookie_hari' => 730,
    ],

    /* Pengajuan pemeriksaan kehadiran (Fase 5B): panjang catatan anggota dan batas pengajuan per anggota per menit. */
    'pemeriksaan' => [
        'catatan_maks' => 300,
        'batas_per_menit' => 5,
    ],

    /*
    | GL gratis (aturan baru Inner Circle). Ada DUA sistem, dipilih admin per acara (ic_events.mode_gl):
    | - undian : anggota antri kapan saja sampai `undian_tutup_antri`, lalu diundi acak pukul `undian_jam`.
    | - rebutan: first come, first served. Antrean dibuka `rebutan_buka` dan ditutup `rebutan_tutup`. Selama kuota
    |   belum penuh siapa cepat dia dapat; bila penuh tertulis "antrean penuh", dan kalau ada yang batal slotnya
    |   bisa diambil anggota lain.
    | JADWAL DITANAM DI SISTEM (semua di hari H, WIB), tidak diisi per acara. Kolom ic_events.undian_pada tidak dipakai lagi.
    | - hasil_dibuka: hasil kedua sistem (Kartu GL dengan username dan sandi acara, status menang, email kartu) baru
    |   terlihat anggota pada jam ini supaya akses acara tidak tersebar sebelum waktunya.
    | Undian/penguncian rebutan jalan otomatis lewat `ic:undi-gl` (jadwal tiap menit, butuh cron), dengan pengaman
    | kunjungan anggota dan tombol "Undi sekarang" di CMS (Fase 6B) bila cron belum terpasang.
    | - kuota_maks: batas isian kuota GL per acara di CMS.
    */
    'gl' => [
        'undian_tutup_antri' => '17:30',
        'undian_jam' => '18:00',
        'rebutan_buka' => '16:00',
        'rebutan_tutup' => '18:00',
        'hasil_dibuka' => '21:00',
        // Nama sistem yang tampil ke anggota dan admin (Riwayat aktivitas, detail acara, CMS).
        'mode' => [
            'undian' => ['label' => 'Undian', 'lengkap' => 'Undian acak'],
            'rebutan' => ['label' => 'Rebutan', 'lengkap' => 'Rebutan (first come, first served)'],
        ],
        'kuota_maks' => 500,
        // Kartu GL dikirim bertahap supaya satu undian besar tidak menghabiskan jatah email sehari: sekian email
        // saat undian, sisanya dikirim sekian per menit oleh jadwal ic:kartu-gl-sisa. Yang gagal dicoba lagi
        // sampai kartu_coba_maks kali; hanya pemenang dari undian dalam kartu_jendela_hari hari terakhir.
        'kartu_per_menit' => 30,
        'kartu_coba_maks' => 5,
        'kartu_jendela_hari' => 3,
    ],

    /*
    | Jendela check-in bawaan untuk acara yang tidak punya jendela sendiri: dibuka pada jam `buka` di tanggal show,
    | ditutup pada jam `tutup` setelah `tutup_hari` hari (1 = H+1, karena show klub selesai lewat tengah malam).
    | Bawaan aturan baru: 22.00 sampai H+1 04.00 WIB.
    | Nilai ini hanya cadangan: bila admin mengubahnya di CMS (Konten > Aturan check-in), nilai dari CMS yang dipakai
    | (lihat App\Services\InnerCircle\IcAturan).
    */
    'jendela' => [
        'buka' => '22:00',
        'tutup' => '04:00',
        'tutup_hari' => 1,
    ],

    /* Batas pengajuan hadiah per anggota per menit (RateLimiter `ic-klaim`). Pengaman klik ganda dan skrip. */
    'batas_klaim_per_menit' => 6,

    /*
    | Batas Komunitas (Fase 6), semua per ANGGOTA (RateLimiter di AppServiceProvider).
    | Unggah kenangan dibatasi per menit (salah klik) dan per hari (spam); suka dan foto profil per menit.
    */
    'batas_kenangan_per_menit' => 4,
    'batas_kenangan_per_hari' => 20,
    'batas_suka_per_menit' => 60,
    // Komentar kenangan: panjang maksimal, batas per menit (salah klik) dan per hari (spam), dan jumlah komentar per halaman detail.
    'komentar_maks' => 300,
    'batas_komentar_per_menit' => 6,
    'batas_komentar_per_hari' => 60,
    'komentar_per_halaman' => 50,
    // Popup "Disukai oleh": jumlah penyuka terbaru yang ditampilkan (yang lain ditulis "dan N lainnya").
    'penyuka_daftar_maks' => 50,
    'batas_foto_per_menit' => 6,

    /*
    | Verifikasi email anggota yang daftar dengan kata sandi. Tautan berlaku `verifikasi_jam` jam.
    | Kirim ulang dibatasi per ANGGOTA (RateLimiter `ic-verifikasi`), dan seluruh situs digabung dibatasi per hari
    | (EmailService::kirimVerifikasi) supaya pendaftaran massal tidak menghabiskan kuota email hosting.
    */
    'verifikasi_jam' => 24,
    'batas_verifikasi_per_menit' => 2,
    'batas_verifikasi_per_hari' => 3,
    'batas_verifikasi_global_per_hari' => 200,

    /* Jumlah kenangan per halaman di galeri anggota dan tab Kenangan dashboard; maksimum daftar pengumuman anggota. */
    'kenangan_per_halaman' => 12,
    'pengumuman_maks_anggota' => 20,

    /*
    | Foto (Fase 6). Batas ukuran berkas dalam KB (dipakai validasi server dan batas di form), sisi terpanjang
    | hasil olahan dalam piksel. Semua foto disimpan ulang sebagai WebP (metadata EXIF, termasuk lokasi GPS, ikut terbuang).
    | Server juga perlu upload_max_filesize dan post_max_size minimal 6M (cPanel: MultiPHP INI Editor).
    */
    'foto_kenangan_maks_kb' => 4096,
    'foto_profil_maks_kb' => 5120,
    'foto_kenangan_sisi_maks' => 1600,
    'foto_profil_sisi_maks' => 512,

    /*
    | Mini game Mambo Jambo Pineapple Catcher (GameService). Skor dihitung SERVER dengan menjalankan ulang ronde, bukan
    | dari angka kiriman browser.
    | Nilai di bawah hanya BAWAAN: admin mengubahnya dari CMS Inner Circle (Konten > Pilihan dan aturan > Aturan game),
    | tersimpan di `ic_pengaturan` (kunci `game.*`, lihat IcGame) tanpa perlu mengubah .env atau deploy.
    | - aktif: game tampil (tab Game di Komunitas, kartu di Beranda) dan bisa dimainkan.
    | - ronde_harian: jatah ronde per anggota per hari (zona waktu aplikasi). Ronde yang ditinggalkan tetap terhitung.
    | - skor_per_poin: skor game untuk 1 poin Inner Circle. Bawaan 1 mengikuti prototype game (+10 skor per nanas = +10 poin).
    | - poin_maks_ronde / poin_maks_harian: batas poin dari game per ronde dan per hari. Poin ini masuk dompet yang sama
    |   dengan poin kehadiran (bisa ditukar hadiah), jadi jaga angkanya kecil dibanding poin check-in.
    | - batas: rentang isian yang diterima CMS untuk keempat angka di atas.
    | - langkah_maks: panjang maksimum ronde (60 langkah = 1 detik; 18000 = 5 menit). Dipakai browser juga
    |   (data-langkah-maks), jadi biarkan kecuali memang perlu.
    | - kedaluwarsa_menit: ronde yang tidak dikirim dalam waktu ini ditolak. log_maks_karakter: batas ukuran catatan input.
    */
    'game' => [
        'aktif' => true,
        'ronde_harian' => 5,
        'skor_per_poin' => 1,
        'poin_maks_ronde' => 200,
        'poin_maks_harian' => 1000,
        'batas' => [
            'ronde_harian' => [1, 50],
            'skor_per_poin' => [1, 1000],
            'poin_maks_ronde' => [1, 100000],
            'poin_maks_harian' => [1, 1000000],
        ],
        'langkah_maks' => 18000,
        'kedaluwarsa_menit' => 20,
        'log_maks_karakter' => 300000,
    ],

    /*
    | Ikon gambar ada di public/aset/inner-circle/ikon/{nama}.webp (Fluent Emoji 3D, MIT).
    | Kalau berkasnya belum ada, komponen <x-ic.icon> jatuh ke emoji di bawah ini.
    */
    'ikon' => [
        'gift' => '🎁',
        'cap' => '🧢',
        'love-letter' => '💌',
        'camera' => '📸',
        'ticket' => '🎟️',
        'circus' => '🎪',
        'headphone' => '🎧',
        'mirror-ball' => '🪩',
        'fireworks' => '🎆',
        'knobs' => '🎛️',
        'sparkles' => '✨',
        'cd' => '💿',
        'megaphone' => '📣',
        'lock' => '🔒',
        'sunglasses' => '😎',
        'ok-hand' => '👌',
    ],

    /*
    | Tipe acara dan kategori kenangan: label, ikon, dan warna kartu ada di satu tempat
    | supaya tampilan anggota, preview CMS, dan filter memakai sumber yang sama.
    */
    'tipe_event' => [
        'festival' => ['label' => 'Festival', 'ikon' => 'circus', 'warna' => 'koral'],
        'club' => ['label' => 'Klub', 'ikon' => 'headphone', 'warna' => 'kuning'],
        'private' => ['label' => 'Acara Privat', 'ikon' => 'lock', 'warna' => 'pink'],
    ],

    /*
    | `ikon` dipakai di chip dan tag kategori; `sampul` dan `warna` dipakai kartu kenangan yang tidak punya foto
    | (warna: .ic-kenangan__sampul.ic-warna-{warna} di CSS anggota).
    */
    'kategori_kenangan' => [
        'festival' => ['label' => 'Festival', 'ikon' => 'circus', 'sampul' => 'fireworks', 'warna' => 'kuning'],
        'club' => ['label' => 'Acara klub', 'ikon' => 'headphone', 'sampul' => 'knobs', 'warna' => 'biru'],
        'personal' => ['label' => 'Momen pribadi', 'ikon' => 'sparkles', 'sampul' => 'ticket', 'warna' => 'pink'],
    ],

    /*
    | Status penukaran hadiah (satu set baku untuk anggota dan admin):
    | diajukan -> ditinjau -> disetujui -> selesai, atau ditolak (oleh admin) / dibatalkan (oleh anggota).
    | Poin ditahan sejak diajukan, habis dipakai saat selesai, dan kembali saat ditolak atau dibatalkan.
    | `warna` dipakai sebagai modifier lencana: .ic-pil--{warna}.
    */
    'status_klaim' => [
        'diajukan' => ['label' => 'Diajukan', 'warna' => 'kuning'],
        'ditinjau' => ['label' => 'Ditinjau', 'warna' => 'kuning'],
        'disetujui' => ['label' => 'Disetujui', 'warna' => 'biru'],
        'selesai' => ['label' => 'Selesai', 'warna' => 'hijau'],
        'ditolak' => ['label' => 'Ditolak', 'warna' => 'merah'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'warna' => 'merah'],
    ],

    /*
    | Pengaduan anggota (Fase 9). Dikirim dari halaman Pengaduan di area anggota, ditindaklanjuti admin di detail anggota.
    | - isi_min / isi_maks: panjang isi pengaduan (karakter). catatan_maks: catatan admin untuk anggota.
    | - batas_per_hari: jumlah pengaduan per anggota per hari (dihitung dari database); batas_per_menit: pembatas laju.
    | - kategori: kunci => label. status: baru -> diproses -> selesai (`warna` = modifier .ic-pil--{warna}).
    */
    'pengaduan' => [
        'isi_min' => 10,
        'isi_maks' => 1000,
        'catatan_maks' => 300,
        'batas_per_hari' => 3,
        'batas_per_menit' => 3,
        // Kompensasi poin saat pengaduan diselesaikan: kategori check-in dan GL otomatis memakai poin check-in mandiri / GL
        // (acara terkait bila ada), kategori lain memakai angka bawaan ini. Selalu bisa diubah petugas (maks poin.manual_maks).
        'kompensasi_bawaan' => 500,
        'kategori' => [
            'checkin' => 'Check-in dan poin',
            'gl' => 'GL gratis dan undian',
            'hadiah' => 'Hadiah dan penukaran',
            'akun' => 'Akun dan data diri',
            'lainnya' => 'Lainnya',
        ],
        'status' => [
            'baru' => ['label' => 'Baru', 'warna' => 'kuning'],
            'diproses' => ['label' => 'Diproses', 'warna' => 'biru'],
            'selesai' => ['label' => 'Selesai', 'warna' => 'hijau'],
        ],
    ],

    /*
    | Pilihan ikon untuk form admin (hadiah dan pengumuman): kunci = nama ikon di atas, nilai = label.
    | Ikon `lock`, `sunglasses`, dan `ok-hand` sengaja tidak ada: dipakai khusus oleh komponen lain.
    */
    'ikon_pilihan' => [
        'gift' => 'Kado',
        'cap' => 'Topi',
        'love-letter' => 'Surat cinta',
        'camera' => 'Kamera',
        'ticket' => 'Tiket',
        'circus' => 'Tenda festival',
        'headphone' => 'Headphone',
        'mirror-ball' => 'Bola disko',
        'fireworks' => 'Kembang api',
        'knobs' => 'Mixer',
        'sparkles' => 'Kilau',
        'cd' => 'Cakram CD',
        'megaphone' => 'Pengeras suara',
    ],

    /* Pilihan ikon untuk TIPE ACARA: sama dengan ikon_pilihan ditambah gembok (dipakai tipe Acara Privat). */
    'ikon_tipe_tambahan' => [
        'lock' => 'Gembok',
    ],

    /* Jumlah kategori kenangan maksimal (termasuk yang disembunyikan), supaya deretan chip filter tetap rapi di HP. */
    'kategori_kenangan_maks' => 8,

    /* Warna sampel untuk pratinjau pilihan di CMS (sama dengan token --ic-* di inner-circle.css). */
    'warna_kartu_hex' => [
        'koral' => '#b6dcf0',
        'kuning' => '#8fbdd8',
        'biru' => '#6fa5ca',
        'lilac' => '#1f6d9d',
        'pink' => '#004882',
        'hijau' => '#1a7490',
        'merah' => '#24428f',
    ],

    /* Warna kartu yang boleh dipilih admin. Kunci = modifier .ic-warna-{kunci} di CSS anggota. */
    'warna_kartu' => [
        'koral' => 'Biru es',
        'kuning' => 'Biru muda',
        'biru' => 'Biru langit',
        'lilac' => 'Biru laut',
        'pink' => 'Biru tua',
        'hijau' => 'Toska',
        'merah' => 'Nila',
    ],

    /*
    | Tujuan tombol (CTA) "Lihat detail" pengumuman: kunci => label di form admin. Tombolnya opsional.
    | Kunci berupa nama route anggota (ic.*) atau salah satu kunci khusus yang diterjemahkan ic_broadcast::cta_url:
    | `tanpa` (tanpa tombol), `acara` (acara tertentu, kode di cta_param), `kenangan` (Galeri Kenangan),
    | `tautan` (link sendiri, alamat di cta_param).
    */
    'cta_pengumuman' => [
        'tanpa' => 'Tanpa tombol',
        'ic.checkin' => 'Daftar acara',
        'acara' => 'Acara tertentu',
        'ic.game' => 'Game',
        'kenangan' => 'Galeri Kenangan',
        'ic.komunitas' => 'Pengumuman (Komunitas)',
        'ic.hadiah' => 'Hadiah',
        'tautan' => 'Link sendiri',
    ],

    /* Saran teks tombol yang terisi otomatis saat tujuan dipilih (hanya bila teks tombol masih kosong atau masih saran). */
    'cta_label_saran' => [
        'ic.checkin' => 'Lihat jadwal acara',
        'acara' => 'Lihat acara',
        'ic.game' => 'Main sekarang',
        'kenangan' => 'Lihat kenangan',
        'ic.komunitas' => 'Buka komunitas',
        'ic.hadiah' => 'Lihat hadiah',
        'tautan' => 'Buka tautan',
    ],

    /*
    | Alur tombol antrean klaim di dashboard: status sekarang => status berikutnya + label tombol.
    | `ditolak` bisa dipilih dari tiga status yang masih menunggu; `selesai` dan `ditolak` adalah akhir alur.
    | Dipakai ClaimService sebagai satu-satunya aturan perpindahan status.
    */
    'alur_klaim' => [
        'diajukan' => ['berikutnya' => 'ditinjau', 'aksi' => 'Tinjau'],
        'ditinjau' => ['berikutnya' => 'disetujui', 'aksi' => 'Setujui'],
        'disetujui' => ['berikutnya' => 'selesai', 'aksi' => 'Selesaikan'],
    ],

    /*
    | Tab dashboard CMS Inner Circle (urutan = urutan tab). `fase` = fase yang menyambungkan tab
    | ini ke database; sebelum itu tab memakai data contoh dan tombol simpan hanya memberi tahu.
    */
    'tab_admin' => [
        'ringkasan' => ['label' => 'Ringkasan', 'ikon' => 'bi-speedometer2', 'route' => 'ic.admin.ringkasan', 'fase' => 4],
        'anggota' => ['label' => 'Anggota', 'ikon' => 'bi-people-fill', 'route' => 'ic.admin.anggota', 'fase' => 4],
        'acara' => ['label' => 'Acara', 'ikon' => 'bi-qr-code', 'route' => 'ic.admin.acara', 'fase' => 4],
        'klaim' => ['label' => 'Penukaran', 'ikon' => 'bi-inbox-fill', 'route' => 'ic.admin.klaim', 'fase' => 5],
        'hadiah' => ['label' => 'Hadiah', 'ikon' => 'bi-gift-fill', 'route' => 'ic.admin.hadiah', 'fase' => 5],
        'pengumuman' => ['label' => 'Pengumuman', 'ikon' => 'bi-megaphone-fill', 'route' => 'ic.admin.pengumuman', 'fase' => 6],
        'kenangan' => ['label' => 'Kenangan', 'ikon' => 'bi-images', 'route' => 'ic.admin.kenangan', 'fase' => 6],
        'konten' => ['label' => 'Konten', 'ikon' => 'bi-pencil-square', 'route' => 'ic.admin.konten', 'fase' => 6],
        'email' => ['label' => 'Email', 'ikon' => 'bi-envelope-fill', 'route' => 'ic.admin.email', 'fase' => 6],
    ],

];