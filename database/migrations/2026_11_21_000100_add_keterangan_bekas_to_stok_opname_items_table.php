<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stok_opname_items', function (Blueprint $table) {
            // Keterangan terpisah untuk baris bekas (sisa pakai alat). Kolom
            // `keterangan` yang lama dipakai khusus barang baru.
            $table->string('keterangan_bekas', 120)->nullable()->after('keterangan');
        });
    }

    public function down(): void
    {
        Schema::table('stok_opname_items', function (Blueprint $table) {
            $table->dropColumn('keterangan_bekas');
        });
    }
};
