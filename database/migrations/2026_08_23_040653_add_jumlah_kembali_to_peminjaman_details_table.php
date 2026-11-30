<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('peminjaman_details', function (Blueprint $table) {
            $table->unsignedInteger('jumlah_kembali_baik')->default(0);
            $table->unsignedInteger('jumlah_kembali_rusak')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('peminjaman_details', function (Blueprint $table) {
            $table->dropColumn(['jumlah_kembali_baik', 'jumlah_kembali_rusak']);
        });
    }
};
