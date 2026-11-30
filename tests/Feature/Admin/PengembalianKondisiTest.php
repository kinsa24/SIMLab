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

class PengembalianKondisiTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Mahasiswa $mahasiswa;

    private JenisBarang $jenis;

    private Kategori $kategori;

    private Satuan $satuan;

    private Laboratorium $laboratorium;

    private int $kodeSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '90000007',
            'nama_lengkap' => 'Test Admin Pengembalian',
            'email' => 'adminpengembalian@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->mahasiswa = Mahasiswa::create([
            'identifier' => '80000011',
            'nama_lengkap' => 'User Pengembalian',
            'prodi' => 'TI',
            'email' => '80000011@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->jenis = JenisBarang::create(['nama_jenis' => 'Alat']);
        $this->kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $this->satuan = Satuan::create(['nama_satuan' => 'pcs']);
        $this->laboratorium = Laboratorium::create(['nama_lab' => 'Test Lab']);

        $this->actingAs($this->admin, 'admin');
    }

    private function buatBarang(string $nama, int $stok): Barang
    {
        $this->kodeSeq++;

        return Barang::create([
            'kode_barang' => sprintf('BRG-P%04d', $this->kodeSeq),
            'nama_barang' => $nama,
            'stok' => $stok,
            'jenis_id' => $this->jenis->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $this->laboratorium->id,
        ]);
    }

    private function buatPeminjaman(string $status = 'dipinjam'): Peminjaman
    {
        return Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $this->mahasiswa->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => '2026-03-01',
            'tanggal_rencana_kembali' => '2026-03-02',
            'status' => $status,
        ]);
    }

    private function buatDetail(Peminjaman $peminjaman, Barang $barang, int $jumlah): PeminjamanDetail
    {
        return PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $barang->id,
            'jumlah' => $jumlah,
            'status' => 'menunggu_pengembalian',
            'tanggal_serah' => '2026-03-05',
        ]);
    }

    private function kembalikan(Peminjaman $peminjaman, PeminjamanDetail $detail, int $baik, int $rusak)
    {
        return $this->post("/admin/pengembalian/{$peminjaman->id}/kembalikan", [
            'items' => [[
                'detail_id' => $detail->id,
                'jumlah_baik' => $baik,
                'jumlah_rusak' => $rusak,
            ]],
        ]);
    }

    public function test_pengembalian_sebagian_rusak_sisanya_baik(): void
    {
        $barang = $this->buatBarang('Oscilloscope', 5);
        $peminjaman = $this->buatPeminjaman();
        $detail = $this->buatDetail($peminjaman, $barang, 3);

        $this->kembalikan($peminjaman, $detail, 2, 1)
            ->assertSessionHas('success');

        $detail->refresh();

        $this->assertSame(2, $detail->jumlah_kembali_baik);
        $this->assertSame(1, $detail->jumlah_kembali_rusak);
        $this->assertSame('rusak', $detail->kondisi_kembali);
        $this->assertSame('selesai', $detail->status);
        // Unit baik masuk stok bekas, bukan stok baru.
        $this->assertSame(5, $barang->refresh()->stok);
        $this->assertDatabaseHas('stok_bekas', [
            'barang_id' => $barang->id,
            'laboratorium_id' => $barang->laboratorium_id,
            'jumlah' => 2,
        ]);
        $this->assertSame('selesai', $peminjaman->refresh()->status);
    }

    public function test_pengembalian_semua_baik_menambah_stok_penuh(): void
    {
        $barang = $this->buatBarang('Oscilloscope', 5);
        $peminjaman = $this->buatPeminjaman();
        $detail = $this->buatDetail($peminjaman, $barang, 2);

        $this->kembalikan($peminjaman, $detail, 2, 0)
            ->assertSessionHas('success');

        $detail->refresh();

        $this->assertSame(2, $detail->jumlah_kembali_baik);
        $this->assertSame(0, $detail->jumlah_kembali_rusak);
        $this->assertSame('baik', $detail->kondisi_kembali);
        $this->assertSame(5, $barang->refresh()->stok);
        $this->assertDatabaseHas('stok_bekas', [
            'barang_id' => $barang->id,
            'laboratorium_id' => $barang->laboratorium_id,
            'jumlah' => 2,
        ]);
    }

    public function test_pengembalian_semua_rusak_tidak_menambah_stok(): void
    {
        $barang = $this->buatBarang('Oscilloscope', 5);
        $peminjaman = $this->buatPeminjaman();
        $detail = $this->buatDetail($peminjaman, $barang, 2);

        $this->kembalikan($peminjaman, $detail, 0, 2)
            ->assertSessionHas('success', 'Pengembalian dikonfirmasi. Tidak ada unit baik yang masuk stok bekas.');

        $detail->refresh();

        $this->assertSame(0, $detail->jumlah_kembali_baik);
        $this->assertSame(2, $detail->jumlah_kembali_rusak);
        $this->assertSame('rusak', $detail->kondisi_kembali);
        $this->assertSame(5, $barang->refresh()->stok);
        $this->assertDatabaseCount('stok_bekas', 0);
    }

    public function test_pengembalian_volume_satu_rusak_tidak_menambah_stok(): void
    {
        $barang = $this->buatBarang('Oscilloscope', 5);
        $peminjaman = $this->buatPeminjaman();
        $detail = $this->buatDetail($peminjaman, $barang, 1);

        $this->kembalikan($peminjaman, $detail, 0, 1)
            ->assertSessionHas('success');

        $detail->refresh();

        $this->assertSame(0, $detail->jumlah_kembali_baik);
        $this->assertSame(1, $detail->jumlah_kembali_rusak);
        $this->assertSame('rusak', $detail->kondisi_kembali);
        $this->assertSame(5, $barang->refresh()->stok);
    }

    public function test_kondisi_hilang_lama_diabaikan_dan_diturunkan_dari_jumlah_rusak(): void
    {
        $barang = $this->buatBarang('Oscilloscope', 5);
        $peminjaman = $this->buatPeminjaman();
        $detail = $this->buatDetail($peminjaman, $barang, 2);

        $this->post("/admin/pengembalian/{$peminjaman->id}/kembalikan", [
            'items' => [[
                'detail_id' => $detail->id,
                'jumlah_baik' => 1,
                'jumlah_rusak' => 1,
                'kondisi' => 'hilang',
            ]],
        ])->assertSessionHas('success');

        $detail->refresh();

        $this->assertSame('rusak', $detail->kondisi_kembali);
        $this->assertSame(1, $detail->jumlah_kembali_baik);
        $this->assertSame(1, $detail->jumlah_kembali_rusak);
        // Hanya unit baik yang masuk stok bekas.
        $this->assertSame(5, $barang->refresh()->stok);
        $this->assertDatabaseHas('stok_bekas', [
            'barang_id' => $barang->id,
            'laboratorium_id' => $barang->laboratorium_id,
            'jumlah' => 1,
        ]);
    }

    public function test_jumlah_baik_dan_rusak_harus_sama_dengan_jumlah_pinjam(): void
    {
        $barang = $this->buatBarang('Oscilloscope', 5);
        $peminjaman = $this->buatPeminjaman();
        $detail = $this->buatDetail($peminjaman, $barang, 2);

        $this->kembalikan($peminjaman, $detail, 1, 0)
            ->assertSessionHasErrors('items');

        $detail->refresh();

        $this->assertSame('menunggu_pengembalian', $detail->status);
        $this->assertSame(0, $detail->jumlah_kembali_baik);
        $this->assertSame(0, $detail->jumlah_kembali_rusak);
        $this->assertSame(5, $barang->refresh()->stok);
        $this->assertSame('dipinjam', $peminjaman->refresh()->status);
    }
}
