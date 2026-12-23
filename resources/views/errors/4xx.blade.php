{{-- Cadangan untuk kode 4xx lain (mis. 405, 409). --}}
@include('errors.tampilan', [
    'kode' => $exception->getStatusCode(),
    'judul' => 'Halaman belum bisa dibuka',
    'pesan' => 'Ada yang belum pas. Coba kembali ke beranda, lalu ulangi lagi.',
])
