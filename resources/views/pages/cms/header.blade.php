@extends('layouts/cms')
@section('content')
    <div class="relative w-full flex flex-col justify-center items-center overflow-hidden">
        @include('partials/cms/navbar')

        {{-- Dekorasi abstrak, senada sama halaman lain --}}
        <div aria-hidden="true" class="pointer-events-none absolute -top-32 -right-24 w-96 h-96 rounded-full blur-3xl z-0"
            style="background: radial-gradient(circle, var(--cms-glow, #5e0006) 0%, transparent 70%); opacity: 0.35;"></div>

        <div
            class="relative z-10 w-full max-w-7xl mx-auto flex flex-col gap-6
            px-5 md:px-10 pt-8 pb-28 text-white">

            <div>
                <h1 class="text-2xl lg:text-3xl font-bold uppercase">Header</h1>
                <p class="text-white/50 mt-1">Kelola hero/slide utama yang tampil di paling atas halaman utama website.</p>
            </div>

            @include('partials/flash/errors')
            @include('partials/flash/success')

            {{-- Kiri: form input · Kanan: preview real-time (niru tampilan asli hero) --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">

                {{-- FORM --}}
                <div class="rounded-3xl border border-white/10 bg-white/5 p-6 md:p-8">
                    <h2 class="font-bold uppercase tracking-wide text-sm mb-5 flex items-center gap-2">
                        <i class="bi bi-plus-circle text-white/50"></i> Tambah Header
                    </h2>

                    <form action="{{ route('headers.tambah') }}" method="POST" enctype="multipart/form-data"
                        class="flex flex-col gap-4">
                        @csrf

                        {{-- header_color --}}
                        <div class="flex flex-col gap-1.5">
                            <label for="header_color" class="text-sm font-semibold uppercase tracking-widest text-white/60">
                                Warna Aksen
                            </label>
                            <div class="flex items-center gap-3">
                                <input id="header_color" type="color" name="header_color" value="#5E0006"
                                    class="h-11 w-16 shrink-0 cursor-pointer rounded-lg border border-white/15 bg-white/5 p-1" />
                                <span id="header_color_value" class="text-sm font-mono text-white/50">#5E0006</span>
                            </div>
                            <p class="text-xs text-white/30">Mewarnai tombol putar, garis label, garis waktu, dan cahaya
                                kartu banner.</p>
                        </div>

                        {{-- header_title (teks badge) --}}
                        <div class="flex flex-col gap-1.5">
                            <label for="header_title" class="text-sm font-semibold uppercase tracking-widest text-white/60">
                                Judul Badge
                            </label>
                            <input type="text" id="header_title" name="header_title" placeholder="Misal: Rilisan Terbaru"
                                class="bg-white/5 border border-white/15 text-white placeholder-white/30 p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition" />
                        </div>

                        {{-- header_img --}}
                        <div class="flex flex-col gap-1.5">
                            <label for="header_img" class="text-sm font-semibold uppercase tracking-widest text-white/60">
                                Gambar Header
                            </label>
                            <input type="file" id="header_img" name="header_img" accept="image/jpeg,image/jpg,image/png"
                                class="w-full bg-white/5 border border-white/15 border-dashed text-white/50 p-3 rounded-lg cursor-pointer
                                    file:mr-4 file:py-1.5 file:px-3 file:rounded-md file:border-0
                                    file:text-sm file:font-semibold file:bg-red-950 file:text-white
                                    hover:file:bg-red-900 transition" />
                            <p class="text-xs text-white/30">Gambar maks 1MB.</p>
                            <p id="error_header_img" class="hidden text-xs text-red-400"></p>
                        </div>

                        {{-- header_name --}}
                        <div class="flex flex-col gap-1.5">
                            <label for="header_name" class="text-sm font-semibold uppercase tracking-widest text-white/60">
                                Nama
                            </label>
                            <input type="text" id="header_name" name="header_name" placeholder="Masukkan nama header..."
                                class="bg-white/5 border border-white/15 text-white placeholder-white/30 p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition" />
                        </div>

                        {{-- header_description --}}
                        <div class="flex flex-col gap-1.5">
                            <label for="header_description"
                                class="text-sm font-semibold uppercase tracking-widest text-white/60">
                                Deskripsi
                            </label>
                            <textarea id="header_description" name="header_description" rows="2" placeholder="Masukkan deskripsi header..."
                                class="bg-white/5 border border-white/15 text-white placeholder-white/30 p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition resize-none"></textarea>
                        </div>

                        {{-- link_header --}}
                        <div class="flex flex-col gap-1.5">
                            <label for="link_header" class="text-sm font-semibold uppercase tracking-widest text-white/60">
                                Link Header
                            </label>
                            <input type="text" id="link_header" name="link_header" placeholder="https://..."
                                class="bg-white/5 border border-white/15 text-white placeholder-white/30 p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition" />
                        </div>

                        {{-- header_background --}}
                        <div class="flex flex-col gap-1.5">
                            <label for="header_background"
                                class="text-sm font-semibold uppercase tracking-widest text-white/60">
                                Cover Background (gambar/video)
                            </label>
                            <input type="file" id="header_background" name="header_background"
                                accept="image/jpeg,image/jpg,image/png,video/mp4,video/quicktime,video/x-msvideo,video/x-matroska,video/webm"
                                class="w-full bg-white/5 border border-white/15 border-dashed text-white/50 p-3 rounded-lg cursor-pointer
                                    file:mr-4 file:py-1.5 file:px-3 file:rounded-md file:border-0
                                    file:text-sm file:font-semibold file:bg-red-950 file:text-white
                                    hover:file:bg-red-900 transition" />
                            <p class="text-xs text-white/30">Gambar maks 1MB &middot; Video maks 25MB.</p>
                            <p id="error_header_background" class="hidden text-xs text-red-400"></p>
                        </div>

                        {{-- header_poster --}}
                        <div class="flex flex-col gap-1.5">
                            <label for="header_poster"
                                class="text-sm font-semibold uppercase tracking-widest text-white/60">
                                Gambar Cadangan HD (untuk video)
                            </label>
                            <input type="file" id="header_poster" name="header_poster" accept="image/jpeg,image/png"
                                class="w-full bg-white/5 border border-white/15 border-dashed text-white/50 p-3 rounded-lg cursor-pointer
                                    file:mr-4 file:py-1.5 file:px-3 file:rounded-md file:border-0
                                    file:text-sm file:font-semibold file:bg-red-950 file:text-white
                                    hover:file:bg-red-900 transition" />
                            <p class="text-xs text-white/30">Tampil saat video dimuat atau tersendat. Ideal 1920x1080, maks
                                2MB.</p>
                        </div>

                        <button type="submit"
                            class="w-full text-white font-bold uppercase tracking-widest p-3 mt-2 bg-red-950 hover:bg-red-900 active:scale-95 transition rounded-lg">
                            Upload Header
                        </button>
                    </form>
                </div>

                {{-- PREVIEW --}}
                <div class="lg:sticky lg:top-8 rounded-3xl border border-white/10 bg-black overflow-hidden">
                    <div class="flex items-center gap-2 px-5 py-3 border-b border-white/10 bg-white/5">
                        <i class="bi bi-eye text-white/40"></i>
                        <span class="text-xs uppercase tracking-widest text-white/40">Tampilan di homepage (hero)</span>
                    </div>

                    {{-- Replika layar pembuka di partials/site/home/header.blade.php. Ukuran memakai cqw
                         (persen lebar panel), jadi proporsinya sama dengan tampilan desktop. --}}
                    <div id="previewStage" class="pv-panggung" style="--warna: #5E0006;">
                        <div id="previewBgEmpty" class="pv-kosong">
                            <i class="bi bi-film text-3xl"></i>
                            <p class="text-xs">Background muncul di sini</p>
                        </div>
                        <img id="previewBgImg" src="" alt="Preview background" class="hidden pv-latar">
                        <video id="previewBgVideo" muted loop playsinline autoplay class="hidden pv-latar"></video>

                        <div class="pv-isi">
                            <p class="pv-label">
                                <span id="previewImgWrapper" class="hidden pv-gambar">
                                    <img id="previewImg" src="" alt="Preview header image">
                                </span>
                                <span id="previewBadgeTitle">Judul badge</span>
                            </p>
                            <h3 id="previewName" class="pv-judul">Nama header</h3>
                            <div class="pv-aksi">
                                <span class="pv-putar"><b><i class="bi bi-play-fill" aria-hidden="true"></i></b> Watch
                                    Video</span>
                                <span id="previewDesc">Deskripsi header</span>
                            </div>
                            <div class="pv-garis" aria-hidden="true"><i></i><i></i></div>
                        </div>
                    </div>

                    {{-- Metadata bantu admin --}}
                    <div class="px-5 py-4 flex flex-col gap-1 border-t border-white/10">
                        <p class="text-xs uppercase text-white/40">Link tujuan tombol "Watch Video"</p>
                        <p id="previewLink" class="text-sm text-white/60 break-all">—</p>
                    </div>
                </div>
            </div>

            {{-- List data header yang udah ditambahkan --}}
            <div>
                <h2 class="font-bold uppercase tracking-wide text-sm mb-4 flex items-center gap-2">
                    <i class="bi bi-card-image text-white/50"></i> Header Tersimpan ({{ $header->count() }})
                </h2>

                @if ($header->isEmpty())
                    @include('partials/cms/empty-state', [
                        'message' => 'Belum ada header yang diupload.',
                    ])
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                        @foreach ($header as $item)
                            @php
                                $bgExtension = strtolower(pathinfo($item->header_background, PATHINFO_EXTENSION));
                                $isVideo = in_array($bgExtension, ['mp4', 'webm', 'mov']);
                            @endphp
                            <div id="item-{{ $item->id_header }}"
                                class="flex scroll-mt-24 items-center gap-3 rounded-2xl border border-white/10 bg-white/5 p-3 transition-colors hover:border-white/20 target:border-white/40 target:bg-white/10 min-w-0">
                                <x-cms.order-controls modul="headers" :id="$item->id_header" :nama="$item->header_name" :posisi="$loop->iteration"
                                    :total="$header->count()" :aktif="true" />
                                <div
                                    class="relative w-24 h-16 sm:w-28 sm:h-20 shrink-0 overflow-hidden rounded-xl border border-white/10 bg-black">
                                    @if ($isVideo)
                                        <video autoplay muted loop playsinline
                                            class="absolute inset-0 w-full h-full object-cover opacity-60">
                                            <source
                                                src="{{ Storage::url('header/background/' . $item->header_background) }}"
                                                type="video/mp4">
                                        </video>
                                    @else
                                        <img src="{{ Storage::url('header/background/' . $item->header_background) }}"
                                            alt="{{ $item->header_name }}" loading="lazy" decoding="async"
                                            class="absolute inset-0 w-full h-full object-cover opacity-60">
                                    @endif
                                    <div class="absolute inset-0 bg-linear-to-t from-black/80 via-black/20 to-transparent">
                                    </div>
                                    <div class="absolute inset-x-2 bottom-1.5 z-10">
                                        <span style="border-color: {{ $item->header_color }}99;"
                                            class="inline-flex items-center gap-1 w-fit max-w-full bg-white/10 backdrop-blur border rounded-full px-1.5 py-0.5 text-xs truncate">
                                            <span style="background-color: {{ $item->header_color }};"
                                                class="w-1.5 h-1.5 shrink-0 rounded-full"></span>
                                            <span class="truncate">{{ $item->header_title }}</span>
                                        </span>
                                    </div>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="font-semibold text-sm text-white truncate">{{ $item->header_name }}</p>
                                    <p class="text-xs text-white/50 line-clamp-2 mt-0.5">{{ $item->header_description }}
                                    </p>
                                    <p class="text-xs text-white/30 break-all line-clamp-1 mt-0.5">
                                        {{ $item->link_header }}</p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    @if (true)
                                        <x-cms.move-first modul="headers" :id="$item->id_header" :nama="$item->header_name"
                                            :posisi="$loop->iteration" />
                                    @endif
                                    @include('partials.cms.header.edit-modal')
                                    @include('partials.cms.header.delete-button')
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <style>
        .pv-panggung {
            position: relative;
            container-type: inline-size;
            aspect-ratio: 16 / 9;
            overflow: hidden;
            color: #fff;
            background: radial-gradient(90% 70% at 15% 85%, color-mix(in srgb, var(--warna) 60%, transparent), transparent), #111;
        }

        .pv-kosong {
            position: absolute;
            inset: 0 0 30% 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            color: rgba(255, 255, 255, 0.3);
        }

        .pv-latar {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .pv-isi {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            align-items: flex-start;
            gap: 1.6cqw;
            padding: 4cqw;
            background: radial-gradient(70% 55% at 0 100%, color-mix(in srgb, var(--warna) 38%, transparent), transparent),
                linear-gradient(180deg, transparent 40%, rgba(0, 0, 0, 0.85));
        }

        .pv-label {
            display: flex;
            align-items: center;
            gap: 1.2cqw;
            font-size: max(9px, 1.4cqw);
            font-weight: 700;
            letter-spacing: 0.24em;
            text-transform: uppercase;
        }

        .pv-gambar {
            padding-right: 1.2cqw;
            border-right: 1px solid rgba(255, 255, 255, 0.4);
        }

        .pv-gambar img {
            height: 4cqw;
            max-width: 12cqw;
            object-fit: contain;
        }

        .pv-judul {
            max-width: 12ch;
            font-size: 8cqw;
            font-weight: 800;
            line-height: 0.95;
            letter-spacing: -0.045em;
            overflow-wrap: anywhere;
        }

        .pv-judul.is-panjang {
            max-width: 20ch;
            font-size: 4.4cqw;
            line-height: 1.05;
        }

        .pv-aksi {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 2cqw;
            font-size: max(9px, 1.5cqw);
        }

        .pv-putar {
            display: inline-flex;
            align-items: center;
            gap: 0.6em;
            padding: 0.35em 1.4em 0.35em 0.35em;
            border-radius: 9999px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.12);
            font-weight: 800;
            letter-spacing: 0.14em;
            text-transform: uppercase;
        }

        .pv-label::before {
            content: "";
            width: 0.4cqw;
            height: 4cqw;
            border-radius: 9999px;
            background: var(--warna);
            box-shadow: 0 0 1.4cqw var(--warna);
        }

        .pv-putar b {
            display: grid;
            place-items: center;
            width: 2.2em;
            height: 2.2em;
            border-radius: 9999px;
            background: var(--warna);
            color: var(--tinta, #fff);
            box-shadow: 0 0 0 1px rgba(255, 255, 255, 0.55), 0 0 1.6cqw var(--warna);
        }

        .pv-garis {
            display: flex;
            gap: 1cqw;
            width: 45%;
            margin-top: 1cqw;
        }

        .pv-garis i {
            flex: 1;
            height: 2px;
            background: rgba(255, 255, 255, 0.3);
        }

        .pv-garis i:first-child {
            background: linear-gradient(90deg, color-mix(in srgb, var(--warna) 65%, #fff) 55%, rgba(255, 255, 255, 0.3) 55%);
        }
    </style>

    <script>
        // ---- field refs ----
        const headerColor = document.getElementById('header_color');
        const headerTitle = document.getElementById('header_title');
        const headerImg = document.getElementById('header_img');
        const headerName = document.getElementById('header_name');
        const headerDescription = document.getElementById('header_description');
        const linkHeader = document.getElementById('link_header');
        const headerBackground = document.getElementById('header_background');

        // ---- preview refs ----
        const colorValueText = document.getElementById('header_color_value');
        const previewStage = document.getElementById('previewStage');
        const previewBadgeTitle = document.getElementById('previewBadgeTitle');
        const previewImgWrapper = document.getElementById('previewImgWrapper');
        const previewImg = document.getElementById('previewImg');
        const previewName = document.getElementById('previewName');
        const previewDesc = document.getElementById('previewDesc');
        const previewLink = document.getElementById('previewLink');
        const previewBgEmpty = document.getElementById('previewBgEmpty');
        const previewBgImg = document.getElementById('previewBgImg');
        const previewBgVideo = document.getElementById('previewBgVideo');

        headerColor?.addEventListener('input', () => {
            const val = headerColor.value;
            colorValueText.textContent = val;
            previewStage.style.setProperty('--warna', val);
            const [r, g, b] = [1, 3, 5].map((i) => parseInt(val.slice(i, i + 2), 16));
            previewStage.style.setProperty('--tinta', 0.299 * r + 0.587 * g + 0.114 * b > 150 ? '#111' : '#fff');
        });

        headerTitle?.addEventListener('input', () => {
            previewBadgeTitle.textContent = headerTitle.value.trim() || 'Judul badge';
        });

        headerName?.addEventListener('input', () => {
            previewName.textContent = headerName.value.trim() || 'Nama header';
            previewName.classList.toggle('is-panjang', previewName.textContent.length > 18);
        });

        headerDescription?.addEventListener('input', () => {
            previewDesc.textContent = headerDescription.value.trim() || 'Deskripsi header';
        });

        linkHeader?.addEventListener('input', () => {
            previewLink.textContent = linkHeader.value.trim() || '—';
        });

        headerImg?.addEventListener('change', (event) => {
            const file = event.target.files[0];
            const errorEl = document.getElementById('error_header_img');
            errorEl.classList.add('hidden');
            if (!file) return;
            if (file.size > 1 * 1024 * 1024) {
                errorEl.textContent = 'Gambar tidak boleh lebih dari 1MB.';
                errorEl.classList.remove('hidden');
                headerImg.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = (e) => {
                previewImg.src = e.target.result;
                previewImgWrapper.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        });

        // Gambar cadangan tampil di pratinjau selagi video belum berjalan.
        document.getElementById('header_poster')?.addEventListener('change', (event) => {
            const file = event.target.files[0];
            if (!file) return previewBgVideo.removeAttribute('poster');
            previewBgVideo.poster = URL.createObjectURL(file);
        });

        headerBackground?.addEventListener('change', (event) => {
            const file = event.target.files[0];
            const errorEl = document.getElementById('error_header_background');
            errorEl.classList.add('hidden');
            if (!file) return;

            const isImage = file.type.startsWith('image/');
            const isVideo = file.type.startsWith('video/');
            const maxImage = 1 * 1024 * 1024;
            const maxVideo = 25 * 1024 * 1024;

            if (isImage && file.size > maxImage) {
                errorEl.textContent = 'Gambar background tidak boleh lebih dari 1MB.';
                errorEl.classList.remove('hidden');
                headerBackground.value = '';
                return;
            }
            if (isVideo && file.size > maxVideo) {
                errorEl.textContent = 'Video background tidak boleh lebih dari 25MB.';
                errorEl.classList.remove('hidden');
                headerBackground.value = '';
                return;
            }

            previewBgEmpty.classList.add('hidden');

            if (isImage) {
                previewBgVideo.classList.add('hidden');
                previewBgVideo.removeAttribute('src');
                const reader = new FileReader();
                reader.onload = (e) => {
                    previewBgImg.src = e.target.result;
                    previewBgImg.classList.remove('hidden');
                };
                reader.readAsDataURL(file);
            } else if (isVideo) {
                previewBgImg.classList.add('hidden');
                previewBgImg.removeAttribute('src');
                previewBgVideo.src = URL.createObjectURL(file);
                previewBgVideo.classList.remove('hidden');
                previewBgVideo.play().catch(() => {});
            }
        });
    </script>
@endsection
