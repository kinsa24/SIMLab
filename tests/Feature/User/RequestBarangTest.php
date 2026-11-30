<?php

namespace Tests\Feature\User;

use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\RequestBarang;
use App\Models\Admin\Satuan;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RequestBarangTest extends TestCase
{
    use RefreshDatabase;

    private Mahasiswa $mahasiswa;

    private JenisBarang $jenis;

    private int $kodeSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->jenis = JenisBarang::create(['nama_jenis' => 'Sensor', 'wajib_dikembalikan' => true]);

        $this->mahasiswa = Mahasiswa::create([
            'identifier' => '71000001',
            'nama_lengkap' => 'Pengaju Satu',
            'prodi' => 'TI',
            'email' => 'pengaju1@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($this->mahasiswa, 'mahasiswa');
    }

    private function buatKategori(): Kategori
    {
        return Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
    }

    /** @param array<string, mixed> $override */
    private function payload(array $override = []): array
    {
        return array_merge([
            'nama_barang' => 'Sensor Suhu DHT22',
            'spesifikasi' => 'tegangan 3,3 sampai 5 V',
            'jenis_id' => $this->jenis->id,
            'jumlah' => 2,
            'kebutuhan' => 'penelitian',
            'keterangan' => 'Untuk penelitian skripsi',
            'foto' => UploadedFile::fake()->image('barang.jpg'),
        ], $override);
    }

    private function buatBarang(string $nama): Barang
    {
        $this->kodeSeq++;

        return Barang::create([
            'kode_barang' => sprintf('BRG-R%04d', $this->kodeSeq),
            'nama_barang' => $nama,
            'stok' => 3,
            'jenis_id' => $this->jenis->id,
            'kategori_id' => $this->buatKategori()->id,
            'satuan_id' => Satuan::create(['nama_satuan' => 'pcs'])->id,
            'laboratorium_id' => Laboratorium::create(['nama_lab' => 'Lab Request'])->id,
        ]);
    }

    public function test_pengajuan_tersimpan_dengan_status_menunggu(): void
    {
        $this->post(route('mahasiswa.request-barang.store'), $this->payload())
            ->assertRedirect();

        $this->assertDatabaseHas('request_barangs', [
            'user_id' => $this->mahasiswa->id,
            'nama_barang' => 'Sensor Suhu DHT22',
            'nama_normal' => 'sensor suhu dht22',
            'jumlah' => 2,
            'kebutuhan' => 'penelitian',
            'status' => 'menunggu',
            'mata_kuliah' => null,
        ]);
    }

    public function test_mata_kuliah_wajib_dan_terisi_saat_praktikum(): void
    {
        $this->post(route('mahasiswa.request-barang.store'), $this->payload([
            'kebutuhan' => 'praktikum',
            'mata_kuliah' => '',
        ]))->assertSessionHasErrors('mata_kuliah');

        $this->post(route('mahasiswa.request-barang.store'), $this->payload([
            'kebutuhan' => 'praktikum',
            'mata_kuliah' => 'Elektronika Dasar',
        ]))->assertRedirect();

        $this->assertDatabaseHas('request_barangs', [
            'nama_normal' => 'sensor suhu dht22',
            'kebutuhan' => 'praktikum',
            'mata_kuliah' => 'Elektronika Dasar',
        ]);
    }

    public function test_mata_kuliah_dipaksa_null_bila_bukan_praktikum(): void
    {
        $this->post(route('mahasiswa.request-barang.store'), $this->payload([
            'kebutuhan' => 'workshop',
            'mata_kuliah' => 'Tidak Relevan',
        ]))->assertRedirect();

        $this->assertDatabaseHas('request_barangs', [
            'nama_normal' => 'sensor suhu dht22',
            'kebutuhan' => 'workshop',
            'mata_kuliah' => null,
        ]);
    }

    public function test_nama_hanya_angka_atau_simbol_ditolak(): void
    {
        $this->post(route('mahasiswa.request-barang.store'), $this->payload([
            'nama_barang' => '12345 ---',
        ]))->assertSessionHasErrors('nama_barang');
    }

    public function test_duplikat_request_menunggu_ditolak(): void
    {
        RequestBarang::create([
            'user_type' => 'mahasiswa',
            'user_id' => $this->mahasiswa->id,
            'jenis_id' => $this->jenis->id,
            'nama_barang' => 'Sensor Suhu DHT22',
            'jumlah' => 1,
            'kebutuhan' => 'penelitian',
            'status' => 'menunggu',
        ]);

        $this->post(route('mahasiswa.request-barang.store'), $this->payload())
            ->assertSessionHasErrors('nama_barang');
    }

    public function test_nama_yang_sudah_ada_di_katalog_ditolak(): void
    {
        $barang = $this->buatBarang('Kabel LAN Cat6');

        $this->post(route('mahasiswa.request-barang.store'), $this->payload([
            'nama_barang' => 'kabel - lan (cat6)',
        ]))->assertSessionHasErrors('nama_barang');

        $this->assertSame('kabel lan cat6', $barang->fresh()->nama_normal);
    }

    public function test_spesifikasi_dan_keterangan_wajib_diisi_dan_spesifikasi_terlalu_panjang_ditolak(): void
    {
        $this->post(route('mahasiswa.request-barang.store'), $this->payload([
            'spesifikasi' => '   ',
        ]))->assertSessionHasErrors('spesifikasi');

        $this->post(route('mahasiswa.request-barang.store'), $this->payload([
            'nama_barang' => 'Sensor Tekanan',
            'keterangan' => '   ',
        ]))->assertSessionHasErrors('keterangan');

        $this->post(route('mahasiswa.request-barang.store'), $this->payload([
            'nama_barang' => 'Sensor Tekanan',
            'spesifikasi' => str_repeat('a', 256),
        ]))->assertSessionHasErrors('spesifikasi');
    }

    public function test_foto_wajib_diunggah(): void
    {
        $payload = $this->payload();
        unset($payload['foto']);

        $this->post(route('mahasiswa.request-barang.store'), $payload)
            ->assertSessionHasErrors('foto');
    }

    public function test_foto_bukan_gambar_atau_terlalu_besar_ditolak(): void
    {
        $this->post(route('mahasiswa.request-barang.store'), $this->payload([
            'foto' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ]))->assertSessionHasErrors('foto');

        $this->post(route('mahasiswa.request-barang.store'), $this->payload([
            'foto' => UploadedFile::fake()->image('besar.jpg')->size(3000),
        ]))->assertSessionHasErrors('foto');
    }

    public function test_foto_valid_disimpan_di_disk_privat(): void
    {
        $this->post(route('mahasiswa.request-barang.store'), $this->payload([
            'foto' => UploadedFile::fake()->image('foto.jpg'),
        ]))->assertRedirect();

        $path = RequestBarang::where('nama_normal', 'sensor suhu dht22')->value('foto');

        $this->assertNotNull($path);
        Storage::disk('local')->assertExists($path);
    }

    public function test_cek_serupa_mengembalikan_barang_mirip(): void
    {
        $this->buatBarang('Arduino Uno');

        $this->getJson(route('mahasiswa.request-barang.cek-serupa', ['nama' => 'Arduino Unu']))
            ->assertOk()
            ->assertJsonPath('items.0.nama_barang', 'Arduino Uno');
    }

    public function test_foto_hanya_bisa_dilihat_pemilik_atau_admin(): void
    {
        $request = RequestBarang::create([
            'user_type' => 'mahasiswa',
            'user_id' => $this->mahasiswa->id,
            'jenis_id' => $this->jenis->id,
            'nama_barang' => 'Sensor Kelembapan',
            'jumlah' => 1,
            'kebutuhan' => 'penelitian',
            'status' => 'menunggu',
            'foto' => 'request-barang/foto-rahasia.jpg',
        ]);

        Storage::disk('local')->put('request-barang/foto-rahasia.jpg', 'isi');

        $this->get(route('mahasiswa.request-barang.foto', $request->id))->assertOk();

        $lain = Mahasiswa::create([
            'identifier' => '71000002',
            'nama_lengkap' => 'Pengaju Lain',
            'prodi' => 'TI',
            'email' => 'pengaju2@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($lain, 'mahasiswa');
        $this->flushSession();
        $this->get(route('mahasiswa.request-barang.foto', $request->id))->assertNotFound();

        $admin = Admin::create([
            'nip' => '90000001',
            'nama_lengkap' => 'Admin Request',
            'email' => 'adminreq@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'admin');
        $this->get(route('request-barang.foto', $request->id))->assertOk();
    }

    public function test_tamu_tidak_bisa_mengakses_halaman_request_barang(): void
    {
        auth('mahasiswa')->logout();

        $this->get(route('mahasiswa.request-barang'))->assertRedirect(route('login'));
    }
}
