<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Laboratorium;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Foto laboratorium di modal edit: pratinjau kecil + tombol "Hapus foto".
 * Hapus foto harus membuang file lama dan mengosongkan kolom foto.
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

    private function buatLabDenganFoto(): Laboratorium
    {
        $path = UploadedFile::fake()->image('lab.jpg')->store('laboratorium', 'public');

        return Laboratorium::create([
            'nama_lab' => 'Lab Foto',
            'foto' => $path,
        ]);
    }

    public function test_hapus_foto_menghapus_file_dan_kolom(): void
    {
        $lab = $this->buatLabDenganFoto();
        $path = $lab->foto;

        Storage::disk('public')->assertExists($path);

        $this->put("/admin/laboratorium/{$lab->id}", [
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

        $this->put("/admin/laboratorium/{$lab->id}", [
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
        $this->post("/admin/laboratorium/{$lab->id}", [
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
}
