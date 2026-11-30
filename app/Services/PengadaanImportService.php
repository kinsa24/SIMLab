<?php

namespace App\Services;

use App\Models\Admin\BarangMasuk;
use App\Models\Admin\Pengadaan;
use Illuminate\Support\Facades\DB;

class PengadaanImportService
{
    /**
     * Gabungkan baris dengan barang yang sama agar stok tidak dihitung dobel.
     *
     * @param  array<int, array{barang_id: int, jumlah: int, keterangan?: string|null}>  $items
     * @return array<int, array{barang_id: int, jumlah: int, keterangan: string|null}>
     */
    public function gabung(array $items): array
    {
        return collect($items)
            ->groupBy('barang_id')
            ->map(fn ($group) => [
                'barang_id' => (int) $group->first()['barang_id'],
                'jumlah' => (int) $group->sum('jumlah'),
                'keterangan' => $group->pluck('keterangan')->first(fn ($value) => $value !== null && $value !== ''),
            ])
            ->values()
            ->all();
    }

    /**
     * Simpan item ke draft pengadaan (increment bila barang sudah ada).
     * Stok TIDAK diubah di sini — diterapkan saat finalisasi (selesai).
     * Mengembalikan jumlah baris tersimpan.
     *
     * @param  array<int, array{barang_id: int, jumlah: int, keterangan?: string|null}>  $items
     */
    public function simpan(Pengadaan $pengadaan, array $items): int
    {
        return DB::transaction(function () use ($pengadaan, $items) {
            $existingMap = $pengadaan->barangMasuks()
                ->whereIn('barang_id', array_column($items, 'barang_id'))
                ->get()
                ->keyBy('barang_id');

            foreach ($items as $item) {
                $existing = $existingMap->get($item['barang_id']);

                if ($existing) {
                    $existing->increment('jumlah', $item['jumlah']);

                    if (! empty($item['keterangan'])) {
                        $existing->update(['keterangan' => $item['keterangan']]);
                    }
                } else {
                    BarangMasuk::create([
                        'pengadaan_id' => $pengadaan->id,
                        'barang_id' => $item['barang_id'],
                        'jumlah' => $item['jumlah'],
                        'keterangan' => $item['keterangan'] ?? null,
                    ]);
                }
            }

            return count($items);
        });
    }
}
