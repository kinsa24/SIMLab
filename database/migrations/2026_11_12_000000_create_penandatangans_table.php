<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penandatangans', function (Blueprint $table) {
            $table->id();
            $table->string('tipe')->unique();
            $table->string('nama')->nullable();
            $table->string('nip', 30)->nullable();
            $table->string('jabatan')->nullable();
            $table->string('alamat')->nullable();
            $table->timestamps();
        });

        $kepalaLab = config('surat.kepala_lab', []);
        $now = now();

        // Tiga peran tetap BAST. Pihak kedua diisi dari konfigurasi lama agar
        // dokumen yang sudah ada tidak langsung berubah saat migrasi dijalankan.
        DB::table('penandatangans')->insert([
            [
                'tipe' => 'pihak_pertama',
                'nama' => null,
                'nip' => null,
                'jabatan' => null,
                'alamat' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'tipe' => 'pihak_kedua',
                'nama' => $kepalaLab['nama'] ?? null,
                'nip' => $kepalaLab['nip'] ?? null,
                'jabatan' => $kepalaLab['jabatan'] ?? 'Kepala Laboratorium',
                'alamat' => 'Jl. Daeng Tata Raya Parangtambung, Makassar',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'tipe' => 'mengetahui',
                'nama' => null,
                'nip' => null,
                'jabatan' => null,
                'alamat' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('penandatangans');
    }
};
