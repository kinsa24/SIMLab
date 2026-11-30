<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stok_opnames', function (Blueprint $table) {
            $table->foreignId('kegiatan_id')
                ->nullable()
                ->after('id')
                ->constrained('stok_opname_kegiatans')
                ->nullOnDelete();
        });

        // Opname lama belum punya identitas pengadaan. Semua dikumpulkan ke
        // satu identitas "Tanpa sumber pengadaan" agar tetap terlihat di
        // halaman utama dan bisa dibuka detailnya.
        $jumlahOpname = DB::table('stok_opnames')->count();

        if ($jumlahOpname > 0) {
            $tanggalTerakhir = DB::table('stok_opnames')->max('tanggal_opname');

            $kegiatanId = DB::table('stok_opname_kegiatans')->insertGetId([
                'nama' => 'Tanpa sumber pengadaan',
                'sumber' => null,
                'periode' => null,
                'tanggal' => $tanggalTerakhir,
                'admin_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('stok_opnames')
                ->whereNull('kegiatan_id')
                ->update(['kegiatan_id' => $kegiatanId]);
        }
    }

    public function down(): void
    {
        Schema::table('stok_opnames', function (Blueprint $table) {
            $table->dropForeign(['kegiatan_id']);
            $table->dropColumn('kegiatan_id');
        });
    }
};
