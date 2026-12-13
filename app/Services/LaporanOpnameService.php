<?php

namespace App\Services;

use App\Models\Admin\Barang;
use App\Models\Admin\BarangMasuk;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Pengadaan;
use App\Models\Admin\StokOpnameItem;
use App\Models\Admin\StokOpnameKegiatan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Satu sumber logika laporan stok opname.
 *
 * Laporan dibaca per kombinasi sumber + periode:
 * - kegiatan sudah selesai & punya snapshot -> baris dibaca dari snapshot (beku);
 * - kegiatan masih berjalan / belum ada -> baris dihitung dari stok saat ini.
 *
 * Snapshot dibuat sekali saat semua laboratorium sasaran pada satu kegiatan
 * sudah difinalisasi, sehingga `Sisa` tidak lagi berubah setelah dikunci.
 */
class LaporanOpnameService
{
    /**
     * Baris laporan yang dihitung dari data saat ini.
     *
     * @return Collection<int, array{barang_id: int, nama_barang: string, spesifikasi: string|null, volume: int, satuan: string, sisa: int, keterangan: string}>
     */
    public function rows(?string $sumber, string $periode, bool $semuaSumber = false): Collection
    {
        if ($periode === '') {
            return collect();
        }

        $barangs = $this->filteredQuery($sumber, $periode, $semuaSumber)
            ->groupBy(
                'barangs.id',
                'barangs.nama_barang',
                'barangs.spesifikasi',
                'barangs.stok',
                'satuans.nama_satuan',
            )
            ->orderByRaw('MIN(barang_masuks.id) ASC')
            ->select([
                'barangs.id',
                'barangs.nama_barang',
                'barangs.spesifikasi',
                'barangs.stok',
                'satuans.nama_satuan',
            ])
            ->selectRaw('SUM(barang_masuks.jumlah) as volume')
            ->get();

        if ($barangs->isEmpty()) {
            return collect();
        }

        $sisa = $this->sisaPerBarang($barangs, $sumber, $periode, $semuaSumber);
        $keterangan = $this->keteranganPerBarang($barangs, $sumber, $periode, $semuaSumber);

        return $barangs
            ->map(fn (Barang $barang) => [
                'barang_id' => (int) $barang->id,
                'nama_barang' => $barang->nama_barang,
                'spesifikasi' => $barang->spesifikasi,
                'volume' => (int) $barang->volume,
                'satuan' => $barang->nama_satuan,
                'sisa' => (int) ($sisa[$barang->id] ?? 0),
                'keterangan' => (string) ($keterangan[$barang->id] ?? ''),
            ])
            ->values();
    }

    /**
     * Status satu grup sumber + periode untuk halaman daftar laporan.
     *
     * `sumber` null berarti grup pengadaan tanpa sumber (bukan "semua sumber").
     *
     * @return array{status: 'final'|'berjalan'|'belum_opname', finalized_at: string|null, kegiatan_id: int|null}
     */
    public function statusGrup(?string $sumber, string $periode): array
    {
        $kegiatan = $this->kegiatanTerakhir($sumber, $periode);

        if ($kegiatan === null) {
            return [
                'status' => 'belum_opname',
                'finalized_at' => null,
                'kegiatan_id' => null,
            ];
        }

        return $this->statusDariKegiatan($kegiatan);
    }

    /**
     * Baris + status untuk halaman detail dan PDF.
     *
     * Sumber kosong berarti pilihan "Semua sumber": tidak ada satu kegiatan
     * tunggal yang bisa dikunci, jadi baris selalu dihitung langsung.
     *
     * @return array{status: 'final'|'berjalan'|'belum_opname'|'gabungan', finalized_at: string|null, rows: Collection<int, array<string, mixed>>}
     */
    public function detail(string $sumber, string $periode): array
    {
        if ($periode === '') {
            return [
                'status' => 'belum_opname',
                'finalized_at' => null,
                'rows' => collect(),
            ];
        }

        if ($sumber === '') {
            $statusGabungan = $this->statusGabungan($periode);

            // Laporan gabungan baru boleh tampil setelah seluruh sumber pada
            // periode ini selesai diopname.
            if ($statusGabungan['status'] !== 'gabungan') {
                return [
                    'status' => $statusGabungan['status'],
                    'finalized_at' => null,
                    'rows' => collect(),
                ];
            }

            return [
                'status' => 'gabungan',
                'finalized_at' => null,
                'rows' => $this->rows(null, $periode, true),
            ];
        }

        $kegiatan = $this->kegiatanTerakhir($sumber, $periode);

        if ($kegiatan === null) {
            return [
                'status' => 'belum_opname',
                'finalized_at' => null,
                'rows' => collect(),
            ];
        }

        $status = $this->statusDariKegiatan($kegiatan);

        if ($status['status'] === 'final') {
            return [
                'status' => 'final',
                'finalized_at' => $status['finalized_at'],
                'rows' => collect($kegiatan->laporan_snapshot ?? [])->values(),
            ];
        }

        // Opname masih berjalan: sembunyikan data laporan sampai final.
        return [
            'status' => 'berjalan',
            'finalized_at' => null,
            'rows' => collect(),
        ];
    }

