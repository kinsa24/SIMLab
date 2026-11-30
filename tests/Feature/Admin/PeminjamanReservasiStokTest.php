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
 * Reservasi stok: peminjaman yang disetujui mengunci stok sampai barangnya
 * diserahkan, sehingga dua pengajuan tidak bisa disetujui melebihi stok.
 */
class PeminjamanReservasiStokTest extends TestCase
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
            'nip' => '90000020',
            'nama_lengkap' => 'Admin Reservasi',
            'email' => 'adminreservasi@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->mahasiswaA = $this->buatUser('80000020', 'Mahasiswa A');
        $this->mahasiswaB = $this->buatUser('80000021', 'Mahasiswa B');

        $this->jenis = JenisBarang::create(['nama_jenis' => 'Alat']);
        $this->kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $this->satuan = Satuan::create(['nama_satuan' => 'pcs']);
        $this->laboratorium = Laboratorium::create(['nama_lab' => 'Lab Reservasi']);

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
            'kode_barang' => sprintf('BRG-R%04d', $this->kodeSeq),
            'nama_barang' => $nama,
            'stok' => $stok,
            'jenis_id' => $this->jenis->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $this->laboratorium->id,
        ]);
    }

    private function buatPeminjaman(Mahasiswa $user, string $status = 'menunggu'): Peminjaman
    {
        return Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $user->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => today()->toDateString(),
            'tanggal_rencana_kembali' => today()->toDateString(),
            'status' => $status,
        ]);
    }

    private function tambahDetail(Peminjaman $peminjaman, Barang $barang, int $jumlah, string $status = 'menunggu'): PeminjamanDetail
    {
        return PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $barang->id,
            'jumlah' => $jumlah,
            'status' => $status,
        ]);
    }

    public function test_approve_kedua_ditolak_karena_stok_sudah_dipesan(): void
    {
        $barang = $this->buatBarang('Arduino', 5);

        $peminjamanA = $this->buatPeminjaman($this->mahasiswaA);
        $this->tambahDetail($peminjamanA, $barang, 5);

        $peminjamanB = $this->buatPeminjaman($this->mahasiswaB);
        $this->tambahDetail($peminjamanB, $barang, 1);

        // A disetujui lebih dulu → 5 unit dipesan.
        $this->post("/admin/peminjaman/{$peminjamanA->id}/approve")
            ->assertSessionHas('success');

        $this->assertSame('disetujui', $peminjamanA->refresh()->status);

        // Stok fisik belum berkurang; yang berubah hanya reservasi.
        $this->assertSame(5, $barang->refresh()->stok);

        // B tidak boleh disetujui karena sisa tersedia 0.
        $this->post("/admin/peminjaman/{$peminjamanB->id}/approve")
            ->assertSessionHas('error', 'Stok Arduino tidak mencukupi untuk disetujui (tersedia 0, diminta 1).');

        $this->assertSame('menunggu', $peminjamanB->refresh()->status);
        $this->assertSame(5, $barang->refresh()->stok);
    }

    public function test_admin_bisa_mendahulukan_pengajuan_kecil(): void
    {
        $barang = $this->buatBarang('Arduino', 5);

        $peminjamanA = $this->buatPeminjaman($this->mahasiswaA);
        $this->tambahDetail($peminjamanA, $barang, 5);

        $peminjamanB = $this->buatPeminjaman($this->mahasiswaB);
        $this->tambahDetail($peminjamanB, $barang, 1);

        // B disetujui lebih dulu → sisa tersedia 4.
        $this->post("/admin/peminjaman/{$peminjamanB->id}/approve")
            ->assertSessionHas('success');

        // A butuh 5, sisa 4 → ditolak.
        $this->post("/admin/peminjaman/{$peminjamanA->id}/approve")
            ->assertSessionHas('error', 'Stok Arduino tidak mencukupi untuk disetujui (tersedia 4, diminta 5).');

        $this->assertSame('disetujui', $peminjamanB->refresh()->status);
        $this->assertSame('menunggu', $peminjamanA->refresh()->status);
    }

    public function test_pengembalian_membuka_kembali_alokasi_untuk_pengajuan_lain(): void
    {
        $barang = $this->buatBarang('Arduino', 5);

        $peminjamanA = $this->buatPeminjaman($this->mahasiswaA);
        $detailA = $this->tambahDetail($peminjamanA, $barang, 5);

        $peminjamanB = $this->buatPeminjaman($this->mahasiswaB);
        $this->tambahDetail($peminjamanB, $barang, 1);

        // A disetujui → semua 5 unit dipesan.
        $this->post("/admin/peminjaman/{$peminjamanA->id}/approve")
            ->assertSessionHas('success');

        // B belum bisa disetujui.
        $this->post("/admin/peminjaman/{$peminjamanB->id}/approve")
            ->assertSessionHas('error');

        // Serahkan A: stok fisik 5 → 0, reservasi berubah jadi "terpinjam".
        $this->post("/admin/peminjaman/{$peminjamanA->id}/serahkan")
            ->assertSessionHas('success');

        $this->assertSame(0, $barang->refresh()->stok);

        // Simulasikan A mengajukan pengembalian, lalu admin mengonfirmasinya.
        $detailA->update(['status' => 'menunggu_pengembalian']);

        $this->post("/admin/pengembalian/{$peminjamanA->id}/kembalikan", [
            'items' => [[
                'detail_id' => $detailA->id,
                'jumlah_baik' => 5,
                'jumlah_rusak' => 0,
            ]],
        ])->assertSessionHas('success');

        // Unit baik tidak menambah stok baru; semuanya masuk stok bekas.
        $this->assertSame(0, $barang->refresh()->stok);
        $this->assertDatabaseHas('stok_bekas', [
            'barang_id' => $barang->id,
            'laboratorium_id' => $barang->laboratorium_id,
            'jumlah' => 5,
        ]);

        // Stok bekas membuat B tetap bisa disetujui, seluruhnya dari bekas.
        $this->post("/admin/peminjaman/{$peminjamanB->id}/approve")
            ->assertSessionHas('success');

        $detailB = $peminjamanB->details()->firstOrFail();
        $this->assertSame(0, (int) $detailB->jumlah_dari_stok_sistem);
        $this->assertSame(1, (int) $detailB->jumlah_dari_stok_bekas);

        $this->assertSame('selesai', $peminjamanA->refresh()->status);
        $this->assertSame('disetujui', $peminjamanB->refresh()->status);
    }

    public function test_pengajuan_baru_ditolak_saat_stok_sudah_dipesan(): void
    {
        $barang = $this->buatBarang('Arduino', 5);

        $peminjamanA = $this->buatPeminjaman($this->mahasiswaA);
        $this->tambahDetail($peminjamanA, $barang, 5);

        $this->post("/admin/peminjaman/{$peminjamanA->id}/approve")
            ->assertSessionHas('success');

        // B mengajukan 1 unit, padahal semua sudah dipesan A.
        $this->actingAs($this->mahasiswaB, 'mahasiswa')
            ->post('/mahasiswa/keranjang/ajukan', [
                'tujuan' => 'praktikum',
                'tanggal_pinjam' => today()->toDateString(),
                'tanggal_rencana_kembali' => today()->toDateString(),
                'catatan' => 'Keperluan pengujian reservasi stok.',
                'items' => [['barang_id' => $barang->id, 'jumlah' => 1]],
            ])
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('peminjamans', 1);
    }

    public function test_penyerahan_sebagian_tetap_mereservasi_sisa_item(): void
    {
        $barang = $this->buatBarang('Arduino', 5);

        // Header sudah "dipinjam": sebagian item sudah diserahkan, sisanya
        // masih menunggu dan harus tetap dihitung sebagai pesanan.
        $peminjamanA = $this->buatPeminjaman($this->mahasiswaA, 'dipinjam');
        $this->tambahDetail($peminjamanA, $barang, 3, 'dipinjam');
        $this->tambahDetail($peminjamanA, $barang, 2, 'menunggu');

        $peminjamanB = $this->buatPeminjaman($this->mahasiswaB);
        $this->tambahDetail($peminjamanB, $barang, 4);

        // Sisa tersedia = 5 - 2 = 3, jadi 4 ditolak.
        $this->post("/admin/peminjaman/{$peminjamanB->id}/approve")
            ->assertSessionHas('error', 'Stok Arduino tidak mencukupi untuk disetujui (tersedia 3, diminta 4).');

        // 3 unit masih bisa disetujui.
        $peminjamanB->details()->update(['jumlah' => 3]);

        $this->post("/admin/peminjaman/{$peminjamanB->id}/approve")
            ->assertSessionHas('success');
    }

    public function test_batalkan_persetujuan_melepas_reservasi(): void
    {
        $barang = $this->buatBarang('Arduino', 5);

        $peminjamanA = $this->buatPeminjaman($this->mahasiswaA);
        $this->tambahDetail($peminjamanA, $barang, 5);

        $peminjamanB = $this->buatPeminjaman($this->mahasiswaB);
        $this->tambahDetail($peminjamanB, $barang, 1);

        $this->post("/admin/peminjaman/{$peminjamanA->id}/approve")
            ->assertSessionHas('success');

        $this->post("/admin/peminjaman/{$peminjamanB->id}/approve")
            ->assertSessionHas('error');

        // Admin berubah pikiran sebelum barang diserahkan.
        $this->post("/admin/peminjaman/{$peminjamanA->id}/batalkan-persetujuan")
            ->assertSessionHas('success');

        $this->assertSame('menunggu', $peminjamanA->refresh()->status);
        $this->assertNull($peminjamanA->admin_id);

        // Reservasi lepas → B bisa disetujui.
        $this->post("/admin/peminjaman/{$peminjamanB->id}/approve")
            ->assertSessionHas('success');

        $this->assertSame('disetujui', $peminjamanB->refresh()->status);
    }

    public function test_batalkan_persetujuan_ditolak_setelah_barang_diserahkan(): void
    {
        $barang = $this->buatBarang('Arduino', 5);

        $peminjaman = $this->buatPeminjaman($this->mahasiswaA);
        $this->tambahDetail($peminjaman, $barang, 3);

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        $this->post("/admin/peminjaman/{$peminjaman->id}/serahkan")
            ->assertSessionHas('success');

        $this->post("/admin/peminjaman/{$peminjaman->id}/batalkan-persetujuan")
            ->assertSessionHas('error', 'Barang sudah diserahkan. Gunakan alur pengembalian untuk mengembalikan stok.');

        $this->assertSame('dipinjam', $peminjaman->refresh()->status);
        $this->assertSame(2, $barang->refresh()->stok);
    }

    public function test_approve_tidak_mengurangi_stok_fisik(): void
    {
        $barang = $this->buatBarang('Arduino', 5);

        $peminjaman = $this->buatPeminjaman($this->mahasiswaA);
        $this->tambahDetail($peminjaman, $barang, 3);

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        // Stok fisik baru berkurang saat barang diserahkan.
        $this->assertSame(5, $barang->refresh()->stok);

        $this->post("/admin/peminjaman/{$peminjaman->id}/serahkan")
            ->assertSessionHas('success');

        $this->assertSame(2, $barang->refresh()->stok);
    }

    public function test_katalog_mahasiswa_menampilkan_stok_tersedia(): void
    {
        $barang = $this->buatBarang('Arduino', 5);

        $peminjaman = $this->buatPeminjaman($this->mahasiswaA);
        $this->tambahDetail($peminjaman, $barang, 4);

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        $this->actingAs($this->mahasiswaB, 'mahasiswa')
            ->get('/mahasiswa/alat-bahan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/AlatBahan/Main/index')
                ->where('barangs.0.id', $barang->id)
                ->where('barangs.0.stok', 1));
    }
}
