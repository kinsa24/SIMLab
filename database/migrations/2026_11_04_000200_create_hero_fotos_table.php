<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hero_fotos', function (Blueprint $table) {
            $table->id();
            $table->string('path');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->index('urutan');
        });

        // Pindahkan foto hero tunggal yang sudah ada menjadi foto pertama.
        if (Schema::hasTable('pengaturan_landings') && Schema::hasColumn('pengaturan_landings', 'hero_gambar')) {
            $gambar = DB::table('pengaturan_landings')->where('id', 1)->value('hero_gambar');

            if ($gambar) {
                DB::table('hero_fotos')->insert([
                    'path' => $gambar,
                    'urutan' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_fotos');
    }
};
