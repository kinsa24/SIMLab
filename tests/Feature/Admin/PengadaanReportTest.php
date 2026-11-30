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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PengadaanReportTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Barang $barang;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '90000031',
            'nama_lengkap' => 'Test Admin Pengadaan Report',
            'email' => 'pengadaan-report@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->actingAs($this->admin, 'admin');

        $laboratorium = Laboratorium::create(['nama_lab' => 'Lab Laporan Pengadaan']);
        $jenis = JenisBarang::create(['nama_jenis' => 'Alat', 'wajib_dikembalikan' => true]);
        $kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $satuan = Satuan::create(['nama_satuan' => 'pcs']);
        $this->barang = Barang::create([
            'kode_barang' => 'BRG-PENGADAAN-REPORT',
            'nama_barang' => 'Barang Laporan',
            'stok' => 7,
            'jenis_id' => $jenis->id,
            'kategori_id' => $kategori->id,
            'satuan_id' => $satuan->id,
            'laboratorium_id' => $laboratorium->id,
        ]);
    }

    public function test_index_hanya_menampilkan_pengadaan_selesai_dengan_jumlah_item_dan_unit(): void
    {
        $selesai = $this->buatPengadaan('2026-04-15', 'TA 2025/2026', Pengadaan::STATUS_SELESAI, 'PNBP');
        BarangMasuk::create([
            'pengadaan_id' => $selesai->id,
            'barang_id' => $this->barang->id,
            'jumlah' => 5,
        ]);
        $this->buatPengadaan('2026-04-16', 'TA 2025/2026', Pengadaan::STATUS_DRAFT);

        $this->get(route('laporan.pengadaan'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Laporan/Pengadaan/index')
                ->has('rows', 1)
                ->where('rows.0.id', $selesai->id)
                ->where('rows.0.tanggal', fn ($value) => Carbon::parse($value)->timezone('Asia/Makassar')->toDateString() === '2026-04-15')
                ->where('rows.0.sumber', 'PNBP')
                ->where('rows.0.periode', 'TA 2025/2026')
                ->where('rows.0.jumlah_item', 1)
                ->where('rows.0.jumlah_kuantitas', 5)
                ->where('rows.0.detail_url', route('pengadaan.show', [$selesai->tanggal->toDateString(), $selesai]))
                ->where('filters.q', '')
                ->where('filters.tanggal', '')
                ->where('filters.periode', '')
                ->where('meta.current_page', 1)
                ->where('meta.last_page', 1)
                ->where('meta.total', 1)
                ->where('meta.per_page', 15)
                ->missing('rows.0.nomor_bast'));
    }

    public function test_filter_tanggal_dan_periode_diterapkan_bersama(): void
    {
        $cocok = $this->buatPengadaan('2026-04-15', 'TA 2025/2026', Pengadaan::STATUS_SELESAI);
        $this->buatPengadaan('2026-04-20', 'TA 2025/2026', Pengadaan::STATUS_SELESAI);
        $this->buatPengadaan('2026-04-15', 'TA 2026/2027', Pengadaan::STATUS_SELESAI);

        $this->get(route('laporan.pengadaan', [
            'tanggal' => '2026-04-15',
            'periode' => 'TA 2025/2026',
        ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('rows', 1)
                ->where('rows.0.id', $cocok->id)
                ->where('filters.tanggal', '2026-04-15')
                ->where('filters.periode', 'TA 2025/2026'));
    }

    public function test_laporan_pengadaan_bisa_dicari_berdasarkan_sumber_atau_periode(): void
    {
        $cocok = $this->buatPengadaan('2026-04-15', 'TA 2025/2026', Pengadaan::STATUS_SELESAI, 'PNBP');
        $this->buatPengadaan('2026-04-16', 'TA 2025/2026', Pengadaan::STATUS_SELESAI, 'BNPB');

        $this->get(route('laporan.pengadaan', ['q' => 'PNBP']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('rows', 1)
                ->where('rows.0.id', $cocok->id)
                ->where('filters.q', 'PNBP'));

        $this->get(route('laporan.pengadaan', ['q' => '2025/2026']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('rows', 2));
    }

    public function test_pdf_dan_print_menggunakan_bast_pengadaan_selesai_tanpa_mengubah_data(): void
    {
        $pengadaan = $this->buatPengadaan('2026-04-15', 'TA 2025/2026', Pengadaan::STATUS_SELESAI);
        $pengadaan->update(['nomor_bast' => 'BAST-TERSIMPAN-001']);

        $this->get(route('laporan.pengadaan.pdf', $pengadaan))->assertOk();
        $this->get(route('laporan.pengadaan.print', $pengadaan))->assertOk();

        $this->assertDatabaseHas('pengadaans', [
            'id' => $pengadaan->id,
            'status' => Pengadaan::STATUS_SELESAI,
            'nomor_bast' => 'BAST-TERSIMPAN-001',
        ]);
        $this->assertSame(7, $this->barang->fresh()->stok);
    }

    public function test_nama_file_pdf_mengikuti_sumber_dan_tahun_masuk(): void
    {
        $pengadaan = $this->buatPengadaan('2026-04-15', 'TA 2025/2026', Pengadaan::STATUS_SELESAI, 'PNBP');

        $response = $this->get(route('laporan.pengadaan.pdf', $pengadaan))->assertOk();

        $this->assertStringContainsString(
            'BAST BP TIK PNBP 2026',
            (string) $response->headers->get('content-disposition'),
        );
    }

    public function test_laporan_pengadaan_mewajibkan_admin(): void
    {
        $this->app['auth']->guard('admin')->logout();

        $this->get(route('laporan.pengadaan'))
            ->assertRedirect(route('login'));
    }

    private function buatPengadaan(string $tanggal, string $periode, string $status, ?string $sumber = null): Pengadaan
    {
        return Pengadaan::create([
            'tanggal' => $tanggal,
            'periode' => $periode,
            'sumber' => $sumber,
            'status' => $status,
            'admin_id' => $this->admin->id,
        ]);
    }
}
