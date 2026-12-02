<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda email terverifikasi untuk akun mahasiswa. Registrasi mandiri
 * membuat akun dengan `email_verified_at` NULL; login diblokir sampai email
 * dibuktikan lewat kode OTP. Akun yang sudah ada sebelum fitur ini dianggap
 * terverifikasi agar tidak terkunci.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswas', function (Blueprint $table) {
            // Default terverifikasi: akun yang dibuat di luar registrasi mandiri
            // (admin, perintah artisan, factory) langsung bisa login. Registrasi
            // mandiri secara eksplisit mengisi NULL.
            $table->timestamp('email_verified_at')->nullable()->useCurrent()->after('email');
        });

        // Akun lama dianggap sudah terverifikasi.
        DB::table('mahasiswas')->update(['email_verified_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('mahasiswas', function (Blueprint $table) {
            $table->dropColumn('email_verified_at');
        });
    }
};
