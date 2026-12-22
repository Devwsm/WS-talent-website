@extends('layouts.ic')

@section('title', 'Profil')

@section('content')
    <p class="ic-eyebrow">{{ ic_teks('profil.eyebrow') }}</p>
    <h1 class="ic-judul">Profil Saya<span>.</span></h1>

    {{-- Satu kartu member: foto, nama, Member ID, email, saldo. Pensil di kartu membuka popup Ubah profil (di bawah). --}}
    <x-ic.member-card :member="$member" :data-diri="$dataDiri" :statistik="$statistikKartu ?? []" detail />

    {{-- Dompet poin: saldo jadi kartu dompet (tekan = turun ke Riwayat aktivitas); dua kartu kecil di bawahnya
         membuka halaman Hadiah. --}}
    <div class="ic-dompet-grup">
        <a class="ic-dompet" href="#riwayat"
            aria-label="Saldo poin {{ ic_angka($metrik->total_poin) }}. Lihat riwayat aktivitas">
            <span class="ic-dompet__atas">
                <span class="ic-dompet__label"><i class="bi bi-wallet2" aria-hidden="true"></i> Saldo poin</span>
                <span class="ic-dompet__chip">Riwayat <i class="bi bi-arrow-down" aria-hidden="true"></i></span>
            </span>
            <span class="ic-dompet__saldo">
                <strong data-ic-hitung="{{ (int) $metrik->total_poin }}">{{ ic_angka($metrik->total_poin) }}</strong>
                <span>poin</span>
            </span>
            @if ($metrik->poin_tertahan > 0)
                <span class="ic-dompet__info ic-dompet__info--tahan"><i class="bi bi-hourglass-split"
                        aria-hidden="true"></i> {{ ic_angka($metrik->poin_tertahan) }} poin sedang ditahan</span>
            @else
                <span class="ic-dompet__info">Tekan untuk lihat dari mana saja poinmu.</span>
            @endif
            <span class="ic-dompet__koin" aria-hidden="true"></span>
        </a>

        <div class="ic-dompet-mini">
            <a class="ic-metrik ic-metrik--tautan" href="{{ route('ic.hadiah') }}">
                <strong>{{ $metrik->tahap_terbuka }}</strong>
                <small>Hadiah bisa ditukar</small>
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </a>
            <a class="ic-metrik ic-metrik--tautan" href="{{ route('ic.hadiah') }}#klaim">
                <strong>{{ $metrik->jumlah_klaim }}</strong>
                <small>Penukaran hadiah</small>
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </a>
        </div>
    </div>

    {{-- Data diri tambahan (domisili, nomor WhatsApp, pekerjaan atau kuliah): sukarela, tiap data yang terisi pertama kali
         memberi poin (config inner_circle.data_diri). Formnya ada di popup modal-data-diri di bawah halaman. --}}
    @php
        $poinPerData = (int) config('inner_circle.data_diri.poin_per_data');
        $kegiatan = config('inner_circle.data_diri.kegiatan');
        $punyaDataDiri = collect($dataDiri)->contains(fn($d) => $d['terisi']);
    @endphp
    <h2 class="ic-judul-bagian" id="data-diri">Data dirimu</h2>
    <div class="ic-panel ic-data-diri">
        <p class="ic-bantuan">Isi data di bawah, boleh satu per satu. Setiap data yang kamu isi memberi
            <b>+{{ ic_angka($poinPerData) }} poin</b> (hanya sekali per data). Datamu hanya bisa dilihat tim WSM.
        </p>
        @unless ($member->email_verified_at)
            <p class="ic-bantuan"><b>Verifikasi emailmu dulu</b> supaya poinnya bisa masuk.</p>
        @endunless

        <ul class="ic-data-diri__daftar">
            @foreach ($dataDiri as $d)
                <li class="ic-data-diri__baris">
                    <div>
                        <small>{{ $d['label'] }}</small>
                        <b class="{{ $d['terisi'] ? '' : 'is-kosong' }}">{{ $d['nilai'] ?? 'Belum diisi' }}</b>
                    </div>
                    @if ($d['poin_didapat'])
                        <span class="ic-pil ic-pil--hijau"><i class="bi bi-check2" aria-hidden="true"></i>
                            +{{ ic_angka($poinPerData) }} poin didapat</span>
                    @else
                        <span class="ic-pil ic-pil--kuning">+{{ ic_angka($poinPerData) }} poin</span>
                    @endif
                </li>
            @endforeach
        </ul>

        <button type="button" class="ic-tombol ic-tombol--kecil" data-ic-modal-buka="modal-data-diri">
            {{ $punyaDataDiri ? 'Ubah data diri' : 'Isi data diri' }}</button>
    </div>

    <h2 class="ic-judul-bagian" id="riwayat">{{ ic_teks('profil.riwayat.judul') }}</h2>
    <div class="ic-panel ic-daftar ic-daftar--rapat">
        @forelse ($riwayat as $a)
            <x-ic.activity-row :aktivitas="$a" />
        @empty
            <p class="ic-bantuan">{{ ic_html('profil.riwayat.kosong') }}</p>
        @endforelse
    </div>
    @if (count($riwayat) > 0)
        {{-- Profil hanya menampilkan 5 aktivitas terbaru (teaser); selebihnya di halaman Riwayat aktivitas. --}}
        <a class="ic-tautan" href="{{ route('ic.riwayat') }}">Lihat semua riwayat →</a>
    @endif

    <h2 class="ic-judul-bagian">{{ ic_teks('profil.klaim.judul') }}</h2>
    <div class="ic-panel ic-klaim-daftar">
        @forelse ($klaim as $k)
            @php $status = config('inner_circle.status_klaim.' . $k->status); @endphp
            <div class="ic-klaim-baris">
                <div>
                    <h3>{{ ic_angka($k->harga_poin) }} poin · {{ $k->judul }}</h3>
                    <p class="ic-bantuan">{{ $k->opsi ?? 'Penukaran hadiah' }} ·
                        {{ $k->diajukan_pada->locale('id')->translatedFormat('j M Y') }}</p>
                    @if ($k->catatan_admin)
                        <p class="ic-bantuan"><b>Catatan WSM:</b> {{ $k->catatan_admin }}</p>
                    @endif
                </div>
                <span class="ic-pil ic-pil--{{ $status['warna'] }}">{{ $status['label'] }}</span>
            </div>
        @empty
            <p class="ic-bantuan">{{ ic_html('profil.klaim.kosong') }}</p>
        @endforelse
    </div>

    @php
        $punyaSandi = $member->password !== null;
        $klaimMenunggu = app(\App\Services\InnerCircle\HapusAkunService::class)->adaKlaimMenunggu($member);
    @endphp

    <h2 class="ic-judul-bagian">{{ ic_teks('profil.akun.judul') }}</h2>
    <div class="ic-panel ic-akun">
        <p class="ic-bantuan">{{ ic_html('profil.akun.deskripsi') }}</p>
        @error('akun')
            <p class="ic-galat ic-galat--blok" role="alert">{{ $message }}</p>
        @enderror

        {{-- Pengaduan ada di sini (Akun dan privasi), bukan lagi kartu terpisah di atas. --}}
        <div class="ic-akun__bagian" id="pengaduan">
            <h3 class="ic-panel__judul">Ada kendala atau masukan?</h3>
            <p class="ic-bantuan">Check-in, poin, GL, hadiah, atau akun bermasalah? Ceritakan, kami bantu.</p>
            <a class="ic-tombol ic-tombol--kecil" href="{{ route('ic.pengaduan') }}">Kirim pengaduan <i
                    class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>

        <div class="ic-akun__bagian">
            <button type="button" class="ic-tombol ic-tombol--bahaya" data-ic-modal-buka="modal-hapus-akun">Hapus
                akunku</button>
        </div>
    </div>

    {{-- Ubah profil: foto dan nama dalam satu popup, dibuka dari pensil di kartu member. Foto langsung tersimpan begitu
         dipilih (tanpa tombol Simpan foto); di popup ini hanya ada dua tombol: Batal dan Simpan. Id di bagian foto
         (ic-foto-*) dipakai JavaScript, jadi jangan diganti. --}}
    <x-ic.modal id="modal-bagikan-kartu" judul="Pamerin kartumu, yuk" eyebrow="Kartu member">
        <p class="ic-bantuan">Simpan atau kirim ke bestie-mu. Tenang, email dan nomor WhatsApp nggak ikut tampil.</p>
        <div class="ic-kb-format" role="group" aria-label="Bentuk gambar">
            <button type="button" data-kb-format="story" aria-pressed="true">
                <i class="bi bi-phone" aria-hidden="true"></i> Story</button>
            <button type="button" data-kb-format="lebar" aria-pressed="false">
                <i class="bi bi-aspect-ratio" aria-hidden="true"></i> Lanskap</button>
        </div>
        <div class="ic-bagikan__bingkai">
            <canvas class="ic-bagikan__kanvas" width="1080" height="1920" data-kb-kanvas role="img"
                aria-label="Pratinjau kartu member"></canvas>
        </div>
        <p class="ic-bantuan" role="status" aria-live="polite" data-kb-status></p>
        <div class="ic-bagikan__aksi">
            <button type="button" class="ic-tombol ic-tombol--terang" data-kb-aksi-unduh disabled>
                <i class="bi bi-download" aria-hidden="true"></i> Simpan gambar</button>
            <button type="button" class="ic-tombol" data-kb-aksi-bagikan disabled>
                <i class="bi bi-share-fill" aria-hidden="true"></i> Bagikan</button>
        </div>
    </x-ic.modal>

    <x-ic.modal id="modal-profil" judul="Ubah profil" eyebrow="Kartu member" lembar :terbuka="$errors->hasAny(['nama', 'foto'])">
        <section class="ic-profil-ubah" aria-labelledby="judul-foto">
            <button type="button" class="ic-profil-ubah__foto" id="ic-foto-pilih" aria-label="Ganti foto profil">
                <span class="ic-profil-foto" id="ic-foto-pratinjau"
                    data-ic-foto-awal="{{ $member->avatar ? \Illuminate\Support\Facades\Storage::url($member->avatar) : '' }}"
                    data-ic-emoji="{{ $member->avatar_emoji }}">
                    @if ($member->avatar)
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($member->avatar) }}"
                            alt="Foto profilmu saat ini">
                    @else
                        <span aria-hidden="true">{{ $member->avatar_emoji }}</span>
                    @endif
                </span>
                <span class="ic-kartu-anggota__lencana" aria-hidden="true"><i class="bi bi-camera-fill"></i></span>
            </button>
            <div class="ic-profil-ubah__isi">
                <h3 class="ic-profil-ubah__judul" id="judul-foto">{{ ic_teks('profil.foto.judul') }}</h3>
                <p class="ic-bantuan">{{ ic_html('profil.foto.deskripsi', ['maks' => $maksFotoMb]) }}</p>

                {{-- Form tanpa isi tampak: foto terkirim otomatis oleh JavaScript begitu dipilih. Tanpa JavaScript,
                     tombol cadangan di bawah muncul lewat <noscript>. --}}
                <form method="POST" action="{{ route('ic.profil.foto') }}" enctype="multipart/form-data"
                    id="ic-foto-form" data-ic-sekali>
                    @csrf
                    <input type="file" id="ic-foto-input" name="foto" accept="image/jpeg,image/png,image/webp"
                        data-ic-maks-mb="{{ $maksFotoMb }}" hidden>
                    <noscript>
                        <button type="submit" class="ic-tombol ic-tombol--kecil">Simpan foto</button>
                    </noscript>
                </form>
                @if ($member->avatar)
                    <form method="POST" action="{{ route('ic.profil.foto.hapus') }}" id="ic-foto-hapus-form"
                        data-ic-konfirmasi data-ic-sekali data-ic-konfirmasi-judul="Hapus foto profil?"
                        data-ic-konfirmasi-tombol="Ya, hapus" data-judul="Kamu bisa mengunggah foto baru kapan saja.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="ic-tautan-bahaya">Hapus foto</button>
                    </form>
                @endif

                <p class="ic-bantuan ic-umpan" id="ic-foto-umpan" role="status" aria-live="polite"></p>
                @error('foto')
                    <p class="ic-galat" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </section>

        <form method="POST" action="{{ route('ic.profil.nama') }}" class="ic-profil-ubah__nama" data-ic-sekali
            novalidate>
            @csrf
            @method('PATCH')
            <label class="ic-label" for="ganti-nama">Ganti nama</label>
            <input class="ic-input" type="text" id="ganti-nama" name="nama"
                value="{{ old('nama', $member->nama) }}" maxlength="100" autocomplete="name" required
                data-ic-tersimpan="{{ $member->nama }}" @error('nama') aria-invalid="true" @enderror>
            <p class="ic-bantuan">Boleh pakai spasi. Namamu tampil di kartu member, kenangan, dan komentar.</p>
            @error('nama')
                <p class="ic-galat" role="alert">{{ $message }}</p>
            @enderror
            <div class="ic-aksi-form">
                <button type="button" class="ic-tombol ic-tombol--terang" data-ic-modal-tutup>Batal</button>
                <button type="submit" class="ic-tombol">Simpan</button>
            </div>
        </form>
    </x-ic.modal>

    {{-- Data dirimu: semua kolom boleh kosong (kosong = data dihapus). Label dan contoh kolom detail mengikuti pilihan
         kegiatan (JavaScript di inner-circle.js); tanpa JavaScript, label dari server untuk pilihan tersimpan tetap benar. --}}
    @php
        $jenisDipilih = old('pekerjaan_jenis', $member->pekerjaan_jenis);
        $labelAwal = 'Detail kegiatan (pekerjaan, atau kampus dan jurusanmu)';
        $contohAwal = 'Pilih kegiatan utamamu dulu';
        $labelDetail = $kegiatan[$jenisDipilih]['label_detail'] ?? $labelAwal;
        $contohDetail = $kegiatan[$jenisDipilih]['contoh'] ?? $contohAwal;

        // Domisili: kota/kabupaten dari daftar (kotak cari), atau "Kota saya tidak ada di daftar" + tulisan sendiri.
        // Nilai tersimpan yang tidak ada di daftar (mis. ditulis sendiri sebelumnya) tampil sebagai tulisan sendiri.
        $daftarKota = config('kota_indonesia');
        $lainnya = \App\Http\Requests\InnerCircle\simpanDataDiriRequest::LAINNYA;
        $domisiliTersimpan = (string) $member->domisili;
        $pilihTersimpan =
            $domisiliTersimpan === ''
                ? ''
                : (in_array($domisiliTersimpan, $daftarKota, true)
                    ? $domisiliTersimpan
                    : $lainnya);
        $lainTersimpan = $pilihTersimpan === $lainnya ? $domisiliTersimpan : '';
        $kotaDipilih = $pilihTersimpan;
        $kotaLain = $lainTersimpan;
        if (
            $errors->hasAny([
                'domisili',
                'domisili_pilih',
                'domisili_lain',
                'no_wa',
                'pekerjaan_jenis',
                'pekerjaan_detail',
            ])
        ) {
            // Form data diri baru saja gagal divalidasi (di kolom mana pun): tampilkan lagi apa yang tadi diisi, bukan nilai tersimpan.
            $langsung = old('domisili'); // kiriman langsung tanpa kotak cari
            if (old('domisili_pilih') !== null || old('domisili_lain') !== null) {
                $kotaDipilih = (string) old('domisili_pilih');
                $kotaLain = (string) old('domisili_lain');
            } elseif ($langsung !== null) {
                $kotaDipilih = in_array($langsung, $daftarKota, true) ? $langsung : $lainnya;
                $kotaLain = in_array($langsung, $daftarKota, true) ? '' : $langsung;
            }
        }
    @endphp
    <x-ic.modal id="modal-data-diri" judul="Data dirimu" :eyebrow="'+' . ic_angka($poinPerData) . ' poin per data'" lembar :terbuka="$errors->hasAny([
        'domisili',
        'domisili_pilih',
        'domisili_lain',
        'no_wa',
        'pekerjaan_jenis',
        'pekerjaan_detail',
    ])">
        <form method="POST" action="{{ route('ic.profil.data') }}" data-ic-sekali novalidate>
            @csrf
            @method('PATCH')
            <p class="ic-bantuan">Semua kolom boleh dikosongkan. Setiap data yang terisi untuk pertama kali memberi
                +{{ ic_angka($poinPerData) }} poin.</p>

            {{-- Kotak cari: JavaScript mengubah <select> ini jadi kolom ketik + daftar yang tersaring. Tanpa JavaScript tetap
                 berupa pilihan biasa, dan kolom "tulis sendiri" di bawahnya selalu terlihat. --}}
            <label class="ic-label" for="data-domisili">Domisili: kota atau kabupaten tempat tinggalmu sekarang</label>
            <select class="ic-input" id="data-domisili" name="domisili_pilih" data-ic-kota
                data-ic-tersimpan="{{ $pilihTersimpan }}" data-ic-lainnya="{{ $lainnya }}"
                data-ic-placeholder="Ketik untuk mencari, contoh: Bandung"
                @if ($errors->hasAny(['domisili_pilih', 'domisili'])) aria-invalid="true" @endif>
                <option value="">Pilih kota atau kabupaten</option>
                @foreach ($daftarKota as $namaKota)
                    <option value="{{ $namaKota }}" @selected($kotaDipilih === $namaKota)>{{ $namaKota }}</option>
                @endforeach
                <option value="{{ $lainnya }}" @selected($kotaDipilih === $lainnya)>Kota saya tidak ada di daftar</option>
            </select>
            <p class="ic-bantuan">Cukup nama kota atau kabupaten, tidak perlu alamat lengkap.</p>
            @error('domisili_pilih')
                <p class="ic-galat" role="alert">{{ $message }}</p>
            @enderror
            @error('domisili')
                <p class="ic-galat" role="alert">{{ $message }}</p>
            @enderror

            <div data-ic-kota-lain>
                <label class="ic-label" for="data-domisili-lain">Tulis sendiri kota atau kabupatenmu</label>
                <input class="ic-input" type="text" id="data-domisili-lain" name="domisili_lain"
                    value="{{ $kotaLain }}" maxlength="80" autocomplete="address-level2"
                    placeholder="Contoh: Bandung" data-ic-tersimpan="{{ $lainTersimpan }}"
                    @error('domisili_lain') aria-invalid="true" @enderror>
                @error('domisili_lain')
                    <p class="ic-galat" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <label class="ic-label" for="data-wa">Nomor WhatsApp aktif</label>
            <input class="ic-input" type="tel" inputmode="tel" id="data-wa" name="no_wa"
                value="{{ old('no_wa', \App\Services\InnerCircle\DataDiriService::lokal($member->no_wa)) }}"
                maxlength="20" autocomplete="tel" placeholder="Contoh: 081234567890" data-ic-telepon
                data-ic-tersimpan="{{ \App\Services\InnerCircle\DataDiriService::lokal($member->no_wa) }}"
                @error('no_wa') aria-invalid="true" @enderror>
            <p class="ic-bantuan">Hanya angka. Nomor HP yang terdaftar di WhatsApp dan bisa dihubungi, boleh diawali 08
                atau +62.</p>
            @error('no_wa')
                <p class="ic-galat" role="alert">{{ $message }}</p>
            @enderror

            <label class="ic-label" for="data-kegiatan">Kegiatan utamamu saat ini</label>
            <select class="ic-input" id="data-kegiatan" name="pekerjaan_jenis" data-ic-kegiatan
                data-ic-tersimpan="{{ $member->pekerjaan_jenis }}" data-ic-label-awal="{{ $labelAwal }}"
                data-ic-contoh-awal="{{ $contohAwal }}" @error('pekerjaan_jenis') aria-invalid="true" @enderror>
                <option value="">Pilih salah satu</option>
                @foreach ($kegiatan as $kunci => $k)
                    <option value="{{ $kunci }}" data-label="{{ $k['label_detail'] }}"
                        data-contoh="{{ $k['contoh'] }}" @selected($jenisDipilih === $kunci)>{{ $k['label'] }}</option>
                @endforeach
            </select>
            @error('pekerjaan_jenis')
                <p class="ic-galat" role="alert">{{ $message }}</p>
            @enderror

            <label class="ic-label" for="data-kegiatan-detail" data-ic-kegiatan-label>{{ $labelDetail }}</label>
            <input class="ic-input" type="text" id="data-kegiatan-detail" name="pekerjaan_detail"
                value="{{ old('pekerjaan_detail', $member->pekerjaan_detail) }}" maxlength="120"
                placeholder="{{ $contohDetail }}" data-ic-kegiatan-detail
                data-ic-tersimpan="{{ $member->pekerjaan_detail }}"
                @error('pekerjaan_detail') aria-invalid="true" @enderror>
            <p class="ic-bantuan">Pilih kegiatan utamamu di atas dulu, lalu tulis detailnya di kolom ini.</p>
            @error('pekerjaan_detail')
                <p class="ic-galat" role="alert">{{ $message }}</p>
            @enderror

            <div class="ic-aksi-form">
                <button type="button" class="ic-tombol ic-tombol--terang" data-ic-modal-tutup>Batal</button>
                <button type="submit" class="ic-tombol">Simpan</button>
            </div>
        </form>
    </x-ic.modal>

    <x-ic.modal id="modal-hapus-akun" judul="Hapus akunmu?" eyebrow="Tidak bisa dibatalkan" :terbuka="$errors->hasAny(['konfirmasi', 'sandi'])">
        @if ($klaimMenunggu)
            <p class="ic-bantuan">Kamu masih punya pengajuan hadiah yang belum selesai. Akun bisa dihapus setelah
                pengajuannya selesai atau ditolak, supaya hadiahmu tidak hilang di tengah proses.</p>
            <div class="ic-aksi-form">
                <button type="button" class="ic-tombol ic-tombol--terang" data-ic-modal-tutup>Mengerti</button>
            </div>
        @else
            <form method="POST" action="{{ route('ic.akun.hapus') }}" data-ic-sekali novalidate>
                @csrf
                @method('DELETE')
                <p class="ic-bantuan">Yang ikut terhapus permanen: akun dan foto profilmu, riwayat check-in dan poin,
                    pengajuan hadiah, pengaduan, serta kenangan beserta fotonya dan tanda suka.</p>

                @if ($punyaSandi)
                    <label class="ic-label" for="hapus-sandi">Kata sandi saat ini</label>
                    <input class="ic-input" type="password" id="hapus-sandi" name="sandi"
                        autocomplete="current-password" required data-ic-tersimpan=""
                        @error('sandi') aria-invalid="true" @enderror>
                    @error('sandi')
                        <p class="ic-galat" role="alert">{{ $message }}</p>
                    @enderror
                @endif

                <label class="ic-label" for="hapus-konfirmasi">Ketik <b>HAPUS</b> untuk melanjutkan</label>
                <input class="ic-input" type="text" id="hapus-konfirmasi" name="konfirmasi" autocomplete="off"
                    autocapitalize="characters" required data-ic-tersimpan=""
                    @error('konfirmasi') aria-invalid="true" @enderror>
                @error('konfirmasi')
                    <p class="ic-galat" role="alert">{{ $message }}</p>
                @enderror

                <div class="ic-aksi-form">
                    <button type="button" class="ic-tombol ic-tombol--terang" data-ic-modal-tutup>Batal</button>
                    <button type="submit" class="ic-tombol ic-tombol--bahaya-penuh">Hapus akun permanen</button>
                </div>
            </form>
        @endif
    </x-ic.modal>
@endsection
