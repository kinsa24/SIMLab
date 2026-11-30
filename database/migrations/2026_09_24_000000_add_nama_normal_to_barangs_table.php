<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            $table->string('nama_normal')->nullable()->after('nama_barang')->index();
        });

        // Isi nama_normal untuk data yang sudah ada.
        // Aturan HARUS sama dengan Barang::normalisasiNama().
        $normal = fn (string $nama): string => trim(
            preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($nama)) ?? ''
        );

        DB::table('barangs')
            ->select('id', 'nama_barang')
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($normal) {
                foreach ($rows as $row) {
                    DB::table('barangs')
                        ->where('id', $row->id)
                        ->update(['nama_normal' => $normal((string) $row->nama_barang)]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            $table->dropIndex(['nama_normal']);
            $table->dropColumn('nama_normal');
        });
    }
};
