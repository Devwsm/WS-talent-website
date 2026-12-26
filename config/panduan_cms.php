<?php

/*
|--------------------------------------------------------------------------
| Panduan halaman CMS
|--------------------------------------------------------------------------
|
| Isi tombol panduan (?) di pojok kanan bawah CMS Artis dan CMS Inner Circle. Kuncinya NAMA ROUTE halamannya
| (lihat routes/web.php). Halaman yang namanya tidak ada di sini (mis. login) tidak menampilkan tombol panduan.
|
| Tiap panduan:
|   judul  : nama halaman, singkat
|   fungsi : satu kalimat, halaman ini untuk apa
|   langkah: 3-4 langkah pendek, urut dari yang pertama dilakukan
|   ingat  : 1-3 hal yang sering terlewat (boleh dikosongkan)
|
| Gaya tulisan: kalimat pendek, kata sehari-hari, sebut nama tombol seperti di layar. Teks ditampilkan apa adanya
| (tanpa HTML). Bila fitur halaman berubah, ubah panduannya di sini.
|
| Hati-hati: beberapa tes menghitung atau melarang teks tertentu di halaman CMS (mis. KontenTest, TokenQrTest,
| AturAcaraTest). Jangan mengutip label layar persis di panduan bila labelnya muncul di tes seperti itu; tulis ulang
| dengan kata lain.
|
*/

$konten = [
    'judul' => 'Konten halaman anggota',
    'fungsi' => 'Mengubah teks yang dilihat anggota di Inner Circle.',
    'langkah' => [
        'Pilih bagian yang mau diubah dari daftar.',
        'Ubah isian yang diinginkan. Isian yang sudah kamu ubah diberi penanda.',
        'Tekan “Lihat halaman” untuk melihat hasilnya di sisi anggota.',
    ],
    'ingat' => [
        'Teks bawaan ditampilkan di bawah isian sebagai pembanding.',
    ],
];

