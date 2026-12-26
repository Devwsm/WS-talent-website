<?php

use App\Http\Controllers\cspController;
use App\Http\Controllers\dashboardController;
use App\Http\Controllers\homeController;
use App\Http\Controllers\InnerCircle\acaraController;
use App\Http\Controllers\InnerCircle\acaraAnggotaController;
use App\Http\Controllers\InnerCircle\acaraGlController;
use App\Http\Controllers\InnerCircle\acaraHariHController;
use App\Http\Controllers\InnerCircle\acaraPemeriksaanController;
use App\Http\Controllers\InnerCircle\pemeriksaanController;
use App\Http\Controllers\InnerCircle\adminController;
use App\Http\Controllers\InnerCircle\akunController;
use App\Http\Controllers\InnerCircle\analisisAnggotaController;
use App\Http\Controllers\InnerCircle\emailAdminController;
use App\Http\Controllers\InnerCircle\kontenController;
use App\Http\Controllers\InnerCircle\kontenAturanController;
use App\Http\Controllers\InnerCircle\kontenGameController;
use App\Http\Controllers\InnerCircle\kontenDaftarController;
use App\Http\Controllers\InnerCircle\kontenPilihanController;
use App\Http\Controllers\InnerCircle\kontenPrivasiController;
use App\Http\Controllers\InnerCircle\kontenTampilanController;
use App\Http\Controllers\InnerCircle\authController;
use App\Http\Controllers\InnerCircle\dataDiriController;
use App\Http\Controllers\InnerCircle\fotoProfilController;
use App\Http\Controllers\InnerCircle\gameController;
use App\Http\Controllers\InnerCircle\googleController;
use App\Http\Controllers\InnerCircle\kenanganController;
use App\Http\Controllers\InnerCircle\lupaSandiController;
use App\Http\Controllers\InnerCircle\memberController;
use App\Http\Controllers\InnerCircle\pengaduanAdminController;
use App\Http\Controllers\InnerCircle\poinMassalController;
use App\Http\Controllers\InnerCircle\pengaduanController;
use App\Http\Controllers\InnerCircle\tentangController;
use App\Http\Controllers\InnerCircle\undanganGameController;
use App\Http\Controllers\logController;
use App\Http\Controllers\loginController;
use App\Http\Controllers\profileController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\urutanController;
use Illuminate\Support\Facades\Route;

Route::prefix('/')->group(function () {
    Route::get('/', [homeController::class, 'index'])->name('home');
    Route::get('/profile', [homeController::class, 'profile'])->name('profile');
    // Kebijakan privasi: publik dan selalu aktif (tidak ikut flag Inner Circle), dipakai juga oleh layar izin Google.
    Route::view('/privasi', 'pages.site.privacy')->name('privasi');
});

// SEO — robots.txt & sitemap.xml digenerate dinamis (lihat SeoController)
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');

// Penampung laporan pelanggaran CSP dari browser: tanpa sesi, cookie, dan CSRF (browser mengirimnya sendiri), dibatasi per IP.
Route::post('/csp-report', [cspController::class, 'laporan'])
    ->name('csp.laporan')
    ->middleware('throttle:csp-report')
    ->withoutMiddleware([
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    ]);

Route::prefix('/')->group(function () {
    Route::get('/login', [loginController::class, 'login'])->name('login');
    Route::post('/login', [loginController::class, 'prosesLogin'])->name('login.proses')->middleware('throttle:admin-login');
    // 2FA email (ADMIN_2FA_AKTIF): form kode, verifikasi, dan kirim ulang. Hanya bisa dibuka setelah sandi benar.
    Route::get('/login/otp', [loginController::class, 'formOtp'])->name('login.otp');
    Route::post('/login/otp', [loginController::class, 'prosesOtp'])->name('login.otp.proses')->middleware('throttle:admin-otp');
    Route::post('/login/otp/kirim-ulang', [loginController::class, 'kirimUlangOtp'])->name('login.otp.ulang')->middleware('throttle:admin-otp-ulang');
    // Logout wajib POST (+ CSRF) supaya nggak bisa dipicu dari link/gambar situs lain.
    Route::post('/logout', [loginController::class, 'logout'])->name('logout');
    // Tombol/link lama (GET) nggak error 405 — cukup dialihkan.
    Route::get('/logout', fn() => redirect()->route('dashboard'));
});

// Alamat lama /inner-circle/... (QR check-in yang sudah dicetak, tautan email, bookmark) dialihkan permanen ke /innercircle/...,
// lengkap dengan query string. Hanya GET; formulir lama tidak perlu dilayani.
Route::get('/inner-circle/{path?}', function (\Illuminate\Http\Request $request, ?string $path = null) {
    $tujuan = '/innercircle' . ($path !== null && $path !== '' ? '/' . $path : '');
    $query = $request->getQueryString();
    return redirect($tujuan . ($query ? '?' . $query : ''), 301);
})->where('path', '.*')->name('ic.alamat-lama');

