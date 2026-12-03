<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jawaban tiap pertanyaan untuk satu kiriman feedback. `pertanyaan` menyimpan
 * salinan teks pertanyaan saat dijawab, sehingga admin bebas menghapus/ubah
 * pertanyaan tanpa menghilangkan riwayat jawaban yang sudah masuk. `nilai`
 * memakai skala kepuasan 1–5.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback_jawabans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feedback_id')
                ->constrained('feedbacks')
                ->cascadeOnDelete();
            $table->foreignId('feedback_pertanyaan_id')
                ->nullable()
                ->constrained('feedback_pertanyaans')
                ->nullOnDelete();
            $table->text('pertanyaan');
            $table->unsignedTinyInteger('nilai');
            $table->timestamps();

            $table->unique(['feedback_id', 'feedback_pertanyaan_id'], 'feedback_jawabans_unik_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_jawabans');
    }
};
