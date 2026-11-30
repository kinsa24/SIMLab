<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kategori layanan untuk feedback kepuasan. Dibuat & dikelola admin secara
 * dinamis; kolom `pesan` berisi pesan panduan opsional per kategori yang
 * ditampilkan di kotak pesan halaman user saat kategori dipilih.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback_kategoris', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->text('pesan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_kategoris');
    }
};
