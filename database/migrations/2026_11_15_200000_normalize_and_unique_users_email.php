<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Email user dipakai untuk verifikasi OTP lupa password, jadi harus
 * konsisten (lowercase) dan unik. Kolom tetap nullable agar akun lama
 * tanpa email tidak rusak (MySQL/SQLite mengizinkan banyak NULL).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->whereNotNull('email')
            ->update(['email' => DB::raw('LOWER(TRIM(email))')]);

        DB::table('users')->where('email', '')->update(['email' => null]);

        $duplikat = DB::table('users')
            ->select('email')
            ->whereNotNull('email')
            ->groupBy('email')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('email');

        if ($duplikat->isNotEmpty()) {
            throw new RuntimeException(
                'Email user duplikat, rapikan dulu sebelum unique index: '.$duplikat->implode(', ')
            );
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unique('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']);
        });
    }
};
