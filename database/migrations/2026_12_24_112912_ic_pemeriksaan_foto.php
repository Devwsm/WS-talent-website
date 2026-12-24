<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kamera kehadiran: hanya menambah satu kolom kosong, data yang sudah ada tidak berubah. */
    public function up(): void
    {
        Schema::table('ic_pemeriksaan', function (Blueprint $table) {
            $table->string('foto', 100)->nullable()->after('catatan_anggota');
        });
    }

    public function down(): void
    {
        Schema::table('ic_pemeriksaan', function (Blueprint $table) {
            $table->dropColumn('foto');
        });
    }
};