// WS Inner Circle — dibungkus flag INNER_CIRCLE_AKTIF (404 bila mati, lihat middleware IcAktif).
// Fase 4-6: akun anggota (guard `member`), check-in, poin, hadiah, klaim, Komunitas (pengumuman, kenangan),
// dan foto profil sudah tersambung ke database.
Route::prefix('/innercircle')->middleware('icAktif')->name('ic.')->group(function () {
    // Halaman publik yang menjelaskan program untuk calon anggota (tamu yang membuka /innercircle dialihkan ke sini).
    Route::get('/tentang', [tentangController::class, 'index'])->name('tentang');
    // Tujuan tautan yang dibagikan dari kartu story game: ajakan gabung untuk tamu, anggota diteruskan ke tab Game.
    Route::get('/main', [undanganGameController::class, 'index'])->name('undangan');

    Route::get('/masuk', [authController::class, 'masuk'])->name('masuk');
    Route::post('/masuk', [authController::class, 'prosesMasuk'])->name('masuk.proses')->middleware('throttle:ic-masuk');
    Route::get('/daftar', [authController::class, 'daftar'])->name('daftar');
    Route::post('/daftar', [authController::class, 'prosesDaftar'])->name('daftar.proses')->middleware('throttle:ic-daftar');

    // Lupa kata sandi (Fase 9): jawaban selalu sama untuk semua email, lihat lupaSandiController.
    Route::get('/lupa-sandi', [lupaSandiController::class, 'form'])->name('sandi.lupa');
    Route::post('/lupa-sandi', [lupaSandiController::class, 'kirim'])->name('sandi.kirim')->middleware('throttle:ic-lupa');
    Route::get('/atur-ulang/{token}', [lupaSandiController::class, 'formAtur'])->whereAlphaNumeric('token')->name('sandi.atur');
    Route::post('/atur-ulang', [lupaSandiController::class, 'proses'])->name('sandi.atur.proses')->middleware('throttle:ic-atur');

    // Masuk/daftar dengan Google (Fase 8): 404 bila belum diaktifkan (flag + kredensial), lihat googleController.
    Route::get('/google/masuk', [googleController::class, 'mulai'])->name('google.masuk')->middleware('throttle:ic-google');
    Route::get('/google/callback', [googleController::class, 'callback'])->name('google.callback')->middleware('throttle:ic-google');

    Route::middleware(['auth:member', 'icSesi', 'icOnline'])->group(function () {
        Route::post('/keluar', [authController::class, 'keluar'])->name('keluar');

        // Verifikasi email (akun yang daftar dengan kata sandi): tautan bertanda tangan dari email, wajib dibuka saat
        // sudah masuk (tamu dialihkan ke Masuk, lalu kembali ke tautan ini). Kirim ulang dibatasi per anggota.
        Route::get('/verifikasi/{id}/{hash}', [authController::class, 'verifikasiEmail'])->whereNumber('id')->where('hash', '[a-f0-9]{40}')->name('verifikasi');
        Route::post('/verifikasi/kirim', [authController::class, 'kirimUlangVerifikasi'])->name('verifikasi.kirim')->middleware('throttle:ic-verifikasi');

        Route::get('/', [memberController::class, 'beranda'])->name('beranda');
        Route::get('/hadiah', [memberController::class, 'hadiah'])->name('hadiah');
        // Riwayat aktivitas lengkap (poin dan GL); Profil dan Beranda hanya menampilkan 5 terbaru.
        Route::get('/riwayat', [memberController::class, 'riwayat'])->name('riwayat');
        // Fase 8: tukar poin dengan hadiah (id hadiah), batalkan penukaran sendiri, dan daftar tunggu stok habis.
        Route::post('/hadiah/{id}/tukar', [memberController::class, 'ajukanKlaim'])->whereNumber('id')->name('hadiah.tukar')->middleware('throttle:ic-klaim');
        Route::delete('/penukaran/{id}', [memberController::class, 'batalkanKlaim'])->whereNumber('id')->name('penukaran.batal')->middleware('throttle:ic-klaim');
        Route::post('/hadiah/{id}/tunggu', [memberController::class, 'ikutTunggu'])->whereNumber('id')->name('hadiah.tunggu')->middleware('throttle:ic-klaim');
        Route::delete('/hadiah/{id}/tunggu', [memberController::class, 'keluarTunggu'])->whereNumber('id')->name('hadiah.tunggu.keluar')->middleware('throttle:ic-klaim');
        // Fase 9: pengaduan anggota.
        Route::get('/pengaduan', [pengaduanController::class, 'index'])->name('pengaduan');
        Route::post('/pengaduan', [pengaduanController::class, 'kirim'])->name('pengaduan.kirim')->middleware('throttle:ic-pengaduan');
        Route::get('/check-in', [memberController::class, 'checkin'])->name('checkin');
        Route::post('/check-in', [memberController::class, 'prosesCheckin'])->name('checkin.proses')->middleware(['icVerif', 'throttle:ic-checkin']);
        Route::post('/check-in/mandiri', [memberController::class, 'prosesCheckinMandiri'])->name('checkin.mandiri')->middleware(['icVerif', 'throttle:ic-checkin']);
        // Pemeriksaan kehadiran (Fase 5B): anggota yang GPS-nya gagal mengajukan pemeriksaan ke tim WSM.
        Route::post('/pemeriksaan', [pemeriksaanController::class, 'ajukan'])->name('pemeriksaan.ajukan')->middleware(['icVerif', 'throttle:ic-pemeriksaan']);
        Route::post('/pemeriksaan/foto', [pemeriksaanController::class, 'foto'])->name('pemeriksaan.foto')->middleware(['icVerif', 'throttle:ic-pemeriksaan']);
        // Detail acara untuk anggota (Fase 7): poster, info, kartu GL, tombol Antri GL dan Check-in.
        Route::get('/acara/{kode}', [acaraAnggotaController::class, 'detail'])->where('kode', '[A-Za-z0-9_-]+')->name('acara.detail');
        Route::post('/acara/{kode}/gl', [acaraAnggotaController::class, 'antri'])->where('kode', '[A-Za-z0-9_-]+')->name('acara.gl.antri')->middleware(['icVerif', 'throttle:ic-gl']);
        Route::delete('/acara/{kode}/gl', [acaraAnggotaController::class, 'keluar'])->where('kode', '[A-Za-z0-9_-]+')->name('acara.gl.keluar')->middleware('throttle:ic-gl');
        // Kartu GL pemenang sebagai halaman sendiri: tujuan tautan Riwayat aktivitas dan Beranda (tetap terbuka walau acaranya disembunyikan).
        Route::get('/kartu-gl/{kode}', [acaraAnggotaController::class, 'kartu'])->where('kode', '[A-Za-z0-9_-]+')->name('kartu-gl');
        // Catatan GL gratis milik anggota yang berdiri sendiri: tetap bisa dibuka walau acaranya sudah berlalu atau dihapus.
        Route::get('/riwayat-gl/{id}', [acaraAnggotaController::class, 'riwayatGl'])->whereNumber('id')->name('riwayat-gl');
        Route::get('/komunitas', [memberController::class, 'komunitas'])->name('komunitas');
        Route::post('/kenangan', [kenanganController::class, 'simpan'])->name('kenangan.simpan')->middleware(['icVerif', 'throttle:ic-kenangan']);
        Route::get('/kenangan/{id}', [kenanganController::class, 'detail'])->whereNumber('id')->name('kenangan.detail');
        Route::post('/kenangan/{id}/komentar', [kenanganController::class, 'komentar'])->whereNumber('id')->name('kenangan.komentar')->middleware(['icVerif', 'throttle:ic-komentar']);
        Route::delete('/kenangan/komentar/{id}', [kenanganController::class, 'hapusKomentar'])->whereNumber('id')->name('kenangan.komentar.hapus')->middleware('throttle:ic-hapus-kenangan');
        Route::delete('/kenangan/{id}', [kenanganController::class, 'hapus'])->whereNumber('id')->name('kenangan.hapus')->middleware('throttle:ic-hapus-kenangan');
        Route::get('/kenangan/{id}/penyuka', [kenanganController::class, 'penyuka'])->whereNumber('id')->name('kenangan.penyuka')->middleware('throttle:ic-suka');
        Route::post('/kenangan/{id}/suka', [kenanganController::class, 'suka'])->whereNumber('id')->name('kenangan.suka')->middleware(['icVerif', 'throttle:ic-suka']);
        // Mini game Mambo Jambo Pineapple Catcher: halaman, mulai ronde, dan selesaikan ronde (skor dihitung server).
        Route::get('/game', [gameController::class, 'index'])->name('game');
        Route::post('/game/mulai', [gameController::class, 'mulai'])->name('game.mulai')->middleware(['icVerif', 'throttle:ic-game']);
        Route::post('/game/selesai', [gameController::class, 'selesai'])->name('game.selesai')->middleware(['icVerif', 'throttle:ic-game']);
        Route::get('/profil', [memberController::class, 'profil'])->name('profil');
        Route::post('/profil/foto', [fotoProfilController::class, 'simpan'])->name('profil.foto')->middleware('throttle:ic-foto');
        Route::delete('/profil/foto', [fotoProfilController::class, 'hapus'])->name('profil.foto.hapus')->middleware('throttle:ic-foto');
        Route::patch('/profil/nama', [akunController::class, 'ubahNama'])->name('profil.nama')->middleware('throttle:ic-akun');
        Route::patch('/profil/data', [dataDiriController::class, 'simpan'])->name('profil.data')->middleware('throttle:ic-akun');
        Route::delete('/profil/akun', [akunController::class, 'hapus'])->name('akun.hapus')->middleware('throttle:ic-akun');
    });
});

