<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_landings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('hero_judul')->nullable();
            $table->text('hero_deskripsi')->nullable();
            $table->string('hero_gambar')->nullable();
            $table->text('layanan_peminjaman')->nullable();
            $table->text('layanan_pengembalian')->nullable();
            $table->text('layanan_bebas_lab')->nullable();
            $table->text('footer_deskripsi')->nullable();
            $table->text('footer_alamat')->nullable();
            $table->string('footer_kontak')->nullable();
            $table->string('footer_link_jtik')->nullable();
            $table->string('footer_link_ft')->nullable();
            $table->string('footer_link_unm')->nullable();
            $table->string('footer_instagram')->nullable();
            $table->string('footer_facebook')->nullable();
            $table->string('footer_youtube')->nullable();
            $table->timestamps();
        });

        if (Schema::hasTable('hero_landings')) {
            $hero = DB::table('hero_landings')->where('id', 1)->first();

            if ($hero) {
                DB::table('pengaturan_landings')->insert([
                    'id' => 1,
                    'hero_judul' => $hero->judul,
                    'hero_deskripsi' => $hero->deskripsi,
                    'hero_gambar' => $hero->gambar,
                    'created_at' => $hero->created_at,
                    'updated_at' => $hero->updated_at,
                ]);
            }

            Schema::drop('hero_landings');
        }
    }

    public function down(): void
    {
        Schema::create('hero_landings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('judul');
            $table->text('deskripsi');
            $table->string('gambar')->nullable();
            $table->timestamps();
        });

        $settings = DB::table('pengaturan_landings')->where('id', 1)->first();

        if ($settings) {
            DB::table('hero_landings')->insert([
                'id' => 1,
                'judul' => $settings->hero_judul ?? 'Selamat Datang di SIM Lab',
                'deskripsi' => $settings->hero_deskripsi ?? 'Sistem Informasi Manajemen Laboratorium Fakultas Teknik UNM — fasilitas peminjaman alat dan bahan praktikum secara online.',
                'gambar' => $settings->hero_gambar,
                'created_at' => $settings->created_at,
                'updated_at' => $settings->updated_at,
            ]);
        }

        Schema::drop('pengaturan_landings');
    }
};
