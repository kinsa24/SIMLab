<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jenis_barangs', function (Blueprint $table) {
            $table->boolean('wajib_dikembalikan')->default(true)->after('nama_jenis');
        });
    }

    public function down(): void
    {
        Schema::table('jenis_barangs', function (Blueprint $table) {
            $table->dropColumn('wajib_dikembalikan');
        });
    }
};
