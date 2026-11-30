<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Satuan;
use App\Services\ExcelGambarExtractor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class BarangGambarTest extends TestCase
{
    use RefreshDatabase;

    private JenisBarang $jenis;

    private Kategori $kategori;

    private Satuan $satuan;

    private Laboratorium $lab;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->actingAs(Admin::create([
            'nip' => '90000201',
            'nama_lengkap' => 'Admin Gambar',
            'email' => 'admin-gambar@example.com',
            'password' => Hash::make('password'),
        ]), 'admin');

        $this->jenis = JenisBarang::create(['nama_jenis' => 'Alat', 'wajib_dikembalikan' => true]);
        $this->kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $this->satuan = Satuan::create(['nama_satuan' => 'pcs']);
        $this->lab = Laboratorium::create(['nama_lab' => 'Embedded System']);
    }

    private function payload(array $tambahan = []): array
    {
        return [
            'nama_barang' => 'Arduino Uno',
            'jenis_id' => $this->jenis->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $this->lab->id,
            'spesifikasi' => null,
            ...$tambahan,
        ];
    }

    public function test_gambar_dapat_diunggah_saat_menambah_barang(): void
    {
        $this->post('/admin/data-alat-bahan', $this->payload([
            'gambar' => UploadedFile::fake()->image('arduino.jpg'),
        ]))->assertSessionHasNoErrors();

        $barang = Barang::firstOrFail();

        $this->assertNotNull($barang->gambar);
        Storage::disk('public')->assertExists($barang->gambar);
        $this->assertStringContainsString('/storage/'.$barang->gambar, (string) $barang->url_gambar);
    }

    public function test_gambar_lama_dihapus_saat_diganti_dan_dihapus(): void
    {
        $this->post('/admin/data-alat-bahan', $this->payload([
            'gambar' => UploadedFile::fake()->image('lama.jpg'),
        ]))->assertSessionHasNoErrors();

        $barang = Barang::firstOrFail();
        $lama = $barang->gambar;

        $this->put('/admin/data-alat-bahan/'.$barang->id, $this->payload([
            'gambar' => UploadedFile::fake()->image('baru.jpg'),
        ]))->assertSessionHasNoErrors();

        $baru = $barang->fresh()->gambar;
        $this->assertNotSame($lama, $baru);
        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists($baru);

        $this->put('/admin/data-alat-bahan/'.$barang->id, $this->payload([
            'hapus_gambar' => true,
        ]))->assertSessionHasNoErrors();

        $this->assertNull($barang->fresh()->gambar);
        Storage::disk('public')->assertMissing($baru);
    }

    public function test_gambar_tetap_ada_saat_edit_tanpa_mengganti_gambar(): void
    {
        $this->post('/admin/data-alat-bahan', $this->payload([
            'gambar' => UploadedFile::fake()->image('tetap.jpg'),
        ]))->assertSessionHasNoErrors();

        $barang = Barang::firstOrFail();
        $gambar = $barang->gambar;

        $this->put('/admin/data-alat-bahan/'.$barang->id, $this->payload([
            'nama_barang' => 'Arduino Uno R3',
        ]))->assertSessionHasNoErrors();

        $this->assertSame($gambar, $barang->fresh()->gambar);
        Storage::disk('public')->assertExists($gambar);
    }

    public function test_gambar_maksimal_5_mb(): void
    {
        $this->post('/admin/data-alat-bahan', $this->payload([
            'gambar' => UploadedFile::fake()->image('pas.jpg')->size(5120),
        ]))->assertSessionHasNoErrors();

        $this->post('/admin/data-alat-bahan', $this->payload([
            'nama_barang' => 'Barang Kedua',
            'gambar' => UploadedFile::fake()->image('besar.jpg')->size(6144),
        ]))->assertSessionHasErrors('gambar');
    }

    public function test_gambar_harus_berupa_gambar(): void
    {
        $this->post('/admin/data-alat-bahan', $this->payload([
            'gambar' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ]))->assertSessionHasErrors('gambar');
    }

    public function test_import_mengambil_gambar_tertanam_di_excel(): void
    {
        $gambar = UploadedFile::fake()->image('produk.png', 400, 300);
        $path = $gambar->getRealPath();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(
            ['Barang', 'Jenis', 'Kategori', 'Satuan', 'Laboratorium', 'Gambar'],
            null,
            'A1',
        );
        $sheet->fromArray(
            ['Multimeter Digital', 'Alat', 'Umum', 'pcs', 'Embedded System'],
            null,
            'A2',
        );

        $drawing = new Drawing;
        $drawing->setPath($path);
        $drawing->setCoordinates('F2');
        $drawing->setWorksheet($sheet);

        $berkas = tempnam(sys_get_temp_dir(), 'import').'.xlsx';
        (new Xlsx($spreadsheet))->save($berkas);
        $spreadsheet->disconnectWorksheets();

        $unggah = new UploadedFile($berkas, 'barang.xlsx', null, null, true);

        $extract = app(ExcelGambarExtractor::class)->extract($unggah, 5, 2);
        $this->assertArrayHasKey(2, $extract, 'extractor langsung: '.json_encode($extract));

        $preview = $this->post('/admin/data-alat-bahan/import/preview', ['file' => $unggah]);
        $preview->assertOk();

        $row = $preview->json('rows.0');
        $this->assertSame('baru', $row['status'], json_encode($preview->json()));
        $this->assertNotNull($row['gambar_temp'], json_encode($preview->json()));
        Storage::disk('public')->assertExists($row['gambar_temp']);

        $this->post('/admin/data-alat-bahan/import', [
            'rows' => [[
                'nama_barang' => $row['nama_barang'],
                'jenis_id' => $row['jenis_id'],
                'kategori_id' => $row['kategori_id'],
                'satuan_id' => $row['satuan_id'],
                'laboratorium_id' => $row['laboratorium_id'],
                'spesifikasi' => null,
                'gambar_temp' => $row['gambar_temp'],
            ]],
        ])->assertSessionHasNoErrors();

        $barang = Barang::firstOrFail();
        $this->assertNotNull($barang->gambar);
        Storage::disk('public')->assertExists($barang->gambar);
        Storage::disk('public')->assertMissing($row['gambar_temp']);
    }

    public function test_import_tanpa_kolom_gambar_tetap_berjalan(): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(
            ['Barang', 'Jenis', 'Kategori', 'Satuan', 'Laboratorium'],
            null,
            'A1',
        );
        $sheet->fromArray(
            ['Osiloskop', 'Alat', 'Umum', 'pcs', 'Embedded System'],
            null,
            'A2',
        );

        $berkas = tempnam(sys_get_temp_dir(), 'import').'.xlsx';
        (new Xlsx($spreadsheet))->save($berkas);
        $spreadsheet->disconnectWorksheets();

        $preview = $this->post('/admin/data-alat-bahan/import/preview', [
            'file' => new UploadedFile($berkas, 'barang.xlsx', null, null, true),
        ]);

        $preview->assertOk();
        $this->assertSame('baru', $preview->json('rows.0.status'));
        $this->assertNull($preview->json('rows.0.gambar_temp'));
    }

    public function test_import_hanya_memperbarui_gambar_barang_yang_sudah_ada(): void
    {
        $gambarLama = UploadedFile::fake()->image('lama.png');
        $gambarBaru = UploadedFile::fake()->image('baru.png');
        Storage::disk('public')->put('barang/lama.png', file_get_contents($gambarLama->getRealPath()));
        Storage::disk('public')->put('import-tmp/test/2.png', file_get_contents($gambarBaru->getRealPath()));

        $barang = Barang::create([
            'kode_barang' => 'UM0001',
            'nama_barang' => 'Arduino Uno',
            'stok' => 0,
            'jenis_id' => $this->jenis->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $this->lab->id,
            'gambar' => 'barang/lama.png',
        ]);

        $this->post('/admin/data-alat-bahan/import', [
            'rows' => [[
                ...$this->payload(),
                'gambar_temp' => 'import-tmp/test/2.png',
            ]],
        ])->assertSessionHas('success', '1 foto barang berhasil diperbarui.');

        $this->assertSame(1, Barang::count());
        $this->assertNotSame('barang/lama.png', $barang->fresh()->gambar);
        Storage::disk('public')->assertMissing('barang/lama.png');
        Storage::disk('public')->assertMissing('import-tmp/test/2.png');
        Storage::disk('public')->assertExists($barang->fresh()->gambar);
    }
}
