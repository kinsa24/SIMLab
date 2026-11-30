<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengadaans', function (Blueprint $table) {
            // "catatan" diganti menjadi "sumber" (sumber dana), diisi manual
            // karena sumber dana bisa berbeda dari asal pengadaan.
            $table->renameColumn('catatan', 'sumber');
        });
    }

    public function down(): void
    {
        Schema::table('pengadaans', function (Blueprint $table) {
            $table->renameColumn('sumber', 'catatan');
        });
    }
};
