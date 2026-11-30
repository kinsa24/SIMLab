<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Peminjaman;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardPengajuanTest extends TestCase
{
    use RefreshDatabase;

    private Mahasiswa $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-15 12:00:00'));

        $this->mahasiswa = Mahasiswa::create([
            'identifier' => '88888888',
            'nama_lengkap' => 'Test Mhs',
            'prodi' => 'TI',
            'email' => 'pengajuan@example.com',
            'password' => Hash::make('password'),
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buatPengajuan(string $tanggalPinjam, string $status = 'disetujui', ?string $createdAt = null): void
    {
        $pengajuan = new Peminjaman([
            'user_type' => 'mahasiswa',
            'user_id' => $this->mahasiswa->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => $tanggalPinjam,
            'tanggal_rencana_kembali' => Carbon::parse($tanggalPinjam)->addDay()->toDateString(),
            'status' => $status,
        ]);
        if ($createdAt !== null) {
            $pengajuan->created_at = $createdAt;
        }
        $pengajuan->save();
    }

    private function actingAsAdmin(): void
    {
        $admin = Admin::create([
            'nip' => '22222222',
            'nama_lengkap' => 'Test Admin',
            'email' => 'adminpengajuan@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'admin');
    }

    public function test_hitung_bulan_ini_dan_lalu(): void
    {
        // Bulan penuh: Mar 20 (setelah "hari ini" 15 Mar) tetap dihitung.
        foreach (['2026-03-05', '2026-03-12', '2026-03-20'] as $tanggal) {
            $this->buatPengajuan($tanggal);
        }
        foreach (['2026-02-03', '2026-02-25'] as $tanggal) {
            $this->buatPengajuan($tanggal);
        }

        $this->actingAsAdmin();

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->where('pengajuan.jumlah', 3)
                ->where('pengajuan.bulan_lalu', 2)
                ->where('pengajuan.persen', 50));
    }

    public function test_tanggal_satu_dan_terakhir_bulan(): void
    {
        // Masuk: tepi awal & tepi akhir kedua bulan.
        foreach (['2026-03-01', '2026-03-31', '2026-02-01', '2026-02-28'] as $tanggal) {
            $this->buatPengajuan($tanggal);
        }
        // Keluar: sebelum Februari dan tepat awal bulan depan.
        foreach (['2026-01-31', '2026-04-01'] as $tanggal) {
            $this->buatPengajuan($tanggal);
        }

        $this->actingAsAdmin();

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->where('pengajuan.jumlah', 2)
                ->where('pengajuan.bulan_lalu', 2)
                ->where('pengajuan.persen', 0));
    }

    public function test_persen_nol_saat_bulan_lalu_kosong(): void
    {
        foreach (range(1, 2) as $i) {
            $this->buatPengajuan('2026-03-05');
        }

        $this->actingAsAdmin();

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->where('pengajuan.jumlah', 2)
                ->where('pengajuan.bulan_lalu', 0)
                ->whereNull('pengajuan.persen'));
    }

    public function test_tanpa_pengajuan_kirim_nol(): void
    {
        // Hanya pengajuan lama (Januari, di luar kedua bulan jendela).
        $this->buatPengajuan('2026-01-20');

        $this->actingAsAdmin();

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->where('pengajuan.jumlah', 0)
                ->where('pengajuan.bulan_lalu', 0)
                ->whereNull('pengajuan.persen'));
    }

    public function test_status_ditolak_menunggu_tidak_dihitung(): void
    {
        foreach (['disetujui', 'dipinjam', 'menunggu_pengembalian', 'selesai', 'ditolak', 'menunggu'] as $status) {
            $this->buatPengajuan('2026-03-05', $status);
        }

        $this->actingAsAdmin();

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->where('pengajuan.jumlah', 4)
                ->where('pengajuan.bulan_lalu', 0)
                ->whereNull('pengajuan.persen'));
    }

    public function test_tanggal_pinjam_bukan_created_at(): void
    {
        // created_at masuk jendela tapi tanggal_pinjam di luar → tidak dihitung.
        $this->buatPengajuan('2026-01-31', 'disetujui', now()->toDateTimeString());
        $this->buatPengajuan('2026-04-01', 'disetujui', now()->toDateTimeString());
        // tanggal_pinjam di jendela meski created_at kemarin → dihitung.
        $this->buatPengajuan('2026-03-14', 'disetujui', now()->subDay()->toDateTimeString());

        $this->actingAsAdmin();

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->where('pengajuan.jumlah', 1)
                ->where('pengajuan.bulan_lalu', 0)
                ->whereNull('pengajuan.persen'));
    }

    public function test_mahasiswa_tetap_dapat_dashboard_mahasiswa(): void
    {
        Mahasiswa::create([
            'identifier' => '99999999',
            'nama_lengkap' => 'Test Mhs',
            'prodi' => 'TI',
            'email' => 'testmhs@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs(Mahasiswa::firstOrFail(), 'mahasiswa');

        $this->get('/mahasiswa/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('User/Dashboard/Dashboard'));
    }
}
