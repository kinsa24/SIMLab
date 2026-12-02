<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Inventaris;
use App\Models\Admin\Laboratorium;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * CRUD register aset "Data Inventaris": tambah, ubah, hapus, validasi.
 */
class InventarisTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Laboratorium $lab;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->admin = Admin::create([
            'nip' => '90000041',
            'nama_lengkap' => 'Admin Inventaris',
            'email' => 'admininventaris@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($this->admin, 'admin');

        $this->lab = Laboratorium::create(['nama_lab' => 'Lab Inventaris']);
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function payload(array $override = []): array
    {
        return array_merge([
            'kode_barang' => '02.03.01.01.001',
            'nup' => '12345678',
            'nama_barang' => 'Komputer Desktop',
            'merk_tipe' => 'Lenovo ThinkCentre M70q',
            'tahun_perolehan' => 2023,
            'jumlah' => 2,
            'laboratorium_id' => $this->lab->id,
            'kondisi' => 'B',
            'keterangan' => 'Unit praktikum',
        ], $override);
    }

    public function test_tambah_inventaris_tanpa_foto(): void
    {
        $this->post('/admin/inventaris', $this->payload())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('inventaris', [
            'kode_barang' => '02.03.01.01.001',
            'nama_barang' => 'Komputer Desktop',
            'tahun_perolehan' => 2023,
            'jumlah' => 2,
            'laboratorium_id' => $this->lab->id,
            'kondisi' => 'B',
            'foto' => null,
        ]);
    }

    public function test_tambah_inventaris_dengan_foto(): void
    {
        $this->post('/admin/inventaris', $this->payload([
            'foto' => UploadedFile::fake()->image('aset.jpg'),
        ]))->assertSessionHasNoErrors();

        $inventaris = Inventaris::firstOrFail();

        $this->assertNotNull($inventaris->foto);
        Storage::disk('public')->assertExists($inventaris->foto);
    }

    public function test_update_inventaris_dan_ganti_foto(): void
    {
        $path = UploadedFile::fake()->image('lama.jpg')->store('inventaris', 'public');
        $inventaris = Inventaris::create($this->payload(['foto' => $path]));

        // Modal edit mengirim POST + _method=put agar file ikut terkirim.
        $this->post("/admin/inventaris/{$inventaris->id}", [
            '_method' => 'put',
            'nama_barang' => 'Komputer Desktop Baru',
            'tahun_perolehan' => 2024,
            'jumlah' => 3,
            'laboratorium_id' => $this->lab->id,
            'kondisi' => 'RR',
            'foto' => UploadedFile::fake()->image('baru.png'),
        ])->assertSessionHasNoErrors();

        $inventaris->refresh();

        $this->assertSame('Komputer Desktop Baru', $inventaris->nama_barang);
        $this->assertSame(2024, $inventaris->tahun_perolehan);
        $this->assertSame(3, $inventaris->jumlah);
        $this->assertSame('RR', $inventaris->kondisi);
        $this->assertNotSame($path, $inventaris->foto);
        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertExists($inventaris->foto);
    }

    public function test_hapus_inventaris_menghapus_fotonya(): void
    {
        $path = UploadedFile::fake()->image('hapus.jpg')->store('inventaris', 'public');
        $inventaris = Inventaris::create($this->payload(['foto' => $path]));

        $this->delete("/admin/inventaris/{$inventaris->id}")
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('inventaris', ['id' => $inventaris->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_validasi_gagal_saat_data_tidak_lengkap(): void
    {
        $this->post('/admin/inventaris', [
            'nama_barang' => '',
            'tahun_perolehan' => date('Y') + 1,
            'jumlah' => 0,
            'laboratorium_id' => 999999,
            'kondisi' => 'X',
        ])->assertSessionHasErrors([
            'nama_barang',
            'tahun_perolehan',
            'jumlah',
            'laboratorium_id',
            'kondisi',
        ]);

        $this->assertDatabaseCount('inventaris', 0);
    }

    public function test_laboratorium_tidak_bisa_dihapus_bila_punya_inventaris(): void
    {
        Inventaris::create($this->payload());

        $this->delete("/admin/laboratorium/{$this->lab->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('laboratoriums', ['id' => $this->lab->id]);
    }

    public function test_foto_lebih_dari_5_mb_ditolak(): void
    {
        $this->post('/admin/inventaris', $this->payload([
            'foto' => UploadedFile::fake()->image('besar.jpg')->size(6000),
        ]))->assertSessionHasErrors([
            'foto' => 'Ukuran foto maksimal 5 MB.',
        ]);

        $this->assertDatabaseCount('inventaris', 0);
    }

    public function test_foto_dengan_format_tidak_didukung_ditolak(): void
    {
        $this->post('/admin/inventaris', $this->payload([
            'foto' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ]))->assertSessionHasErrors([
            'foto' => 'Foto harus berupa gambar.',
        ]);

        $this->assertDatabaseCount('inventaris', 0);
    }
}
