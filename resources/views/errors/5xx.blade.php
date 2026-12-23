{{-- Cadangan untuk kode 5xx lain (mis. 502, 504). --}}
@include('errors.tampilan', [
    'kode' => $exception->getStatusCode(),
    'judul' => 'Ada kendala di sisi kami',
    'pesan' => 'Ini bukan salah kamu. Silakan coba lagi beberapa saat lagi.',
    'tombol' => 'ulang',
])
