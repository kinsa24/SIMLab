<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kategori berita disederhanakan dari tiga menjadi dua:
     * "pengumuman" dan "kegiatan" digabung ke "informasi".
     *
     * Enum diperluas lebih dulu (superset) supaya nilai lama dan baru
     * sama-sama valid saat data dipindahkan, baru setelah itu dikunci.
     */
    public function up(): void
    {
        Schema::table('beritas', function (Blueprint $table) {
            $table->enum('kategori', ['berita', 'pengumuman', 'kegiatan', 'informasi'])
                ->default('berita')
                ->change();
        });

        DB::table('beritas')
            ->whereIn('kategori', ['pengumuman', 'kegiatan'])
            ->update(['kategori' => 'informasi']);

        Schema::table('beritas', function (Blueprint $table) {
            $table->enum('kategori', ['berita', 'informasi'])
                ->default('berita')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('beritas', function (Blueprint $table) {
            $table->enum('kategori', ['berita', 'pengumuman', 'kegiatan', 'informasi'])
                ->default('berita')
                ->change();
        });

        DB::table('beritas')
            ->where('kategori', 'informasi')
            ->update(['kategori' => 'pengumuman']);

        Schema::table('beritas', function (Blueprint $table) {
            $table->enum('kategori', ['berita', 'pengumuman', 'kegiatan'])
                ->default('berita')
                ->change();
        });
    }
};
