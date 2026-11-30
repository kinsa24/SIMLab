<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Laboran dapat membuat pengadaan (akses penuh menu admin). Karena kolom
 * `admin_id` hanya mencatat aktor admin, nilai untuk laboran menjadi null;
 * siapa laboran yang menyentuh data dicatat terpisah di jejak audit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengadaans', function (Blueprint $table) {
            $table->foreignId('admin_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('pengadaans', function (Blueprint $table) {
            $table->foreignId('admin_id')->nullable(false)->change();
        });
    }
};
