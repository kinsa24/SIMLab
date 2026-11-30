<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\BarangMasuk;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Penandatangan;
use App\Models\Admin\Pengadaan;
use App\Models\Admin\Satuan;
use App\Services\PengadaanBastPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BastPengadaanPdfTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '90000042',
            'nama_lengkap' => 'Test Admin BAST',
            'email' => 'bast-pdf@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->actingAs($this->admin, 'admin');
    }

    public function test_pdf_memuat_data_penandatangan_dan_kolom_lampiran_baru(): void
    {
        Penandatangan::where('tipe', Penandatangan::PIHAK_PERTAMA)->update([
            'nama' => 'Shaweal',
            'nip' => '197111242000031001',
            'jabatan' => 'Staf Umum, Kepegawaian & BMN',
            'alamat' => 'Jl. Daeng Tata Raya Parangtambung, Makassar',
        ]);

        Penandatangan::where('tipe', Penandatangan::PIHAK_KEDUA)->update([
            'nama' => 'Dr. Eng. Ir. Jumadi Mabe Parenreng, S.ST., M.Kom., IPM.',
            'nip' => '197811032010121002',
            'jabatan' => 'Kepala Laboratorium TIK',
            'alamat' => 'Jl. Daeng Tata Raya Parangtambung, Makassar',
        ]);

        Penandatangan::where('tipe', Penandatangan::MENGETAHUI)->update([
            'nama' => 'Prof. Dr. Nama Dekan',
            'nip' => '196501011990031001',
            'jabatan' => 'Wakil Dekan II FT UNM',
        ]);

        $laboratorium = Laboratorium::create(['nama_lab' => 'Lab BAST']);
        $jenis = JenisBarang::create(['nama_jenis' => 'Alat', 'wajib_dikembalikan' => true]);
        $kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $satuan = Satuan::create(['nama_satuan' => 'Unit']);
        $barang = Barang::create([
            'kode_barang' => 'BRG-BAST-001',
            'nama_barang' => 'CCTV',
            'spesifikasi' => 'Image Sensor 1/4 Progressive Scan CMOS',
            'stok' => 0,
            'jenis_id' => $jenis->id,
            'kategori_id' => $kategori->id,
            'satuan_id' => $satuan->id,
            'laboratorium_id' => $laboratorium->id,
        ]);

        $pengadaan = Pengadaan::create([
            'tanggal' => '2026-11-08',
            'periode' => 'TA 2026/2027',
            'status' => Pengadaan::STATUS_SELESAI,
            'admin_id' => $this->admin->id,
        ]);

        BarangMasuk::create([
            'pengadaan_id' => $pengadaan->id,
            'barang_id' => $barang->id,
            'jumlah' => 8,
            'keterangan' => 'Untuk praktikum',
        ]);

        $pdf = app(PengadaanBastPdf::class)->make($pengadaan);
        $html = $pdf->getDomPDF()->outputHtml();

        // render() mengosongkan body DOM, jadi page count dicek setelah HTML diambil.
        $pdf->render();
        $this->assertSame(2, $pdf->getDomPDF()->getCanvas()->get_page_count());

        $this->assertStringContainsString('Shaweal', $html);
        $this->assertStringContainsString('Dr. Eng. Ir. Jumadi Mabe Parenreng', $html);
        $this->assertStringContainsString('Prof. Dr. Nama Dekan', $html);
        $this->assertStringContainsString('PIHAK PERTAMA', $html);
        $this->assertStringContainsString('PIHAK KEDUA', $html);
        $this->assertStringContainsString('Mengetahui,', $html);
        $this->assertStringContainsString('Dengan ini menyatakan bahwa', $html);
        $this->assertStringContainsString('PIHAK PERTAMA menyerahkan Bahan Praktikum sesuai lampiran', $html);
        $this->assertStringContainsString('PIHAK KEDUA telah menerima Bahan Praktikum dari PIHAK PERTAMA.', $html);
        $this->assertStringContainsString('Demikian Berita Acara ini ditandatangani oleh kedua belah pihak', $html);
        $this->assertStringContainsString('Dua Ribu Dua Puluh Enam', $html);
        $this->assertStringContainsString('Lampiran Bahan Praktikum Periode', $html);
        $this->assertStringContainsString('TA 2026/2027', $html);
        $this->assertStringContainsString('Nama Barang', $html);
        $this->assertStringContainsString('Spesifikasi', $html);
        $this->assertStringContainsString('Keterangan', $html);
        $this->assertStringContainsString('Untuk praktikum', $html);
        $this->assertStringContainsString('Image Sensor 1/4 Progressive Scan CMOS', $html);
        $this->assertStringNotContainsString('>Jenis<', $html);
        $this->assertStringNotContainsString('Nomor :', $html);
    }

    public function test_route_pdf_tetap_bisa_diunduh_tanpa_mengubah_data(): void
    {
        $laboratorium = Laboratorium::create(['nama_lab' => 'Lab BAST Route']);
        $jenis = JenisBarang::create(['nama_jenis' => 'Bahan', 'wajib_dikembalikan' => false]);
        $kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $satuan = Satuan::create(['nama_satuan' => 'pcs']);
        $barang = Barang::create([
            'kode_barang' => 'BRG-BAST-002',
            'nama_barang' => 'Kabel LAN',
            'stok' => 7,
            'jenis_id' => $jenis->id,
            'kategori_id' => $kategori->id,
            'satuan_id' => $satuan->id,
            'laboratorium_id' => $laboratorium->id,
        ]);

        $pengadaan = Pengadaan::create([
            'tanggal' => '2026-11-09',
            'periode' => 'TA 2026/2027',
            'status' => Pengadaan::STATUS_SELESAI,
            'admin_id' => $this->admin->id,
        ]);

        BarangMasuk::create([
            'pengadaan_id' => $pengadaan->id,
            'barang_id' => $barang->id,
            'jumlah' => 2,
        ]);

        $this->get(route('laporan.pengadaan.pdf', $pengadaan))->assertOk();
        $this->get(route('laporan.pengadaan.print', $pengadaan))->assertOk();

        $this->assertSame(7, $barang->fresh()->stok);
    }

    public function test_snapshot_bast_dibuat_saat_pengadaan_difinalkan_dan_tidak_berubah(): void
    {
        $this->isiPenandatanganBast('Nama Awal Pertama', 'Nama Awal Kedua', 'Nama Awal Mengetahui');

        $barang = $this->buatBarang('BRG-SNAP-001', 'Proyektor');

        $pengadaan = Pengadaan::create([
            'tanggal' => '2026-11-14',
            'periode' => 'TA 2026/2027',
            'status' => Pengadaan::STATUS_DRAFT,
            'admin_id' => $this->admin->id,
        ]);

        BarangMasuk::create([
            'pengadaan_id' => $pengadaan->id,
            'barang_id' => $barang->id,
            'jumlah' => 2,
        ]);

        $this->post(route('pengadaan.selesai', [$pengadaan->tanggal->toDateString(), $pengadaan]))
            ->assertRedirect();

        $pengadaan->refresh();

        $this->assertSame(Pengadaan::STATUS_SELESAI, $pengadaan->status);
        $this->assertIsArray($pengadaan->penandatangan_bast);
        $this->assertSame('Nama Awal Pertama', $pengadaan->penandatangan_bast['pihak_pertama']['nama']);
        $this->assertSame('Nama Awal Kedua', $pengadaan->penandatangan_bast['pihak_kedua']['nama']);
        $this->assertSame('Alamat Awal Kedua', $pengadaan->penandatangan_bast['pihak_kedua']['alamat']);

        // Penandatangan diedit setelah finalisasi: dokumen lama tetap memakai snapshot.
        $this->isiPenandatanganBast('Nama Baru Pertama', 'Nama Baru Kedua', 'Nama Baru Mengetahui');

        $html = app(PengadaanBastPdf::class)->make($pengadaan)->getDomPDF()->outputHtml();

        $this->assertStringContainsString('Nama Awal Pertama', $html);
        $this->assertStringContainsString('Nama Awal Kedua', $html);
        $this->assertStringContainsString('Alamat Awal Kedua', $html);
        $this->assertStringContainsString('Nama Awal Mengetahui', $html);
        $this->assertStringNotContainsString('Nama Baru Pertama', $html);
        $this->assertStringNotContainsString('Nama Baru Kedua', $html);
    }

    public function test_pengadaan_yang_disimpan_selesai_langsung_membuat_snapshot(): void
    {
        $this->isiPenandatanganBast('Nama Awal Pertama', 'Nama Awal Kedua', 'Nama Awal Mengetahui');

        $barang = $this->buatBarang('BRG-SNAP-002', 'Mouse');

        $this->post(route('pengadaan.store'), [
            'tanggal' => '2026-11-14',
            'periode' => 'TA 2026/2027',
            'sumber' => 'BOS',
            'status' => 'selesai',
            'items' => [
                ['barang_id' => $barang->id, 'jumlah' => 3],
            ],
        ])->assertRedirect(route('pengadaan.index'));

        $pengadaan = Pengadaan::query()->latest('id')->firstOrFail();

        $this->assertSame(Pengadaan::STATUS_SELESAI, $pengadaan->status);
        $this->assertSame('Nama Awal Pertama', $pengadaan->penandatangan_bast['pihak_pertama']['nama'] ?? null);
        $this->assertSame('Nama Awal Kedua', $pengadaan->penandatangan_bast['pihak_kedua']['nama'] ?? null);
    }

    private function isiPenandatanganBast(string $pertama, string $kedua, string $mengetahui): void
    {
        $nilai = [
            Penandatangan::PIHAK_PERTAMA => [
                'nama' => $pertama,
                'nip' => '1987000011',
                'jabatan' => 'Staf Umum',
                'alamat' => 'Alamat Awal Pertama',
            ],
            Penandatangan::PIHAK_KEDUA => [
                'nama' => $kedua,
                'nip' => '1987000012',
                'jabatan' => 'Kepala Laboratorium',
                'alamat' => 'Alamat Awal Kedua',
            ],
            Penandatangan::MENGETAHUI => [
                'nama' => $mengetahui,
                'nip' => '1987000013',
                'jabatan' => 'Wakil Dekan II',
                'alamat' => null,
            ],
        ];

        foreach ($nilai as $tipe => $data) {
            Penandatangan::query()
                ->where('jenis_surat', Penandatangan::JENIS_BAST_PENGADAAN)
                ->where('tipe', $tipe)
                ->update($data);
        }
    }

    private function buatBarang(string $kode, string $nama): Barang
    {
        $laboratorium = Laboratorium::create(['nama_lab' => 'Lab '.$kode]);
        $jenis = JenisBarang::create(['nama_jenis' => 'Alat '.$kode, 'wajib_dikembalikan' => true]);
        $kategori = Kategori::create(['nama_kategori' => 'Umum '.$kode, 'kode_prefix' => 'UM']);
        $satuan = Satuan::create(['nama_satuan' => 'Unit '.$kode]);

        return Barang::create([
            'kode_barang' => $kode,
            'nama_barang' => $nama,
            'stok' => 0,
            'jenis_id' => $jenis->id,
            'kategori_id' => $kategori->id,
            'satuan_id' => $satuan->id,
            'laboratorium_id' => $laboratorium->id,
        ]);
    }
}
