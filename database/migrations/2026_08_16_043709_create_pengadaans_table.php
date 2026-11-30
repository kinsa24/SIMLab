<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengadaans', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->string('periode');
            $table->string('nomor_pengadaan')->unique();
            $table->text('catatan')->nullable();
            $table->string('nomor_bast')->nullable()->unique();
            $table->timestamp('bast_generated_at')->nullable();
            $table->foreignId('admin_id')->constrained('admins')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengadaans');
    }
};
