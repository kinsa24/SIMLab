<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('request_barangs', function (Blueprint $table) {
            $table->id();

            // Pengaju: satu tabel `users` dipakai mahasiswa & dosen (dibedakan role).
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('jenis_id')->constrained('jenis_barangs');

            $table->string('nama_barang', 150);
            // Hasil Barang::normalisasiNama(), dipakai untuk cek duplikat & barang serupa.
            $table->string('nama_normal');
            // text nullable agar samakan dengan barangs.spesifikasi (mudah disalin ke master).
            $table->text('spesifikasi')->nullable();
            $table->unsignedInteger('jumlah')->default(1);
            $table->string('kebutuhan');
            $table->string('mata_kuliah', 100)->nullable();
            $table->text('keterangan')->nullable();
            $table->string('foto')->nullable();
            $table->string('status')->default('menunggu');
            $table->text('catatan_admin')->nullable();
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('diputuskan_pada')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status'], 'request_barangs_user_status_idx');
            $table->index('nama_normal', 'request_barangs_nama_normal_idx');
            $table->index('status', 'request_barangs_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_barangs');
    }
};
