<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * GL gratis punya dua sistem: `undian` (acak, bawaan) dan `rebutan` (first come, first served).
     *
     * Hanya MENAMBAH kolom dengan nilai bawaan `undian`, jadi semua acara dan pendaftaran yang sudah ada tetap
     * berjalan persis seperti sebelumnya. Tidak ada data yang diubah atau dihapus.
     *
     * - ic_events.mode_gl: sistem GL acara itu. Dipilih admin di Atur acara > GL gratis.
     * - ic_gl_antrean.mode: sistem GL saat anggota mendaftar, disalin dari acara. Disimpan di baris supaya Riwayat
     *   aktivitas tetap tahu tipenya (undian atau rebutan) walau acaranya sudah dihapus.
     */
    public function up(): void
    {
        Schema::table('ic_events', function (Blueprint $table) {
            $table->string('mode_gl', 10)->default('undian')->after('kuota_gl');
        });

        Schema::table('ic_gl_antrean', function (Blueprint $table) {
            $table->string('mode', 10)->default('undian')->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('ic_gl_antrean', function (Blueprint $table) {
            $table->dropColumn('mode');
        });

        Schema::table('ic_events', function (Blueprint $table) {
            $table->dropColumn('mode_gl');
        });
    }
};