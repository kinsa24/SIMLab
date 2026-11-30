<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_opname_keterangans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barangs')->cascadeOnDelete();
            $table->string('periode');
            $table->text('keterangan')->nullable();
            $table->timestamps();

            // Satu catatan per barang per periode. Sisa bersifat global (semua
            // sumber dana), jadi catatan tidak dipisah per sumber.
            $table->unique(['barang_id', 'periode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_opname_keterangans');
    }
};
