<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Peminjaman;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardPengajuanMenungguTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Mahasiswa $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-15 12:00:00'));

        $this->admin = Admin::create([
            'nip' => '99999990',
            'nama_lengkap' => 'Test Admin',
            'email' => 'adminpengajuanmenunggu@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->mahasiswa = Mahasiswa::create([
            'identifier' => '99999991',
            'nama_lengkap' => 'Test Mhs',
            'prodi' => 'TI',
            'email' => 'pengajuanmenunggu@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($this->admin, 'admin');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buatPeminjaman(string $status): Peminjaman
    {
        return Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $this->mahasiswa->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => '2026-03-10',
            'tanggal_rencana_kembali' => '2026-03-20',
            'status' => $status,
        ]);
    }

    public function test_angka_utama_hanya_pengajuan_menunggu(): void
    {
        $this->buatPeminjaman('menunggu');
        $this->buatPeminjaman('menunggu');
        $this->buatPeminjaman('disetujui');
        $this->buatPeminjaman('dipinjam');
        $this->buatPeminjaman('ditolak');
        $this->buatPeminjaman('dibatalkan');

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->where('pengajuanMenunggu.menunggu', 2));
    }

    public function test_tanpa_pengajuan_menunggu_angka_nol(): void
    {
        $this->buatPeminjaman('disetujui');

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->where('pengajuanMenunggu.menunggu', 0));
    }
}
