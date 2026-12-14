<?php

namespace App\Http\Controllers\InnerCircle;

use App\Http\Controllers\Controller;
use App\Http\Requests\InnerCircle\simpanDataDiriRequest;
use App\Services\InnerCircle\DataDiriService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/** Data diri tambahan anggota: domisili, nomor WhatsApp, pekerjaan atau kuliah (route di bawah `auth:member`). */
class dataDiriController extends Controller
{
    public function simpan(simpanDataDiriRequest $request, DataDiriService $layanan): RedirectResponse
    {
        $hasil = $layanan->simpan(Auth::guard('member')->user(), $request->validated());

        $pesan = match (true) {
            $hasil['poin'] > 0 => 'Data dirimu tersimpan. +' . ic_angka($hasil['poin']) . ' poin sudah masuk ke saldomu.',
            $hasil['perlu_verifikasi'] => 'Data dirimu tersimpan. Verifikasi emailmu dulu, lalu simpan lagi supaya poinnya masuk.',
            default => 'Data dirimu tersimpan.',
        };

        return redirect(route('ic.profil') . '#data-diri')->with('ic_toast', $pesan);
    }
}