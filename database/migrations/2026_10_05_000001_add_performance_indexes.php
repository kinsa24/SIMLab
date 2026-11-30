<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peminjamans', function (Blueprint $table) {
            $table->index(['status', 'created_at']);
            $table->index('tanggal_pinjam');
        });

        Schema::table('peminjaman_details', function (Blueprint $table) {
            $table->index(['status', 'barang_id']);
        });

        Schema::table('stok_opnames', function (Blueprint $table) {
            $table->index('tanggal_opname');
        });
    }

    public function down(): void
    {
        Schema::table('peminjamans', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropIndex(['tanggal_pinjam']);
        });

        Schema::table('peminjaman_details', function (Blueprint $table) {
            $table->dropIndex(['status', 'barang_id']);
        });

        Schema::table('stok_opnames', function (Blueprint $table) {
            $table->dropIndex(['tanggal_opname']);
        });
    }
};
