<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Peminjaman;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PeminjamanRedirectTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '90000004',
            'nama_lengkap' => 'Test Admin Redirect',
            'email' => 'adminredirect@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->actingAs($this->admin, 'admin');
    }

    private function buatPeminjaman(string $status = 'menunggu'): Peminjaman
    {
        $mhs = Mahasiswa::create([
            'identifier' => '80000009',
            'nama_lengkap' => 'User Redirect',
            'prodi' => 'TI',
            'email' => '80000009@example.com',
            'password' => Hash::make('password'),
        ]);

        return Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $mhs->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => today()->toDateString(),
            'tanggal_rencana_kembali' => today()->toDateString(),
            'status' => $status,
        ]);
    }

    private function urlDaftar(): string
    {
        return 'http://localhost/admin/peminjaman?q=a&status=menunggu&page=2';
    }

    /** Referer halaman lain (bukan daftar) — aksi harus diarahkan ke daftar. */
    private function urlHalamanLain(int $id): string
    {
        return "http://localhost/admin/peminjaman/riwayat?q={$id}";
    }

    public function test_approve_dari_daftar_mempertahankan_query(): void
    {
        $peminjaman = $this->buatPeminjaman('menunggu');

        $this->from($this->urlDaftar())
            ->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertRedirect($this->urlDaftar());
    }

    public function test_approve_dari_halaman_lain_ke_daftar(): void
    {
        $peminjaman = $this->buatPeminjaman('menunggu');

        $this->from($this->urlHalamanLain($peminjaman->id))
            ->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertRedirect(route('peminjaman.index'));
    }

    public function test_reject_dari_daftar_mempertahankan_query(): void
    {
        $peminjaman = $this->buatPeminjaman('menunggu');

        $this->from($this->urlDaftar())
            ->post("/admin/peminjaman/{$peminjaman->id}/reject", [
                'catatan_penolakan' => 'Berkas belum lengkap.',
            ])
            ->assertRedirect($this->urlDaftar());
    }

    public function test_reject_dari_halaman_lain_ke_daftar(): void
    {
        $peminjaman = $this->buatPeminjaman('menunggu');

        $this->from($this->urlHalamanLain($peminjaman->id))
            ->post("/admin/peminjaman/{$peminjaman->id}/reject", [
                'catatan_penolakan' => 'Berkas belum lengkap.',
            ])
            ->assertRedirect(route('peminjaman.index'));
    }

    public function test_serahkan_dari_daftar_mempertahankan_query(): void
    {
        // Status "menunggu" memicu cabang error "harus disetujui" — juga lewat helper
        $peminjaman = $this->buatPeminjaman('menunggu');

        $this->from($this->urlDaftar())
            ->post("/admin/peminjaman/{$peminjaman->id}/serahkan")
            ->assertRedirect($this->urlDaftar());
    }

    public function test_serahkan_dari_halaman_lain_ke_daftar(): void
    {
        $peminjaman = $this->buatPeminjaman('menunggu');

        $this->from($this->urlHalamanLain($peminjaman->id))
            ->post("/admin/peminjaman/{$peminjaman->id}/serahkan")
            ->assertRedirect(route('peminjaman.index'));
    }
}
