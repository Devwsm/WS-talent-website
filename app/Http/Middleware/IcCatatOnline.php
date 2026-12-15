<?php

namespace App\Http\Middleware;

use App\Models\ic_aktivitas_online;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Mencatat waktu online anggota yang sedang masuk. Gagal mencatat tidak pernah mengganggu halaman anggota. */
class IcCatatOnline
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = Auth::guard('member')->id();

        if ($id !== null) {
            // Contoh: tabel belum ada saat deploy baru berjalan sebelum migrate. Sengaja tidak dilaporkan ke Log.
            rescue(fn() => ic_aktivitas_online::catat((int) $id), report: false);
        }

        return $next($request);
    }
}