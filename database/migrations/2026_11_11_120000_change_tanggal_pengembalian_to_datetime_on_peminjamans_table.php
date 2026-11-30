<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peminjamans', function (Blueprint $table) {
            // date -> dateTime: simpan momen pengembalian sampai jam:menit.
            $table->dateTime('tanggal_pengembalian')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('peminjamans', function (Blueprint $table) {
            $table->date('tanggal_pengembalian')->nullable()->change();
        });
    }
};
