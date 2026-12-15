<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * WS Inner Circle: waktu online anggota, satu baris per anggota per jam (WIB). `menit` = jumlah menit berbeda dalam
     * jam itu saat anggota membuka halaman atau melakukan sesuatu. Tidak menyimpan alamat halaman, IP, atau perangkat.
     * Hanya menambah tabel baru; tabel lama tidak disentuh.
     */
    public function up(): void
    {
        Schema::create('ic_aktivitas_online', function (Blueprint $table) {
            $table->id('id_online');
            $table->foreignId('member_id')->constrained('members', 'id_member')->cascadeOnDelete();
            $table->date('tanggal');
            $table->unsignedTinyInteger('jam');
            $table->unsignedSmallInteger('menit')->default(1);
            $table->dateTime('terakhir_pada');

            $table->unique(['member_id', 'tanggal', 'jam']);
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ic_aktivitas_online');
    }
};