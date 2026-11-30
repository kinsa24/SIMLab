<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Test ini fokus ke field register, bukan captcha
        config(['captcha.disable' => true]);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_mahasiswa_can_register(): void
    {
        $response = $this->post('/register', [
            'identifier' => '2301001',
            'nama_lengkap' => 'User Testing',
            'email' => 'testing@example.com',
            'prodi' => 'TK',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Pendidikan No. 1',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'captcha' => 'bypass',
        ]);

        // Registrasi berhasil tapi BELUM login — diarahkan ke halaman login
        $this->assertGuest('mahasiswa');
        $response->assertRedirect(route('login', absolute: false));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('mahasiswas', [
            'identifier' => '2301001',
            'email' => 'testing@example.com',
        ]);
    }

    public function test_register_password_lemah_ditolak(): void
    {
        $response = $this->post('/register', [
            'identifier' => '2301005',
            'nama_lengkap' => 'User Password Lemah',
            'email' => 'lemah@example.com',
            'prodi' => 'TK',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Pendidikan No. 1',
            'password' => 'password1',
            'password_confirmation' => 'password1',
            'captcha' => 'bypass',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('mahasiswas', ['identifier' => '2301005']);
    }

    public function test_register_tanpa_email_ditolak(): void
    {
        $response = $this->post('/register', [
            'identifier' => '2301002',
            'nama_lengkap' => 'User Tanpa Email',
            'prodi' => 'TK',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Pendidikan No. 1',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'captcha' => 'bypass',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('mahasiswas', ['identifier' => '2301002']);
    }

    public function test_email_duplikat_ditolak(): void
    {
        $this->post('/register', [
            'identifier' => '2301003',
            'nama_lengkap' => 'User Pertama',
            'email' => 'duplikat@example.com',
            'prodi' => 'TK',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Pendidikan No. 1',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'captcha' => 'bypass',
        ])->assertRedirect(route('login', absolute: false));

        $this->post('/register', [
            'identifier' => '2301004',
            'nama_lengkap' => 'User Kedua',
            'email' => 'duplikat@example.com',
            'prodi' => 'TK',
            'no_hp' => '081234567891',
            'alamat' => 'Jl. Pendidikan No. 2',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'captcha' => 'bypass',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('mahasiswas', ['identifier' => '2301004']);
    }

    public function test_register_terkunci_setelah_10_percobaan(): void
    {
        // 10 request -> rate limit aktif (hit dihitung tiap submit)
        for ($i = 0; $i < 10; $i++) {
            $this->post('/register', ['identifier' => '2309000']);
        }

        // Percobaan ke-11 ditolak dengan pesan terkunci
        $response = $this->post('/register', [
            'identifier' => '2309001',
            'nama_lengkap' => 'User Terkunci',
            'email' => 'terkunci@example.com',
            'prodi' => 'TK',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Pendidikan No. 1',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'captcha' => 'bypass',
        ]);

        $response->assertSessionHasErrors('identifier');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan.',
            session('errors')->first('identifier')
        );
        $this->assertDatabaseMissing('mahasiswas', ['identifier' => '2309001']);
    }
}
