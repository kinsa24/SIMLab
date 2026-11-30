<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback kepuasan layanan laboratorium dari mahasiswa & dosen.
 *
 * Pemilik memakai kolom polymorphic `user_type` + `user_id` (morph alias =
 * role: `mahasiswa`/`dosen`), sama seperti request_barangs — karena itu tidak
 * ada foreign key ke tabel akun. Data bersifat jangka panjang tanpa periode.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedbacks', function (Blueprint $table) {
            $table->id();

            $table->string('user_type');
            $table->unsignedBigInteger('user_id');

            // Kategori tidak boleh dihapus selama masih dipakai feedback.
            $table->foreignId('feedback_kategori_id')
                ->constrained('feedback_kategoris')
                ->restrictOnDelete();

            $table->unsignedTinyInteger('rating');
            $table->text('masukan');
            $table->timestamps();

            $table->index(['user_type', 'user_id'], 'feedbacks_user_idx');
            $table->index(['feedback_kategori_id', 'rating'], 'feedbacks_kategori_rating_idx');
            $table->index('created_at', 'feedbacks_created_at_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedbacks');
    }
};
