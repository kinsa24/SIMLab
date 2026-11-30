<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ResetDataOperasional extends Command
{
    protected $signature = 'simlab:reset-data
                            {--force : Lewati konfirmasi ketik HAPUS}
                            {--keep-gambar : Pertahankan file gambar barang}';

    protected $description = 'Hapus data barang, pengadaan, stok opname, permintaan barang, dan transaksi (master data + inventaris tetap)';

    /**
     * Tabel operasional, urut dari anak ke induk. Barangs dihapus terakhir
     * agar seluruh turunannya sudah kosong lebih dulu.
     *
     * @var list<string>
     */
    private const TABEL = [
        'peminjaman_details',
        'peminjamans',
        'stok_opname_items',
        'stok_opnames',
        'stok_opname_kegiatans',
        'stok_bekas',
        'barang_masuks',
        'pengadaans',
        'request_barangs',
        'barangs',
    ];

    public function handle(): int
    {
        $koneksi = (string) config('database.default');
        $database = (string) config("database.connections.{$koneksi}.database");

        $this->newLine();
        $this->info('Reset data operasional SIM Lab');
        $this->line('  Environment : '.app()->environment());
        $this->line('  Koneksi     : '.$koneksi);
        $this->line('  Database    : '.$database);
        $this->newLine();

        $this->table(
            ['Tabel', 'Baris'],
            collect(self::TABEL)
                ->map(fn (string $tabel): array => [$tabel, DB::table($tabel)->count()])
                ->all(),
        );

        if (app()->environment('production') && ! $this->option('force')) {
            $this->error('APP_ENV=production. Jalankan ulang dengan --force bila benar-benar yakin.');

            return self::FAILURE;
        }

        if (! $this->option('force')) {
            $jawaban = $this->ask('Ketik HAPUS untuk melanjutkan');

            if ($jawaban !== 'HAPUS') {
                $this->info('Dibatalkan. Tidak ada data yang dihapus.');

                return self::SUCCESS;
            }
        }

        $terhapus = [];

        try {
            DB::transaction(function () use (&$terhapus): void {
                foreach (self::TABEL as $tabel) {
                    $terhapus[$tabel] = DB::table($tabel)->delete();
                }
            });
        } catch (Throwable $e) {
            $this->error('Gagal menghapus data, transaksi dibatalkan: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->resetAutoIncrement();

        if (! $this->option('keep-gambar')) {
            Storage::disk('public')->deleteDirectory('barang');
            Storage::disk('public')->makeDirectory('barang');
            $this->line('Folder gambar barang dikosongkan.');
        }

        // Beri tahu layar admin yang sedang terbuka agar memuat ulang data.
        safeBroadcastTransactions('Barang', 'deleted');

        $this->newLine();
        $this->table(
            ['Tabel', 'Baris dihapus'],
            collect($terhapus)
                ->map(fn (int $jumlah, string $tabel): array => [$tabel, $jumlah])
                ->values()
                ->all(),
        );

        $this->info('Selesai. Master data, inventaris, akun admin/user, dan surat tetap utuh.');

        return self::SUCCESS;
    }

    /**
     * Kembalikan AUTO_INCREMENT ke 1 supaya kode barang baru mulai dari awal.
     * Hanya relevan untuk MySQL; driver lain (mis. SQLite saat tes) dilewati.
     */
    private function resetAutoIncrement(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        foreach (self::TABEL as $tabel) {
            try {
                DB::statement("ALTER TABLE `{$tabel}` AUTO_INCREMENT = 1");
            } catch (Throwable $e) {
                $this->warn("Lewati reset AUTO_INCREMENT {$tabel}: {$e->getMessage()}");
            }
        }
    }
}
