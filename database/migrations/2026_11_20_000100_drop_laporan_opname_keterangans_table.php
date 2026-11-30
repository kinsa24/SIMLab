<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keterangan laporan stok opname kini diambil langsung dari
 * `stok_opname_items.keterangan`. Tabel catatan terpisah tidak dipakai lagi
 * agar tidak ada dua sumber data yang bisa berbeda.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('laporan_opname_keterangans');
    }

    public function down(): void
    {
        Schema::create('laporan_opname_keterangans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barangs')->cascadeOnDelete();
            $table->string('periode');
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->unique(['barang_id', 'periode']);
        });
    }
};
