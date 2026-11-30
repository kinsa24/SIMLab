<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\PeminjamanDetail;
use App\Models\Admin\Pengadaan;
use App\Models\Admin\Satuan;
use App\Models\Admin\StokOpnameKegiatan;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TransaksiPaginationTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Laboratorium $lab;

    private JenisBarang $jenis;

    private Kategori $kategori;

    private Satuan $satuan;

    private int $kodeSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '90000002',
            'nama_lengkap' => 'Test Admin Transaksi',
            'email' => 'admintransaksi@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->actingAs($this->admin, 'admin');

        $this->lab = Laboratorium::create(['nama_lab' => 'Embedded System']);
        $this->jenis = JenisBarang::create(['nama_jenis' => 'Alat', 'wajib_dikembalikan' => true]);
        $this->kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $this->satuan = Satuan::create(['nama_satuan' => 'pcs']);
    }

    private function buatUser(string $nim, string $nama): Mahasiswa
    {
        return Mahasiswa::create([
            'identifier' => $nim,
            'nama_lengkap' => $nama,
            'prodi' => 'TI',
            'email' => "{$nim}@example.com",
            'password' => Hash::make('password'),
        ]);
    }

    private function buatPeminjaman(Mahasiswa $mahasiswa, string $status): Peminjaman
    {
        return Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $mahasiswa->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => '2026-03-01',
            'tanggal_rencana_kembali' => '2026-03-02',
            'status' => $status,
        ]);
    }

    private function buatBarang(): Barang
    {
        $this->kodeSeq++;

        return Barang::create([
            'kode_barang' => sprintf('BRG-%04d', $this->kodeSeq),
            'nama_barang' => 'Barang Test '.$this->kodeSeq,
            'stok' => 5,
            'jenis_id' => $this->jenis->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $this->lab->id,
        ]);
    }

    public function test_peminjaman_dipaginasi_10_per_halaman(): void
    {
        $mhs = $this->buatUser('80000001', 'Satu Dua');
        foreach (range(1, 12) as $i) {
            $this->buatPeminjaman($mhs, 'menunggu');
        }

        $this->get('/admin/peminjaman')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Peminjaman/Main/index')
                ->has('peminjamans', 10)
                ->where('peminjamanMeta.current_page', 1)
                ->where('peminjamanMeta.last_page', 2)
                ->where('peminjamanMeta.total', 12)
                ->where('peminjamanMeta.per_page', 10));

        $this->get('/admin/peminjaman?page=2')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Peminjaman/Main/index')
                ->has('peminjamans', 2)
                ->where('peminjamanMeta.current_page', 2));
    }

    public function test_peminjaman_filter_status_dan_q_nama_mahasiswa(): void
    {
        $budi = $this->buatUser('80000002', 'Budi Santoso');
        $siti = $this->buatUser('80000003', 'Siti Aminah');

        foreach (range(1, 6) as $i) {
            $this->buatPeminjaman($budi, 'menunggu');
        }
        foreach (range(1, 4) as $i) {
            $this->buatPeminjaman($siti, 'disetujui');
        }

        $this->get('/admin/peminjaman?status=disetujui')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Peminjaman/Main/index')
                ->has('peminjamans', 4)
                ->where('peminjamanMeta.total', 4));

        $this->get('/admin/peminjaman?q=Budi')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Peminjaman/Main/index')
                ->has('peminjamans', 6)
                ->where('peminjamanMeta.total', 6));
    }

    public function test_riwayat_hanya_selesai_ditolak_dan_q(): void
    {
        $budi = $this->buatUser('80000004', 'Budi Santoso');
        $siti = $this->buatUser('80000005', 'Siti Aminah');

        foreach (range(1, 3) as $i) {
            $this->buatPeminjaman($budi, 'selesai');
            $this->buatPeminjaman($siti, 'ditolak');
        }
        // Tidak boleh muncul di riwayat
        $this->buatPeminjaman($budi, 'menunggu');
        $this->buatPeminjaman($siti, 'dipinjam');
        // Pembatalan oleh peminjam tidak masuk riwayat admin.
        $this->buatPeminjaman($siti, 'dibatalkan');

        $this->get('/admin/peminjaman/riwayat')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Peminjaman/Riwayat/Riwayat')
                ->has('riwayats', 6)
                ->where('riwayatMeta.total', 6));

        $this->get('/admin/peminjaman/riwayat?q=Siti')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Peminjaman/Riwayat/Riwayat')
                ->where('riwayatMeta.total', 3));
    }

    public function test_pengembalian_hanya_menunggu_pengembalian_dan_q(): void
    {
        $budi = $this->buatUser('80000006', 'Budi Santoso');
        $siti = $this->buatUser('80000007', 'Siti Aminah');
        $barangs = collect(range(1, 4))->map(fn () => $this->buatBarang());

        $pengembalian = $this->buatPeminjaman($budi, 'menunggu_pengembalian');
        $barangs->take(2)->each(fn ($barang) => PeminjamanDetail::create([
            'peminjaman_id' => $pengembalian->id,
            'barang_id' => $barang->id,
            'jumlah' => 1,
            'status' => 'menunggu_pengembalian',
        ]));

        $sitiPengembalian = $this->buatPeminjaman($siti, 'menunggu_pengembalian');
        PeminjamanDetail::create([
            'peminjaman_id' => $sitiPengembalian->id,
            'barang_id' => $barangs->last()->id,
            'jumlah' => 1,
            'status' => 'menunggu_pengembalian',
        ]);

        // Punya detail tapi status dipinjam — tidak boleh muncul
        $tidakAda = $this->buatPeminjaman($budi, 'dipinjam');
        PeminjamanDetail::create([
            'peminjaman_id' => $tidakAda->id,
            'barang_id' => $barangs->get(2)->id,
            'jumlah' => 1,
            'status' => 'dipinjam',
        ]);

        $this->get('/admin/pengembalian')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Pengembalian/Main/index')
                ->has('pengembalians', 2)
                ->where('pengembalianMeta.total', 2));

        $this->get('/admin/pengembalian?q=Siti')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Pengembalian/Main/index')
                ->has('pengembalians', 1)
                ->where('pengembalianMeta.total', 1));
    }

    public function test_stok_opname_dipaginasi_10_per_halaman(): void
    {
        foreach (range(1, 12) as $i) {
            StokOpnameKegiatan::create([
                'nama' => "Stock Opname PNPB Periode {$i}",
                'sumber' => 'PNPB',
                'periode' => "Periode {$i}",
                'tanggal' => sprintf('2026-01-%02d 08:00:00', $i),
            ]);
        }

        $this->get('/admin/stok-opname')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/StokOpname/Main/index')
                ->has('kegiatans', 10)
                ->where('kegiatanMeta.current_page', 1)
                ->where('kegiatanMeta.last_page', 2)
                ->where('kegiatanMeta.total', 12));

        $this->get('/admin/stok-opname?page=2')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/StokOpname/Main/index')
                ->has('kegiatans', 2));
    }

    public function test_stok_opname_q_sumber_pengadaan(): void
    {
        $pnbp = StokOpnameKegiatan::create([
            'nama' => 'Stock Opname PNPB Ganjil 2026/2027',
            'sumber' => 'PNPB',
            'periode' => 'Ganjil 2026/2027',
            'tanggal' => '2026-01-05 09:00:00',
        ]);
        StokOpnameKegiatan::create([
            'nama' => 'Stock Opname BOPTN Genap 2025/2026',
            'sumber' => 'BOPTN',
            'periode' => 'Genap 2025/2026',
            'tanggal' => '2026-02-10 09:00:00',
        ]);

        // Cari berdasarkan sumber pengadaan.
        $this->get('/admin/stok-opname?q=PNPB')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/StokOpname/Main/index')
                ->has('kegiatans', 1)
                ->where('kegiatanMeta.total', 1)
                ->where('kegiatans.0.id', $pnbp->id));

        // Cari berdasarkan periode.
        $this->get('/admin/stok-opname?q=Genap')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/StokOpname/Main/index')
                ->where('kegiatanMeta.total', 1)
                ->where('kegiatans.0.periode', 'Genap 2025/2026'));
    }

    public function test_pengadaan_dipaginasi_dan_q_periode(): void
    {
        foreach (range(1, 7) as $i) {
            Pengadaan::create([
                'tanggal' => sprintf('2026-01-%02d', $i),
                'periode' => 'Januari 2026',
                'admin_id' => $this->admin->id,
            ]);
        }
        foreach (range(8, 12) as $i) {
            Pengadaan::create([
                'tanggal' => sprintf('2026-02-%02d', $i - 7),
                'periode' => 'Februari 2026',
                'admin_id' => $this->admin->id,
            ]);
        }

        $this->get('/admin/pengadaan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Pengadaan/Main/index')
                ->has('pengadaans', 10)
                ->where('pengadaanMeta.total', 12)
                ->where('pengadaanMeta.last_page', 2));

        $this->get('/admin/pengadaan?q=Januari')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Pengadaan/Main/index')
                ->where('pengadaanMeta.total', 7));

        $this->get('/admin/pengadaan?periode='.urlencode('Februari 2026'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Pengadaan/Main/index')
                ->where('pengadaanMeta.total', 5));
    }

    public function test_pengadaan_filter_rentang_tanggal(): void
    {
        Pengadaan::create(['tanggal' => '2026-01-05', 'periode' => 'Januari 2026', 'admin_id' => $this->admin->id]);
        $jan20 = Pengadaan::create(['tanggal' => '2026-01-20', 'periode' => 'Januari 2026', 'admin_id' => $this->admin->id]);
        Pengadaan::create(['tanggal' => '2026-02-10', 'periode' => 'Februari 2026', 'admin_id' => $this->admin->id]);

        $this->get('/admin/pengadaan?date_from=2026-01-10&date_to=2026-01-31')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Pengadaan/Main/index')
                ->has('pengadaans', 1)
                ->where('pengadaanMeta.total', 1)
                ->where('pengadaans.0.id', $jan20->id));
    }

    public function test_pengadaan_periode_list_distinct(): void
    {
        Pengadaan::create(['tanggal' => '2026-01-05', 'periode' => 'Januari 2026', 'admin_id' => $this->admin->id]);
        Pengadaan::create(['tanggal' => '2026-01-20', 'periode' => 'Januari 2026', 'admin_id' => $this->admin->id]);
        Pengadaan::create(['tanggal' => '2026-02-10', 'periode' => 'Februari 2026', 'admin_id' => $this->admin->id]);

        $this->get('/admin/pengadaan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Pengadaan/Main/index')
                ->has('periodeList', 2)
                ->where('periodeList.0', 'Januari 2026'));
    }

    public function test_transaksi_page_999_kosong_tanpa_error(): void
    {
        $mhs = $this->buatUser('80000008', 'Page Test');
        $this->buatPeminjaman($mhs, 'menunggu');
        StokOpnameKegiatan::create([
            'nama' => 'Stock Opname PNPB Ganjil 2026/2027',
            'sumber' => 'PNPB',
            'periode' => 'Ganjil 2026/2027',
            'tanggal' => '2026-01-05 09:00:00',
        ]);
        Pengadaan::create(['tanggal' => '2026-01-05', 'periode' => 'Januari 2026', 'admin_id' => $this->admin->id]);

        $this->get('/admin/peminjaman?page=999')->assertOk()
            ->assertInertia(fn ($page) => $page->has('peminjamans', 0));
        $this->get('/admin/stok-opname?page=999')->assertOk()
            ->assertInertia(fn ($page) => $page->has('kegiatans', 0));
        $this->get('/admin/pengadaan?page=999')->assertOk()
            ->assertInertia(fn ($page) => $page->has('pengadaans', 0));
    }
}
