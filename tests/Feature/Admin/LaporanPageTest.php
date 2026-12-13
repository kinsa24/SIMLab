<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\BarangMasuk;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Pengadaan;
use App\Models\Admin\Satuan;
use App\Models\Admin\StokBekas;
use App\Models\Admin\StokOpname;
use App\Models\Admin\StokOpnameItem;
use App\Models\Admin\StokOpnameKegiatan;
use App\Services\LaporanOpnameService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LaporanPageTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Barang $barang;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '90000004',
            'nama_lengkap' => 'Test Admin Laporan',
            'email' => 'adminlaporan@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->actingAs($this->admin, 'admin');

        $lab = Laboratorium::create(['nama_lab' => 'Lab Laporan']);
        $jenis = JenisBarang::create(['nama_jenis' => 'Bahan', 'wajib_dikembalikan' => false]);
        $kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $satuan = Satuan::create(['nama_satuan' => 'pcs']);
        $this->barang = Barang::create([
            'kode_barang' => 'BRG-LAP-1',
            'nama_barang' => 'Barang Laporan',
            'stok' => 10,
            'jenis_id' => $jenis->id,
            'kategori_id' => $kategori->id,
            'satuan_id' => $satuan->id,
            'laboratorium_id' => $lab->id,
        ]);
    }

    public function test_halaman_laporan_lama_mengarahkan_ke_laporan_stok_opname(): void
    {
        $this->get('/admin/laporan')
            ->assertRedirect(route('laporan.stok-opname'));
    }

    public function test_laporan_stok_opname_tampil_kosong_tanpa_pengadaan(): void
    {
        $this->get('/admin/laporan/stok-opname')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Laporan/StokOpname/index')
                ->has('reports', 0));
    }

    public function test_laporan_stok_opname_tetap_tampil_tanpa_opname_dengan_status_belum_opname(): void
    {
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 5, '2026-10-01', Pengadaan::STATUS_SELESAI, false);

        // Belum opname: laporan belum ditampilkan dan baris masih kosong.
        $this->get('/admin/laporan/stok-opname')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Laporan/StokOpname/index')
                ->has('reports', 0));

        $this->get('/admin/laporan/stok-opname/detail')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('meta.total', 0)
                ->where('filters.periode', 'Ganjil 2026/2027')
                ->where('status', 'belum_opname'));
    }

    public function test_laporan_stok_opname_terkunci_setelah_semua_lab_difinalisasi(): void
    {
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 5, '2026-10-01', Pengadaan::STATUS_SELESAI, false);

        $this->get('/admin/laporan/stok-opname')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('reports', 0));

        // Satu-satunya laboratorium sasaran difinalisasi lewat controller.
        $this->post('/admin/stok-opname', [
            'sumber' => 'PNBP',
            'periode' => 'Ganjil 2026/2027',
            'tanggal_opname' => '2026-10-31 10:00',
            'laboratorium_id' => $this->barang->laboratorium_id,
            'finalize' => true,
            'items' => [[
                'barang_id' => $this->barang->id,
                'stok_fisik' => 5,
            ]],
        ])->assertSessionHasNoErrors();

        $this->get('/admin/laporan/stok-opname')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('reports', 1)
                ->where('reports.0.status', 'final')
                ->where('reports.0.finalized_at', fn ($value) => $value !== null));

        // Baris laporan membaca snapshot: sisa diambil saat finalisasi.
        $this->get('/admin/laporan/stok-opname/detail')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('status', 'final')
                ->where('finalized_at', fn ($value) => $value !== null)
                ->where('rows.0.volume', 5)
                ->where('rows.0.sisa', 5));

        // Stok berubah setelah dikunci tidak lagi menggeser Sisa laporan.
        $this->barang->update(['stok' => 2]);

        $this->get('/admin/laporan/stok-opname/detail')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('status', 'final')
                ->where('rows.0.sisa', 5));
    }

    public function test_laporan_hanya_menampilkan_periode_yang_sudah_final(): void
    {
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 5);
        $this->buatPengadaan('PNBP', 'Genap 2026/2027', 7, '2026-11-15', Pengadaan::STATUS_SELESAI, false);

        // Hanya periode dengan opname final yang muncul di daftar laporan.
        $this->get('/admin/laporan/stok-opname')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('reports', 1)
                ->where('reports.0.periode', 'Ganjil 2026/2027')
                ->where('reports.0.status', 'final'));

        // Periode yang belum opname tidak menampilkan baris laporan.
        $this->get('/admin/laporan/stok-opname/detail?periode=Genap%202026%2F2027')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('status', 'belum_opname')
                ->where('meta.total', 0)
                ->has('rows', 0));
    }

    public function test_index_menampilkan_daftar_laporan_per_sumber_dan_periode(): void
    {
        $this->buatPengadaan('BNPB', 'Genap 2025/2026', 3, '2026-02-01');
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 5, '2026-10-01');

        $this->get('/admin/laporan/stok-opname')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Laporan/StokOpname/index')
                ->has('reports', 2)
                ->where('reports.0.sumber', 'PNBP')
                ->where('reports.0.periode', 'Ganjil 2026/2027')
                ->where('reports.0.jumlah_barang', 1)
                ->where('reports.0.show_url', route('laporan.stok-opname.show', [
                    'sumber' => 'PNBP',
                    'periode' => 'Ganjil 2026/2027',
                ]))
                ->where('reports.0.print_url', route('laporan.stok-opname.print', [
                    'sumber' => 'PNBP',
                    'periode' => 'Ganjil 2026/2027',
                ]))
                ->where('reports.0.pdf_url', route('laporan.stok-opname.pdf', [
                    'sumber' => 'PNBP',
                    'periode' => 'Ganjil 2026/2027',
                ]))
                ->where('reports.1.sumber', 'BNPB')
                ->where('reports.1.periode', 'Genap 2025/2026')
                ->where('meta.current_page', 1)
                ->where('meta.last_page', 1)
                ->where('meta.total', 2)
                ->where('meta.per_page', 16)
                ->where('filters.q', '')
                ->where('indexUrl', route('laporan.stok-opname')));
    }

    public function test_index_dipaginasi_16_baris_per_halaman(): void
    {
        for ($i = 1; $i <= 17; $i++) {
            $this->buatPengadaan('PNBP', "Periode {$i}", 1, '2026-10-01');
        }

        $this->get('/admin/laporan/stok-opname')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('reports', 16)
                ->where('meta.current_page', 1)
                ->where('meta.last_page', 2)
                ->where('meta.total', 17)
                ->where('meta.per_page', 16));

        $this->get('/admin/laporan/stok-opname?page=2')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('reports', 1)
                ->where('meta.current_page', 2)
                ->where('meta.last_page', 2));
    }

    public function test_index_bisa_dicari_berdasarkan_sumber_atau_periode(): void
    {
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 5, '2026-10-01');
        $this->buatPengadaan('BNPB', 'Genap 2025/2026', 3, '2026-02-01');

        $this->get('/admin/laporan/stok-opname?q=BNPB')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('reports', 1)
                ->where('reports.0.sumber', 'BNPB')
                ->where('filters.q', 'BNPB')
                ->where('meta.total', 1));

        $this->get('/admin/laporan/stok-opname?q=Ganjil')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('reports', 1)
                ->where('reports.0.periode', 'Ganjil 2026/2027'));
    }

    public function test_laporan_stok_opname_menampilkan_volume_dan_sisa(): void
    {
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 8);
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 2, '2026-10-02');

        $this->get('/admin/laporan/stok-opname/detail')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Laporan/StokOpname/Show')
                ->where('meta.total', 1)
                ->where('filters.periode', 'Ganjil 2026/2027')
                ->where('filters.sumber', 'PNBP')
                ->where('rows.0.barang_id', $this->barang->id)
                ->where('rows.0.nama_barang', 'Barang Laporan')
                ->where('rows.0.volume', 10)
                ->where('rows.0.satuan', 'pcs')
                ->where('rows.0.sisa', 10)
                ->where('rows.0.keterangan', ''));
    }

    public function test_laporan_stok_opname_hanya_menampilkan_barang_pada_sumber_terpilih(): void
    {
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 5);
        $this->buatPengadaan('BNPB', 'Ganjil 2026/2027', 7);

        // Barang tanpa pengadaan tidak boleh ikut tampil.
        Barang::create([
            'kode_barang' => 'BRG-LAP-2',
            'nama_barang' => 'Barang Tanpa Pengadaan',
            'stok' => 4,
            'jenis_id' => $this->barang->jenis_id,
            'kategori_id' => $this->barang->kategori_id,
            'satuan_id' => $this->barang->satuan_id,
            'laboratorium_id' => $this->barang->laboratorium_id,
        ]);

        $this->get('/admin/laporan/stok-opname/detail?sumber=PNBP')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('meta.total', 1)
                ->where('rows.0.barang_id', $this->barang->id)
                ->where('rows.0.volume', 5));
    }

    public function test_laporan_stok_opname_memfilter_periode_dan_default_ke_periode_terbaru(): void
    {
        $this->buatPengadaan('PNBP', 'Genap 2025/2026', 3, '2026-02-01');
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 5, '2026-10-01');

        // Tanpa filter periode: pakai periode pengadaan terbaru.
        $this->get('/admin/laporan/stok-opname/detail')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.periode', 'Ganjil 2026/2027')
                ->where('filters.sumber', 'PNBP')
                ->where('rows.0.volume', 5));

        $this->get('/admin/laporan/stok-opname/detail?periode=Genap%202025%2F2026')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.periode', 'Genap 2025/2026')
                ->where('filters.sumber', 'PNBP')
                ->where('rows.0.volume', 3));
    }

    public function test_laporan_stok_opname_hanya_menghitung_pengadaan_selesai(): void
    {
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 5);
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 100, '2026-10-02', Pengadaan::STATUS_DRAFT);

        $this->get('/admin/laporan/stok-opname/detail')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('rows.0.volume', 5));
    }

    public function test_filter_awal_terisi_dari_pengadaan_terakhir(): void
    {
        $this->buatPengadaan('BNPB', 'Genap 2025/2026', 3, '2026-02-01');
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 5, '2026-10-01');

        $this->get('/admin/laporan/stok-opname/detail')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.sumber', 'PNBP')
                ->where('filters.periode', 'Ganjil 2026/2027'));
    }

    public function test_pilihan_semua_sumber_tetap_dihormati(): void
    {
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 5);
        $this->buatPengadaan('BNPB', 'Ganjil 2026/2027', 7);

        $this->get('/admin/laporan/stok-opname/detail?sumber=&periode=Ganjil%202026%2F2027')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.sumber', '')
                ->where('filters.periode', 'Ganjil 2026/2027')
                ->where('rows.0.volume', 12));
    }

    public function test_urutan_barang_mengikuti_urutan_pengadaan(): void
    {
        $barangB = $this->buatBarang('BRG-ORDER-B', 'Barang B', 5);
        $barangA = $this->buatBarang('BRG-ORDER-A', 'Barang A', 5);

        // Urutan masuk: B lalu A. Laporan harus mengikuti urutan ini,
        // bukan urutan alfabet nama barang.
        $this->buatPengadaanMulti('PNBP', 'Ganjil 2026/2027', [
            ['barang_id' => $barangB->id, 'jumlah' => 2],
            ['barang_id' => $barangA->id, 'jumlah' => 3],
        ]);

        $this->get('/admin/laporan/stok-opname/detail')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('meta.total', 2)
                ->where('rows.0.nama_barang', 'Barang B')
                ->where('rows.1.nama_barang', 'Barang A'));
    }

    public function test_sisa_tidak_melebihi_volume_pengadaan(): void
    {
        // Stok saat ini 32, tetapi pengadaan periode ini hanya 20.
        $this->barang->update(['stok' => 32]);
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 20);

        $this->get('/admin/laporan/stok-opname/detail')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('rows.0.volume', 20)
                ->where('rows.0.sisa', 20));
    }

    public function test_sisa_laporan_hanya_menghitung_stok_sistem_dan_terkunci(): void
    {
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 5, '2026-10-01', Pengadaan::STATUS_SELESAI, false);

        // Pinjam 2 dari 5 lalu kembali baik: 3 di stok sistem, 2 sisa pakai.
        $this->barang->update(['stok' => 3]);
        StokBekas::create([
            'barang_id' => $this->barang->id,
            'laboratorium_id' => $this->barang->laboratorium_id,
            'jumlah' => 2,
        ]);
        $this->snapshotKegiatan('PNBP', 'Ganjil 2026/2027');

        $this->get('/admin/laporan/stok-opname/detail')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('rows.0.sisa', 3));

        // Laporan final memakai snapshot; perubahan stok setelah kunci tidak
        // mengubah sisa.
        $this->barang->update(['stok' => 0]);

        $this->get('/admin/laporan/stok-opname/detail')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('rows.0.sisa', 3));
    }

    public function test_sisa_mengikuti_pengadaan_masing_masing(): void
    {
        // Tahun lalu beli 20, tahun ini beli 30, stok sekarang 32.
        // Pemakaian dianggap menghabiskan stok terlama lebih dulu (FIFO),
        // jadi sisa pengadaan lama 2 dan sisa pengadaan baru 30.
        $this->barang->update(['stok' => 32]);
        $this->buatPengadaan('PNBP', 'Ganjil 2025/2026', 20, '2025-10-01');
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 30, '2026-10-01');

        $this->get('/admin/laporan/stok-opname/detail?periode=Ganjil%202025%2F2026')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('rows.0.volume', 20)
                ->where('rows.0.sisa', 20));

        $this->get('/admin/laporan/stok-opname/detail?periode=Ganjil%202026%2F2027')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('rows.0.volume', 30)
                ->where('rows.0.sisa', 30));
    }

    public function test_keterangan_laporan_diambil_dari_opname_final(): void
    {
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 5, '2026-10-01', Pengadaan::STATUS_SELESAI, false);
        $this->buatOpnameFinalDenganKeterangan('Rusak ringan');

        $this->get('/admin/laporan/stok-opname/detail')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('rows.0.keterangan', 'Rusak ringan'));
    }

    public function test_keterangan_laporan_kosong_bila_opname_tidak_mengisi(): void
    {
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 5, '2026-10-01', Pengadaan::STATUS_SELESAI, false);
        $this->buatOpnameFinalDenganKeterangan(null);

        $this->get('/admin/laporan/stok-opname/detail')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('rows.0.keterangan', ''));
    }

    public function test_keterangan_laporan_memakai_opname_terbaru(): void
    {
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 5, '2026-10-01', Pengadaan::STATUS_SELESAI, false);
        $this->buatOpnameFinalDenganKeterangan('Catatan lama', '2026-12-30');
        $this->buatOpnameFinalDenganKeterangan('Catatan baru', '2026-12-31');

        $this->get('/admin/laporan/stok-opname/detail')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('rows.0.keterangan', 'Catatan baru'));
    }

    public function test_keterangan_laporan_mengabaikan_opname_periode_lain(): void
    {
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 5, '2026-10-01', Pengadaan::STATUS_SELESAI, false);
        $this->buatOpnameFinalDenganKeterangan('Catatan periode lain', '2026-12-31', 'PNBP', 'Genap 2026/2027');

        // Periode Ganjil belum punya opname final, jadi laporan masih kosong.
        $this->get('/admin/laporan/stok-opname/detail?periode=Ganjil%202026%2F2027')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('status', 'belum_opname')
                ->where('meta.total', 0));
    }

    public function test_keterangan_laporan_hanya_memakai_catatan_barang_baru(): void
    {
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 5, '2026-10-01', Pengadaan::STATUS_SELESAI, false);
        $this->buatOpnameFinalDenganKeterangan(
            'Catatan barang baru',
            '2026-12-31',
            'PNBP',
            'Ganjil 2026/2027',
            'Catatan barang sisa',
        );

        $this->get('/admin/laporan/stok-opname/detail')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('rows.0.keterangan', 'Catatan barang baru'));
    }

    public function test_pdf_laporan_opname_tersedia(): void
    {
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 5);

        $response = $this->get('/admin/laporan/stok-opname/pdf?sumber=PNBP&periode=Ganjil%202026%2F2027')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringContainsString(
            'STOCK OPNAME LAB TIK TAHUN 2026',
            (string) $response->headers->get('content-disposition'),
        );
    }

    public function test_pdf_keterangan_kosong_tidak_menampilkan_strip(): void
    {
        $html = view('pdf.laporan-opname', [
            'rows' => collect([[
                'nama_barang' => 'Barang Uji',
                'spesifikasi' => 'Spesifikasi Uji',
                'volume' => 5,
                'satuan' => 'pcs',
                'sisa' => 5,
                'keterangan' => '',
            ]]),
            'sumberLabel' => 'PNBP',
        ])->render();

        $this->assertStringContainsString('Barang Uji', $html);
        $this->assertStringContainsString('<td></td>', $html);
    }

    public function test_print_laporan_opname_ditampilkan_inline(): void
    {
        $this->buatPengadaan('PNBP', 'Ganjil 2026/2027', 5);

        $response = $this->get('/admin/laporan/stok-opname/print?sumber=PNBP&periode=Ganjil%202026%2F2027')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringContainsString(
            'inline',
            (string) $response->headers->get('content-disposition'),
        );
    }

    private function buatPengadaan(
        string $sumber,
        string $periode,
        int $jumlah,
        string $tanggal = '2026-10-01',
        string $status = Pengadaan::STATUS_SELESAI,
        bool $denganOpname = true,
    ): Pengadaan {
        $pengadaan = Pengadaan::create([
            'tanggal' => $tanggal,
            'periode' => $periode,
            'sumber' => $sumber,
            'status' => $status,
            'admin_id' => $this->admin->id,
        ]);

        BarangMasuk::create([
            'pengadaan_id' => $pengadaan->id,
            'barang_id' => $this->barang->id,
            'jumlah' => $jumlah,
        ]);

        if ($denganOpname && $status === Pengadaan::STATUS_SELESAI) {
            $this->snapshotKegiatan($sumber, $periode);
        }

        return $pengadaan;
    }

    /**
     * Tandai kegiatan opname final dan bekukan snapshot laporan untuk
     * kombinasi sumber + periode.
     */
    private function snapshotKegiatan(
        string $sumber,
        string $periode,
        string $tanggal = '2026-12-31',
    ): StokOpnameKegiatan {
        $kegiatan = StokOpnameKegiatan::query()
            ->where('sumber', $sumber)
            ->where('periode', $periode)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->first();

        if ($kegiatan === null) {
            $kegiatan = StokOpnameKegiatan::create([
                'nama' => StokOpnameKegiatan::namaUntuk($sumber, $periode),
                'sumber' => $sumber,
                'periode' => $periode,
                'tanggal' => $tanggal,
                'status' => 'selesai',
                'finalized_at' => $tanggal.' 10:00:00',
                'admin_id' => $this->admin->id,
            ]);
        }

        $rows = app(LaporanOpnameService::class)->rows($sumber, $periode);

        $kegiatan->forceFill([
            'status' => 'selesai',
            'finalized_at' => $tanggal.' 10:00:00',
            'laporan_snapshot' => $rows->values()->all(),
        ])->save();

        return $kegiatan;
    }

    /**
     * Opname final lengkap dengan satu item barang dan keterangannya.
     */
    private function buatOpnameFinalDenganKeterangan(
        ?string $keterangan,
        string $tanggal = '2026-12-31',
        ?string $sumber = 'PNBP',
        ?string $periode = 'Ganjil 2026/2027',
        ?string $keteranganBekas = null,
    ): StokOpname {
        $kegiatan = null;

        if ($sumber !== null && $periode !== null) {
            $kegiatan = StokOpnameKegiatan::query()
                ->where('sumber', $sumber)
                ->where('periode', $periode)
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->first();

            if ($kegiatan === null) {
                $kegiatan = StokOpnameKegiatan::create([
                    'nama' => StokOpnameKegiatan::namaUntuk($sumber, $periode),
                    'sumber' => $sumber,
                    'periode' => $periode,
                    'tanggal' => $tanggal,
                    'admin_id' => $this->admin->id,
                ]);
            }
        }

        $opname = StokOpname::create([
            'kegiatan_id' => $kegiatan?->id,
            'tanggal_opname' => $tanggal,
            'status' => 'selesai',
            'laboratorium_id' => $this->barang->laboratorium_id,
            'admin_id' => $this->admin->id,
        ]);

        StokOpnameItem::create([
            'stok_opname_id' => $opname->id,
            'barang_id' => $this->barang->id,
            'stok_sistem' => $this->barang->stok,
            'terpinjam' => 0,
            'stok_fisik' => $this->barang->stok,
            'keterangan' => $keterangan,
            'keterangan_bekas' => $keteranganBekas,
        ]);

        if ($kegiatan !== null && $sumber !== null && $periode !== null) {
            $rows = app(LaporanOpnameService::class)->rows($sumber, $periode);
            $kegiatan->forceFill([
                'status' => 'selesai',
                'finalized_at' => $tanggal.' 10:00:00',
                'laporan_snapshot' => $rows->values()->all(),
            ])->save();
        }

        return $opname;
    }

    private function buatBarang(string $kode, string $nama, int $stok): Barang
    {
        return Barang::create([
            'kode_barang' => $kode,
            'nama_barang' => $nama,
            'stok' => $stok,
            'jenis_id' => $this->barang->jenis_id,
            'kategori_id' => $this->barang->kategori_id,
            'satuan_id' => $this->barang->satuan_id,
            'laboratorium_id' => $this->barang->laboratorium_id,
        ]);
    }

    /**
     * @param  array<int, array{barang_id: int, jumlah: int}>  $items
     */
    private function buatPengadaanMulti(
        string $sumber,
        string $periode,
        array $items,
        string $tanggal = '2026-10-01',
    ): Pengadaan {
        $pengadaan = Pengadaan::create([
            'tanggal' => $tanggal,
            'periode' => $periode,
            'sumber' => $sumber,
            'status' => Pengadaan::STATUS_SELESAI,
            'admin_id' => $this->admin->id,
        ]);

        foreach ($items as $item) {
            BarangMasuk::create([
                'pengadaan_id' => $pengadaan->id,
                'barang_id' => $item['barang_id'],
                'jumlah' => $item['jumlah'],
            ]);
        }

        $this->snapshotKegiatan($sumber, $periode);

        return $pengadaan;
    }
}
