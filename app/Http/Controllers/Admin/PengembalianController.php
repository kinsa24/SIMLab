<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SettlesPeminjamanHeader;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PengembalianRequest;
use App\Models\Admin\Barang;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\PeminjamanDetail;
use App\Services\StokBekasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PengembalianController extends Controller
{
    use SettlesPeminjamanHeader;

    public function __construct(
        private readonly StokBekasService $stokBekasService,
    ) {}

    public function index(Request $request): Response
    {
        $pengembalians = Peminjaman::with(['user', 'details.barang.satuan', 'details.barang.jenis'])
            ->whereHas('details', fn ($q) => $q->where('status', 'menunggu_pengembalian'))
            ->when(
                $request->query('q'),
                fn ($q, $search) => $q->whereHas(
                    'user',
                    fn ($m) => $m->where(fn ($w) => $w
                        ->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('identifier', 'like', "%{$search}%"))
                )
            )
            ->withCount([
                'details as jumlah_item',
                'details as jumlah_menunggu_kembali' => fn ($q) => $q->where('status', 'menunggu_pengembalian'),
                'details as jumlah_selesai' => fn ($q) => $q->where('status', 'selesai'),
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/Pengembalian/Main/index', [
            'pengembalians' => $pengembalians->getCollection()->values(),
            'pengembalianMeta' => $this->paginatorMeta($pengembalians),
        ]);
    }
    public function kembalikan(PengembalianRequest $request, Peminjaman $peminjaman): RedirectResponse
    {
        $validated = $request->validated();

        $adaBarangKembali = false;
        $adaDiklaim = false;
        $statusLama = $peminjaman->status;
        $barangIds = [];

        DB::transaction(function () use ($validated, $peminjaman, &$adaBarangKembali, &$adaDiklaim, &$barangIds) {
            // Kunci header dulu (urutan lock seragam).
            Peminjaman::whereKey($peminjaman->id)->lockForUpdate()->first();

            // Kunci semua detail yang relevan.
            $details = $peminjaman->details()
                ->with('barang.jenis')
                ->whereIn('id', array_column($validated['items'], 'detail_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Urutkan item menurut barang_id agar urutan lock barang konsisten.
            $items = collect($validated['items'])
                ->map(function ($item) use ($details) {
                    $item['_barang_id'] = $details->get($item['detail_id'])?->barang_id ?? 0;

                    return $item;
                })
                ->sortBy('_barang_id')
                ->values();

            foreach ($items as $item) {
                $detail = $details->get($item['detail_id']);

                if (! $detail) {
                    continue;
                }

                $baik = (int) $item['jumlah_baik'];
                $rusak = (int) $item['jumlah_rusak'];
                $kondisi = $rusak > 0 ? 'rusak' : 'baik';

                // Klaim atomik: hanya baris yang masih "menunggu_pengembalian".
                $diklaim = PeminjamanDetail::whereKey($detail->id)
                    ->where('status', 'menunggu_pengembalian')
                    ->update([
                        'status' => 'selesai',
                        'tanggal_kembali' => now()->toDateString(),
                        'jumlah_kembali_baik' => $baik,
                        'jumlah_kembali_rusak' => $rusak,
                        'kondisi_kembali' => $kondisi,
                        'updated_at' => now(),
                    ]);

                if ($diklaim === 0) {
                    continue;
                }

                $adaDiklaim = true;

                if ($baik > 0) {
                    $barang = Barang::where('id', $detail->barang_id)
                        ->lockForUpdate()
                        ->first();

                    if ($barang !== null) {
                        $wajibDikembalikan = $detail->barang->jenis?->wajib_dikembalikan ?? false;

                        if ($wajibDikembalikan) {
                            // Alat yang kembali dalam kondisi baik masuk kolam
                            // stok bekas, bukan menambah stok barang baru.
                            $this->stokBekasService->tambah($barang, $baik);
                        } else {
                            // Bahan umumnya selesai saat diserahkan; cabang ini
                            // hanya menjaga perilaku lama bila ada data lama.
                            $barang->increment('stok', $baik);
                        }

                        $barangIds[] = (int) $detail->barang_id;
                        $adaBarangKembali = true;
                    }
                }
            }

            if (! $adaDiklaim) {
                return;
            }

            $peminjaman->update(['tanggal_pengembalian' => now()]);

            $this->settleHeaderIfComplete($peminjaman);
        }, 3);

        if (! $adaDiklaim) {
            return redirect()
                ->route(staf_nama('pengembalian.index'))
                ->with('error', 'Tidak ada item yang dapat dikonfirmasi pengembaliannya.');
        }

        safeBroadcastStok($barangIds);

        $peminjaman->refresh();

        if ($peminjaman->status !== $statusLama) {
            safeBroadcastStatusPeminjaman(
                (int) $peminjaman->id,
                (string) $peminjaman->user_type,
                (int) $peminjaman->user_id,
                $peminjaman->status,
            );
        }

        if ($adaBarangKembali) {
            safeBroadcastTransactions('Barang', 'updated');
        }

        catatAudit('peminjamans', $peminjaman->id, 'verifikasi', 'dikonfirmasi kembali');

        return redirect()
            ->route(staf_nama('pengembalian.index'))
            ->with(
                'success',
                $adaBarangKembali
                    ? 'Pengembalian dikonfirmasi, stok bekas diperbarui.'
                    : 'Pengembalian dikonfirmasi. Tidak ada unit baik yang masuk stok bekas.',
            );
    }
}