return [
    'halaman' => [

        // ================= CMS ARTIS =================

        'dashboard' => [
            'judul' => 'Dashboard CMS Artis',
            'fungsi' => 'Gambaran isi website Whisnu Santika yang sedang tayang.',
            'langkah' => [
                'Lihat kartu dan preview untuk tahu apa yang sedang tayang.',
                'Tekan kartu atau tombol “Tambah” untuk langsung ke bagian itu.',
                'Cek kartu Log. Kalau ada error atau login gagal, buka Log.',
                'Tekan “Lihat website” untuk melihat hasilnya di website.',
            ],
            'ingat' => [
                'Menu lengkap ada di bar bawah. Di HP, tekan tombol menu di pojok kanan bawah.',
            ],
        ],

        'banner' => [
            'judul' => 'Banner',
            'fungsi' => 'Mengatur banner promo di halaman utama website.',
            'langkah' => [
                'Isi nama banner dan link tujuan saat banner diklik.',
                'Upload cover, lalu cek kotak “Tampilan di homepage”.',
                'Tekan tombol tambah untuk menyimpan.',
                'Di “Banner Tersimpan” kamu bisa mengubah, menghapus, dan menggeser urutan.',
            ],
            'ingat' => [
                'Nama banner hanya catatan untukmu, tidak tampil di website.',
            ],
        ],

        'headers' => [
            'judul' => 'Header',
            'fungsi' => 'Mengatur header (tampilan utama) di paling atas halaman utama.',
            'langkah' => [
                'Isi warna dan judul badge, nama, deskripsi, serta link tujuan.',
                'Upload background: gambar (maks 1 MB) atau video (maks 25 MB).',
                'Cek “Tampilan di homepage”, lalu tekan “Upload Header”.',
                'Geser urutan di “Header Tersimpan” untuk menentukan mana yang tampil lebih dulu.',
            ],
            'ingat' => [
                'Link tujuan dipakai tombol “Watch Video”.',
            ],
        ],

        'dashboard.profile' => [
            'judul' => 'Profile',
            'fungsi' => 'Mengatur semua isi halaman Profile di website.',
            'langkah' => [
                'Pilih bagian yang mau diubah: Hero, Genre, Bio, Statistik, Highlight, Kolaborasi, Media Coverage, Booking & Kontak, atau Media Sosial.',
                'Ubah isi di form, lihat hasilnya di preview.',
                'Tekan simpan di bagian itu.',
            ],
            'ingat' => [
                'Simpan dulu sebelum pindah ke bagian lain.',
            ],
        ],

        'color_pages.index' => [
            'judul' => 'Warna Web',
            'fungsi' => 'Mengatur warna navbar dan footer website.',
            'langkah' => [
                'Pilih warna lewat kotak warna, atau ketik kodenya (contoh #000000).',
                'Tekan “Simpan Warna”.',
                'Buka website dan cek hasilnya.',
            ],
            'ingat' => [
                'Pilih warna yang membuat tulisan tetap mudah dibaca.',
            ],
        ],

        'albums' => [
            'judul' => 'Album',
            'fungsi' => 'Mengatur cover album di halaman utama (link ke Spotify).',
            'langkah' => [
                'Isi nama album dan link Spotify.',
                'Upload cover (maks 1 MB, paling pas kotak 1:1).',
                'Pilih jadwal tayang: langsung tampil atau dijadwalkan.',
                'Tekan tombol tambah untuk menyimpan.',
            ],
            'ingat' => [
                'Urutan tidak bisa digeser saat sedang mencari. Tekan Reset dulu.',
            ],
        ],

        'news' => [
            'judul' => 'News',
            'fungsi' => 'Mengatur berita di halaman utama website.',
            'langkah' => [
                'Isi judul, sumber, tanggal, link, dan deskripsi berita.',
                'Upload cover (maks 1 MB, paling pas kotak 1:1).',
                'Pilih jadwal tayang: langsung tampil atau dijadwalkan.',
                'Tekan “Publish Berita”.',
            ],
            'ingat' => [
                'Kolom bertanda * wajib diisi.',
                'Link berita dipakai tombol “Read more”.',
            ],
        ],

        'merchandise' => [
            'judul' => 'Merchandise',
            'fungsi' => 'Mengatur merchandise di halaman utama (link ke toko).',
            'langkah' => [
                'Isi nama merchandise dan link tokonya.',
                'Upload cover (maks 1 MB, paling pas kotak 1:1).',
                'Tekan “Upload Merchandise”.',
            ],
            'ingat' => [
                'Urutan tidak bisa digeser saat sedang mencari. Tekan Reset dulu.',
            ],
        ],

        'log.index' => [
            'judul' => 'Log CMS Artis',
            'fungsi' => 'Memantau masalah di website, perubahan di CMS Artis, dan login yang gagal.',
            'langkah' => [
                'Tab “Error”: masalah yang terjadi di website. Angka merah berarti masih terbuka.',
                'Tab “Aktivitas admin”: siapa mengubah apa, dan kapan. Login gagal juga tercatat.',
                'Error yang sudah beres bisa ditandai selesai, lalu dibersihkan.',
            ],
            'ingat' => [
                'Kartu “Jadwal otomatis” menunjukkan tugas otomatis berjalan atau tidak.',
                'Kalau ada tulisan email peringatan belum aktif, minta developer mengisinya.',
            ],
        ],

        // ================= CMS INNER CIRCLE =================

        'ic.admin.ringkasan' => [
            'judul' => 'Ringkasan Inner Circle',
            'fungsi' => 'Gambaran komunitas Inner Circle hari ini.',
            'langkah' => [
                'Baca kartu angka: anggota, kehadiran, hadiah, dan kabar terbaru.',
                'Grafik menunjukkan pendaftar 12 minggu terakhir dan check-in 8 acara terakhir.',
                'Kartu penukaran menunjukkan pengajuan hadiah yang menunggu diproses.',
                'Tekan “Kelola acara” untuk mengatur acara berikutnya.',
            ],
            'ingat' => [
                'Tombol “Buka Inner Circle” membuka tampilan yang dilihat anggota.',
            ],
        ],

        'ic.admin.anggota' => [
            'judul' => 'Anggota',
            'fungsi' => 'Daftar semua anggota Inner Circle.',
            'langkah' => [
                'Cari anggota, atau saring berdasarkan status email, cara daftar, dan status akun.',
                'Tekan anggota untuk membuka profilnya.',
                'Buka “Tambah poin ke banyak anggota”, cari dan pilih anggotanya, isi poin dan alasan, lalu tekan Tambah poin.',
                'Tombol ekspor mengunduh daftar sesuai filter yang sedang dipilih.',
            ],
            'ingat' => [
                'Anggota yang dinonaktifkan diberi tanda di daftar.',
            ],
        ],

        'ic.admin.anggota.detail' => [
            'judul' => 'Profil anggota',
            'fungsi' => 'Data lengkap satu anggota.',
            'langkah' => [
                'Lihat saldo poin, jumlah check-in, dan tanggal bergabung.',
                'Tambah poin lewat form “Tambah poin” bila perlu.',
                'Nonaktifkan akun bila perlu. Anggota jadi tidak bisa masuk; alasannya hanya terlihat admin.',
                'Aktifkan kembali kapan saja. Tindak lanjuti pengaduan anggota di halaman ini.',
            ],
            'ingat' => [
                'Setiap perubahan di halaman ini tercatat di Log.',
            ],
        ],

        'ic.admin.klaim' => [
            'judul' => 'Penukaran hadiah',
            'fungsi' => 'Memproses pengajuan anggota yang menukar poin dengan hadiah.',
            'langkah' => [
                'Pilih filter status untuk melihat antreannya.',
                'Ikuti alurnya: Diajukan → Ditinjau → Disetujui → Selesai.',
                'Isi catatan, misalnya kode voucher. Catatan tampil di profil anggota.',
                'Kalau ditolak, tulis alasannya. Poin dan stok hadiah kembali otomatis.',
            ],
            'ingat' => [
                'Poin anggota ditahan sejak Diajukan, dan habis dipakai saat Selesai.',
                'Penukaran yang sudah Selesai tidak bisa ditolak.',
            ],
        ],

        'ic.admin.hadiah' => [
            'judul' => 'Hadiah',
            'fungsi' => 'Mengatur hadiah yang bisa ditukar anggota dengan poin.',
            'langkah' => [
                'Pilih hadiah di daftar untuk mengubahnya, atau tekan “Tambah hadiah”.',
                'Isi judul, deskripsi, harga poin, dan stok.',
                'Stok kosong berarti tanpa batas. Stok 0 berarti habis, anggota masuk daftar tunggu.',
                'Sembunyikan hadiah supaya tidak tampil ke anggota.',
            ],
            'ingat' => [
                'Harga baru hanya berlaku untuk penukaran baru.',
            ],
        ],

        'ic.admin.pengumuman' => [
            'judul' => 'Pengumuman',
            'fungsi' => 'Mengatur pengumuman di Komunitas › Pengumuman WS.',
            'langkah' => [
                'Isi kategori, tanggal terbit, judul, dan isi (maks 220 karakter).',
                'Pilih ikon, warna, serta teks dan tujuan tombol.',
                'Lihat hasilnya di preview, lalu simpan.',
                'Pengumuman yang tersimpan bisa diubah, disembunyikan, atau dihapus.',
            ],
            'ingat' => [
                'Tanggal terbit di masa depan berarti terjadwal: belum tampil ke anggota.',
                'Hanya satu yang bisa jadi Kabar Pilihan (kartu besar di atas daftar).',
            ],
        ],

        'ic.admin.kenangan' => [
            'judul' => 'Kenangan',
            'fungsi' => 'Memantau foto kenangan yang diunggah anggota.',
            'langkah' => [
                'Saring berdasarkan kategori dan status (Tayang atau Disembunyikan).',
                'Sembunyikan kenangan yang tidak pantas. Kenangan itu tidak tampil ke anggota.',
                'Hapus komentar yang melanggar aturan.',
            ],
            'ingat' => [
                'Kenangan yang disembunyikan bisa ditayangkan lagi.',
            ],
        ],

        'ic.admin.acara' => [
            'judul' => 'Jadwal acara',
            'fungsi' => 'Mengatur acara yang bisa di-check-in anggota.',
            'langkah' => [
                'Tambah acara satu per satu, impor dari CSV, atau sinkron dari Bandsintown.',
                'Tekan “Atur” untuk mengatur GL gratis, jendela check-in, dan lokasi acara.',
                'Tombol “QR” membuka QR acara untuk diunduh atau dicetak.',
                'Ikon mata menyembunyikan atau menampilkan acara di anggota, pensil mengubah, tempat sampah menghapus.',
            ],
            'ingat' => [
                'Acara dari bulan lalu ke belakang otomatis tersembunyi dari anggota.',
                'Tombol hapus sekaligus tidak menghapus acara yang sudah punya check-in. Acara yang lebih lama dari bulan lalu terhapus otomatis tiap hari.',
                'Acara yang belum punya titik lokasi belum bisa dipakai check-in lewat lokasi. Isi titiknya di “Atur”.',
            ],
        ],

        'ic.admin.acara.harih' => [
            'judul' => 'Hari H',
            'fungsi' => 'Daftar acara untuk dipantau saat hari H.',
            'langkah' => [
                'Tekan “Detail” untuk melihat kehadiran dan ringkasan satu acara.',
                'Tekan “QR” untuk mengambil QR acara.',
                'Kalau muncul peringatan token QR rusak, perbaiki tokennya lewat tombol di peringatan itu, lalu cetak ulang QR-nya.',
            ],
            'ingat' => [
                'Acara yang punya GL gratis diberi tanda “GL”.',
            ],
        ],

        'ic.admin.acara.harih.detail' => [
            'judul' => 'Detail Hari H',
            'fungsi' => 'Memantau satu acara saat hari H.',
            'langkah' => [
                'Lihat ringkasan: total hadir, GL gratis, beli tiket sendiri, dan poin yang diberikan.',
                'Unduh atau cetak QR acara di bagian QR.',
                'Lihat sistem GL acara (Undian atau Rebutan), lalu tekan “Buka panel undian” atau “Buka panel rebutan” untuk mengurus GL gratis.',
                'Tekan “Atur acara” untuk mengubah pengaturan acara.',
            ],
            'ingat' => [
                'Kehadiran pemenang GL dicatat lewat pemindaian QR.',
            ],
        ],

        'ic.admin.acara.gl.kelola' => [
            'judul' => 'Kelola GL',
            'fungsi' => 'Memantau semua GL gratis di semua acara dalam satu halaman, lalu masuk ke acara yang perlu diurus.',
            'langkah' => [
                'Lihat ringkasan di atas: berapa GL berjalan, berapa yang sudah antri, dan berapa yang perlu perhatian.',
                'Biru = Undian (diundi acak), ungu = Rebutan (siapa cepat dia dapat). Tiap kartu memuat kuota, antrean, dan statusnya.',
                'Tekan kartu acara untuk membuka panel GL-nya dan mengatur undian atau penguncian.',
            ],
            'ingat' => [
                'Kotak kuning di kartu menjelaskan apa yang perlu kamu lakukan.',
                'Pakai chip “Perlu perhatian” untuk melihat hanya GL yang butuh tindakan.',
            ],
        ],

        'ic.admin.acara.gl' => [
            'judul' => 'Undian dan rebutan GL gratis',
            'fungsi' => 'Mengurus GL gratis satu acara. Ada dua sistem: Undian (diundi acak) dan Rebutan (siapa cepat dia dapat).',
            'langkah' => [
                'Lihat label “Sistem GL” di atas (biru = Undian, ungu = Rebutan), lalu cek ringkasan kuota dan pemenang.',
                'Undian berjalan otomatis pada waktu yang dijadwalkan; Rebutan terkunci otomatis pada jam penguncian.',
                'Setelah diundi atau dikunci, Kartu GL terkirim ke pemenang lewat email; daftar vendor bisa dibagikan.',
            ],
            'ingat' => [
                'Hasil undian atau rebutan terkunci dan tidak bisa diulang.',
                'Sistem GL tidak bisa diganti setelah ada anggota yang antri.',
                'Kalau undian tertunda, lengkapi data yang disebutkan di halaman ini.',
            ],
        ],

        'ic.admin.acara.gl.vendor' => [
            'judul' => 'Daftar GL untuk vendor',
            'fungsi' => 'Daftar GL gratis untuk dibagikan ke vendor club atau festival.',
            'langkah' => [
                'Periksa username, sandi acara, dan daftar pemenang.',
                'Tekan “Bagikan PDF” atau “Unduh PDF”.',
                'Centang “Hadir” saat pemenang menunjukkan Kartu GL di pintu.',
            ],
            'ingat' => [
                'PDF memuat username dan sandi acara. Bagikan hanya ke vendor acara ini.',
                'Setiap kali halaman ini dibuka, tercatat di Log.',
            ],
        ],

        'ic.admin.acara.pemeriksaan' => [
            'judul' => 'Pemeriksaan check-in',
            'fungsi' => 'Memeriksa check-in yang gagal lokasi atau tampak janggal.',
            'langkah' => [
                'Pengajuan: anggota di venue yang GPS-nya gagal minta diperiksa. Setujui untuk memberi poin.',
                'Kalau menolak, tulis alasan. Alasannya tampil ke anggota.',
                'Penanda: check-in yang janggal, misalnya satu perangkat dipakai banyak akun.',
                'Bila terbukti curang, tekan “Tarik poin” atau nonaktifkan akunnya.',
            ],
            'ingat' => [
                'Penanda hanya isyarat, bukan bukti.',
            ],
        ],

        'ic.admin.email' => [
            'judul' => 'Email',
            'fungsi' => 'Mengatur pengiriman dan isi email Inner Circle.',
            'langkah' => [
                'Cek “Pengaturan pengiriman”: mailer, alamat, dan nama pengirim.',
                'Pilih jenis email di “Format email”, lalu ubah teksnya.',
                'Tekan “Kirim email tes” untuk melihat hasilnya.',
            ],
            'ingat' => [
                'Email tes hanya dikirim ke alamat yang kamu isi, bukan ke anggota. Subjeknya diawali [TES].',
                'Kalau mailer bukan smtp, email tidak benar-benar terkirim ke anggota.',
            ],
        ],

        'ic.admin.konten' => $konten,
        'ic.admin.konten.bagian' => $konten,

        'ic.admin.game' => [
            'judul' => 'Game',
            'fungsi' => 'Mengatur aturan angka dan teks di tab Game anggota.',
            'langkah' => [
                'Pilih bagian yang mau diubah: pengantar, cara main, aturan, poin, atau papan skor.',
                'Ubah isiannya, lalu simpan.',
                'Tekan “Lihat halaman anggota” untuk mengecek hasilnya.',
            ],
            'ingat' => [
                'Ubah angka dengan hati-hati: angka di sini memengaruhi poin anggota.',
            ],
        ],

        'ic.admin.log.index' => [
            'judul' => 'Log CMS Inner Circle',
            'fungsi' => 'Memantau masalah di komunitas dan perubahan yang dilakukan admin di CMS Inner Circle.',
            'langkah' => [
                'Tab “Error”: masalah yang terjadi di komunitas. Angka merah berarti masih terbuka.',
                'Tab “Aktivitas admin”: siapa mengubah apa, dan kapan.',
                'Error yang sudah beres bisa ditandai selesai, lalu dibersihkan.',
            ],
            'ingat' => [
                'Kartu “Jadwal otomatis” menunjukkan tugas otomatis berjalan atau tidak.',
            ],
        ],

    ],
];