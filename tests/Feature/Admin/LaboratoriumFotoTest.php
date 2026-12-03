<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\LaboratoriumLanding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * CRUD laboratorium landing page: unggah, ganti, dan hapus foto harus
 * mengelola berkas di disk public dengan benar.
 */
class LaboratoriumFotoTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->admin = Admin::create([
            'nip' => '90000031',
            'nama_lengkap' => 'Admin Foto Lab',
            'email' => 'adminfotolab@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($this->admin, 'admin');
    }

    private function buatLabDenganFoto(): LaboratoriumLanding
    {
        $path = UploadedFile::fake()->image('lab.jpg')->store('laboratorium-landing', 'public');

        return LaboratoriumLanding::create([
            'nama_lab' => 'Lab Foto',
            'foto' => $path,
        ]);
    }

    public function test_store_membuat_laboratorium_landing(): void
    {
        $this->post('/admin/informasi-publik/laboratorium', [
            'nama_lab' => 'Lab Landing Baru',
            'deskripsi' => 'Deskripsi singkat.',
            'urutan' => 3,
            'foto' => UploadedFile::fake()->image('lab.png'),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('laboratorium_landings', [
            'nama_lab' => 'Lab Landing Baru',
            'urutan' => 3,
        ]);
    }

    public function test_hapus_foto_menghapus_file_dan_kolom(): void
    {
        $lab = $this->buatLabDenganFoto();
        $path = $lab->foto;

        Storage::disk('public')->assertExists($path);

        $this->put("/admin/informasi-publik/laboratorium/{$lab->id}", [
            'nama_lab' => $lab->nama_lab,
            'hapus_foto' => true,
        ])->assertSessionHasNoErrors();

        $this->assertNull($lab->refresh()->foto);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_update_tanpa_foto_atau_hapus_tidak_mengubah_foto_lama(): void
    {
        $lab = $this->buatLabDenganFoto();
        $path = $lab->foto;

        $this->put("/admin/informasi-publik/laboratorium/{$lab->id}", [
            'nama_lab' => 'Lab Foto Baru',
        ])->assertSessionHasNoErrors();

        $lab->refresh();

        $this->assertSame('Lab Foto Baru', $lab->nama_lab);
        $this->assertSame($path, $lab->foto);
        Storage::disk('public')->assertExists($path);
    }

    public function test_unggah_foto_baru_mengganti_dan_menghapus_foto_lama(): void
    {
        $lab = $this->buatLabDenganFoto();
        $lama = $lab->foto;

        // Modal edit mengirim POST + _method=put agar file ikut terkirim.
        $this->post("/admin/informasi-publik/laboratorium/{$lab->id}", [
            '_method' => 'put',
            'nama_lab' => $lab->nama_lab,
            'foto' => UploadedFile::fake()->image('baru.png'),
        ])->assertSessionHasNoErrors();

        $lab->refresh();

        $this->assertNotNull($lab->foto);
        $this->assertNotSame($lama, $lab->foto);
        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists($lab->foto);
    }

    public function test_destroy_menghapus_baris_dan_foto(): void
    {
        $lab = $this->buatLabDenganFoto();
        $path = $lab->foto;

        $this->delete("/admin/informasi-publik/laboratorium/{$lab->id}")->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('laboratorium_landings', ['id' => $lab->id]);
        Storage::disk('public')->assertMissing($path);
    }
}