<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Peminjaman;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PeminjamanApproveTanggalTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Mahasiswa $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '90000099',
            'nama_lengkap' => 'Admin Tanggal',
            'email' => 'admintanggal@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->mahasiswa = Mahasiswa::create([
            'identifier' => '81000099',
            'nama_lengkap' => 'Mahasiswa Tanggal',
            'prodi' => 'TI',
            'email' => '81000099@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($this->admin, 'admin');
    }

    private function makePeminjaman(string $tanggalPinjam, string $status = 'menunggu'): Peminjaman
    {
        return Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $this->mahasiswa->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => $tanggalPinjam,
            'tanggal_rencana_kembali' => $tanggalPinjam,
            'status' => $status,
        ]);
    }

    public function test_approve_diblokir_saat_tanggal_pinjam_sudah_lewat(): void
    {
        $peminjaman = $this->makePeminjaman(today()->subDay()->toDateString());

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('error', 'Tanggal pinjam sudah lewat. Minta peminjam mengubah tanggal peminjaman terlebih dahulu.');

        $peminjaman->refresh();

        $this->assertSame('menunggu', $peminjaman->status);
        $this->assertNull($peminjaman->admin_id);
    }

    public function test_approve_boleh_saat_tanggal_pinjam_hari_ini(): void
    {
        $peminjaman = $this->makePeminjaman(today()->toDateString());

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        $this->assertSame('disetujui', $peminjaman->refresh()->status);
    }

    public function test_approve_berhasil_setelah_tanggal_diubah_ke_hari_ini(): void
    {
        $peminjaman = $this->makePeminjaman(today()->subDays(2)->toDateString());

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('error');

        $this->assertSame('menunggu', $peminjaman->refresh()->status);

        $this->actingAs($this->mahasiswa, 'mahasiswa')
            ->post("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/ubah-tanggal", [
                'tanggal_pinjam' => today()->toDateString(),
                'tanggal_rencana_kembali' => today()->toDateString(),
            ])
            ->assertSessionHas('success');

        $this->actingAs($this->admin, 'admin')
            ->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        $this->assertSame('disetujui', $peminjaman->refresh()->status);
    }
}
