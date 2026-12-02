<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel password_otps dipakai bersama dua alur: reset password dan verifikasi
 * email saat registrasi. Kolom `purpose` memisahkan keduanya agar OTP satu
 * alur tidak membatalkan OTP alur lain.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('password_otps', function (Blueprint $table) {
            $table->string('purpose')->default('reset_password')->after('email');
            $table->index(['user_type', 'user_id', 'purpose', 'used_at'], 'password_otps_purpose_index');
        });
    }

    public function down(): void
    {
        Schema::table('password_otps', function (Blueprint $table) {
            $table->dropIndex('password_otps_purpose_index');
            $table->dropColumn('purpose');
        });
    }
};
