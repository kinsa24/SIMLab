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
use App\Models\Admin\StokBekas;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Alokasi stok bekas untuk alat: approve mengambil stok sistem lebih dulu,
 * sisanya dari bekas, dan serah memotong kedua kolam sesuai pembagian.
 */
class StokBekasTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Mahasiswa $mahasiswa;

    private JenisBarang $jenisAlat;

    private JenisBarang $jenisBahan;

    private Kategori $kategori;

    private Satuan $satuan;

    private Laboratorium $laboratorium;

    private int $kodeSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '90000031',
            'nama_lengkap' => 'Admin Stok Bekas',
            'email' => 'adminstokbekas@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->mahasiswa = Mahasiswa::create([
            'identifier' => '80000031',
            'nama_lengkap' => 'Mahasiswa Stok Bekas',
            'prodi' => 'TI',
            'email' => '80000031@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->jenisAlat = JenisBarang::create([
            'nama_jenis' => 'Alat',
            'wajib_dikembalikan' => true,
        ]);
        $this->jenisBahan = JenisBarang::create([
            'nama_jenis' => 'Bahan',
            'wajib_dikembalikan' => false,
        ]);
        $this->kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $this->satuan = Satuan::create(['nama_satuan' => 'pcs']);
        $this->laboratorium = Laboratorium::create(['nama_lab' => 'Lab Stok Bekas']);

        RateLimiter::clear('transaksi-peminjaman:admin:'.$this->admin->getKey());

        $this->actingAs($this->admin, 'admin');
    }

    private function buatBarang(string $nama, int $stok, ?JenisBarang $jenis = null): Barang
    {
        $this->kodeSeq++;

        return Barang::create([
            'kode_barang' => sprintf('BRG-B%04d', $this->kodeSeq),
            'nama_barang' => $nama,
            'stok' => $stok,
            'jenis_id' => ($jenis ?? $this->jenisAlat)->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $this->laboratorium->id,
        ]);
    }

    private function isiStokBekas(Barang $barang, int $jumlah): StokBekas
    {
        return StokBekas::create([
            'barang_id' => $barang->id,
            'laboratorium_id' => $barang->laboratorium_id,
            'jumlah' => $jumlah,
        ]);
    }

    private function buatPeminjaman(int $jumlah, Barang $barang, string $tujuan = 'praktikum'): array
    {
        $peminjaman = Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $this->mahasiswa->id,
            'tujuan' => $tujuan,
            'tanggal_pinjam' => today()->toDateString(),
            'tanggal_rencana_kembali' => today()->toDateString(),
            'status' => 'menunggu',
        ]);

        $detail = PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $barang->id,
            'jumlah' => $jumlah,
            'status' => 'menunggu',
        ]);

        return [$peminjaman, $detail];
    }

    public function test_approve_memakai_stok_sistem_lebih_dulu(): void
    {
        $barang = $this->buatBarang('Arduino', 7);
        $this->isiStokBekas($barang, 2);

        [$peminjaman, $detail] = $this->buatPeminjaman(5, $barang);

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        $detail->refresh();
        $this->assertSame(5, (int) $detail->jumlah_dari_stok_sistem);
        $this->assertSame(0, (int) $detail->jumlah_dari_stok_bekas);

        // Approve hanya mereservasi; stok fisik belum berubah.
        $this->assertSame(7, $barang->refresh()->stok);
        $this->assertSame(2, (int) $barang->fresh()->stokBekas()->sum('jumlah'));
    }

    public function test_approve_mengambil_sisa_dari_stok_bekas(): void
    {
        $barang = $this->buatBarang('Arduino', 3);
        $this->isiStokBekas($barang, 2);

        [$peminjaman, $detail] = $this->buatPeminjaman(5, $barang);

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        $detail->refresh();
        $this->assertSame(3, (int) $detail->jumlah_dari_stok_sistem);
        $this->assertSame(2, (int) $detail->jumlah_dari_stok_bekas);

        // Serahkan memotong kedua kolam sesuai pembagian, tanpa dobel potong.
        $this->post("/admin/peminjaman/{$peminjaman->id}/serahkan")
            ->assertSessionHas('success');

        $this->assertSame(0, $barang->refresh()->stok);
        $this->assertSame(0, (int) $barang->fresh()->stokBekas()->sum('jumlah'));
    }

    public function test_workshop_memakai_stok_sistem_lebih_dulu(): void
    {
        $barang = $this->buatBarang('Arduino', 3);
        $this->isiStokBekas($barang, 2);

        [$peminjaman, $detail] = $this->buatPeminjaman(5, $barang, 'workshop');

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        $detail->refresh();
        $this->assertSame(3, (int) $detail->jumlah_dari_stok_sistem);
        $this->assertSame(2, (int) $detail->jumlah_dari_stok_bekas);
    }

    public function test_approve_ditolak_bila_total_sistem_dan_bekas_kurang(): void
    {
        $barang = $this->buatBarang('Arduino', 3);
        $this->isiStokBekas($barang, 1);

        [$peminjaman, $detail] = $this->buatPeminjaman(5, $barang);

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas(
                'error',
                'Stok Arduino tidak mencukupi untuk disetujui (stok baru tersedia 3, stok sisa pakai tersedia 1, diminta 5).',
            );

        $this->assertSame('menunggu', $peminjaman->refresh()->status);
        $detail->refresh();
        $this->assertSame(0, (int) $detail->jumlah_dari_stok_sistem);
        $this->assertSame(0, (int) $detail->jumlah_dari_stok_bekas);

        // Tidak ada stok yang berubah.
        $this->assertSame(3, $barang->refresh()->stok);
        $this->assertSame(1, (int) $barang->fresh()->stokBekas()->sum('jumlah'));
    }

    public function test_penelitian_memakai_stok_bekas_lebih_dulu(): void
    {
        $barang = $this->buatBarang('Arduino', 5);
        $this->isiStokBekas($barang, 2);

        [$peminjaman, $detail] = $this->buatPeminjaman(3, $barang, 'penelitian');

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        $detail->refresh();
        $this->assertSame(1, (int) $detail->jumlah_dari_stok_sistem);
        $this->assertSame(2, (int) $detail->jumlah_dari_stok_bekas);

        // Serah memotong kedua kolam; stok sistem hanya berkurang untuk sisa
        // yang tidak tertutup stok bekas.
        $this->post("/admin/peminjaman/{$peminjaman->id}/serahkan")
            ->assertSessionHas('success');

        $this->assertSame(4, $barang->refresh()->stok);
        $this->assertSame(0, (int) $barang->fresh()->stokBekas()->sum('jumlah'));
    }

    public function test_penelitian_beralih_ke_stok_sistem_bila_sisa_pakai_kurang(): void
    {
        $barang = $this->buatBarang('Arduino', 5);
        $this->isiStokBekas($barang, 1);

        [$peminjaman, $detail] = $this->buatPeminjaman(3, $barang, 'penelitian');

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        $detail->refresh();
        $this->assertSame(1, (int) $detail->jumlah_dari_stok_bekas);
        $this->assertSame(2, (int) $detail->jumlah_dari_stok_sistem);
    }

    public function test_penelitian_tanpa_sisa_pakai_memakai_stok_sistem(): void
    {
        $barang = $this->buatBarang('Arduino', 4);

        [$peminjaman, $detail] = $this->buatPeminjaman(2, $barang, 'penelitian');

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        $detail->refresh();
        $this->assertSame(2, (int) $detail->jumlah_dari_stok_sistem);
        $this->assertSame(0, (int) $detail->jumlah_dari_stok_bekas);
    }

    public function test_bahan_penelitian_tetap_memakai_stok_sistem(): void
    {
        $barang = $this->buatBarang('Kabel Jumper', 5, $this->jenisBahan);
        $this->isiStokBekas($barang, 10);

        [$peminjaman, $detail] = $this->buatPeminjaman(3, $barang, 'penelitian');

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        $detail->refresh();
        $this->assertSame(3, (int) $detail->jumlah_dari_stok_sistem);
        $this->assertSame(0, (int) $detail->jumlah_dari_stok_bekas);
    }

    public function test_penelitian_ditolak_bila_total_stok_tidak_cukup(): void
    {
        $barang = $this->buatBarang('Arduino', 2);
        $this->isiStokBekas($barang, 1);

        [$peminjaman] = $this->buatPeminjaman(5, $barang, 'penelitian');

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas(
                'error',
                'Stok Arduino tidak mencukupi untuk disetujui (stok baru tersedia 2, stok sisa pakai tersedia 1, diminta 5).',
            );

        $this->assertSame('menunggu', $peminjaman->refresh()->status);
    }

    public function test_bahan_tetap_memakai_stok_sistem_saja(): void
    {
        $barang = $this->buatBarang('Kabel Jumper', 5, $this->jenisBahan);
        $this->isiStokBekas($barang, 10);

        [$peminjaman, $detail] = $this->buatPeminjaman(5, $barang);

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        $detail->refresh();
        $this->assertSame(5, (int) $detail->jumlah_dari_stok_sistem);
        $this->assertSame(0, (int) $detail->jumlah_dari_stok_bekas);
    }

    public function test_bahan_tidak_memakai_stok_bekas_saat_stok_sistem_kurang(): void
    {
        $barang = $this->buatBarang('Kabel Jumper', 2, $this->jenisBahan);
        $this->isiStokBekas($barang, 10);

        [$peminjaman] = $this->buatPeminjaman(3, $barang);

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('error', 'Stok Kabel Jumper tidak mencukupi untuk disetujui (tersedia 2, diminta 3).');

        $this->assertSame('menunggu', $peminjaman->refresh()->status);
    }

    public function test_serahkan_ditolak_dan_tidak_memotong_apa_pun_saat_stok_bekas_berkurang(): void
    {
        $barang = $this->buatBarang('Arduino', 3);
        $stokBekas = $this->isiStokBekas($barang, 2);

        [$peminjaman, $detail] = $this->buatPeminjaman(5, $barang);

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        // Saldo bekas berubah setelah approve (mis. opname) sampai tidak cukup.
        $stokBekas->update(['jumlah' => 1]);

        $this->post("/admin/peminjaman/{$peminjaman->id}/serahkan")
            ->assertSessionHas('error', 'Stok bekas Arduino tidak mencukupi (tersedia 1, dibutuhkan 2).');

        // Rollback: status detail, stok sistem, dan stok bekas tetap.
        $detail->refresh();
        $this->assertSame('menunggu', $detail->status);
        $this->assertSame(3, $barang->refresh()->stok);
        $this->assertSame(1, (int) $stokBekas->refresh()->jumlah);
    }

    public function test_batalkan_persetujuan_mengosongkan_pembagian(): void
    {
        $barang = $this->buatBarang('Arduino', 3);
        $this->isiStokBekas($barang, 2);

        [$peminjaman, $detail] = $this->buatPeminjaman(5, $barang);

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        $this->post("/admin/peminjaman/{$peminjaman->id}/batalkan-persetujuan")
            ->assertSessionHas('success');

        $this->assertSame('menunggu', $peminjaman->refresh()->status);
        $detail->refresh();
        $this->assertSame(0, (int) $detail->jumlah_dari_stok_sistem);
        $this->assertSame(0, (int) $detail->jumlah_dari_stok_bekas);
    }

    public function test_katalog_menampilkan_total_stok_sistem_dan_bekas(): void
    {
        $barang = $this->buatBarang('Arduino', 0);
        $this->isiStokBekas($barang, 2);

        $this->actingAs($this->mahasiswa, 'mahasiswa')
            ->get('/mahasiswa/alat-bahan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/AlatBahan/Main/index')
                ->where('barangs.0.id', $barang->id)
                ->where('barangs.0.stok', 2));
    }

    public function test_pengajuan_memakai_total_stok_sistem_dan_bekas(): void
    {
        $barang = $this->buatBarang('Arduino', 0);
        $this->isiStokBekas($barang, 2);

        $this->actingAs($this->mahasiswa, 'mahasiswa')
            ->post('/mahasiswa/keranjang/ajukan', [
                'tujuan' => 'praktikum',
                'tanggal_pinjam' => today()->toDateString(),
                'tanggal_rencana_kembali' => today()->toDateString(),
                'catatan' => 'Keperluan pengujian stok bekas.',
                'items' => [['barang_id' => $barang->id, 'jumlah' => 2]],
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('peminjamans', 1);

        // Melebihi total (2) tetap ditolak walau stok bekas ada.
        $this->actingAs($this->mahasiswa, 'mahasiswa')
            ->post('/mahasiswa/keranjang/ajukan', [
                'tujuan' => 'praktikum',
                'tanggal_pinjam' => today()->toDateString(),
                'tanggal_rencana_kembali' => today()->toDateString(),
                'catatan' => 'Keperluan pengujian stok bekas.',
                'items' => [['barang_id' => $barang->id, 'jumlah' => 3]],
            ])
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('peminjamans', 1);
    }
}
