{{-- Tambah poin ke banyak anggota: cari, pilih, isi poin dan alasan, lalu konfirmasi. Pilihan tetap tersimpan
    walau kata pencarian diganti. Bila validasi gagal, pilihan sebelumnya dipulihkan. --}}
@php
    $lama = collect((array) old('anggota'))->filter(fn($id) => is_numeric($id));
    $terpilihAwal = $lama->isEmpty()
        ? []
        : \App\Models\member::query()
            ->whereKey($lama->all())
            ->get()
            ->map(fn($m) => ['id' => $m->id_member, 'nama' => $m->nama, 'kode' => $m->kode_member])
            ->all();
    $maksAnggota = (int) config('inner_circle.poin.massal_maks', 100);
    $isian =
        'bg-white/5 border border-white/15 text-white placeholder-white/30 p-3 rounded-lg focus:outline-none focus:border-red-900 focus:ring-1 focus:ring-red-900 transition';
@endphp

<details id="poinMassal" class="group overflow-hidden rounded-3xl border-2 border-red-950 bg-white/5"
    @if ($lama->isNotEmpty()) open @endif>
    <summary
        class="flex cursor-pointer list-none flex-col gap-3 bg-red-950/10 p-4 transition-colors hover:bg-red-950/20 sm:flex-row sm:items-center sm:justify-between md:p-5">
        <span class="flex items-center gap-4 min-w-0">
            <span aria-hidden="true"
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-red-950 text-xl">
                <i class="bi bi-people-fill"></i>
            </span>
            <span class="flex min-w-0 flex-col gap-0.5">
                <span class="text-base font-bold uppercase tracking-wide">Tambah poin ke banyak anggota</span>
                <span class="text-sm text-white/60">Pilih beberapa anggota lalu beri poin sekaligus, tidak perlu satu per
                    satu.</span>
            </span>
        </span>
        <span
            class="inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-full bg-red-950 px-5 text-sm font-bold">
            <span class="group-open:hidden">Buka</span>
            <span class="hidden group-open:inline">Tutup</span>
            <i class="bi bi-chevron-down transition-transform group-open:rotate-180" aria-hidden="true"></i>
        </span>
    </summary>

    <form method="POST" action="{{ route('ic.admin.anggota.poin-massal') }}" id="formPoinMassal"
        data-cari="{{ route('ic.admin.anggota.cari') }}" data-maks="{{ $maksAnggota }}" data-swal-confirm
        data-confirm-title="Tambah poin?" data-confirm-button="Ya, tambah" data-confirm-icon="question"
        data-confirm-loading="Menambahkan poin..."
        class="grid grid-cols-1 lg:grid-cols-2 gap-5 border-t border-white/10 p-4 md:p-5">
        @csrf
        <input type="hidden" name="token" value="{{ \Illuminate\Support\Str::uuid() }}">

        <div class="flex flex-col gap-3 min-w-0">
            <label for="massal-cari" class="text-sm font-semibold uppercase tracking-widest text-white/60">
                1. Cari dan pilih anggota
            </label>
            <input type="search" id="massal-cari" maxlength="60" autocomplete="off"
                placeholder="Ketik minimal 2 huruf: nama, email, atau kode" class="{{ $isian }}">
            <div class="flex items-center justify-between gap-2">
                <p id="massal-info" role="status" class="text-xs text-white/50"></p>
                <button type="button" id="massal-semua" hidden class="shrink-0 text-xs font-semibold underline">
                    Pilih semua hasil
                </button>
            </div>
            <ul id="massal-hasil" class="flex max-h-72 flex-col gap-1.5 overflow-y-auto"></ul>
        </div>

        <div class="flex flex-col gap-4 min-w-0">
            <div class="flex flex-col gap-2">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm font-semibold uppercase tracking-widest text-white/60">
                        Terpilih (<span id="massal-jumlah">0</span>/{{ $maksAnggota }})
                    </p>
                    <button type="button" id="massal-kosongkan" hidden class="text-xs font-semibold underline">
                        Kosongkan
                    </button>
                </div>
                <p id="massal-kosong" class="text-xs text-white/40">Belum ada anggota dipilih.</p>
                <ul id="massal-terpilih" class="flex max-h-40 flex-wrap gap-2 overflow-y-auto"></ul>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="massal-poin" class="text-sm font-semibold uppercase tracking-widest text-white/60">
                    2. Poin untuk tiap anggota
                </label>
                <input type="number" id="massal-poin" name="jumlah" min="1"
                    max="{{ config('inner_circle.poin.manual_maks') }}"
                    value="{{ old('anggota') ? old('jumlah') : '' }}" required class="{{ $isian }}">
                <p id="massal-total" class="text-xs text-white/50"></p>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="massal-catatan" class="text-sm font-semibold uppercase tracking-widest text-white/60">
                    3. Alasan
                </label>
                <textarea id="massal-catatan" name="catatan" rows="2" maxlength="160" required
                    placeholder="Mis. hadir di acara privat" class="{{ $isian }}">{{ old('anggota') ? old('catatan') : '' }}</textarea>
                <p class="text-xs text-white/40">Alasan ini tercatat di riwayat poin tiap anggota.</p>
            </div>

            <button type="submit" id="massal-kirim" disabled
                class="h-12 px-6 rounded-lg bg-red-950 text-white font-bold uppercase tracking-widest hover:bg-red-900 transition disabled:opacity-50 disabled:cursor-not-allowed">
                Tambah poin
            </button>
        </div>
    </form>
