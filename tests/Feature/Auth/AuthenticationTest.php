<?php

namespace Tests\Feature\Auth;

use App\Models\Admin\Admin;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Test ini fokus ke autentikasi, bukan captcha
        config(['captcha.disable' => true]);

        // Mulai tiap test dengan hitungan limiter bersih
        Cache::flush();
    }

    /* ------------------------------------------------------------------
     | Helper
     * ------------------------------------------------------------------ */

    private function makeAdmin(): Admin
    {
        return Admin::create([
            'nip' => '1987654321',
            'nama_lengkap' => 'Admin Testing',
            'email' => 'admin-testing@example.com',
            'password' => 'password',
        ]);
    }

    private function makeDosen(): Dosen
    {
        return Dosen::create([
            'identifier' => '198203012011011003',
            'nama_lengkap' => 'Dosen Testing',
            'email' => 'dosen-testing@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
    }

    private function makeUser(): Mahasiswa
    {
        return Mahasiswa::create([
            'identifier' => '123456789012',
            'nama_lengkap' => 'User Testing',
            'password' => 'password',
        ]);
    }

    /** Satu percobaan login dengan password salah. */
    private function gagal(string $nim): void
    {
        $this->post('/login', [
            'identifier' => $nim,
            'password' => 'wrong-password',
            'captcha' => 'bypass',
        ]);
    }

    /** Satu percobaan login dengan password benar. */
    private function loginBenar(string $nim)
    {
        return $this->post('/login', [
            'identifier' => $nim,
            'password' => 'password',
            'captcha' => 'bypass',
        ]);
    }

    public function test_logged_in_user_can_open_login_and_register_pages(): void
    {
        $this->actingAs($this->makeUser(), 'mahasiswa')
            ->get('/login')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Auth/Login/index'));

        $this->get('/register')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Auth/Register/index'));
    }

    public function test_logged_in_admin_can_open_login_and_register_pages(): void
    {
        $this->actingAs($this->makeAdmin(), 'admin')
            ->get('/login')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Auth/Login/index'));

        $this->get('/register')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Auth/Register/index'));
    }

    /** Pesan error pada field nim dari respons terakhir ('' jika tidak ada). */
    /** Pesan error pada field nim dari respons terakhir ('' jika tidak ada). */
    private function pesanNim(): string
    {
        return $this->cariPesanNim(session('errors'));
    }

    private function cariPesanNim(mixed $data): string
    {
        // Bentuk objek: ViewErrorBag atau MessageBag
        if ($data instanceof MessageBag
            || $data instanceof ViewErrorBag) {
            return (string) ($data->first('identifier') ?? '');
        }

        // Bentuk array (bisa bersarang): cari kunci 'identifier'
        if (is_array($data)) {
            if (array_key_exists('identifier', $data)) {
                $nilai = $data['identifier'];

                return (string) (is_array($nilai) ? (reset($nilai) ?: '') : $nilai);
            }

            foreach ($data as $item) {
                $hasil = $this->cariPesanNim($item);

                if ($hasil !== '') {
                    return $hasil;
                }
            }
        }

        return '';
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->post('/login', [
            'identifier' => $admin->nip,
            'password' => 'password',
            'captcha' => 'bypass',
        ]);

        $this->assertAuthenticated('admin');
        $response->assertRedirect(route('dashboard', absolute: false).'?welcome=1');
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->post('/login', [
            'identifier' => $admin->nip,
            'password' => 'wrong-password',
            'captcha' => 'bypass',
        ]);

        $this->assertGuest('admin');
        $response->assertSessionHasErrors('password');
        $this->assertSame('Password salah.', session('errors')->first('password'));
    }

    public function test_login_dengan_nim_tidak_terdaftar_menampilkan_pesan_data_tidak_terdaftar(): void
    {
        $response = $this->post('/login', [
            'identifier' => '9999999999',
            'password' => 'password',
            'captcha' => 'bypass',
        ]);

        $this->assertGuest('admin');
        $this->assertGuest('mahasiswa');
        $this->assertGuest('dosen');
        $response->assertSessionHasErrors('identifier');
        $this->assertSame(
            'Data yang Anda masukkan tidak terdaftar.',
            session('errors')->first('identifier')
        );
    }

    public function test_mahasiswa_dengan_password_salah_mendapat_pesan_password_salah(): void
    {
        $mahasiswa = $this->makeUser();

        $response = $this->post('/login', [
            'identifier' => $mahasiswa->identifier,
            'password' => 'wrong-password',
            'captcha' => 'bypass',
        ]);

        $this->assertGuest('mahasiswa');
        $response->assertSessionHasErrors('password');
        $this->assertSame('Password salah.', session('errors')->first('password'));
    }

    public function test_dosen_dapat_login_dengan_email(): void
    {
        $dosen = $this->makeDosen();

        $response = $this->post('/login', [
            'identifier' => $dosen->email,
            'password' => 'password',
            'captcha' => 'bypass',
        ]);

        $this->assertAuthenticatedAs($dosen, 'dosen');
        $response->assertRedirect(route('dosen.dashboard'));
    }

    public function test_dosen_tidak_dapat_login_dengan_nip(): void
    {
        $dosen = $this->makeDosen();

        $response = $this->post('/login', [
            'identifier' => $dosen->identifier,
            'password' => 'password',
            'captcha' => 'bypass',
        ]);

        $this->assertGuest('dosen');
        $response->assertSessionHasErrors('identifier');
        $this->assertSame(
            'Akun dosen harus login menggunakan email.',
            session('errors')->first('identifier'),
        );
    }

    public function test_mahasiswa_tidak_dapat_login_dengan_email(): void
    {
        $mahasiswa = $this->makeUser();
        $mahasiswa->update(['email' => 'mahasiswa-testing@example.com']);

        $response = $this->post('/login', [
            'identifier' => $mahasiswa->email,
            'password' => 'password',
            'captcha' => 'bypass',
        ]);

        $this->assertGuest('mahasiswa');
        $response->assertSessionHasErrors('identifier');
        $this->assertSame(
            'Data yang Anda masukkan tidak terdaftar.',
            session('errors')->first('identifier'),
        );
    }

    public function test_admin_dapat_login_dengan_email(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->post('/login', [
            'identifier' => $admin->email,
            'password' => 'password',
            'captcha' => 'bypass',
        ]);

        $this->assertAuthenticatedAs($admin, 'admin');
        $response->assertRedirect(route('dashboard', absolute: false).'?welcome=1');
    }

    public function test_admin_dapat_login_dengan_username(): void
    {
        // Admin adalah staf tanpa NIM/NIP, jadi kolom `nip` menampung username
        // bebas (mis. "adminlab") dan login tidak memakai email.
        $admin = Admin::create([
            'nip' => 'adminlab',
            'nama_lengkap' => 'Admin Staf',
            'email' => null,
            'password' => 'password',
        ]);

        $response = $this->post('/login', [
            'identifier' => 'adminlab',
            'password' => 'password',
            'captcha' => 'bypass',
        ]);

        $this->assertAuthenticatedAs($admin, 'admin');
        $response->assertRedirect(route('dashboard', absolute: false).'?welcome=1');
    }

    public function test_dosen_nonaktif_tidak_dapat_login_dengan_email(): void
    {
        $dosen = $this->makeDosen();
        $dosen->update(['is_active' => false]);

        $response = $this->post('/login', [
            'identifier' => $dosen->email,
            'password' => 'password',
            'captcha' => 'bypass',
        ]);

        $this->assertGuest('dosen');
        $response->assertSessionHasErrors('identifier');
        $this->assertSame(
            'Akun ini tidak aktif. Hubungi admin.',
            session('errors')->first('identifier'),
        );
    }

    public function test_user_nonaktif_tidak_dapat_login(): void
    {
        $user = $this->makeUser();
        $user->update(['is_active' => false]);

        $response = $this->post('/login', [
            'identifier' => $user->identifier,
            'password' => 'password',
            'captcha' => 'bypass',
        ]);

        $this->assertGuest('mahasiswa');
        $response->assertSessionHasErrors('identifier');
        $this->assertSame('Akun ini tidak aktif. Hubungi admin.', session('errors')->first('identifier'));
    }

    /* ------------------------------------------------------------------
     | Lapisan kunci per akun
     * ------------------------------------------------------------------ */

    public function test_login_terkunci_setelah_3_percobaan_gagal(): void
    {
        $admin = $this->makeAdmin();

        // 3 kali gagal -> akun terkunci
        for ($i = 0; $i < 3; $i++) {
            $this->gagal($admin->nip);
        }

        // Percobaan ke-4 ditolak meski password benar
        $response = $this->loginBenar($admin->nip);

        $this->assertGuest('admin');
        $response->assertSessionHasErrors('identifier');
        $this->assertStringContainsString('Terlalu banyak percobaan.', $this->pesanNim());
    }

    public function test_kunci_ronde_1_berlangsung_60_detik_dari_gagal_ke_3(): void
    {
        $admin = $this->makeAdmin();

        $this->gagal($admin->nip);
        $this->travel(40)->seconds();
        $this->gagal($admin->nip);
        $this->travel(5)->seconds();
        $this->gagal($admin->nip); // gagal ke-3 memasang kunci 60 detik

        // Password benar tetap ditolak saat terkunci.
        $response = $this->loginBenar($admin->nip);
        $this->assertGuest('admin');
        $response->assertSessionHasErrors('identifier');
        $this->assertStringContainsString('1 menit', $this->pesanNim());

        // 59 detik kemudian masih terkunci.
        $this->travel(59)->seconds();
        $this->loginBenar($admin->nip);
        $this->assertGuest('admin');

        // Lewat 60 detik, login benar berhasil.
        $this->travel(2)->seconds();
        $this->loginBenar($admin->nip);
        $this->assertAuthenticated('admin');
    }

    public function test_ronde_2_butuh_4_gagal_baru_dan_terkunci_2_menit(): void
    {
        $admin = $this->makeAdmin();

        // Ronde 1: 3 gagal -> kunci 1 menit.
        for ($i = 0; $i < 3; $i++) {
            $this->gagal($admin->nip);
        }
        $this->travel(61)->seconds();

        // Ronde 2: hitungan mulai dari 0, jadi 3 gagal belum memicu kunci.
        for ($i = 0; $i < 3; $i++) {
            $this->gagal($admin->nip);
            $this->assertStringNotContainsString('Terlalu banyak', $this->pesanNim());
        }

        // Gagal ke-4 memasang kunci 2 menit.
        $this->gagal($admin->nip);
        $this->assertStringContainsString('2 menit', $this->pesanNim());
    }

    public function test_semua_ronde_kunci_bertingkat_sampai_30_menit(): void
    {
        $admin = $this->makeAdmin();

        // [jumlah gagal pemicu, teks durasi, detik kunci]
        $ronde = [
            [3, '1 menit', 60],
            [4, '2 menit', 120],
            [5, '4 menit', 240],
            [6, '8 menit', 480],
            [7, '30 menit', 1800],
            [7, '30 menit', 1800], // ronde 6 dan seterusnya tetap 30 menit
        ];

        foreach ($ronde as [$jumlah, $durasi, $detik]) {
            // Gagal sebelum batas ronde: belum terkunci.
            for ($i = 1; $i < $jumlah; $i++) {
                $this->gagal($admin->nip);
                $this->assertStringNotContainsString('Terlalu banyak', $this->pesanNim());
            }

            // Gagal ke-N: terkunci dengan durasi ronde ini.
            $this->gagal($admin->nip);
            $this->assertStringContainsString($durasi, $this->pesanNim());

            // Saat terkunci, password benar tetap ditolak.
            $this->loginBenar($admin->nip);
            $this->assertGuest('admin');

            // Majukan waktu melewati masa kunci.
            $this->travel($detik + 1)->seconds();
        }
    }

    public function test_login_berhasil_mereset_hitungan_gagal(): void
    {
        $admin = $this->makeAdmin();

        $this->gagal($admin->nip);
        $this->gagal($admin->nip);

        $this->loginBenar($admin->nip);
        $this->assertAuthenticated('admin');
        $this->post('/logout');

        // Hitungan kembali ke 0: 2 gagal baru belum memicu kunci.
        $this->gagal($admin->nip);
        $this->gagal($admin->nip);
        $this->assertStringNotContainsString('Terlalu banyak', $this->pesanNim());
    }

    public function test_login_berhasil_mereset_nomor_ronde_ke_1(): void
    {
        $admin = $this->makeAdmin();

        // Ronde 1 selesai (kunci 1 menit), lalu masuk ronde 2.
        for ($i = 0; $i < 3; $i++) {
            $this->gagal($admin->nip);
        }
        $this->travel(61)->seconds();
        $this->gagal($admin->nip);

        // Login berhasil mereset ronde.
        $this->loginBenar($admin->nip);
        $this->assertAuthenticated('admin');
        $this->post('/logout');

        // Kembali ke ronde 1: 3 gagal sudah memicu kunci 1 menit (bukan 4 / 2 menit).
        for ($i = 0; $i < 3; $i++) {
            $this->gagal($admin->nip);
        }
        $this->assertStringContainsString('1 menit', $this->pesanNim());
    }

    public function test_hitungan_gagal_per_akun_bukan_per_ip(): void
    {
        $admin = $this->makeAdmin();

        // Dua gagal dari IP pertama.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1']);
        $this->gagal($admin->nip);
        $this->gagal($admin->nip);

        // Gagal ke-3 dari IP berbeda tetap memicu kunci akun yang sama.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2']);
        $this->gagal($admin->nip);

        $this->assertStringContainsString('1 menit', $this->pesanNim());
    }

    public function test_kunci_satu_akun_tidak_mengunci_akun_lain(): void
    {
        $admin = $this->makeAdmin();
        $mahasiswa = $this->makeUser();

        for ($i = 0; $i < 3; $i++) {
            $this->gagal($admin->nip);
        }

        $this->loginBenar($mahasiswa->identifier);

        $this->assertAuthenticated('mahasiswa');
    }

    /* ------------------------------------------------------------------
     | Lapisan limiter IP (anti password spraying)
     * ------------------------------------------------------------------ */

    public function test_ip_dibatasi_setelah_30_gagal_ke_banyak_akun(): void
    {
        // Middleware throttle route (30/menit) dimatikan agar yang diuji
        // murni limiter IP di LoginRequest.
        $this->withoutMiddleware(ThrottleRequests::class);

        // 30 NIM berbeda, masing-masing 1 gagal: tidak ada akun yang terkunci.
        for ($i = 1; $i <= 30; $i++) {
            $this->gagal('nim-spray-'.$i);
        }

        // Percobaan ke-31 dari IP yang sama ditolak, siapa pun NIM-nya.
        $this->gagal('nim-spray-baru');
        $this->assertStringContainsString('Terlalu banyak percobaan.', $this->pesanNim());
    }

    /* ------------------------------------------------------------------
     | Logout
     * ------------------------------------------------------------------ */

    public function test_users_can_logout(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin, 'admin')->post('/logout');

        $this->assertGuest('admin');
        $response->assertRedirect(route('login'));
    }

    public function test_mahasiswa_diarahkan_ke_login_setelah_logout(): void
    {
        $user = Mahasiswa::create([
            'identifier' => '70000099',
            'nama_lengkap' => 'Mahasiswa Logout',
            'email' => 'mahasiswa-logout@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->actingAs($user, 'mahasiswa')->post('/logout');

        $this->assertGuest('mahasiswa');
        $response->assertRedirect(route('login'));
    }
}
