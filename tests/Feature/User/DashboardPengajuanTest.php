<?php

namespace Tests\Feature\User;

use App\Models\Admin\Peminjaman;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardPengajuanTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeUser(string $identifier = '71000001', string $role = Mahasiswa::ROLE): Mahasiswa|Dosen
    {
        $data = [
            'identifier' => $identifier,
            'nama_lengkap' => 'User Dashboard '.$identifier,
            'email' => $identifier.'@example.com',
            'password' => Hash::make('password'),
        ];

        return $role === Dosen::ROLE
            ? Dosen::create($data)
            : Mahasiswa::create($data + ['prodi' => 'TI']);
    }

    private function makePeminjaman(Mahasiswa|Dosen $user, string $status, ?string $tanggalPengembalian = null): Peminjaman
    {
        return Peminjaman::create([
            'user_type' => $user->getMorphClass(),
            'user_id' => $user->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => '2026-03-01',
            'tanggal_rencana_kembali' => '2026-03-02',
            'tanggal_pengembalian' => $tanggalPengembalian,
            'status' => $status,
        ]);
    }

    public function test_pengajuan_ditolak_tidak_tampil_di_dashboard_mahasiswa(): void
    {
        $user = $this->makeUser();
        $this->makePeminjaman($user, 'ditolak');

        $this->actingAs($user, 'mahasiswa')
            ->get('/mahasiswa/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/Dashboard/Dashboard')
                ->where('pengajuan', null));
    }

    public function test_pengajuan_dibatalkan_tidak_tampil_di_dashboard_dosen(): void
    {
        $user = $this->makeUser('71000002', Dosen::ROLE);
        $this->makePeminjaman($user, 'dibatalkan');

        $this->actingAs($user, 'dosen')
            ->get('/dosen/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/Dashboard/Dashboard')
                ->where('pengajuan', null));
    }

    public function test_pengajuan_terbaru_ditolak_tidak_fallback_ke_pengajuan_sebelumnya(): void
    {
        $user = $this->makeUser('71000003');

        Carbon::setTestNow(Carbon::parse('2026-03-01 08:00:00'));
        $this->makePeminjaman($user, 'dipinjam');

        Carbon::setTestNow(Carbon::parse('2026-03-02 08:00:00'));
        $this->makePeminjaman($user, 'ditolak');

        $this->actingAs($user, 'mahasiswa')
            ->get('/mahasiswa/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('pengajuan', null));
    }

    public function test_status_selain_ditolak_dan_dibatalkan_tetap_tampil(): void
    {
        $user = $this->makeUser('71000004');

        foreach (['menunggu', 'disetujui', 'dipinjam', 'menunggu_pengembalian'] as $status) {
            $peminjaman = $this->makePeminjaman($user, $status);

            $this->actingAs($user, 'mahasiswa')
                ->get('/mahasiswa/dashboard')
                ->assertOk()
                ->assertInertia(fn ($page) => $page
                    ->where('pengajuan.id', $peminjaman->id)
                    ->where('pengajuan.status', $status));
        }
    }

    public function test_selesai_tampil_di_sesi_pertama_dan_tetap_tampil_di_sesi_yang_sama(): void
    {
        $user = $this->makeUser('71000005');
        $peminjaman = $this->makePeminjaman($user, 'selesai');

        $this->actingAs($user, 'mahasiswa');

        $this->get('/mahasiswa/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('pengajuan.id', $peminjaman->id)
                ->where('pengajuan.status', 'selesai'));

        $this->assertNotNull($peminjaman->refresh()->selesai_dilihat_at);

        // Masih sesi yang sama: kartu tetap tampil.
        $this->get('/mahasiswa/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('pengajuan.id', $peminjaman->id)
                ->where('pengajuan.status', 'selesai'));
    }

    public function test_selesai_hilang_setelah_login_ulang(): void
    {
        $user = $this->makeUser('71000006');
        $this->makePeminjaman($user, 'selesai');

        $this->actingAs($user, 'mahasiswa');

        $this->get('/mahasiswa/dashboard')
            ->assertInertia(fn ($page) => $page->where('pengajuan.status', 'selesai'));

        $this->post('/logout')->assertRedirect('/login');

        // Login kembali (sesi baru) → kartu selesai tidak tampil lagi.
        $this->actingAs($user, 'mahasiswa')
            ->get('/mahasiswa/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('pengajuan', null));
    }

    public function test_selesai_lama_tetap_tampil_jika_belum_pernah_dilihat(): void
    {
        $user = $this->makeUser('71000007');

        $peminjaman = $this->makePeminjaman($user, 'selesai', '2026-03-01 10:00:00');
        // Pengembalian jauh lebih dari 1 hari lalu, tetapi belum pernah dilihat.
        $peminjaman->forceFill([
            'created_at' => Carbon::parse('2026-02-28 10:00:00'),
            'updated_at' => Carbon::parse('2026-03-01 10:00:00'),
        ])->save();

        Carbon::setTestNow(Carbon::parse('2026-03-15 12:00:00'));

        $this->actingAs($user, 'mahasiswa')
            ->get('/mahasiswa/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('pengajuan.id', $peminjaman->id)
                ->where('pengajuan.status', 'selesai'));
    }
}
