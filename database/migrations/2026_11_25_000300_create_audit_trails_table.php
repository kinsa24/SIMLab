<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak audit generik untuk seluruh modul admin.
 *
 * Menyimpan aktor (admin/laboran) + snapshot nama, subjek yang disentuh
 * (`subject_tipe` = nama tabel, `subject_id` = id baris), jenis aksi
 * (`ubah`/`verifikasi`), dan keterangan opsional. Dipakai untuk label
 * "Terakhir diubah oleh ..." dan "Diverifikasi oleh ..." di modal admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_trails', function (Blueprint $table) {
            $table->id();
            $table->string('actor_type');   // admin | laboran
            $table->unsignedBigInteger('actor_id');
            $table->string('actor_nama');   // snapshot agar tetap terbaca walau akun dihapus
            $table->string('actor_role');   // admin | laboran
            $table->string('subject_tipe'); // nama tabel modul (mis. barangs, peminjamans)
            $table->unsignedBigInteger('subject_id');
            $table->string('aksi');         // ubah | verifikasi
            $table->string('keterangan')->nullable();
            $table->timestamps();

            $table->index(
                ['subject_tipe', 'subject_id', 'aksi', 'created_at'],
                'audit_trails_subject_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_trails');
    }
};
