<?php

namespace Tests\Feature\Auth;

use App\Mail\EmailVerificationOtpMail;
use App\Models\Mahasiswa;
use App\Models\PasswordOtp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Test ini fokus ke alur verifikasi email, bukan captcha.
        config(['captcha.disable' => true]);

        Cache::flush();
    }

    /** Isi formulir registrasi dan pastikan diarahkan ke halaman verifikasi. */
    private function daftar(
        string $email = 'calon@example.com',
        string $nim = '2302001',
        string $password = 'Password123',
    ): void {
        $this->post('/register', [
            'identifier' => $nim,
            'nama_lengkap' => 'Calon Mahasiswa',
            'email' => $email,
            'prodi' => 'TK',
            'password' => $password,
            'password_confirmation' => $password,
            'captcha' => 'bypass',
        ])->assertRedirect(route('verification.email', absolute: false));
    }

    /** Daftar, lalu ambil kode dari email verifikasi yang terkirim. */
    private function daftarDanAmbilKode(
        string $email = 'calon@example.com',
        string $nim = '2302001',
        string $password = 'Password123',
    ): string {
        Mail::fake();

        $this->daftar($email, $nim, $password);

        $kode = '';

        Mail::assertSent(EmailVerificationOtpMail::class, function (EmailVerificationOtpMail $mail) use (&$kode) {
            $kode = $mail->kode;

            return true;
        });

        return $kode;
    }

    public function test_registrasi_mengirim_kode_dan_akun_belum_terverifikasi(): void
    {
        Mail::fake();

        $this->daftar();

        Mail::assertSent(EmailVerificationOtpMail::class);

        $mahasiswa = Mahasiswa::query()->where('email', 'calon@example.com')->firstOrFail();

        $this->assertNull($mahasiswa->email_verified_at);
        $this->assertFalse($mahasiswa->emailTerverifikasi());

        $otp = PasswordOtp::query()->firstOrFail();
        $this->assertSame(PasswordOtp::PURPOSE_VERIFY_EMAIL, $otp->purpose);
        $this->assertSame($mahasiswa->id, $otp->user_id);
    }

    public function test_halaman_verifikasi_menampilkan_konteks_dan_email_tersamar(): void
    {
        $this->daftarDanAmbilKode();

        $this->get('/verifikasi-email')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Auth/Otp/index')
                ->where('konteks', 'verifikasi_email')
                ->where('email', 'c***@example.com'));
    }

    public function test_halaman_verifikasi_butuh_sesi(): void
    {
        $this->get('/verifikasi-email')->assertRedirect(route('register', absolute: false));
    }

    public function test_verifikasi_email_sukses_mengaktifkan_akun(): void
    {
        $kode = $this->daftarDanAmbilKode();

        $this->post('/verifikasi-email', ['otp' => $kode])
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHas('success');

        $mahasiswa = Mahasiswa::query()->where('email', 'calon@example.com')->firstOrFail();
        $this->assertNotNull($mahasiswa->email_verified_at);
        $this->assertTrue($mahasiswa->emailTerverifikasi());

        $this->assertNotNull(PasswordOtp::query()->firstOrFail()->used_at);

        // Sesi verifikasi sudah dibersihkan.
        $this->get('/verifikasi-email')->assertRedirect(route('register', absolute: false));
    }

    public function test_kode_salah_menambah_percobaan(): void
    {
        $kode = $this->daftarDanAmbilKode();
        $salah = $kode === '000000' ? '111111' : '000000';

        $this->post('/verifikasi-email', ['otp' => $salah])
            ->assertSessionHasErrors(['otp' => 'Kode verifikasi salah.']);

        $this->assertSame(1, PasswordOtp::query()->firstOrFail()->attempts);
    }

    public function test_lima_kali_salah_menghanguskan_kode(): void
    {
        $kode = $this->daftarDanAmbilKode();
        $salah = $kode === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->post('/verifikasi-email', ['otp' => $salah]);
        }

        $this->assertSame(5, PasswordOtp::query()->firstOrFail()->attempts);

        // Kode benar pun sudah tidak berlaku.
        $this->post('/verifikasi-email', ['otp' => $kode])
            ->assertSessionHasErrors(['otp' => 'Kode verifikasi sudah kedaluwarsa.']);
    }

    public function test_kode_kedaluwarsa_ditolak(): void
    {
        $kode = $this->daftarDanAmbilKode();

        $this->travel(11)->minutes();

        $this->post('/verifikasi-email', ['otp' => $kode])
            ->assertSessionHasErrors(['otp' => 'Kode verifikasi sudah kedaluwarsa.']);
    }

    public function test_kirim_ulang_sebelum_60_detik_ditolak(): void
    {
        $this->daftarDanAmbilKode();

        $this->post('/kirim-ulang-verifikasi-email')
            ->assertSessionHasErrors(['otp' => 'Anda sudah menerima kode sebelumnya.'])
            ->assertSessionHas('otp_retry_reason', 'resend');

        $this->assertDatabaseCount('password_otps', 1);
    }

    public function test_kirim_ulang_setelah_60_detik_mengganti_kode_lama(): void
    {
        $kodeLama = $this->daftarDanAmbilKode();

        $this->travel(61)->seconds();

        Mail::fake();
        $this->post('/kirim-ulang-verifikasi-email')->assertRedirect(route('verification.email', absolute: false));

        Mail::assertSent(EmailVerificationOtpMail::class, fn (EmailVerificationOtpMail $mail) => $mail->kode !== $kodeLama);
    }

    public function test_login_diblokir_sebelum_email_diverifikasi(): void
    {
        $this->daftar();

        $response = $this->post('/login', [
            'identifier' => '2302001',
            'password' => 'Password123',
            'captcha' => 'bypass',
        ]);

        $this->assertGuest('mahasiswa');
        $response->assertSessionHasErrors('identifier');
        $this->assertSame(
            'Email belum diverifikasi. Cek kotak masuk email Anda atau daftar ulang.',
            session('errors')->first('identifier'),
        );
    }

    public function test_login_berhasil_setelah_email_diverifikasi(): void
    {
        $kode = $this->daftarDanAmbilKode();

        $this->post('/verifikasi-email', ['otp' => $kode]);

        $response = $this->post('/login', [
            'identifier' => '2302001',
            'password' => 'Password123',
            'captcha' => 'bypass',
        ]);

        $this->assertAuthenticated('mahasiswa');
        $response->assertRedirect(route('mahasiswa.dashboard'));
    }
}