</details>

@push('scripts')
    <script>
        (() => {
            const form = document.getElementById('formPoinMassal');
            if (!form) return;

            const el = (id) => document.getElementById('massal-' + id);
            const maks = Number(form.dataset.maks);
            const angka = (n) => Number(n).toLocaleString('id-ID');
            const terpilih = new Map(@json($terpilihAwal).map((a) => [a.id, a]));
            let hasil = [];
            let jeda, permintaan;

            const buat = (tag, kelas, teks) => {
                const node = document.createElement(tag);
                node.className = kelas;
                if (teks !== undefined) node.textContent = teks;
                return node;
            };

            const gambarHasil = () => {
                el('hasil').replaceChildren(...hasil.map((a) => {
                    const li = buat('li', '');
                    const label = buat('label',
                        'flex cursor-pointer items-center gap-3 rounded-xl border border-white/10 p-3'
                        );
                    const cek = buat('input', 'w-5 h-5 shrink-0');
                    cek.type = 'checkbox';
                    cek.checked = terpilih.has(a.id);
                    cek.disabled = !cek.checked && terpilih.size >= maks;
                    cek.addEventListener('change', () => {
                        cek.checked ? terpilih.set(a.id, a) : terpilih.delete(a.id);
                        segarkan();
                    });
                    const teks = buat('span', 'flex min-w-0 flex-1 flex-col');
                    teks.append(
                        buat('span', 'truncate text-sm font-semibold', a.nama),
                        buat('span', 'truncate text-xs text-white/50', `${a.kode} · ${a.email}`),
                    );
                    label.append(cek, teks, buat('span', 'shrink-0 text-xs text-white/50',
                        `${angka(a.poin)} poin`));
                    li.append(label);
                    return li;
                }));
                el('semua').hidden = hasil.length === 0;
            };

            const segarkan = () => {
                gambarHasil();
                const daftar = [...terpilih.values()];

                el('terpilih').replaceChildren(...daftar.map((a) => {
                    const li = buat('li',
                        'flex items-center gap-2 rounded-full border border-white/15 px-3 py-1 text-xs font-semibold'
                        );
                    const hapus = buat('button', 'bi bi-x-lg');
                    hapus.type = 'button';
                    hapus.setAttribute('aria-label', `Hapus ${a.nama} dari pilihan`);
                    hapus.addEventListener('click', () => {
                        terpilih.delete(a.id);
                        segarkan();
                    });
                    const isian = buat('input', '');
                    isian.type = 'hidden';
                    isian.name = 'anggota[]';
                    isian.value = a.id;
                    li.append(buat('span', '', `${a.nama} (${a.kode})`), hapus, isian);
                    return li;
                }));

                const poin = Number(el('poin').value) || 0;
                el('jumlah').textContent = daftar.length;
                el('kosong').hidden = daftar.length > 0;
                el('kosongkan').hidden = daftar.length === 0;
                el('kirim').disabled = daftar.length === 0;
                el('total').textContent = daftar.length && poin > 0 ?
                    `Total ${angka(poin * daftar.length)} poin untuk ${daftar.length} anggota.` : '';

                // Isi popup konfirmasi bawaan (data-swal-confirm).
                form.dataset.confirmMessage =
                    `${angka(poin)} poin akan ditambahkan ke ${daftar.length} anggota ini.`;
                form.dataset.confirmDaftar = JSON.stringify(daftar.map((a) => ({
                    judul: `${a.nama} (${a.kode})`
                })));
            };

            const cari = async () => {
                const q = el('cari').value.trim();
                permintaan?.abort();
                hasil = [];
                gambarHasil();
                if (q.length < 2) {
                    el('info').textContent = '';
                    return;
                }

                permintaan = new AbortController();
                el('info').textContent = 'Mencari...';
                try {
                    const r = await fetch(`${form.dataset.cari}?q=${encodeURIComponent(q)}`, {
                        headers: {
                            Accept: 'application/json'
                        },
                        signal: permintaan.signal,
                    });
                    if (!r.ok) throw new Error(r.status);
                    const data = await r.json();
                    hasil = data.anggota;
                    el('info').textContent = data.total === 0 ? 'Tidak ada anggota yang cocok.' :
                        data.total > hasil.length ?
                        `${hasil.length} dari ${data.total} hasil. Ketik lebih lengkap untuk mempersempit.` :
                        `${data.total} hasil.`;
                    gambarHasil();
                } catch (e) {
                    if (e.name !== 'AbortError') el('info').textContent =
                        'Pencarian gagal. Muat ulang halaman lalu coba lagi.';
                }
            };

            el('cari').addEventListener('input', () => {
                clearTimeout(jeda);
                jeda = setTimeout(cari, 350);
            });
            // Enter di kolom cari tidak boleh mengirim formulir.
            el('cari').addEventListener('keydown', (e) => {
                if (e.key !== 'Enter') return;
                e.preventDefault();
                clearTimeout(jeda);
                cari();
            });
            el('semua').addEventListener('click', () => {
                for (const a of hasil) {
                    if (terpilih.size >= maks) break;
                    terpilih.set(a.id, a);
                }
                segarkan();
            });
            el('kosongkan').addEventListener('click', () => {
                terpilih.clear();
                segarkan();
            });
            el('poin').addEventListener('input', segarkan);

            segarkan();
        })();
    </script>
@endpush
