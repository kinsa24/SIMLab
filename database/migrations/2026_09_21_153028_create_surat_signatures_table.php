<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('surat_signatures', function (Blueprint $table) {
            $table->id();
            $table->string('token')->unique()->index();
            $table->string('jenis_surat');
            $table->string('penandatangan_nama');
            $table->string('penandatangan_jabatan');
            $table->string('penandatangan_nip')->nullable();
            $table->date('tanggal_terbit');
            $table->text('perihal');
            $table->json('detail');
            $table->enum('status', ['valid', 'dibatalkan'])->default('valid');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_signatures');
    }
};
