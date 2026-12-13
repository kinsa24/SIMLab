<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\BarangMasuk;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Pengadaan;
use App\Models\Admin\Satuan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PengadaanDraftSelesaiTest extends TestCase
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
            'nip' => '90000011',
            'nama_lengkap' => 'Test Admin Draft',
            'email' => 'admindraft@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->actingAs($this->admin, 'admin');

        $this->lab = Laboratorium::create(['nama_lab' => 'Embedded System']);
        $this->jenis = JenisBarang::create(['nama_jenis' => 'Alat', 'wajib_dikembalikan' => true]);
        $this->kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $this->satuan = Satuan::create(['nama_satuan' => 'pcs']);
    }

    private function buatBarang(string $nama, int $stok = 5): Barang
    {
        $this->kodeSeq++;

        return Barang::create([
            'kode_barang' => sprintf('BRG-%04d', $this->kodeSeq),
            'nama_barang' => $nama,
            'stok' => $stok,
            'jenis_id' => $this->jenis->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $this->lab->id,
        ]);
    }

    private function buatPengadaanDraft(string $tanggal = '2026-01-15'): Pengadaan
    {
        return Pengadaan::create([
            'tanggal' => $tanggal,
            'periode' => 'Januari 2026',
            'admin_id' => $this->admin->id,
        ]);
    }

    public function test_store_menjadi_draft_dan_stok_tidak_berubah(): void
    {
        $barang = $this->buatBarang('Sensor', 5);

        $this->post(route('pengadaan.store'), [
            'tanggal' => '2026-02-10',
            'periode' => 'Februari 2026',
            'sumber' => 'PNBP',
            'status' => 'draft',
            'items' => [
                ['barang_id' => $barang->id, 'jumlah' => 3],
            ],
        ])->assertRedirect(route('pengadaan.index'));

        $pengadaan = Pengadaan::whereDate('tanggal', '2026-02-10')->first();

        $this->assertNotNull($pengadaan);
        $this->assertSame('draft', $pengadaan->status);
        $this->assertSame('PNBP', $pengadaan->sumber);
        $this->assertDatabaseHas('barang_masuks', [
            'pengadaan_id' => $pengadaan->id,
            'barang_id' => $barang->id,
            'jumlah' => 3,
        ]);

        // Stok baru diterapkan saat finalisasi
        $this->assertSame(5, $barang->fresh()->stok);
    }

    public function test_store_pilihan_selesai_langsung_menerapkan_stok(): void
    {
        $a = $this->buatBarang('A', 5);
        $b = $this->buatBarang('B', 10);

        $this->post(route('pengadaan.store'), [
            'tanggal' => '2026-02-11',
            'periode' => 'Februari 2026',
            'sumber' => 'PNBP',
            'status' => 'selesai',
            'items' => [
                ['barang_id' => $a->id, 'jumlah' => 3],
                ['barang_id' => $b->id, 'jumlah' => 4],
            ],
        ])->assertRedirect(route('pengadaan.index'));

        $pengadaan = Pengadaan::whereDate('tanggal', '2026-02-11')->first();

        $this->assertNotNull($pengadaan);
        $this->assertSame('selesai', $pengadaan->status);
        $this->assertSame(8, $a->fresh()->stok);
        $this->assertSame(14, $b->fresh()->stok);

        // Terkunci: item ops ditolak
        $url = "/admin/pengadaan/{$pengadaan->tanggal->toDateString()}/{$pengadaan->id}";
        $this->post("{$url}/items", ['barang_id' => $a->id, 'jumlah' => 1])
            ->assertSessionHas('error');
        $this->assertSame(8, $a->fresh()->stok);
    }

    public function test_store_wajib_memilih_status(): void
    {
        $barang = $this->buatBarang('Sensor', 5);

        $this->post(route('pengadaan.store'), [
            'tanggal' => '2026-02-12',
            'periode' => 'Februari 2026',
            'sumber' => 'PNBP',
            'items' => [
                ['barang_id' => $barang->id, 'jumlah' => 3],
            ],
        ])->assertSessionHasErrors('status');

        $this->assertDatabaseCount('pengadaans', 0);
        $this->assertSame(5, $barang->fresh()->stok);
    }

    public function test_item_tambah_edit_hapus_tidak_mengubah_stok(): void
    {
        $barang = $this->buatBarang('Kabel', 5);
        $pengadaan = $this->buatPengadaanDraft();
        $item = BarangMasuk::create([
            'pengadaan_id' => $pengadaan->id,
            'barang_id' => $barang->id,
            'jumlah' => 2,
        ]);

        $url = "/admin/pengadaan/{$pengadaan->tanggal->toDateString()}/{$pengadaan->id}";

        // Tambah item
        $barang2 = $this->buatBarang('Resistor', 8);
        $this->post("{$url}/items", ['barang_id' => $barang2->id, 'jumlah' => 4])
            ->assertRedirect("{$url}");
        $this->assertSame(5, $barang->fresh()->stok);
        $this->assertSame(8, $barang2->fresh()->stok);

        // Edit jumlah
        $this->put("{$url}/items/{$item->id}", ['jumlah' => 9])
            ->assertRedirect("{$url}");
        $this->assertSame(9, $item->fresh()->jumlah);
        $this->assertSame(5, $barang->fresh()->stok);

        // Hapus item
        $this->delete("{$url}/items/{$item->id}")
            ->assertRedirect("{$url}");
        $this->assertDatabaseMissing('barang_masuks', ['id' => $item->id]);
        $this->assertSame(5, $barang->fresh()->stok);
    }

    public function test_simpan_selesai_mengganti_item_lalu_menerapkan_stok(): void
    {
        $a = $this->buatBarang('A', 5);
        $b = $this->buatBarang('B', 10);
        $pengadaan = $this->buatPengadaanDraft();
        $lama = BarangMasuk::create(['pengadaan_id' => $pengadaan->id, 'barang_id' => $a->id, 'jumlah' => 2]);

        $url = "/admin/pengadaan/{$pengadaan->tanggal->toDateString()}/{$pengadaan->id}/simpan-selesai";

        // Ganti item: A tetap (jumlah baru), B baru — item lama dihapus-rewrite
        $this->put($url, [
            'periode' => 'Januari 2026',
            'sumber' => 'PNBP',
            'items' => [
                ['barang_id' => $a->id, 'jumlah' => 7],
                ['barang_id' => $b->id, 'jumlah' => 4],
            ],
        ])->assertRedirect(route('pengadaan.index'));

        $this->assertSame('selesai', $pengadaan->fresh()->status);
        $this->assertSame(12, $a->fresh()->stok);
        $this->assertSame(14, $b->fresh()->stok);
        $this->assertDatabaseMissing('barang_masuks', ['id' => $lama->id]);
        $this->assertSame(2, $pengadaan->barangMasuks()->count());
        $this->assertSame(7, $pengadaan->barangMasuks()->where('barang_id', $a->id)->sum('jumlah'));
    }

    public function test_simpan_draft_mengganti_item_tanpa_finalisasi(): void
    {
        $a = $this->buatBarang('A', 5);
        $b = $this->buatBarang('B', 10);
        $pengadaan = $this->buatPengadaanDraft();
        BarangMasuk::create(['pengadaan_id' => $pengadaan->id, 'barang_id' => $a->id, 'jumlah' => 2]);

        $url = "/admin/pengadaan/{$pengadaan->tanggal->toDateString()}/{$pengadaan->id}";

        // Simpan Draft: ganti item, tetap draft, stok tidak berubah — redirect ke halaman utama
        $this->from($url)->put("{$url}/simpan-draft", [
            'periode' => 'Januari 2026',
            'sumber' => 'PNBP',
            'items' => [
                ['barang_id' => $a->id, 'jumlah' => 6],
                ['barang_id' => $b->id, 'jumlah' => 1],
            ],
        ])->assertRedirect(route('pengadaan.index'));

        $this->assertSame('draft', $pengadaan->fresh()->status);
        $this->assertSame(5, $a->fresh()->stok);
        $this->assertSame(10, $b->fresh()->stok);
        $this->assertSame(2, $pengadaan->barangMasuks()->count());
        $this->assertSame(6, $pengadaan->barangMasuks()->where('barang_id', $a->id)->sum('jumlah'));

        // Setelah draft disimpan, finalisasi memakai item tersimpan
        $this->post("{$url}/selesai");
        $this->assertSame('selesai', $pengadaan->fresh()->status);
        $this->assertSame(11, $a->fresh()->stok);
        $this->assertSame(11, $b->fresh()->stok);
    }

    public function test_simpan_draft_wajib_item_dan_ditolak_setelah_selesai(): void
    {
        $a = $this->buatBarang('A', 5);
        $pengadaan = $this->buatPengadaanDraft();
        BarangMasuk::create(['pengadaan_id' => $pengadaan->id, 'barang_id' => $a->id, 'jumlah' => 2]);

        $url = "/admin/pengadaan/{$pengadaan->tanggal->toDateString()}/{$pengadaan->id}";

        // Items kosong → validasi gagal
        $this->put("{$url}/simpan-draft", ['items' => []])->assertSessionHasErrors('items');
        $this->assertSame(2, $pengadaan->barangMasuks()->sum('jumlah'));

        // Setelah selesai → ditolak
        $this->post("{$url}/selesai");
        $this->put("{$url}/simpan-draft", [
            'periode' => 'Januari 2026',
            'sumber' => 'PNBP',
            'items' => [['barang_id' => $a->id, 'jumlah' => 9]],
        ])->assertSessionHas('error');
        $this->assertSame(2, $pengadaan->barangMasuks()->sum('jumlah'));
        $this->assertSame(7, $a->fresh()->stok);
    }

    public function test_simpan_selesai_wajib_item_dan_ditolak_setelah_selesai(): void
    {
        $a = $this->buatBarang('A', 5);
        $pengadaan = $this->buatPengadaanDraft();
        BarangMasuk::create(['pengadaan_id' => $pengadaan->id, 'barang_id' => $a->id, 'jumlah' => 2]);

        $url = "/admin/pengadaan/{$pengadaan->tanggal->toDateString()}/{$pengadaan->id}/simpan-selesai";

        // Items kosong → validasi gagal, status tetap draft
        $this->put($url, ['periode' => 'Januari 2026', 'sumber' => 'PNBP', 'items' => []])->assertSessionHasErrors('items');
        $this->assertSame('draft', $pengadaan->fresh()->status);
        $this->assertSame(5, $a->fresh()->stok);

        // Setelah selesai → ditolak
        $this->post("/admin/pengadaan/{$pengadaan->tanggal->toDateString()}/{$pengadaan->id}/selesai");
        $this->put($url, [
            'periode' => 'Januari 2026',
            'sumber' => 'PNBP',
            'items' => [['barang_id' => $a->id, 'jumlah' => 9]],
        ])->assertSessionHas('error');
        $this->assertSame(2, $pengadaan->barangMasuks()->sum('jumlah'));
        $this->assertSame(7, $a->fresh()->stok);
    }

    public function test_selesai_menerapkan_stok_dan_mengunci(): void
    {
        $a = $this->buatBarang('A', 5);
        $b = $this->buatBarang('B', 10);
        $pengadaan = $this->buatPengadaanDraft();

        BarangMasuk::create(['pengadaan_id' => $pengadaan->id, 'barang_id' => $a->id, 'jumlah' => 2]);
        BarangMasuk::create(['pengadaan_id' => $pengadaan->id, 'barang_id' => $b->id, 'jumlah' => 3]);

        $url = "/admin/pengadaan/{$pengadaan->tanggal->toDateString()}/{$pengadaan->id}";

        $this->post("{$url}/selesai")->assertRedirect();

        $this->assertSame('selesai', $pengadaan->fresh()->status);
        $this->assertSame(7, $a->fresh()->stok);
        $this->assertSame(13, $b->fresh()->stok);

        // Finalisasi ulang ditolak — stok tidak dobel
        $this->post("{$url}/selesai")->assertSessionHas('error');

        $this->assertSame('selesai', $pengadaan->fresh()->status);
        $this->assertSame(7, $a->fresh()->stok);
        $this->assertSame(13, $b->fresh()->stok);
    }

    public function test_item_ops_ditolak_setelah_selesai(): void
    {
        $a = $this->buatBarang('A', 5);
        $pengadaan = $this->buatPengadaanDraft();
        BarangMasuk::create(['pengadaan_id' => $pengadaan->id, 'barang_id' => $a->id, 'jumlah' => 2]);

        $url = "/admin/pengadaan/{$pengadaan->tanggal->toDateString()}/{$pengadaan->id}";
        $this->post("{$url}/selesai");

        $item = $pengadaan->barangMasuks()->firstOrFail();
        $b = $this->buatBarang('B', 4);

        $this->post("{$url}/items", ['barang_id' => $b->id, 'jumlah' => 5])
            ->assertSessionHas('error');
        $this->put("{$url}/items/{$item->id}", ['jumlah' => 99])
            ->assertSessionHas('error');
        $this->delete("{$url}/items/{$item->id}")
            ->assertSessionHas('error');

        $this->assertSame(1, $pengadaan->barangMasuks()->count());
        $this->assertSame(2, $item->fresh()->jumlah);
        $this->assertSame(7, $a->fresh()->stok);
        $this->assertSame(4, $b->fresh()->stok);
    }

    public function test_destroy_draft_menghapus_tanpa_mengubah_stok(): void
    {
        $a = $this->buatBarang('A', 5);
        $pengadaan = $this->buatPengadaanDraft();
        BarangMasuk::create(['pengadaan_id' => $pengadaan->id, 'barang_id' => $a->id, 'jumlah' => 2]);

        $this->delete("/admin/pengadaan/{$pengadaan->tanggal->toDateString()}/{$pengadaan->id}")
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('pengadaans', ['id' => $pengadaan->id]);
        $this->assertDatabaseMissing('barang_masuks', ['pengadaan_id' => $pengadaan->id]);

        // Draft belum pernah mengubah stok — hapus tidak mengurangi stok
        $this->assertSame(5, $a->fresh()->stok);
    }

    public function test_simpan_draft_dapat_mengubah_periode(): void
    {
        $a = $this->buatBarang('A', 5);
        $pengadaan = $this->buatPengadaanDraft();
        BarangMasuk::create(['pengadaan_id' => $pengadaan->id, 'barang_id' => $a->id, 'jumlah' => 2]);

        $url = "/admin/pengadaan/{$pengadaan->tanggal->toDateString()}/{$pengadaan->id}";

        $this->put("{$url}/simpan-draft", [
            'periode' => 'Februari 2026',
            'sumber' => 'PNBP',
            'items' => [
                ['barang_id' => $a->id, 'jumlah' => 2],
            ],
        ])->assertRedirect(route('pengadaan.index'));

        $this->assertSame('Februari 2026', $pengadaan->fresh()->periode);
    }

    public function test_simpan_selesai_dapat_mengubah_periode(): void
    {
        $a = $this->buatBarang('A', 5);
        $pengadaan = $this->buatPengadaanDraft();
        BarangMasuk::create(['pengadaan_id' => $pengadaan->id, 'barang_id' => $a->id, 'jumlah' => 2]);

        $url = "/admin/pengadaan/{$pengadaan->tanggal->toDateString()}/{$pengadaan->id}/simpan-selesai";

        $this->put($url, [
            'periode' => 'Maret 2026',
            'sumber' => 'PNBP',
            'items' => [
                ['barang_id' => $a->id, 'jumlah' => 2],
            ],
        ])->assertRedirect(route('pengadaan.index'));

        $pengadaan->refresh();

        $this->assertSame('Maret 2026', $pengadaan->periode);
        $this->assertSame('selesai', $pengadaan->status);
    }

    public function test_destroy_selesai_ditolak(): void
    {
        $a = $this->buatBarang('A', 5);
        $pengadaan = $this->buatPengadaanDraft();
        BarangMasuk::create(['pengadaan_id' => $pengadaan->id, 'barang_id' => $a->id, 'jumlah' => 2]);

        $url = "/admin/pengadaan/{$pengadaan->tanggal->toDateString()}/{$pengadaan->id}";
        $this->post("{$url}/selesai");

        $this->delete($url)->assertSessionHas('error');

        $this->assertDatabaseHas('pengadaans', ['id' => $pengadaan->id]);
        $this->assertSame('selesai', $pengadaan->fresh()->status);
        $this->assertSame(7, $a->fresh()->stok);
    }
}
