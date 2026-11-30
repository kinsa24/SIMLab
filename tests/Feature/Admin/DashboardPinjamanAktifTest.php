<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\PeminjamanDetail;
use App\Models\Admin\Satuan;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardPinjamanAktifTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Mahasiswa $mahasiswa;

    private Barang $barang;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '66666666',
            'nama_lengkap' => 'Test Admin',
            'email' => 'adminpinjamanaktif@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->mahasiswa = Mahasiswa::create([
            'identifier' => '99999999',
            'nama_lengkap' => 'Test Mhs',
            'prodi' => 'TI',
            'email' => 'pinjamanaktif@example.com',
            'password' => Hash::make('password'),
        ]);

        $jenis = JenisBarang::create(['nama_jenis' => 'Alat']);
        $kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $satuan = Satuan::create(['nama_satuan' => 'pcs']);
        $laboratorium = Laboratorium::create(['nama_lab' => 'Embedded System']);

        $this->barang = Barang::create([
            'kode_barang' => 'BRG-0001',
            'nama_barang' => 'Osiloskop',
            'stok' => 10,
            'jenis_id' => $jenis->id,
            'kategori_id' => $kategori->id,
            'satuan_id' => $satuan->id,
            'laboratorium_id' => $laboratorium->id,
        ]);

        $this->actingAs($this->admin, 'admin');
    }

    /** Satu pengajuan beserta detailnya; tiap detail = [jumlah, status]. */
    private function buatPeminjaman(array $details): Peminjaman
    {
        $peminjaman = Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $this->mahasiswa->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => '2026-03-01',
            'tanggal_rencana_kembali' => '2026-03-20',
            'status' => 'dipinjam',
        ]);

        foreach ($details as [$jumlah, $status]) {
            PeminjamanDetail::create([
                'peminjaman_id' => $peminjaman->id,
                'barang_id' => $this->barang->id,
                'jumlah' => $jumlah,
                'status' => $status,
            ]);
        }

        return $peminjaman;
    }

    public function test_hanya_pengajuan_dengan_barang_masih_di_luar(): void
    {
        // Aktif: dipinjam & menunggu pengembalian.
        $this->buatPeminjaman([[3, 'dipinjam'], [2, 'menunggu_pengembalian']]);
        // Tidak aktif.
        $this->buatPeminjaman([[4, 'selesai']]);
        $this->buatPeminjaman([[1, 'menunggu']]);
        $this->buatPeminjaman([[5, 'ditolak']]);

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->where('pinjamanAktif.pengajuan', 1));
    }

    public function test_beberapa_detail_dalam_satu_pengajuan_dihitung_satu(): void
    {
        $this->buatPeminjaman([[2, 'dipinjam'], [1, 'dipinjam']]);

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->where('pinjamanAktif.pengajuan', 1));
    }

    public function test_menghitung_semua_pengajuan_aktif(): void
    {
        $this->buatPeminjaman([[1, 'dipinjam']]);
        $this->buatPeminjaman([[1, 'menunggu_pengembalian']]);
        $this->buatPeminjaman([[1, 'dipinjam']]);

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->where('pinjamanAktif.pengajuan', 3));
    }

    public function test_tanpa_peminjaman_aktif_angka_nol(): void
    {
        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->where('pinjamanAktif.pengajuan', 0));
    }
}