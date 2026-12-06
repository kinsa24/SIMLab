<?php

namespace Tests\Feature;

use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\PeminjamanDetail;
use App\Models\Admin\Satuan;
use App\Models\Admin\StokOpname;
use App\Models\Admin\StokOpnameItem;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarangSoftDeleteTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private JenisBarang $jenis;

    private Kategori $kategori;

    private Satuan $satuan;

    private Laboratorium $laboratorium;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '88888888',
            'nama_lengkap' => 'Admin Arsip',
            'email' => 'admin-arsip@example.com',
            'password' => 'password',
        ]);

        $this->jenis = JenisBarang::create([
            'nama_jenis' => 'Alat Uji',
            'wajib_dikembalikan' => true,
        ]);

        $this->kategori = Kategori::create([
            'nama_kategori' => 'Kamera',
            'kode_prefix' => 'KAM',
        ]);

        $this->satuan = Satuan::create(['nama_satuan' => 'Unit']);
        $this->laboratorium = Laboratorium::create(['nama_lab' => 'Lab Uji']);
    }

    private function barang(array $atribut = []): Barang
    {
        return Barang::create(array_merge([
            'kode_barang' => 'KAM'.str_pad((string) (Barang::withTrashed()->count() + 1), 4, '0', STR_PAD_LEFT),
            'nama_barang' => 'Kamera Uji',
            'stok' => 0,
            'jenis_id' => $this->jenis->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $this->laboratorium->id,
        ], $atribut));
    }

    private function peminjaman(Barang $barang, string $status): PeminjamanDetail
    {
        $mahasiswa = Mahasiswa::create([
            'identifier' => '90000003',
            'nama_lengkap' => 'Peminjam Uji',
            'prodi' => 'TI',
            'email' => 'peminjam-uji@example.com',
            'password' => 'password',
        ]);

        $peminjaman = Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $mahasiswa->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_rencana_kembali' => now()->addDay()->toDateString(),
            'status' => $status,
        ]);

        return PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $barang->id,
            'jumlah' => 1,
            'status' => $status,
        ]);
    }

    private function hapus(Barang $barang)
    {
        return $this->actingAs($this->admin, 'admin')
            ->from('/admin/data-alat-bahan')
            ->delete('/admin/data-alat-bahan/'.$barang->id);
    }

    public function test_barang_dengan_peminjaman_berjalan_tidak_bisa_dihapus(): void
    {
        $barang = $this->barang();
        $this->peminjaman($barang, 'dipinjam');

        $this->hapus($barang)->assertSessionHas('error');

        $this->assertNotSoftDeleted('barangs', ['id' => $barang->id]);
    }

    public function test_barang_yang_masih_punya_stok_tidak_bisa_dihapus(): void
    {
        $barang = $this->barang(['stok' => 3]);

        $this->hapus($barang)->assertSessionHas('error');

        $this->assertNotSoftDeleted('barangs', ['id' => $barang->id]);
    }

    public function test_barang_pada_opname_belum_selesai_tidak_bisa_dihapus(): void
    {
        $barang = $this->barang();

        $opname = StokOpname::create([
            'tanggal_opname' => now(),
            'status' => 'berjalan',
            'laboratorium_id' => $this->laboratorium->id,
        ]);

        StokOpnameItem::create([
            'stok_opname_id' => $opname->id,
            'barang_id' => $barang->id,
            'stok_sistem' => 0,
            'stok_fisik' => 0,
        ]);

        $this->hapus($barang)->assertSessionHas('error');

        $this->assertNotSoftDeleted('barangs', ['id' => $barang->id]);
    }

    public function test_barang_dengan_riwayat_selesai_diarsipkan_dan_riwayat_tetap_ada(): void
    {
        $barang = $this->barang();
        $detail = $this->peminjaman($barang, 'selesai');

        $this->hapus($barang)->assertSessionHas('success');

        $this->assertSoftDeleted('barangs', ['id' => $barang->id]);

        // Barang hilang dari daftar aktif, tetapi relasi riwayat tetap terbaca.
        $this->assertNull(Barang::find($barang->id));
        $this->assertSame(
            'Kamera Uji',
            PeminjamanDetail::query()->with('barang')->find($detail->id)?->barang?->nama_barang,
        );
    }

    public function test_nama_barang_bisa_dipakai_lagi_setelah_diarsipkan(): void
    {
        $lama = $this->barang();
        $this->hapus($lama);

        $baru = $this->barang(['kode_barang' => 'KAM0099']);

        $this->assertNotSame($lama->id, $baru->id);
        $this->assertSame('Kamera Uji', $baru->nama_barang);
    }

    public function test_kode_barang_tidak_dipakai_ulang_setelah_diarsipkan(): void
    {
        $payload = [
            'nama_barang' => 'Kamera Pertama',
            'jenis_id' => $this->jenis->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $this->laboratorium->id,
        ];

        $this->actingAs($this->admin, 'admin')
            ->post('/admin/data-alat-bahan', $payload)
            ->assertSessionHas('success');

        $pertama = Barang::where('nama_barang', 'Kamera Pertama')->firstOrFail();
        $this->assertSame('KAM0001', $pertama->kode_barang);

        $this->hapus($pertama);

        $this->actingAs($this->admin, 'admin')
            ->post('/admin/data-alat-bahan', array_merge($payload, ['nama_barang' => 'Kamera Kedua']))
            ->assertSessionHas('success');

        $kedua = Barang::where('nama_barang', 'Kamera Kedua')->firstOrFail();
        $this->assertSame('KAM0002', $kedua->kode_barang);
    }
}
