<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Satuan;
use App\Models\Admin\StokBekas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StatusStokTest extends TestCase
{
    use RefreshDatabase;

    private JenisBarang $jenis;

    private Kategori $kategori;

    private Satuan $satuan;

    private Laboratorium $laboratorium;

    private int $kodeSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->jenis = JenisBarang::create(['nama_jenis' => 'Alat']);
        $this->kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $this->satuan = Satuan::create(['nama_satuan' => 'pcs']);
        $this->laboratorium = Laboratorium::create(['nama_lab' => 'Embedded System']);
    }

    private function makeBarang(string $nama, int $stok): Barang
    {
        $this->kodeSeq++;

        return Barang::create([
            'kode_barang' => sprintf('BRG-%04d', $this->kodeSeq),
            'nama_barang' => $nama,
            'stok' => $stok,
            'jenis_id' => $this->jenis->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $this->laboratorium->id,
        ]);
    }

    private function tambahBekas(Barang $barang, int $jumlah): void
    {
        StokBekas::create([
            'barang_id' => $barang->id,
            'laboratorium_id' => $this->laboratorium->id,
            'jumlah' => $jumlah,
        ]);
    }

    private function actingAsAdmin(): Admin
    {
        $admin = Admin::create([
            'nip' => '11111111',
            'nama_lengkap' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'admin');

        return $admin;
    }

    public function test_prop_stok_menipis_terisi_dengan_benar(): void
    {
        // 2 habis, 3 menipis (termasuk stok = ambang), 5 aman (termasuk ambang + 1).
        foreach ([0, 0, 1, 3, 5, 6, 10, 20, 50, 100] as $i => $stok) {
            $this->makeBarang("Barang {$i}", $stok);
        }

        $this->actingAsAdmin();

        $this->get('/admin/data-alat-bahan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Barang/index')
                ->where('stokMenipis.total_barang', 10)
                ->where('stokMenipis.habis', 2)
                ->where('stokMenipis.menipis', 3)
                ->where('stokMenipis.jumlah', 5)
                ->where('stokMenipis.persen', 50)
                ->has('stokMenipis.items', 5));
    }

    public function test_persen_nol_saat_tabel_kosong(): void
    {
        $this->actingAsAdmin();

        $this->get('/admin/data-alat-bahan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Barang/index')
                ->where('stokMenipis.total_barang', 0)
                ->where('stokMenipis.jumlah', 0)
                ->where('stokMenipis.persen', 0)
                ->count('stokMenipis.items', 0));
    }

    public function test_items_limit_5_terurut_habis_dulu(): void
    {
        // 7 barang bermasalah berantakan: habis (stok 0) lebih dulu, lalu stok
        // naik, lalu nama naik — hanya 5 teratas yang dikirim.
        foreach ([
            ['Zulu', 0],
            ['Alpha', 0],
            ['Bravo', 1],
            ['Charlie', 2],
            ['Delta', 3],
            ['Echo', 5],
            ['Foxtrot', 5],
        ] as [$nama, $stok]) {
            $this->makeBarang($nama, $stok);
        }

        $this->actingAsAdmin();

        $this->get('/admin/data-alat-bahan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Barang/index')
                ->count('stokMenipis.items', 5)
                ->where('stokMenipis.items.0.nama_barang', 'Alpha')
                ->where('stokMenipis.items.1.nama_barang', 'Zulu')
                ->where('stokMenipis.items.2.nama_barang', 'Bravo')
                ->where('stokMenipis.items.3.nama_barang', 'Charlie')
                ->where('stokMenipis.items.4.nama_barang', 'Delta')
                ->where('stokMenipis.items.0.satuan', 'pcs')
                ->where('stokMenipis.items.0.laboratorium', 'Embedded System'));
    }

    public function test_ambang_konsisten_dengan_barang_model(): void
    {
        $this->assertSame(5, Barang::MENIPIS_MAX);

        $this->makeBarang('Habis', 0);
        $this->makeBarang('Pas ambang', Barang::MENIPIS_MAX);
        $this->makeBarang('Aman', Barang::MENIPIS_MAX + 1);

        $this->actingAsAdmin();

        $this->get('/admin/data-alat-bahan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Barang/index')
                ->where('stokMenipis.total_barang', 3)
                ->where('stokMenipis.habis', 1)
                ->where('stokMenipis.menipis', 1));
    }

    public function test_status_stok_menghitung_total_baru_dan_bekas(): void
    {
        // Habis: baru 0 tanpa bekas.
        $this->makeBarang('Habis', 0);

        // Menipis karena total (baru + bekas) masih <= ambang.
        $this->tambahBekas($this->makeBarang('Menipis Bekas', 0), 2);
        $this->tambahBekas($this->makeBarang('Menipis Campuran', 2), 1);

        // Aman karena bekas menutup kekurangan stok baru (0 + 6 = 6).
        $this->tambahBekas($this->makeBarang('Aman Karena Bekas', 0), 6);

        $this->actingAsAdmin();

        $this->get('/admin/data-alat-bahan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Barang/index')
                ->where('stokMenipis.total_barang', 4)
                ->where('stokMenipis.habis', 1)
                ->where('stokMenipis.menipis', 2)
                ->where('stokMenipis.jumlah', 3)
                ->where('stokMenipis.persen', 75)
                ->count('stokMenipis.items', 3)
                ->where('stokMenipis.items.0.nama_barang', 'Habis')
                ->where('stokMenipis.items.0.stok', 0));
    }
}
