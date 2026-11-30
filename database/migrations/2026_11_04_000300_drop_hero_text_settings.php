<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_landings', function (Blueprint $table) {
            $table->dropColumn(['hero_judul', 'hero_deskripsi', 'hero_gambar']);
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_landings', function (Blueprint $table) {
            $table->string('hero_judul')->nullable();
            $table->text('hero_deskripsi')->nullable();
            $table->string('hero_gambar')->nullable();
        });
    }
};
