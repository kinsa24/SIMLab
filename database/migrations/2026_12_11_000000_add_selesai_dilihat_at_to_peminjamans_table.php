<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peminjamans', function (Blueprint $table) {
            // Kapan status "selesai" pertama kali tampil di dashboard peminjam.
            // Kartu selesai tetap tampil selama sesi login tersebut, lalu hilang
            // pada login berikutnya.
            $table->timestamp('selesai_dilihat_at')->nullable()->after('catatan_pembatalan');
        });
    }

    public function down(): void
    {
        Schema::table('peminjamans', function (Blueprint $table) {
            $table->dropColumn('selesai_dilihat_at');
        });
    }
};
