<?php

namespace Tests\Feature\User;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserCommandsTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $identifier = '220209500001', string $nama = 'User Test'): Mahasiswa
    {
        return Mahasiswa::create([
            'identifier' => $identifier,
            'nama_lengkap' => $nama,
            'prodi' => 'Teknik Informatika',
            'email' => "{$identifier}@example.com",
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Test',
            'password' => 'password123',
            'is_active' => true,
        ]);
    }

    public function test_create_membuat_user_dan_hash_password(): void
    {
        $this->artisan('user:create')
            ->expectsQuestion('NIM pengguna', '220209500001')
            ->expectsQuestion('Nama lengkap', 'Budi Santoso')
            ->expectsQuestion('Program studi (opsional)', 'Sistem Informasi')
            ->expectsQuestion('Email (opsional)', 'budi@example.com')
            ->expectsQuestion('No. HP (opsional)', '081200000000')
            ->expectsQuestion('Alamat (opsional)', 'Jl. Baru')
            ->expectsQuestion('Password (min. 8 karakter)', 'rahasia123')
            ->assertSuccessful();

        $user = Mahasiswa::where('identifier', '220209500001')->first();

        $this->assertNotNull($user);
        $this->assertSame(Mahasiswa::ROLE, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertSame('Budi Santoso', $user->nama_lengkap);
        $this->assertSame('Sistem Informasi', $user->prodi);
        $this->assertSame('budi@example.com', $user->email);
        $this->assertSame('081200000000', $user->no_hp);
        $this->assertSame('Jl. Baru', $user->alamat);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_create_menolak_password_kurang_dari_8_karakter(): void
    {
        $this->artisan('user:create')
            ->expectsQuestion('NIM pengguna', '220209500001')
            ->expectsQuestion('Nama lengkap', 'Budi Santoso')
            ->expectsQuestion('Program studi (opsional)', '')
            ->expectsQuestion('Email (opsional)', '')
            ->expectsQuestion('No. HP (opsional)', '')
            ->expectsQuestion('Alamat (opsional)', '')
            ->expectsQuestion('Password (min. 8 karakter)', 'pendek')
            ->assertFailed();

        $this->assertDatabaseMissing('mahasiswas', ['identifier' => '220209500001']);
    }

    public function test_list_dan_show_menampilkan_data_user(): void
    {
        $user = $this->buatUser();

        $this->artisan('user:list')
            ->expectsOutputToContain($user->nama_lengkap)
            ->assertSuccessful();

        $this->artisan('user:show')
            ->expectsQuestion('NIM/NIP pengguna', $user->identifier)
            ->expectsOutputToContain($user->email)
            ->assertSuccessful();
    }

    public function test_update_mengubah_profil_user(): void
    {
        $user = $this->buatUser();

        $this->artisan('user:update')
            ->expectsQuestion('NIM/NIP pengguna yang akan diubah', $user->identifier)
            ->expectsQuestion('NIM/NIP baru', '220209500002')
            ->expectsQuestion('Nama lengkap baru', 'Nama Baru')
            ->expectsQuestion('Program studi baru', 'Sistem Informasi')
            ->expectsQuestion('Email baru', 'baru@example.com')
            ->expectsQuestion('No. HP baru', '089999999999')
            ->expectsQuestion('Alamat baru', 'Jl. Baru')
            ->expectsConfirmation('Yakin ingin menyimpan perubahan?', 'yes')
            ->assertSuccessful();

        $user->refresh();

        $this->assertSame('220209500002', $user->identifier);
        $this->assertSame('Nama Baru', $user->nama_lengkap);
        $this->assertSame('Sistem Informasi', $user->prodi);
        $this->assertSame('baru@example.com', $user->email);
        $this->assertSame('089999999999', $user->no_hp);
        $this->assertSame('Jl. Baru', $user->alamat);
    }

    public function test_update_menolak_identifier_yang_sudah_digunakan(): void
    {
        $user = $this->buatUser();
        $this->buatUser('220209500099', 'User Lain');

        $this->artisan('user:update')
            ->expectsQuestion('NIM/NIP pengguna yang akan diubah', $user->identifier)
            ->expectsQuestion('NIM/NIP baru', '220209500099')
            ->expectsQuestion('Nama lengkap baru', $user->nama_lengkap)
            ->expectsQuestion('Program studi baru', $user->prodi)
            ->expectsQuestion('Email baru', $user->email)
            ->expectsQuestion('No. HP baru', $user->no_hp)
            ->expectsQuestion('Alamat baru', $user->alamat)
            ->assertFailed();

        $this->assertDatabaseHas('mahasiswas', ['id' => $user->id, 'identifier' => '220209500001']);
    }

    public function test_password_mengubah_password_user(): void
    {
        $user = $this->buatUser();

        $this->artisan('user:password')
            ->expectsQuestion('NIM/NIP pengguna', $user->identifier)
            ->expectsQuestion('Password baru (min. 8 karakter)', 'passwordBaru123')
            ->expectsQuestion('Konfirmasi password baru', 'passwordBaru123')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('passwordBaru123', $user->fresh()->password));
    }

    public function test_password_menolak_konfirmasi_tidak_cocok(): void
    {
        $user = $this->buatUser();

        $this->artisan('user:password')
            ->expectsQuestion('NIM/NIP pengguna', $user->identifier)
            ->expectsQuestion('Password baru (min. 8 karakter)', 'passwordBaru123')
            ->expectsQuestion('Konfirmasi password baru', 'passwordLain123')
            ->assertFailed();

        $this->assertTrue(Hash::check('password123', $user->fresh()->password));
    }

    public function test_deactivate_menonaktifkan_user_tanpa_menghapus(): void
    {
        $user = $this->buatUser();

        $this->artisan('user:deactivate')
            ->expectsQuestion('NIM/NIP pengguna yang akan dinonaktifkan', $user->identifier)
            ->expectsConfirmation('Yakin ingin menonaktifkan akun ini?', 'yes')
            ->assertSuccessful();

        $user->refresh();

        $this->assertFalse($user->is_active);
        $this->assertDatabaseHas('mahasiswas', ['id' => $user->id]);
    }

    public function test_show_menolak_identifier_yang_tidak_ditemukan(): void
    {
        $this->artisan('user:show')
            ->expectsQuestion('NIM/NIP pengguna', '999999999999')
            ->assertFailed();
    }

    public function test_update_dan_show_akun_dosen_tidak_menyentuh_kolom_mahasiswa(): void
    {
        $dosen = Dosen::create([
            'identifier' => '198203012011011003',
            'nama_lengkap' => 'Pak Guru',
            'email' => 'guru@example.com',
            'password' => 'password123',
            'is_active' => true,
        ]);

        // Dosen tidak punya prodi/no HP/alamat, jadi pertanyaan itu dilewati.
        $this->artisan('user:update')
            ->expectsQuestion('NIM/NIP pengguna yang akan diubah', $dosen->identifier)
            ->expectsQuestion('NIM/NIP baru', '198203012011011004')
            ->expectsQuestion('Nama lengkap baru', 'Pak Guru Baru')
            ->expectsQuestion('Email baru', 'guru.baru@example.com')
            ->expectsConfirmation('Yakin ingin menyimpan perubahan?', 'yes')
            ->assertSuccessful();

        $dosen->refresh();

        $this->assertSame('198203012011011004', $dosen->identifier);
        $this->assertSame('Pak Guru Baru', $dosen->nama_lengkap);
        $this->assertSame('guru.baru@example.com', $dosen->email);

        $this->assertFalse(Schema::hasColumn('dosens', 'alamat'));
        $this->assertFalse(Schema::hasColumn('dosens', 'no_hp'));

        $this->artisan('user:show')
            ->expectsQuestion('NIM/NIP pengguna', '198203012011011004')
            ->expectsOutputToContain('Pak Guru Baru')
            ->assertSuccessful();
    }
}
