<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\LocatesExcelHeader;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BarangImportPreviewRequest;
use App\Http\Requests\Admin\BarangImportRequest;
use App\Http\Requests\Admin\BarangRequest;
use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Satuan;
use App\Services\BarangImportService;
use App\Services\ExcelGambarExtractor;
use App\Services\LabelBarangPdf;
use App\Services\StatusStokService;
use App\Services\StokBekasService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Facades\Excel;

class BarangController extends Controller
{
    use LocatesExcelHeader;

    public const IMPORT_MAX_ROWS = 2000;

    /** Nama kolom Excel yang dikenali (huruf kecil). */
    private const IMPORT_COLUMNS = [
        'barang' => ['barang', 'nama barang', 'nama_barang', 'nama'],
        'jenis' => ['jenis', 'jenis barang', 'jenis_barang'],
        'kategori' => ['kategori', 'kategori barang', 'kategori_barang'],
        'satuan' => ['satuan'],
        'laboratorium' => ['laboratorium', 'lab', 'nama lab', 'nama_lab'],
        'spesifikasi' => ['spesifikasi', 'spek', 'deskripsi'],
        'gambar' => ['gambar', 'foto', 'image', 'gambar barang', 'gambar_barang'],
    ];

    private const IMPORT_REQUIRED = ['barang', 'jenis', 'kategori', 'satuan', 'laboratorium'];

    public function __construct(
        private readonly BarangImportService $barangImport,
        private readonly ExcelGambarExtractor $gambarExtractor,
        private readonly StatusStokService $statusStok,
        private readonly LabelBarangPdf $labelPdf,
        private readonly StokBekasService $stokBekasService,
    ) {}

    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $readIds = fn (string $key): array => collect(Arr::wrap($request->query($key, [])))
            ->map(fn ($v) => (int) $v)
            ->filter(fn ($v) => $v > 0)
            ->values()
            ->all();
        $jenisIds = $readIds('jenis');
        $kategoriIds = $readIds('kategori');
        $labIds = $readIds('laboratorium');

