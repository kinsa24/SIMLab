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
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Pembatalan pengajuan yang sudah disetujui tetapi barangnya belum diserahkan,
 * mis. karena peminjam tidak datang mengambil barang.
 */
class PeminjamanBatalkanTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Mahasiswa $mahasiswaA;

    private Mahasiswa $mahasiswaB;

    private JenisBarang $jenis;

    private Kategori $kategori;

    private Satuan $satuan;

    private Laboratorium $laboratorium;

    private int $kodeSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '90000021',
            'nama_lengkap' => 'Admin Pembatalan',
            'email' => 'adminpembatalan@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->mahasiswaA = $this->buatUser('80000022', 'Mahasiswa A');
        $this->mahasiswaB = $this->buatUser('80000023', 'Mahasiswa B');

        $this->jenis = JenisBarang::create(['nama_jenis' => 'Alat']);
        $this->kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $this->satuan = Satuan::create(['nama_satuan' => 'pcs']);
        $this->laboratorium = Laboratorium::create(['nama_lab' => 'Lab Pembatalan']);

        RateLimiter::clear('transaksi-peminjaman:admin:'.$this->admin->getKey());

        $this->actingAs($this->admin, 'admin');
    }

    private function buatUser(string $identifier, string $nama): Mahasiswa
    {
        return Mahasiswa::create([
            'identifier' => $identifier,
            'nama_lengkap' => $nama,
            'prodi' => 'TI',
            'email' => "{$identifier}@example.com",
            'password' => Hash::make('password'),
        ]);
    }

    private function buatBarang(string $nama, int $stok): Barang
    {
        $this->kodeSeq++;

        return Barang::create([
            'kode_barang' => sprintf('BRG-B%04d', $this->kodeSeq),
            'nama_barang' => $nama,
            'stok' => $stok,
            'jenis_id' => $this->jenis->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $this->laboratorium->id,
        ]);
    }

    private function buatPeminjaman(
        Mahasiswa $user,
        string $status = 'menunggu',
        ?string $tanggalPinjam = null,
    ): Peminjaman {
        return Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $user->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => $tanggalPinjam ?? today()->toDateString(),
            'tanggal_rencana_kembali' => today()->toDateString(),
            'status' => $status,
        ]);
    }

    private function tambahDetail(
        Peminjaman $peminjaman,
        Barang $barang,
        int $jumlah,
        string $status = 'menunggu',
    ): PeminjamanDetail {
        return PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $barang->id,
            'jumlah' => $jumlah,
            'status' => $status,
        ]);
    }

    public function test_batalkan_menutup_pengajuan_dan_melepas_reservasi(): void
    {
        $barang = $this->buatBarang('Arduino', 5);

        $peminjamanA = $this->buatPeminjaman($this->mahasiswaA);
        $this->tambahDetail($peminjamanA, $barang, 5);

        $peminjamanB = $this->buatPeminjaman($this->mahasiswaB);
        $this->tambahDetail($peminjamanB, $barang, 1);

        $this->post("/admin/peminjaman/{$peminjamanA->id}/approve")
            ->assertSessionHas('success');

        // Stok masih dipesan A, B belum bisa disetujui.
        $this->post("/admin/peminjaman/{$peminjamanB->id}/approve")
            ->assertSessionHas('error');

        $this->post("/admin/peminjaman/{$peminjamanA->id}/batalkan")
            ->assertSessionHas('success');

        $peminjamanA->refresh();

        $this->assertSame('dibatalkan', $peminjamanA->status);
        $this->assertSame(
            'Pengajuan dibatalkan sebelum tanggal pengambilan.',
            $peminjamanA->catatan_pembatalan,
        );

        $detailA = $peminjamanA->details()->firstOrFail();
        $this->assertSame('dibatalkan', $detailA->status);
        $this->assertSame(0, (int) $detailA->jumlah_dari_stok_sistem);
        $this->assertSame(0, (int) $detailA->jumlah_dari_stok_bekas);

        // Stok fisik tidak pernah berubah; yang lepas hanya reservasi.
        $this->assertSame(5, $barang->refresh()->stok);

        // Reservasi lepas → pengajuan B kini bisa disetujui.
        $this->post("/admin/peminjaman/{$peminjamanB->id}/approve")
            ->assertSessionHas('success');

        $this->assertSame('disetujui', $peminjamanB->refresh()->status);
    }

    public function test_batalkan_setelah_tanggal_lewat_memakai_catatan_barang_tidak_diambil(): void
    {
        $barang = $this->buatBarang('Arduino', 5);

        // Pengajuan sudah disetujui tetapi tanggal pengambilannya kemarin.
        $peminjaman = $this->buatPeminjaman(
            $this->mahasiswaA,
            'disetujui',
            today()->subDay()->toDateString(),
        );
        $this->tambahDetail($peminjaman, $barang, 2);

        $this->post("/admin/peminjaman/{$peminjaman->id}/batalkan")
            ->assertSessionHas('success');

        $this->assertSame('dibatalkan', $peminjaman->refresh()->status);
        $this->assertSame(
            'Barang tidak diambil sampai tanggal pengambilan lewat.',
            $peminjaman->catatan_pembatalan,
        );
    }

    public function test_batalkan_ditolak_setelah_barang_diserahkan(): void
    {
        $barang = $this->buatBarang('Arduino', 5);

        $peminjaman = $this->buatPeminjaman($this->mahasiswaA);
        $this->tambahDetail($peminjaman, $barang, 3);

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        $this->post("/admin/peminjaman/{$peminjaman->id}/serahkan")
            ->assertSessionHas('success');

        $this->post("/admin/peminjaman/{$peminjaman->id}/batalkan")
            ->assertSessionHas('error', 'Barang sudah diserahkan. Gunakan alur pengembalian untuk mengembalikan stok.');

        $this->assertSame('dipinjam', $peminjaman->refresh()->status);
        $this->assertSame(2, $barang->refresh()->stok);
    }

    public function test_batalkan_ditolak_untuk_pengajuan_yang_belum_disetujui(): void
    {
        $peminjaman = $this->buatPeminjaman($this->mahasiswaA);

        $this->post("/admin/peminjaman/{$peminjaman->id}/batalkan")
            ->assertSessionHas('error', 'Hanya pengajuan yang sudah disetujui yang bisa dibatalkan.');

        $this->assertSame('menunggu', $peminjaman->refresh()->status);
    }

    public function test_pengajuan_dibatalkan_masuk_riwayat_dan_bisa_dihapus(): void
    {
        $barang = $this->buatBarang('Arduino', 5);

        $peminjaman = $this->buatPeminjaman($this->mahasiswaA);
        $this->tambahDetail($peminjaman, $barang, 1);

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        $this->post("/admin/peminjaman/{$peminjaman->id}/batalkan")
            ->assertSessionHas('success');

        $this->get('/admin/peminjaman/riwayat')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Peminjaman/Riwayat/Riwayat')
                ->where('riwayats.0.id', $peminjaman->id)
                ->where('riwayats.0.status', 'dibatalkan'));

        $this->delete("/admin/peminjaman/riwayat/{$peminjaman->id}")
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('peminjamans', ['id' => $peminjaman->id]);
    }

    public function test_user_melihat_status_dibatalkan_beserta_catatannya(): void
    {
        $barang = $this->buatBarang('Arduino', 5);

        $peminjaman = $this->buatPeminjaman($this->mahasiswaA);
        $this->tambahDetail($peminjaman, $barang, 1);

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        $this->post("/admin/peminjaman/{$peminjaman->id}/batalkan")
            ->assertSessionHas('success');

        $this->actingAs($this->mahasiswaA, 'mahasiswa')
            ->get("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/RiwayatPinjaman/Detail/index')
                ->where('peminjaman.status', 'dibatalkan')
                ->where('peminjaman.catatan_pembatalan', 'Pengajuan dibatalkan sebelum tanggal pengambilan.'));
    }
}
