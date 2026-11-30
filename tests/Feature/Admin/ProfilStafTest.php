<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Laboran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Halaman profil akun staf (admin & laboran): menampilkan identitas akun dan
 * memperbarui password memakai guard yang sesuai.
 */
class ProfilStafTest extends TestCase
{
    use RefreshDatabase;

    private function buatLaboran(): Laboran
    {
        return Laboran::create([
            'username' => 'ahmad.fauzi',
            'nama_lengkap' => 'Ahmad Fauzi',
            'email' => 'ahmad.fauzi@example.com',
            'password' => 'password',
        ]);
    }

    private function buatAdmin(): Admin
    {
        return Admin::create([
            'nip' => '90000123',
            'nama_lengkap' => 'Admin Utama',
            'email' => 'admin.utama@example.com',
            'password' => Hash::make('password'),
        ]);
    }

    public function test_laboran_melihat_halaman_profil_di_area_laboran(): void
    {
        $laboran = $this->buatLaboran();

        $this->actingAs($laboran, 'laboran')
            ->get('/laboran/profil')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Profil/Profil')
                ->where('user.role', 'laboran')
                ->where('user.identifier', 'ahmad.fauzi')
                ->where('user.nama_lengkap', 'Ahmad Fauzi'));
    }

    public function test_admin_melihat_halaman_profil_di_area_admin(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin, 'admin')
            ->get('/admin/profil')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Profil/Profil')
                ->where('user.role', 'admin')
                ->where('user.identifier', '90000123'));
    }

    public function test_laboran_dapat_mengubah_password(): void
    {
        $laboran = $this->buatLaboran();

        $this->actingAs($laboran, 'laboran')
            ->post('/laboran/profil', [
                'current_password' => 'password',
                'password' => 'Passwordbaru123',
                'password_confirmation' => 'Passwordbaru123',
            ])
            ->assertSessionHas('success');

        $this->assertTrue(
            Hash::check('Passwordbaru123', $laboran->fresh()->password)
        );
    }

    public function test_password_laboran_dengan_password_saat_ini_salah_ditolak(): void
    {
        $laboran = $this->buatLaboran();

        $this->actingAs($laboran, 'laboran')
            ->post('/laboran/profil', [
                'current_password' => 'password-salah',
                'password' => 'Passwordbaru123',
                'password_confirmation' => 'Passwordbaru123',
            ])
            ->assertSessionHasErrors(['current_password']);

        $this->assertTrue(
            Hash::check('password', $laboran->fresh()->password)
        );
    }

    public function test_admin_dapat_mengubah_password(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin, 'admin')
            ->post('/admin/profil', [
                'current_password' => 'password',
                'password' => 'Passwordbaru123',
                'password_confirmation' => 'Passwordbaru123',
            ])
            ->assertSessionHas('success');

        $this->assertTrue(
            Hash::check('Passwordbaru123', $admin->fresh()->password)
        );
    }

    public function test_laboran_dapat_mengubah_username(): void
    {
        $laboran = $this->buatLaboran();

        $this->actingAs($laboran, 'laboran')
            ->post('/laboran/profil', [
                'identitas' => 'ahmad.baru',
            ])
            ->assertSessionHas('success');

        $this->assertSame('ahmad.baru', $laboran->fresh()->username);
    }

    public function test_username_laboran_duplikat_ditolak(): void
    {
        $this->buatLaboran();

        $lain = Laboran::create([
            'username' => 'budi.santoso',
            'nama_lengkap' => 'Budi Santoso',
            'email' => 'budi.santoso@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($lain, 'laboran')
            ->post('/laboran/profil', [
                'identitas' => 'ahmad.fauzi',
            ])
            ->assertSessionHasErrors(['identitas']);

        $this->assertSame('budi.santoso', $lain->fresh()->username);
    }

    public function test_admin_dapat_mengubah_username(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin, 'admin')
            ->post('/admin/profil', [
                'identitas' => '90000999',
            ])
            ->assertSessionHas('success');

        $this->assertSame('90000999', $admin->fresh()->nip);
    }

    public function test_username_admin_duplikat_ditolak(): void
    {
        $this->buatAdmin();

        $lain = Admin::create([
            'nip' => '90000777',
            'nama_lengkap' => 'Admin Kedua',
            'email' => 'admin.kedua@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($lain, 'admin')
            ->post('/admin/profil', [
                'identitas' => '90000123',
            ])
            ->assertSessionHasErrors(['identitas']);

        $this->assertSame('90000777', $lain->fresh()->nip);
    }

    public function test_username_kosong_tidak_mengubah_identitas(): void
    {
        $laboran = $this->buatLaboran();

        $this->actingAs($laboran, 'laboran')
            ->post('/laboran/profil', [
                'identitas' => '',
            ])
            ->assertSessionHas('success');

        $this->assertSame('ahmad.fauzi', $laboran->fresh()->username);
    }

    public function test_laboran_tidak_dapat_membuka_profil_area_admin(): void
    {
        $this->actingAs($this->buatLaboran(), 'laboran')
            ->get('/admin/profil')
            ->assertForbidden();
    }

    public function test_admin_tidak_dapat_membuka_profil_area_laboran(): void
    {
        $this->actingAs($this->buatAdmin(), 'admin')
            ->get('/laboran/profil')
            ->assertForbidden();
    }
}
