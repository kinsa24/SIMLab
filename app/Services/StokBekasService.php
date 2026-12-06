<?php

namespace App\Services;

use App\Exceptions\StokTidakMencukupiException;
use App\Models\Admin\Barang;
use App\Models\Admin\StokBekas;
use Illuminate\Support\Facades\DB;

/**
 * Saldo stok bekas alat.
 *
 * Stok baru tetap disimpan di `barangs.stok` (hasil pengadaan). Tabel
 * `stok_bekas` hanya menampung unit alat yang pernah dipinjam lalu kembali
 * dalam kondisi baik. Karena barang adalah "jenis barang + jumlah", saldo
 * bekas disimpan per barang dan laboratorium, bukan per unit fisik.
 */
class StokBekasService
{
    /**
     * Apakah barang termasuk alat (wajib dikembalikan).
     *
     * Aturan ini sama dengan filter jenis yang dipakai dashboard dan alur
     * peminjaman, sehingga definisi alat hanya ada di satu tempat.
     */
    public function isAlat(Barang $barang): bool
    {
        return (bool) ($barang->jenis?->wajib_dikembalikan ?? false);
    }

    /**
     * Total unit bekas per barang.
     *
     * @param  array<int, int|string>  $barangIds
     * @return array<int, int> barang_id => jumlah
     */
    public function mapJumlah(array $barangIds): array
    {
        $ids = $this->normalisasiIds($barangIds);

        if ($ids === []) {
            return [];
        }

        return StokBekas::query()
            ->whereIn('barang_id', $ids)
            ->select('barang_id', DB::raw('SUM(jumlah) as total'))
            ->groupBy('barang_id')
            ->pluck('total', 'barang_id')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    public function jumlah(Barang $barang): int
    {
        return (int) StokBekas::query()
            ->where('barang_id', $barang->id)
            ->sum('jumlah');
    }

    /** Total unit bekas barang aktif (dipakai kartu ringkasan). */
    public function total(): int
    {
        return (int) StokBekas::query()
            ->whereIn('barang_id', Barang::query()->select('id'))
            ->sum('jumlah');
    }

    /**
     * Saldo bekas per barang dengan baris dikunci untuk update.
     *
     * Dipakai finalisasi opname agar snapshot yang dibandingkan tidak berubah
     * di tengah transaksi.
     *
     * @param  array<int, int|string>  $barangIds
     * @return array<int, int>
     */
    public function mapJumlahTerkunci(array $barangIds): array
    {
        $ids = $this->normalisasiIds($barangIds);

        if ($ids === []) {
            return [];
        }

        return StokBekas::query()
            ->whereIn('barang_id', $ids)
            ->orderBy('barang_id')
            ->lockForUpdate()
            ->get()
            ->groupBy('barang_id')
            ->map(fn ($rows) => (int) $rows->sum('jumlah'))
            ->all();
    }

    /**
     * Tambah unit alat yang kembali dalam kondisi baik.
     */
    public function tambah(Barang $barang, int $jumlah): void
    {
        if ($jumlah <= 0) {
            return;
        }

        // Saldo awal per (barang, laboratorium); unique index mencegah baris
        // ganda bila dua pengembalian bersamaan untuk barang yang sama.
        StokBekas::query()->firstOrCreate(
            [
                'barang_id' => $barang->id,
                'laboratorium_id' => $barang->laboratorium_id,
            ],
            ['jumlah' => 0],
        );

        StokBekas::query()
            ->where('barang_id', $barang->id)
            ->where('laboratorium_id', $barang->laboratorium_id)
            ->increment('jumlah', $jumlah);
    }

    /**
     * Kurangi saldo bekas saat barang diserahkan.
     *
     * Dipanggil di dalam transaksi pemanggil. Semua baris dikunci lebih dulu
     * dan totalnya dicek sebelum ada pengurangan, sehingga transaksi tidak
     * pernah menyisakan saldo minus.
     */
    public function kurangi(Barang $barang, int $jumlah): void
    {
        if ($jumlah <= 0) {
            return;
        }

        $rows = StokBekas::query()
            ->where('barang_id', $barang->id)
            ->orderBy('laboratorium_id')
            ->lockForUpdate()
            ->get();

        $tersedia = (int) $rows->sum('jumlah');

        if ($tersedia < $jumlah) {
            throw new StokTidakMencukupiException(
                "Stok bekas {$barang->nama_barang} tidak mencukupi (tersedia {$tersedia}, dibutuhkan {$jumlah})."
            );
        }

        $sisa = $jumlah;

        foreach ($rows as $stok) {
            if ($sisa <= 0) {
                break;
            }

            $ambil = min($sisa, (int) $stok->jumlah);

            if ($ambil > 0) {
                $stok->decrement('jumlah', $ambil);
                $sisa -= $ambil;
            }
        }
    }

    /**
     * Setel saldo bekas persis seperti hasil hitung fisik opname.
     */
    public function sesuaikan(Barang $barang, int $jumlah): void
    {
        StokBekas::query()->updateOrCreate(
            [
                'barang_id' => $barang->id,
                'laboratorium_id' => $barang->laboratorium_id,
            ],
            ['jumlah' => max(0, $jumlah)],
        );
    }

    /**
     * @param  array<int, int|string>  $barangIds
     * @return array<int, int>
     */
    private function normalisasiIds(array $barangIds): array
    {
        return collect($barangIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }
}
