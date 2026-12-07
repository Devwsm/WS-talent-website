@php
    // Bagian "Perlu perhatian" dipakai di Ringkasan CMS Artis dan CMS Inner Circle.
    // Tiap butir: tingkat (mendesak|penting|info), ikon, judul, ket, href, cta, dan angka (opsional).
    // Urutan butir = urutan prioritas; butir paling mendesak tampil paling atas.
    $warnaTingkat = [
        'mendesak' => 'border-red-400/30 bg-red-400/10 text-red-300',
        'penting' => 'border-amber-300/30 bg-amber-300/10 text-amber-200',
        'info' => 'border-white/15 bg-white/5 text-white/70',
    ];
    $labelTingkat = ['mendesak' => 'Segera', 'penting' => 'Penting', 'info' => 'Info'];
@endphp
<section aria-labelledby="judul-perhatian" class="flex flex-col gap-3">
    <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
            <h2 id="judul-perhatian" class="text-base md:text-lg font-bold">Perlu perhatian</h2>
            <p class="text-xs text-white/50">
                {{ count($perhatian) > 0 ? 'Urut dari yang paling mendesak. Selesaikan dari atas.' : 'Tidak ada yang menunggu.' }}
            </p>
        </div>
        @if (count($perhatian) > 0)
            <span
                class="shrink-0 rounded-full border border-white/15 px-3 py-1 text-xs font-semibold text-white/70">{{ count($perhatian) }}
                hal</span>
        @endif
    </div>

    @if (count($perhatian) === 0)
        <div
            class="flex items-center gap-3 rounded-3xl border border-emerald-300/30 bg-emerald-300/10 p-4 md:p-5 text-emerald-200">
            <i class="bi bi-check-circle-fill text-2xl" aria-hidden="true"></i>
            <div class="min-w-0">
                <p class="text-sm font-bold">Semua beres 🎉</p>
                <p class="text-xs text-white/60">{{ $kosong ?? 'Tidak ada yang perlu diurus sekarang.' }}</p>
            </div>
        </div>
    @else
        <ul class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach ($perhatian as $p)
                <li class="min-w-0">
                    <a href="{{ $p['href'] }}"
                        class="flex h-full items-start gap-3 rounded-3xl border p-4 md:p-5 transition hover:brightness-110 {{ $warnaTingkat[$p['tingkat']] ?? $warnaTingkat['info'] }}">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-white/10 text-xl">
                            <i class="bi {{ $p['ikon'] }}" aria-hidden="true"></i>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-bold">{{ $p['judul'] }}</span>
                                <span
                                    class="rounded-full border border-current/30 px-2 py-0.5 text-xs font-semibold">{{ $labelTingkat[$p['tingkat']] ?? 'Info' }}</span>
                            </span>
                            <span class="mt-1 block text-xs text-white/70">{{ $p['ket'] }}</span>
                            <span class="mt-2 inline-flex items-center gap-1 text-xs font-semibold">{{ $p['cta'] }}
                                <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
                        </span>
                        @if (isset($p['angka']))
                            <span
                                class="shrink-0 text-2xl font-bold">{{ number_format($p['angka'], 0, ',', '.') }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>
