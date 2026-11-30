<?php

namespace Tests\Feature\Realtime;

use App\Models\Admin\Admin;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Otorisasi channel privat:
 * - `private-admin.users` → semua admin, bukan mahasiswa/dosen/tamu.
 * - `private-admin.transactions` → semua admin, bukan mahasiswa/dosen/tamu.
 * - `private-stok` → admin, mahasiswa, dan dosen; tamu ditolak.
 * - `private-user.{type}.{id}` → hanya user (mahasiswa/dosen) pemilik id tersebut.
 */
class BroadcastAuthTest extends TestCase
{
    use RefreshDatabase;

    private const CHANNEL_ADMIN = 'private-admin.users';

    private const CHANNEL_TRANSAKSI = 'private-admin.transactions';

    private const CHANNEL_STOK = 'private-stok';

    protected function setUp(): void
    {
        parent::setUp();

        // phpunit.xml memaksa BROADCAST_CONNECTION=null sehingga channel
        // terdaftar di NullBroadcaster tanpa kemampuan auth. Untuk menguji
        // otorisasi channel, pakai driver pusher dengan kredensial dummy
        // (signature dihitung lokal, tanpa jaringan), lalu daftarkan ulang
        // channel ke driver tersebut.
        config([
            'broadcasting.default' => 'pusher',
            'broadcasting.connections.pusher' => [
                'driver' => 'pusher',
                'key' => 'test-key',
                'secret' => 'test-secret',
                'app_id' => 'test-app',
                'options' => [
                    'cluster' => 'mt1',
                    'host' => 'localhost',
                    'port' => 6001,
                    'scheme' => 'http',
                    'useTLS' => false,
                ],
            ],
        ]);

        require base_path('routes/channels.php');
    }

    private function buatAdmin(): Admin
    {
        return Admin::create([
            'nip' => '90000001',
            'nama_lengkap' => 'Auth Admin',
            'email' => 'authadmin@example.com',
            'password' => Hash::make('password'),
        ]);
    }

    private function buatUser(string $role, string $identifier): Mahasiswa|Dosen
    {
        $data = [
            'identifier' => $identifier,
            'nama_lengkap' => 'Pengguna '.$identifier,
            'email' => $role.'.'.$identifier.'@example.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ];

        if ($role === Dosen::ROLE) {
            return Dosen::create($data);
        }

        return Mahasiswa::create($data + ['prodi' => 'Teknik Komputer']);
    }

    private function authChannel(?object $user, string $guard, string $channel): TestResponse
    {
        if ($user !== null) {
            $this->actingAs($user, $guard);
        }

        return $this->postJson('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => $channel,
        ]);
    }

    public function test_admin_dapat_langganan_channel_kelola_user(): void
    {
        $this->authChannel($this->buatAdmin(), 'admin', self::CHANNEL_ADMIN)
            ->assertOk()
            ->assertJsonStructure(['auth']);
    }

    public function test_web_guard_juga_diakui_channel_admin(): void
    {
        // Guard default `web` diarahkan ke provider admins
        $this->authChannel($this->buatAdmin(), 'web', self::CHANNEL_ADMIN)
            ->assertOk();
    }

    public function test_mahasiswa_ditolak_channel_kelola_user(): void
    {
        $mahasiswa = $this->buatUser(Mahasiswa::ROLE, '123456789012');

        $this->authChannel($mahasiswa, 'mahasiswa', self::CHANNEL_ADMIN)
            ->assertForbidden();
    }

    public function test_dosen_ditolak_channel_kelola_user(): void
    {
        $dosen = $this->buatUser(Dosen::ROLE, '19990001');

        $this->authChannel($dosen, 'dosen', self::CHANNEL_ADMIN)
            ->assertForbidden();
    }

    public function test_tamu_ditolak_channel_kelola_user(): void
    {
        $this->authChannel(null, 'mahasiswa', self::CHANNEL_ADMIN)
            ->assertForbidden();
    }

    public function test_admin_dapat_langganan_channel_transaksi(): void
    {
        $this->authChannel($this->buatAdmin(), 'admin', self::CHANNEL_TRANSAKSI)
            ->assertOk()
            ->assertJsonStructure(['auth']);
    }

    public function test_mahasiswa_ditolak_channel_transaksi(): void
    {
        $mahasiswa = $this->buatUser(Mahasiswa::ROLE, '123456789012');

        $this->authChannel($mahasiswa, 'mahasiswa', self::CHANNEL_TRANSAKSI)
            ->assertForbidden();
    }

    public function test_dosen_ditolak_channel_transaksi(): void
    {
        $dosen = $this->buatUser(Dosen::ROLE, '19990001');

        $this->authChannel($dosen, 'dosen', self::CHANNEL_TRANSAKSI)
            ->assertForbidden();
    }

    public function test_tamu_ditolak_channel_transaksi(): void
    {
        $this->authChannel(null, 'mahasiswa', self::CHANNEL_TRANSAKSI)
            ->assertForbidden();
    }

    public function test_admin_dapat_langganan_channel_stok(): void
    {
        $this->authChannel($this->buatAdmin(), 'admin', self::CHANNEL_STOK)
            ->assertOk()
            ->assertJsonStructure(['auth']);
    }

    public function test_mahasiswa_dapat_langganan_channel_stok(): void
    {
        $mahasiswa = $this->buatUser(Mahasiswa::ROLE, '123456789012');

        $this->authChannel($mahasiswa, 'mahasiswa', self::CHANNEL_STOK)
            ->assertOk()
            ->assertJsonStructure(['auth']);
    }

    public function test_dosen_dapat_langganan_channel_stok(): void
    {
        $dosen = $this->buatUser(Dosen::ROLE, '19990001');

        $this->authChannel($dosen, 'dosen', self::CHANNEL_STOK)
            ->assertOk()
            ->assertJsonStructure(['auth']);
    }

    public function test_tamu_ditolak_channel_stok(): void
    {
        $this->authChannel(null, 'mahasiswa', self::CHANNEL_STOK)
            ->assertForbidden();
    }

    public function test_mahasiswa_dapat_langganan_channel_dirinya(): void
    {
        $mahasiswa = $this->buatUser(Mahasiswa::ROLE, '123456789012');

        $this->authChannel($mahasiswa, 'mahasiswa', 'private-user.mahasiswa.'.$mahasiswa->id)
            ->assertOk()
            ->assertJsonStructure(['auth']);
    }

    public function test_mahasiswa_ditolak_channel_user_lain(): void
    {
        $mahasiswa = $this->buatUser(Mahasiswa::ROLE, '123456789012');
        $lain = $this->buatUser(Mahasiswa::ROLE, '220209502167');

        $this->assertNotSame($mahasiswa->id, $lain->id);

        $this->authChannel($mahasiswa, 'mahasiswa', 'private-user.mahasiswa.'.$lain->id)
            ->assertForbidden();
    }

    public function test_tamu_ditolak_channel_user(): void
    {
        $mahasiswa = $this->buatUser(Mahasiswa::ROLE, '123456789012');

        $this->authChannel(null, 'mahasiswa', 'private-user.mahasiswa.'.$mahasiswa->id)
            ->assertForbidden();
    }
}
