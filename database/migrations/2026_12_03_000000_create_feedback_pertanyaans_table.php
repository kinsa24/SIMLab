<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pertanyaan penilaian kepuasan per kategori layanan feedback. Dibuat &
 * dikelola admin secara dinamis (halaman terpisah per kategori). Tiap
 * pertanyaan dijawab dengan skala kepuasan 1–5.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback_pertanyaans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feedback_kategori_id')
                ->constrained('feedback_kategoris')
                ->cascadeOnDelete();
            $table->text('pertanyaan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_pertanyaans');
    }
};
