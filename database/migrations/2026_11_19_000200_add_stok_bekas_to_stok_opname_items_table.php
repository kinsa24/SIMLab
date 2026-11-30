<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stok_opname_items', function (Blueprint $table) {
            // Hanya diisi untuk alat. Bahan dibiarkan null karena tidak punya
            // stok bekas.
            $table->unsignedInteger('stok_bekas_sistem')->nullable()->after('stok_fisik');
            $table->unsignedInteger('stok_bekas_fisik')->nullable()->after('stok_bekas_sistem');
            $table->integer('selisih_bekas')->nullable()->after('stok_bekas_fisik');
        });
    }

    public function down(): void
    {
        Schema::table('stok_opname_items', function (Blueprint $table) {
            $table->dropColumn(['stok_bekas_sistem', 'stok_bekas_fisik', 'selisih_bekas']);
        });
    }
};
