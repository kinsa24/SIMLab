<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\RequestBarang;
use App\Models\Admin\Satuan;
use App\Models\Laboran;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminRequestBarangTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private JenisBarang $jenis;

    private Mahasiswa $pengaju;

    protected function setUp(): void
    {
        parent::setUp();

        $this->jenis = JenisBarang::create(['nama_jenis' => 'Sensor', 'wajib_dikembalikan' => true]);

        $this->admin = Admin::create([
            'nip' => '90000001',
            'nama_lengkap' => 'Admin Request',
            'email' => 'adminreq@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->pengaju = Mahasiswa::create([
            'identifier' => '71000001',
            'nama_lengkap' => 'Pengaju Satu',
            'prodi' => 'TI',
            'email' => 'pengaju1@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($this->admin, 'admin');
    }

    /** @param array<string, mixed> $override */
    private function buatRequest(array $override = []): RequestBarang
    {
        return RequestBarang::create(array_merge([
            'user_type' => 'mahasiswa',
            'user_id' => $this->pengaju->id,
            'jenis_id' => $this->jenis->id,
            'nama_barang' => 'Sensor Suhu DHT22',
            'jumlah' => 1,
            'kebutuhan' => 'penelitian',
            'status' => 'menunggu',
        ], $override));
    }

    public function test_index_menampilkan_semua_request(): void
    {
        $this->buatRequest();

        $page = $this->get(route('request-barang.index'))->assertOk()->viewData('page');

        $this->assertSame('Admin/RequestBarang/Main/index', $page['component']);
        $this->assertCount(1, $page['props']['requests']);
        $this->assertSame(1, $page['props']['jumlahMenunggu']);
    }

    public function test_index_bisa_difilter_status_kebutuhan_dan_nama(): void
    {
        $this->buatRequest();
        $this->buatRequest(['nama_barang' => 'Modul Relay', 'status' => 'disetujui', 'kebutuhan' => 'praktikum']);

        $jumlah = fn (array $query): int => count(
            $this->get(route('request-barang.index', $query))->assertOk()->viewData('page')['props']['requests']
        );

        $this->assertSame(1, $jumlah(['q' => 'Relay']));
        $this->assertSame(1, $jumlah(['status' => 'menunggu']));
        $this->assertSame(1, $jumlah(['kebutuhan' => 'praktikum']));
    }

    public function test_show_mengembalikan_detail_dan_barang_serupa(): void
    {
        $request = $this->buatRequest(['nama_barang' => 'Sensor Suhu DHT']);

        $kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);

        Barang::create([
            'kode_barang' => 'BRG-R0001',
            'nama_barang' => 'Sensor Suhu DHF',
            'stok' => 3,
            'jenis_id' => $this->jenis->id,
            'kategori_id' => $kategori->id,
            'satuan_id' => Satuan::create(['nama_satuan' => 'pcs'])->id,
            'laboratorium_id' => Laboratorium::create(['nama_lab' => 'Lab Request'])->id,
        ]);

        $this->getJson(route('request-barang.show', $request->id))
            ->assertOk()
            ->assertJsonPath('request.nama_barang', 'Sensor Suhu DHT')
            ->assertJsonPath('serupa.0.nama_barang', 'Sensor Suhu DHF');
    }

    public function test_approve_mengisi_pemutus_dan_tidak_bisa_dua_kali(): void
    {
        $request = $this->buatRequest();

        $this->post(route('request-barang.approve', $request->id), ['catatan_admin' => 'Disetujui'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $request->refresh();
        $this->assertSame('disetujui', $request->status);
        $this->assertSame($this->admin->id, $request->diputuskan_oleh);
        $this->assertNotNull($request->diputuskan_pada);

        // Keputusan kedua harus ditolak dan tidak menimpa hasil sebelumnya.
        $this->post(route('request-barang.approve', $request->id), ['catatan_admin' => 'Lagi'])
            ->assertSessionHasErrors('status');

        $this->assertSame('disetujui', $request->fresh()->status);
    }

    public function test_reject_wajib_catatan_dan_menyimpan_catatan(): void
    {
        $request = $this->buatRequest();

        $this->post(route('request-barang.reject', $request->id), [])
            ->assertSessionHasErrors('catatan_admin');

        $this->assertSame('menunggu', $request->fresh()->status);

        $this->post(route('request-barang.reject', $request->id), ['catatan_admin' => 'Belum perlu'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $request->refresh();
        $this->assertSame('ditolak', $request->status);
        $this->assertSame('Belum perlu', $request->catatan_admin);
        $this->assertSame($this->admin->id, $request->diputuskan_oleh);
    }

    public function test_tersedia_menandai_request_dari_menunggu(): void
    {
        $request = $this->buatRequest();

        $this->post(route('request-barang.tersedia', $request->id), ['catatan_admin' => 'Sudah ada di katalog: Osiloskop'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $request->refresh();
        $this->assertSame('tersedia', $request->status);
        $this->assertSame('Sudah ada di katalog: Osiloskop', $request->catatan_admin);
        $this->assertSame($this->admin->id, $request->diputuskan_oleh);
        $this->assertNotNull($request->diputuskan_pada);
    }

    public function test_tersedia_tidak_bisa_dari_status_yang_sudah_diputuskan(): void
    {
        $request = $this->buatRequest(['status' => 'disetujui']);

        $this->post(route('request-barang.tersedia', $request->id), [])
            ->assertSessionHasErrors('status');

        $this->assertSame('disetujui', $request->fresh()->status);
    }

    public function test_index_bisa_difilter_status_tersedia(): void
    {
        $this->buatRequest();
        $this->buatRequest(['nama_barang' => 'Modul Relay', 'status' => 'tersedia']);

        $requests = $this->get(route('request-barang.index', ['status' => 'tersedia']))
            ->assertOk()
            ->viewData('page')['props']['requests'];

        $this->assertCount(1, $requests);
    }

    public function test_user_biasa_tidak_bisa_memutuskan_request(): void
    {
        auth('admin')->logout();
        $this->actingAs($this->pengaju, 'mahasiswa');

        $request = $this->buatRequest();

        $this->get(route('request-barang.index'))->assertRedirect(route('login'));
        $this->post(route('request-barang.approve', $request->id), [])->assertRedirect(route('login'));

        $this->assertSame('menunggu', $request->fresh()->status);
    }

    public function test_keputusan_mencatat_jejak_audit(): void
    {
        $request = $this->buatRequest();

        $this->post(route('request-barang.approve', $request->id), ['catatan_admin' => 'Disetujui'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('audit_trails', [
            'subject_tipe' => 'request_barangs',
            'subject_id' => $request->id,
            'aksi' => 'verifikasi',
            'keterangan' => 'disetujui',
            'actor_role' => 'admin',
            'actor_nama' => 'Admin Request',
        ]);
    }

    public function test_keputusan_laboran_tercatat_di_jejak_audit(): void
    {
        $laboran = Laboran::create([
            'username' => 'rina.lab',
            'nama_lengkap' => 'Rina Laboran',
            'email' => 'rina.lab@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);

        $request = $this->buatRequest();

        auth('admin')->logout();
        $this->actingAs($laboran, 'laboran');

        $this->post(route('laboran.request-barang.reject', $request->id), ['catatan_admin' => 'Belum perlu'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // Kolom lama hanya menampung admin, jadi laboran tidak tercatat di situ.
        $this->assertNull($request->fresh()->diputuskan_oleh);

        $this->assertDatabaseHas('audit_trails', [
            'subject_tipe' => 'request_barangs',
            'subject_id' => $request->id,
            'aksi' => 'verifikasi',
            'keterangan' => 'ditolak',
            'actor_role' => 'laboran',
            'actor_nama' => 'Rina Laboran',
        ]);

        // Admin membacanya lewat label "Diverifikasi oleh ...".
        auth('laboran')->logout();
        $this->actingAs($this->admin, 'admin');

        $this->getJson("/admin/audit/request_barangs/{$request->id}")
            ->assertOk()
            ->assertJsonPath('verifikasi.nama', 'Rina Laboran')
            ->assertJsonPath('verifikasi.role_label', 'Laboran');
    }
}
