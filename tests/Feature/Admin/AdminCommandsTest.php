<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Dosen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCommandsTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(string $nip = '123456789012', string $email = 'admin@example.com'): Admin
    {
        return Admin::create([
            'nip' => $nip,
            'nama_lengkap' => 'Admin Test',
            'email' => $email,
            'password' => 'password123',
        ]);
    }

    private function buatDosen(string $email = 'dosen@example.com'): Dosen
    {
        return Dosen::create([
            'identifier' => '198701012020000000',
            'nama_lengkap' => 'Dosen Test',
            'email' => $email,
            'password' => 'password123',
            'is_active' => true,
        ]);
    }

    public function test_create_menyimpan_email_dan_hash_password(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Username admin', '123456789012')
            ->expectsQuestion('Nama lengkap', 'Admin Baru')
            ->expectsQuestion('Email', 'Admin@Example.com')
            ->expectsQuestion('Password (min. 8 karakter)', 'rahasia123')
            ->assertSuccessful();

        $admin = Admin::where('nip', '123456789012')->first();

        $this->assertNotNull($admin);
        $this->assertSame('Admin Baru', $admin->nama_lengkap);
        $this->assertSame('admin@example.com', $admin->email);
        $this->assertTrue(Hash::check('rahasia123', $admin->password));
    }

    public function test_create_menolak_email_tidak_valid(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Username admin', '123456789012')
            ->expectsQuestion('Nama lengkap', 'Admin Baru')
            ->expectsQuestion('Email', 'bukan-email')
            ->assertFailed();

        $this->assertDatabaseMissing('admins', ['nip' => '123456789012']);
    }

    public function test_create_menolak_email_milik_admin_lain(): void
    {
        $this->buatAdmin();

        $this->artisan('admin:create')
            ->expectsQuestion('Username admin', '220209502167')
            ->expectsQuestion('Nama lengkap', 'Admin Lain')
            ->expectsQuestion('Email', 'admin@example.com')
            ->assertFailed();

        $this->assertDatabaseMissing('admins', ['nip' => '220209502167']);
    }

    public function test_create_menolak_email_milik_dosen(): void
    {
        $this->buatDosen();

        $this->artisan('admin:create')
            ->expectsQuestion('Username admin', '123456789012')
            ->expectsQuestion('Nama lengkap', 'Admin Baru')
            ->expectsQuestion('Email', 'dosen@example.com')
            ->assertFailed();

        $this->assertDatabaseMissing('admins', ['nip' => '123456789012']);
    }

    public function test_create_boleh_dijalankan_ulang_untuk_nip_yang_sama(): void
    {
        $this->buatAdmin();

        $this->artisan('admin:create')
            ->expectsQuestion('Username admin', '123456789012')
            ->expectsQuestion('Nama lengkap', 'Nama Baru')
            ->expectsQuestion('Email', 'admin@example.com')
            ->expectsQuestion('Password (min. 8 karakter)', 'rahasia456')
            ->assertSuccessful();

        $this->assertSame(1, Admin::count());
        $this->assertDatabaseHas('admins', [
            'nip' => '123456789012',
            'nama_lengkap' => 'Nama Baru',
        ]);
    }

    public function test_update_mengubah_nip_nama_dan_email(): void
    {
        $admin = $this->buatAdmin();

        $this->artisan('admin:update')
            ->expectsQuestion('Username admin yang akan diubah', $admin->nip)
            ->expectsQuestion('Username baru', '220209502167')
            ->expectsQuestion('Nama lengkap baru', 'Nama Baru')
            ->expectsQuestion('Email baru', 'baru@example.com')
            ->expectsConfirmation('Yakin ingin menyimpan perubahan?', 'yes')
            ->assertSuccessful();

        $admin->refresh();

        $this->assertSame('220209502167', $admin->nip);
        $this->assertSame('Nama Baru', $admin->nama_lengkap);
        $this->assertSame('baru@example.com', $admin->email);
    }

    public function test_update_menerima_email_sendiri_tanpa_menolak(): void
    {
        $admin = $this->buatAdmin();

        $this->artisan('admin:update')
            ->expectsQuestion('Username admin yang akan diubah', $admin->nip)
            ->expectsQuestion('Username baru', $admin->nip)
            ->expectsQuestion('Nama lengkap baru', $admin->nama_lengkap)
            ->expectsQuestion('Email baru', $admin->email)
            ->expectsConfirmation('Yakin ingin menyimpan perubahan?', 'yes')
            ->assertSuccessful();

        $this->assertSame('admin@example.com', $admin->fresh()->email);
    }

    public function test_update_menolak_email_milik_dosen(): void
    {
        $admin = $this->buatAdmin();
        $this->buatDosen();

        $this->artisan('admin:update')
            ->expectsQuestion('Username admin yang akan diubah', $admin->nip)
            ->expectsQuestion('Username baru', $admin->nip)
            ->expectsQuestion('Nama lengkap baru', $admin->nama_lengkap)
            ->expectsQuestion('Email baru', 'dosen@example.com')
            ->assertFailed();

        $this->assertSame('admin@example.com', $admin->fresh()->email);
    }

    public function test_list_dan_show_menampilkan_email(): void
    {
        $admin = $this->buatAdmin();

        $this->artisan('admin:list')
            ->expectsOutputToContain($admin->email)
            ->assertSuccessful();

        $this->artisan('admin:show')
            ->expectsQuestion('Username admin', $admin->nip)
            ->expectsOutputToContain($admin->email)
            ->assertSuccessful();
    }
}
