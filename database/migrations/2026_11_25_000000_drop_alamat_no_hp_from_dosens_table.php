<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Membersihkan kolom milik mahasiswa yang ikut tersalin ke tabel `dosens`
 * saat pemisahan `users`. `no_hp` dan `alamat` hanya dipakai alur mahasiswa
 * (surat bebas lab & pengajuan peminjaman); akun dosen tidak pernah mengisi
 * atau membaca kedua kolom ini.
 */
return new class extends Migration
{
    /** @var array<int, string> */
    private const KOLOM = ['no_hp', 'alamat'];

    public function up(): void
    {
        $ada = array_values(array_filter(
            self::KOLOM,
            fn (string $kolom) => Schema::hasColumn('dosens', $kolom),
        ));

        if ($ada === []) {
            return;
        }

        Schema::table('dosens', function (Blueprint $table) use ($ada) {
            $table->dropColumn($ada);
        });
    }

    public function down(): void
    {
        Schema::table('dosens', function (Blueprint $table) {
            if (! Schema::hasColumn('dosens', 'no_hp')) {
                $table->string('no_hp')->nullable()->after('email');
            }

            if (! Schema::hasColumn('dosens', 'alamat')) {
                $table->text('alamat')->nullable()->after('no_hp');
            }
        });
    }
};
