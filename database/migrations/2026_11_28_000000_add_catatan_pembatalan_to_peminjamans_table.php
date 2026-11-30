<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peminjamans', function (Blueprint $table) {
            // Catatan pembatalan diisi sistem (bukan admin) saat pengajuan yang
            // sudah disetujui dibatalkan, mis. karena barang tidak diambil.
            $table->text('catatan_pembatalan')->nullable()->after('catatan_penolakan');
        });
    }

    public function down(): void
    {
        Schema::table('peminjamans', function (Blueprint $table) {
            $table->dropColumn('catatan_pembatalan');
        });
    }
};
