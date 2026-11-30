<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Satuan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use Tests\TestCase;

class ParseExcelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(Admin::create([
            'nip' => '90000007',
            'nama_lengkap' => 'Test Admin Parse Excel',
            'email' => 'adminparseexcel@example.com',
            'password' => Hash::make('password'),
        ]), 'admin');
    }

    private function buatBarang(): Barang
    {
        return Barang::create([
            'kode_barang' => 'BRG-0001',
            'nama_barang' => '  Oscope 20MHz  ',
            'stok' => 4,
            'jenis_id' => JenisBarang::create(['nama_jenis' => 'Elektronika'])->id,
            'kategori_id' => Kategori::create(['nama_kategori' => 'Alat Ukur'])->id,
            'satuan_id' => Satuan::create(['nama_satuan' => 'unit'])->id,
            'laboratorium_id' => Laboratorium::create(['nama_lab' => 'Lab Elektronika'])->id,
        ]);
    }

    private function fileExcel(array $baris): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($baris);

        ob_start();
        (new Xls($spreadsheet))->save('php://output');
        $isi = ob_get_clean();

        return UploadedFile::fake()->createWithContent('volume.xls', $isi);
    }

    public function test_parse_excel_mencocokkan_barang_dan_menghitung_gagal(): void
    {
        $barang = $this->buatBarang();

        $this->post(route('pengadaan.parse-excel'), [
            'file' => $this->fileExcel([
                ['barang', 'volume'],
                ['oscope 20mhz', '3'],
                ['Barang Tidak Ada', '2'],
                ['oscope 20mhz', '0'],
            ]),
        ])
            ->assertOk()
            ->assertJsonPath('items.0.barang_id', $barang->id)
            ->assertJsonPath('items.0.jumlah', 3)
            ->assertJsonPath('gagal', ['Barang Tidak Ada']);
    }

    public function test_parse_excel_menolak_file_tanpa_baris_valid(): void
    {
        $this->buatBarang();

        $this->post(route('pengadaan.parse-excel'), [
            'file' => $this->fileExcel([
                ['barang', 'volume'],
            ]),
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Tidak ada baris valid ditemukan di file.')
            ->assertJsonPath('errors.file.0', 'Tidak ada baris valid ditemukan di file.');
    }
}
