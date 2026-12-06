<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Riwayat GL gratis tetap tersimpan walau acaranya dihapus.
     *
     * Sebelumnya `ic_gl_antrean.event_id` bersifat cascade, jadi menghapus acara ikut menghapus semua pendaftaran GL
     * dan hilang pula dari Riwayat aktivitas anggota. Sekarang:
     * - `event_id` boleh kosong dan kuncinya `nullOnDelete`: saat acara dihapus, barisnya tetap ada dengan event_id kosong.
     * - Ringkasan acara (kode, tanggal, venue, kota) disalin ke baris antrean. Penyalinan terjadi otomatis sesaat
     *   sebelum acara dihapus (lihat ic_event::booted). Sandi dan username acara TIDAK disalin.
     * - Baris yang sudah ada diisi ringkasannya sekarang, supaya aman walau suatu hari acara terhapus lewat jalur lain.
     *
     * Tidak ada data yang diubah atau dihapus. Cadangan database tetap dianjurkan sebelum push.
     */
    public function up(): void
    {
        Schema::table('ic_gl_antrean', function (Blueprint $table) {
            $table->string('event_kode', 255)->nullable()->after('event_id');
            $table->date('event_tanggal')->nullable()->after('event_kode');
            $table->string('event_venue', 255)->nullable()->after('event_tanggal');
            $table->string('event_kota', 255)->nullable()->after('event_venue');
        });

        Schema::table('ic_gl_antrean', function (Blueprint $table) {
            $table->dropForeign(['event_id']);
        });

        Schema::table('ic_gl_antrean', function (Blueprint $table) {
            $table->unsignedBigInteger('event_id')->nullable()->change();
        });

        Schema::table('ic_gl_antrean', function (Blueprint $table) {
            $table->foreign('event_id')->references('id_event')->on('ic_events')->nullOnDelete();
        });

        DB::table('ic_events')
            ->select('id_event', 'kode', 'tanggal', 'venue', 'kota')
            ->orderBy('id_event')
            ->each(function ($e) {
                DB::table('ic_gl_antrean')->where('event_id', $e->id_event)->update([
                    'event_kode' => $e->kode,
                    'event_tanggal' => $e->tanggal,
                    'event_venue' => $e->venue,
                    'event_kota' => $e->kota,
                ]);
            });
    }

    /**
     * Mengembalikan struktur lama. Baris GL yang acaranya sudah terhapus (event_id kosong) ikut dihapus karena kolom
     * kembali wajib terisi.
     */
    public function down(): void
    {
        DB::table('ic_gl_antrean')->whereNull('event_id')->delete();

        Schema::table('ic_gl_antrean', function (Blueprint $table) {
            $table->dropForeign(['event_id']);
        });

        Schema::table('ic_gl_antrean', function (Blueprint $table) {
            $table->unsignedBigInteger('event_id')->nullable(false)->change();
        });

        Schema::table('ic_gl_antrean', function (Blueprint $table) {
            $table->foreign('event_id')->references('id_event')->on('ic_events')->cascadeOnDelete();
            $table->dropColumn(['event_kode', 'event_tanggal', 'event_venue', 'event_kota']);
        });
    }
};