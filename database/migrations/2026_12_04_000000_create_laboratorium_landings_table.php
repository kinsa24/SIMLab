<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data laboratorium khusus yang tampil di landing page.
 *
 * Dipisahkan dari tabel `laboratoriums` (master data) karena master data
 * dipakai untuk relasi barang/inventaris, sedangkan tabel ini murni untuk
 * konten landing page.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laboratorium_landings', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lab');
            $table->text('deskripsi')->nullable();
            $table->string('foto')->nullable();
            $table->integer('urutan')->default(0);
            $table->timestamps();
        });

        // Salin data laboratorium yang sudah ada sekali agar section landing
        // tidak kosong setelah sumber datanya dipisah. Hanya INSERT ke tabel
        // baru; tabel master beserta relasinya tidak disentuh.
        if (! Schema::hasTable('laboratoriums')) {
            return;
        }

        $punyaFoto = Schema::hasColumn('laboratoriums', 'foto');
        $punyaDeskripsi = Schema::hasColumn('laboratoriums', 'deskripsi');
        $now = now();
        $urutan = 0;

        DB::table('laboratoriums')
            ->orderBy('nama_lab')
            ->get()
            ->each(function (object $lab) use (&$urutan, $now, $punyaFoto, $punyaDeskripsi): void {
                DB::table('laboratorium_landings')->insert([
                    'nama_lab' => $lab->nama_lab,
                    'deskripsi' => $punyaDeskripsi ? ($lab->deskripsi ?? null) : null,
                    'foto' => $punyaFoto ? ($lab->foto ?? null) : null,
                    'urutan' => $urutan++,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('laboratorium_landings');
    }
};