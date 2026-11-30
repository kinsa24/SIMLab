<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barang_masuks', function (Blueprint $table) {
            $table->foreignId('pengadaan_id')
                ->after('id')
                ->constrained('pengadaans')
                ->cascadeOnDelete();

            $table->dropColumn('tanggal');
        });
    }

    public function down(): void
    {
        Schema::table('barang_masuks', function (Blueprint $table) {
            $table->dropForeign(['pengadaan_id']);
            $table->dropColumn('pengadaan_id');
            $table->date('tanggal')->nullable();
        });
    }
};
