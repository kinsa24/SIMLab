<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Dosen;
use App\Models\Laboran;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardPenggunaTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '77777777',
            'nama_lengkap' => 'Test Admin',
            'email' => 'adminpengguna@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($this->admin, 'admin');
    }

    private function buatMahasiswa(string $identifier, bool $aktif = true): Mahasiswa
    {
        return Mahasiswa::create([
            'identifier' => $identifier,
            'nama_lengkap' => 'Mahasiswa '.$identifier,
            'prodi' => 'Teknik Informatika',
            'email' => 'mhs'.$identifier.'@example.com',
            'password' => Hash::make('password'),
            'is_active' => $aktif,
        ]);
    }

    private function buatDosen(string $identifier, bool $aktif = true): Dosen
    {
        return Dosen::create([
            'identifier' => $identifier,
            'nama_lengkap' => 'Dosen '.$identifier,
            'email' => 'dosen'.$identifier.'@example.com',
            'password' => Hash::make('password'),
            'is_active' => $aktif,
        ]);
    }

    public function test_menghitung_mahasiswa_dan_dosen_aktif_saja(): void
    {
        $this->buatMahasiswa('101');
        $this->buatMahasiswa('102');
        $this->buatMahasiswa('103', aktif: false);
        $this->buatDosen('201');

        // Laboran aktif tidak boleh ikut dihitung.
        Laboran::create([
            'username' => 'laboran1',
            'nama_lengkap' => 'Laboran Satu',
            'email' => 'laboran1@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->where('pengguna.total', 3));
    }

    public function test_dosen_nonaktif_tidak_dihitung(): void
    {
        $this->buatMahasiswa('101');
        $this->buatDosen('201', aktif: false);

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->where('pengguna.total', 1));
    }

    public function test_tanpa_pengguna_total_nol(): void
    {
        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->where('pengguna.total', 0));
    }
}