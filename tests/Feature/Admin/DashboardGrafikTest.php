<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\PeminjamanDetail;
use App\Models\Admin\Satuan;
use App\Models\Mahasiswa;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardGrafikTest extends TestCase
{
    use RefreshDatabase;

    private Mahasiswa $mahasiswa;

    private Barang $barang;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mahasiswa = Mahasiswa::create([
            'identifier' => '80000020',
            'nama_lengkap' => 'User Grafik',
            'prodi' => 'TI',
            'email' => '80000020@example.com',
            'password' => Hash::make('password'),
        ]);

        $jenis = JenisBarang::create(['nama_jenis' => 'Alat']);
        $kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $satuan = Satuan::create(['nama_satuan' => 'pcs']);
        $lab = Laboratorium::create(['nama_lab' => 'Test Lab']);

        $this->barang = Barang::create([
            'kode_barang' => 'BRG-G001',
            'nama_barang' => 'Oscilloscope',
            'stok' => 10,
            'jenis_id' => $jenis->id,
            'kategori_id' => $kategori->id,
            'satuan_id' => $satuan->id,
            'laboratorium_id' => $lab->id,
        ]);
    }

    /** @return array{bulan: array<int, array<string, int>>, tahun: array<int, int>} */
    private function grafik(): array
    {
        return $this->app->make(DashboardService::class)->ringkas()['grafik'];
    }

    private function buatPeminjaman(string $status = 'selesai'): Peminjaman
    {
        return Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $this->mahasiswa->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => '2026-01-01',
            'tanggal_rencana_kembali' => '2026-01-03',
            'status' => $status,
        ]);
    }

    private function buatDetail(
        Peminjaman $peminjaman,
        ?string $tanggalSerah = null,
        ?string $tanggalKembali = null,
    ): PeminjamanDetail {
        return PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $this->barang->id,
            'jumlah' => 1,
            'status' => 'selesai',
            'tanggal_serah' => $tanggalSerah,
            'tanggal_kembali' => $tanggalKembali,
        ]);
    }

    public function test_dua_bulan_beda_di_tahun_sama_menjadi_dua_entri(): void
    {
        $p1 = $this->buatPeminjaman();
        $this->buatDetail($p1, '2026-02-10');

        $p2 = $this->buatPeminjaman();
        $this->buatDetail($p2, '2026-03-10');

        $grafik = $this->grafik();

        $this->assertCount(2, $grafik['bulan']);
        $this->assertSame(2026, $grafik['bulan'][0]['tahun']);
        $this->assertSame(2, $grafik['bulan'][0]['bulan']);
        $this->assertSame(1, $grafik['bulan'][0]['pinjam']);
        $this->assertSame(2026, $grafik['bulan'][1]['tahun']);
        $this->assertSame(3, $grafik['bulan'][1]['bulan']);
    }

    public function test_satu_pengajuan_dengan_banyak_item_dihitung_satu(): void
    {
        $peminjaman = $this->buatPeminjaman();
        $this->buatDetail($peminjaman, '2026-02-10');
        $this->buatDetail($peminjaman, '2026-02-10');
        $this->buatDetail($peminjaman, '2026-02-11');

        $grafik = $this->grafik();

        $this->assertCount(1, $grafik['bulan']);
        $this->assertSame(1, $grafik['bulan'][0]['pinjam']);
    }

    public function test_kembali_dihitung_di_bulan_pengembalian_walau_serah_di_bulan_lain(): void
    {
        $peminjaman = $this->buatPeminjaman();
        $this->buatDetail($peminjaman, '2026-02-10', '2026-03-05');

        $grafik = $this->grafik();

        $this->assertCount(2, $grafik['bulan']);

        $feb = $grafik['bulan'][0];
        $mar = $grafik['bulan'][1];

        $this->assertSame(2, $feb['bulan']);
        $this->assertSame(1, $feb['pinjam']);
        $this->assertSame(0, $feb['kembali']);
        $this->assertSame(3, $mar['bulan']);
        $this->assertSame(0, $mar['pinjam']);
        $this->assertSame(1, $mar['kembali']);
    }

    public function test_bulan_tanpa_data_tidak_muncul(): void
    {
        $p1 = $this->buatPeminjaman();
        $this->buatDetail($p1, '2026-02-10');

        $p2 = $this->buatPeminjaman();
        $this->buatDetail($p2, '2026-05-10');

        $grafik = $this->grafik();

        $this->assertCount(2, $grafik['bulan']);
        $this->assertSame(2, $grafik['bulan'][0]['bulan']);
        $this->assertSame(5, $grafik['bulan'][1]['bulan']);
    }

    public function test_urutan_kronologis_dan_daftar_tahun_menurun(): void
    {
        $des = $this->buatPeminjaman();
        $this->buatDetail($des, '2025-12-10');

        $jan = $this->buatPeminjaman();
        $this->buatDetail($jan, '2026-01-10');

        $grafik = $this->grafik();

        $this->assertSame(2025, $grafik['bulan'][0]['tahun']);
        $this->assertSame(12, $grafik['bulan'][0]['bulan']);
        $this->assertSame(2026, $grafik['bulan'][1]['tahun']);
        $this->assertSame(1, $grafik['bulan'][1]['bulan']);
        $this->assertSame([2026, 2025], $grafik['tahun']);
    }

    public function test_tanpa_data_sama_sekali_menghasilkan_array_kosong(): void
    {
        $grafik = $this->grafik();

        $this->assertSame([], $grafik['bulan']);
        $this->assertSame([], $grafik['tahun']);
    }

    public function test_menunggu_disetujui_dan_ditolak_tidak_dihitung(): void
    {
        // Ketiganya tidak punya tanggal_serah/tanggal_kembali.
        $menunggu = $this->buatPeminjaman('menunggu');
        $this->buatDetail($menunggu);

        $disetujui = $this->buatPeminjaman('disetujui');
        $this->buatDetail($disetujui);

        $ditolak = $this->buatPeminjaman('ditolak');
        $this->buatDetail($ditolak);

        $grafik = $this->grafik();

        $this->assertSame([], $grafik['bulan']);
        $this->assertSame([], $grafik['tahun']);
    }
}
