@php
    /*
     * Tombol panduan (?) di pojok kanan bawah CMS Artis dan CMS Inner Circle. Isinya diambil dari
     * config/panduan_cms.php menurut NAMA ROUTE halaman yang sedang dibuka; halaman tanpa panduan (mis. login)
     * tidak menampilkan apa pun. Perilaku buka/tutup ada di resources/js/panduan-cms.js.
     */
    $namaRute = request()->route()?->getName();
    $semuaPanduan = config('panduan_cms.halaman', []);
    $panduan = $namaRute ? $semuaPanduan[$namaRute] ?? null : null;

    // Di HP tombol ini ditumpuk di atas tombol menu (burger) dan, bila ada, tombol saklar CMS (lihat navbar).
    $adaSaklar = (bool) config('inner_circle.aktif');
@endphp

@if ($panduan)
    <button type="button" data-panduan-buka aria-haspopup="dialog" aria-expanded="false" aria-controls="dialogPanduan"
        aria-label="Buka panduan halaman ini" title="Panduan halaman ini"
        class="cms-dock print:hidden fixed z-30 right-6 {{ $adaSaklar ? 'bottom-40' : 'bottom-24' }} lg:bottom-6 flex justify-center items-center h-12 w-12 rounded-full bg-white text-black text-xl font-bold shadow-lg shadow-black/40">
        <i class="bi bi-question-lg" aria-hidden="true"></i>
    </button>

    <dialog id="dialogPanduan" aria-labelledby="dialogPanduanJudul"
        class="print:hidden fixed inset-0 m-0 w-screen h-dvh max-w-none max-h-none bg-black/70 backdrop:bg-transparent p-0 overflow-hidden">
        {{-- Latar di luar kotak: menyentuhnya menutup panduan (tidak ada isian yang bisa hilang). --}}
        <div data-panduan-latar class="h-dvh w-full flex items-end justify-center sm:justify-end p-0 sm:p-5">
            <div
                class="w-full sm:w-96 max-h-5/6 flex flex-col min-w-0 rounded-t-3xl sm:rounded-3xl border border-white/10 bg-black text-white shadow-xl overflow-hidden">
                <header class="flex items-start justify-between gap-3 px-5 pt-5 pb-4 border-b border-white/10">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-widest text-white/50">Panduan halaman</p>
                        <h2 id="dialogPanduanJudul" class="mt-1 text-lg font-bold leading-snug">{{ $panduan['judul'] }}
                        </h2>
                    </div>
                    <button type="button" data-panduan-tutup autofocus aria-label="Tutup panduan"
                        class="h-11 w-11 shrink-0 inline-flex items-center justify-center rounded-full border border-white/15 text-white/70 hover:bg-white/10 hover:text-white transition-colors">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                </header>

                <div data-panduan-isi
                    class="overflow-y-auto overscroll-contain px-5 py-5 flex flex-col gap-5 text-sm leading-relaxed">
                    <p class="text-white/80">{{ $panduan['fungsi'] }}</p>

                    <section aria-labelledby="panduanLangkah">
                        <h3 id="panduanLangkah" class="text-xs font-semibold uppercase tracking-widest text-white/50">
                            Cara pakai</h3>
                        <ol class="mt-3 flex flex-col gap-3">
                            @foreach ($panduan['langkah'] as $langkah)
                                <li class="flex items-start gap-3">
                                    <span
                                        class="mt-0.5 h-6 w-6 shrink-0 inline-flex items-center justify-center rounded-full bg-white/10 text-xs font-bold">{{ $loop->iteration }}</span>
                                    <span class="min-w-0">{{ $langkah }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </section>

                    @if (!empty($panduan['ingat']))
                        <section aria-labelledby="panduanIngat"
                            class="rounded-2xl border border-white/10 bg-white/5 p-4">
                            <h3 id="panduanIngat" class="text-xs font-semibold uppercase tracking-widest text-white/50">
                                Perlu diingat</h3>
                            <ul class="mt-3 flex flex-col gap-2">
                                @foreach ($panduan['ingat'] as $ingat)
                                    <li class="flex items-start gap-2">
                                        <i class="bi bi-info-circle shrink-0 mt-0.5 text-white/60"
                                            aria-hidden="true"></i>
                                        <span class="min-w-0">{{ $ingat }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif
                </div>
            </div>
        </div>
    </dialog>
@endif
