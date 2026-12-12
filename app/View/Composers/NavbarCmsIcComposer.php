<?php

namespace App\View\Composers;

use App\Models\ic_claim;
use App\Models\ic_pemeriksaan;
use App\Models\ic_pengaduan;
use App\Models\ic_penanda;
use Illuminate\View\View;

/**
 * Angka penanda "perlu ditinjau" di sidebar CMS Inner Circle (penukaran, pemeriksaan kehadiran, pengaduan).
 * Dipasang di navbar itu sendiri supaya tanda selalu ada di halaman CMS Inner Circle mana pun, tidak bergantung pada
 * controller yang merender halamannya. Angka yang sudah dikirim controller dipakai apa adanya (tanpa query ulang).
 */
class NavbarCmsIcComposer
{
    public function compose(View $view): void
    {
        if (! config('inner_circle.aktif') || ! request()->routeIs('ic.admin.*')) {
            return;
        }

        $data = $view->getData();
        $tambah = [];

        if (! array_key_exists('jumlahKlaimMenunggu', $data)) {
            $tambah['jumlahKlaimMenunggu'] = ic_claim::query()->whereIn('status', ic_claim::statusMenunggu())->count();
        }

        if (! array_key_exists('jumlahPemeriksaanMenunggu', $data)) {
            // Sama dengan PembantuHalamanAdminIc::tampil(): pengajuan menunggu + penanda yang belum ditinjau.
            $tambah['jumlahPemeriksaanMenunggu'] = ic_pemeriksaan::query()->where('status', ic_pemeriksaan::MENUNGGU)->count()
                + ic_penanda::query()->where('status', ic_penanda::BARU)->count();
        }

        if (! array_key_exists('jumlahPengaduanTerbuka', $data)) {
            $tambah['jumlahPengaduanTerbuka'] = ic_pengaduan::query()->whereIn('status', ic_pengaduan::statusTerbuka())->count();
        }

        $view->with($tambah);
    }
}