<?php

namespace Tests\Feature\User;

use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\PeminjamanDetail;
use App\Models\Admin\Satuan;
use App\Models\Mahasiswa;
use App\Models\SuratSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BebasLabSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Login di test ini fokus ke smoke test, bukan captcha
        config(['captcha.disable' => true]);
    }

    private function makeUser(): Mahasiswa
    {
        return Mahasiswa::create([
            'identifier' => '99999999',
            'nama_lengkap' => 'Test Mhs',
            'prodi' => 'TI',
            'email' => 'testmhs@example.com',
            'password' => Hash::make('password'),
        ]);
    }

    public function test_bebas_lab_page_renders(): void
    {
        $this->makeUser();

        $login = $this->post('/login', [
            'identifier' => '99999999',
            'password' => 'password',
            'captcha' => 'bypass',
        ]);
        $login->assertStatus(302);
        $login->assertRedirect('/mahasiswa/dashboard');

        $response = $this->get('/mahasiswa/bebas-lab');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('User/Mahasiswa/BebasLab/Main/index'));
    }

    public function test_pinjaman_list_menampilkan_nama_laboratorium(): void
    {
        $lab = Laboratorium::create(['nama_lab' => 'Embedded System']);
        $jenis = JenisBarang::create(['nama_jenis' => 'Alat', 'wajib_dikembalikan' => true]);
        $kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $satuan = Satuan::create(['nama_satuan' => 'pcs']);

        $barang = Barang::create([
            'kode_barang' => 'BRG-0001',
            'nama_barang' => 'Multimeter',
            'stok' => 3,
            'jenis_id' => $jenis->id,
            'kategori_id' => $kategori->id,
            'satuan_id' => $satuan->id,
            'laboratorium_id' => $lab->id,
        ]);

        $mahasiswa = $this->makeUser();

        $peminjaman = Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $mahasiswa->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => '2026-03-01',
            'tanggal_rencana_kembali' => '2026-03-02',
            'status' => 'dipinjam',
        ]);

        PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $barang->id,
            'jumlah' => 1,
            'status' => 'dipinjam',
        ]);

        $this->actingAs($mahasiswa, 'mahasiswa');

        $this->get('/mahasiswa/bebas-lab')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/Mahasiswa/BebasLab/Main/index')
                ->has('pinjamanList', 1)
                ->where('pinjamanList.0.nama_barang', 'Multimeter')
                ->where('pinjamanList.0.nama_lab', 'Embedded System'));
    }

    public function test_unduh_surat_ditolak_bagi_mahasiswa_lain(): void
    {
        $pemilik = $this->makeUser();

        $surat = SuratSignature::create([
            'user_type' => 'mahasiswa',
            'user_id' => $pemilik->id,
            'jenis_surat' => 'surat_bebas_laboratorium',
            'penandatangan_nama' => 'Kepala Lab',
            'penandatangan_jabatan' => 'Kepala Laboratorium',
            'penandatangan_nip' => '1999000001',
            'tanggal_terbit' => now()->toDateString(),
            'perihal' => 'Surat Keterangan Bebas Laboratorium',
            'detail' => [
                'nama_lengkap' => 'Test Mhs',
                'identifier' => '99999999',
                'alamat' => 'Jl. Contoh 1',
                'no_hp' => '081200000000',
            ],
        ]);

        $mahasiswaLain = Mahasiswa::create([
            'identifier' => '88888888',
            'nama_lengkap' => 'Mhs Lain',
            'prodi' => 'TI',
            'email' => 'mhs.lain@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($mahasiswaLain, 'mahasiswa')
            ->get(route('mahasiswa.bebas-lab.unduh', $surat->token))
            ->assertNotFound();

        $this->flushSession()->actingAs($pemilik, 'mahasiswa')
            ->get(route('mahasiswa.bebas-lab.unduh', $surat->token))
            ->assertOk();
    }

    public function test_unduh_surat_dibatalkan_ditolak(): void
    {
        $mahasiswa = $this->makeUser();

        $surat = SuratSignature::create([
            'user_type' => 'mahasiswa',
            'user_id' => $mahasiswa->id,
            'jenis_surat' => 'surat_bebas_laboratorium',
            'penandatangan_nama' => 'Kepala Lab',
            'penandatangan_jabatan' => 'Kepala Laboratorium',
            'penandatangan_nip' => '1999000001',
            'tanggal_terbit' => now()->toDateString(),
            'perihal' => 'Surat Keterangan Bebas Laboratorium',
            'detail' => [
                'nama_lengkap' => 'Test Mhs',
                'identifier' => '99999999',
                'alamat' => 'Jl. Contoh 1',
                'no_hp' => '081200000000',
            ],
        ]);

        $surat->update(['status' => 'dibatalkan']);

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->get(route('mahasiswa.bebas-lab.unduh', $surat->token))
            ->assertNotFound();
    }

    public function test_surat_dibuka_inline_dengan_nama_berkas_bebas_lab(): void
    {
        $mahasiswa = $this->makeUser();

        $surat = SuratSignature::create([
            'user_type' => 'mahasiswa',
            'user_id' => $mahasiswa->id,
            'jenis_surat' => 'surat_bebas_laboratorium',
            'penandatangan_nama' => 'Kepala Lab',
            'penandatangan_jabatan' => 'Kepala Laboratorium',
            'penandatangan_nip' => '1999000001',
            'tanggal_terbit' => now()->toDateString(),
            'perihal' => 'Surat Keterangan Bebas Laboratorium',
            'detail' => [
                'nama_lengkap' => 'Test Mhs',
                'identifier' => '99999999',
                'alamat' => 'Jl. Contoh 1',
                'no_hp' => '081200000000',
            ],
        ]);

        $response = $this->actingAs($mahasiswa, 'mahasiswa')
            ->get(route('mahasiswa.bebas-lab.unduh', $surat->token));

        $response->assertOk()->assertHeader('content-type', 'application/pdf');

        // Inline: dibuka di penampil PDF browser, bukan dipaksa unduh.
        $disposition = (string) $response->headers->get('content-disposition');

        $this->assertStringStartsWith('inline;', $disposition);
        $this->assertStringContainsString('BebasLab_Test Mhs.pdf', $disposition);

        // Surat selalu diambil segar: browser tidak boleh pakai salinan lama.
        $this->assertStringContainsString('no-store', (string) $response->headers->get('cache-control'));
        $response->assertHeader('pragma', 'no-cache');
    }

    public function test_nama_berkas_membuang_karakter_tidak_sah(): void
    {
        $mahasiswa = $this->makeUser();

        $surat = SuratSignature::create([
            'user_type' => 'mahasiswa',
            'user_id' => $mahasiswa->id,
            'jenis_surat' => 'surat_bebas_laboratorium',
            'penandatangan_nama' => 'Kepala Lab',
            'penandatangan_jabatan' => 'Kepala Laboratorium',
            'penandatangan_nip' => '1999000001',
            'tanggal_terbit' => now()->toDateString(),
            'perihal' => 'Surat Keterangan Bebas Laboratorium',
            'detail' => [
                'nama_lengkap' => 'Nama "Uji" / Contoh:*?',
                'identifier' => '99999999',
                'alamat' => 'Jl. Contoh 1',
                'no_hp' => '081200000000',
            ],
        ]);

        $disposition = (string) $this->actingAs($mahasiswa, 'mahasiswa')
            ->get(route('mahasiswa.bebas-lab.unduh', $surat->token))
            ->headers->get('content-disposition');

        $this->assertStringContainsString('BebasLab_Nama Uji Contoh.pdf', $disposition);

        // Karakter terlarang tidak boleh ikut ke nilai nama berkas.
        preg_match('/filename="([^"]*)"/', $disposition, $cocok);
        $namaBerkas = $cocok[1] ?? '';

        $this->assertSame('BebasLab_Nama Uji Contoh.pdf', $namaBerkas);
        $this->assertDoesNotMatchRegularExpression('/[\\\\\/:*?"<>|]/', $namaBerkas);
    }
}
