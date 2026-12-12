<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kompensasi poin untuk pengaduan anggota.
     *
     * - `kompensasi_poin`: jumlah poin yang diberikan tim saat menyelesaikan pengaduan (kosong = belum ada kompensasi).
     * - `kompensasi_poin_id`: baris buku besar poin (ic_poin) hasil kompensasi itu, sebagai jejak.
     *
     * Kolom kosong berarti tidak ada kompensasi, jadi pengaduan lama tidak berubah. Kompensasi hanya bisa diberikan
     * sekali per pengaduan.
     */
    public function up(): void
    {
        Schema::table('ic_pengaduan', function (Blueprint $table) {
            $table->unsignedInteger('kompensasi_poin')->nullable()->after('catatan_admin');
            $table->unsignedBigInteger('kompensasi_poin_id')->nullable()->after('kompensasi_poin');
        });
    }

    public function down(): void
    {
        Schema::table('ic_pengaduan', function (Blueprint $table) {
            $table->dropColumn(['kompensasi_poin', 'kompensasi_poin_id']);
        });
    }
};