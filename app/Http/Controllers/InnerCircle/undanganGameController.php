<?php

namespace App\Http\Controllers\InnerCircle;

use App\Http\Controllers\Controller;
use App\Services\InnerCircle\IcGame;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Halaman undangan publik untuk game (/innercircle/main): tujuan tautan yang dibagikan anggota lewat kartu story.
 * Pratinjau tautan (Open Graph) memakai gambar banner game. Tamu melihat ajakan gabung; anggota yang sudah masuk
 * langsung diteruskan ke tab Game. Tidak menampilkan data anggota mana pun.
 */
class undanganGameController extends Controller
{
    public function index(IcGame $game): View|RedirectResponse
    {
        abort_unless($game->aktif(), 404);

        if (Auth::guard('member')->check()) {
            return redirect()->route('ic.komunitas', ['tab' => 'game']);
        }

        return view('pages.inner-circle.undangan', ['sudahMasuk' => false]);
    }
}