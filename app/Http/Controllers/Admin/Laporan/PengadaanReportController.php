<?php

namespace App\Http\Controllers\Admin\Laporan;

use App\Http\Controllers\Controller;
use App\Models\Admin\Pengadaan;
use App\Services\PengadaanBastPdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PengadaanReportController extends Controller
{
    public function __construct(private readonly PengadaanBastPdf $pengadaanBastPdf) {}

    public function index(Request $request): Response
    {
        $filters = $this->filters($request);
        $pengadaans = $this->filteredQuery($filters)
            ->withCount('barangMasuks as jumlah_item')
            ->withSum('barangMasuks as jumlah_kuantitas', 'jumlah')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $rows = $pengadaans->getCollection()
            ->map(fn (Pengadaan $pengadaan) => [
                'id' => $pengadaan->id,
                'tanggal' => $pengadaan->tanggal->toIso8601String(),
                'sumber' => (string) ($pengadaan->sumber ?? ''),
                'periode' => $pengadaan->periode,
                'jumlah_item' => $pengadaan->jumlah_item,
                'jumlah_kuantitas' => $pengadaan->jumlah_kuantitas,
                'detail_url' => staf_route('pengadaan.show', [
                    $pengadaan->tanggal->toDateString(),
                    $pengadaan,
                ]),
                'pdf_url' => staf_route('laporan.pengadaan.pdf', ['pengadaan' => $pengadaan, ...$filters]),
                'print_url' => staf_route('laporan.pengadaan.print', ['pengadaan' => $pengadaan, ...$filters]),
            ])
            ->values();

        return Inertia::render('Admin/Laporan/Pengadaan/index', [
            'rows' => $rows,
            'meta' => [
                'current_page' => $pengadaans->currentPage(),
                'last_page' => $pengadaans->lastPage(),
                'total' => $pengadaans->total(),
                'per_page' => $pengadaans->perPage(),
            ],
            'filters' => $filters,
            'periods' => Pengadaan::query()
                ->where('status', Pengadaan::STATUS_SELESAI)
                ->distinct()
                ->orderBy('periode')
                ->pluck('periode'),
            'indexUrl' => staf_route('laporan.pengadaan'),
        ]);
    }

    public function exportPdf(Pengadaan $pengadaan)
    {
        $this->ensureCompleted($pengadaan);

        return $this->pengadaanBastPdf->make($pengadaan)
            ->download($this->pengadaanBastPdf->filename($pengadaan));
    }

    public function print(Pengadaan $pengadaan)
    {
        $this->ensureCompleted($pengadaan);

        return $this->pengadaanBastPdf->make($pengadaan)
            ->stream($this->pengadaanBastPdf->filename($pengadaan));
    }

    /**
     * @param  array{q: string, tanggal: string, periode: string}  $filters
     */
    private function filteredQuery(array $filters): Builder
    {
        return Pengadaan::query()
            ->where('status', Pengadaan::STATUS_SELESAI)
            ->when($filters['q'], function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('sumber', 'like', "%{$search}%")
                        ->orWhere('periode', 'like', "%{$search}%");
                });
            })
            ->when($filters['tanggal'], fn (Builder $query, string $date) => $query->whereDate('tanggal', $date))
            ->when($filters['periode'], fn (Builder $query, string $periode) => $query->where('periode', $periode));
    }

    /**
     * @return array{q: string, tanggal: string, periode: string}
     */
    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'periode' => ['nullable', 'string', 'max:255'],
        ]);

        return [
            'q' => trim($validated['q'] ?? ''),
            'tanggal' => $validated['tanggal'] ?? '',
            'periode' => trim($validated['periode'] ?? ''),
        ];
    }

    private function ensureCompleted(Pengadaan $pengadaan): void
    {
        abort_unless($pengadaan->status === Pengadaan::STATUS_SELESAI, 404);
    }
}
