<?php

namespace Tests\Feature\User;

use App\Models\Admin\Admin;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Dosen login memakai Gmail, jadi halaman profil dosen mengizinkan
 * penggantian Gmail lewat kolom identitas di kartu Security.
 */
class DosenProfilEmailTest extends TestCase
{
    use RefreshDatabase;

    private function buatDosen(
        string $email = 'dosen.utama@example.com',
        string $identifier = '198203012011011003',
    ): Dosen {
        return Dosen::create([
            'identifier' => $identifier,
            'nama_lengkap' => 'Dosen Utama',
            'email' => $email,
            'password' => 'password',
            'is_active' => true,
        ]);
    }

    public function test_dosen_dapat_mengubah_gmail(): void
    {
        $dosen = $this->buatDosen();

        $this->actingAs($dosen, 'dosen')
            ->post(route('dosen.profil.update'), [
                'identitas' => 'gmail.baru@example.com',
            ])
            ->assertSessionHas('success');

        $this->assertSame('gmail.baru@example.com', $dosen->fresh()->email);
    }

    public function test_gmail_dosen_duplikat_ditolak(): void
    {
        $this->buatDosen('sudah.dipakai@example.com', '198203012011011004');
        $dosen = $this->buatDosen();

        $this->actingAs($dosen, 'dosen')
            ->post(route('dosen.profil.update'), [
                'identitas' => 'sudah.dipakai@example.com',
            ])
            ->assertSessionHasErrors(['identitas']);

        $this->assertSame('dosen.utama@example.com', $dosen->fresh()->email);
    }

    public function test_gmail_dosen_bentrok_akun_mahasiswa_ditolak(): void
    {
        Mahasiswa::create([
            'identifier' => '70000099',
            'nama_lengkap' => 'Mahasiswa Lain',
            'email' => 'mahasiswa.lain@example.com',
            'password' => 'password',
        ]);

        $dosen = $this->buatDosen();

        $this->actingAs($dosen, 'dosen')
            ->post(route('dosen.profil.update'), [
                'identitas' => 'mahasiswa.lain@example.com',
            ])
            ->assertSessionHasErrors(['identitas']);
    }

    public function test_gmail_dosen_bentrok_akun_admin_ditolak(): void
    {
        Admin::create([
            'nip' => '90000123',
            'nama_lengkap' => 'Admin Lain',
            'email' => 'admin.lain@example.com',
            'password' => 'password',
        ]);

        $dosen = $this->buatDosen();

        $this->actingAs($dosen, 'dosen')
            ->post(route('dosen.profil.update'), [
                'identitas' => 'admin.lain@example.com',
            ])
            ->assertSessionHasErrors(['identitas']);
    }

    public function test_gmail_dosen_diabaikan_jika_kosong(): void
    {
        $dosen = $this->buatDosen();

        $this->actingAs($dosen, 'dosen')
            ->post(route('dosen.profil.update'), [
                'identitas' => '',
            ])
            ->assertSessionHas('success');

        $this->assertSame('dosen.utama@example.com', $dosen->fresh()->email);
    }
}
