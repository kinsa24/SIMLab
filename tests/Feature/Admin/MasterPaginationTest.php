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

class MasterPaginationTest extends TestCase
{
    use RefreshDatabase;

    private int $kodeSeq = 0;

    private JenisBarang $jenisA;

    private JenisBarang $jenisB;

    private Kategori $kategoriA;

    private Kategori $kategoriB;

    private Satuan $satuan;

    private Laboratorium $lab;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(Admin::create([
            'nip' => '90000001',
            'nama_lengkap' => 'Test Admin Master',
            'email' => 'adminmaster@example.com',
            'password' => Hash::make('password'),
        ]), 'admin');

        $this->jenisA = JenisBarang::create(['nama_jenis' => 'Alat', 'wajib_dikembalikan' => true]);
        $this->jenisB = JenisBarang::create(['nama_jenis' => 'Bahan', 'wajib_dikembalikan' => false]);
        $this->kategoriA = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $this->kategoriB = Kategori::create(['nama_kategori' => 'Elektronik', 'kode_prefix' => 'EL']);
        $this->satuan = Satuan::create(['nama_satuan' => 'pcs']);
        $this->lab = Laboratorium::create(['nama_lab' => 'Embedded System']);
    }

    private function buatBarang(
        string $nama,
        int $stok = 10,
        ?JenisBarang $jenis = null,
        ?Kategori $kategori = null,
    ): Barang {
        $this->kodeSeq++;

        return Barang::create([
            'kode_barang' => sprintf('BRG-%04d', $this->kodeSeq),
            'nama_barang' => $nama,
            'stok' => $stok,
            'jenis_id' => ($jenis ?? $this->jenisA)->id,
            'kategori_id' => ($kategori ?? $this->kategoriA)->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $this->lab->id,
        ]);
    }

    public function test_kategori_dipaginasi_10_per_halaman(): void
    {
        // 10 tambahan + 2 kategori default setUp = 12
        foreach (range(1, 10) as $i) {
            Kategori::create([
                'nama_kategori' => "Komputer {$i}",
                'kode_prefix' => sprintf('K%03d', $i),
            ]);
        }

        $this->get('/admin/kategori')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Kategori/index')
                ->has('kategoris', 10)
                ->where('kategoriMeta.current_page', 1)
                ->where('kategoriMeta.last_page', 2)
                ->where('kategoriMeta.total', 12)
                ->where('kategoriMeta.per_page', 10));

        $this->get('/admin/kategori?page=2')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Kategori/index')
                ->has('kategoris', 2)
                ->where('kategoriMeta.current_page', 2));
    }

    public function test_kategori_q_mencocok_nama_dan_kode_prefix(): void
    {
        foreach (range(1, 5) as $i) {
            Kategori::create(['nama_kategori' => "Komputer {$i}", 'kode_prefix' => sprintf('K%03d', $i)]);
        }
        Kategori::create(['nama_kategori' => 'Papan Tekan', 'kode_prefix' => 'P001']);

        $this->get('/admin/kategori?q=komput')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Kategori/index')
                ->has('kategoris', 5)
                ->where('kategoriMeta.total', 5));

        $this->get('/admin/kategori?q=P001')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Kategori/index')
                ->has('kategoris', 1)
                ->where('kategoris.0.nama_kategori', 'Papan Tekan'));
    }

    public function test_kategori_page_999_kosong_tanpa_error(): void
    {
        Kategori::create(['nama_kategori' => 'Satu Saja', 'kode_prefix' => 'SA']);

        $this->get('/admin/kategori?page=999')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Kategori/index')
                ->has('kategoris', 0)
                ->where('kategoriMeta.last_page', 1));
    }

    public function test_jenis_dipaginasi_dan_q(): void
    {
        // 10 tambahan + 2 jenis default setUp = 12
        foreach (range(1, 10) as $i) {
            JenisBarang::create(['nama_jenis' => "Jenis {$i}"]);
        }

        $this->get('/admin/jenis')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Jenis/index')
                ->has('jenisBarangs', 10)
                ->where('jenisBarangMeta.total', 12)
                ->where('jenisBarangMeta.last_page', 2));

        $this->get('/admin/jenis?q=Jenis 10')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Jenis/index')
                ->has('jenisBarangs', 1)
                ->where('jenisBarangMeta.total', 1));
    }

    public function test_satuan_dipaginasi_dan_q(): void
    {
        // 10 tambahan + 1 satuan default setUp = 11
        foreach (range(1, 10) as $i) {
            Satuan::create(['nama_satuan' => "Satuan {$i}"]);
        }

        $this->get('/admin/satuan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Satuan/index')
                ->has('satuans', 10)
                ->where('satuanMeta.total', 11)
                ->where('satuanMeta.last_page', 2));

        $this->get('/admin/satuan?q=Satuan 10')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Satuan/index')
                ->where('satuanMeta.total', 1));
    }

    public function test_laboratorium_dipaginasi_dan_q(): void
    {
        // 10 tambahan + 1 lab default setUp = 11
        foreach (range(1, 10) as $i) {
            Laboratorium::create(['nama_lab' => "Lab {$i}"]);
        }

        $this->get('/admin/laboratorium')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Laboratorium/index')
                ->has('laboratoriums', 10)
                ->where('laboratoriumMeta.total', 11)
                ->where('laboratoriumMeta.last_page', 2));

        $this->get('/admin/laboratorium?q=Lab 10')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Laboratorium/index')
                ->where('laboratoriumMeta.total', 1));
    }

    public function test_barang_dipaginasi_16_per_halaman(): void
    {
        foreach (range(1, 20) as $i) {
            $this->buatBarang("Barang {$i}");
        }

        $this->get('/admin/data-alat-bahan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Barang/index')
                ->has('barangs', 16)
                ->where('barangMeta.current_page', 1)
                ->where('barangMeta.last_page', 2)
                ->where('barangMeta.total', 20)
                ->where('barangMeta.per_page', 16));

        $this->get('/admin/data-alat-bahan?page=2')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Barang/index')
                ->has('barangs', 4)
                ->where('barangMeta.current_page', 2));
    }

    public function test_barang_q_mencocok_nama_atau_kode(): void
    {
        $this->buatBarang('Multimeter Fluke');
        $this->buatBarang('Multimeter Sanwa');
        foreach (range(1, 10) as $i) {
            $this->buatBarang("Kabel UTP {$i}");
        }

        $this->get('/admin/data-alat-bahan?q=multimeter')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Barang/index')
                ->has('barangs', 2)
                ->where('barangMeta.total', 2));

        $kode = Barang::where('nama_barang', 'Multimeter Fluke')->firstOrFail()->kode_barang;

        $this->get("/admin/data-alat-bahan?q={$kode}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Barang/index')
                ->where('barangMeta.total', 1));
    }

    public function test_barang_filter_jenis_array(): void
    {
        foreach (range(1, 5) as $i) {
            $this->buatBarang("Alat {$i}", 10, $this->jenisA);
        }
        foreach (range(1, 7) as $i) {
            $this->buatBarang("Bahan {$i}", 10, $this->jenisB);
        }

        $this->get("/admin/data-alat-bahan?jenis[]={$this->jenisA->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Barang/index')
                ->has('barangs', 5)
                ->where('barangMeta.total', 5));
    }

    public function test_barang_filter_kombinasi_q_dan_jenis(): void
    {
        foreach (range(1, 3) as $i) {
            $this->buatBarang("Kabel A{$i}", 10, $this->jenisA);
            $this->buatBarang("Adapter {$i}", 10, $this->jenisA);
        }
        foreach (range(1, 3) as $i) {
            $this->buatBarang("Kabel B{$i}", 10, $this->jenisB);
        }
        foreach (range(1, 4) as $i) {
            $this->buatBarang("Resistor {$i}", 10, $this->jenisB);
        }

        $this->get("/admin/data-alat-bahan?q=kabel&jenis[]={$this->jenisB->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Barang/index')
                ->has('barangs', 3)
                ->where('barangMeta.total', 3));
    }

    public function test_barang_stats_dan_filter_groups_tidak_ikut_filter(): void
    {
        // 10 barang: 6 Alat / 4 Bahan — stok baru total 20 + 40 = 60.
        $habis1 = $this->buatBarang('Habis 1', 0, $this->jenisA);
        $this->buatBarang('Habis 2', 0, $this->jenisA);
        $this->buatBarang('Menipis 1', 1, $this->jenisA);
        $this->buatBarang('Menipis 2', 3, $this->jenisA);
        $this->buatBarang('Aman 1', 6, $this->jenisA);
        $this->buatBarang('Aman 2', 10, $this->jenisA);
        foreach (range(1, 4) as $i) {
            $this->buatBarang("Bahan {$i}", 10, $this->jenisB);
        }

        // Satu baris bekas agar kartu "Stok Barang Bekas" ikut teruji.
        StokBekas::create([
            'barang_id' => $habis1->id,
            'laboratorium_id' => $this->lab->id,
            'jumlah' => 7,
        ]);

        $this->get("/admin/data-alat-bahan?jenis[]={$this->jenisA->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Barang/index')
                // Baris tabel ikut filter...
                ->where('barangMeta.total', 6)
                // ...tapi kartu statistik atas seluruh data
                ->where('barangStats.total', 10)
                ->where('barangStats.stok_baru', 60)
                ->where('barangStats.stok_bekas', 7)
                // Panel filter tetap memuat semua opsi + jumlah statis
                ->where('filterGroups.0.key', 'jenis')
                ->where('filterGroups.0.options.0.label', 'Alat')
                ->where('filterGroups.0.options.0.count', 6)
                ->where('filterGroups.0.options.1.label', 'Bahan')
                ->where('filterGroups.0.options.1.count', 4));
    }

    public function test_barang_page_999_kosong_tanpa_error(): void
    {
        $this->buatBarang('Satu');

        $this->get('/admin/data-alat-bahan?page=999')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Barang/index')
                ->has('barangs', 0)
                ->where('barangStats.total', 1));
    }
}
