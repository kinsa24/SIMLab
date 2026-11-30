<?php

namespace App\Services;

use App\Models\Admin\Barang;
use App\Models\Admin\StokBekas;

class StatusStokService
{
    /**
     * Status stok seluruh barang: agregat (total, habis, menipis) + daftar barang terlemah.
     *
     * Stok yang dinilai adalah stok total = stok baru (`barangs.stok`) +
     * stok bekas (`stok_bekas.jumlah`). Bahan tidak punya baris bekas,
     * sehingga totalnya tetap sama dengan stok barunya.
     *
     * @return array{total_barang: int, habis: int, menipis: int, jumlah: int, persen: int, items: array<int, array<string, mixed>>}
     */
    public function ringkas(): array
    {
        // Stok bekas diagregasi per barang, dipakai sebagai subquery join.
        $bekasSub = fn () => StokBekas::query()
            ->select('barang_id')
            ->selectRaw('SUM(jumlah) AS total_bekas')
            ->groupBy('barang_id');

        // Stok yang dinilai adalah stok total: baru (barangs.stok) + bekas.
        $stokTotal = 'barangs.stok + COALESCE(sb.total_bekas, 0)';

        // Query 1: agregat (total, habis, menipis) dalam satu baris.
        $ringkas = Barang::query()
            ->leftJoinSub($bekasSub(), 'sb', 'sb.barang_id', '=', 'barangs.id')
            ->selectRaw(
                "COUNT(*) AS total_barang,
                 COALESCE(SUM(CASE WHEN {$stokTotal} = 0 THEN 1 ELSE 0 END), 0) AS habis,
                 COALESCE(SUM(CASE WHEN {$stokTotal} BETWEEN 1 AND ? THEN 1 ELSE 0 END), 0) AS menipis",
                [Barang::MENIPIS_MAX]
            )
            ->first();

        $total = (int) ($ringkas->total_barang ?? 0);
        $habis = (int) ($ringkas->habis ?? 0);
        $menipis = (int) ($ringkas->menipis ?? 0);
        $jumlah = $habis + $menipis;
        $persen = $total > 0 ? (int) round($jumlah / $total * 100) : 0;

        // Query 2: daftar barang bermasalah (max 5, total terendah lebih dulu).
        $items = Barang::query()
            ->with(['satuan:id,nama_satuan', 'laboratorium:id,nama_lab'])
            ->leftJoinSub($bekasSub(), 'sb', 'sb.barang_id', '=', 'barangs.id')
            ->select([
                'barangs.id',
                'barangs.nama_barang',
                'barangs.stok',
                'barangs.satuan_id',
                'barangs.laboratorium_id',
            ])
            ->selectRaw("{$stokTotal} AS stok_total")
            ->whereRaw("{$stokTotal} <= ?", [Barang::MENIPIS_MAX])
            ->orderByRaw("{$stokTotal} ASC")
            ->orderBy('barangs.nama_barang')
            ->limit(5)
            ->get()
            ->map(fn (Barang $barang) => [
                'id' => $barang->id,
                'nama_barang' => $barang->nama_barang,
                'stok' => (int) $barang->stok_total,
                'satuan' => $barang->satuan?->nama_satuan ?? '-',
                'laboratorium' => $barang->laboratorium?->nama_lab ?? '-',
            ])
            ->values();

        return [
            'total_barang' => $total,
            'habis' => $habis,
            'menipis' => $menipis,
            'jumlah' => $jumlah,
            'persen' => $persen,
            'items' => $items,
        ];
    }
}
