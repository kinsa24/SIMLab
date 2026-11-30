<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Pengadaan;
use App\Models\Admin\Satuan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PengadaanStateTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Laboratorium $lab;

    private JenisBarang $jenis;

    private Kategori $kategori;

    private Satuan $satuan;

    private int $kodeSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '90000003',
            'nama_lengkap' => 'Test Admin BarangMasuk',
            'email' => 'adminbarangmasuk@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->actingAs($this->admin, 'admin');

        $this->lab = Laboratorium::create(['nama_lab' => 'Embedded System']);
        $this->jenis = JenisBarang::create(['nama_jenis' => 'Alat', 'wajib_dikembalikan' => true]);
        $this->kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $this->satuan = Satuan::create(['nama_satuan' => 'pcs']);
    }

    private function buatBarang(string $nama): Barang
    {
        $this->kodeSeq++;

        return Barang::create([
            'kode_barang' => sprintf('BRG-%04d', $this->kodeSeq),
            'nama_barang' => $nama,
            'stok' => 5,
            'jenis_id' => $this->jenis->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $this->lab->id,
        ]);
    }

    private function buatPengadaan(string $tanggal = '2026-01-15'): Pengadaan
    {
        return Pengadaan::create([
            'tanggal' => $tanggal,
            'periode' => 'Januari 2026',
            'admin_id' => $this->admin->id,
        ]);
    }

    public function test_destroy_kembali_ke_url_asal_dengan_query(): void
    {
        $pengadaan = $this->buatPengadaan();

        $this->from('http://localhost/admin/pengadaan?page=2&q=Januari')
            ->delete("/admin/pengadaan/{$pengadaan->tanggal->toDateString()}/{$pengadaan->id}")
            ->assertRedirect('http://localhost/admin/pengadaan?page=2&q=Januari');
    }

    public function test_show_selalu_mengirim_barangs_untuk_tabel_inline(): void
    {
        $this->buatBarang('Barang A');
        $pengadaan = $this->buatPengadaan();

        $this->get("/admin/pengadaan/{$pengadaan->tanggal->toDateString()}/{$pengadaan->id}")
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Pengadaan/DetailPengadaan/index')
                ->has('pengadaan')
                ->has('barangs', 1));
    }

    public function test_partial_reload_hanya_barangs(): void
    {
        $this->buatBarang('Barang A');
        $this->buatBarang('Barang B');
        $pengadaan = $this->buatPengadaan();

        $this->get("/admin/pengadaan/{$pengadaan->tanggal->toDateString()}/{$pengadaan->id}", [
            'X-Inertia-Partial-Component' => 'Admin/Pengadaan/DetailPengadaan/index',
            'X-Inertia-Partial-Data' => 'barangs',
        ])
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Pengadaan/DetailPengadaan/index')
                ->has('barangs', 2)
                ->where('barangs.0.nama_barang', 'Barang A')
                ->where('barangs.0.satuan.nama_satuan', 'pcs')
                ->missing('pengadaan'));
    }
}
