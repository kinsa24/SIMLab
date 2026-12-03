<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menghapus kolom pesan panduan kategori feedback. Panduan per kategori tidak
 * dipakai lagi; kategori kini hanya berisi nama layanan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('feedback_kategoris', function (Blueprint $table) {
            $table->dropColumn('pesan');
        });
    }

    public function down(): void
    {
        Schema::table('feedback_kategoris', function (Blueprint $table) {
            $table->text('pesan')->nullable();
        });
    }
};
