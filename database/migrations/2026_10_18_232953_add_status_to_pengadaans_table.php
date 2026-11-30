<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengadaans', function (Blueprint $table) {
            $table->string('status')->default('draft')->after('catatan');
        });

        // Data lama: stok sudah terlanjur diincrement saat store → dianggap selesai
        DB::table('pengadaans')->update(['status' => 'selesai']);
    }

    public function down(): void
    {
        Schema::table('pengadaans', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
