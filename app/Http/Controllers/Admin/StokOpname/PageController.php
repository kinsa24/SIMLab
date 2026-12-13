<?php

namespace App\Http\Controllers\Admin\StokOpname;

use App\Http\Controllers\Controller;
use App\Models\Admin\Barang;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Pengadaan;
use App\Models\Admin\StokOpname;
use App\Models\Admin\StokOpnameItem;
use App\Models\Admin\StokOpnameKegiatan;
use App\Services\StokBekasService;
use App\Services\StokOpnameSupport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function __construct(
        private readonly StokOpnameSupport $support,
        private readonly StokBekasService $stokBekasService,
    ) {}

    /**
     * Level 1: daftar identitas kegiatan opname (satu baris per sumber pengadaan).
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));

        $kegiatans = StokOpnameKegiatan::query()
            ->withCount([
                'opnames as jumlah_lab',
                'opnames as jumlah_selesai' => fn ($q) => $q->where('status', 'selesai'),
            ])
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                $w->where('nama', 'like', "%{$search}%")
                    ->orWhere('sumber', 'like', "%{$search}%")
                    ->orWhere('periode', 'like', "%{$search}%");
            }))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        // Sasaran opname = laboratorium yang punya barang (lab tanpa barang
        // tidak bisa diopname). Dipakai untuk menandai kegiatan selesai.
        $totalLab = Laboratorium::whereHas('barangs')->count();

        $kegiatans->through(function (StokOpnameKegiatan $kegiatan) use ($totalLab) {
            $kegiatan->total_lab = $totalLab;

            return $kegiatan;
        });

        return Inertia::render('Admin/StokOpname/Main/index', [
            'kegiatans' => $kegiatans->getCollection()->values(),
            'kegiatanMeta' => [
                'current_page' => $kegiatans->currentPage(),
                'last_page' => $kegiatans->lastPage(),
                'total' => $kegiatans->total(),
                'per_page' => $kegiatans->perPage(),
            ],
        ]);
    }

    public function create(Request $request): Response|RedirectResponse
    {
        $kegiatan = null;

        if ($request->filled('kegiatan')) {
            $kegiatan = StokOpnameKegiatan::find($request->integer('kegiatan'));
        }

        // Kegiatan yang laporannya sudah dikunci tidak boleh ditambah opname.
        if ($kegiatan?->laporanTerkunci()) {
            return redirect()
                ->route(staf_nama('stok-opname.kegiatan'), $kegiatan)
                ->with('error', 'Kegiatan opname sudah final dan tidak bisa diopname lagi.');
        }

        // Laboratorium yang sudah punya opname di identitas ini tidak ditawarkan
        // lagi, supaya satu identitas berisi satu baris per laboratorium.
        $labTerpakai = $kegiatan
            ? $kegiatan->opnames()->whereNotNull('laboratorium_id')->pluck('laboratorium_id')->all()
            : [];

        $barangs = Barang::with('satuan', 'laboratorium', 'jenis')
            ->orderBy('nama_barang')
            ->get(['id', 'kode_barang', 'nama_barang', 'stok', 'satuan_id', 'kategori_id', 'laboratorium_id', 'jenis_id']);

        return Inertia::render('Admin/StokOpname/Create/index', [
            'barangs' => $barangs,
            'laboratoriums' => Laboratorium::orderBy('nama_lab')->get(['id', 'nama_lab']),
            'terpinjamMap' => $this->support->terpinjamMap(),
            'stokBekasMap' => $this->stokBekasService->mapJumlah($barangs->pluck('id')->all()),
            'sumberPengadaans' => $this->sumberPengadaans(),
            'labTerpakai' => $labTerpakai,
            'kegiatan' => $kegiatan ? [
                'id' => $kegiatan->id,
                'nama' => $kegiatan->nama,
                'sumber' => $kegiatan->sumber,
                'periode' => $kegiatan->periode,
                'tanggal' => $kegiatan->tanggal->toDateTimeString(),
            ] : null,
        ]);
    }

    /**
     * Level 2: daftar opname per laboratorium di dalam satu identitas.
     */
    public function showKegiatan(StokOpnameKegiatan $kegiatan): Response
    {
        $opnames = $kegiatan->opnames()
            ->with('laboratorium')
            ->withCount([
                'items as jumlah_barang',
                'items as sesuai' => fn ($q) => $q->whereRaw(StokOpnameItem::SELESIH_SQL.' = 0'),
                'items as kurang' => fn ($q) => $q->whereRaw(StokOpnameItem::SELESIH_SQL.' < 0'),
                'items as lebih' => fn ($q) => $q->whereRaw(StokOpnameItem::SELESIH_SQL.' > 0'),
            ])
            ->orderBy('laboratorium_id')
            ->orderBy('id')
            ->get();

        return Inertia::render('Admin/StokOpname/Kegiatan/index', [
            'kegiatan' => [
                'id' => $kegiatan->id,
                'nama' => $kegiatan->nama,
                'sumber' => $kegiatan->sumber,
                'periode' => $kegiatan->periode,
                'tanggal' => $kegiatan->tanggal->toDateTimeString(),
            ],
            'opnames' => $opnames,
        ]);
    }

    public function show(string $tanggal, StokOpname $stokOpname): Response
    {
        abort_unless($stokOpname->tanggal_opname->toDateString() === $tanggal, 404);

        return Inertia::render('Admin/StokOpname/Detail/index', [
            'opname' => $stokOpname->load([
                'items.barang.satuan',
                'items.barang.jenis',
                'admin',
                'laboratorium',
                'kegiatan',
            ]),
            // Porsi bekas yang sedang dipinjam dihitung langsung dari detail
            // peminjaman, bukan dari snapshot opname.
            'terpinjamBekasMap' => $this->support->terpinjamBekasMap(),
        ]);
    }

    /**
     * Pilihan "Sumber Pengadaan": kombinasi sumber + periode dari pengadaan
     * yang sudah selesai (sama seperti pengelompokan pada Laporan Stok Opname).
     *
     * `kegiatan_id` dipakai form Create agar memilih sumber yang sudah punya
     * identitas langsung menempel ke identitas itu — berapa pun tanggal/jam yang
     * dipilih tiap laboratorium, semua tetap satu identitas.
     *
     * Kegiatan yang laporannya sudah final tidak ditawarkan lagi karena
     * pengadaan tersebut sudah selesai diopname. `lab_terpakai` dipakai form
     * Create untuk menyembunyikan laboratorium yang sudah diopname pada
     * identitas tersebut.
     *
     * @return array<int, array{sumber: string|null, periode: string, nama: string, kegiatan_id: int|null, lab_terpakai: array<int, int>}>
     */
    private function sumberPengadaans(): array
    {
        $kegiatanTerakhir = StokOpnameKegiatan::query()
            ->with(['opnames' => fn ($query) => $query
                ->select('id', 'kegiatan_id', 'laboratorium_id')
                ->whereNotNull('laboratorium_id')])
            ->whereNotNull('sumber')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get()
            ->unique(fn (StokOpnameKegiatan $k) => $k->sumber.'|'.$k->periode)
            ->keyBy(fn (StokOpnameKegiatan $k) => $k->sumber.'|'.$k->periode);

        return Pengadaan::query()
            ->where('status', Pengadaan::STATUS_SELESAI)
            ->whereNotNull('sumber')
            ->select('sumber', 'periode')
            ->distinct()
            ->orderByDesc('periode')
            ->orderBy('sumber')
            ->get()
            ->map(function (Pengadaan $p) use ($kegiatanTerakhir) {
                $kegiatan = $kegiatanTerakhir->get($p->sumber.'|'.$p->periode);

                // Sudah final: pengadaan ini tidak boleh diopname lagi.
                if ($kegiatan?->laporanTerkunci()) {
                    return null;
                }

                return [
                    'sumber' => $p->sumber,
                    'periode' => $p->periode,
                    'nama' => StokOpnameKegiatan::namaUntuk($p->sumber, $p->periode),
                    'kegiatan_id' => $kegiatan?->id,
                    'lab_terpakai' => $kegiatan
                        ? $kegiatan->opnames
                            ->pluck('laboratorium_id')
                            ->filter()
                            ->unique()
                            ->values()
                            ->all()
                        : [],
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
