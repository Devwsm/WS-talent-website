@extends('template.innerCirclePublikLayout')

@section('title', ic_teks('tentang.meta.judul'))
@section('deskripsi', ic_teks('tentang.meta.deskripsi'))

{{-- Semua teks di halaman ini bisa diubah dari CMS Inner Circle, tab Konten (bagian "Halaman Tentang"). Daftar hadiah dan
    jadwal acara diambil otomatis dari menu Hadiah dan Acara & QR; langkah dan FAQ dari daftar di tab Konten. --}}
@php
    $langkah = ic_daftar('langkah');
    $faq = ic_daftar('faq');
@endphp
@section('content')
    <section class="ic-hero ic-hero--publik" aria-labelledby="judul-hero">
        <p class="ic-eyebrow">{{ ic_teks('tentang.hero.eyebrow') }}</p>
        <h1 class="ic-judul" id="judul-hero">{{ ic_teks('tentang.hero.judul') }}<span>.</span></h1>
        <p class="ic-deskripsi">{{ ic_html('tentang.hero.deskripsi') }}</p>

        <div class="ic-aksi-baris">
            @if ($sudahMasuk)
                <a href="{{ route('ic.beranda') }}" class="ic-tombol">{{ ic_teks('tentang.tombol.buka') }} <i
                        class="bi bi-arrow-right" aria-hidden="true"></i></a>
            @else
                <a href="{{ route('ic.daftar') }}" class="ic-tombol">{{ ic_teks('tentang.tombol.daftar') }} <i
                        class="bi bi-arrow-right" aria-hidden="true"></i></a>
                <a href="{{ route('ic.masuk') }}"
                    class="ic-tombol ic-tombol--garis">{{ ic_teks('tentang.tombol.masuk') }}</a>
            @endif
        </div>
        <span class="ic-hero__bintang" aria-hidden="true">✳</span>
        <span class="ic-hero__cakram" aria-hidden="true"><span><img
                    src="{{ asset('aset/inner-circle/logo/wsic-wordmark-kompak.webp') }}" alt="" width="420"
                    height="185" decoding="async"></span></span>
    </section>

    {{-- Tiap bagian dibungkus <section class="ic-seksi"> supaya mendapat nomor otomatis (CSS counter), garis pemisah, dan
         animasi muncul saat di-scroll. data-ic-muncul = elemen itu sendiri; data-ic-anak = anak-anaknya muncul berurutan. --}}
    @if ($langkah->isNotEmpty())
        <section class="ic-seksi ic-seksi--langkah" aria-labelledby="ic-h-langkah">
            <div class="ic-bagian-kepala ic-seksi__kepala" data-ic-muncul>
                <span class="ic-seksi__nomor" aria-hidden="true"></span>
                <h2 class="ic-judul-bagian" id="ic-h-langkah">{{ ic_teks('tentang.langkah.judul') }}</h2>
                <span class="ic-seksi__garis" aria-hidden="true"></span>
            </div>
            <ol class="ic-langkah" data-ic-anak>
                @foreach ($langkah as $butir)
                    <li>
                        <h3>{{ $butir->judul }}</h3>
                        <p class="ic-bantuan">{{ ic_html_daftar('langkah', $butir->isi) }}</p>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if ($hadiah->isNotEmpty())
        <section class="ic-seksi ic-seksi--hadiah" aria-labelledby="ic-h-hadiah">
            <div class="ic-bagian-kepala ic-seksi__kepala" data-ic-muncul>
                <span class="ic-seksi__nomor" aria-hidden="true"></span>
                <h2 class="ic-judul-bagian" id="ic-h-hadiah">{{ ic_teks('tentang.hadiah.judul') }}</h2>
                <span class="ic-seksi__garis" aria-hidden="true"></span>
            </div>
            <div class="ic-grid ic-grid--2" data-ic-anak>
                @foreach ($hadiah as $reward)
                    <x-inner-circle.ubin-hadiah :reward="$reward" :lebar="$loop->last && $hadiah->count() % 2 === 1" :href="$sudahMasuk ? route('ic.hadiah') : route('ic.daftar')" :tampil-tag="false" />
                @endforeach
            </div>
        </section>
    @endif

    <section class="ic-seksi ic-seksi--acara" aria-labelledby="ic-h-acara">
        <div class="ic-bagian-kepala ic-seksi__kepala" data-ic-muncul>
            <span class="ic-seksi__nomor" aria-hidden="true"></span>
            <h2 class="ic-judul-bagian" id="ic-h-acara">{{ ic_teks('tentang.acara.judul') }}</h2>
            <span class="ic-seksi__garis" aria-hidden="true"></span>
        </div>
        @if ($acara->isNotEmpty())
            <div class="ic-daftar" data-ic-anak>
                @foreach ($acara as $event)
                    <x-inner-circle.kartu-event :event="$event" :info="true" />
                @endforeach
            </div>
        @else
            <div class="ic-panel" data-ic-muncul>
                <p class="ic-bantuan">{{ ic_html('tentang.acara.kosong') }}</p>
            </div>
        @endif
    </section>

    @if ($faq->isNotEmpty())
        <section class="ic-seksi ic-seksi--faq" aria-labelledby="ic-h-faq">
            <div class="ic-bagian-kepala ic-seksi__kepala" data-ic-muncul>
                <span class="ic-seksi__nomor" aria-hidden="true"></span>
                <h2 class="ic-judul-bagian" id="ic-h-faq">{{ ic_teks('tentang.faq.judul') }}</h2>
                <span class="ic-seksi__garis" aria-hidden="true"></span>
            </div>
            <div class="ic-faq" data-ic-anak>
                @foreach ($faq as $butir)
                    <details>
                        <summary>{{ $butir->judul }}</summary>
                        <p>{{ ic_html_daftar('faq', $butir->isi) }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif

    @unless ($sudahMasuk)
        <section class="ic-cta-akhir" aria-labelledby="judul-cta" data-ic-muncul="zoom">
            <h2 id="judul-cta">{{ ic_teks('tentang.cta.judul') }}</h2>
            <p>{{ ic_html('tentang.cta.deskripsi') }}</p>
            <div class="ic-aksi-baris">
                <a href="{{ route('ic.daftar') }}"
                    class="ic-tombol ic-tombol--terang">{{ ic_teks('tentang.tombol.daftar') }}</a>
                <a href="{{ route('ic.masuk') }}" class="ic-tombol ic-tombol--garis">{{ ic_teks('tentang.cta.masuk') }}</a>
            </div>
        </section>
    @endunless

    <script>
        /* Animasi halaman penjelasan. Prinsip sama dengan situs publik: konten SELALU terlihat secara default. Elemen yang
               masih di bawah layar baru disembunyikan oleh script ini tepat sebelum dimunculkan lagi, jadi kalau script gagal
               halaman tetap tampil utuh. Mati otomatis bila perangkat memakai "reduce motion". */
        (function() {
            const bar = document.querySelector(".ic-bar");
            if (bar) {
                const tandai = () => bar.classList.toggle("ic-bar--tersangkut", window.scrollY > 8);
                window.addEventListener("scroll", tandai, {
                    passive: true
                });
                tandai();
            }

            if (window.matchMedia("(prefers-reduced-motion: reduce)").matches || !("IntersectionObserver" in window))
                return;

            const daftar = [];
            document.querySelectorAll("[data-ic-muncul]").forEach((el) => {
                daftar.push({
                    el,
                    urut: 0,
                    tipe: el.dataset.icMuncul || "naik"
                });
            });
            document.querySelectorAll("[data-ic-anak]").forEach((induk) => {
                Array.from(induk.children).forEach((el, i) => {
                    daftar.push({
                        el,
                        urut: i,
                        tipe: induk.dataset.icAnak || "naik"
                    });
                });
            });

            const menunggu = new Set();

            function tampilkan(el) {
                if (!menunggu.has(el)) return;
                menunggu.delete(el);
                io.unobserve(el);
                el.classList.add("ic-muncul");
                // setelah transisi selesai, lepas kelas bantu supaya hover/transisi bawaan elemen kembali normal
                const tipe = el.dataset.icTipe || "naik";
                const urut = parseInt(el.style.getPropertyValue("--ic-urut") || "0", 10);
                setTimeout(() => {
                    el.classList.remove("ic-tunggu", "ic-muncul", "ic-tunggu--" + tipe);
                    el.style.removeProperty("--ic-urut");
                }, 1100 + urut * 90);
            }

            const io = new IntersectionObserver((entri) => {
                entri.forEach((e) => {
                    if (e.isIntersecting) tampilkan(e.target);
                });
            }, {
                rootMargin: "0px 0px -8% 0px"
            });

            const tinggi = window.innerHeight;
            daftar.forEach(({
                el,
                urut,
                tipe
            }) => {
                const r = el.getBoundingClientRect();
                if (r.bottom <= 0 || r.top < tinggi * 0.92) return; // sudah terlihat atau sudah terlewat
                el.classList.add("ic-tunggu", "ic-tunggu--" + tipe);
                el.dataset.icTipe = tipe;
                el.style.setProperty("--ic-urut", Math.min(urut, 5));
                menunggu.add(el);
                io.observe(el);
            });

            // Jaring pengaman: di dasar halaman semua yang tersisa langsung dimunculkan.
            window.addEventListener("scroll", () => {
                if (!menunggu.size) return;
                const sisa = document.documentElement.scrollHeight - window.innerHeight - window.scrollY;
                if (sisa <= 4) Array.from(menunggu).forEach(tampilkan);
            }, {
                passive: true
            });
        })();
    </script>
@endsection