    /**
     * Status pilihan "Semua sumber". Laporan gabungan hanya tersedia bila
     * seluruh sumber pada periode tersebut sudah final.
     *
     * @return array{status: 'gabungan'|'berjalan'|'belum_opname'}
     */
    private function statusGabungan(string $periode): array
    {
        $sumbers = Pengadaan::query()
            ->where('status', Pengadaan::STATUS_SELESAI)
            ->where('periode', $periode)
            ->distinct()
            ->pluck('sumber');

        if ($sumbers->isEmpty()) {
            return ['status' => 'belum_opname'];
        }

        $adaBerjalan = false;
        $jumlahFinal = 0;

        foreach ($sumbers as $sumber) {
            $status = $this->statusGrup($sumber, $periode)['status'];

            if ($status === 'final') {
                $jumlahFinal++;
            } elseif ($status === 'berjalan') {
                $adaBerjalan = true;
            }
        }

        if ($jumlahFinal === $sumbers->count()) {
            return ['status' => 'gabungan'];
        }

        if ($adaBerjalan || $jumlahFinal > 0) {
            return ['status' => 'berjalan'];
        }

        return ['status' => 'belum_opname'];
    }

    /**
     * Bekukan laporan bila seluruh laboratorium sasaran sudah difinalisasi.
     *
     * Mengembalikan true hanya ketika snapshot baru saja dibuat. Kegiatan yang
     * sudah terkunci tidak pernah dibuka lagi, termasuk saat laboratorium baru
     * ditambahkan kemudian.
     */
    public function finalisasiJikaLengkap(StokOpnameKegiatan $kegiatan): bool
    {
        $kegiatan->refresh();

        if ($kegiatan->finalized_at !== null) {
            return false;
        }

        // Sasaran opname = laboratorium yang punya barang. Laboratorium tanpa
        // barang tidak bisa diopname sehingga tidak ikut menahan status.
        $totalLab = Laboratorium::whereHas('barangs')->count();

        if ($totalLab <= 0) {
            return false;
        }

        $jumlahLab = $kegiatan->opnames()->count();
        $jumlahSelesai = $kegiatan->opnames()->where('status', 'selesai')->count();

        if ($jumlahLab < $totalLab || $jumlahSelesai !== $jumlahLab) {
            return false;
        }

        $periode = (string) ($kegiatan->periode ?? '');
        $rows = $periode === ''
            ? collect()
            : $this->rows($kegiatan->sumber, $periode);

        $kegiatan->forceFill([
            'status' => 'selesai',
            'finalized_at' => now(),
            'laporan_snapshot' => $rows->values()->all(),
        ])->save();

        return true;
    }

