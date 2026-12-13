<?php

namespace App\Http\Controllers\Admin\Laporan;

use App\Http\Controllers\Controller;
use App\Models\Admin\Pengadaan;
use App\Services\LaporanOpnameService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class StokOpnameReportController extends Controller
{
    public function __construct(private readonly LaporanOpnameService $laporan) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));

        $reports = Pengadaan::query()
            ->join('barang_masuks', 'barang_masuks.pengadaan_id', '=', 'pengadaans.id')
            ->where('pengadaans.status', Pengadaan::STATUS_SELESAI)
            // Laporan hanya ditampilkan setelah opname periode tersebut final.
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('stok_opname_kegiatans as sok')
                    ->whereColumn('sok.periode', 'pengadaans.periode')
                    ->where(function ($query) {
                        $query->where(function ($query) {
                            $query->whereNull('sok.sumber')
                                ->whereNull('pengadaans.sumber');
                        })->orWhereColumn('sok.sumber', 'pengadaans.sumber');
                    })
                    ->where('sok.status', 'selesai')
                    ->whereNotNull('sok.finalized_at')
                    ->whereNotNull('sok.laporan_snapshot');
            })
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('pengadaans.sumber', 'like', "%{$search}%")
                        ->orWhere('pengadaans.periode', 'like', "%{$search}%");
                });
            })
            ->select('pengadaans.sumber', 'pengadaans.periode')
            ->selectRaw('COUNT(DISTINCT barang_masuks.barang_id) as jumlah_barang')
            ->selectRaw('MAX(pengadaans.tanggal) as pengadaan_terakhir')
            ->groupBy('pengadaans.sumber', 'pengadaans.periode')
            ->orderByRaw('MAX(pengadaans.tanggal) DESC')
            ->orderByRaw('MAX(pengadaans.id) DESC')
            ->paginate(16)
            ->withQueryString();

        return Inertia::render('Admin/Laporan/StokOpname/index', [
            'reports' => $reports->getCollection()
                ->map(function (Pengadaan $row) {
                    $sumber = (string) ($row->sumber ?? '');
                    $periode = (string) $row->periode;

                    // Status dibaca per sumber + periode. Tidak ada lagi cutoff
                    // global: grup yang belum diopname tetap tampil apa adanya.
                    $status = $this->laporan->statusGrup($row->sumber, $periode);

                    return [
                        'sumber' => $sumber,
                        'periode' => $periode,
                        'jumlah_barang' => (int) $row->jumlah_barang,
                        'pengadaan_terakhir' => $row->pengadaan_terakhir
                            ? Carbon::parse($row->pengadaan_terakhir)->toIso8601String()
                            : null,
                        'status' => $status['status'],
                        'finalized_at' => $status['finalized_at'],
                        'show_url' => staf_route('laporan.stok-opname.show', [
                            'sumber' => $sumber,
                            'periode' => $periode,
                        ]),
                        'print_url' => staf_route('laporan.stok-opname.print', [
                            'sumber' => $sumber,
                            'periode' => $periode,
                        ]),
                        'pdf_url' => staf_route('laporan.stok-opname.pdf', [
                            'sumber' => $sumber,
                            'periode' => $periode,
                        ]),
                    ];
                })
                ->values(),
            'meta' => [
                'current_page' => $reports->currentPage(),
                'last_page' => $reports->lastPage(),
                'total' => $reports->total(),
                'per_page' => $reports->perPage(),
            ],
            'filters' => ['q' => $search],
            'indexUrl' => staf_route('laporan.stok-opname'),
        ]);
    }

    public function show(Request $request): Response
    {
        $filters = $this->resolveFilters($request);
        $detail = $this->laporan->detail($filters['sumber'], $filters['periode']);

        return Inertia::render('Admin/Laporan/StokOpname/Show', [
            'rows' => $detail['rows'],
            'meta' => [
                'total' => $detail['rows']->count(),
            ],
            'filters' => $filters,
            'status' => $detail['status'],
            'finalized_at' => $detail['finalized_at'],
            'indexUrl' => staf_route('laporan.stok-opname'),
            'pdfUrl' => staf_route('laporan.stok-opname.pdf', $filters),
        ]);
    }

    public function exportPdf(Request $request)
    {
        $filters = $this->resolveFilters($request);
        $detail = $this->laporan->detail($filters['sumber'], $filters['periode']);

        abort_unless(
            in_array($detail['status'], ['final', 'gabungan'], true),
            403,
            'Laporan stok opname belum tersedia sampai opname selesai.',
        );

        return $this->pdf($filters, $detail)->download($this->filename($filters, $detail));
    }

    public function print(Request $request)
    {
        $filters = $this->resolveFilters($request);
        $detail = $this->laporan->detail($filters['sumber'], $filters['periode']);

        abort_unless(
            in_array($detail['status'], ['final', 'gabungan'], true),
            403,
            'Laporan stok opname belum tersedia sampai opname selesai.',
        );

        return $this->pdf($filters, $detail)->stream($this->filename($filters, $detail));
    }

    /**
     * @param  array{sumber: string, periode: string}  $filters
     * @param  array{status: string, finalized_at: string|null, rows: Collection}  $detail
     */
    private function pdf(array $filters, array $detail)
    {
        return Pdf::loadView('pdf.laporan-opname', [
            'rows' => $detail['rows'],
            'sumberLabel' => $filters['sumber'] !== '' ? $filters['sumber'] : 'Semua sumber',
            'statusLabel' => $this->statusPdfLabel($detail['status'], $detail['finalized_at']),
            'statusLocked' => $detail['status'] === 'final',
        ])->setPaper('a4', 'portrait');
    }

    private function statusPdfLabel(string $status, ?string $finalizedAt): string
    {
        return match ($status) {
            'final' => 'Data final, terkunci per '
                .($finalizedAt ? Carbon::parse($finalizedAt)->format('d/m/Y') : '-'),
            'berjalan' => 'Laporan belum tersedia sampai opname selesai',
            'belum_opname' => 'Laporan belum tersedia sampai opname selesai',
            default => 'Semua sumber — data final per periode',
        };
    }

    /**
     * @return array{sumber: string, periode: string}
     */
    private function resolveFilters(Request $request): array
    {
        $validated = $request->validate([
            'sumber' => ['nullable', 'string', 'max:255'],
            'periode' => ['nullable', 'string', 'max:255'],
        ]);

        $defaults = $this->latestPengadaanFilters();

        // `exists` (bukan `has`) agar pilihan "Semua sumber" yang dikirim
        // sebagai string kosong tetap dihormati, tidak ditimpa default.
        $sumber = $request->exists('sumber')
            ? trim((string) ($validated['sumber'] ?? ''))
            : $defaults['sumber'];

        $periode = $request->filled('periode')
            ? trim((string) $validated['periode'])
            : $defaults['periode'];

        return ['sumber' => $sumber, 'periode' => $periode];
    }

    /**
     * Sumber & periode dari pengadaan terakhir yang masuk (status selesai).
     *
     * @return array{sumber: string, periode: string}
     */
    private function latestPengadaanFilters(): array
    {
        $pengadaan = Pengadaan::query()
            ->where('status', Pengadaan::STATUS_SELESAI)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->first(['sumber', 'periode']);

        return [
            'sumber' => trim((string) ($pengadaan?->sumber ?? '')),
            'periode' => trim((string) ($pengadaan?->periode ?? '')),
        ];
    }

    /**
     * @param  array{sumber: string, periode: string}  $filters
     * @param  array{status: string, finalized_at: string|null, rows: Collection}  $detail
     */
    private function filename(array $filters, array $detail): string
    {
        // Pola: "[<SUMBER>] STOCK OPNAME LAB TIK TAHUN <TAHUN OPNAME>.pdf"
        // Tahun mengikuti tanggal kunci bila laporan sudah final; bila belum,
        // pakai tahun pengadaan terakhir pada filter.
        $tahun = null;

        if ($detail['status'] === 'final' && $detail['finalized_at'] !== null) {
            $tahun = Carbon::parse($detail['finalized_at'])->year;
        }

        $tahun ??= $this->tahunPengadaanTerakhir($filters) ?? now()->year;

        $sumber = trim((string) ($filters['sumber'] ?? ''));
        $labelSumber = $sumber !== '' ? mb_strtoupper($sumber) : 'SEMUA SUMBER';

        return $this->namaFileAman("[{$labelSumber}] STOCK OPNAME LAB TIK TAHUN {$tahun}").'.pdf';
    }

    /**
     * @param  array{sumber: string, periode: string}  $filters
     */
    private function tahunPengadaanTerakhir(array $filters): ?int
    {
        if ($filters['periode'] === '') {
            return null;
        }

        $tanggal = Pengadaan::query()
            ->where('status', Pengadaan::STATUS_SELESAI)
            ->where('periode', $filters['periode'])
            ->when(
                $filters['sumber'] !== '',
                fn (Builder $query) => $query->where('sumber', $filters['sumber']),
            )
            ->max('tanggal');

        return $tanggal === null ? null : Carbon::parse($tanggal)->year;
    }

    /** Buang karakter yang tidak boleh ada di nama file, rapikan spasi. */
    private function namaFileAman(string $nama): string
    {
        $bersih = preg_replace('/[\\\\\/:*?"<>|]+/', '-', $nama) ?? $nama;

        return trim(preg_replace('/\s+/', ' ', $bersih) ?? $bersih);
    }
}
