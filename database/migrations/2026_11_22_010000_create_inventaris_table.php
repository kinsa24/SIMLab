<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventaris', function (Blueprint $table) {
            $table->id();

            // Register aset tetap lab: bukan stok, tidak dipinjamkan.
            $table->string('kode_barang')->nullable();
            $table->string('nup')->nullable();
            $table->string('nama_barang');
            $table->string('merk_tipe')->nullable();
            $table->unsignedSmallInteger('tahun_perolehan');
            $table->unsignedInteger('jumlah')->default(1);
            $table->foreignId('laboratorium_id')->constrained('laboratoriums');
            $table->enum('kondisi', ['B', 'RR', 'RB']);
            $table->string('foto')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index('kondisi', 'inventaris_kondisi_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventaris');
    }
};
