@props(['member', 'detail' => false, 'dataDiri' => [], 'statistik' => []])
{{-- Kartu member. Beranda memakai bentuk ringkas; Profil memakai `detail`: kartu eksklusif berisi identitas, angka
     keanggotaan, dan data diri (ketuk = gulir ke bagian isinya), dengan pensil yang membuka popup "Ubah profil". --}}
<div class="ic-kartu-anggota {{ $detail ? 'ic-kartu-anggota--detail' : '' }}">
    <div class="ic-kartu-anggota__kepala">
        <div>
            <x-ic.logo ukuran="lg" />
            <p class="ic-sub">{{ ic_teks('beranda.kartu.label') }}</p>
        </div>
        @if ($detail)
            @php
                // Isi kartu yang dibagikan (kartu-bagikan.js). Tanpa email dan nomor WhatsApp.
                $isiBagikan = [
                    'nama' => $member->nama,
                    'kode' => $member->kode_member,
                    'sejak' => $member->created_at?->locale('id')->translatedFormat('M Y'),
                    'kota' => $member->domisili ?? '',
                    'statistik' => collect($statistik)->map(fn($angka, $label) => [$label, ic_angka($angka)])->values(),
                    'avatar' => !empty($member->avatar)
                        ? \Illuminate\Support\Facades\Storage::url($member->avatar)
                        : '',
                    'emoji' => $member->avatar_emoji ?? '😎',
                    'logo' => asset('aset/inner-circle/logo/wsic-wordmark.webp'),
                    'tautan' => route('ic.tentang'),
                ];
            @endphp
            <div class="ic-kartu-anggota__aksi">
                <button type="button" class="ic-kartu-anggota__pensil" data-ic-modal-buka="modal-bagikan-kartu"
                    data-kb-bagikan="{{ json_encode($isiBagikan) }}" aria-label="Bagikan kartu member"
                    title="Bagikan kartu member"><i class="bi bi-share-fill" aria-hidden="true"></i></button>
                <button type="button" class="ic-kartu-anggota__pensil" data-ic-modal-buka="modal-profil"
                    aria-label="Ubah foto dan nama"><i class="bi bi-pencil-fill" aria-hidden="true"></i></button>
            </div>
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
                <span class="ic-kartu-anggota__status">
                    @if ($member->email_verified_at)
                        <i class="bi bi-patch-check-fill" aria-hidden="true"></i> Terverifikasi
                    @else
                        Belum verifikasi
                    @endif
                </span>
            </div>
        </div>

        <dl class="ic-kartu-nomor">
            <div>
                <dt>ID anggota</dt>
                <dd>{{ $member->kode_member }}</dd>
            </div>
            <div>
                <dt>Anggota sejak</dt>
                <dd>{{ $member->created_at?->locale('id')->translatedFormat('M Y') }}</dd>
            </div>
        </dl>

        @if ($statistik)
            <dl class="ic-kartu-angka">
                @foreach ($statistik as $label => $angka)
                    <div>
                        <dt>{{ $label }}</dt>
                        <dd>{{ ic_angka($angka) }}</dd>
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
    @else
        <div class="ic-kartu-anggota__bawah">
            <div class="ic-kartu-anggota__data">
                <p class="ic-kartu-anggota__nama">{{ $member->nama }}</p>
                <small>ID ANGGOTA: {{ $member->kode_member }}</small>
            </div>
        </div>
    @endif
</div>
