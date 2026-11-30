<?php

namespace Tests\Feature;

use App\Models\Admin\Admin;
use App\Models\Dosen;
use App\Models\Laboran;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Boot skeleton di `resources/views/app.blade.php` tampil sebelum Vue ter-mount.
 *
 * Skeleton sengaja hanya dipakai di dalam sistem (admin, dosen, mahasiswa).
 * Landing page publik dan halaman autentikasi tidak memakai skeleton agar
 * tampilan pertama mereka tidak tertutup lapisan loading.
 */
class BootSkeletonTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Admin
    {
        return Admin::create([
            'nip' => '77777777',
            'nama_lengkap' => 'Boot Admin',
            'email' => 'bootskeleton@example.com',
            'password' => Hash::make('password'),
        ]);
    }

    private function laboran(): Laboran
    {
        return Laboran::create([
            'username' => 'boot.laboran',
            'nama_lengkap' => 'Boot Laboran',
            'email' => 'laboran-bootskeleton@example.com',
            'password' => 'password',
        ]);
    }

    private function pengguna(string $role): Mahasiswa|Dosen
    {
        if ($role === Dosen::ROLE) {
            return Dosen::create([
                'identifier' => '90000001',
                'nama_lengkap' => 'Boot '.ucfirst($role),
                'email' => $role.'-bootskeleton@example.com',
                'password' => Hash::make('password'),
            ]);
        }

        return Mahasiswa::create([
            'identifier' => '90000002',
            'nama_lengkap' => 'Boot '.ucfirst($role),
            'prodi' => 'TI',
            'email' => $role.'-bootskeleton@example.com',
            'password' => Hash::make('password'),
        ]);
    }

    public function test_dashboard_admin_memakai_boot_skeleton(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('id="boot-skeleton"', false);
    }

    public function test_halaman_daftar_admin_memakai_boot_skeleton(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/peminjaman')
            ->assertOk()
            ->assertSee('id="boot-skeleton"', false);
    }

    public function test_dashboard_mahasiswa_memakai_boot_skeleton(): void
    {
        $this->actingAs($this->pengguna(Mahasiswa::ROLE), 'mahasiswa')
            ->get('/mahasiswa/dashboard')
            ->assertOk()
            ->assertSee('id="boot-skeleton"', false);
    }

    public function test_dashboard_dosen_memakai_boot_skeleton(): void
    {
        $this->actingAs($this->pengguna(Dosen::ROLE), 'dosen')
            ->get('/dosen/dashboard')
            ->assertOk()
            ->assertSee('id="boot-skeleton"', false);
    }

    public function test_dashboard_laboran_memakai_boot_skeleton(): void
    {
        $this->actingAs($this->laboran(), 'laboran')
            ->get('/laboran/dashboard')
            ->assertOk()
            ->assertSee('id="boot-skeleton"', false);
    }

    public function test_profil_admin_memakai_boot_skeleton(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/profil')
            ->assertOk()
            ->assertSee('id="boot-skeleton"', false);
    }

    public function test_profil_laboran_memakai_boot_skeleton(): void
    {
        $this->actingAs($this->laboran(), 'laboran')
            ->get('/laboran/profil')
            ->assertOk()
            ->assertSee('id="boot-skeleton"', false);
    }

    public function test_profil_dosen_memakai_boot_skeleton(): void
    {
        $this->actingAs($this->pengguna(Dosen::ROLE), 'dosen')
            ->get('/dosen/profil')
            ->assertOk()
            ->assertSee('id="boot-skeleton"', false);
    }

    /**
     * Area konten boot skeleton dipakai app.ts untuk memasang skeleton halaman
     * yang dituju, menggantikan blok judul generik.
     */
    public function test_area_konten_boot_skeleton_tersedia(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/pengadaan')
            ->assertOk()
            ->assertSee('id="boot-skeleton-konten"', false);
    }

    public function test_halaman_login_tidak_memakai_boot_skeleton(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('id="boot-skeleton"', false);
    }

    public function test_halaman_publik_tidak_memakai_boot_skeleton(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('id="boot-skeleton"', false);
    }
}
