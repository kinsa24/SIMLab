<?php

namespace App\Services;

use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Satuan;
use App\Support\NamaMirip;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BarangImportService
{
    /**
     * Tahap 1 impor: klasifikasi tiap baris, TANPA menyimpan apa pun.
     * Status: baru | ada | mirip | duplikat_file | invalid
     *
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<string, int>  $col  key kolom => indeks sel
     * @param  array<int, array<string, mixed>>  $gambarTersedia  nomor baris Excel => gambar sementara
     * @return array<int, array<string, mixed>>
     */
    public function preview(array $rows, int $dataStart, array $col, array $gambarTersedia = []): array
    {
        $jenisMap = $this->masterMap(JenisBarang::all(), 'nama_jenis');
        $kategoriMap = $this->masterMap(Kategori::all(), 'nama_kategori');
        $satuanMap = $this->masterMap(Satuan::all(), 'nama_satuan');
        $labMap = $this->masterMap(Laboratorium::all(), 'nama_lab');

        // Kumpulan nama pembanding per jenis: barang di database + baris file yang sudah diproses
        $pools = [];
        foreach (Barang::select('kode_barang', 'nama_barang', 'nama_normal', 'jenis_id')->get() as $b) {
            $pools[$b->jenis_id][] = [
                'normal' => (string) $b->nama_normal,
                'nama' => $b->nama_barang,
                'kode' => $b->kode_barang,
                'baris' => null,
                'sumber' => 'db',
            ];
        }

        $hasil = [];

        for ($i = $dataStart; $i < count($rows); $i++) {
            $cells = (array) $rows[$i];

            $get = function (string $key) use ($cells, $col): string {
                return isset($col[$key]) ? trim((string) ($cells[$col[$key]] ?? '')) : '';
            };

            $nama = $get('barang');

            if ($nama === '') {
                continue;
            }

            $spek = $get('spesifikasi');
            $gambar = $gambarTersedia[$i + 1] ?? null;

            $row = [
                'baris' => $i + 1,
                'nama_barang' => $nama,
                'jenis' => $get('jenis'),
                'kategori' => $get('kategori'),
                'satuan' => $get('satuan'),
                'laboratorium' => $get('laboratorium'),
                'spesifikasi' => $spek === '' ? null : $spek,
                'gambar_temp' => $gambar['temp'] ?? null,
                'gambar_url' => $gambar['url'] ?? null,
                'jenis_id' => null,
                'kategori_id' => null,
                'satuan_id' => null,
                'laboratorium_id' => null,
                'status' => 'baru',
                'pesan' => null,
            ];

            // 1) Validasi rujukan ke master data
            $errors = [];

            [$jenis, $err] = $this->resolveMaster('Jenis', $row['jenis'], $jenisMap);
            if ($err) {
                $errors[] = $err;
            }

            [$kategori, $err] = $this->resolveMaster('Kategori', $row['kategori'], $kategoriMap);
            if ($err) {
                $errors[] = $err;
            }

            if ($kategori && empty($kategori->kode_prefix)) {
                $errors[] = 'Kategori "'.$row['kategori'].'" belum punya kode prefix';
            }

            [$satuan, $err] = $this->resolveMaster('Satuan', $row['satuan'], $satuanMap);
            if ($err) {
                $errors[] = $err;
            }

            [$lab, $err] = $this->resolveMaster('Laboratorium', $row['laboratorium'], $labMap);
            if ($err) {
                $errors[] = $err;
            }

            if (mb_strlen($nama) > 255) {
                $errors[] = 'Nama barang lebih dari 255 karakter';
            }

            if ($gambar && $gambar['terlalu_besar']) {
                $errors[] = 'Gambar lebih dari 5 MB';
            }

            if ($errors) {
                $row['status'] = 'invalid';
                $row['pesan'] = implode('; ', $errors);
                $hasil[] = $row;

                continue;
            }

            $row['jenis_id'] = $jenis->id;
            $row['kategori_id'] = $kategori->id;
            $row['satuan_id'] = $satuan->id;
            $row['laboratorium_id'] = $lab->id;

            // 2) Cocok persis (setelah normalisasi) dalam jenis yang sama
            $normal = Barang::normalisasiNama($nama);
            $pool = $pools[$jenis->id] ?? [];

            $persis = null;
            foreach ($pool as $cand) {
                if ($cand['normal'] === $normal) {
                    $persis = $cand;
                    break;
                }
            }

            if ($persis) {
                if ($persis['sumber'] === 'db') {
                    $row['status'] = 'ada';
                    $row['pesan'] = "Sudah terdaftar: {$persis['nama']} ({$persis['kode']})";
                } else {
                    $row['status'] = 'duplikat_file';
                    $row['pesan'] = "Sama dengan baris {$persis['baris']} di file ini";
                }
                $hasil[] = $row;

                continue;
            }

            // 3) Mirip (salah ketik ringan): keputusan diserahkan ke admin
            foreach ($pool as $cand) {
                if ($this->isSimilarName($normal, $cand['normal'])) {
                    $row['status'] = 'mirip';
                    $row['pesan'] = $cand['sumber'] === 'db'
                        ? "Mirip dengan: {$cand['nama']} ({$cand['kode']})"
                        : "Mirip dengan baris {$cand['baris']} di file ini: {$cand['nama']}";
                    break;
                }
            }

            $pools[$jenis->id][] = [
                'normal' => $normal,
                'nama' => $nama,
                'kode' => null,
                'baris' => $row['baris'],
                'sumber' => 'file',
            ];

            $hasil[] = $row;
        }

        return $hasil;
    }

    /**
     * Tahap 2 impor, bagian 1: saring barang baru dan pembaruan gambar (tanpa menyimpan).
     * `kategoris` ikut dikembalikan agar persist tidak mengambil ulang.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{baru: array<int, array<string, mixed>>, dilewati: array<int, string>, kategoris: Collection<int, Kategori>}
     */
    public function filter(array $rows): array
    {
        $kategoris = Kategori::whereIn(
            'id',
            collect($rows)->pluck('kategori_id')->unique()
        )->get()->keyBy('id');

        $terdaftar = [];
        foreach (Barang::select('id', 'jenis_id', 'nama_normal')->get() as $barang) {
            $terdaftar[$barang->jenis_id.'|'.$barang->nama_normal] ??= (int) $barang->id;
        }

        $baru = [];
        $dilewati = [];
        $gambarDiperbarui = [];

        foreach ($rows as $row) {
            $key = $row['jenis_id'].'|'.Barang::normalisasiNama($row['nama_barang']);

            if (array_key_exists($key, $terdaftar) && $terdaftar[$key] !== 0) {
                $barangId = $terdaftar[$key];

                if (empty($row['gambar_temp'])) {
                    $dilewati[] = $row['nama_barang'].' (sudah terdaftar; tidak ada gambar untuk diperbarui)';

                    continue;
                }

                if (isset($gambarDiperbarui[$barangId])) {
                    $dilewati[] = $row['nama_barang'].' (duplikat di file)';

                    continue;
                }

                $row['barang_id'] = $barangId;
                $row['update_gambar'] = true;
                $baru[] = $row;
                $gambarDiperbarui[$barangId] = true;

                continue;
            }

            if (empty($kategoris[$row['kategori_id']]->kode_prefix)) {
                $dilewati[] = $row['nama_barang'].' (kategori tanpa prefix)';

                continue;
            }

            if (array_key_exists($key, $terdaftar)) {
                $dilewati[] = $row['nama_barang'].' (duplikat di file)';

                continue;
            }

            $terdaftar[$key] = 0;
            $baru[] = $row;
        }

        return ['baru' => $baru, 'dilewati' => $dilewati, 'kategoris' => $kategoris];
    }

    /**
     * Tahap 2 impor, bagian 2: simpan barang baru dan pembaruan gambar di satu transaksi.
     * Bila terjadi QueryException transaksi di-rollback oleh Laravel.
     *
     * @param  array<int, array<string, mixed>>  $baru
     */
    public function persist(array $baru, Collection $kategoris, ExcelGambarExtractor $gambarExtractor): void
    {
        $gambarLama = [];

        DB::transaction(function () use ($baru, $kategoris, $gambarExtractor, &$gambarLama) {
            // Kunci baris kategori agar dua impor bersamaan tidak membuat nomor kembar
            $barisBaru = collect($baru)->reject(fn ($row) => ! empty($row['update_gambar']));

            Kategori::whereIn('id', $barisBaru->pluck('kategori_id')->unique())
                ->lockForUpdate()
                ->get();

            $counter = [];

            // Event model dimatikan agar BroadcastObserver tidak menembak 1 event per barang.
            // Karena hook saving() ikut mati, nama_normal diisi eksplisit di bawah.
            Barang::withoutEvents(function () use ($baru, $kategoris, $counter, $gambarExtractor, &$gambarLama) {
                foreach ($baru as $row) {
                    if (! empty($row['update_gambar'])) {
                        $barang = Barang::whereKey($row['barang_id'])->lockForUpdate()->firstOrFail();
                        $gambar = ! empty($row['gambar_temp'])
                            ? $gambarExtractor->pindahkan($row['gambar_temp'])
                            : null;

                        if ($gambar !== null) {
                            if ($barang->gambar !== null) {
                                $gambarLama[] = $barang->gambar;
                            }

                            $barang->update(['gambar' => $gambar]);
                        }

                        continue;
                    }

                    $prefix = $kategoris[$row['kategori_id']]->kode_prefix;

                    // Nomor terakhir dihitung sekali per prefix, lalu dinaikkan di memori
                    $counter[$prefix] ??= $this->nomorTerakhir($prefix);
                    $counter[$prefix]++;

                    $gambar = ! empty($row['gambar_temp'])
                        ? $gambarExtractor->pindahkan($row['gambar_temp'])
                        : null;

                    Barang::create([
                        'kode_barang' => $prefix.str_pad((string) $counter[$prefix], 4, '0', STR_PAD_LEFT),
                        // Event model dimatikan di blok ini, jadi token diisi eksplisit.
                        'token' => Barang::generateToken(),
                        'nama_barang' => $row['nama_barang'],
                        'nama_normal' => Barang::normalisasiNama($row['nama_barang']),
                        'stok' => 0,
                        'jenis_id' => $row['jenis_id'],
                        'kategori_id' => $row['kategori_id'],
                        'satuan_id' => $row['satuan_id'],
                        'laboratorium_id' => $row['laboratorium_id'],
                        'spesifikasi' => $row['spesifikasi'] ?? null,
                        'gambar' => $gambar,
                    ]);
                }
            });
        });

        foreach (array_unique($gambarLama) as $path) {
            Storage::disk('public')->delete($path);
        }
    }

    /** Nomor urut terakhir untuk prefix (0 jika belum ada barang berprefix itu). */
    private function nomorTerakhir(string $prefix): int
    {
        // Kode barang tetap unik walau barang sudah diarsipkan.
        $last = Barang::withTrashed()
            ->where('kode_barang', 'like', $prefix.'%')
            ->orderByDesc('kode_barang')
            ->first();

        return $last ? (int) substr($last->kode_barang, strlen($prefix)) : 0;
    }

    /** @return array<string, mixed> nama ternormalisasi => model master */
    private function masterMap(Collection $items, string $column): array
    {
        $map = [];

        foreach ($items as $item) {
            $key = Barang::normalisasiNama((string) $item->{$column});
            $map[$key] ??= $item;
        }

        return $map;
    }

    /** @return array{0: mixed, 1: string|null} [model, pesanError] */
    private function resolveMaster(string $label, string $nilai, array $map): array
    {
        if ($nilai === '') {
            return [null, "Kolom {$label} kosong"];
        }

        $found = $map[Barang::normalisasiNama($nilai)] ?? null;

        return $found
            ? [$found, null]
            : [null, "{$label} \"{$nilai}\" belum terdaftar di Master Data"];
    }

    /**
     * "Mirip" = jumlah kata sama, tepat SATU kata yang beda, dan beda itu cuma
     * 1 huruf (salah ketik). Aturan lengkapnya ada di App\Support\NamaMirip
     * supaya Import Master Barang dan cek barang serupa memakai definisi sama.
     */
    private function isSimilarName(string $a, string $b): bool
    {
        return NamaMirip::mirip($a, $b);
    }
}
