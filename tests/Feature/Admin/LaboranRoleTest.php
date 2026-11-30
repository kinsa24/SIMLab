<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Kategori;
use App\Models\Admin\Peminjaman;
use App\Models\Laboran;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Peran laboran: tabel & guard sendiri, login memakai username, akses
 * seluruh menu admin kecuali menu User, dan jejak audit admin-only.
 */
class LaboranRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Autentikasi diuji tanpa captcha.
        config(['captcha.disable' => true]);
        Cache::flush();
    }

    private function buatLaboran(string $username = 'ahmad.fauzi', string $nama = 'Ahmad Fauzi', bool $aktif = true): Laboran
    {
        return Laboran::create([
            'username' => $username,
            'nama_lengkap' => $nama,
            'email' => $username.'@example.com',
            'password' => 'password',
            'is_active' => $aktif,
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

    /* ------------------------------------------------------------------
     | Login memakai username
     * ------------------------------------------------------------------ */

    public function test_laboran_dapat_login_dengan_username(): void
    {
        $laboran = $this->buatLaboran();

        $response = $this->post('/login', [
            'identifier' => 'ahmad.fauzi',
            'password' => 'password',
            'captcha' => 'bypass',
        ]);

        $this->assertAuthenticatedAs($laboran, 'laboran');
        $response->assertRedirect(route('laboran.dashboard', absolute: false).'?welcome=1');
    }

    public function test_username_laboran_disimpan_lowercase(): void
    {
        $laboran = $this->buatLaboran('Ahmad.Fauzi');

        $this->assertSame('ahmad.fauzi', $laboran->fresh()->username);
    }

    public function test_laboran_tidak_dapat_login_dengan_email(): void
    {
        $this->buatLaboran();

        $response = $this->post('/login', [
            'identifier' => 'ahmad.fauzi@example.com',
            'password' => 'password',
            'captcha' => 'bypass',
        ]);

        $this->assertGuest('laboran');
        $response->assertSessionHasErrors('identifier');
        $this->assertSame(
            'Data yang Anda masukkan tidak terdaftar.',
            session('errors')->first('identifier'),
        );
    }

    public function test_laboran_nonaktif_tidak_dapat_login(): void
    {
        $this->buatLaboran(aktif: false);

        $response = $this->post('/login', [
            'identifier' => 'ahmad.fauzi',
            'password' => 'password',
            'captcha' => 'bypass',
        ]);

        $this->assertGuest('laboran');
        $response->assertSessionHasErrors('identifier');
        $this->assertSame(
            'Akun ini tidak aktif. Hubungi admin.',
            session('errors')->first('identifier'),
        );
    }

    /* ------------------------------------------------------------------
     | Akses menu: semua admin kecuali User
     * ------------------------------------------------------------------ */

    public function test_laboran_dapat_membuka_menu_di_area_laboran(): void
    {
        $laboran = $this->buatLaboran();

        foreach (['/laboran/dashboard', '/laboran/kategori', '/laboran/jenis', '/laboran/peminjaman'] as $url) {
            $this->actingAs($laboran, 'laboran')
                ->get($url)
                ->assertOk();
        }
    }

    public function test_laboran_tidak_dapat_membuka_area_admin(): void
    {
        $laboran = $this->buatLaboran();

        // URL /admin kini khusus admin; laboran yang login mendapat 403.
        foreach (['/admin/dashboard', '/admin/kategori', '/admin/peminjaman'] as $url) {
            $this->actingAs($laboran, 'laboran')
                ->get($url)
                ->assertForbidden();
        }
    }

    public function test_admin_tidak_dapat_membuka_area_laboran(): void
    {
        $this->actingAs($this->buatAdmin(), 'admin')
            ->get('/laboran/dashboard')
            ->assertForbidden();
    }

    public function test_laboran_ditolak_di_menu_user(): void
    {
        $laboran = $this->buatLaboran();

        foreach ([
            '/admin/users/mahasiswa',
            '/admin/users/dosen',
            '/admin/users/laboran',
        ] as $url) {
            $this->actingAs($laboran, 'laboran')
                ->get($url)
                ->assertForbidden();
        }

        // Area laboran tidak mengekspos kelola User sama sekali.
        $this->actingAs($laboran, 'laboran')
            ->get('/laboran/users/laboran')
            ->assertNotFound();
    }

    public function test_tamu_diarahkan_ke_login_pada_area_admin(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
    }

    public function test_tamu_diarahkan_ke_login_pada_area_laboran(): void
    {
        $this->get('/laboran/dashboard')->assertRedirect(route('login'));
    }

    /* ------------------------------------------------------------------
     | Kelola User: admin dapat mengelola akun laboran
     * ------------------------------------------------------------------ */

    public function test_admin_dapat_membuat_akun_laboran(): void
    {
        $this->actingAs($this->buatAdmin(), 'admin')
            ->post('/admin/users/laboran', [
                'username' => 'rina.lab',
                'nama_lengkap' => 'Rina Laboran',
                'email' => 'rina.lab@example.com',
                'password' => 'Rahasia12',
                'password_confirmation' => 'Rahasia12',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('laborans', [
            'username' => 'rina.lab',
            'nama_lengkap' => 'Rina Laboran',
            'email' => 'rina.lab@example.com',
            'is_active' => true,
        ]);

        $laboran = Laboran::where('username', 'rina.lab')->first();
        $this->assertTrue(Hash::check('Rahasia12', $laboran->password));
    }

    public function test_username_laboran_harus_unik_dan_berformat_benar(): void
    {
        $this->buatLaboran('ahmad.fauzi');

        $this->actingAs($this->buatAdmin(), 'admin')
            ->post('/admin/users/laboran', [
                'username' => 'ahmad.fauzi',
                'nama_lengkap' => 'Duplikat',
                'email' => 'duplikat@example.com',
                'password' => 'Rahasia12',
                'password_confirmation' => 'Rahasia12',
            ])
            ->assertSessionHasErrors('username');

        $this->post('/admin/users/laboran', [
            'username' => 'Ahmad Fauzi!',
            'nama_lengkap' => 'Format Salah',
            'email' => 'format@example.com',
            'password' => 'Rahasia12',
            'password_confirmation' => 'Rahasia12',
        ])->assertSessionHasErrors('username');
    }

    public function test_admin_dapat_memperbarui_akun_laboran(): void
    {
        $laboran = $this->buatLaboran();

        $this->actingAs($this->buatAdmin(), 'admin')
            ->put("/admin/users/laboran/{$laboran->id}", [
                'username' => 'ahmad.f',
                'nama_lengkap' => 'Ahmad Fauzi Baru',
                'email' => 'ahmad.baru@example.com',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('laborans', [
            'id' => $laboran->id,
            'username' => 'ahmad.f',
            'nama_lengkap' => 'Ahmad Fauzi Baru',
            'email' => 'ahmad.baru@example.com',
        ]);
    }

    public function test_admin_dapat_reset_password_laboran(): void
    {
        $laboran = $this->buatLaboran();

        $response = $this->actingAs($this->buatAdmin(), 'admin')
            ->postJson("/admin/users/laboran/{$laboran->id}/reset-password")
            ->assertOk()
            ->assertJsonStructure(['message', 'password']);

        $this->assertTrue(Hash::check($response->json('password'), $laboran->fresh()->password));
    }

    public function test_laboran_tidak_dapat_mengakses_kelola_user(): void
    {
        $laboran = $this->buatLaboran();

        $this->actingAs($laboran, 'laboran')
            ->post('/admin/users/laboran', [
                'username' => 'nakal',
                'nama_lengkap' => 'Nakal',
                'email' => 'nakal@example.com',
                'password' => 'Rahasia12',
                'password_confirmation' => 'Rahasia12',
            ])
            ->assertForbidden();
    }

    /* ------------------------------------------------------------------
     | Jejak audit
     * ------------------------------------------------------------------ */

    public function test_observer_mencatat_jejak_ubah_oleh_staf(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin, 'admin')
            ->post('/admin/kategori', [
                'nama_kategori' => 'Alat Ukur',
                'kode_prefix' => 'AU',
            ])
            ->assertRedirect();

        $kategori = Kategori::where('nama_kategori', 'Alat Ukur')->firstOrFail();

        $this->assertDatabaseHas('audit_trails', [
            'subject_tipe' => 'kategoris',
            'subject_id' => $kategori->id,
            'aksi' => 'ubah',
            'actor_role' => 'admin',
            'actor_nama' => 'Admin Utama',
        ]);
    }

    public function test_hanya_admin_dapat_membaca_jejak_audit(): void
    {
        $laboran = $this->buatLaboran();

        $this->actingAs($laboran, 'laboran')
            ->post('/laboran/kategori', [
                'nama_kategori' => 'Kategori Laboran',
                'kode_prefix' => 'KL',
            ])
            ->assertRedirect();

        $kategori = Kategori::where('nama_kategori', 'Kategori Laboran')->firstOrFail();

        // Laboran tidak boleh membaca jejak audit (label tidak pernah tampil).
        $this->actingAs($laboran, 'laboran')
            ->getJson("/admin/audit/kategoris/{$kategori->id}")
            ->assertForbidden();

        // Admin dapat membaca dan melihat aktor laboran.
        $this->actingAs($this->buatAdmin(), 'admin')
            ->getJson("/admin/audit/kategoris/{$kategori->id}")
            ->assertOk()
            ->assertJsonPath('ubah.nama', 'Ahmad Fauzi')
            ->assertJsonPath('ubah.role', 'laboran')
            ->assertJsonPath('ubah.role_label', 'Laboran');
    }

    public function test_verifikasi_peminjaman_dicatat_untuk_laboran(): void
    {
        $laboran = $this->buatLaboran();

        $mahasiswa = Mahasiswa::create([
            'identifier' => '81000123',
            'nama_lengkap' => 'Mahasiswa Uji',
            'prodi' => 'TI',
            'email' => '81000123@example.com',
            'password' => Hash::make('password'),
        ]);

        $peminjaman = Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $mahasiswa->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => today()->toDateString(),
            'tanggal_rencana_kembali' => today()->toDateString(),
            'status' => 'menunggu',
        ]);

        $this->actingAs($laboran, 'laboran')
            ->post("/laboran/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        $this->assertDatabaseHas('audit_trails', [
            'subject_tipe' => 'peminjamans',
            'subject_id' => $peminjaman->id,
            'aksi' => 'verifikasi',
            'keterangan' => 'disetujui',
            'actor_role' => 'laboran',
            'actor_nama' => 'Ahmad Fauzi',
        ]);

        // Label verifikasi terlihat admin, menyebut laboran.
        $this->actingAs($this->buatAdmin(), 'admin')
            ->getJson("/admin/audit/peminjamans/{$peminjaman->id}")
            ->assertOk()
            ->assertJsonPath('verifikasi.nama', 'Ahmad Fauzi')
            ->assertJsonPath('verifikasi.role_label', 'Laboran');
    }

    public function test_label_audit_membedakan_dibuat_dan_diubah(): void
    {
        $laboran = $this->buatLaboran();
        $admin = $this->buatAdmin();

        // Data baru oleh laboran: keterangan "dibuat" -> label "Diinput oleh ...".
        $this->actingAs($laboran, 'laboran')
            ->post('/laboran/kategori', [
                'nama_kategori' => 'Kategori Baru',
                'kode_prefix' => 'KB',
            ])
            ->assertRedirect();

        $kategori = Kategori::where('nama_kategori', 'Kategori Baru')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->getJson("/admin/audit/kategoris/{$kategori->id}")
            ->assertOk()
            ->assertJsonPath('ubah.keterangan', 'dibuat');

        // Setelah disunting: keterangan "diubah" -> label "Terakhir diubah oleh ...".
        $this->actingAs($admin, 'admin')
            ->put("/admin/kategori/{$kategori->id}", [
                'nama_kategori' => 'Kategori Baru Revisi',
                'kode_prefix' => 'KB',
            ])
            ->assertRedirect();

        $this->actingAs($admin, 'admin')
            ->getJson("/admin/audit/kategoris/{$kategori->id}")
            ->assertOk()
            ->assertJsonPath('ubah.keterangan', 'diubah');
    }
}
