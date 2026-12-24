<?php

namespace App\Services;

use App\Models\log_error;
use App\Support\AreaLog;
use Throwable;

/**
 * Menyimpan laporan pelanggaran Content-Security-Policy ke tabel log_errors (halaman Log di dashboard), supaya
 * terlihat tanpa membuka berkas log di server. Laporan yang sama (aturan + sumber yang dilaporkan) digabung jadi
 * satu baris dengan penghitung. Tidak mengirim email, dan TIDAK PERNAH melempar galat.
 *
 * Data dari browser tidak dipercaya: semua bidang dipotong, query string dan fragmen dibuang (bisa memuat token),
 * dan laporan dari ekstensi browser (sumber derau terbesar) diabaikan.
 */
class CspLaporanService
{
    private const DIABAIKAN = ['chrome-extension', 'moz-extension', 'safari-extension', 'safari-web-extension', 'ms-browser-extension', 'about', 'resource', 'chrome', 'webviewprogressproxy', 'android-webview-video-poster'];

    /**
     * Sumber yang disuntikkan browser pengunjung saat fitur terjemahan otomatis (Google Translate di Chrome dan
     * sejenisnya) menerjemahkan halaman: skrip inline browser menambahkan stylesheet dari www.gstatic.com atau
     * translate.googleapis.com. Situs ini tidak pernah memuatnya sendiri, dan pengunjung tidak bisa berbuat apa-apa,
     * jadi laporannya hanya menjadi derau di halaman Log. Hanya jalur terjemahan yang diabaikan; gstatic.com untuk
     * keperluan lain tetap dilaporkan.
     */
    private const HOST_TERJEMAHAN = ['translate.googleapis.com', 'translate.google.com', 'translate-pa.googleapis.com'];

    /**
     * Host skrip yang disuntikkan aplikasi bawaan HP (browser dalam aplikasi Instagram/Facebook) ke halaman yang dibuka dari
     * tautan di aplikasi itu: connect.facebook.net/<bahasa>/iab*.js. Situs ini tidak memuat apa pun dari host tersebut
     * (dijaga tes CspTest), jadi laporannya pasti bukan dari kode kita dan tidak bisa diperbaiki dari sisi server.
     */
    private const HOST_APLIKASI_BAWAAN = ['connect.facebook.net'];

    /** @param array<string, mixed> $laporan bidang CSP (document-uri, effective-directive, blocked-uri, ...) */
    public function catat(array $laporan, ?string $ip = null): void
    {
        try {
            $direktif = $this->direktif($laporan);
            if ($this->dariTerjemahanBrowser((string) ($laporan['blocked-uri'] ?? '')) || $this->derauPerangkatPengunjung($laporan)) {
                return;
            }

            $diblokir = $this->diblokir((string) ($laporan['blocked-uri'] ?? ''));
            if ($diblokir === null) {
                return;
            }

            $halaman = $this->jalur((string) ($laporan['document-uri'] ?? ''));
            $area = AreaLog::dariUrl($halaman);
            $fingerprint = AreaLog::sidikJari('csp|' . $direktif . '|' . $diblokir, $area);
            $sekarang = now();
            $disposisi = ($laporan['disposition'] ?? 'report') === 'enforce' ? 'diblokir' : 'hanya dilaporkan';

            $sumber = $this->jalur((string) ($laporan['source-file'] ?? ''), true);
            $baris = (int) ($laporan['line-number'] ?? 0);

            $data = [
                'area' => $area,
                'pesan' => "CSP {$direktif}: {$diblokir} ({$disposisi}) di halaman {$halaman}",
                'url' => mb_substr($halaman, 0, 500),
                'metode' => 'CSP',
                'ip' => $ip,
                'pengguna' => null,
                'terakhir_pada' => $sekarang,
            ];

            $ada = log_error::query()->where('fingerprint', $fingerprint)->first();
            if ($ada) {
                $ada->update($data + ['jumlah' => $ada->jumlah + 1, 'selesai' => false]);

                return;
            }

            $maks = (int) config('keamanan.csp.laporan_maks', 300);
            if (log_error::query()->where('kelas', 'like', 'CSP:%')->count() >= $maks) {
                return;
            }

            log_error::create($data + [
                'fingerprint' => $fingerprint,
                'kelas' => 'CSP:' . $direktif,
                'lokasi' => mb_substr($diblokir . ($sumber !== '' ? " (dari {$sumber}" . ($baris > 0 ? ":{$baris}" : '') . ')' : ''), 0, 255),
                'jejak' => null,
                'jumlah' => 1,
                'selesai' => false,
                'pertama_pada' => $sekarang,
            ]);

            if (random_int(1, 40) === 1) {
                log_error::query()
                    ->where('kelas', 'like', 'CSP:%')
                    ->where('terakhir_pada', '<', now()->subDays((int) config('log_admin.simpan_error_hari', 90)))
                    ->delete();
            }
        } catch (Throwable) {
            // Sengaja diam: laporan CSP tidak boleh membuat halaman atau database bermasalah.
        }
    }

