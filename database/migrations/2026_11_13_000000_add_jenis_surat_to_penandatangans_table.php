<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penandatangans', function (Blueprint $table) {
            $table->string('jenis_surat')->default('bast_pengadaan')->after('id')->index();
        });

        // Semua baris lama adalah penandatangan BAST Pengadaan.
        DB::table('penandatangans')->update(['jenis_surat' => 'bast_pengadaan']);

        Schema::table('penandatangans', function (Blueprint $table) {
            $table->dropUnique(['tipe']);
            $table->unique(['jenis_surat', 'tipe']);
        });

        $kepalaLab = config('surat.kepala_lab', []);
        $now = now();

        // Slot baru: Kepala Laboratorium untuk Surat Bebas Lab. Nilai awal
        // disalin dari config lama agar surat yang terbit berikutnya sama.
        DB::table('penandatangans')->updateOrInsert(
            [
                'jenis_surat' => 'surat_bebas_laboratorium',
                'tipe' => 'kepala_laboratorium',
            ],
            [
                'nama' => $kepalaLab['nama'] ?? null,
                'nip' => $kepalaLab['nip'] ?? null,
                'jabatan' => $kepalaLab['jabatan'] ?? null,
                'alamat' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        );
    }

    public function down(): void
    {
        DB::table('penandatangans')
            ->where('jenis_surat', 'surat_bebas_laboratorium')
            ->delete();

        Schema::table('penandatangans', function (Blueprint $table) {
            $table->dropUnique(['jenis_surat', 'tipe']);
            $table->dropIndex(['jenis_surat']);
        });

        Schema::table('penandatangans', function (Blueprint $table) {
            $table->unique('tipe');
        });

        Schema::table('penandatangans', function (Blueprint $table) {
            $table->dropColumn('jenis_surat');
        });
    }
};
