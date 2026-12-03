<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penyesuaian tabel feedbacks untuk model kuesioner per pertanyaan:
 * - `rating` global dihapus (kepuasan kini dihitung dari feedback_jawabans);
 * - `masukan` menjadi opsional (komentar umum, bukan kewajiban).
 *
 * Urutan operasi dijaga agar kompatibel dengan MySQL (indeks yang menopang
 * foreign key) maupun SQLite.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Tambah indeks pengganti lebih dulu agar foreign key tetap punya
        // indeks penopang sebelum indeks komposit lama dibuang.
        Schema::table('feedbacks', function (Blueprint $table) {
            $table->index('feedback_kategori_id', 'feedbacks_kategori_idx');
        });

        Schema::table('feedbacks', function (Blueprint $table) {
            $table->dropIndex('feedbacks_kategori_rating_idx');
        });

        Schema::table('feedbacks', function (Blueprint $table) {
            $table->dropColumn('rating');
        });

        Schema::table('feedbacks', function (Blueprint $table) {
            $table->text('masukan')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('feedbacks', function (Blueprint $table) {
            $table->unsignedTinyInteger('rating')->nullable();
        });

        Schema::table('feedbacks', function (Blueprint $table) {
            $table->dropIndex('feedbacks_kategori_idx');
            $table->index(['feedback_kategori_id', 'rating'], 'feedbacks_kategori_rating_idx');
        });
    }
};
