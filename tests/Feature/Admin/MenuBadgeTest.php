<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\PeminjamanDetail;
use App\Models\Admin\RequestBarang;
use App\Models\Admin\Satuan;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Badge sidebar staf: jumlah pekerjaan yang menunggu tindakan.
 *
 * - peminjaman   = pengajuan berstatus "menunggu"
 * - pengembalian = peminjaman yang punya detail "menunggu_pengembalian"
 * - requestBarang = request barang berstatus "menunggu"
 */
class MenuBadgeTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Mahasiswa $mahasiswa;

    private JenisBarang $jenis;

    private Barang $barang;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '88888888',
            'nama_lengkap' => 'Test Admin Badge',
            'email' => 'adminbadge@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->mahasiswa = Mahasiswa::create([
            'identifier' => '88888887',
            'nama_lengkap' => 'Test Mhs Badge',
            'prodi' => 'TI',
            'email' => 'mhsbadge@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->jenis = JenisBarang::create(['nama_jenis' => 'Alat', 'wajib_dikembalikan' => true]);
        $kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $satuan = Satuan::create(['nama_satuan' => 'pcs']);
        $laboratorium = Laboratorium::create(['nama_lab' => 'Embedded System']);

        $this->barang = Barang::create([
            'kode_barang' => 'BRG-0001',
            'nama_barang' => 'Osiloskop',
            'stok' => 10,
            'jenis_id' => $this->jenis->id,
            'kategori_id' => $kategori->id,
            'satuan_id' => $satuan->id,
            'laboratorium_id' => $laboratorium->id,
        ]);
    }

    /** Satu peminjaman + detailnya; tiap elemen $statusDetail menjadi satu detail. */
    private function buatPeminjaman(string $status, array $statusDetail = ['dipinjam']): Peminjaman
    {
        $peminjaman = Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $this->mahasiswa->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => '2026-03-01',
            'tanggal_rencana_kembali' => '2026-03-20',
            'status' => $status,
        ]);

        foreach ($statusDetail as $detailStatus) {
            PeminjamanDetail::create([
                'peminjaman_id' => $peminjaman->id,
                'barang_id' => $this->barang->id,
                'jumlah' => 1,
                'status' => $detailStatus,
            ]);
        }

        return $peminjaman;
    }

    private function buatRequestBarang(string $status = 'menunggu'): RequestBarang
    {
        return RequestBarang::create([
            'user_type' => 'mahasiswa',
            'user_id' => $this->mahasiswa->id,
            'jenis_id' => $this->jenis->id,
            'nama_barang' => 'Sensor Suhu DHT22',
            'jumlah' => 1,
            'kebutuhan' => 'penelitian',
            'status' => $status,
        ]);
    }

    public function test_badge_menghitung_transaksi_yang_menunggu_tindakan(): void
    {
        $this->buatPeminjaman('menunggu');
        $this->buatPeminjaman('menunggu');
        $this->buatPeminjaman('disetujui'); // belum diserahkan, bukan badge peminjaman
        $this->buatPeminjaman('dipinjam', ['menunggu_pengembalian']);

        $this->buatRequestBarang();
        $this->buatRequestBarang();
        $this->buatRequestBarang('disetujui'); // sudah diputuskan

        $this->actingAs($this->admin, 'admin');

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->where('menuBadges.peminjaman', 2)
                ->where('menuBadges.pengembalian', 1)
                ->where('menuBadges.requestBarang', 2));
    }

    public function test_pengembalian_badge_menghitung_peminjaman_unik(): void
    {
        // Dua detail "menunggu_pengembalian" dalam satu peminjaman tetap 1.
        $this->buatPeminjaman('menunggu_pengembalian', ['menunggu_pengembalian', 'menunggu_pengembalian']);

        $this->actingAs($this->admin, 'admin');

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->where('menuBadges.peminjaman', 0)
                ->where('menuBadges.pengembalian', 1));
    }

    public function test_badge_nol_saat_tidak_ada_tindakan(): void
    {
        $this->actingAs($this->admin, 'admin');

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->where('menuBadges.peminjaman', 0)
                ->where('menuBadges.pengembalian', 0)
                ->where('menuBadges.requestBarang', 0));
    }

    public function test_badge_null_untuk_pengguna_biasa(): void
    {
        $this->actingAs($this->mahasiswa, 'mahasiswa');

        $this->get('/mahasiswa/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->whereNull('menuBadges.peminjaman')
                ->whereNull('menuBadges.pengembalian')
                ->whereNull('menuBadges.requestBarang'));
    }
}