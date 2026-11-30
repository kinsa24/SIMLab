<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_landings', function (Blueprint $table) {
            $table->string('tentang_judul')->nullable()->after('footer_youtube');
            $table->text('tentang_deskripsi')->nullable()->after('tentang_judul');
            $table->string('tentang_gambar')->nullable()->after('tentang_deskripsi');
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_landings', function (Blueprint $table) {
            $table->dropColumn(['tentang_judul', 'tentang_deskripsi', 'tentang_gambar']);
        });
    }
};
