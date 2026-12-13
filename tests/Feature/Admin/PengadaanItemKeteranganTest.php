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

class PengadaanItemKeteranganTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Barang $barang;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '90000043',
            'nama_lengkap' => 'Test Admin Keterangan',
            'email' => 'keterangan@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->actingAs($this->admin, 'admin');

        $laboratorium = Laboratorium::create(['nama_lab' => 'Lab Keterangan']);
        $jenis = JenisBarang::create(['nama_jenis' => 'Alat', 'wajib_dikembalikan' => true]);
        $kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $satuan = Satuan::create(['nama_satuan' => 'Unit']);
        $this->barang = Barang::create([
            'kode_barang' => 'BRG-KET-001',
            'nama_barang' => 'Access Point',
            'stok' => 0,
            'jenis_id' => $jenis->id,
            'kategori_id' => $kategori->id,
            'satuan_id' => $satuan->id,
            'laboratorium_id' => $laboratorium->id,
        ]);
    }

    public function test_keterangan_tersimpan_saat_create_pengadaan(): void
    {
        $this->post(route('pengadaan.store'), [
            'tanggal' => '2026-11-10',
            'periode' => 'TA 2026/2027',
            'sumber' => 'PNBP',
            'status' => 'draft',
            'items' => [
                [
                    'barang_id' => $this->barang->id,
                    'jumlah' => 3,
                    'keterangan' => 'Untuk lab jaringan',
                ],
            ],
        ])->assertRedirect(route('pengadaan.index'));

        $this->assertDatabaseHas('barang_masuks', [
            'barang_id' => $this->barang->id,
            'jumlah' => 3,
            'keterangan' => 'Untuk lab jaringan',
        ]);
    }

    public function test_keterangan_tersimpan_saat_simpan_draft(): void
    {
        $pengadaan = Pengadaan::create([
            'tanggal' => '2026-11-11',
            'periode' => 'TA 2026/2027',
            'status' => Pengadaan::STATUS_DRAFT,
            'admin_id' => $this->admin->id,
        ]);

        $this->put(route('pengadaan.simpan-draft', [
            $pengadaan->tanggal->toDateString(),
            $pengadaan,
        ]), [
            'periode' => 'TA 2026/2027',
            'sumber' => 'PNBP',
            'items' => [
                [
                    'barang_id' => $this->barang->id,
                    'jumlah' => 4,
                    'keterangan' => 'Cadangan',
                ],
            ],
        ])->assertRedirect(route('pengadaan.index'));

        $this->assertDatabaseHas('barang_masuks', [
            'pengadaan_id' => $pengadaan->id,
            'barang_id' => $this->barang->id,
            'jumlah' => 4,
            'keterangan' => 'Cadangan',
        ]);
    }
}
