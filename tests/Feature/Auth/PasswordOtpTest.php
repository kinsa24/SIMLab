<?php

namespace Tests\Feature\Auth;

use App\Mail\PasswordOtpMail;
use App\Models\Mahasiswa;
use App\Models\PasswordOtp;
use App\Services\PasswordOtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class PasswordOtpTest extends TestCase
{
    use RefreshDatabase;

    private Mahasiswa $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = Mahasiswa::create([
            'identifier' => '220209500001',
            'nama_lengkap' => 'User OTP',
            'prodi' => 'TI',
            'email' => 'user.otp@example.com',
            'password' => Hash::make('Password1'),
        ]);
    }

    private function kirimDanAmbilKode(string $email = 'user.otp@example.com'): string
    {
        Mail::fake();

        $this->post('/lupa-password', ['email' => $email])
            ->assertRedirect(route('password.otp'));

        $kode = '';

        Mail::assertSent(PasswordOtpMail::class, function (PasswordOtpMail $mail) use (&$kode) {
            $kode = $mail->kode;

            return true;
        });

        return $kode;
    }

    public function test_email_terdaftar_mengirim_otp_dan_menyimpan_hash(): void
    {
        $kode = $this->kirimDanAmbilKode();

        $this->assertMatchesRegularExpression('/^\d{6}$/', $kode);

        $otp = PasswordOtp::query()->firstOrFail();

        $this->assertSame($this->user->id, $otp->user_id);
        $this->assertSame('user.otp@example.com', $otp->email);
        $this->assertNotSame($kode, $otp->otp_hash);
        $this->assertTrue(Hash::check($kode, $otp->otp_hash));
        $this->assertSame(0, $otp->attempts);
        $this->assertNull($otp->used_at);
    }

    public function test_email_tidak_terdaftar_memberi_pesan_sama_tanpa_mengirim_email(): void
    {
        Mail::fake();

        $this->post('/lupa-password', ['email' => 'tidak.ada@example.com'])
            ->assertRedirect(route('password.otp'))
            ->assertSessionHas('success', 'Kode dikirim ke t***@example.com. Kode berlaku 10:00.');

        Mail::assertNothingSent();
        $this->assertDatabaseCount('password_otps', 0);

        // Halaman OTP tetap bisa dibuka dengan pesan seragam.
        $this->get('/verifikasi-otp')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Auth/Otp/index')
                ->where('email', 't***@example.com'));
    }

    public function test_email_tidak_peka_huruf_besar_kecil(): void
    {
        Mail::fake();

        $this->post('/lupa-password', ['email' => 'USER.OTP@EXAMPLE.COM'])
            ->assertRedirect(route('password.otp'));

        Mail::assertSent(PasswordOtpMail::class);
    }

    public function test_halaman_otp_dan_password_baru_butuh_sesi(): void
    {
        $this->get('/lupa-password')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Auth/ForgotPassword/index'));

        $this->get('/verifikasi-otp')->assertRedirect(route('password.request'));
        $this->get('/password-baru')->assertRedirect(route('password.request'));
    }

    public function test_otp_benar_membuka_halaman_password_baru(): void
    {
        $kode = $this->kirimDanAmbilKode();

        $this->get('/verifikasi-otp')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Auth/Otp/index')
                ->where('email', 'u***@example.com'));

        $this->post('/verifikasi-otp', ['otp' => $kode])
            ->assertRedirect(route('password.reset'));

        $this->assertNotNull(PasswordOtp::query()->firstOrFail()->verified_at);

        $this->get('/password-baru')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Auth/ResetPassword/index'));
    }

    public function test_otp_salah_menambah_percobaan(): void
    {
        $this->kirimDanAmbilKode();

        $this->post('/verifikasi-otp', ['otp' => '000000'])
            ->assertSessionHasErrors(['otp' => 'Kode OTP salah.']);

        $this->assertSame(1, PasswordOtp::query()->firstOrFail()->attempts);
    }

    public function test_lima_kali_salah_menghanguskan_otp(): void
    {
        $kode = $this->kirimDanAmbilKode();
        $salah = $kode === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->post('/verifikasi-otp', ['otp' => $salah]);
        }

        $otp = PasswordOtp::query()->firstOrFail();

        $this->assertSame(5, $otp->attempts);
        $this->assertNotNull($otp->used_at);

        // Kode benar pun sudah tidak berlaku.
        $this->post('/verifikasi-otp', ['otp' => $kode])
            ->assertSessionHasErrors(['otp' => 'Kode OTP sudah kedaluwarsa.']);
    }

    public function test_otp_kedaluwarsa_ditolak(): void
    {
        $kode = $this->kirimDanAmbilKode();

        $this->travel(11)->minutes();

        $this->post('/verifikasi-otp', ['otp' => $kode])
            ->assertSessionHasErrors(['otp' => 'Kode OTP sudah kedaluwarsa.']);
    }

    public function test_kirim_ulang_sebelum_60_detik_ditolak(): void
    {
        $this->kirimDanAmbilKode();

        $this->post('/kirim-ulang-otp')
            ->assertSessionHasErrors(['otp' => 'Anda sudah menerima kode sebelumnya.'])
            ->assertSessionHas('otp_retry_reason', 'resend');

        $this->assertDatabaseCount('password_otps', 1);
    }

    public function test_kirim_ulang_setelah_60_detik_mengganti_otp_lama(): void
    {
        $kodeLama = $this->kirimDanAmbilKode();
        $idLama = PasswordOtp::query()->firstOrFail()->id;

        $this->travel(61)->seconds();

        Mail::fake();
        $this->post('/kirim-ulang-otp')->assertRedirect(route('password.otp'));

        Mail::assertSent(PasswordOtpMail::class, function (PasswordOtpMail $mail) use ($kodeLama) {
            return $mail->kode !== $kodeLama;
        });

        $otpLama = PasswordOtp::query()->findOrFail($idLama);

        $this->assertNotNull($otpLama->used_at);
        $this->assertSame(2, PasswordOtp::query()->count());
    }

    public function test_permintaan_dibatasi_lima_kali_per_jam_per_email(): void
    {
        Mail::fake();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/lupa-password', ['email' => 'user.otp@example.com'])
                ->assertRedirect(route('password.otp'));

            // Lewati jeda 60 detik agar yang diuji benar-benar kuota per jam.
            $this->travel(61)->seconds();
        }

        $this->post('/lupa-password', ['email' => 'user.otp@example.com'])
            ->assertSessionHasErrors(['email' => 'Anda sudah meminta kode 5 kali dalam 1 jam.'])
            ->assertSessionHas('otp_retry_reason', 'email_limit');

        $this->assertGreaterThan(0, session('otp_retry_after'));
    }

    public function test_permintaan_yang_ditolak_tidak_menghabiskan_kuota(): void
    {
        $kunci = 'password-otp|'.sha1('user.otp@example.com');

        $this->kirimDanAmbilKode();

        // Ditaha oleh jeda 60 detik: tidak boleh menambah hitungan kuota.
        $this->post('/lupa-password', ['email' => 'user.otp@example.com'])
            ->assertSessionHasErrors(['email' => 'Anda sudah menerima kode sebelumnya.'])
            ->assertSessionHas('otp_retry_reason', 'resend');

        $this->assertSame(1, RateLimiter::attempts($kunci));

        $this->travel(61)->seconds();

        Mail::fake();
        $this->post('/lupa-password', ['email' => 'user.otp@example.com'])
            ->assertRedirect(route('password.otp'));

        $this->assertSame(2, RateLimiter::attempts($kunci));
    }

    public function test_password_baru_ditolak_bila_lemah(): void
    {
        $kode = $this->kirimDanAmbilKode();
        $this->post('/verifikasi-otp', ['otp' => $kode]);

        $this->post('/password-baru', [
            'password' => 'lemah',
            'password_confirmation' => 'lemah',
        ])->assertSessionHasErrors('password');
    }

    public function test_reset_password_mengubah_password_dan_menandai_otp_terpakai(): void
    {
        $hashLama = $this->user->password;
        $rememberLama = $this->user->remember_token;

        $kode = $this->kirimDanAmbilKode();
        $this->post('/verifikasi-otp', ['otp' => $kode]);

        $this->post('/password-baru', [
            'password' => 'PasswordBaru1',
            'password_confirmation' => 'PasswordBaru1',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $user = $this->user->fresh();

        $this->assertTrue(Hash::check('PasswordBaru1', $user->password));
        $this->assertFalse(Hash::check('Password1', $user->password));
        $this->assertNotSame($hashLama, $user->password);
        $this->assertNotSame($rememberLama, $user->remember_token);

        $otp = PasswordOtp::query()->firstOrFail();
        $this->assertNotNull($otp->used_at);
        $this->assertFalse(app(PasswordOtpService::class)->verifikasi($otp, $kode));

        // Sesi reset sudah dibersihkan.
        $this->get('/password-baru')->assertRedirect(route('password.request'));

        // Kuota email dibersihkan agar bisa langsung dipakai lagi.
        $this->assertSame(0, RateLimiter::attempts('password-otp|'.sha1('user.otp@example.com')));
    }
}
