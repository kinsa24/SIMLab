<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStokOpnameRequest;
use App\Http\Requests\Admin\UpdateStokOpnameRequest;
use App\Models\Admin\Barang;
use App\Models\Admin\Pengadaan;
use App\Models\Admin\StokOpname;
use App\Models\Admin\StokOpnameItem;
use App\Models\Admin\StokOpnameKegiatan;
use App\Services\LaporanOpnameService;
use App\Services\StokBekasService;
use App\Services\StokKetersediaan;
use App\Services\StokOpnameSupport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StokOpnameController extends Controller
{
    public function __construct(
        private readonly StokOpnameSupport $support,
        private readonly StokKetersediaan $stokKetersediaan,
        private readonly StokBekasService $stokBekasService,
        private readonly LaporanOpnameService $laporanOpname,
    ) {}

    public function store(StoreStokOpnameRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $terpinjamMap = $this->support->terpinjamMap();
        $finalize = (bool) $validated['finalize'];

        /** @var array<int, array{barang_id: int, stok_fisik: int, stok_bekas_fisik?: int|null, keterangan?: string|null, keterangan_bekas?: string|null}> $validatedItems */
        $validatedItems = $validated['items'];

        /** @var StokOpnameKegiatan|null $kegiatan */
        $kegiatan = null;

        DB::transaction(function () use ($validated, $validatedItems, $terpinjamMap, $finalize, &$kegiatan) {
            $kegiatan = $this->resolveKegiatan($validated);

            $this->pastikanKegiatanBisaDiopname($kegiatan);

            // Satu identitas = satu baris per laboratorium.
            $labId = $validated['laboratorium_id'] ?? null;

            if ($labId && $kegiatan->opnames()->where('laboratorium_id', $labId)->exists()) {
                throw ValidationException::withMessages([
                    'laboratorium_id' => 'Laboratorium ini sudah memiliki opname pada kegiatan tersebut.',
                ]);
            }

            $opname = StokOpname::create([
                'kegiatan_id' => $kegiatan->id,
                'tanggal_opname' => $validated['tanggal_opname'],
                'status' => $finalize ? 'selesai' : 'berjalan',
                'laboratorium_id' => $validated['laboratorium_id'] ?? null,
                'admin_id' => Auth::guard('admin')->id(),
            ]);

            $barangMap = Barang::with('jenis')
                ->whereIn('id', array_column($validatedItems, 'barang_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Snapshot stok bekas diambil setelah barang dikunci agar tidak
            // berubah di tengah transaksi.
            $stokBekasMap = $this->stokBekasService->mapJumlahTerkunci($barangMap->keys()->all());

            $stokBaru = [];

            foreach ($validatedItems as $item) {
                $barang = $barangMap->get($item['barang_id']);
                $isAlat = $barang !== null && $this->stokBekasService->isAlat($barang);

                $bekasSistem = $isAlat ? (int) ($stokBekasMap[$item['barang_id']] ?? 0) : null;
                $bekasFisik = $isAlat
                    ? (int) ($item['stok_bekas_fisik'] ?? $bekasSistem)
                    : null;

                $opname->items()->create([
                    'barang_id' => $item['barang_id'],
                    'stok_sistem' => $barang?->stok ?? 0,
                    'terpinjam' => $terpinjamMap[$item['barang_id']] ?? 0,
                    'stok_fisik' => $item['stok_fisik'],
                    'stok_bekas_sistem' => $bekasSistem,
                    'stok_bekas_fisik' => $bekasFisik,
                    'selisih_bekas' => $isAlat && $bekasSistem !== null && $bekasFisik !== null
                        ? $bekasFisik - $bekasSistem
                        : null,
                    'keterangan' => $item['keterangan'] ?? null,
                    'keterangan_bekas' => $item['keterangan_bekas'] ?? null,
                ]);

                if ($finalize && $barang) {
                    $stokBaru[$item['barang_id']] = (int) $item['stok_fisik'];

                    if ($isAlat && $bekasFisik !== null) {
                        $this->stokBekasService->sesuaikan($barang, $bekasFisik);
                    }
                }
            }

            if ($stokBaru !== []) {
                $this->support->perbaruiStokMassal($stokBaru);
            }
        });

        if ($finalize) {
            safeBroadcastTransactions('Barang', 'updated');

            // Setelah stok diperbarui, cek apakah semua laboratorium sasaran
            // sudah final. Jika ya, laporan untuk sumber + periode ini dikunci
            // permanen memakai stok final saat ini.
            if ($kegiatan !== null) {
                $this->laporanOpname->finalisasiJikaLengkap($kegiatan);
            }
        }

        return redirect()
            ->route(staf_nama('stok-opname.kegiatan'), $kegiatan)
            ->with('success', $finalize
                ? 'Hasil opname difinalisasi, stok baru dan stok bekas disesuaikan otomatis.'
                : 'Progress opname disimpan, opname belum final.');
    }

    /**
     * Cari identitas kegiatan untuk opname baru.
     * - Bila form dikirim dari halaman identitas, pakai identitas itu.
     * - Selain itu pakai/buat identitas untuk kombinasi sumber + periode + tanggal.
     */
    private function resolveKegiatan(array $validated): StokOpnameKegiatan
    {
        if (! empty($validated['kegiatan_id'])) {
            return StokOpnameKegiatan::findOrFail($validated['kegiatan_id']);
        }

        $sumber = $validated['sumber'] ?? null;
        $sumber = $sumber === '' ? null : $sumber;
        $periode = $validated['periode'] ?? null;
        $periode = $periode === '' ? null : $periode;
        $tanggalOpname = Carbon::parse($validated['tanggal_opname']);

        // Satu sumber + periode hanya punya satu identitas. Cari identitas
        // terbaru lebih dulu supaya request tanpa kegiatan_id tidak bisa
        // membuat identitas baru (dan melewati kunci laporan) hanya karena
        // tanggal opname berbeda.
        $kegiatan = StokOpnameKegiatan::query()
            ->where('sumber', $sumber)
            ->where('periode', $periode)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->first();

        if ($kegiatan !== null) {
            return $kegiatan;
        }

        return StokOpnameKegiatan::firstOrCreate(
            [
                'sumber' => $sumber,
                'periode' => $periode,
                'tanggal' => $tanggalOpname->toDateTimeString(),
            ],
            [
                'nama' => StokOpnameKegiatan::namaUntuk($sumber, $periode, $tanggalOpname),
                'admin_id' => Auth::guard('admin')->id(),
            ],
        );
    }

    /**
     * Opname hanya boleh dilakukan setelah pengadaan untuk periode tersebut
     * selesai, dan tidak boleh menambah laboratorium ke kegiatan yang sudah
     * final.
     */
    private function pastikanKegiatanBisaDiopname(StokOpnameKegiatan $kegiatan): void
    {
        if ($kegiatan->laporanTerkunci()) {
            throw ValidationException::withMessages([
                'kegiatan_id' => 'Kegiatan opname sudah final dan tidak bisa diopname lagi.',
            ]);
        }

        // Identitas lama tanpa periode dilewatkan agar data historis tetap
        // bisa ditambah laboratorium baru.
        if (blank($kegiatan->periode)) {
            return;
        }

        $pengadaanSelesai = Pengadaan::query()
            ->where('status', Pengadaan::STATUS_SELESAI)
            ->where('periode', $kegiatan->periode)
            ->when(
                $kegiatan->sumber === null,
                fn ($query) => $query->whereNull('sumber'),
                fn ($query) => $query->where('sumber', $kegiatan->sumber),
            )
            ->exists();

        if (! $pengadaanSelesai) {
            throw ValidationException::withMessages([
                'sumber' => 'Opname hanya bisa dilakukan setelah pengadaan untuk periode ini selesai.',
            ]);
        }
    }

    /**
     * Perbarui stok fisik opname yang masih berstatus "berjalan".
     * Tidak mengubah stok master barang.
     * (Status "selesai" sudah ditolak di UpdateStokOpnameRequest::authorize)
     */
    public function update(UpdateStokOpnameRequest $request, string $tanggal, StokOpname $stokOpname): RedirectResponse
    {
        abort_unless($stokOpname->tanggal_opname->toDateString() === $tanggal, 404);

        $validated = $request->validated();
        $tanggalBaru = $validated['tanggal_opname'] ?? $stokOpname->tanggal_opname;

        DB::transaction(function () use ($validated, $stokOpname, $tanggalBaru) {
            $stokOpname->update(['tanggal_opname' => $tanggalBaru]);

            $details = StokOpnameItem::query()
                ->with('barang.jenis')
                ->where('stok_opname_id', $stokOpname->id)
                ->whereIn('id', array_column($validated['items'], 'id'))
                ->get()
                ->keyBy('id');

            foreach ($validated['items'] as $item) {
                /** @var StokOpnameItem|null $detail */
                $detail = $details->get($item['id']);

                if (! $detail) {
                    continue;
                }

                $detail->stok_fisik = $item['stok_fisik'];
                $detail->keterangan = $item['keterangan'] ?? null;
                $detail->keterangan_bekas = $item['keterangan_bekas'] ?? null;

                // Draft lama belum punya snapshot bekas; lengkapi sekali saat
                // diedit supaya tab Bekas dan finalisasi tetap berjalan.
                if ($this->stokBekasService->isAlat($detail->barang)) {
                    if ($detail->stok_bekas_sistem === null) {
                        $detail->stok_bekas_sistem = $this->stokBekasService->jumlah($detail->barang);
                    }

                    if (array_key_exists('stok_bekas_fisik', $item)) {
                        $detail->stok_bekas_fisik = (int) $item['stok_bekas_fisik'];
                    } elseif ($detail->stok_bekas_fisik === null) {
                        $detail->stok_bekas_fisik = (int) $detail->stok_bekas_sistem;
                    }

                    $detail->selisih_bekas = (int) $detail->stok_bekas_fisik - (int) $detail->stok_bekas_sistem;
                }

                $detail->save();
            }
        });

        return redirect()
            ->route(staf_nama('stok-opname.show'), [$stokOpname->tanggal_opname->toDateString(), $stokOpname])
            ->with('success', 'Progress opname disimpan.');
    }

    /**
     * Finalisasi opname "berjalan": tandai selesai + sesuaikan stok master barang
     * mengikuti stok fisik, dalam satu transaksi database.
     *
     * Finalisasi ditolak bila stok barang sudah berubah sejak snapshot opname
     * dibuat. Tanpa penjagaan ini, stok fisik lama bisa menimpa barang masuk
     * atau pemakaian yang terjadi setelah opname dimulai.
     */
    public function selesai(string $tanggal, StokOpname $stokOpname): RedirectResponse
    {
        abort_unless($stokOpname->tanggal_opname->toDateString() === $tanggal, 404);
        abort_if($stokOpname->status === 'selesai', 403, 'Opname sudah selesai.');

        $error = DB::transaction(function () use ($stokOpname): ?string {
            $opname = StokOpname::query()
                ->whereKey($stokOpname->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($opname->status === 'selesai', 403, 'Opname sudah selesai.');

            $items = $opname->items()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                return 'Opname tidak memiliki item untuk difinalisasi.';
            }

            $barangMap = Barang::query()
                ->whereIn('id', $items->pluck('barang_id')->unique()->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $berubah = [];

            foreach ($items as $item) {
                $barang = $barangMap->get($item->barang_id);

                if (! $barang) {
                    continue;
                }

                if ((int) $barang->stok !== (int) $item->stok_sistem) {
                    $berubah[] = "{$barang->nama_barang} (sistem {$item->stok_sistem}, sekarang {$barang->stok})";
                }
            }

            if ($berubah !== []) {
                $contoh = implode(', ', array_slice($berubah, 0, 3));
                $sisa = count($berubah) - 3;
                $sisaLabel = $sisa > 0 ? " dan {$sisa} barang lain" : '';

                return "Stok berubah sejak opname dibuat: {$contoh}{$sisaLabel}. Perbarui hasil opname atau buat opname baru sebelum finalisasi.";
            }

            // Snapshot stok bekas juga harus sama dengan saldo saat ini.
            // Baris bekas dikunci setelah barang (urutan lock seragam).
            $stokBekasTerkunci = $this->stokBekasService->mapJumlahTerkunci($barangMap->keys()->all());
            $bekasBerubah = [];

            foreach ($items as $item) {
                if ($item->stok_bekas_sistem === null) {
                    continue;
                }

                $sekarang = (int) ($stokBekasTerkunci[$item->barang_id] ?? 0);

                if ($sekarang !== (int) $item->stok_bekas_sistem) {
                    $nama = $barangMap->get($item->barang_id)?->nama_barang ?? "Barang #{$item->barang_id}";
                    $bekasBerubah[] = "{$nama} (sistem {$item->stok_bekas_sistem}, sekarang {$sekarang})";
                }
            }

            if ($bekasBerubah !== []) {
                $contoh = implode(', ', array_slice($bekasBerubah, 0, 3));
                $sisa = count($bekasBerubah) - 3;
                $sisaLabel = $sisa > 0 ? " dan {$sisa} barang lain" : '';

                return "Stok bekas berubah sejak opname dibuat: {$contoh}{$sisaLabel}. Perbarui hasil opname atau buat opname baru sebelum finalisasi.";
            }

            // Barang yang sudah dialokasikan ke peminjaman disetujui tetapi
            // belum diserahkan masih berada di rak. Stok fisik hasil hitung
            // tidak boleh lebih kecil dari jumlah yang sudah dijanjikan itu.
            $dipesan = $this->stokKetersediaan->dipesanMap($barangMap->keys()->all());
            $kurang = [];

            foreach ($items as $item) {
                $jumlahDipesan = (int) ($dipesan[$item->barang_id] ?? 0);

                if ((int) $item->stok_fisik < $jumlahDipesan) {
                    $nama = $barangMap->get($item->barang_id)?->nama_barang ?? "Barang #{$item->barang_id}";
                    $kurang[] = "{$nama} (fisik {$item->stok_fisik}, dialokasikan {$jumlahDipesan})";
                }
            }

            if ($kurang !== []) {
                $contoh = implode(', ', array_slice($kurang, 0, 3));
                $sisa = count($kurang) - 3;
                $sisaLabel = $sisa > 0 ? " dan {$sisa} barang lain" : '';

                return "Stok fisik lebih kecil dari yang sudah dialokasikan ke peminjaman disetujui: {$contoh}{$sisaLabel}. Selesaikan atau tolak peminjaman tersebut sebelum finalisasi.";
            }

            // Porsi stok bekas yang sudah dialokasikan tidak boleh melebihi
            // hasil hitung fisik bekas.
            $dipesanBekas = $this->stokKetersediaan->dipesanBekasMap($barangMap->keys()->all());
            $kurangBekas = [];

            foreach ($items as $item) {
                if ($item->stok_bekas_fisik === null) {
                    continue;
                }

                $jumlahDipesan = (int) ($dipesanBekas[$item->barang_id] ?? 0);

                if ((int) $item->stok_bekas_fisik < $jumlahDipesan) {
                    $nama = $barangMap->get($item->barang_id)?->nama_barang ?? "Barang #{$item->barang_id}";
                    $kurangBekas[] = "{$nama} (fisik bekas {$item->stok_bekas_fisik}, dialokasikan {$jumlahDipesan})";
                }
            }

            if ($kurangBekas !== []) {
                $contoh = implode(', ', array_slice($kurangBekas, 0, 3));
                $sisa = count($kurangBekas) - 3;
                $sisaLabel = $sisa > 0 ? " dan {$sisa} barang lain" : '';

                return "Stok fisik bekas lebih kecil dari yang sudah dialokasikan ke peminjaman disetujui: {$contoh}{$sisaLabel}. Selesaikan atau tolak peminjaman tersebut sebelum finalisasi.";
            }

            $stokBaru = [];

            foreach ($items as $item) {
                $stokBaru[$item->barang_id] = (int) $item->stok_fisik;

                if ($item->stok_bekas_fisik !== null) {
                    $barang = $barangMap->get($item->barang_id);

                    if ($barang) {
                        $this->stokBekasService->sesuaikan($barang, (int) $item->stok_bekas_fisik);
                    }
                }
            }

            $this->support->perbaruiStokMassal($stokBaru);

            $opname->update(['status' => 'selesai']);

            return null;
        });

        if ($error !== null) {
            return redirect()
                ->route(staf_nama('stok-opname.show'), [$tanggal, $stokOpname])
                ->with('error', $error);
        }

        // Satu broadcast untuk seluruh finalisasi opname
        safeBroadcastTransactions('Barang', 'updated');

        // Kunci laporan bila lab terakhir pada kegiatan ini baru saja final.
        $kegiatan = $stokOpname->kegiatan()->first();

        if ($kegiatan !== null) {
            $this->laporanOpname->finalisasiJikaLengkap($kegiatan);
        }

        return redirect()
            ->route(staf_nama('stok-opname.show'), [$tanggal, $stokOpname])
            ->with('success', 'Opname difinalisasi, stok baru dan stok bekas disesuaikan.');
    }

    public function destroy(string $tanggal, StokOpname $stokOpname): RedirectResponse
    {
        abort_unless($stokOpname->tanggal_opname->toDateString() === $tanggal, 404);

        // Selesai = terkunci; stok sistem sudah disesuaikan dengan hasil opname
        if ($stokOpname->status === 'selesai') {
            return back()->with('error', 'Stok opname yang sudah selesai tidak bisa dihapus. Hasil koreksi stok sudah diterapkan.');
        }

        // Draft (berjalan): belum pernah mengubah stok — hapus record + item saja
        $kegiatan = $stokOpname->kegiatan;
        $stokOpname->delete();

        // Identitas tanpa opname tersisa tidak perlu ditampilkan lagi.
        if ($kegiatan && $kegiatan->opnames()->count() === 0) {
            $kegiatan->delete();
            $kegiatan = null;
        }

        return redirect()
            ->route(staf_nama($kegiatan ? 'stok-opname.kegiatan' : 'stok-opname.index'), $kegiatan ? [$kegiatan] : [])
            ->with('success', 'Draft stok opname berhasil dihapus.');
    }
}
