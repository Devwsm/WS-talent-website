@props(['acara'])
{{-- Penanda sistem GL satu acara untuk staf CMS: Undian (biru, diundi acak) atau Rebutan (ungu, first come first served),
    lengkap dengan satu kalimat cara kerjanya. Warna ditulis inline karena tema CMS Inner Circle mendefinisikan ulang
    warna "white" (sama seperti event-badge). Istilah dari helper ic_gl_kata(). --}}
@php $kata = ic_gl_kata($acara->mode_gl); @endphp
<div class="flex flex-col gap-2 rounded-2xl border border-white/10 px-4 py-3 text-sm sm:flex-row sm:items-center sm:gap-4"
    style="border-left:4px solid {{ $kata['warna'] }}">
    <span
        class="inline-flex w-fit shrink-0 items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold uppercase tracking-wide leading-none"
        style="background:{{ $kata['warna'] }};color:#ffffff"><i class="bi {{ $kata['ikon'] }}" aria-hidden="true"></i>
        Sistem GL: {{ $kata['nama'] }}</span>
    <span class="text-white/70">{{ $kata['ringkas'] }}
        @if ($acara->gl_rebutan)
            Dibuka {{ $acara->antrean_buka_lengkap }}.
        @endif
    </span>
</div>
