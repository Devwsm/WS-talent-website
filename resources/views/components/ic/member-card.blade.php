@props(['member', 'detail' => false, 'dataDiri' => [], 'statistik' => []])
{{-- Kartu member. Beranda memakai bentuk ringkas; Profil memakai `detail`: identitas, nomor anggota, angka
     keanggotaan, data diri (ketuk = gulir ke bagian isinya), dan tombol pamer. --}}
@php
    $nomor = (int) preg_replace('/\D/', '', (string) $member->kode_member);
    // Lencana dari urutan daftar (nomor anggota), jadi tidak bisa dibeli atau dikejar belakangan.
    $lencana = match (true) {
        $nomor > 0 && $nomor <= 100 => '100 anggota pertama',
        $nomor > 0 && $nomor <= 500 => '500 anggota pertama',
        $nomor > 0 && $nomor <= 1000 => '1.000 anggota pertama',
        default => 'Anggota resmi',
    };
    // Gelombang suara khas tiap anggota: tingginya diturunkan dari ID, jadi tidak ada dua kartu yang sama.
    $gelombang = array_map(
        fn($h) => 6 + hexdec($h) * 2,
        str_split(substr(hash('sha256', (string) $member->kode_member), 0, 40)),
    );
    $sejak = $member->created_at?->locale('id')->translatedFormat('M Y');
@endphp
<div class="ic-kartu-anggota {{ $detail ? 'ic-kartu-anggota--detail' : 'ic-kartu-anggota--ringkas' }}" data-ic-kilau>
    <div class="ic-kartu-anggota__kepala">
        <div>
            <x-ic.logo ukuran="lg" />
            <p class="ic-sub">{{ ic_teks('beranda.kartu.label') }}</p>
        </div>
        @if ($detail)
            <button type="button" class="ic-kartu-anggota__pensil" data-ic-modal-buka="modal-profil"
                aria-label="Ubah foto dan nama"><i class="bi bi-pencil-fill" aria-hidden="true"></i></button>
        @else
            <x-ic.avatar :member="$member" kelas="ic-avatar--kartu" />
        @endif
    </div>

    @if ($detail)
        <div class="ic-kartu-anggota__profil">
            <button type="button" class="ic-kartu-anggota__foto" data-ic-modal-buka="modal-profil"
                aria-label="Ubah foto profil">
                <x-ic.avatar :member="$member" kelas="ic-avatar--kartu" />
                <span class="ic-kartu-anggota__lencana" aria-hidden="true"><i class="bi bi-camera-fill"></i></span>
            </button>
            <div class="ic-kartu-anggota__data">
                <p class="ic-kartu-anggota__nama">{{ $member->nama }}</p>
                <small class="ic-kartu-anggota__email">{{ $member->email }}</small>
                <span class="ic-kartu-anggota__chips">
                    <span class="ic-kartu-chip ic-kartu-chip--emas"><i class="bi bi-star-fill" aria-hidden="true"></i>
                        {{ $lencana }}</span>
                    <span class="ic-kartu-chip">
                        @if ($member->email_verified_at)
                            <i class="bi bi-patch-check-fill" aria-hidden="true"></i> Terverifikasi
                        @else
                            Belum verifikasi
                        @endif
                    </span>
                </span>
            </div>
        </div>
    @else
        <div class="ic-kartu-anggota__data">
            <p class="ic-kartu-anggota__nama">{{ $member->nama }}</p>
            <span class="ic-kartu-anggota__chips">
                <span class="ic-kartu-chip ic-kartu-chip--emas"><i class="bi bi-star-fill" aria-hidden="true"></i>
                    {{ $lencana }}</span>
            </span>
        </div>
    @endif

    <div class="ic-kartu-nomor">
        <div>
            <small>ID anggota</small>
            <strong>{{ $member->kode_member }}</strong>
        </div>
        <div>
            <small>Anggota sejak</small>
            <b>{{ $sejak }}</b>
        </div>
    </div>

    <svg class="ic-kartu-gelombang" viewBox="0 0 319 36" preserveAspectRatio="none" aria-hidden="true">
        @foreach ($gelombang as $i => $tinggi)
            <rect x="{{ $i * 8 }}" y="{{ (36 - $tinggi) / 2 }}" width="4" height="{{ $tinggi }}"
                rx="2" />
        @endforeach
    </svg>

    @if ($detail)
        @if ($statistik)
            @php $ikon = ['Acara dihadiri' => 'bi-calendar2-heart-fill', 'GL didapat' => 'bi-ticket-perforated-fill', 'Kenangan dibagikan' => 'bi-camera-fill']; @endphp
            <dl class="ic-kartu-angka">
                @foreach ($statistik as $label => $angka)
                    <div>
                        <dt>{{ $label }}</dt>
                        <dd>{{ ic_angka($angka) }}</dd>
                        <dd class="ic-kartu-angka__ikon" aria-hidden="true"><i
                                class="bi {{ $ikon[$label] ?? 'bi-stars' }}"></i></dd>
                    </div>
                @endforeach
            </dl>
        @endif

        @if ($dataDiri)
            <ul class="ic-kartu-data" aria-label="Data diri">
                @foreach ($dataDiri as $d)
                    <li>
                        <a class="ic-kartu-data__tautan {{ $d['terisi'] ? '' : 'is-kosong' }}" href="#data-diri">
                            <span>
                                <small>{{ ['domisili' => 'Domisili', 'no_wa' => 'WhatsApp', 'pekerjaan' => 'Kegiatan'][$d['kunci']] }}</small>
                                <b>{{ $d['nilai'] ?? 'Belum diisi' }}</b>
                            </span>
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        @php
            // Isi kartu yang dibagikan (kartu-bagikan.js). Tanpa email, nomor WhatsApp, dan kegiatan.
            $isiBagikan = [
                'nama' => $member->nama,
                'kode' => $member->kode_member,
                'sejak' => $sejak,
                'kota' => $member->domisili ?? '',
                'lencana' => $lencana,
                'gelombang' => $gelombang,
                'statistik' => collect($statistik)
                    ->filter(fn($angka) => $angka > 0)
                    ->map(fn($angka, $label) => [$label, ic_angka($angka)])
                    ->values(),
                'avatar' => !empty($member->avatar) ? \Illuminate\Support\Facades\Storage::url($member->avatar) : '',
                'emoji' => $member->avatar_emoji ?? '😎',
                'logo' => asset('aset/inner-circle/logo/wsic-wordmark.webp'),
                'tautan' => route('ic.tentang'),
                'qr' => app(\App\Services\InnerCircle\QrService::class)->matriksTeks(route('ic.tentang')),
            ];
        @endphp
        <p class="ic-kartu-tantang">Temenmu berani nyusul?</p>
        <button type="button" class="ic-kartu-pamer" data-ic-modal-buka="modal-bagikan-kartu"
            data-kb-bagikan="{{ json_encode($isiBagikan) }}">
            <i class="bi bi-share-fill" aria-hidden="true"></i> Tantang temenmu
        </button>
    @else
        <p class="ic-kartu-tantang">Berani pamer kartu ini?</p>
        <a class="ic-kartu-pamer" href="{{ route('ic.profil') }}">Gas, pamerin
            <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    @endif
</div>
