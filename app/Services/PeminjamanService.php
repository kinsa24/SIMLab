<?php

namespace App\Services;

use App\Models\Admin\Barang;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\PeminjamanDetail;
use App\Models\Pengguna;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeminjamanService
{
    public function __construct(
        private readonly StokKetersediaan $stokKetersediaan,
        private readonly StokBekasService $stokBekasService,
    ) {}

    /**
     * Aturan rentang tanggal: kembali tidak boleh sebelum pinjam, dan tidak
     * melebihi batas maksimal sesuai tujuan (praktikum 1 hari, penelitian 3
     * bulan, workshop tanpa batas).
     *
     * @param  array<string, mixed>  $validated
     */
    public function cekBatasTanggal(array $validated): void
    {
        $pinjam = Carbon::parse($validated['tanggal_pinjam']);
        $kembali = Carbon::parse($validated['tanggal_rencana_kembali']);

        if ($kembali->lt($pinjam)) {
            throw ValidationException::withMessages([
                'tanggal_rencana_kembali' => 'Tanggal kembali tidak boleh sebelum tanggal pinjam.',
            ]);
        }

        [$maxKembali, $label] = match ($validated['tujuan']) {
            'praktikum' => [$pinjam->copy(), 'Praktikum maksimal 1 hari'],
            // Workshop tidak dibatasi durasinya.
            'workshop' => [null, null],
            default => [$pinjam->copy()->addMonths(3), 'Penelitian maksimal 3 bulan'],
        };

        if ($maxKembali !== null && $kembali->gt($maxKembali)) {
            throw ValidationException::withMessages([
                'tanggal_rencana_kembali' => "Melebihi batas maksimal peminjaman - {$label} dari tanggal pinjam.",
            ]);
        }
    }

    /**
     * Simpan pengajuan beserta itemnya dalam satu transaksi.
     * Stok dicek dengan lockForUpdate agar tidak TOCTOU.
     *
     * @param  array<string, mixed>  $validated
     */
    public function ajukan(array $validated, Pengguna $user, ?UploadedFile $filePendukung = null): void
    {
        DB::transaction(function () use ($validated, $user, $filePendukung) {
            // Gabungkan item dengan barang yang sama, lalu urutkan menurut
            // barang_id agar urutan lockForUpdate konsisten antar pengajuan
            // paralel (deadlock tidak mungkin terjadi).
            $items = collect($validated['items'])
                ->groupBy('barang_id')
                ->map(fn ($rows, $barangId) => [
                    'barang_id' => (int) $barangId,
                    'jumlah' => (int) $rows->sum('jumlah'),
                ])
                ->sortBy('barang_id')
                ->values();

            $barangMap = Barang::query()
                ->with('jenis')
                ->whereIn('id', $items->pluck('barang_id')->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Stok tersedia = stok fisik - unit yang sudah dipesan peminjaman
            // yang disetujui tetapi belum diserahkan. Untuk alat, stok bekas
            // ikut dihitung karena peminjam melihat satu angka ketersediaan.
            $dipesanSistem = $this->stokKetersediaan->dipesanMap($items->pluck('barang_id')->all());
            $dipesanBekas = $this->stokKetersediaan->dipesanBekasMap($items->pluck('barang_id')->all());
            $stokBekas = $this->stokBekasService->mapJumlah($items->pluck('barang_id')->all());

            foreach ($items as $item) {
                $barang = $barangMap->get($item['barang_id']);
                $barangId = (int) $item['barang_id'];

                $tersedia = $barang === null
                    ? 0
                    : max(0, (int) $barang->stok - (int) ($dipesanSistem[$barangId] ?? 0));

                if ($barang !== null && $this->stokBekasService->isAlat($barang)) {
                    $tersedia += max(
                        0,
                        (int) ($stokBekas[$barangId] ?? 0) - (int) ($dipesanBekas[$barangId] ?? 0),
                    );
                }

                if ($barang === null || $item['jumlah'] > $tersedia) {
                    throw ValidationException::withMessages([
                        'items' => $barang === null
                            ? 'Barang tidak ditemukan.'
                            : "Stok {$barang->nama_barang} tidak mencukupi (tersedia {$tersedia}).",
                    ]);
                }
            }

            // File pendukung hanya disimpan untuk kegiatan yang membutuhkannya
            // (penelitian & workshop) dan selalu di disk privat.
            $pathPendukung = $filePendukung !== null && in_array($validated['tujuan'], ['penelitian', 'workshop'], true)
                ? $filePendukung->store('peminjaman-pendukung', 'local')
                : null;

            $peminjaman = Peminjaman::create([
                'user_type' => $user->getMorphClass(),
                'user_id' => $user->id,
                'tujuan' => $validated['tujuan'],
                'tanggal_pinjam' => $validated['tanggal_pinjam'],
                'tanggal_rencana_kembali' => $validated['tanggal_rencana_kembali'],
                'catatan' => $validated['catatan'] ?? null,
                'file_pendukung' => $pathPendukung,
                'status' => 'menunggu',
            ]);

            foreach ($items as $item) {
                PeminjamanDetail::create([
                    'peminjaman_id' => $peminjaman->id,
                    'barang_id' => $item['barang_id'],
                    'jumlah' => $item['jumlah'],
                    'status' => 'menunggu',
                ]);
            }
        }, 3);
    }
}
