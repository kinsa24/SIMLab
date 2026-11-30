<?php

namespace Tests\Feature\User;

use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfilUpdateTest extends TestCase
{
    use RefreshDatabase;

    private Mahasiswa $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mahasiswa = Mahasiswa::create([
            'identifier' => '70000099',
            'nama_lengkap' => 'Test Profil User',
            'prodi' => 'TI',
            'email' => 'profil-mahasiswa@example.com',
            'password' => Hash::make('password'),
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Test 123',
        ]);

        $this->actingAs($this->mahasiswa, 'mahasiswa');
    }

    public function test_ubah_password_kuat_berhasil(): void
    {
        $this->post(route('mahasiswa.profil.update'), [
            'current_password' => 'password',
            'password' => 'Passwordbaru123',
            'password_confirmation' => 'Passwordbaru123',
        ])->assertSessionHas('success');

        $this->assertTrue(
            Hash::check('Passwordbaru123', $this->mahasiswa->fresh()->password)
        );
    }

    public function test_ubah_password_tanpa_angka_ditolak(): void
    {
        $this->post(route('mahasiswa.profil.update'), [
            'current_password' => 'password',
            'password' => 'PasswordLemah',
            'password_confirmation' => 'PasswordLemah',
        ])->assertSessionHasErrors(['password']);

        $this->assertTrue(
            Hash::check('password', $this->mahasiswa->fresh()->password)
        );
    }

    public function test_ubah_password_dengan_password_saat_ini_salah_ditolak(): void
    {
        $this->post(route('mahasiswa.profil.update'), [
            'current_password' => 'password-salah',
            'password' => 'Passwordbaru123',
            'password_confirmation' => 'Passwordbaru123',
        ])->assertSessionHasErrors(['current_password']);

        $this->assertTrue(
            Hash::check('password', $this->mahasiswa->fresh()->password)
        );
    }

    public function test_identitas_mahasiswa_diabaikan(): void
    {
        $this->post(route('mahasiswa.profil.update'), [
            'identitas' => 'nim-baru@example.com',
        ])->assertSessionHas('success');

        $this->assertSame('profil-mahasiswa@example.com', $this->mahasiswa->fresh()->email);
        $this->assertSame('70000099', $this->mahasiswa->fresh()->identifier);
    }
}
