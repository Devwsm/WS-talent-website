<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('headers', function (Blueprint $table) {
            // Gambar HD yang tampil selagi video header dimuat atau tersendat. Boleh kosong.
            $table->string('header_poster')->nullable()->after('header_background');
        });
    }

    public function down(): void
    {
        Schema::table('headers', function (Blueprint $table) {
            $table->dropColumn('header_poster');
        });
    }
};