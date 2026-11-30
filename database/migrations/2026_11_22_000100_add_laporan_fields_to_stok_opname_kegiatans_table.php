<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stok_opname_kegiatans', function (Blueprint $table) {
            // Status kini disimpan, bukan dihitung ulang saat halaman dibuka,
            // supaya kegiatan yang sudah lengkap tetap "selesai" walaupun
            // laboratorium baru ditambahkan kemudian.
            $table->string('status')->default('berjalan');
            $table->timestamp('finalized_at')->nullable();
            // Baris laporan final (hasil perhitungan saat semua lab selesai)
            // dibekukan sebagai JSON agar Sisa tidak lagi realtime.
            $table->json('laporan_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stok_opname_kegiatans', function (Blueprint $table) {
            $table->dropColumn(['status', 'finalized_at', 'laporan_snapshot']);
        });
    }
};