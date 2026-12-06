<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Barang diarsipkan, bukan dihapus permanen, agar riwayat peminjaman,
 * pengadaan, dan stok opname tetap utuh.
 *
 * Unique (jenis_id, nama_normal) dilepas karena baris yang sudah diarsipkan
 * masih menempati nama tersebut. Keunikan antar barang aktif tetap dijaga
 * oleh validasi aplikasi (BarangRequest & BarangImportService), sementara
 * global scope SoftDeletes otomatis mengabaikan baris yang terhapus.
 *
 * Di MySQL, foreign key `jenis_id` bisa menumpang pada unique komposit itu.
 * Karena itu index biasa untuk `jenis_id` dipastikan ada lebih dulu agar
 * unique komposit boleh dilepas.
 *
 * Pengecekan kolom/index membuat migrasi aman bila database sudah pernah
 * ditambahi kolom `deleted_at` secara manual.
 */
return new class extends Migration
{
    private const UNIQUE_INDEX = 'barangs_jenis_nama_normal_unique';

    private const JENIS_INDEX = 'barangs_jenis_id_index';

    public function up(): void
    {
        if (! Schema::hasColumn('barangs', 'deleted_at')) {
            Schema::table('barangs', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        // FK jenis_id butuh index. Bila belum ada index tunggal, buat dulu
        // supaya unique komposit (jenis_id, nama_normal) bisa dihapus.
        if (! $this->punyaIndexTunggal('jenis_id')) {
            Schema::table('barangs', function (Blueprint $table) {
                $table->index('jenis_id', self::JENIS_INDEX);
            });
        }

        if ($this->punyaIndexUnikNama()) {
            Schema::table('barangs', function (Blueprint $table) {
                $table->dropUnique(self::UNIQUE_INDEX);
            });
        }
    }

    public function down(): void
    {
        if (! $this->punyaIndexUnikNama()) {
            Schema::table('barangs', function (Blueprint $table) {
                $table->unique(['jenis_id', 'nama_normal'], self::UNIQUE_INDEX);
            });
        }

        if (Schema::hasColumn('barangs', 'deleted_at')) {
            Schema::table('barangs', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }

    private function punyaIndexUnikNama(): bool
    {
        return collect(Schema::getIndexes('barangs'))
            ->pluck('name')
            ->contains(self::UNIQUE_INDEX);
    }

    private function punyaIndexTunggal(string $kolom): bool
    {
        return collect(Schema::getIndexes('barangs'))
            ->contains(fn (array $index) => array_values($index['columns']) === [$kolom]);
    }
};
