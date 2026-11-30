<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beritas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('judul');
            $table->string('slug')->unique();
            $table->enum('kategori', ['berita', 'pengumuman', 'kegiatan'])->default('berita')->index();
            $table->string('ringkasan')->nullable();
            $table->text('isi');
            $table->string('gambar_sampul')->nullable();
            $table->enum('status', ['draf', 'terbit'])->default('draf')->index();
            $table->timestamp('tanggal_terbit')->nullable();
            $table->timestamps();
            $table->index(['status', 'tanggal_terbit']);
        });

        Schema::create('struktur_organisasis', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('jabatan');
            $table->string('foto')->nullable();
            $table->integer('urutan')->default(0);
            $table->foreignId('parent_id')->nullable()->constrained('struktur_organisasis')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('panduans', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('file')->nullable();
            $table->integer('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('pengaturan_landings', function (Blueprint $table) {
            $table->id();
            $table->string('kunci')->unique();
            $table->text('nilai')->nullable();
            $table->timestamps();
        });

        Schema::table('laboratoriums', function (Blueprint $table) {
            $table->string('foto')->nullable()->after('nama_lab');
            $table->text('fungsi')->nullable()->after('foto');
            $table->text('deskripsi')->nullable()->after('fungsi');
        });
    }

    public function down(): void
    {
        Schema::table('laboratoriums', function (Blueprint $table) {
            $table->dropColumn(['foto', 'fungsi', 'deskripsi']);
        });

        Schema::dropIfExists('pengaturan_landings');
        Schema::dropIfExists('panduans');
        Schema::dropIfExists('struktur_organisasis');
        Schema::dropIfExists('beritas');
    }
};
