@props(['pengumuman'])
<div class="ic-unggulan">
    <p class="ic-unggulan__label">{{ ic_teks('komunitas.unggulan.label') }}</p>
    <h3 class="ic-unggulan__judul">{{ $pengumuman->judul }}</h3>
    <p class="ic-unggulan__isi">{{ $pengumuman->isi }}</p>
    @if ($pengumuman->cta_aktif ?? true)
        <a class="ic-tombol" href="{{ $pengumuman->cta_url ?? '#' }}"
            @if ($pengumuman->cta_eksternal ?? false) target="_blank" rel="noopener noreferrer" @endif>{{ $pengumuman->cta_label }}
            <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
    @endif
    <span class="ic-unggulan__bintang" aria-hidden="true">✳</span>
</div>
