<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Inventaris;
use App\Models\Admin\Laboratorium;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Laporan "Inventaris": laporan realtime dari tabel inventaris,
 * dengan pencarian, filter tahun/laboratorium, paginasi 10, dan PDF.
 */
class InventarisReportTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Laboratorium $lab;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->admin = Admin::create([
            'nip' => '90000077',
            'nama_lengkap' => 'Admin Laporan Inventaris',
            'email' => 'adminlaporaninventaris@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($this->admin, 'admin');

        $this->lab = Laboratorium::create(['nama_lab' => 'Lab Sistem Cerdas']);
    }

    /**
     * @param  array<string, mixed>  $override
     */
    private function buatInventaris(array $override = []): Inventaris
    {
        return Inventaris::create(array_merge([
            'kode_barang' => '02.03.01.01.001',
            'nup' => '10000001',
            'nama_barang' => 'Komputer All In One',
            'merk_tipe' => 'Advan',
            'tahun_perolehan' => 2024,
            'jumlah' => 25,
            'laboratorium_id' => $this->lab->id,
            'kondisi' => 'B',
            'keterangan' => null,
        ], $override));
    }

    public function test_halaman_laporan_memaginasi_10_baris_dan_urut_tahun_terbaru(): void
    {
        foreach (range(1, 12) as $index) {
            $this->buatInventaris([
                'nama_barang' => "Barang {$index}",
                'tahun_perolehan' => 2010 + $index,
            ]);
        }

        $this->get('/admin/laporan/inventaris')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Laporan/Inventaris/index')
                ->has('rows', 10)
                ->where('meta.total', 12)
                ->where('meta.per_page', 10)
                ->where('meta.current_page', 1)
                ->where('rows.0.tahun_perolehan', 2022)
                ->where('filters.q', '')
                ->where('filters.laboratorium', ''));
    }

    public function test_pencarian_mencocokkan_nama_kode_nup_dan_merk(): void
    {
        $this->buatInventaris([
            'nama_barang' => 'Osiloskop Digital',
            'kode_barang' => 'KODE-AAA',
            'nup' => 'NUP-AAA',
            'merk_tipe' => 'Fluke',
        ]);
        $this->buatInventaris([
            'nama_barang' => 'Router',
            'kode_barang' => 'KODE-BBB',
            'nup' => 'NUP-BBB',
            'merk_tipe' => 'Mikrotik',
        ]);

        $this->get('/admin/laporan/inventaris?q=osilo')
            ->assertInertia(fn (Assert $page) => $page->has('rows', 1)->where('rows.0.nama_barang', 'Osiloskop Digital'));

        $this->get('/admin/laporan/inventaris?q=KODE-BBB')
            ->assertInertia(fn (Assert $page) => $page->has('rows', 1)->where('rows.0.nama_barang', 'Router'));

        $this->get('/admin/laporan/inventaris?q=NUP-AAA')
            ->assertInertia(fn (Assert $page) => $page->has('rows', 1)->where('rows.0.nama_barang', 'Osiloskop Digital'));

        $this->get('/admin/laporan/inventaris?q=mikrotik')
            ->assertInertia(fn (Assert $page) => $page->has('rows', 1)->where('rows.0.nama_barang', 'Router'));
    }

    public function test_filter_tahun_perolehan(): void
    {
        $this->buatInventaris(['nama_barang' => 'Lama', 'tahun_perolehan' => 2022]);
        $this->buatInventaris(['nama_barang' => 'Baru', 'tahun_perolehan' => 2024]);

        $this->get('/admin/laporan/inventaris?tahun=2022')
            ->assertInertia(fn (Assert $page) => $page
                ->has('rows', 1)
                ->where('rows.0.nama_barang', 'Lama')
                ->where('filters.tahun', 2022));
    }

    public function test_filter_laboratorium(): void
    {
        $labLain = Laboratorium::create(['nama_lab' => 'Lab Jaringan']);

        $this->buatInventaris(['nama_barang' => 'PC Cerdas', 'laboratorium_id' => $this->lab->id]);
        $this->buatInventaris(['nama_barang' => 'Router Jaringan', 'laboratorium_id' => $labLain->id]);

        $this->get('/admin/laporan/inventaris?laboratorium='.$labLain->id)
            ->assertInertia(fn (Assert $page) => $page
                ->has('rows', 1)
                ->where('rows.0.nama_barang', 'Router Jaringan')
                ->where('filters.laboratorium', $labLain->id));
    }

    public function test_laboratorium_options_hanya_yang_punya_aset(): void
    {
        $labLain = Laboratorium::create(['nama_lab' => 'Lab Jaringan']);
        Laboratorium::create(['nama_lab' => 'Lab Kosong']);

        $this->buatInventaris(['laboratorium_id' => $this->lab->id]);
        $this->buatInventaris(['laboratorium_id' => $labLain->id]);

        $this->get('/admin/laporan/inventaris')
            ->assertInertia(fn (Assert $page) => $page
                ->where('laboratoriumOptions', [
                    ['value' => $labLain->id, 'label' => 'Lab Jaringan'],
                    ['value' => $this->lab->id, 'label' => 'Lab Sistem Cerdas'],
                ]));
    }

    public function test_kombinasi_pencarian_tahun_dan_laboratorium(): void
    {
        $labLain = Laboratorium::create(['nama_lab' => 'Lab Jaringan']);

        $this->buatInventaris(['nama_barang' => 'PC Lab', 'tahun_perolehan' => 2024]);
        $this->buatInventaris(['nama_barang' => 'PC Lama', 'tahun_perolehan' => 2022]);
        $this->buatInventaris([
            'nama_barang' => 'PC Jaringan',
            'tahun_perolehan' => 2024,
            'laboratorium_id' => $labLain->id,
        ]);

        $this->get('/admin/laporan/inventaris?'.http_build_query([
            'q' => 'PC',
            'tahun' => 2024,
            'laboratorium' => $this->lab->id,
        ]))->assertInertia(fn (Assert $page) => $page
            ->has('rows', 1)
            ->where('rows.0.nama_barang', 'PC Lab'));
    }

    public function test_tahun_options_unik_dan_terbaru_lebih_dulu(): void
    {
        $this->buatInventaris(['tahun_perolehan' => 2022]);
        $this->buatInventaris(['tahun_perolehan' => 2024]);
        $this->buatInventaris(['tahun_perolehan' => 2022]);

        $this->get('/admin/laporan/inventaris')
            ->assertInertia(fn (Assert $page) => $page->where('tahunOptions', [2024, 2022]));
    }

    public function test_pdf_dan_print_memakai_filter_aktif(): void
    {
        $path = UploadedFile::fake()->image('aset.jpg')->store('inventaris', 'public');
        $this->buatInventaris([
            'nama_barang' => 'AC 2 PK',
            'kondisi' => 'B',
            'foto' => $path,
        ]);
        $this->buatInventaris(['nama_barang' => 'Switch', 'kondisi' => 'RR']);

        $this->get('/admin/laporan/inventaris/pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get('/admin/laporan/inventaris/print?'.http_build_query(['laboratorium' => $this->lab->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_laporan_realtime_mengikuti_perubahan_data(): void
    {
        $row = $this->buatInventaris(['nama_barang' => 'Nama Awal']);

        $this->get('/admin/laporan/inventaris')
            ->assertInertia(fn (Assert $page) => $page->where('rows.0.nama_barang', 'Nama Awal'));

        // Tanpa opname/snapshot: perubahan langsung terbaca di laporan.
        $row->update(['nama_barang' => 'Nama Setelah Ubah', 'kondisi' => 'RB']);

        $this->get('/admin/laporan/inventaris')
            ->assertInertia(fn (Assert $page) => $page
                ->where('rows.0.nama_barang', 'Nama Setelah Ubah')
                ->where('rows.0.kondisi', 'RB'));
    }
}
