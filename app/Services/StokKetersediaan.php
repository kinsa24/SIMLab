<?php

namespace App\Services;

use App\Models\Admin\Barang;
use App\Models\Admin\PeminjamanDetail;
use App\Models\Admin\StokBekas;
use Illuminate\Support\Facades\DB;

/**
 * Hitung stok yang sudah "dipesan" oleh peminjaman yang disetujui tetapi
 * barangnya belum diserahkan.
 *
 * `barangs.stok` tetap berarti stok fisik barang baru di rak (sudah dikurangi
 * barang yang sudah diserahkan). Reservasi disimpan sebagai turunan status
 * peminjaman, bukan kolom tersendiri, agar tidak bisa melenceng dari data
 * aslinya.
 *
 * Untuk alat, unit yang dialokasikan dibagi menjadi porsi stok sistem dan
 * porsi stok bekas. Kedua porsi dihitung terpisah supaya katalog dan validasi
 * pengajuan memakai angka yang sama dengan alokasi saat approve.
 */
class StokKetersediaan
{
    /**
     * Total unit stok sistem yang dipesan per barang.
     *
     * Detail dihitung selama masih berstatus "menunggu" dan headernya sudah
     * disetujui (atau sedang dipinjam untuk penyerahan sebagian).
     *
     * Data lama belum punya pembagian (0/0); baris seperti itu dianggap
     * seluruhnya dari stok sistem agar reservasinya tidak hilang.
     *
     * @param  array<int, int|string>|null  $barangIds  null = semua barang
     * @return array<int, int>
     */
    public function dipesanMap(?array $barangIds = null): array
    {
        return $this->jumlahMap('sistem', $barangIds);
    }

    /**
     * Total unit stok bekas yang dipesan per barang.
     *
     * @param  array<int, int|string>|null  $barangIds  null = semua barang
     * @return array<int, int>
     */
    public function dipesanBekasMap(?array $barangIds = null): array
    {
        return $this->jumlahMap('bekas', $barangIds);
    }

    public function dipesan(int $barangId): int
    {
        return $this->dipesanMap([$barangId])[$barangId] ?? 0;
    }

    public function dipesanBekas(int $barangId): int
    {
        return $this->dipesanBekasMap([$barangId])[$barangId] ?? 0;
    }

    /**
     * Stok yang benar-benar bisa dijanjikan ke peminjaman baru.
     *
     * Untuk alat, angka ini adalah sisa stok sistem ditambah sisa stok bekas;
     * peminjam cukup melihat satu angka ketersediaan.
     */
    public function tersedia(Barang $barang): int
    {
        $id = (int) $barang->id;
        $sistem = max(0, (int) $barang->stok - $this->dipesan($id));

        if (! (bool) ($barang->jenis?->wajib_dikembalikan ?? false)) {
            return $sistem;
        }

        $bekas = (int) StokBekas::query()
            ->where('barang_id', $id)
            ->sum('jumlah');

        return $sistem + max(0, $bekas - $this->dipesanBekas($id));
    }

    /**
     * @param  'sistem'|'bekas'  $porsi
     * @param  array<int, int|string>|null  $barangIds
     * @return array<int, int>
     */
    private function jumlahMap(string $porsi, ?array $barangIds): array
    {
        $kolom = $porsi === 'bekas'
            ? 'peminjaman_details.jumlah_dari_stok_bekas'
            : 'CASE WHEN peminjaman_details.jumlah_dari_stok_sistem = 0'
                .' AND peminjaman_details.jumlah_dari_stok_bekas = 0'
                .' THEN peminjaman_details.jumlah'
                .' ELSE peminjaman_details.jumlah_dari_stok_sistem END';

        $query = PeminjamanDetail::query()
            ->join('peminjamans', 'peminjamans.id', '=', 'peminjaman_details.peminjaman_id')
            ->where('peminjaman_details.status', 'menunggu')
            ->whereIn('peminjamans.status', ['disetujui', 'dipinjam'])
            ->select(
                'peminjaman_details.barang_id',
                DB::raw("SUM({$kolom}) as total")
            )
            ->groupBy('peminjaman_details.barang_id');

        if ($barangIds !== null) {
            $ids = collect($barangIds)
                ->map(fn ($id) => (int) $id)
                ->filter(fn (int $id) => $id > 0)
                ->unique()
                ->values()
                ->all();

            if ($ids === []) {
                return [];
            }

            $query->whereIn('peminjaman_details.barang_id', $ids);
        }

        return $query
            ->pluck('total', 'peminjaman_details.barang_id')
            ->map(fn ($total) => (int) $total)
            ->all();
    }
}
