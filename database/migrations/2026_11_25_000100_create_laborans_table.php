<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Akun laboran: peran staf laboratorium dengan tabel & guard sendiri
 * (seperti mahasiswa/dosen). Login memakai `username` + password.
 *
 * Laboran punya akses ke seluruh menu admin kecuali menu User.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laborans', function (Blueprint $table) {
            $table->id();
            $table->string('username')->unique();
            $table->string('nama_lengkap');
            $table->string('email')->unique();
            $table->string('foto_profil')->nullable();
            $table->string('password');
            $table->timestamp('last_login_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laborans');
    }
};
