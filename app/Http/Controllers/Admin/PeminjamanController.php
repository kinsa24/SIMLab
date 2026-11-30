<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\StokTidakMencukupiException;
use App\Http\Controllers\Concerns\SettlesPeminjamanHeader;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectPeminjamanRequest;
use App\Models\Admin\Barang;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\PeminjamanDetail;
use App\Services\StokBekasService;
use App\Services\StokKetersediaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PeminjamanController extends Controller
{
    use SettlesPeminjamanHeader;

    public function __construct(
        private readonly StokKetersediaan $stokKetersediaan,
        private readonly StokBekasService $stokBekasService,
    ) {}

    public function index(Request $request): Response
    {
        $peminjamans = Peminjaman::with('user', 'details.barang.satuan', 'details.barang.jenis')
            ->whereIn('status', ['menunggu', 'disetujui', 'dipinjam', 'menunggu_pengembalian'])
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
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
                'details as jumlah_dipinjam' => fn ($q) => $q->where('status', 'dipinjam'),
                'details as jumlah_selesai' => fn ($q) => $q->where('status', 'selesai'),
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/Peminjaman/Main/index', [
            'peminjamans' => $peminjamans->getCollection()->values(),
            'peminjamanMeta' => $this->paginatorMeta($peminjamans),
        ]);
    }

    public function riwayat(Request $request): Response
    {
        $riwayats = Peminjaman::with('user', 'details.barang.satuan', 'details.barang.jenis')
            ->where(fn ($q) => $q
                ->whereIn('status', ['selesai', 'ditolak'])
                // Pembatalan oleh admin (mis. peminjam tidak datang) ikut
                // masuk riwayat; pembatalan oleh peminjam sendiri tidak.
                ->orWhere(fn ($w) => $w
                    ->where('status', 'dibatalkan')
                    ->whereNotNull('catatan_pembatalan')))
            ->when(
                $request->query('q'),
                fn ($q, $search) => $q->whereHas(
                    'user',
                    fn ($m) => $m->where(fn ($w) => $w
                        ->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('identifier', 'like', "%{$search}%"))
                )
            )
            ->withCount('details as jumlah_item')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/Peminjaman/Riwayat/Riwayat', [
            'riwayats' => $riwayats->getCollection()->values(),
            'riwayatMeta' => $this->paginatorMeta($riwayats),
        ]);
    }

    /**
     * Kirim file pendukung (PDF) langsung ke admin. File tersimpan di disk
     * privat sehingga tidak bisa diakses lewat URL /storage.
     */
    public function filePendukung(Peminjaman $peminjaman)
    {
        if (! $peminjaman->file_pendukung || ! Storage::disk('local')->exists($peminjaman->file_pendukung)) {
            abort(404);
        }

        return Storage::disk('local')->response($peminjaman->file_pendukung);
    }

    public function destroy(Peminjaman $peminjaman): RedirectResponse
    {
        // Hanya riwayat yang sudah final yang boleh dihapus. Peminjaman yang masih
        // berjalan (misalnya "dipinjam") tidak boleh hilang agar stok dan hitungan
        // alat yang sedang dipinjam tidak rusak.
        if (! in_array($peminjaman->status, ['selesai', 'ditolak', 'dibatalkan'], true)) {
            return back()->with(
                'warning',
                'Hanya riwayat yang selesai, ditolak, atau dibatalkan yang bisa dihapus.'
            );
        }

        $peminjaman->delete();

        // back() mempertahankan ?page dan ?q dari halaman Riwayat
        return back()->with('success', 'Riwayat peminjaman berhasil dihapus.');
    }

    public function approve(Peminjaman $peminjaman): RedirectResponse
    {
        $barangIds = [];

        try {
            $hasil = DB::transaction(function () use ($peminjaman, &$barangIds) {
                // Kunci header dulu (urutan lock seragam).
                $header = Peminjaman::whereKey($peminjaman->id)
                    ->lockForUpdate()
                    ->first();

                if (! $header || $header->status !== 'menunggu') {
                    return 'sudah_diproses';
                }

                // Pengajuan yang tanggal pinjamnya sudah lewat tidak boleh
                // disetujui; peminjam harus mengubah tanggalnya lebih dulu.
                if ($header->tanggal_pinjam->lt(today())) {
                    return 'tanggal_lewat';
                }

                $details = $peminjaman->details()
                    ->where('status', 'menunggu')
                    ->orderBy('barang_id')
                    ->lockForUpdate()
                    ->get();

                if ($details->isNotEmpty()) {
                    // Kunci semua barang terkait lebih dulu, urut id, supaya
                    // dua approval paralel untuk barang yang sama mengantre.
                    $barangIds = $details->pluck('barang_id')
                        ->map(fn ($id) => (int) $id)
                        ->unique()
                        ->sort()
                        ->values()
                        ->all();

                    $barangMap = Barang::query()
                        ->with('jenis')
                        ->whereIn('id', $barangIds)
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');

                    // Hitung pesanan lain setelah lock didapat, agar approval
                    // yang berjalan bersamaan melihat reservasi terbaru.
                    $dipesanSistem = $this->stokKetersediaan->dipesanMap($barangIds);
                    $dipesanBekas = $this->stokKetersediaan->dipesanBekasMap($barangIds);
                    $stokBekas = $this->stokBekasService->mapJumlah($barangIds);

                    // Gabungkan per barang bila satu pengajuan punya baris ganda.
                    $diminta = $details
                        ->groupBy('barang_id')
                        ->map(fn ($rows) => (int) $rows->sum('jumlah'));

                    foreach ($diminta as $barangId => $jumlah) {
                        $barang = $barangMap->get($barangId);

                        if ($barang === null) {
                            throw new StokTidakMencukupiException('Barang pada pengajuan tidak ditemukan.');
                        }

                        // Praktikum/Workshop: stok sistem dulu. Penelitian: stok bekas dulu.
                        [$dariSistem, $dariBekas] = $this->bagiAlokasi(
                            $barang,
                            (int) $jumlah,
                            (int) ($dipesanSistem[$barangId] ?? 0),
                            (int) ($dipesanBekas[$barangId] ?? 0),
                            (int) ($stokBekas[$barangId] ?? 0),
                            (string) $peminjaman->tujuan,
                        );

                        $this->simpanPembagian(
                            $details->where('barang_id', $barangId),
                            $dariSistem,
                            $dariBekas,
                        );
                    }
                }

                // Klaim atomik: hanya "menunggu" yang boleh menjadi "disetujui".
                Peminjaman::whereKey($peminjaman->id)
                    ->where('status', 'menunggu')
                    ->update([
                        'status' => 'disetujui',
                        'admin_id' => Auth::guard('admin')->id(),
                        'updated_at' => now(),
                    ]);

                return 'ok';
            }, 3);
        } catch (StokTidakMencukupiException $e) {
            return $this->kembaliAtauIndex()->with('error', $e->getMessage());
        }

        if ($hasil === 'sudah_diproses') {
            return $this->kembaliAtauIndex()
                ->with('error', 'Pengajuan sudah diproses sebelumnya.');
        }

        if ($hasil === 'tanggal_lewat') {
            return $this->kembaliAtauIndex()
                ->with('error', 'Tanggal pinjam sudah lewat. Minta peminjam mengubah tanggal peminjaman terlebih dahulu.');
        }

        // Reservasi berubah → kirim stok terbaru (stok fisik tetap, dipesan naik).
        safeBroadcastStok($barangIds);

        // Jejak audit "Diverifikasi oleh ..." (aksi query-builder tidak
        // memicu observer model).
        catatAudit('peminjamans', $peminjaman->id, 'verifikasi', 'disetujui');

        // Query-builder update tidak memicu observer model, jadi broadcast
        // dilakukan manual agar layar perangkat lain ikut segar.
        safeBroadcastTransactions('Peminjaman', 'updated');
        safeBroadcastStatusPeminjaman(
            (int) $peminjaman->id,
            (string) $peminjaman->user_type,
            (int) $peminjaman->user_id,
            'disetujui',
        );

        return $this->kembaliAtauIndex()
            ->with('success', 'Pengajuan disetujui, silakan serahkan barangnya.');
    }

    /**
     * Lepas reservasi stok: kembalikan pengajuan yang sudah disetujui ke
     * "menunggu" selama belum ada item yang diserahkan.
     */
    public function batalkanPersetujuan(Peminjaman $peminjaman): RedirectResponse
    {
        $barangIds = [];

        $hasil = DB::transaction(function () use ($peminjaman, &$barangIds) {
            $header = Peminjaman::whereKey($peminjaman->id)
                ->lockForUpdate()
                ->first();

            if (! $header) {
                return 'tidak_bisa';
            }

            // Bila sudah ada item yang diserahkan, stok sudah berkurang dan
            // pembatalan harus lewat alur pengembalian, bukan di sini. Cek ini
            // didahulukan karena setelah penyerahan header sudah berstatus
            // "dipinjam", bukan "disetujui".
            $adaDiserahkan = $peminjaman->details()
                ->where('status', '!=', 'menunggu')
                ->exists();

            if ($adaDiserahkan) {
                return 'sudah_diserahkan';
            }

            if ($header->status !== 'disetujui') {
                return 'tidak_bisa';
            }

            $barangIds = $peminjaman->details()
                ->pluck('barang_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            // Lepas pembagian alokasi. Reservasi stok dihitung dari kolom ini,
            // jadi mengosongkannya otomatis membebaskan porsi sistem & bekas.
            PeminjamanDetail::where('peminjaman_id', $peminjaman->id)
                ->where('status', 'menunggu')
                ->update([
                    'jumlah_dari_stok_sistem' => 0,
                    'jumlah_dari_stok_bekas' => 0,
                    'updated_at' => now(),
                ]);

            Peminjaman::whereKey($peminjaman->id)
                ->where('status', 'disetujui')
                ->update([
                    'status' => 'menunggu',
                    'admin_id' => null,
                    'updated_at' => now(),
                ]);

            return 'ok';
        }, 3);

        if ($hasil === 'tidak_bisa') {
            return $this->kembaliAtauIndex()
                ->with('error', 'Hanya pengajuan yang sudah disetujui yang bisa dibatalkan persetujuannya.');
        }

        if ($hasil === 'sudah_diserahkan') {
            return $this->kembaliAtauIndex()
                ->with('error', 'Barang sudah diserahkan. Gunakan alur pengembalian untuk mengembalikan stok.');
        }

        safeBroadcastStok($barangIds);
        safeBroadcastTransactions('Peminjaman', 'updated');
        safeBroadcastStatusPeminjaman(
            (int) $peminjaman->id,
            (string) $peminjaman->user_type,
            (int) $peminjaman->user_id,
            'menunggu',
        );

        return $this->kembaliAtauIndex()
            ->with('success', 'Persetujuan dibatalkan. Stok yang tadinya dipesan sudah dilepas.');
    }

    /**
     * Batalkan pengajuan yang sudah disetujui tetapi barangnya belum diserahkan,
     * misalnya karena peminjam tidak datang mengambil barang.
     *
     * Reservasi stok dihitung dari status header, jadi mengubahnya menjadi
     * "dibatalkan" otomatis melepas porsi yang tadinya dipesan. Catatan
     * pembatalan diisi sistem, bukan oleh admin.
     */
    public function batalkan(Peminjaman $peminjaman): RedirectResponse
    {
        $barangIds = [];

        $hasil = DB::transaction(function () use ($peminjaman, &$barangIds) {
            // Kunci header dulu (urutan lock seragam dengan aksi lain).
            $header = Peminjaman::whereKey($peminjaman->id)
                ->lockForUpdate()
                ->first();

            if (! $header) {
                return 'tidak_bisa';
            }

            // Bila sudah ada item yang diserahkan, stok fisik sudah berkurang dan
            // pembatalan harus lewat alur pengembalian. Cek ini didahulukan agar
            // pengajuan yang sudah "dipinjam" memberi pesan yang tepat.
            $adaDiserahkan = $peminjaman->details()
                ->where('status', '!=', 'menunggu')
                ->exists();

            if ($adaDiserahkan) {
                return 'sudah_diserahkan';
            }

            if ($header->status !== 'disetujui') {
                return 'tidak_bisa';
            }

            $barangIds = $peminjaman->details()
                ->pluck('barang_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            $catatan = $header->tanggal_pinjam->lt(today())
                ? 'Barang tidak diambil sampai tanggal pengambilan lewat.'
                : 'Pengajuan dibatalkan sebelum tanggal pengambilan.';

            // Lepas pembagian alokasi supaya reservasi stok ikut kosong.
            PeminjamanDetail::where('peminjaman_id', $peminjaman->id)
                ->where('status', 'menunggu')
                ->update([
                    'status' => 'dibatalkan',
                    'jumlah_dari_stok_sistem' => 0,
                    'jumlah_dari_stok_bekas' => 0,
                    'updated_at' => now(),
                ]);

            // Klaim atomik: hanya "disetujui" yang boleh menjadi "dibatalkan".
            Peminjaman::whereKey($peminjaman->id)
                ->where('status', 'disetujui')
                ->update([
                    'status' => 'dibatalkan',
                    'catatan_pembatalan' => $catatan,
                    'updated_at' => now(),
                ]);

            return 'ok';
        }, 3);

        if ($hasil === 'tidak_bisa') {
            return $this->kembaliAtauIndex()
                ->with('error', 'Hanya pengajuan yang sudah disetujui yang bisa dibatalkan.');
        }

        if ($hasil === 'sudah_diserahkan') {
            return $this->kembaliAtauIndex()
                ->with('error', 'Barang sudah diserahkan. Gunakan alur pengembalian untuk mengembalikan stok.');
        }

        safeBroadcastStok($barangIds);
        safeBroadcastTransactions('Peminjaman', 'updated');
        safeBroadcastStatusPeminjaman(
            (int) $peminjaman->id,
            (string) $peminjaman->user_type,
            (int) $peminjaman->user_id,
            'dibatalkan',
        );

        catatAudit('peminjamans', $peminjaman->id, 'verifikasi', 'dibatalkan');

        return $this->kembaliAtauIndex()
            ->with('success', 'Pengajuan dibatalkan.');
    }

    public function reject(RejectPeminjamanRequest $request, Peminjaman $peminjaman): RedirectResponse
    {
        $validated = $request->validated();

        // Klaim atomik yang sama dengan approve(): hanya "menunggu" yang boleh
        // ditolak; klik ganda / dua admin tidak menimpa catatan & admin_id.
        $berubah = Peminjaman::whereKey($peminjaman->id)
            ->where('status', 'menunggu')
            ->update([
                'status' => 'ditolak',
                'catatan_penolakan' => $validated['catatan_penolakan'],
                'admin_id' => Auth::guard('admin')->id(),
                'updated_at' => now(),
            ]);

        if ($berubah === 0) {
            return $this->kembaliAtauIndex()
                ->with('error', 'Pengajuan sudah diproses sebelumnya.');
        }

        // Pengajuan "menunggu" belum memesan stok, tetapi broadcast ini tetap
        // menjaga angka tersedia di layar lain konsisten.
        safeBroadcastStok($peminjaman->details()->pluck('barang_id')->all());

        catatAudit('peminjamans', $peminjaman->id, 'verifikasi', 'ditolak');

        safeBroadcastTransactions('Peminjaman', 'updated');
        safeBroadcastStatusPeminjaman(
            (int) $peminjaman->id,
            (string) $peminjaman->user_type,
            (int) $peminjaman->user_id,
            'ditolak',
        );

        return $this->kembaliAtauIndex()
            ->with('success', 'Pengajuan ditolak.');
    }

    /**
     * Serahkan seluruh item pengajuan yang masih menunggu sekaligus.
     *
     * Urutan lock: header → details → barang (diurutkan menurut barang_id).
     * Klaim atomik per detail sebelum mengurangi stok; stok dicek dulu dan
     * bila tidak mencukupi transaksi di-rollback dengan pesan yang jelas.
     */
    public function serahkan(Peminjaman $peminjaman): RedirectResponse
    {
        $statusLama = $peminjaman->status;
        $barangIds = [];

        try {
            $hasil = DB::transaction(function () use ($peminjaman, &$barangIds) {
                // Kunci header dulu (urutan lock seragam).
                $header = Peminjaman::whereKey($peminjaman->id)
                    ->lockForUpdate()
                    ->first();

                if (! in_array($header->status, ['disetujui', 'dipinjam'])) {
                    return 'tidak_disetujui';
                }

                // Kunci details yang masih menunggu, urutkan menurut barang_id
                // agar urutan lock barang konsisten antar request.
                $details = $peminjaman->details()
                    ->with('barang.jenis')
                    ->where('status', 'menunggu')
                    ->lockForUpdate()
                    ->get()
                    ->sortBy('barang_id')
                    ->values();

                if ($details->isEmpty()) {
                    return 'kosong';
                }

                $adaDiklaim = false;
                $hasDipinjam = false;

                foreach ($details as $detail) {
                    $wajibDikembalikan = $detail->barang->jenis?->wajib_dikembalikan ?? true;

                    // Porsi sistem & bekas ditetapkan saat approve. Data lama
                    // (0/0) dianggap seluruhnya dari stok sistem.
                    [$dariSistem, $dariBekas] = $this->pembagianSaatSerah($detail, $wajibDikembalikan);

                    // Klaim atomik: hanya baris yang masih "menunggu" yang boleh berubah.
                    $diklaim = PeminjamanDetail::whereKey($detail->id)
                        ->where('status', 'menunggu')
                        ->update([
                            'status' => $wajibDikembalikan ? 'dipinjam' : 'selesai',
                            'tanggal_serah' => now()->toDateString(),
                            'jumlah_dari_stok_sistem' => $dariSistem,
                            'jumlah_dari_stok_bekas' => $dariBekas,
                            'updated_at' => now(),
                        ]);

                    if ($diklaim === 0) {
                        continue;
                    }

                    $adaDiklaim = true;

                    // Kunci barang sebelum memotong stok fisiknya.
                    $barang = Barang::whereKey($detail->barang_id)
                        ->lockForUpdate()
                        ->first();

                    if ($barang === null) {
                        throw new StokTidakMencukupiException('Barang pada pengajuan tidak ditemukan.');
                    }

                    if ($dariSistem > 0) {
                        if ($barang->stok < $dariSistem) {
                            throw new StokTidakMencukupiException(
                                "Stok {$barang->nama_barang} tidak mencukupi (tersedia {$barang->stok}, dibutuhkan {$dariSistem})."
                            );
                        }

                        Barang::whereKey($detail->barang_id)
                            ->update([
                                'stok' => DB::raw("stok - {$dariSistem}"),
                                'updated_at' => now(),
                            ]);
                    }

                    if ($dariBekas > 0) {
                        $this->stokBekasService->kurangi($barang, $dariBekas);
                    }

                    $barangIds[] = (int) $detail->barang_id;

                    if ($wajibDikembalikan) {
                        $hasDipinjam = true;
                    }
                }

                if (! $adaDiklaim) {
                    return 'kosong';
                }

                if ($hasDipinjam) {
                    Peminjaman::whereKey($peminjaman->id)
                        ->whereIn('status', ['disetujui', 'dipinjam'])
                        ->update([
                            'status' => 'dipinjam',
                            'updated_at' => now(),
                        ]);
                } else {
                    $this->settleHeaderIfComplete($peminjaman);
                }

                return 'ok';
            }, 3);
        } catch (StokTidakMencukupiException $e) {
            return $this->kembaliAtauIndex()
                ->with('error', $e->getMessage());
        }

        if ($hasil === 'tidak_disetujui') {
            return $this->kembaliAtauIndex()
                ->with('error', 'Pengajuan harus disetujui terlebih dahulu.');
        }

        if ($hasil === 'kosong') {
            return $this->kembaliAtauIndex()
                ->with('error', 'Tidak ada item yang menunggu untuk diserahkan.');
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

        safeBroadcastTransactions('Barang', 'updated');

        catatAudit('peminjamans', $peminjaman->id, 'verifikasi', 'diserahkan');

        return $this->kembaliAtauIndex()
            ->with('success', 'Semua barang berhasil diserahkan.');
    }

    /**
     * Bagi permintaan menjadi porsi stok sistem dan stok bekas.
     *
     * Praktikum: alat diambil dari stok sistem lebih dulu, kekurangannya dari
     * stok bekas. Penelitian: urutannya dibalik, stok bekas lebih dulu lalu
     * stok sistem. Workshop mengikuti Praktikum (stok sistem dulu). Bahan tidak
     * punya stok bekas sehingga selalu dari sistem.
     *
     * @return array{0: int, 1: int}  [dari sistem, dari bekas]
     */
    private function bagiAlokasi(
        Barang $barang,
        int $diminta,
        int $dipesanSistem,
        int $dipesanBekas,
        int $stokBekas,
        string $tujuan,
    ): array {
        $tersediaSistem = max(0, (int) $barang->stok - $dipesanSistem);

        if (! $this->stokBekasService->isAlat($barang)) {
            if ($diminta > $tersediaSistem) {
                throw new StokTidakMencukupiException(
                    "Stok {$barang->nama_barang} tidak mencukupi untuk disetujui (tersedia {$tersediaSistem}, diminta {$diminta})."
                );
            }

            return [$diminta, 0];
        }

        $tersediaBekas = max(0, $stokBekas - $dipesanBekas);

        if ($diminta > $tersediaSistem + $tersediaBekas) {
            // Barang yang belum pernah punya stok bekas tetap memakai pesan lama
            // agar perilaku yang sudah dikenal tidak berubah.
            $pesan = $stokBekas <= 0
                ? "Stok {$barang->nama_barang} tidak mencukupi untuk disetujui (tersedia {$tersediaSistem}, diminta {$diminta})."
                : "Stok {$barang->nama_barang} tidak mencukupi untuk disetujui (stok baru tersedia {$tersediaSistem}, stok sisa pakai tersedia {$tersediaBekas}, diminta {$diminta}).";

            throw new StokTidakMencukupiException($pesan);
        }

        if ($tujuan === 'penelitian') {
            $dariBekas = min($diminta, $tersediaBekas);

            return [$diminta - $dariBekas, $dariBekas];
        }

        $dariSistem = min($diminta, $tersediaSistem);

        return [$dariSistem, $diminta - $dariSistem];
    }

    /**
     * Simpan pembagian ke setiap baris detail milik satu barang.
     *
     * Bila satu barang muncul di beberapa baris, porsi dibagikan berurutan
     * menurut id detail sehingga totalnya tetap sama.
     *
     * @param  Collection<int, PeminjamanDetail>  $details
     */
    private function simpanPembagian(Collection $details, int $dariSistem, int $dariBekas): void
    {
        $sisaSistem = $dariSistem;
        $sisaBekas = $dariBekas;

        foreach ($details->sortBy('id') as $detail) {
            $jumlah = (int) $detail->jumlah;

            $bagianSistem = min($jumlah, $sisaSistem);
            $sisaSistem -= $bagianSistem;

            $bagianBekas = min($jumlah - $bagianSistem, $sisaBekas);
            $sisaBekas -= $bagianBekas;

            $detail->update([
                'jumlah_dari_stok_sistem' => $bagianSistem,
                'jumlah_dari_stok_bekas' => $bagianBekas,
            ]);
        }
    }

    /**
     * Porsi yang harus dipotong saat barang diserahkan.
     *
     * @return array{0: int, 1: int}  [dari sistem, dari bekas]
     */
    private function pembagianSaatSerah(PeminjamanDetail $detail, bool $wajibDikembalikan): array
    {
        $jumlah = (int) $detail->jumlah;
        $dariSistem = (int) $detail->jumlah_dari_stok_sistem;
        $dariBekas = (int) $detail->jumlah_dari_stok_bekas;

        // Bahan dan data lama (split 0/0): seluruh unit dari stok sistem.
        if (! $wajibDikembalikan || ($dariSistem === 0 && $dariBekas === 0)) {
            return [$jumlah, 0];
        }

        // Jaga-jaga bila pembagian tidak konsisten dengan jumlah: jangan
        // sampai stok fisik minus; perlakukan sebagai stok sistem.
        if ($dariSistem + $dariBekas !== $jumlah) {
            return [$jumlah, 0];
        }

        return [$dariSistem, $dariBekas];
    }

    /**
     * Setelah aksi approve/reject/serahkan: kembali ke halaman asal bila dipicu dari
     * daftar Peminjaman (query ?q, ?status, ?page selamat); dari halaman lain
     * (mis. Riwayat) arahkan ke daftar seperti biasa.
     */
    protected function kembaliAtauIndex(): RedirectResponse
    {
        $previous = rtrim((string) parse_url(url()->previous(), PHP_URL_PATH), '/');
        $daftar = rtrim((string) parse_url(staf_route('peminjaman.index'), PHP_URL_PATH), '/');

        return $previous === $daftar
            ? back()
            : redirect()->route(staf_nama('peminjaman.index'));
    }
}