    /**
     * Kegiatan terbaru untuk satu kombinasi sumber + periode.
     */
    public function kegiatanTerakhir(?string $sumber, string $periode): ?StokOpnameKegiatan
    {
        return StokOpnameKegiatan::query()
            ->where('periode', $periode)
            ->when(
                $sumber === null,
                fn (Builder $query) => $query->whereNull('sumber'),
                fn (Builder $query) => $query->where('sumber', $sumber),
            )
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @return array{status: 'final'|'berjalan', finalized_at: string|null, kegiatan_id: int}
     */
    private function statusDariKegiatan(StokOpnameKegiatan $kegiatan): array
    {
        return [
            'status' => $kegiatan->laporanTerkunci() ? 'final' : 'berjalan',
            'finalized_at' => $kegiatan->finalized_at?->toIso8601String(),
            'kegiatan_id' => $kegiatan->id,
        ];
    }

    /**
     * Barang yang punya pengadaan selesai pada sumber & periode terpilih.
     *
     * `$semuaSumber = true` mengabaikan filter sumber (pilihan "Semua sumber").
     * `$sumber = null` dengan `$semuaSumber = false` berarti pengadaan tanpa
     * sumber, bukan semua sumber.
     */
    private function filteredQuery(?string $sumber, string $periode, bool $semuaSumber): Builder
    {
        // Laporan historis tetap memuat barang yang sudah diarsipkan.
        return Barang::withTrashed()
            ->join('satuans', 'satuans.id', '=', 'barangs.satuan_id')
            ->join('barang_masuks', 'barang_masuks.barang_id', '=', 'barangs.id')
            ->join('pengadaans', 'pengadaans.id', '=', 'barang_masuks.pengadaan_id')
            ->where('pengadaans.status', Pengadaan::STATUS_SELESAI)
            ->where('pengadaans.periode', $periode)
            ->when(! $semuaSumber, function (Builder $query) use ($sumber) {
                if ($sumber === null) {
                    $query->whereNull('pengadaans.sumber');
                } else {
                    $query->where('pengadaans.sumber', $sumber);
                }
            });
    }

    /**
     * Sisa stok yang masih berasal dari pengadaan pada filter terpilih.
     *
     * Stok hanya disimpan per barang, bukan per batch pengadaan. Karena itu
     * sisa dialokasikan dengan asumsi FIFO: pemakaian dianggap menghabiskan
     * stok pengadaan terlama lebih dulu, sehingga stok yang tersisa melekat
     * pada pengadaan terbaru.
     *
     * @param  Collection<int, Barang>  $barangs
     * @return array<int, int>
     */
    private function sisaPerBarang(Collection $barangs, ?string $sumber, string $periode, bool $semuaSumber): array
    {
        if ($barangs->isEmpty()) {
            return [];
        }

        $batches = BarangMasuk::query()
            ->join('pengadaans', 'pengadaans.id', '=', 'barang_masuks.pengadaan_id')
            ->where('pengadaans.status', Pengadaan::STATUS_SELESAI)
            ->whereIn('barang_masuks.barang_id', $barangs->pluck('id'))
            // Terbaru dulu: sisa stok diambil dari pengadaan terbaru.
            ->orderByDesc('pengadaans.tanggal')
            ->orderByDesc('pengadaans.id')
            ->orderByDesc('barang_masuks.id')
            ->get([
                'barang_masuks.id',
                'barang_masuks.barang_id',
                'barang_masuks.jumlah',
                'pengadaans.sumber',
                'pengadaans.periode',
            ])
            ->groupBy('barang_id');

        $hasil = [];

        foreach ($barangs as $barang) {
            $tersisa = (int) $barang->stok;
            $total = 0;

            foreach ($batches->get($barang->id, collect()) as $batch) {
                $ambil = min($tersisa, (int) $batch->jumlah);
                $tersisa -= $ambil;

                $cocokSumber = $semuaSumber
                    || ($sumber === null ? $batch->sumber === null : $batch->sumber === $sumber);

                if ($cocokSumber && $batch->periode === $periode) {
                    $total += $ambil;
                }
            }

            $hasil[$barang->id] = $total;
        }

        return $hasil;
    }

    /**
     * Keterangan diambil dari opname final terbaru yang cocok sumber + periode.
     *
     * @param  Collection<int, Barang>  $barangs
     * @return Collection<int, string>
     */
    private function keteranganPerBarang(Collection $barangs, ?string $sumber, string $periode, bool $semuaSumber): Collection
    {
        if ($barangs->isEmpty()) {
            return collect();
        }

        return StokOpnameItem::query()
            ->join('stok_opnames', 'stok_opnames.id', '=', 'stok_opname_items.stok_opname_id')
            ->leftJoin('stok_opname_kegiatans', 'stok_opname_kegiatans.id', '=', 'stok_opnames.kegiatan_id')
            ->where('stok_opnames.status', 'selesai')
            ->whereIn('stok_opname_items.barang_id', $barangs->pluck('id')->all())
            // Opname yang punya identitas kegiatan harus cocok dengan sumber &
            // periode laporan. Data lama tanpa kegiatan tetap dipakai agar
            // catatan lama tidak hilang.
            ->where(function (Builder $query) use ($sumber, $periode, $semuaSumber) {
                $query->whereNull('stok_opname_kegiatans.id')
                    ->orWhere(function (Builder $query) use ($sumber, $periode, $semuaSumber) {
                        if (! $semuaSumber) {
                            if ($sumber === null) {
                                $query->whereNull('stok_opname_kegiatans.sumber');
                            } else {
                                $query->where('stok_opname_kegiatans.sumber', $sumber);
                            }
                        }

                        $query->where('stok_opname_kegiatans.periode', $periode);
                    });
            })
            ->orderByDesc('stok_opnames.tanggal_opname')
            ->orderByDesc('stok_opnames.id')
            ->get([
                'stok_opname_items.barang_id',
                'stok_opname_items.keterangan',
            ])
            // Opname terbaru menang bila satu barang punya beberapa opname.
            ->unique('barang_id')
            ->mapWithKeys(fn (StokOpnameItem $item) => [
                (int) $item->barang_id => trim((string) ($item->keterangan ?? '')),
            ]);
    }
}
