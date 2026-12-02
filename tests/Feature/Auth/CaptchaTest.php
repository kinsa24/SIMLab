<?php

namespace Tests\Feature\Auth;

use App\Models\Admin\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CaptchaTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): Admin
    {
        return Admin::create([
            'nip' => '1987654321',
            'nama_lengkap' => 'Admin Testing',
            'password' => 'password',
        ]);
    }

    /**
     * Muat gambar captcha dan ambil kode aslinya dari cache.
     */
    private function generateCaptcha(): string
    {
        $this->get('/captcha/default')->assertOk();

        $hash = session('captcha.key');
        $code = Cache::get('captcha_'.md5($hash));

        $this->assertNotNull($code, 'Kode captcha tidak ditemukan di cache.');

        return implode('', (array) $code);
    }

    public function test_login_tanpa_captcha_ditolak(): void
    {
        $response = $this->post('/login', [
            'identifier' => '1987654321',
            'password' => 'password',
        ]);

        $this->assertGuest('admin');
        $response->assertSessionHasErrors('captcha');
    }

    public function test_login_dengan_captcha_salah_ditolak(): void
    {
        $this->makeAdmin();

        $response = $this->post('/login', [
            'identifier' => '1987654321',
            'password' => 'password',
            'captcha' => 'kode-salah',
        ]);

        $this->assertGuest('admin');
        $response->assertSessionHasErrors('captcha');
    }

    public function test_login_dengan_captcha_benar_berhasil(): void
    {
        $admin = $this->makeAdmin();
        $captcha = $this->generateCaptcha();

        $response = $this->post('/login', [
            'identifier' => $admin->nip,
            'password' => 'password',
            'captcha' => $captcha,
        ]);

        $this->assertAuthenticated('admin');
        $response->assertRedirect(route('dashboard', absolute: false).'?welcome=1');
    }

    public function test_captcha_hanya_bisa_dipakai_satu_kali(): void
    {
        $admin = $this->makeAdmin();
        $captcha = $this->generateCaptcha();

        // Percobaan 1: captcha benar tapi password salah -> captcha ikut terpakai
        $first = $this->post('/login', [
            'identifier' => $admin->nip,
            'password' => 'wrong-password',
            'captcha' => $captcha,
        ]);

        $this->assertGuest('admin');
        $first->assertSessionHasErrors('password');
        $first->assertSessionDoesntHaveErrors('captcha');

        // Percobaan 2: kode yang sama sudah tidak berlaku
        $second = $this->post('/login', [
            'identifier' => $admin->nip,
            'password' => 'password',
            'captcha' => $captcha,
        ]);

        $this->assertGuest('admin');
        $second->assertSessionHasErrors('captcha');
    }

    public function test_register_tanpa_captcha_ditolak(): void
    {
        $response = $this->post('/register', [
            'identifier' => '2301999',
            'nama_lengkap' => 'User Captcha',
            'email' => 'captcha@example.com',
            'prodi' => 'TK',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Pendidikan No. 1',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertSessionHasErrors('captcha');
        $this->assertDatabaseMissing('mahasiswas', ['identifier' => '2301999']);
    }

    public function test_register_dengan_captcha_benar_berhasil(): void
    {
        $captcha = $this->generateCaptcha();

        $response = $this->post('/register', [
            'identifier' => '2301999',
            'nama_lengkap' => 'User Captcha',
            'email' => 'captcha@example.com',
            'prodi' => 'TK',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Pendidikan No. 1',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'captcha' => $captcha,
        ]);

        $response->assertRedirect(route('verification.email', absolute: false));
        $this->assertDatabaseHas('mahasiswas', ['identifier' => '2301999', 'email_verified_at' => null]);
    }
}
