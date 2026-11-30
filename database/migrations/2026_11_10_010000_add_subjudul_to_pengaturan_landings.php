<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pengaturan_landings', 'footer_subjudul')) {
            Schema::table('pengaturan_landings', function (Blueprint $table) {
                $table->string('footer_subjudul')->nullable()->after('footer_deskripsi');
            });
        }

        // Nilai lama footer_deskripsi memuat judul dan deskripsi sekaligus,
        // dipisahkan baris kosong. Pisahkan agar tampil dengan jarak.
        $pengaturan = DB::table('pengaturan_landings')->where('id', 1)->first();

        $perluDipisah = $pengaturan
            && $pengaturan->footer_subjudul === null
            && $pengaturan->footer_deskripsi !== null
            && trim($pengaturan->footer_deskripsi) !== '';

        if ($perluDipisah) {
            $bagian = preg_split('/\R\s*\R/', trim($pengaturan->footer_deskripsi), 2);

            $subjudul = trim($bagian[0] ?? '');
            $deskripsi = trim($bagian[1] ?? '');

            DB::table('pengaturan_landings')->where('id', 1)->update([
                'footer_subjudul' => $subjudul !== '' ? $subjudul : null,
                'footer_deskripsi' => $deskripsi !== '' ? $deskripsi : null,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('pengaturan_landings', function (Blueprint $table) {
            $table->dropColumn('footer_subjudul');
        });
    }
};
