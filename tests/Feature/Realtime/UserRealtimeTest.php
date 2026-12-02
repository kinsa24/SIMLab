<?php

namespace Tests\Feature\Realtime;

use App\Events\UserDataChanged;
use App\Models\Admin\Admin;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Event UserDataChanged dikirim via DB::afterCommit, sehingga test ini
 * memakai DatabaseMigrations: tanpa transaksi pembungkus test, callback
 * afterCommit langsung tereksekusi dan Event::fake bisa mengklaimnya.
 */
class UserRealtimeTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        // Pengujian fokus ke broadcast, bukan captcha
        config(['captcha.disable' => true]);
    }

    private function buatAdmin(): Admin
    {
        $admin = Admin::create([
            'nip' => '90000099',
            'nama_lengkap' => 'Admin Realtime',
            'email' => 'adminrealtime@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'admin');

        return $admin;
    }

    private function buatMahasiswa(string $identifier = '123456789012'): Mahasiswa
    {
        $user = Mahasiswa::create([
            'identifier' => $identifier,
            'nama_lengkap' => 'Budi',
            'email' => 'budi'.$identifier.'@example.com',
            'prodi' => 'Teknik Komputer',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this->actingAs($user, 'mahasiswa');

        return $user;
    }

    private function namaChannel(UserDataChanged $event): array
    {
        return collect($event->broadcastOn())
            ->map(fn ($channel): string => $channel->name)
            ->values()
            ->all();
    }

    public function test_registrasi_mahasiswa_broadcast_created_ke_admin(): void
    {
        Event::fake([UserDataChanged::class]);

        $this->post('/register', [
            'identifier' => '2301001',
            'nama_lengkap' => 'User Testing',
            'email' => 'testing@example.com',
            'prodi' => 'TK',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'captcha' => 'bypass',
        ])->assertRedirect(route('verification.email', absolute: false));

        Event::assertDispatched(function (UserDataChanged $event): bool {
            $channel = $this->namaChannel($event);

            return $event->action === 'created'
                && $event->userId === null
                && $channel === ['private-admin.users'];
        });
    }

    public function test_admin_buat_dosen_broadcast_created_ke_admin(): void
    {
        $this->buatAdmin();

        Event::fake([UserDataChanged::class]);

        $this->post('/admin/users/dosen', [
            'identifier' => '19999999',
            'email' => 'dosen.baru@example.com',
            'nama_lengkap' => 'Dosen Baru',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertRedirect();

        Event::assertDispatched(function (UserDataChanged $event): bool {
            $channel = $this->namaChannel($event);

            return $event->action === 'created'
                && $event->userId === null
                && $channel === ['private-admin.users'];
        });
    }

    public function test_admin_update_mahasiswa_broadcast_updated_ke_admin_dan_user_terkait(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $this->buatAdmin();

        Event::fake([UserDataChanged::class]);

        $this->put("/admin/users/mahasiswa/{$mahasiswa->id}", [
            'identifier' => $mahasiswa->identifier,
            'nama_lengkap' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'prodi' => 'Teknik Komputer',
        ])->assertRedirect();

        Event::assertDispatched(function (UserDataChanged $event) use ($mahasiswa): bool {
            $channel = $this->namaChannel($event);

            return $event->action === 'updated'
                && $event->userId === $mahasiswa->id
                && $channel === ['private-admin.users', 'private-user.mahasiswa.'.$mahasiswa->id];
        });
    }

    public function test_admin_update_dosen_broadcast_updated_ke_admin_dan_user_terkait(): void
    {
        $this->buatAdmin();
        $dosen = Dosen::create([
            'identifier' => '19990001',
            'nama_lengkap' => 'Dosen Lama',
            'email' => 'dosen.lama@example.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        Event::fake([UserDataChanged::class]);

        $this->put("/admin/users/dosen/{$dosen->id}", [
            'identifier' => $dosen->identifier,
            'email' => 'dosen.baru@example.com',
            'nama_lengkap' => 'Dosen Baru',
        ])->assertRedirect();

        Event::assertDispatched(function (UserDataChanged $event) use ($dosen): bool {
            $channel = $this->namaChannel($event);

            return $event->action === 'updated'
                && $event->userId === $dosen->id
                && $channel === ['private-admin.users', 'private-user.dosen.'.$dosen->id];
        });
    }

    public function test_generate_bebas_lab_broadcast_updated_ke_admin(): void
    {
        $mahasiswa = $this->buatMahasiswa('88888888');

        Event::fake([UserDataChanged::class]);

        $this->post('/mahasiswa/bebas-lab/generate', [
            'alamat' => 'Jalan Contoh No. 1',
            'no_hp' => '081234567890',
        ])->assertRedirect();

        // Surat sudah tersimpan sebelum broadcast (afterCommit)
        $this->assertDatabaseHas('surat_signatures', [
            'user_id' => $mahasiswa->id,
            'jenis_surat' => 'surat_bebas_laboratorium',
        ]);

        Event::assertDispatched(function (UserDataChanged $event) use ($mahasiswa): bool {
            $channel = $this->namaChannel($event);

            return $event->action === 'updated'
                && $event->userId === $mahasiswa->id
                && $channel === ['private-admin.users', 'private-user.mahasiswa.'.$mahasiswa->id];
        });
    }
}
