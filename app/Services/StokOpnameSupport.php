<?php

namespace App\Services;

use App\Models\Admin\PeminjamanDetail;
use Illuminate\Support\Facades\DB;

class StokOpnameSupport
{
    /**
     * Unit yang sedang dipinjam per barang, hanya porsi stok sistem.
     *
     * Data lama tanpa pembagian (0/0) dihitung penuh sebagai stok sistem,
     * sama seperti perilaku sebelum stok bekas ada.
     */
    public function terpinjamMap(): array
    {
        $kolom = 'CASE WHEN jumlah_dari_stok_sistem = 0 AND jumlah_dari_stok_bekas = 0'
            .' THEN jumlah ELSE jumlah_dari_stok_sistem END';

        return PeminjamanDetail::query()
            ->whereIn('status', ['dipinjam', 'menunggu_pengembalian'])
            ->select('barang_id', DB::raw("SUM({$kolom}) as total"))
            ->groupBy('barang_id')
            ->pluck('total', 'barang_id')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    /**
     * Unit yang sedang dipinjam per barang, hanya porsi stok bekas.
     */
    public function terpinjamBekasMap(): array
    {
        return PeminjamanDetail::query()
            ->whereIn('status', ['dipinjam', 'menunggu_pengembalian'])
            ->select('barang_id', DB::raw('SUM(jumlah_dari_stok_bekas) as total'))
            ->groupBy('barang_id')
            ->pluck('total', 'barang_id')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    public function perbaruiStokMassal(array $stokPerBarang): void
    {
        if ($stokPerBarang === []) {
            return;
        }

        $cases = [];
        foreach ($stokPerBarang as $barangId => $stok) {
            $cases[] = 'WHEN '.(int) $barangId.' THEN '.(int) $stok;
        }

        DB::table('barangs')
            ->whereIn('id', array_keys($stokPerBarang))
            ->update(['stok' => DB::raw('CASE id '.implode(' ', $cases).' ELSE stok END')]);

        // afterCommit: stok opname baru terkirim setelah transaksi commit.
        safeBroadcastStok(array_keys($stokPerBarang));
    }
}
