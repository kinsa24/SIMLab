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
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardActionableLoansTest extends TestCase
{
    use RefreshDatabase;

    private Mahasiswa $user;

    private int $barangSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-03-15 12:00:00'));

        $admin = Admin::create([
            'nip' => '77770001',
            'nama_lengkap' => 'Admin Dashboard',
            'email' => 'dashboard-actionable@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->actingAs($admin, 'admin');

        $this->user = Mahasiswa::create([
            'identifier' => '88880001',
            'nama_lengkap' => 'Budi Santoso',
            'prodi' => 'TI',
            'email' => 'dashboard-user@example.com',
            'password' => Hash::make('password'),
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * `loans` adalah deferred prop: halaman awal tidak memuatnya. Tes meminta
     * prop itu lewat partial reload, persis seperti `<Deferred>` di browser.
     */
    private function dashboardDenganLoans()
    {
        return $this->get('/admin/dashboard');
    }

    public function test_dashboard_menampilkan_ajuan_pengembalian_dan_peminjaman_terlambat_dengan_aksi_yang_tepat(): void
    {
        $ajuan = $this->buatPeminjaman('2026-03-20', 'menunggu_pengembalian', 'menunggu_pengembalian', 'Kabel HDMI');
        $terlambat = $this->buatPeminjaman('2026-03-10', 'dipinjam', 'dipinjam', 'Multimeter');
        $this->buatPeminjaman('2026-03-15', 'dipinjam', 'dipinjam', 'Osiloskop');

        $this->dashboardDenganLoans()
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->loadDeferredProps(fn ($deferred) => $deferred
                    ->has('loans', 2)
                    ->where('loans.0.id', $terlambat->id)
                    ->where('loans.0.nama', 'Budi Santoso')
                    ->where('loans.0.identifier', '88880001')
                    ->where('loans.0.barang', ['Multimeter'])
                    ->where('loans.0.tanggal_pinjam', '2026-03-10')
                    ->where('loans.0.tanggal_rencana_kembali', '2026-03-10')
                    ->where('loans.0.status', 'dipinjam')
                    ->where('loans.0.terlambat_hari', 5)
                    ->where('loans.0.aksi_url', route('peminjaman.index'))
                    ->where('loans.0.aksi_label', 'Menu Peminjaman')
                    ->where('loans.1.id', $ajuan->id)
                    ->where('loans.1.status', 'menunggu_pengembalian')
                    ->where('loans.1.terlambat_hari', 0)
                    ->where('loans.1.aksi_url', route('pengembalian.index'))
                    ->where('loans.1.aksi_label', 'Menu Pengembalian')));
    }

    private function buatPeminjaman(string $tanggalKembali, string $statusHeader, string $statusDetail, string $namaBarang): Peminjaman
    {
        $peminjaman = Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $this->user->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => '2026-03-10',
            'tanggal_rencana_kembali' => $tanggalKembali,
            'status' => $statusHeader,
        ]);

        $this->barangSequence++;
        $laboratorium = Laboratorium::firstOrCreate(['nama_lab' => 'Lab Dashboard']);
        $jenis = JenisBarang::firstOrCreate(['nama_jenis' => 'Alat']);
        $kategori = Kategori::firstOrCreate(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $satuan = Satuan::firstOrCreate(['nama_satuan' => 'pcs']);
        $barang = Barang::create([
            'kode_barang' => sprintf('BRG-DASH-%04d', $this->barangSequence),
            'nama_barang' => $namaBarang,
            'stok' => 10,
            'jenis_id' => $jenis->id,
            'kategori_id' => $kategori->id,
            'satuan_id' => $satuan->id,
            'laboratorium_id' => $laboratorium->id,
        ]);

        PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $barang->id,
            'jumlah' => 1,
            'status' => $statusDetail,
        ]);

        return $peminjaman;
    }
}
