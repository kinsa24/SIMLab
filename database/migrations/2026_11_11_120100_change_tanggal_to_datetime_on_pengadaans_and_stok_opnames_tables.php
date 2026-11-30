<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengadaans', function (Blueprint $table) {
            $table->dateTime('tanggal')->change();
        });

        Schema::table('stok_opnames', function (Blueprint $table) {
            $table->dateTime('tanggal_opname')->change();
        });
    }

    public function down(): void
    {
        Schema::table('pengadaans', function (Blueprint $table) {
            $table->date('tanggal')->change();
        });

        Schema::table('stok_opnames', function (Blueprint $table) {
            $table->date('tanggal_opname')->change();
        });
    }
};
