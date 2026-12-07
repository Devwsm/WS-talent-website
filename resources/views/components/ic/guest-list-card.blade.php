@props(['kartu'])
@php
    // Tiket dari riwayat GL (GlService::tiket) bisa tanpa akses (acara sudah selesai) dan punya lencana sendiri.
    // Pemanggil lain (popup halaman acara, halaman Kartu GL) tidak mengirimnya, jadi tampilannya tidak berubah.
    $terbuka = $kartu['terbuka'] ?? true;
    $lencana = $kartu['lencana'] ?? 'GL gratis';
@endphp
{{-- Tiket Kartu GL pemenang. Dipakai popup di halaman acara dan halaman Kartu GL sendiri (ic.kartu-gl). --}}
{{-- Username dan sandi acara hanya dikirim ke pemenang (GlService::kartu). Tampilannya meniru kartu member. --}}
<section class="ic-kartu-gl" aria-label="Kartu GL">
    <div class="ic-kartu-gl__utama">
        <div class="ic-kartu-gl__kepala">
            <div>
                <x-ic.logo ukuran="lg" />
                <p class="ic-sub">Kartu GL gratis</p>
            </div>
            <span class="ic-kartu-gl__lencana"><i class="bi bi-ticket-perforated-fill" aria-hidden="true"></i>
                {{ $lencana }}</span>
        </div>

        <div class="ic-kartu-gl__anggota">
            <p class="ic-kartu-gl__nama">{{ $kartu['anggota'] }}</p>
            <small class="ic-kartu-gl__id">Member ID {{ $kartu['kode_member'] }}</small>
        </div>

        <div class="ic-kartu-gl__acara">
            <p class="ic-kartu-gl__acara-nama">{{ $kartu['acara'] }}</p>
            <p class="ic-kartu-gl__tanggal"><i class="bi bi-calendar-event" aria-hidden="true"></i>
                {{ $kartu['tanggal'] }}</p>
        </div>

        @if (filled($kartu['petunjuk']))
            <p class="ic-kartu-gl__catatan"><b>Cara masuk:</b> {{ $kartu['petunjuk'] }}</p>
        @endif
        @if ($terbuka)
            <p class="ic-kartu-gl__catatan"><b>Tunjukkan kartu ini ke staf</b> di pintu masuk. Username dan
                sandi
                ini khusus untukmu, jadi jangan dibagikan ke orang lain.</p>
        @else
            <p class="ic-kartu-gl__catatan">{{ $kartu['catatan_tutup'] ?? '' }}</p>
        @endif
    </div>

    {{-- Stub tiket: garis putus-putus + lekukan di tepi dibuat CSS (.ic-kartu-gl__stub). Landscape di layar lebar, tersusun atas-bawah di HP. --}}
    <div class="ic-kartu-gl__stub">
        <span class="ic-kartu-gl__bintang" aria-hidden="true">✦</span>
        <div class="ic-kartu-gl__segel" aria-hidden="true">
            <svg viewBox="0 0 120 120">
                <defs>
                    <path id="ic-gl-segel-path" d="M60,60 m-44,0 a44,44 0 1,1 88,0 a44,44 0 1,1 -88,0" />
                </defs>
                <text font-size="10.5" font-weight="700" letter-spacing="2.6" fill="currentColor">
                    <textPath href="#ic-gl-segel-path">WS INNER CIRCLE ✦ WS INNER CIRCLE ✦ </textPath>
                </text>
            </svg>
            <i class="bi bi-stars"></i>
        </div>

        @if ($terbuka)
            <dl class="ic-kartu-gl__akses">
                <div>
                    <dt>Username acara</dt>
                    <dd><code>{{ $kartu['username'] }}</code></dd>
                </div>
                <div>
                    <dt>Sandi acara</dt>
                    <dd>
                        <details class="ic-kartu-gl__sandi">
                            <summary>Tampilkan sandi</summary>
                            <code>{{ $kartu['sandi'] }}</code>
                        </details>
                    </dd>
                </div>
            </dl>
        @else
            {{-- Acara sudah selesai: kotak akses memakai gaya yang sama, isinya status tiket (username dan sandi tidak ditampilkan lagi). --}}
            <dl class="ic-kartu-gl__akses">
                <div>
                    <dt>{{ $kartu['hasil_label'] ?? 'Hasil undian' }}</dt>
                    <dd>{{ $kartu['status_label'] ?? '-' }}</dd>
                </div>
                <div>
                    <dt>Acara</dt>
                    <dd>{{ $kartu['status_acara'] ?? 'Sudah selesai' }}</dd>
                </div>
            </dl>
        @endif
    </div>
</section>