Route::prefix('/dashboard')->middleware(['cekLogin', 'catatAktivitas'])->group(function () {
    Route::get('/', [dashboardController::class, 'dashboard'])->name('dashboard');

    // Log: error aplikasi dan jejak aktivitas admin (tersedia terlepas dari flag Inner Circle).
    Route::prefix('/log')->name('log.')->group(function () {
        Route::get('/', [logController::class, 'index'])->name('index');
        Route::patch('/error/{id}', [logController::class, 'ubahError'])->whereNumber('id')->name('error.ubah')->middleware('throttle:admin-aksi-kecil');
        Route::delete('/error', [logController::class, 'bersihkanSelesai'])->name('error.bersihkan')->middleware('throttle:admin-aksi-kecil');
    });

    // WS Inner Circle — panel admin di dashboard CMS (7 tab), ikut flag INNER_CIRCLE_AKTIF (404 bila mati).
    // Fase 4-6: semua tab sudah memakai database.
    Route::prefix('/inner-circle')->middleware('icAktif')->name('ic.admin.')->group(function () {
        Route::get('/', [adminController::class, 'ringkasan'])->name('ringkasan');

        // Log CMS Inner Circle: error dan perubahan di CMS Inner Circle saja (login gagal ada di Log CMS Artis).
        Route::prefix('/log')->name('log.')->group(function () {
            Route::get('/', [logController::class, 'index'])->name('index');
            Route::patch('/error/{id}', [logController::class, 'ubahError'])->whereNumber('id')->name('error.ubah')->middleware('throttle:admin-aksi-kecil');
            Route::delete('/error', [logController::class, 'bersihkanSelesai'])->name('error.bersihkan')->middleware('throttle:admin-aksi-kecil');
        });
        Route::get('/anggota', [adminController::class, 'anggota'])->name('anggota');
        Route::get('/anggota/analisis', [analisisAnggotaController::class, 'index'])->name('anggota.analisis');
        Route::get('/anggota/ekspor', [adminController::class, 'eksporAnggota'])->name('anggota.ekspor')->middleware('throttle:admin-aksi-kecil');
        // Tambah poin ke banyak anggota sekaligus: cari (JSON) lalu kirim.
        Route::get('/anggota/cari', [poinMassalController::class, 'cari'])->name('anggota.cari')->middleware('throttle:90,1,ic-cari-anggota');
        Route::post('/anggota/poin-massal', [poinMassalController::class, 'simpan'])->name('anggota.poin-massal')->middleware('throttle:admin-tulis');
        Route::get('/anggota/{id}', [adminController::class, 'detailAnggota'])->whereNumber('id')->name('anggota.detail');
        Route::post('/anggota/{id}/poin', [adminController::class, 'tambahPoin'])->whereNumber('id')->name('anggota.poin')->middleware('throttle:admin-tulis');
        Route::post('/anggota/{id}/poin/kurangi', [adminController::class, 'kurangiPoin'])->whereNumber('id')->name('anggota.kurangi')->middleware('throttle:admin-tulis');
        Route::patch('/anggota/{id}/nonaktifkan', [adminController::class, 'nonaktifkanAnggota'])->whereNumber('id')->name('anggota.nonaktifkan')->middleware('throttle:admin-tulis');
        Route::patch('/anggota/{id}/aktifkan', [adminController::class, 'aktifkanAnggota'])->whereNumber('id')->name('anggota.aktifkan')->middleware('throttle:admin-tulis');

        // Menu Acara dibagi dua: Pengaturan acara (/acara) dan Hari H (/acara/hari-h). /acara?acara=KODE dialihkan ke Hari H.
        Route::get('/acara', [acaraController::class, 'index'])->name('acara');
        Route::get('/acara/hari-h', [acaraHariHController::class, 'index'])->name('acara.harih');
        // Pemeriksaan (Fase 5B): pengajuan anggota yang GPS-nya gagal dan penanda check-in yang mencurigakan.
        Route::get('/acara/pemeriksaan', [acaraPemeriksaanController::class, 'index'])->name('acara.pemeriksaan');
        Route::get('/acara/pemeriksaan/{id}/foto', [acaraPemeriksaanController::class, 'foto'])->whereNumber('id')->name('acara.pemeriksaan.foto');
        Route::post('/acara/pemeriksaan/{id}/setujui', [acaraPemeriksaanController::class, 'setujui'])->whereNumber('id')->name('acara.pemeriksaan.setujui')->middleware('throttle:admin-tulis');
        Route::post('/acara/pemeriksaan/{id}/tolak', [acaraPemeriksaanController::class, 'tolak'])->whereNumber('id')->name('acara.pemeriksaan.tolak')->middleware('throttle:admin-tulis');
        Route::patch('/acara/penanda/{id}', [acaraPemeriksaanController::class, 'ubahPenanda'])->whereNumber('id')->name('acara.penanda.ubah')->middleware('throttle:admin-tulis');
        Route::patch('/acara/penanda/{id}/tarik', [acaraPemeriksaanController::class, 'tarikPoin'])->whereNumber('id')->name('acara.penanda.tarik')->middleware('throttle:admin-tulis');
        // Detail Hari H satu acara (Fase 4): ringkasan, yang hadir (GL gratis / beli tiket sendiri), ekspor CSV.
        Route::get('/acara/hari-h/{kode}', [acaraHariHController::class, 'detail'])->name('acara.harih.detail');
        // Panel undian GL satu acara (Fase 6B): antrean, pemenang, undi sekarang, tunda/lanjutkan, ekspor, tanda diterima tim Show.
        // Kelola GL: pantau semua GL (undian dan rebutan) di semua acara; tiap kartu menuju panel GL acaranya.
        Route::get('/acara/gl', [acaraGlController::class, 'kelola'])->name('acara.gl.kelola');
        Route::get('/acara/hari-h/{kode}/gl', [acaraGlController::class, 'index'])->name('acara.gl');
        Route::get('/acara/{kode}/gl/ekspor', [acaraGlController::class, 'ekspor'])->name('acara.gl.ekspor')->middleware('throttle:admin-aksi-kecil');
        Route::get('/acara/hari-h/{kode}/gl/vendor', [acaraGlController::class, 'vendor'])->name('acara.gl.vendor')->middleware('throttle:admin-aksi-kecil');
        Route::post('/acara/{kode}/gl/undi', [acaraGlController::class, 'undi'])->name('acara.gl.undi')->middleware('throttle:admin-tulis');
        Route::post('/acara/{kode}/gl/tunda', [acaraGlController::class, 'tunda'])->name('acara.gl.tunda')->middleware('throttle:admin-tulis');
        Route::post('/acara/{kode}/gl/lanjutkan', [acaraGlController::class, 'lanjutkan'])->name('acara.gl.lanjutkan')->middleware('throttle:admin-tulis');
        Route::post('/acara/{kode}/gl/diterima', [acaraGlController::class, 'diterima'])->name('acara.gl.diterima')->middleware('throttle:admin-tulis');
        Route::post('/acara', [acaraController::class, 'simpanAcara'])->name('acara.simpan')->middleware('throttle:admin-tulis');
        Route::post('/acara/impor', [acaraController::class, 'imporAcara'])->name('acara.impor')->middleware('throttle:admin-tulis');
        // Hapus sekaligus: acara yang disembunyikan, atau semua acara bulan lalu (yang sudah punya check-in dilewati).
        Route::post('/acara/hapus-massal/{jenis}', [acaraController::class, 'hapusMassal'])->where('jenis', 'tersembunyi|bulan-lalu')->name('acara.hapus-massal')->middleware('throttle:admin-tulis');
        // Fase 9: jadwal dari Bandsintown, dan perbaikan token QR yang tidak terbaca (APP_KEY berbeda).
        Route::post('/acara/rapikan-kembar', [acaraController::class, 'rapikanKembar'])->name('acara.rapikan-kembar')->middleware('throttle:admin-tulis');
        Route::post('/acara/sinkron-bandsintown', [acaraController::class, 'sinkronBandsintown'])->name('acara.bandsintown')->middleware('throttle:admin-bandsintown');
        Route::post('/acara/perbaiki-token', [acaraHariHController::class, 'perbaikiToken'])->name('acara.perbaiki')->middleware('throttle:admin-perbaiki-token');
        // Titik lokasi check-in per acara: simpan, hapus, dan cari dari alamat venue (JSON).
        Route::put('/acara/{kode}/lokasi', [acaraHariHController::class, 'simpanLokasi'])->name('acara.lokasi')->middleware('throttle:admin-tulis');
        Route::delete('/acara/{kode}/lokasi', [acaraHariHController::class, 'hapusLokasi'])->name('acara.lokasi.hapus')->middleware('throttle:admin-tulis');
        Route::post('/acara/{kode}/lokasi/cari', [acaraHariHController::class, 'cariLokasi'])->name('acara.lokasi.cari')->middleware('throttle:admin-tulis');
        // Saran alamat saat mengetik (autocomplete) di popup Atur acara; hanya membaca, jadi tidak dicatat sebagai aktivitas.
        Route::get('/acara/{kode}/lokasi/saran', [acaraHariHController::class, 'saranLokasi'])->name('acara.lokasi.saran')->middleware('throttle:admin-saran-alamat');
        // Halaman Atur acara (Fase 3): pengaturan lengkap satu acara, peta lokasi, dan sandi acara (dilihat atas permintaan).
        Route::get('/acara/{kode}/atur', [acaraController::class, 'atur'])->name('acara.atur');
        Route::put('/acara/{kode}/atur', [acaraController::class, 'simpanAtur'])->name('acara.atur.simpan')->middleware('throttle:admin-tulis');
        Route::patch('/acara/{kode}/tampil', [acaraController::class, 'ubahTampil'])->name('acara.tampil')->middleware('throttle:admin-tulis');
        Route::put('/acara/{kode}', [acaraController::class, 'ubahAcara'])->name('acara.ubah')->middleware('throttle:admin-tulis');
        Route::delete('/acara/{kode}', [acaraController::class, 'hapusAcara'])->name('acara.hapus')->middleware('throttle:admin-tulis');
        Route::post('/acara/{kode}/token', [acaraHariHController::class, 'tokenBaru'])->name('acara.token')->middleware('throttle:admin-tulis');
        Route::get('/acara/{kode}/qr', [acaraHariHController::class, 'unduhQr'])->name('acara.qr');
        Route::get('/acara/{kode}/kehadiran', [acaraHariHController::class, 'eksporKehadiran'])->name('acara.kehadiran')->middleware('throttle:admin-aksi-kecil');
        Route::get('/acara/{kode}/cetak', [acaraHariHController::class, 'cetakQr'])->name('acara.cetak');
        Route::get('/klaim', [adminController::class, 'klaim'])->name('klaim');
        Route::patch('/klaim/{id}', [adminController::class, 'ubahKlaim'])->whereNumber('id')->name('klaim.proses')->middleware('throttle:admin-tulis');
        Route::get('/hadiah', [adminController::class, 'hadiah'])->name('hadiah');
        Route::post('/hadiah', [adminController::class, 'simpanHadiah'])->name('hadiah.simpan')->middleware('throttle:admin-tulis');
        Route::put('/hadiah/{id}', [adminController::class, 'ubahHadiah'])->whereNumber('id')->name('hadiah.ubah')->middleware('throttle:admin-tulis');
        Route::patch('/hadiah/{id}/aktif', [adminController::class, 'aktifkanHadiah'])->whereNumber('id')->name('hadiah.aktif')->middleware('throttle:admin-aksi-kecil');
        // Fase 9: halaman Pengaduan (antrean + data pembanding) dan tindak lanjutnya.
        Route::get('/pengaduan', [pengaduanAdminController::class, 'index'])->name('pengaduan');
        Route::patch('/pengaduan/{id}', [pengaduanAdminController::class, 'proses'])->whereNumber('id')->name('pengaduan.proses')->middleware('throttle:admin-tulis');
        Route::get('/pengumuman', [adminController::class, 'pengumuman'])->name('pengumuman');
        Route::post('/pengumuman', [adminController::class, 'simpanPengumuman'])->name('pengumuman.simpan')->middleware('throttle:admin-tulis');
        Route::put('/pengumuman/{id}', [adminController::class, 'ubahPengumuman'])->whereNumber('id')->name('pengumuman.ubah')->middleware('throttle:admin-tulis');
        Route::patch('/pengumuman/{id}/aktif', [adminController::class, 'aktifkanPengumuman'])->whereNumber('id')->name('pengumuman.aktif')->middleware('throttle:admin-aksi-kecil');
        Route::delete('/pengumuman/{id}', [adminController::class, 'hapusPengumuman'])->whereNumber('id')->name('pengumuman.hapus')->middleware('throttle:admin-tulis');
        Route::get('/kenangan', [adminController::class, 'kenangan'])->name('kenangan');
        Route::delete('/kenangan/komentar/{id}', [adminController::class, 'hapusKomentar'])->whereNumber('id')->name('kenangan.komentar.hapus')->middleware('throttle:admin-tulis');
        Route::patch('/kenangan/{id}', [adminController::class, 'moderasiKenangan'])->whereNumber('id')->name('kenangan.moderasi')->middleware('throttle:admin-tulis');

        // Tab Konten: teks halaman anggota yang bisa diubah dari CMS (daftar kunci di config/ic_konten.php).
        // Halaman CMS Game: aturan angka + teks tab Game (pengantar, cara main, aturan, poin, papan skor).
        Route::get('/game', [kontenController::class, 'game'])->name('game');
        Route::get('/konten', [kontenController::class, 'index'])->name('konten');
        // Satu halaman per bagian (tab Konten tidak lagi satu halaman panjang). Daftar bagian: IcBagian.
        Route::get('/konten/bagian/{bagian}', [kontenController::class, 'bagian'])->where('bagian', '[a-z_-]+')->name('konten.bagian');
        Route::post('/konten/{grup}', [kontenController::class, 'simpan'])->where('grup', '[a-z_]+')->name('konten.simpan')->middleware('throttle:admin-tulis');
        Route::post('/konten/{grup}/reset/{kunci}', [kontenController::class, 'reset'])->where('grup', '[a-z_]+')->name('konten.reset')->middleware('throttle:admin-tulis');
        // Daftar berurutan di tab Konten (langkah, FAQ, poin teaser): tambah, ubah, urutkan, tampil/sembunyikan, hapus.
        // Tipe acara dan kategori kenangan yang bisa diubah dari CMS (IcPilihan).
        Route::prefix('/konten-pilihan')->name('konten.pilihan.')->group(function () {
            Route::put('/tipe/{kunci}', [kontenPilihanController::class, 'ubahTipe'])->where('kunci', '[a-z0-9_]+')->defaults('jenis', 'tipe')->name('tipe.ubah')->middleware('throttle:admin-tulis');
            Route::post('/tipe/{kunci}/bawaan', [kontenPilihanController::class, 'bawaanTipe'])->where('kunci', '[a-z0-9_]+')->name('tipe.bawaan')->middleware('throttle:admin-tulis');
            Route::post('/kategori', [kontenPilihanController::class, 'tambahKategori'])->defaults('jenis', 'kategori')->name('kategori.tambah')->middleware('throttle:admin-tulis');
            Route::put('/kategori/{kunci}', [kontenPilihanController::class, 'ubahKategori'])->where('kunci', '[a-z0-9_]+')->defaults('jenis', 'kategori')->name('kategori.ubah')->middleware('throttle:admin-tulis');
            Route::patch('/kategori/{kunci}/geser', [kontenPilihanController::class, 'geserKategori'])->where('kunci', '[a-z0-9_]+')->name('kategori.geser')->middleware('throttle:admin-aksi-kecil');
            Route::patch('/kategori/{kunci}/aktif', [kontenPilihanController::class, 'aktifKategori'])->where('kunci', '[a-z0-9_]+')->name('kategori.aktif')->middleware('throttle:admin-aksi-kecil');
            Route::post('/kategori/{kunci}/bawaan', [kontenPilihanController::class, 'bawaanKategori'])->where('kunci', '[a-z0-9_]+')->name('kategori.bawaan')->middleware('throttle:admin-tulis');
            Route::delete('/kategori/{kunci}', [kontenPilihanController::class, 'hapusKategori'])->where('kunci', '[a-z0-9_]+')->name('kategori.hapus')->middleware('throttle:admin-tulis');
        });

        // Aturan bawaan check-in (jendela, radius, akurasi): IcAturan.
        Route::post('/konten-aturan', [kontenAturanController::class, 'simpan'])->name('konten.aturan.simpan')->middleware('throttle:admin-tulis');
        Route::post('/konten-aturan/bawaan', [kontenAturanController::class, 'bawaan'])->name('konten.aturan.bawaan')->middleware('throttle:admin-tulis');
        Route::post('/konten-game', [kontenGameController::class, 'simpan'])->name('konten.game.simpan')->middleware('throttle:admin-tulis');
        Route::post('/konten-game/bawaan', [kontenGameController::class, 'bawaan'])->name('konten.game.bawaan')->middleware('throttle:admin-tulis');

        // Kebijakan privasi (/privasi): IcPrivasi.
        Route::post('/konten-privasi', [kontenPrivasiController::class, 'simpan'])->name('konten.privasi.simpan')->middleware('throttle:admin-tulis');
        Route::post('/konten-privasi/bawaan', [kontenPrivasiController::class, 'bawaan'])->name('konten.privasi.bawaan')->middleware('throttle:admin-tulis');

        // Tampilan dan merek (nama program, warna, logo): IcTampilan.
        Route::post('/konten-tampilan', [kontenTampilanController::class, 'simpan'])->name('konten.tampilan.simpan')->middleware('throttle:admin-tulis');
        Route::post('/konten-tampilan/bawaan', [kontenTampilanController::class, 'bawaan'])->name('konten.tampilan.bawaan')->middleware('throttle:admin-tulis');

        Route::prefix('/konten-daftar/{daftar}')->where(['daftar' => '[a-z_]+'])->name('konten.item.')->group(function () {
            Route::post('/', [kontenDaftarController::class, 'tambah'])->name('tambah')->middleware('throttle:admin-tulis');
            Route::post('/bawaan', [kontenDaftarController::class, 'bawaan'])->name('bawaan')->middleware('throttle:admin-tulis');
            Route::put('/{id}', [kontenDaftarController::class, 'ubah'])->whereNumber('id')->name('ubah')->middleware('throttle:admin-tulis');
            Route::patch('/{id}/geser', [kontenDaftarController::class, 'geser'])->whereNumber('id')->name('geser')->middleware('throttle:admin-aksi-kecil');
            Route::patch('/{id}/aktif', [kontenDaftarController::class, 'aktif'])->whereNumber('id')->name('aktif')->middleware('throttle:admin-aksi-kecil');
            Route::delete('/{id}', [kontenDaftarController::class, 'hapus'])->whereNumber('id')->name('hapus')->middleware('throttle:admin-tulis');
        });

        // Fase 9: format email notifikasi, pratinjau, dan email tes.
        Route::get('/email', [emailAdminController::class, 'index'])->name('email');
        Route::get('/email/pratinjau/{jenis}', [emailAdminController::class, 'pratinjau'])->where('jenis', '[a-z-]+')->name('email.pratinjau');
        Route::post('/email/tes', [emailAdminController::class, 'tes'])->name('email.tes')->middleware('throttle:admin-email-tes');
        // Fase 7: subjek dan paragraf pembuka tiap jenis email.
        Route::post('/email/{jenis}/teks', [emailAdminController::class, 'simpanTeks'])->where('jenis', '[a-z-]+')->name('email.teks')->middleware('throttle:admin-tulis');
        Route::post('/email/{jenis}/teks/bawaan', [emailAdminController::class, 'kembalikanTeks'])->where('jenis', '[a-z-]+')->name('email.teks.bawaan')->middleware('throttle:admin-tulis');
    });

    Route::prefix('/color_pages')->group(function () {
        Route::get('/', [dashboardController::class, 'colorPages'])->name('color_pages.index');
        Route::post('/', [dashboardController::class, 'updateColorPages'])->name('color_pages.update')->middleware('throttle:admin-tulis');
    });

    Route::prefix('/profile')->group(function () {
        Route::get('/', [profileController::class, 'profile'])->name('dashboard.profile');

        Route::post('/tambahStatistik', [profileController::class, 'tambahStatistik'])->name('statistik.tambah')->middleware('throttle:admin-tulis');
        Route::delete('/hapusStatistik/{id}', [profileController::class, 'hapusStatistik'])->name('statistik.hapus')->middleware('throttle:admin-tulis');
        Route::put('/updateStatistik/{id}', [profileController::class, 'updateStatistik'])->name('statistik.update')->middleware('throttle:admin-tulis');

        Route::post('/tambahHighlight', [profileController::class, 'tambahHighlight'])->name('highlight.tambah')->middleware('throttle:admin-tulis');
        Route::delete('/hapusHighlight/{id}', [profileController::class, 'hapusHighlight'])->name('highlight.hapus')->middleware('throttle:admin-tulis');
        Route::put('/updateHighlight/{id}', [profileController::class, 'updateHighlight'])->name('highlight.update')->middleware('throttle:admin-tulis');

        // Fase 6 — Profile (backend). UI form kiri/preview kanan menyusul di langkah 2.
        Route::post('/hero', [profileController::class, 'simpanHero'])->name('hero.simpan')->middleware('throttle:admin-tulis');

        Route::post('/bio', [profileController::class, 'simpanBio'])->name('bio.simpan')->middleware('throttle:admin-tulis');

        Route::post('/tambahGenre', [profileController::class, 'tambahGenre'])->name('genre.tambah')->middleware('throttle:admin-tulis');
        Route::delete('/hapusGenre/{id}', [profileController::class, 'hapusGenre'])->name('genre.hapus')->middleware('throttle:admin-tulis');
        Route::put('/updateGenre/{id}', [profileController::class, 'updateGenre'])->name('genre.update')->middleware('throttle:admin-tulis');

        Route::post('/tambahCollab', [profileController::class, 'tambahCollab'])->name('collab.tambah')->middleware('throttle:admin-tulis');
        Route::delete('/hapusCollab/{id}', [profileController::class, 'hapusCollab'])->name('collab.hapus')->middleware('throttle:admin-tulis');
        Route::put('/updateCollab/{id}', [profileController::class, 'updateCollab'])->name('collab.update')->middleware('throttle:admin-tulis');

        Route::post('/tambahMediaCoverage', [profileController::class, 'tambahMediaCoverage'])->name('media_coverage.tambah')->middleware('throttle:admin-tulis');
        Route::delete('/hapusMediaCoverage/{id}', [profileController::class, 'hapusMediaCoverage'])->name('media_coverage.hapus')->middleware('throttle:admin-tulis');
        Route::put('/updateMediaCoverage/{id}', [profileController::class, 'updateMediaCoverage'])->name('media_coverage.update')->middleware('throttle:admin-tulis');

        Route::post('/tambahBooking', [profileController::class, 'tambahBooking'])->name('booking.tambah')->middleware('throttle:admin-tulis');
        Route::delete('/hapusBooking/{id}', [profileController::class, 'hapusBooking'])->name('booking.hapus')->middleware('throttle:admin-tulis');
        Route::put('/updateBooking/{id}', [profileController::class, 'updateBooking'])->name('booking.update')->middleware('throttle:admin-tulis');

        Route::post('/tambahMediaSosial', [profileController::class, 'tambahMediaSosial'])->name('media_sosial.tambah')->middleware('throttle:admin-tulis');
        Route::delete('/hapusMediaSosial/{id}', [profileController::class, 'hapusMediaSosial'])->name('media_sosial.hapus')->middleware('throttle:admin-tulis');
        Route::put('/updateMediaSosial/{id}', [profileController::class, 'updateMediaSosial'])->name('media_sosial.update')->middleware('throttle:admin-tulis');
    });

    Route::prefix('/banner')->group(function () {
        Route::get('/', [dashboardController::class, 'banner'])->name('banner');
        Route::post('/tambahBanner', [dashboardController::class, 'tambahBanner'])->name('banner.tambah')->middleware('throttle:admin-tulis');
        Route::delete('/hapusBanner/{id}', [dashboardController::class, 'hapusBanner'])->name('banner.hapus')->middleware('throttle:admin-tulis');
        Route::put('/updateBanner/{id}', [dashboardController::class, 'updateBanner'])->name('banner.update')->middleware('throttle:admin-tulis');
        Route::patch('/urutan/{id}', [urutanController::class, 'geser'])->whereNumber('id')->defaults('modul', 'banner')->name('banner.urutan')->middleware('throttle:admin-aksi-kecil');
    });

    Route::prefix('/headers')->group(function () {
        Route::get('/', [dashboardController::class, 'headers'])->name('headers');
        Route::post('/tambahHeaders', [dashboardController::class, 'tambahHeaders'])->name('headers.tambah')->middleware('throttle:admin-tulis');
        Route::delete('/hapusHeaders/{id}', [dashboardController::class, 'hapusHeaders'])->name('headers.hapus')->middleware('throttle:admin-tulis');
        Route::put('/updateHeaders/{id}', [dashboardController::class, 'updateHeaders'])->name('headers.update')->middleware('throttle:admin-tulis');
        Route::patch('/urutan/{id}', [urutanController::class, 'geser'])->whereNumber('id')->defaults('modul', 'headers')->name('headers.urutan')->middleware('throttle:admin-aksi-kecil');
    });

    Route::prefix('/albums')->group(function () {
        Route::get('/', [dashboardController::class, 'albums'])->name('albums');
        Route::post('/tambahAlbums', [dashboardController::class, 'tambahAlbums'])->name('albums.tambah')->middleware('throttle:admin-tulis');
        Route::delete('/hapusAlbums/{id}', [dashboardController::class, 'hapusAlbums'])->name('albums.hapus')->middleware('throttle:admin-tulis');
        Route::put('/updateAlbums/{id}', [dashboardController::class, 'updateAlbums'])->name('albums.update')->middleware('throttle:admin-tulis');
        Route::patch('/urutan/{id}', [urutanController::class, 'geser'])->whereNumber('id')->defaults('modul', 'albums')->name('albums.urutan')->middleware('throttle:admin-aksi-kecil');
    });

    Route::prefix('/news')->group(function () {
        Route::get('/', [dashboardController::class, 'news'])->name('news');
        Route::post('/tambahnews', [dashboardController::class, 'tambahnews'])->name('news.tambah')->middleware('throttle:admin-tulis');
        Route::delete('/hapusnews/{id}', [dashboardController::class, 'hapusnews'])->name('news.hapus')->middleware('throttle:admin-tulis');
        Route::put('/updatenews/{id}', [dashboardController::class, 'updatenews'])->name('news.update')->middleware('throttle:admin-tulis');
    });

    Route::prefix('/merchandise')->group(function () {
        Route::get('/', [dashboardController::class, 'merchandise'])->name('merchandise');
        Route::post('/tambahMerchandise', [dashboardController::class, 'tambahMerchandise'])->name('merchandise.tambah')->middleware('throttle:admin-tulis');
        Route::delete('/hapusMerchandise/{id}', [dashboardController::class, 'hapusMerchandise'])->name('merchandise.hapus')->middleware('throttle:admin-tulis');
        Route::put('/updateMerchandise/{id}', [dashboardController::class, 'updateMerchandise'])->name('merchandise.update')->middleware('throttle:admin-tulis');
        Route::patch('/urutan/{id}', [urutanController::class, 'geser'])->whereNumber('id')->defaults('modul', 'merchandise')->name('merchandise.urutan')->middleware('throttle:admin-aksi-kecil');
    });
});