@props(['event', 'pemenang', 'statusGl', 'poinGl', 'poinMandiri'])
{{-- Kamera kehadiran: info dulu, lalu izin kamera, ambil foto, kirim. Perilakunya di resources/js/ic-kamera.js.
     Sengaja tanpa tombol pilih berkas: foto harus diambil langsung. --}}
<x-ic.modal id="modal-kamera" judul="Kamera kehadiran" :eyebrow="$event->venue" lembar>
    <div class="ic-kamera" data-ic-kamera>
        <div class="ic-kamera__langkah" data-kamera-langkah="info">
            <p class="ic-bantuan"><b>Ini cara cadangan untuk check-in.</b> Pakai kalau lokasi HP atau pindai QR
                bermasalah. Ambil foto langsung di acara, lalu tim WSM yang mengecek.</p>
            <x-ic.attendance-points :event="$event" :pemenang="$pemenang" :status-gl="$statusGl" :poin-gl="$poinGl"
                :poin-mandiri="$poinMandiri" />
            <p class="ic-bantuan">Biar cepat dikonfirmasi, selfie dengan panggung atau suasana acara terlihat, ya.</p>
            <p class="ic-bantuan">Cuma bisa dikirim satu kali per acara. Fotomu hanya dilihat tim WSM.</p>
            <button type="button" class="ic-tombol ic-tombol--penuh" data-kamera-buka>
                <i class="bi bi-camera-fill" aria-hidden="true"></i> Buka kamera</button>
        </div>

        <div class="ic-kamera__langkah" data-kamera-langkah="bidik" hidden>
            <video class="ic-kamera__layar" data-kamera-video playsinline muted></video>
            <button type="button" class="ic-tombol ic-tombol--penuh" data-kamera-ambil>Ambil foto</button>
            <button type="button" class="ic-tombol ic-tombol--terang ic-tombol--penuh" data-kamera-balik>
                <i class="bi bi-arrow-repeat" aria-hidden="true"></i> Ganti kamera depan/belakang</button>
        </div>

        <form method="POST" action="{{ route('ic.pemeriksaan.foto') }}" enctype="multipart/form-data"
            class="ic-kamera__langkah" data-kamera-langkah="kirim" hidden>
            @csrf
            <input type="hidden" name="acara" value="{{ $event->kode }}">
            <input type="file" name="foto" data-kamera-berkas hidden tabindex="-1" aria-hidden="true">
            <canvas class="ic-kamera__layar" data-kamera-hasil role="img" aria-label="Pratinjau fotomu"></canvas>
            <label class="ic-label" for="ic-kamera-catatan">Catatan (opsional)</label>
            <input class="ic-input" id="ic-kamera-catatan" name="catatan" maxlength="300"
                placeholder="Contoh: aku di dekat FOH">
            <button type="submit" class="ic-tombol ic-tombol--penuh" data-kamera-kirim>Kirim ke tim WSM</button>
            <button type="button" class="ic-tombol ic-tombol--terang ic-tombol--penuh" data-kamera-ulang>Foto
                ulang</button>
        </form>

        <p class="ic-galat ic-galat--blok" role="alert" data-kamera-galat hidden></p>
    </div>
</x-ic.modal>
