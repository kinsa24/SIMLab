<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peminjaman_details', function (Blueprint $table) {
            // Pembagian unit yang dialokasikan saat pengajuan disetujui.
            // 0/0 pada data lama berarti seluruh unit berasal dari stok sistem.
            $table->unsignedInteger('jumlah_dari_stok_sistem')->default(0)->after('jumlah');
            $table->unsignedInteger('jumlah_dari_stok_bekas')->default(0)->after('jumlah_dari_stok_sistem');
        });
    }

    public function down(): void
    {
        Schema::table('peminjaman_details', function (Blueprint $table) {
            $table->dropColumn(['jumlah_dari_stok_sistem', 'jumlah_dari_stok_bekas']);
        });
    }
};
