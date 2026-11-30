<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stok_bekas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barangs')->cascadeOnDelete();
            $table->foreignId('laboratorium_id')->constrained('laboratoriums')->cascadeOnDelete();
            $table->unsignedInteger('jumlah')->default(0);
            $table->timestamps();

            // Satu saldo bekas per barang di tiap laboratorium.
            $table->unique(['barang_id', 'laboratorium_id'], 'stok_bekas_barang_lab_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_bekas');
    }
};
