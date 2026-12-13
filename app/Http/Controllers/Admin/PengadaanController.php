<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\LocatesExcelHeader;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportPengadaanRequest;
use App\Http\Requests\Admin\ParsePengadaanExcelRequest;
use App\Http\Requests\Admin\SimpanPengadaanItemsRequest;
use App\Http\Requests\Admin\StorePengadaanItemRequest;
use App\Http\Requests\Admin\StorePengadaanRequest;
use App\Http\Requests\Admin\UpdatePengadaanItemRequest;
use App\Models\Admin\Barang;
use App\Models\Admin\BarangMasuk;
use App\Models\Admin\Penandatangan;
use App\Models\Admin\Pengadaan;
use App\Services\PengadaanBastPdf;
use App\Services\PengadaanImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class PengadaanController extends Controller
{
    use LocatesExcelHeader;

    public function __construct(
        private readonly PengadaanImportService $pengadaanImport,
        private readonly PengadaanBastPdf $pengadaanBastPdf,
    ) {}

    public function index(Request $request): Response
    {
        $pengadaans = Pengadaan::query()
            ->withCount('barangMasuks as jumlah_item')
            ->withSum('barangMasuks as jumlah_kuantitas', 'jumlah')
            ->when($request->query('q'), fn ($q, $search) => $q->where('periode', 'like', "%{$search}%"))
            ->when($request->query('date_from'), fn ($q, $d) => $q->whereDate('tanggal', '>=', $d))
            ->when($request->query('date_to'), fn ($q, $d) => $q->whereDate('tanggal', '<=', $d))
            ->when($request->query('periode'), fn ($q, $p) => $q->where('periode', $p))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/Pengadaan/Main/index', [
            'pengadaans' => $pengadaans->getCollection()->values(),
            'pengadaanMeta' => $this->paginatorMeta($pengadaans),
            'periodeList' => Pengadaan::query()
                ->distinct()
                ->orderByDesc('periode')
                ->pluck('periode')
                ->values(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Pengadaan/CreatePengadaan/index', [
            'barangs' => Barang::with(['satuan:id,nama_satuan', 'jenis:id,nama_jenis,wajib_dikembalikan'])
                ->orderBy('nama_barang')
                ->get(['id', 'kode_barang', 'nama_barang', 'satuan_id', 'jenis_id']),
        ]);
    }

    public function store(StorePengadaanRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // Gabungkan item dengan barang yang sama agar stok tidak dihitung dobel
        /** @var array<int, array{barang_id: int, jumlah: int, keterangan?: string|null}> $validatedItems */
        $validatedItems = $validated['items'];

        $items = collect($validatedItems)
            ->groupBy('barang_id')
            ->map(fn ($group) => [
                'barang_id' => (int) $group->first()['barang_id'],
                'jumlah' => (int) $group->sum('jumlah'),
                'keterangan' => $group->pluck('keterangan')->first(fn ($value) => $value !== null && $value !== ''),
            ])
            ->values()
            ->all();

        $pengadaan = DB::transaction(function () use ($validated, $items) {
            $pengadaan = Pengadaan::create([
                'tanggal' => $validated['tanggal'],
                'periode' => $validated['periode'],
                'sumber' => $validated['sumber'],
                'status' => $validated['status'],
                // Pengadaan yang langsung selesai langsung dibekukan snapshot-nya.
                'penandatangan_bast' => $validated['status'] === 'selesai'
                    ? Penandatangan::snapshotBast()
                    : null,
                'admin_id' => Auth::guard('admin')->id(),
            ]);

            foreach ($items as $item) {
                BarangMasuk::create([
                    'pengadaan_id' => $pengadaan->id,
                    'barang_id' => $item['barang_id'],
                    'jumlah' => $item['jumlah'],
                    'keterangan' => $item['keterangan'] ?? null,
                ]);
            }

            // Pilihan status sudah ditentukan di form Create:
            // selesai = stok langsung diterapkan, draft = ditunda
            if ($validated['status'] === 'selesai') {
                $tambahPerBarang = [];

                foreach ($items as $item) {
                    $tambahPerBarang[$item['barang_id']] = ($tambahPerBarang[$item['barang_id']] ?? 0) + (int) $item['jumlah'];
                }

                $this->tambahStokMassal($tambahPerBarang);
            }

            return $pengadaan;
        });

        if ($validated['status'] === 'selesai') {
            safeBroadcastTransactions('Barang', 'updated');

            return redirect()
                ->route(staf_nama('pengadaan.index'))
                ->with('success', 'Pengadaan disimpan sebagai selesai, stok diperbarui!');
        }

        return redirect()
            ->route(staf_nama('pengadaan.index'))
            ->with('success', 'Pengadaan disimpan sebagai draft. Stok bertambah setelah difinalkan.');
    }

    public function show(string $tanggal, Pengadaan $pengadaan): Response
    {
        abort_unless($pengadaan->tanggal->toDateString() === $tanggal, 404);

        return Inertia::render('Admin/Pengadaan/DetailPengadaan/index', [
            'pengadaan' => $pengadaan
                ->load([
                    'barangMasuks.barang.satuan',
                    'barangMasuks.barang.laboratorium',
                    'barangMasuks.barang.jenis',
                    'barangMasuks.barang.kategori',
                    'admin',
                ])
                ->loadCount('barangMasuks as jumlah_item')
                ->loadSum('barangMasuks as jumlah_kuantitas', 'jumlah'),
            // Dipakai tabel inline draft (BarangSearchSelect + kolom Jenis)
            'barangs' => Barang::with(['satuan:id,nama_satuan', 'jenis:id,nama_jenis,wajib_dikembalikan'])
                ->orderBy('nama_barang')
                ->get(['id', 'kode_barang', 'nama_barang', 'satuan_id', 'jenis_id']),
        ]);
    }

    public function destroy(string $tanggal, Pengadaan $pengadaan): RedirectResponse
    {
        abort_unless($pengadaan->tanggal->toDateString() === $tanggal, 404);

        // Selesai = terkunci; stok sudah diterapkan, record harus tetap ada
        if ($pengadaan->isSelesai()) {
            return back()->with('error', 'Pengadaan yang sudah selesai tidak bisa dihapus. Stok sudah diterapkan.');
        }

        // Draft: stok belum pernah berubah — hapus record + item saja (cascade)
        $pengadaan->delete();

        safeBroadcastTransactions('Barang', 'updated');

        // back() mempertahankan ?q, ?page, ?date_from dan ?date_to dari halaman Pengadaan
        return back()
            ->with('success', 'Draft pengadaan berhasil dihapus.');
    }

    /**
     * Finalisasi: terapkan stok dari seluruh item lalu kunci data.
     */
    public function selesai(string $tanggal, Pengadaan $pengadaan): RedirectResponse
    {
        abort_unless($pengadaan->tanggal->toDateString() === $tanggal, 404);

        if ($pengadaan->isSelesai()) {
            return back()->with('error', 'Pengadaan sudah selesai.');
        }

        $items = $pengadaan->barangMasuks()->get();

        if ($items->isEmpty()) {
            return back()->with('error', 'Tidak bisa menyelesaikan pengadaan tanpa item.');
        }

        DB::transaction(function () use ($pengadaan, $items) {
            $tambahPerBarang = [];

            foreach ($items as $item) {
                $tambahPerBarang[$item->barang_id] = ($tambahPerBarang[$item->barang_id] ?? 0) + (int) $item->jumlah;
            }

            $this->tambahStokMassal($tambahPerBarang);

            $pengadaan->update([
                'status' => 'selesai',
                'penandatangan_bast' => Penandatangan::snapshotBast(),
            ]);
        });

        safeBroadcastTransactions('Barang', 'updated');

        return back()->with('success', 'Pengadaan diselesaikan, stok diterapkan dan data terkunci.');
    }

    /**
     * Simpan Draft: ganti seluruh item draft dengan daftar dari form tanpa
     * menerapkan stok — pengadaan tetap draft dan masih bisa diedit.
     */
    public function simpanDraft(string $tanggal, Pengadaan $pengadaan, SimpanPengadaanItemsRequest $request): RedirectResponse
    {
        abort_unless($pengadaan->tanggal->toDateString() === $tanggal, 404);

        if ($pengadaan->isSelesai()) {
            return back()->with('error', 'Pengadaan sudah selesai.');
        }

        $validated = $request->validated();

        $this->gantiItems($pengadaan, $validated['items']);

        $pengadaan->update([
            'sumber' => $validated['sumber'],
            'periode' => $validated['periode'],
        ]);

        return redirect()->route(staf_nama('pengadaan.index'))->with('success', 'Draft pengadaan disimpan.');
    }

    /**
     * Simpan & Selesai: ganti seluruh item draft dengan daftar dari form
     * (tabel inline halaman edit), lalu terapkan stok, kunci data,
     * dan redirect ke halaman utama pengadaan.
     */
    public function simpanSelesai(string $tanggal, Pengadaan $pengadaan, SimpanPengadaanItemsRequest $request): RedirectResponse
    {
        abort_unless($pengadaan->tanggal->toDateString() === $tanggal, 404);

        if ($pengadaan->isSelesai()) {
            return back()->with('error', 'Pengadaan sudah selesai.');
        }

        $validated = $request->validated();
        $items = $this->gabungPerBarang($validated['items']);

        DB::transaction(function () use ($pengadaan, $items, $validated) {
            $this->tulisItems($pengadaan, $items);

            $tambahPerBarang = [];

            foreach ($items as $item) {
                $tambahPerBarang[$item['barang_id']] = ($tambahPerBarang[$item['barang_id']] ?? 0) + $item['jumlah'];
            }

            $this->tambahStokMassal($tambahPerBarang);

            $pengadaan->update([
                'sumber' => $validated['sumber'],
                'periode' => $validated['periode'],
                'status' => 'selesai',
                'penandatangan_bast' => Penandatangan::snapshotBast(),
            ]);
        });

        safeBroadcastTransactions('Barang', 'updated');

        return redirect()
            ->route(staf_nama('pengadaan.index'))
            ->with('success', 'Item pengadaan disimpan, stok diterapkan dan data terkunci.');
    }

    /**
     * Ganti seluruh item pengadaan (tanpa menerapkan stok).
     *
     * @param  array<int, array{barang_id: int|string, jumlah: int|string}>  $rawItems
     */
    private function gantiItems(Pengadaan $pengadaan, array $rawItems): void
    {
        $items = $this->gabungPerBarang($rawItems);

        DB::transaction(fn () => $this->tulisItems($pengadaan, $items));
    }

    /**
     * Gabungkan item dengan barang yang sama agar jumlah tidak dihitung dobel.
     *
     * @param  array<int, array{barang_id: int|string, jumlah: int|string, keterangan?: string|null}>  $rawItems
     * @return array<int, array{barang_id: int, jumlah: int, keterangan: string|null}>
     */
    private function gabungPerBarang(array $rawItems): array
    {
        return collect($rawItems)
            ->groupBy('barang_id')
            ->map(fn ($group) => [
                'barang_id' => (int) $group->first()['barang_id'],
                'jumlah' => (int) $group->sum('jumlah'),
                'keterangan' => $group->pluck('keterangan')->first(fn ($value) => $value !== null && $value !== ''),
            ])
            ->values()
            ->all();
    }

    /**
     * Tulis ulang seluruh item pengadaan di dalam transaksi pemanggil.
     *
     * @param  array<int, array{barang_id: int, jumlah: int, keterangan: string|null}>  $items
     */
    private function tulisItems(Pengadaan $pengadaan, array $items): void
    {
        $pengadaan->barangMasuks()->delete();

        foreach ($items as $item) {
            BarangMasuk::create([
                'pengadaan_id' => $pengadaan->id,
                'barang_id' => $item['barang_id'],
                'jumlah' => $item['jumlah'],
                'keterangan' => $item['keterangan'] ?? null,
            ]);
        }
    }

    private function tambahStokMassal(array $tambahPerBarang): void
    {
        if ($tambahPerBarang === []) {
            return;
        }

        $cases = [];

        foreach ($tambahPerBarang as $barangId => $tambah) {
            $cases[] = 'WHEN '.(int) $barangId.' THEN '.(int) $tambah;
        }

        DB::table('barangs')
            ->whereIn('id', array_keys($tambahPerBarang))
            ->update(['stok' => DB::raw('stok + CASE id '.implode(' ', $cases).' ELSE 0 END')]);

        // afterCommit: event baru terkirim setelah transaksi pengadaan commit.
        safeBroadcastStok(array_keys($tambahPerBarang));
    }

    public function storeItem(string $tanggal, Pengadaan $pengadaan, StorePengadaanItemRequest $request): RedirectResponse
    {
        if ($pengadaan->isSelesai()) {
            return back()->with('error', 'Pengadaan sudah selesai, item tidak bisa ditambahkan.');
        }

        $validated = $request->validated();

        $sudahAda = $pengadaan->barangMasuks()
            ->where('barang_id', $validated['barang_id'])
            ->exists();

        if ($sudahAda) {
            return back()
                ->withInput()
                ->withErrors(['barang_id' => 'Barang sudah ada di pengadaan ini.']);
        }

        // Draft: stok baru diterapkan saat finalisasi
        BarangMasuk::create([
            'pengadaan_id' => $pengadaan->id,
            'barang_id' => $validated['barang_id'],
            'jumlah' => $validated['jumlah'],
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        return redirect()
            ->route(staf_nama('pengadaan.show'), [$pengadaan->tanggal->toDateString(), $pengadaan])
            ->with('success', 'Item berhasil ditambahkan.');
    }

    public function updateItem(string $tanggal, Pengadaan $pengadaan, BarangMasuk $barangMasuk, UpdatePengadaanItemRequest $request): RedirectResponse
    {
        if ($pengadaan->isSelesai()) {
            return back()->with('error', 'Pengadaan sudah selesai, item tidak bisa diedit.');
        }

        $validated = $request->validated();

        // Draft: ubah jumlah & keterangan item saja, stok tidak disentuh
        $barangMasuk->update([
            'jumlah' => $validated['jumlah'],
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        return redirect()
            ->route(staf_nama('pengadaan.show'), [$pengadaan->tanggal->toDateString(), $pengadaan])
            ->with('success', 'Jumlah item diperbarui.');
    }

    public function destroyItem(string $tanggal, Pengadaan $pengadaan, BarangMasuk $barangMasuk): RedirectResponse
    {
        abort_unless($pengadaan->tanggal->toDateString() === $tanggal, 404);

        if ($barangMasuk->pengadaan_id !== $pengadaan->id) {
            abort(404);
        }

        if ($pengadaan->isSelesai()) {
            return back()->with('error', 'Pengadaan sudah selesai, item tidak bisa dihapus.');
        }

        if ($pengadaan->barangMasuks()->count() <= 1) {
            return redirect()
                ->route(staf_nama('pengadaan.show'), [$pengadaan->tanggal->toDateString(), $pengadaan])
                ->with('error', 'Tidak bisa menghapus item terakhir. Hapus pengadaan ini dari halaman utama jika tidak dibutuhkan.');
        }

        // Draft: stok tidak pernah berubah — hapus baris saja
        $barangMasuk->delete();

        return redirect()
            ->route(staf_nama('pengadaan.show'), [$pengadaan->tanggal->toDateString(), $pengadaan])
            ->with('success', 'Item berhasil dihapus.');
    }

    public function parseExcel(ParsePengadaanExcelRequest $request): JsonResponse
    {
        $parsed = $this->parseBarangVolume($request->file('file'));

        if (isset($parsed['error'])) {
            return response()->json([
                'message' => $parsed['error'],
                'errors' => ['file' => [$parsed['error']]],
            ], 422);
        }

        if (empty($parsed['items']) && empty($parsed['gagal'])) {
            $message = 'Tidak ada baris valid ditemukan di file.';

            return response()->json([
                'message' => $message,
                'errors' => ['file' => [$message]],
            ], 422);
        }

        return response()->json([
            'message' => 'File berhasil dibaca.',
            'errors' => (object) [],
            'items' => $parsed['items'],
            'gagal' => $parsed['gagal'],
        ]);
    }

    /**
     * Baca file Excel dengan kolom "barang" (nama) dan "volume" (jumlah).
     * Baris header dicari, bukan diasumsikan selalu baris pertama.
     *
     * @return array{items?: array<int, array{barang_id: int, jumlah: int}>, gagal?: string[], error?: string}
     */
    private function parseBarangVolume(UploadedFile $file): array
    {
        $rows = Excel::toArray(new class implements ToArray
        {
            public function array(array $array): void {}
        }, $file)[0];

        if (empty($rows)) {
            return ['error' => 'File kosong atau tidak terbaca.'];
        }

        $header = $this->locateHeaderRow($rows);

        if ($header === null) {
            return ['error' => 'Kolom "barang" dan/atau "volume" tidak ditemukan di file. Pastikan baris header memuat kedua kolom tersebut.'];
        }

        [$headerRow, $barangIndex, $volumeIndex] = $header;

        $barangMap = [];
        $barangs = Barang::query()
            ->selectRaw('id, LOWER(TRIM(nama_barang)) AS kunci')
            ->orderBy('id')
            ->get();

        foreach ($barangs as $barang) {
            $barangMap[(string) $barang->kunci] ??= (int) $barang->id;
        }

        $items = [];
        $gagal = [];

        for ($i = $headerRow + 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            $namaBarang = trim((string) ($row[$barangIndex] ?? ''));
            $volume = (int) ($row[$volumeIndex] ?? 0);

            if ($namaBarang === '' || $volume <= 0) {
                continue;
            }

            $barangId = $barangMap[Str::lower(trim($namaBarang))] ?? null;

            if (! $barangId) {
                $gagal[] = $namaBarang;

                continue;
            }

            $items[] = [
                'barang_id' => $barangId,
                'jumlah' => $volume,
            ];
        }

        return ['items' => $items, 'gagal' => $gagal];
    }

    /**
     * Cari baris header di antara 20 baris pertama: baris yang memuat kolom
     * barang sekaligus kolom volume. Header bisa saja tidak di baris pertama
     * karena ada baris judul/di atasnya.
     *
     * @param  array<int, array<int, mixed>>  $rows
     * @return array{int, int, int}|null [baris, indexBarang, indexVolume]
     */
    private function locateHeaderRow(array $rows): ?array
    {
        $header = $this->locateExcelHeader($rows, [
            'barang' => ['barang', 'nama barang', 'nama_barang', 'nama'],
            'volume' => ['volume', 'jumlah', 'qty', 'kuantitas', 'jml'],
        ], ['barang', 'volume']);

        if ($header === null) {
            return null;
        }

        return [$header['row'], $header['columns']['barang'], $header['columns']['volume']];
    }

    public function importExcel(string $tanggal, Pengadaan $pengadaan, ImportPengadaanRequest $request): RedirectResponse
    {
        abort_unless($pengadaan->tanggal->toDateString() === $tanggal, 404);

        if ($pengadaan->isSelesai()) {
            return back()->with('error', 'Pengadaan sudah selesai, item tidak bisa diimport.');
        }

        $parsed = $this->parseBarangVolume($request->file('file'));

        if (isset($parsed['error'])) {
            return back()->withErrors(['file' => $parsed['error']]);
        }

        $gagal = $parsed['gagal'];

        $items = $this->pengadaanImport->gabung($parsed['items']);

        $redirect = redirect()->route(staf_nama('pengadaan.show'), [$tanggal, $pengadaan]);

        if (empty($items)) {
            return $redirect->with(
                'error',
                count($gagal).' barang tidak cocok dengan data yang telah terdaftar'
            );
        }

        $berhasil = $this->pengadaanImport->simpan($pengadaan, $items);

        if (count($gagal) > 0) {
            return $redirect->with(
                'warning',
                $berhasil.' baris berhasil ditambahkan. '.count($gagal).' barang tidak cocok dengan data yang telah terdaftar'
            );
        }

        return $redirect->with(
            'success',
            $berhasil.' baris berhasil ditambahkan ke draft pengadaan ini.'
        );
    }

    /**
     * Preview BAST di tab baru (PDF inline, tanpa menulis apa pun ke database).
     */
    public function bastPreview(string $tanggal, Pengadaan $pengadaan): SymfonyResponse
    {
        abort_unless($pengadaan->tanggal->toDateString() === $tanggal, 404);

        if (! $pengadaan->isSelesai()) {
            return back()->with('error', 'BAST hanya dibuat untuk pengadaan yang sudah selesai.');
        }

        return $this->pengadaanBastPdf->make($pengadaan)
            ->stream($this->pengadaanBastPdf->filename($pengadaan));
    }

    /**
     * Generate BAST: unduh PDF tanpa menulis apa pun ke database.
     */
    public function bast(string $tanggal, Pengadaan $pengadaan): SymfonyResponse
    {
        abort_unless($pengadaan->tanggal->toDateString() === $tanggal, 404);

        if (! $pengadaan->isSelesai()) {
            return back()->with('error', 'BAST hanya dibuat untuk pengadaan yang sudah selesai.');
        }

        return $this->pengadaanBastPdf->make($pengadaan)
            ->download($this->pengadaanBastPdf->filename($pengadaan));
    }
}
