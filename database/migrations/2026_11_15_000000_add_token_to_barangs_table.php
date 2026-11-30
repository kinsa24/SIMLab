<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Token publik per barang.
 *
 * Dipakai sebagai isi QR pada label fisik barang. Nilainya acak dan unik,
 * tidak diturunkan dari id, kode barang, maupun nama barang, sehingga tidak
 * bisa ditebak dari data yang tampil di aplikasi.
 */
return new class extends Migration
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const PANJANG = 16;

    public function up(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            $table->string('token', 20)->nullable()->after('kode_barang');
        });

        // Isi token untuk barang yang sudah ada. Unik dicek ke database
        // sekaligus ke daftar token yang baru dibuat pada migrasi ini.
        $terpakai = [];

        DB::table('barangs')->select('id')->orderBy('id')->chunkById(200, function ($rows) use (&$terpakai) {
            foreach ($rows as $row) {
                do {
                    $token = $this->tokenBaru();
                } while (isset($terpakai[$token]) || DB::table('barangs')->where('token', $token)->exists());

                $terpakai[$token] = true;

                DB::table('barangs')->where('id', $row->id)->update(['token' => $token]);
            }
        });

        Schema::table('barangs', function (Blueprint $table) {
            $table->string('token', 20)->nullable(false)->change();
            $table->unique('token');
        });
    }

    public function down(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            $table->dropUnique(['token']);
            $table->dropColumn('token');
        });
    }

    private function tokenBaru(): string
    {
        $acak = '';

        for ($i = 0; $i < self::PANJANG; $i++) {
            $acak .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $acak;
    }
};
