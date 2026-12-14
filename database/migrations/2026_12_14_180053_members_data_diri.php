<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Data diri tambahan anggota (diisi sukarela dari halaman Profil): domisili, nomor WhatsApp (format 628xxx),
     * serta kegiatan utama (bekerja/kuliah) beserta detailnya. `profil_poin_dapat` mencatat data mana saja yang
     * sudah pernah memberi poin, supaya tiap data hanya memberi poin sekali walau dikosongkan lalu diisi lagi.
     */
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->string('domisili', 80)->nullable();
            $table->string('no_wa', 20)->nullable();
            $table->string('pekerjaan_jenis', 20)->nullable();
            $table->string('pekerjaan_detail', 120)->nullable();
            $table->json('profil_poin_dapat')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn(['domisili', 'no_wa', 'pekerjaan_jenis', 'pekerjaan_detail', 'profil_poin_dapat']);
        });
    }
};