        $barangs = Barang::with(['jenis', 'kategori', 'satuan', 'laboratorium'])
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('nama_barang', 'like', $like)
                        ->orWhere('kode_barang', 'like', $like);
                });
            })
            ->when($jenisIds !== [], fn ($query) => $query->whereIn('jenis_id', $jenisIds))
            ->when($kategoriIds !== [], fn ($query) => $query->whereIn('kategori_id', $kategoriIds))
            ->when($labIds !== [], fn ($query) => $query->whereIn('laboratorium_id', $labIds))
            ->orderBy('nama_barang')
            ->paginate(16)
            ->withQueryString();

        // Stok bekas hanya berlaku untuk alat (jenis wajib dikembalikan).
        // Bahan habis pakai dibiarkan null agar kolom Volume tidak menampilkan
        // "Bekas 0" yang menyesatkan.
        $stokBekasMap = $this->stokBekasService->mapJumlah(
            $barangs->getCollection()->pluck('id')->all()
        );

        $barangs->getCollection()->transform(function (Barang $barang) use ($stokBekasMap): Barang {
            $isAlat = (bool) ($barang->jenis?->wajib_dikembalikan ?? false);

            $barang->setAttribute(
                'stok_bekas',
                $isAlat ? (int) ($stokBekasMap[$barang->id] ?? 0) : null,
            );

            return $barang;
        });

        // Statistik kartu: atas SELURUH data, tidak ikut filter/pencarian
        $totalBarangs = Barang::count();

        // Panel filter: master + jumlah barang per pilihan (statis)
        $filterGroup = fn (string $key, string $title, string $relation, string $labelColumn, string $orderBy) => [
            'key' => $key,
            'title' => $title,
            'options' => $relation::query()
                ->withCount('barangs as jumlah')
                ->orderBy($orderBy)
                ->get()
                ->map(fn ($row) => [
                    'id' => $row->id,
                    'label' => $row->{$labelColumn},
                    'count' => (int) $row->jumlah,
                ])
                ->all(),
        ];

        return Inertia::render('Admin/Barang/index', [
            'barangs' => $barangs->items(),
            'barangMeta' => $this->paginatorMeta($barangs),
            'barangStats' => [
                'total' => $totalBarangs,
                'stok_baru' => (int) Barang::sum('stok'),
                'stok_bekas' => $this->stokBekasService->total(),
            ],
            'stokMenipis' => $this->statusStok->ringkas(),
            'filterGroups' => [
                $filterGroup('jenis', 'Jenis', JenisBarang::class, 'nama_jenis', 'nama_jenis'),
                $filterGroup('kategori', 'Kategori', Kategori::class, 'nama_kategori', 'nama_kategori'),
                $filterGroup('laboratorium', 'Laboratorium', Laboratorium::class, 'nama_lab', 'nama_lab'),
            ],
            'jenisBarangs' => JenisBarang::orderBy('nama_jenis')->get(),
            'kategoris' => Kategori::orderBy('nama_kategori')->get(),
            'satuans' => Satuan::orderBy('nama_satuan')->get(),
            'laboratoriums' => Laboratorium::orderBy('nama_lab')->get(),
        ]);
    }

    public function store(BarangRequest $request): RedirectResponse
    {
        $validated = $this->simpanGambar($request, $request->validated());

        $kategori = Kategori::findOrFail($validated['kategori_id']);

        if (empty($kategori->kode_prefix)) {
            return back()->withErrors([
                'kategori_id' => 'Kategori ini belum memiliki kode prefix. Atur dulu di Master Data > Kategori.',
            ])->withInput();
        }

        $barang = DB::transaction(function () use (&$validated, $kategori) {
            $validated['kode_barang'] = $this->generateKodeBarang($kategori->kode_prefix);
            $validated['stok'] = 0;

            return Barang::create($validated);
        });

        return back()->with(
            'success',
            "Barang \"{$barang->nama_barang}\" ({$barang->kode_barang}) berhasil ditambahkan."
        );
    }

    public function update(BarangRequest $request, Barang $barang): RedirectResponse
    {
        $validated = $this->simpanGambar($request, $request->validated(), $barang->gambar);

        $kategoriBaru = Kategori::findOrFail($validated['kategori_id']);
        $prefixLama = $barang->kategori?->kode_prefix ?? '';
        $prefixBaru = $kategoriBaru->kode_prefix;

        if ($prefixBaru !== $prefixLama && empty($prefixBaru)) {
            return back()->withErrors([
                'kategori_id' => 'Kategori ini belum memiliki kode prefix. Atur dulu di Master Data > Kategori.',
            ])->withInput();
        }

        $kodeLama = $barang->kode_barang;

        if ($prefixBaru !== $prefixLama) {
            DB::transaction(function () use ($barang, $validated, $prefixBaru) {
                $validated['kode_barang'] = $this->generateKodeBarang($prefixBaru);

                $barang->update($validated);
            });

            return back()->with(
                'success',
                "Barang \"{$barang->nama_barang}\" berhasil diperbarui. Kode barang: {$kodeLama} → {$barang->kode_barang}."
            );
        }

        $barang->update($validated);

        return back()->with(
            'success',
            "Barang \"{$barang->nama_barang}\" berhasil diperbarui."
        );
    }

    public function destroy(Barang $barang): RedirectResponse
    {
        $nama = $barang->nama_barang;

        // Barang yang masih dipakai peminjaman berjalan tidak boleh diarsipkan
        // agar proses penyerahan dan pengembalian tidak kehilangan barangnya.
        $peminjamanAktif = $barang->peminjamanDetails()
            ->whereIn('status', ['menunggu', 'disetujui', 'dipinjam', 'menunggu_pengembalian'])
            ->count();

        if ($peminjamanAktif > 0) {
            return back()->with(
                'error',
                "Barang \"{$nama}\" tidak dapat dihapus karena masih dipakai pada {$peminjamanAktif} peminjaman yang belum selesai."
            );
        }

        // Unit fisik yang masih tercatat tidak boleh hilang dari pencatatan.
        $stokBekas = $this->stokBekasService->jumlah($barang);

        if ((int) $barang->stok > 0 || $stokBekas > 0) {
            return back()->with(
                'error',
                "Barang \"{$nama}\" tidak dapat dihapus karena masih memiliki stok ({$barang->stok} baru, {$stokBekas} bekas). Koreksi stok lewat Stok Opname hingga 0 terlebih dahulu."
            );
        }

        // Opname yang belum final masih memakai snapshot barang ini.
        $opnameBerjalan = $barang->stokOpnameItems()
            ->whereHas('stokOpname', fn ($query) => $query->where('status', '!=', 'selesai'))
            ->exists();

        if ($opnameBerjalan) {
            return back()->with(
                'error',
                "Barang \"{$nama}\" tidak dapat dihapus karena masih tercatat pada stok opname yang belum difinalisasi."
            );
        }

        // Soft delete: baris dan gambar tetap disimpan agar riwayat utuh.
        $barang->delete();

        return back()->with(
            'success',
            "Barang \"{$nama}\" berhasil dihapus."
        );
    }

    /**
     * Cetak label fisik barang (60 × 35 mm) berisi QR token.
     * Di-stream supaya browser langsung membuka dialog cetak.
     */
    public function label(Barang $barang)
    {
        return $this->labelPdf->stream($barang);
    }

    /**
     * Tahap 1 impor: baca Excel dan klasifikasikan tiap baris, TANPA menyimpan apa pun.
     * Status: baru | ada | mirip | duplikat_file | invalid
     */
    public function previewImport(BarangImportPreviewRequest $request): JsonResponse
    {
        $rows = Excel::toArray(new class implements ToArray
        {
            public function array(array $array): void {}
        }, $request->file('file'))[0] ?? [];

        if (empty($rows)) {
            $message = 'File kosong atau tidak terbaca.';

            return response()->json([
                'message' => $message,
                'errors' => ['file' => [$message]],
            ], 422);
        }

        $header = $this->locateExcelHeader($rows, self::IMPORT_COLUMNS, self::IMPORT_REQUIRED);

        if ($header === null) {
            $message = 'Baris header tidak ditemukan. Header harus memuat kolom: Barang, Jenis, Kategori, Satuan, Laboratorium.';

            return response()->json([
                'message' => $message,
                'errors' => ['file' => [$message]],
            ], 422);
        }

        $dataStart = $header['row'] + 1;

        $gambar = isset($header['columns']['gambar'])
            ? $this->gambarExtractor->extract($request->file('file'), $header['columns']['gambar'], $dataStart + 1)
            : [];

        if (count($rows) - $dataStart > self::IMPORT_MAX_ROWS) {
            $message = 'Maksimal '.self::IMPORT_MAX_ROWS.' baris per file. Pecah file menjadi beberapa bagian.';

            return response()->json([
                'message' => $message,
                'errors' => ['file' => [$message]],
            ], 422);
        }

        $hasil = $this->barangImport->preview($rows, $dataStart, $header['columns'], $gambar);

        return response()->json([
            'message' => 'File berhasil dibaca.',
            'errors' => (object) [],
            'rows' => $hasil,
        ]);
    }

    /**
     * Tahap 2 impor: simpan baris yang sudah dikonfirmasi admin.
     * Semua dicek ulang di server (jangan percaya hasil pratinjau).
     */
    public function import(BarangImportRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $filtered = $this->barangImport->filter($validated['rows']);
        $baru = $filtered['baru'];
        $dilewati = $filtered['dilewati'];

        if (empty($baru)) {
            return back()->with(
                'error',
                'Tidak ada barang baru atau foto yang perlu diperbarui. '.$this->ringkasDilewati($dilewati)
            );
        }

        try {
            $this->barangImport->persist($baru, $filtered['kategoris'], $this->gambarExtractor);
        } catch (QueryException $e) {
            return back()->with(
                'error',
                'Gagal menyimpan: kode barang bentrok dengan proses lain. Tidak ada data yang tersimpan, silakan impor ulang.'
            );
        }

        // Bersihkan folder gambar sementara setelah dipindahkan
        collect($baru)->pluck('gambar_temp')->filter()->map(fn ($path) => dirname((string) $path))
            ->unique()
            ->each(fn ($folder) => Storage::disk('public')->deleteDirectory($folder));

        // Satu broadcast untuk seluruh impor
        safeBroadcastTransactions('Barang', 'updated');

        $jumlahBarangBaru = count(array_filter($baru, fn (array $row) => empty($row['update_gambar'])));
        $jumlahFotoDiperbarui = count(array_filter($baru, fn (array $row) => ! empty($row['update_gambar'])));
        $ringkasan = [];

        if ($jumlahBarangBaru > 0) {
            $ringkasan[] = "{$jumlahBarangBaru} barang baru berhasil didaftarkan";
        }

        if ($jumlahFotoDiperbarui > 0) {
            $ringkasan[] = "{$jumlahFotoDiperbarui} foto barang berhasil diperbarui";
        }

        $pesan = implode(' dan ', $ringkasan).'.';

        if ($dilewati) {
            return back()->with(
                'warning',
                $pesan.' '.$this->ringkasDilewati($dilewati)
            );
        }

        return back()->with('success', $pesan);
    }

    /**
     * Simpan gambar baru (bila diunggah) dan hapus gambar lama.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function simpanGambar(Request $request, array $validated, ?string $lama = null): array
    {
        unset($validated['hapus_gambar']);

        if ($request->boolean('hapus_gambar') && $lama) {
            Storage::disk('public')->delete($lama);
            $validated['gambar'] = null;
        }

        if (! $request->hasFile('gambar')) {
            if (! $request->boolean('hapus_gambar')) {
                unset($validated['gambar']);
            }

            return $validated;
        }

        if ($lama) {
            Storage::disk('public')->delete($lama);
        }

        $validated['gambar'] = $request->file('gambar')->store('barang', 'public');

        return $validated;
    }

    private function generateKodeBarang(string $prefix): string
    {
        // Kode barang tetap unik walau barang sudah diarsipkan, jadi barang
        // terhapus ikut dihitung agar nomornya tidak dipakai ulang.
        $last = Barang::withTrashed()
            ->where('kode_barang', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('kode_barang')
            ->first();

        $nextNumber = 1;

        if ($last) {
            $nextNumber = (int) substr($last->kode_barang, strlen($prefix)) + 1;
        }

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /** @param  array<int, string>  $dilewati */
    private function ringkasDilewati(array $dilewati): string
    {
        $tampil = array_slice($dilewati, 0, 10);
        $sisa = count($dilewati) - count($tampil);

        return count($dilewati).' dilewati: '.implode(', ', $tampil)
            .($sisa > 0 ? " dan {$sisa} lainnya." : '.');
    }
}