    private function direktif(array $laporan): string
    {
        $nama = (string) ($laporan['effective-directive'] ?? '');
        if ($nama === '') {
            $nama = strtok((string) ($laporan['violated-directive'] ?? ''), ' ') ?: '';
        }
        $nama = strtolower($nama);

        return preg_match('/^[a-z-]{3,40}$/', $nama) ? $nama : 'tidak-diketahui';
    }

    /** Benar bila sumber yang dilaporkan adalah aset fitur terjemahan browser (lihat HOST_TERJEMAHAN). */
    private function dariTerjemahanBrowser(string $uri): bool
    {
        $bagian = parse_url(trim($uri));
        if ($bagian === false || ! in_array(strtolower((string) ($bagian['scheme'] ?? '')), ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower((string) ($bagian['host'] ?? ''));
        if (in_array($host, self::HOST_TERJEMAHAN, true)) {
            return true;
        }

        return $host === 'www.gstatic.com' && str_starts_with((string) ($bagian['path'] ?? ''), '/_/translate_http/');
    }

    /**
     * Laporan yang berasal dari perangkat pengunjung, bukan dari kode situs: (1) skrip ekstensi browser (berkas
     * sumbernya chrome-extension:// dan sejenisnya), (2) skrip yang disuntikkan browser dalam aplikasi Instagram/Facebook
     * (lihat HOST_APLIKASI_BAWAAN), (3) eval tanpa berkas sumber sama sekali: kode situs selalu punya berkas sumber
     * (halamannya sendiri atau alamat skripnya), sedangkan eval dari skrip yang disuntikkan lewat evaluateJavaScript
     * (WebView HP) atau ekstensi tidak. eval dengan berkas sumber tetap dilaporkan lengkap dengan asalnya.
     */
    private function derauPerangkatPengunjung(array $laporan): bool
    {
        $sumber = trim((string) ($laporan['source-file'] ?? ''));
        $skemaSumber = strtolower((string) parse_url($sumber, PHP_URL_SCHEME));
        if ($skemaSumber !== '' && in_array($skemaSumber, self::DIABAIKAN, true)) {
            return true;
        }

        $diblokir = trim((string) ($laporan['blocked-uri'] ?? ''));
        $host = strtolower((string) parse_url($diblokir, PHP_URL_HOST));
        if ($host !== '' && (in_array($host, self::HOST_APLIKASI_BAWAAN, true) || str_ends_with($host, '.ucweb.com'))) {
            return true;
        }

        return $diblokir === 'eval' && $sumber === '' && (int) ($laporan['line-number'] ?? 0) === 0;
    }

    /** Host (untuk URL http/https) atau kata kunci (inline, eval, data, blob). Null bila harus diabaikan. */
    private function diblokir(string $uri): ?string
    {
        $uri = trim($uri);
        if ($uri === '' || in_array($uri, ['inline', 'eval', 'data', 'blob', 'self'], true)) {
            return $uri === '' ? 'tidak-diketahui' : $uri;
        }

        $skema = strtolower((string) parse_url($uri, PHP_URL_SCHEME));
        if (in_array($skema, self::DIABAIKAN, true)) {
            return null;
        }
        if (in_array($skema, ['http', 'https', 'ws', 'wss'], true)) {
            $host = strtolower((string) parse_url($uri, PHP_URL_HOST));

            return $host !== '' ? mb_substr($host, 0, 120) : 'tidak-diketahui';
        }

        return in_array($skema, ['data', 'blob'], true) ? $skema : 'tidak-diketahui';
    }

    /** Jalur tanpa query dan fragmen. $denganHost menyertakan host (untuk sumber berkas). */
    private function jalur(string $uri, bool $denganHost = false): string
    {
        $bagian = parse_url(trim($uri));
        if ($bagian === false) {
            return '';
        }

        $jalur = (string) ($bagian['path'] ?? '/');
        $hasil = $denganHost ? ((string) ($bagian['host'] ?? '')) . $jalur : $jalur;

        return mb_substr($hasil, 0, 200);
    }
}