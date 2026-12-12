<?php

namespace App\Providers;

use App\Models\ic_memory;
use App\Policies\MemoryPolicy;
use App\Support\CachePublik;
use App\View\Composers\FooterProfileComposer;
use App\View\Composers\NavbarCmsIcComposer;
use App\View\Composers\NavbarPublikComposer;
use App\View\Composers\ThemeColorComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Fungsi bantu view (ic_teks, ic_daftar); IcKonten satu per permintaan supaya cache dibaca sekali.
        require_once app_path('Support/helpers.php');
        $this->app->singleton(\App\Services\InnerCircle\IcKonten::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($proxies = config('app.trusted_proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // Pesan bawaan untuk batas panjang teks (isian CMS yang belum punya pesan sendiri). Nama isian diambil dari
        // nama field; pesan khusus per isian di controller tetap diutamakan.
        app('translator')->addLines([
            'validation.max.string' => ':Attribute terlalu panjang (maksimal :max karakter).',
            'validation.string' => ':Attribute harus berupa teks.',
        ], 'en');

        View::composer(
            ['layouts.site', 'partials.site.navbar', 'partials.site.footer'],
            ThemeColorComposer::class
        );

        View::composer('partials.site.footer', FooterProfileComposer::class);

        // Sidebar CMS Inner Circle: angka penanda perlu ditinjau selalu tersedia di halaman CMS mana pun.
        View::composer('partials.cms.navbar', NavbarCmsIcComposer::class);

        // Navbar publik: link News hanya tampil bila ada berita.
        View::composer('partials.site.navbar', NavbarPublikComposer::class);

        // Nama model huruf kecil (ic_memory) tidak ditemukan penemuan otomatis policy, jadi didaftarkan manual.
        Gate::policy(ic_memory::class, MemoryPolicy::class);
        Gate::policy(\App\Models\ic_memory_comment::class, MemoryPolicy::class);

        // Setiap email yang terkirim dihitung ke anggaran harian bersama (lihat AnggaranEmail).
        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Mail\Events\MessageSent::class,
            fn(\Illuminate\Mail\Events\MessageSent $e) => \App\Services\AnggaranEmail::dariEvent($e),
        );

        // Cache halaman publik (lihat CachePublik) dibuang otomatis begitu data yang tampil di Home, Profile, footer,
        // atau tema disimpan/dihapus lewat model. Model baru yang tampil di halaman publik: tambahkan ke daftar ini.
        foreach (
            [
                \App\Models\albums::class,
                \App\Models\banner::class,
                \App\Models\header::class,
                \App\Models\news::class,
                \App\Models\merchandise::class,
                \App\Models\color_pages::class,
                \App\Models\statistik::class,
                \App\Models\highlight::class,
                \App\Models\profile_hero::class,
                \App\Models\genre::class,
                \App\Models\bio::class,
                \App\Models\collab::class,
                \App\Models\media_coverage::class,
                \App\Models\booking::class,
                \App\Models\media_sosial::class,
            ] as $model
        ) {
            $model::saved(fn() => CachePublik::lupakan());
            $model::deleted(fn() => CachePublik::lupakan());
        }

        // Masuk anggota: dibatasi per EMAIL+IP (tebak sandi satu akun) dan per IP yang longgar, karena penonton satu
        // venue sering berbagi IP (Wi-Fi/CGNAT) dan tidak boleh saling mengunci.
        // Laporan pelanggaran CSP dari browser: longgar untuk pengunjung biasa, cukup ketat untuk penyalahgunaan.
        RateLimiter::for('csp-report', fn(Request $request) => Limit::perMinute(20)->by('csp:' . $request->ip()));

        RateLimiter::for('ic-masuk', function (Request $request) {
            $email = mb_strtolower(trim((string) $request->input('email')));
            $galat = fn() => back()
                ->withErrors(['email' => 'Terlalu banyak percobaan masuk. Tunggu semenit lalu coba lagi.'])
                ->onlyInput('email');

            return [
                Limit::perMinute(5)->by('masuk:' . sha1($email . '|' . $request->ip()))->response($galat),
                Limit::perMinute(60)->by('masuk-ip:' . $request->ip())->response($galat),
            ];
        });

        // Login admin CMS: dibatasi per USERNAME+IP (menebak sandi satu akun) dan per IP (mencoba banyak username).
        // Dipisah dari `throttle:N,M` bawaan, yang berbagi satu penghitung per IP dengan semua rute lain.
        RateLimiter::for('admin-login', function (Request $request) {
            $username = mb_strtolower(trim((string) $request->input('username')));
            $galat = fn() => back()
                ->withErrors(['login' => 'Terlalu banyak percobaan masuk. Tunggu semenit lalu coba lagi.'])
                ->onlyInput('username');

            return [
                Limit::perMinute(5)->by('admin-login:' . sha1($username . '|' . $request->ip()))->response($galat),
                Limit::perMinute(10)->by('admin-login-ip:' . $request->ip())->response($galat),
            ];
        });

        // Kirim ulang email verifikasi per ANGGOTA, per menit dan per hari. Kunci kedua batas sengaja berbeda: dua batas
        // dengan kunci sama dalam satu pembatas berbagi satu penghitung, sehingga batas hariannya tidak pernah berlaku.
        RateLimiter::for('ic-verifikasi', function (Request $request) {
            $id = Auth::guard('member')->id();
            $kunci = $id ? 'member:' . $id : 'ip:' . $request->ip();
            $galat = fn() => redirect()
                ->route('ic.hadiah')
                ->with('ic_toast_galat', 'Terlalu banyak permintaan email verifikasi. Tunggu sebentar lalu coba lagi.');

            return [
                Limit::perMinute((int) config('inner_circle.batas_verifikasi_per_menit', 2))->by('menit:' . $kunci)->response($galat),
                Limit::perDay((int) config('inner_circle.batas_verifikasi_per_hari', 10))->by('hari:' . $kunci)->response($galat),
            ];
        });

        // Hapus akun per ANGGOTA: pemeriksaan kata sandi di sini tidak boleh dipakai untuk menebak sandi.
        RateLimiter::for('ic-akun', fn(Request $request) => Limit::perMinute(5)->by('akun:' . (Auth::guard('member')->id() ?? $request->ip())));

        // Login admin dengan kode OTP email. Dipisah dari throttle bawaan (yang berbagi satu penghitung per IP untuk semua
        // rute) supaya memasukkan kode, mengirim ulang, dan login tidak saling menghabiskan jatah.
        RateLimiter::for('admin-otp', fn(Request $request) => Limit::perMinute(10)->by('admin-otp:' . $request->ip()));
        RateLimiter::for('admin-otp-ulang', fn(Request $request) => Limit::perMinute(3)->by('admin-otp-ulang:' . $request->ip()));

        // Aksi tulis di dashboard (tambah/ubah/hapus/simpan): jatah PER ADMIN (+ IP). `throttle:10,1` bawaan Laravel
        // berbagi satu penghitung per IP untuk SEMUA rute yang memakainya, jadi tim admin di satu kantor/Wi-Fi saling
        // menghabiskan jatah dan tiap rute baru ikut memakan jatah rute lain.
        RateLimiter::for('admin-tulis', fn(Request $request) => Limit::perMinute(30)->by('admin-tulis:' . sha1((string) $request->session()->get('user', 'tamu') . '|' . $request->ip())));

        // Aksi berat/berbiaya di dashboard punya penghitung sendiri-sendiri supaya tidak saling mengunci.
        // Saran alamat saat mengetik: banyak permintaan kecil (JS menunggu jeda mengetik dulu), dibatasi per admin.
        RateLimiter::for('admin-saran-alamat', fn(Request $request) => Limit::perMinute(60)->by('admin-saran-alamat:' . sha1((string) $request->session()->get('user', 'tamu') . '|' . $request->ip())));
        RateLimiter::for('admin-bandsintown', fn(Request $request) => Limit::perMinute(3)->by('admin-bandsintown:' . sha1((string) $request->session()->get('user', 'tamu') . '|' . $request->ip())));
        RateLimiter::for('admin-email-tes', fn(Request $request) => Limit::perMinute(5)->by('admin-email-tes:' . sha1((string) $request->session()->get('user', 'tamu') . '|' . $request->ip())));
        RateLimiter::for('admin-perbaiki-token', fn(Request $request) => Limit::perMinute(5)->by('admin-perbaiki-token:' . sha1((string) $request->session()->get('user', 'tamu') . '|' . $request->ip())));

        // Hapus kenangan sendiri (anggota): per ANGGOTA, bukan per IP, karena penonton satu venue sering berbagi IP.
        RateLimiter::for('ic-hapus-kenangan', fn(Request $request) => Limit::perMinute(30)->by('hapus-kenangan:' . (Auth::guard('member')->id() ?? $request->ip())));

        // Aksi kecil di dashboard (tampil/sembunyikan, tandai error selesai): jatah sendiri per IP.
        RateLimiter::for('admin-aksi-kecil', fn(Request $request) => Limit::perMinute(30)->by('admin-aksi-kecil:' . $request->ip()));

        // Lupa kata sandi: per EMAIL (cegah membanjiri kotak masuk orang lain) dan per IP. Hitungannya sama untuk email
        // terdaftar maupun tidak, jadi pembatasan tidak membocorkan apakah sebuah email punya akun.
        // Ditambah batas HARIAN GLOBAL (semua pengunjung digabung): penyerang yang berganti-ganti email dan IP tidak
        // lagi bisa menghabiskan kuota kirim email hosting atau merusak reputasi pengirim. Diletakkan paling akhir
        // supaya permintaan yang sudah ditolak batas per email/IP tidak ikut menghabiskan kuota global.
        RateLimiter::for('ic-lupa', function (Request $request) {
            $email = mb_strtolower(trim((string) $request->input('email')));
            $galat = fn() => back()
                ->withErrors(['email' => 'Terlalu banyak permintaan. Tunggu beberapa saat lalu coba lagi.'])
                ->onlyInput('email');
            $galatHarian = fn() => back()
                ->withErrors(['email' => 'Atur ulang kata sandi sedang padat hari ini. Coba lagi besok, atau hubungi tim WSM.'])
                ->onlyInput('email');

            return [
                Limit::perMinute(3)->by('lupa:' . sha1($email . '|' . $request->ip()))->response($galat),
                Limit::perHour(5)->by('lupa-email:' . sha1($email))->response($galat),
                Limit::perMinute(30)->by('lupa-ip:' . $request->ip())->response($galat),
                Limit::perDay(100)->by('lupa-global')->response($galatHarian),
            ];
        });

        // Menyimpan kata sandi baru dari tautan email, per IP.
        RateLimiter::for('ic-atur', fn(Request $request) => Limit::perMinute(10)->by('atur:' . $request->ip()));

        // Alur Google (mulai + callback) per IP, longgar karena penonton satu venue berbagi IP.
        RateLimiter::for('ic-google', fn(Request $request) => Limit::perMinute(60)->by('google:' . $request->ip()));

        // Daftar anggota per IP, longgar untuk keramaian satu venue tapi tetap menahan skrip pembuat akun massal.
        RateLimiter::for('ic-daftar', function (Request $request) {
            return Limit::perMinute(30)->by('daftar:' . $request->ip())->response(
                fn() => back()
                    ->withErrors(['email' => 'Terlalu banyak pendaftaran dari jaringan ini. Tunggu semenit lalu coba lagi.'])
                    ->withInput($request->except(['sandi', 'sandi_confirmation']))
            );
        });

        // Check-in Inner Circle dibatasi per ANGGOTA, bukan per IP: penonton satu venue sering berbagi IP.
        // Ikut/keluar antrean GL: cukup longgar untuk salah ketuk, cukup ketat untuk menahan tombol yang dipencet berulang.
        RateLimiter::for('ic-gl', function (Request $request) {
            $id = Auth::guard('member')->id();

            return Limit::perMinute(20)
                ->by($id ? 'member:' . $id : 'ip:' . $request->ip())
                ->response(fn() => back()->with('ic_toast_galat', 'Terlalu sering mengubah antrean GL. Tunggu sebentar lalu coba lagi.'));
        });

        // Pengajuan pemeriksaan kehadiran (Fase 5B): per anggota, cukup longgar untuk salah ketuk.
        RateLimiter::for('ic-pemeriksaan', function (Request $request) {
            $id = Auth::guard('member')->id();

            return Limit::perMinute((int) config('inner_circle.pemeriksaan.batas_per_menit', 5))
                ->by($id ? 'member:' . $id : 'ip:' . $request->ip())
                ->response(fn() => back()->with('ic_toast_galat', 'Terlalu sering mengajukan. Tunggu sebentar lalu coba lagi.'));
        });

        // Game (mulai + selesai): per ANGGOTA. Jatah ronde harian dijaga GameService; ini hanya menahan banjir permintaan.
        RateLimiter::for('ic-game', fn(Request $request) => Limit::perMinute(12)->by('game:' . (Auth::guard('member')->id() ?? $request->ip())));

        RateLimiter::for('ic-checkin', function (Request $request) {
            $id = Auth::guard('member')->id();

            return Limit::perMinute((int) config('inner_circle.batas_checkin_per_menit', 8))
                ->by($id ? 'member:' . $id : 'ip:' . $request->ip())
                ->response(fn() => redirect()
                    ->route('ic.checkin')
                    ->withErrors(['kode' => 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.']));
        });

        // Pengajuan hadiah juga per ANGGOTA: cukup longgar untuk salah klik, cukup ketat untuk skrip.
        RateLimiter::for('ic-klaim', function (Request $request) {
            $id = Auth::guard('member')->id();

            return Limit::perMinute((int) config('inner_circle.batas_klaim_per_menit', 6))
                ->by($id ? 'member:' . $id : 'ip:' . $request->ip())
                ->response(fn() => redirect()
                    ->route('ic.hadiah')
                    ->with('ic_toast_galat', 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.'));
        });

        // Pengaduan anggota (Fase 9): per ANGGOTA per menit. Batas per hari dicek PengaduanService dari database.
        RateLimiter::for('ic-pengaduan', function (Request $request) {
            $id = Auth::guard('member')->id();

            return Limit::perMinute((int) config('inner_circle.pengaduan.batas_per_menit', 3))
                ->by($id ? 'member:' . $id : 'ip:' . $request->ip())
                ->response(fn() => redirect()
                    ->route('ic.pengaduan')
                    ->with('ic_toast_galat', 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.'));
        });

        // Unggah kenangan: per menit (salah klik, skrip) dan per hari (spam galeri). Per ANGGOTA, bukan per IP. Kunci keduanya HARUS berbeda: kunci sama membuat dua batas berbagi satu penghitung.
        RateLimiter::for('ic-kenangan', function (Request $request) {
            $id = Auth::guard('member')->id();
            $kunci = $id ? 'member:' . $id : 'ip:' . $request->ip();
            $galat = fn() => back()->with('ic_toast_galat', 'Terlalu banyak unggahan. Tunggu sebentar lalu coba lagi.');

            return [
                Limit::perMinute((int) config('inner_circle.batas_kenangan_per_menit', 4))->by('menit:' . $kunci)->response($galat),
                Limit::perDay((int) config('inner_circle.batas_kenangan_per_hari', 20))->by('hari:' . $kunci)
                    ->response(fn() => back()->with('ic_toast_galat', 'Batas unggahan hari ini sudah tercapai. Coba lagi besok.')),
            ];
        });

        // Komentar kenangan: per ANGGOTA, kunci menit dan hari dibedakan (satu kunci = satu penghitung).
        RateLimiter::for('ic-komentar', function (Request $request) {
            $id = Auth::guard('member')->id();
            $kunci = $id ? 'member:' . $id : 'ip:' . $request->ip();

            return [
                Limit::perMinute((int) config('inner_circle.batas_komentar_per_menit', 6))->by('komentar-menit:' . $kunci)
                    ->response(fn() => back()->withInput()->with('ic_toast_galat', 'Terlalu banyak komentar. Tunggu sebentar lalu coba lagi.')),
                Limit::perDay((int) config('inner_circle.batas_komentar_per_hari', 60))->by('komentar-hari:' . $kunci)
                    ->response(fn() => back()->withInput()->with('ic_toast_galat', 'Batas komentar hari ini sudah tercapai. Coba lagi besok.')),
            ];
        });

        // Suka dipakai lewat fetch (JSON): batas yang longgar, cukup untuk mencegah skrip. Lewat batas = 429 JSON.
        RateLimiter::for('ic-suka', function (Request $request) {
            $id = Auth::guard('member')->id();

            return Limit::perMinute((int) config('inner_circle.batas_suka_per_menit', 60))
                ->by($id ? 'member:' . $id : 'ip:' . $request->ip());
        });

        // Ganti atau hapus foto profil: pemrosesan gambar paling berat di area anggota.
        RateLimiter::for('ic-foto', function (Request $request) {
            $id = Auth::guard('member')->id();

            return Limit::perMinute((int) config('inner_circle.batas_foto_per_menit', 6))
                ->by($id ? 'member:' . $id : 'ip:' . $request->ip())
                ->response(fn() => redirect()
                    ->route('ic.profil')
                    ->with('ic_toast_galat', 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.'));
        });
    }
}