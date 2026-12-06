<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tombol "Lihat detail" pengumuman jadi opsional dan tujuannya bisa lebih luas.
     *
     * - `cta_label` boleh kosong (pengumuman tanpa tombol memakai cta_tujuan = `tanpa`).
     * - `cta_param`: isian tambahan tujuan tombol. Berisi kode acara bila cta_tujuan = `acara`, atau alamat link
     *   bila cta_tujuan = `tautan`. Kosong untuk tujuan lain.
     *
     * Pengumuman lama tidak berubah: tombolnya tetap tampil ke tujuan yang sama.
     */
    public function up(): void
    {
        Schema::table('ic_broadcasts', function (Blueprint $table) {
            $table->string('cta_label', 30)->nullable()->change();
        });

        Schema::table('ic_broadcasts', function (Blueprint $table) {
            $table->string('cta_param', 500)->nullable()->after('cta_tujuan');
        });
    }

    /** Pengumuman tanpa tombol diberi teks "Lihat detail" dan tujuan Check-in supaya kolom bisa wajib terisi lagi. */
    public function down(): void
    {
        DB::table('ic_broadcasts')->whereNull('cta_label')->update(['cta_label' => 'Lihat detail', 'cta_tujuan' => 'ic.checkin']);

        Schema::table('ic_broadcasts', function (Blueprint $table) {
            $table->dropColumn('cta_param');
        });

        Schema::table('ic_broadcasts', function (Blueprint $table) {
            $table->string('cta_label', 30)->nullable(false)->change();
        });
    }
};