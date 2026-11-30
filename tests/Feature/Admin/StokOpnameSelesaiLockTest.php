<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Satuan;
use App\Models\Admin\StokOpname;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StokOpnameSelesaiLockTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Barang $barang;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '90000012',
            'nama_lengkap' => 'Test Admin Opname Lock',
            'email' => 'adminopnamelock@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->actingAs($this->admin, 'admin');

        $lab = Laboratorium::create(['nama_lab' => 'Embedded System']);
        $jenis = JenisBarang::create(['nama_jenis' => 'Alat']);
        $kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $satuan = Satuan::create(['nama_satuan' => 'pcs']);

        $this->barang = Barang::create([
            'kode_barang' => 'BRG-0001',
            'nama_barang' => 'Oscilloscope',
            'stok' => 10,
            'jenis_id' => $jenis->id,
            'kategori_id' => $kategori->id,
            'satuan_id' => $satuan->id,
            'laboratorium_id' => $lab->id,
        ]);
    }

    public function test_destroy_draft_berhasil_tanpa_menyentuh_stok(): void
    {
        $opname = StokOpname::create(['tanggal_opname' => '2026-01-05']);

        $this->delete("/admin/stok-opname/{$opname->tanggal_opname->toDateString()}/{$opname->id}")
            ->assertRedirect(route('stok-opname.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('stok_opnames', ['id' => $opname->id]);
        $this->assertSame(10, $this->barang->fresh()->stok);
    }

    public function test_destroy_selesai_ditolak(): void
    {
        $opname = StokOpname::create([
            'tanggal_opname' => '2026-01-05',
            'status' => 'selesai',
        ]);

        $this->from('http://localhost/admin/stok-opname')
            ->delete("/admin/stok-opname/{$opname->tanggal_opname->toDateString()}/{$opname->id}")
            ->assertRedirect('http://localhost/admin/stok-opname')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('stok_opnames', [
            'id' => $opname->id,
            'status' => 'selesai',
        ]);
        $this->assertSame(10, $this->barang->fresh()->stok);
    }
}
