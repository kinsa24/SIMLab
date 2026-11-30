<?php

namespace App\Http\Controllers\Admin\Laporan;

use App\Http\Controllers\Controller;
use App\Models\Admin\Inventaris;
use App\Models\Admin\Laboratorium;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Laporan "Inventaris" (register aset tetap).
 *
 * Sumber data langsung dari tabel `inventaris` + `laboratoriums`, tanpa
 * opname/pengadaan dan tanpa snapshot — laporan selalu realtime.
 */
class InventarisReportController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $this->filters($request);

        $inventaris = $this->filteredQuery($filters)
            ->with('laboratorium')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/Laporan/Inventaris/index', [
            'rows' => $inventaris->getCollection()
                ->map(fn (Inventaris $row) => $this->row($row))
                ->values(),
            'meta' => [
                'current_page' => $inventaris->currentPage(),
                'last_page' => $inventaris->lastPage(),
                'total' => $inventaris->total(),
                'per_page' => $inventaris->perPage(),
            ],
            'filters' => $filters,
            'tahunOptions' => $this->tahunOptions(),
            'laboratoriumOptions' => $this->laboratoriumOptions(),
            'kondisiOptions' => Inventaris::kondisiOptions(),
            'indexUrl' => staf_route('laporan.inventaris'),
            'pdfUrl' => staf_route('laporan.inventaris.pdf'),
            'printUrl' => staf_route('laporan.inventaris.print'),
        ]);
    }

    public function exportPdf(Request $request)
    {
        $filters = $this->filters($request);

        return $this->pdf($filters)->download($this->filename());
    }

    public function print(Request $request)
    {
        $filters = $this->filters($request);

        return $this->pdf($filters)->stream($this->filename());
    }

    /**
     * Cetak semua baris hasil filter (tanpa paginasi) ke PDF landscape.
     *
     * @param  array{q: string, tahun: int|string, laboratorium: int|string}  $filters
     */
    private function pdf(array $filters)
    {
        $rows = $this->filteredQuery($filters)
            ->with('laboratorium')
            ->get()
            ->map(fn (Inventaris $row) => [
                ...$this->row($row),
                'foto_data' => $this->fotoData($row),
            ])
            ->values();

        return Pdf::loadView('pdf.laporan-inventaris', [
            'rows' => $rows,
        ])->setPaper('a4', 'landscape');
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Inventaris $row): array
    {
        return [
            'id' => $row->id,
            'kode_barang' => $row->kode_barang,
            'nup' => $row->nup,
            'nama_barang' => $row->nama_barang,
            'merk_tipe' => $row->merk_tipe,
            'tahun_perolehan' => $row->tahun_perolehan,
            'jumlah' => $row->jumlah,
            'lokasi' => $row->laboratorium?->nama_lab ?? '-',
            'kondisi' => $row->kondisi,
            'foto_url' => $row->url_foto,
            'keterangan' => $row->keterangan,
        ];
    }

    /** Foto sebagai data URI agar bisa ditempel dompdf tanpa akses file. */
    private function fotoData(Inventaris $row): ?string
    {
        if (! $row->foto || ! Storage::disk('public')->exists($row->foto)) {
            return null;
        }

        $mime = Storage::disk('public')->mimeType($row->foto) ?: 'image/jpeg';
        $isi = Storage::disk('public')->get($row->foto);

        return 'data:'.$mime.';base64,'.base64_encode($isi);
    }

    /**
     * @param  array{q: string, tahun: int|string, laboratorium: int|string}  $filters
     */
    private function filteredQuery(array $filters): Builder
    {
        return Inventaris::query()
            ->when($filters['q'] !== '', function (Builder $query) use ($filters) {
                $like = '%'.$filters['q'].'%';
                $query->where(function (Builder $sub) use ($like) {
                    $sub->where('nama_barang', 'like', $like)
                        ->orWhere('kode_barang', 'like', $like)
                        ->orWhere('nup', 'like', $like)
                        ->orWhere('merk_tipe', 'like', $like);
                });
            })
            ->when(
                $filters['tahun'] !== '',
                fn (Builder $query) => $query->where('tahun_perolehan', (int) $filters['tahun']),
            )
            ->when(
                $filters['laboratorium'] !== '',
                fn (Builder $query) => $query->where('laboratorium_id', (int) $filters['laboratorium']),
            )
            ->orderByDesc('tahun_perolehan')
            ->orderBy('nama_barang')
            ->orderBy('id');
    }

    /**
     * @return array{q: string, tahun: int|string, laboratorium: int|string}
     */
    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'tahun' => ['nullable', 'integer', 'min:1900', 'max:'.(date('Y') + 1)],
            'laboratorium' => ['nullable', 'integer', 'exists:laboratoriums,id'],
        ]);

        return [
            'q' => trim((string) ($validated['q'] ?? '')),
            'tahun' => isset($validated['tahun']) ? (int) $validated['tahun'] : '',
            'laboratorium' => isset($validated['laboratorium']) ? (int) $validated['laboratorium'] : '',
        ];
    }

    /**
     * Tahun perolehan yang tersedia di data, terbaru lebih dulu.
     *
     * @return list<int>
     */
    private function tahunOptions(): array
    {
        return Inventaris::query()
            ->select('tahun_perolehan')
            ->distinct()
            ->orderByDesc('tahun_perolehan')
            ->pluck('tahun_perolehan')
            ->map(fn ($tahun) => (int) $tahun)
            ->values()
            ->all();
    }

    /**
     * Laboratorium yang punya aset pada register inventaris, urut nama.
     *
     * @return list<array{value: int, label: string}>
     */
    private function laboratoriumOptions(): array
    {
        return Laboratorium::query()
            ->whereIn('id', Inventaris::query()->select('laboratorium_id'))
            ->orderBy('nama_lab')
            ->get(['id', 'nama_lab'])
            ->map(fn (Laboratorium $lab) => ['value' => $lab->id, 'label' => $lab->nama_lab])
            ->values()
            ->all();
    }

    private function filename(): string
    {
        return 'LAPORAN DATA ALAT & BAHAN LAB TIK.pdf';
    }
}
