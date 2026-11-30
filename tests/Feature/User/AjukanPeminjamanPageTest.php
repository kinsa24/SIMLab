<?php

namespace Tests\Feature\User;

use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\Satuan;
use App\Models\SuratSignature;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AjukanPeminjamanPageTest extends TestCase
{
    use RefreshDatabase;

    private Mahasiswa $mahasiswa;

    private JenisBarang $jenisAlat;

    private Kategori $kategori;

    private Satuan $satuan;

    private Laboratorium $lab;

    private int $kodeSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->jenisAlat = JenisBarang::create(['nama_jenis' => 'Alat', 'wajib_dikembalikan' => true]);
        $this->kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $this->satuan = Satuan::create(['nama_satuan' => 'pcs']);
        $this->lab = Laboratorium::create(['nama_lab' => 'Lab Ajuan']);

        $this->mahasiswa = Mahasiswa::create([
            'identifier' => '71000001',
            'nama_lengkap' => 'Peminjam Ajuan',
            'prodi' => 'TI',
            'email' => 'peminjam.ajuan@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($this->mahasiswa, 'mahasiswa');
    }

    private function buatBarang(string $nama, int $stok = 5): Barang
    {
        $this->kodeSeq++;

        return Barang::create([
            'kode_barang' => sprintf('BRG-A%04d', $this->kodeSeq),
            'nama_barang' => $nama,
            'stok' => $stok,
            'jenis_id' => $this->jenisAlat->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $this->lab->id,
        ]);
    }

    private function payload(Barang $barang, string $tujuan, array $extra = []): array
    {
        $kembali = $tujuan === 'praktikum' ? now()->toDateString() : now()->addMonth()->toDateString();

        return array_merge([
            'tujuan' => $tujuan,
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_rencana_kembali' => $kembali,
            'catatan' => 'Keperluan pengujian peminjaman.',
            'items' => [['barang_id' => $barang->id, 'jumlah' => 1]],
        ], $extra);
    }

    public function test_halaman_ajukan_peminjaman_dapat_diakses(): void
    {
        $this->get('/mahasiswa/alat-bahan/ajukan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('User/AlatBahan/Ajukan/index'));
    }

    public function test_halaman_ajukan_dialihkan_bila_sudah_bebas_lab(): void
    {
        SuratSignature::create([
            'user_type' => 'mahasiswa',
            'user_id' => $this->mahasiswa->id,
            'jenis_surat' => 'surat_bebas_laboratorium',
            'penandatangan_nama' => 'Kepala Lab',
            'penandatangan_jabatan' => 'Kepala Laboratorium',
            'penandatangan_nip' => '1999000001',
            'tanggal_terbit' => now()->toDateString(),
            'perihal' => 'Surat Keterangan Bebas Laboratorium',
            'detail' => [
                'nama_lengkap' => 'Peminjam Ajuan',
                'identifier' => '71000001',
                'alamat' => 'Jalan Contoh No. 1',
                'no_hp' => '081234567890',
            ],
            'status' => 'ditandatangani',
        ]);

        $this->get('/mahasiswa/alat-bahan/ajukan')
            ->assertRedirect(route('mahasiswa.alat-bahan'))
            ->assertSessionHas('warning');
    }

    public function test_penelitian_boleh_mengunggah_file_pendukung_pdf(): void
    {
        $barang = $this->buatBarang('Arduino');

        $this->post('/mahasiswa/keranjang/ajukan', $this->payload($barang, 'penelitian', [
            'file_pendukung' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        ]))->assertRedirect(route('mahasiswa.riwayat'));

        $peminjaman = Peminjaman::firstOrFail();

        $this->assertNotNull($peminjaman->file_pendukung);
        Storage::disk('local')->assertExists($peminjaman->file_pendukung);
    }

    public function test_file_pendukung_opsional_untuk_penelitian(): void
    {
        $barang = $this->buatBarang('Arduino');

        $this->post('/mahasiswa/keranjang/ajukan', $this->payload($barang, 'penelitian'))
            ->assertRedirect(route('mahasiswa.riwayat'))
            ->assertSessionHasNoErrors();

        $this->assertNull(Peminjaman::firstOrFail()->file_pendukung);
    }

    public function test_file_pendukung_bukan_pdf_ditolak(): void
    {
        $barang = $this->buatBarang('Arduino');

        $this->post('/mahasiswa/keranjang/ajukan', $this->payload($barang, 'workshop', [
            'file_pendukung' => UploadedFile::fake()->create('dokumen.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ]))->assertSessionHasErrors('file_pendukung');

        $this->assertDatabaseCount('peminjamans', 0);
    }

    public function test_file_pendukung_lebih_dari_dua_mb_ditolak(): void
    {
        $barang = $this->buatBarang('Arduino');

        $this->post('/mahasiswa/keranjang/ajukan', $this->payload($barang, 'workshop', [
            'file_pendukung' => UploadedFile::fake()->create('besar.pdf', 3000, 'application/pdf'),
        ]))->assertSessionHasErrors('file_pendukung');

        $this->assertDatabaseCount('peminjamans', 0);
    }

    public function test_praktikum_mengabaikan_file_pendukung(): void
    {
        $barang = $this->buatBarang('Arduino');

        $this->post('/mahasiswa/keranjang/ajukan', $this->payload($barang, 'praktikum', [
            'file_pendukung' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        ]))->assertRedirect(route('mahasiswa.riwayat'));

        $this->assertNull(Peminjaman::firstOrFail()->file_pendukung);
    }

    public function test_admin_dapat_membuka_file_pendukung(): void
    {
        $barang = $this->buatBarang('Arduino');

        $this->post('/mahasiswa/keranjang/ajukan', $this->payload($barang, 'penelitian', [
            'file_pendukung' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        ]));

        $peminjaman = Peminjaman::firstOrFail();

        $admin = Admin::create([
            'nip' => '91000001',
            'nama_lengkap' => 'Admin Ajuan',
            'email' => 'admin.ajuan@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'admin')
            ->get("/admin/peminjaman/{$peminjaman->id}/file-pendukung")
            ->assertOk();
    }

    public function test_user_lain_tidak_dapat_membuka_file_pendukung(): void
    {
        $barang = $this->buatBarang('Arduino');

        $this->post('/mahasiswa/keranjang/ajukan', $this->payload($barang, 'penelitian', [
            'file_pendukung' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        ]));

        $peminjaman = Peminjaman::firstOrFail();

        $lain = Mahasiswa::create([
            'identifier' => '71000002',
            'nama_lengkap' => 'Mahasiswa Lain',
            'prodi' => 'TI',
            'email' => 'lain.ajuan@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->flushSession();
        $this->actingAs($lain, 'mahasiswa')
            ->get("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/file-pendukung")
            ->assertNotFound();
    }
}
