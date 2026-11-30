<?php

namespace Tests\Feature\User;

use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\Satuan;
use App\Models\Mahasiswa;
use App\Models\SuratSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AlatBahanPaginationTest extends TestCase
{
    use RefreshDatabase;

    private Mahasiswa $mahasiswa;

    private JenisBarang $jenisA;

    private JenisBarang $jenisB;

    private Kategori $kategori;

    private Satuan $satuan;

    private Laboratorium $lab;

    private int $kodeSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->jenisA = JenisBarang::create(['nama_jenis' => 'Alat', 'wajib_dikembalikan' => true]);
        $this->jenisB = JenisBarang::create(['nama_jenis' => 'Bahan', 'wajib_dikembalikan' => false]);
        $this->kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $this->satuan = Satuan::create(['nama_satuan' => 'pcs']);
        $this->lab = Laboratorium::create(['nama_lab' => 'Embedded System']);

        $this->mahasiswa = $this->buatUser('70000001', 'User Lengkap');
        $this->actingAs($this->mahasiswa, 'mahasiswa');
    }

    private function buatUser(string $nim, string $nama, bool $lengkap = true): Mahasiswa
    {
        return Mahasiswa::create([
            'identifier' => $nim,
            'nama_lengkap' => $nama,
            'prodi' => 'TI',
            'email' => "{$nim}@example.com",
            'password' => Hash::make('password'),
            'no_hp' => $lengkap ? '081234567890' : null,
            'alamat' => $lengkap ? 'Jalan Contoh No. 1' : null,
        ]);
    }

    private function buatBarang(string $nama, ?JenisBarang $jenis = null): Barang
    {
        $this->kodeSeq++;

        return Barang::create([
            'kode_barang' => sprintf('BRG-%04d', $this->kodeSeq),
            'nama_barang' => $nama,
            'stok' => 5,
            'jenis_id' => ($jenis ?? $this->jenisA)->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $this->lab->id,
        ]);
    }

    public function test_alat_bahan_tetap_dapat_diakses_bila_profil_belum_lengkap(): void
    {
        $this->actingAs($this->buatUser('70000002', 'Belum Lengkap', false), 'mahasiswa');

        $this->get('/mahasiswa/alat-bahan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('User/AlatBahan/Main/index'));
    }

    public function test_pengajuan_boleh_lebih_dari_tiga_barang(): void
    {
        $items = [];

        foreach (range(1, 4) as $i) {
            $item = $this->buatBarang("Alat {$i}");
            $items[] = ['barang_id' => $item->id, 'jumlah' => 1];
        }

        $this->post('/mahasiswa/keranjang/ajukan', [
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_rencana_kembali' => now()->toDateString(),
            'catatan' => 'Keperluan pengujian tanpa batas barang.',
            'items' => $items,
        ])->assertRedirect(route('mahasiswa.riwayat'));

        $this->assertDatabaseCount('peminjamans', 1);
        $this->assertDatabaseCount('peminjaman_details', 4);
    }

    public function test_keperluan_wajib_diisi_saat_mengajukan(): void
    {
        $barang = $this->buatBarang('Alat Tanpa Keperluan');

        $this->post('/mahasiswa/keranjang/ajukan', [
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_rencana_kembali' => now()->toDateString(),
            'items' => [['barang_id' => $barang->id, 'jumlah' => 1]],
        ])->assertSessionHasErrors('catatan');

        $this->assertDatabaseCount('peminjamans', 0);
    }

    public function test_keperluan_hanya_spasi_ditolak(): void
    {
        $barang = $this->buatBarang('Alat Keperluan Spasi');

        $this->post('/mahasiswa/keranjang/ajukan', [
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_rencana_kembali' => now()->toDateString(),
            'catatan' => '   ',
            'items' => [['barang_id' => $barang->id, 'jumlah' => 1]],
        ])->assertSessionHasErrors('catatan');

        $this->assertDatabaseCount('peminjamans', 0);
    }

    public function test_alat_bahan_dipaginasi_18_per_halaman(): void
    {
        foreach (range(1, 20) as $i) {
            $this->buatBarang("Alat {$i}");
        }

        $this->get('/mahasiswa/alat-bahan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/AlatBahan/Main/index')
                ->has('barangs', 18)
                ->where('barangMeta.current_page', 1)
                ->where('barangMeta.last_page', 2)
                ->where('barangMeta.total', 20)
                ->where('barangMeta.per_page', 18));

        $this->get('/mahasiswa/alat-bahan?page=2')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/AlatBahan/Main/index')
                ->has('barangs', 2)
                ->where('barangMeta.current_page', 2));
    }

    public function test_alat_bahan_q_dan_filter_jenis(): void
    {
        $this->buatBarang('Multimeter Fluke');
        $this->buatBarang('Multimeter Sanwa');
        foreach (range(1, 3) as $i) {
            $this->buatBarang("Kabel {$i}", $this->jenisB);
        }

        $this->get('/mahasiswa/alat-bahan?q=multimeter')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/AlatBahan/Main/index')
                ->has('barangs', 2)
                ->where('barangMeta.total', 2));

        $this->get("/mahasiswa/alat-bahan?jenis[]={$this->jenisB->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/AlatBahan/Main/index')
                ->has('barangs', 3)
                ->where('barangMeta.total', 3));
    }

    public function test_filter_groups_berisi_jenis_dan_kategori(): void
    {
        $this->buatBarang('Alat Ada', $this->jenisA);
        $this->buatBarang('Bahan Ada', $this->jenisB);

        $this->get('/mahasiswa/alat-bahan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/AlatBahan/Main/index')
                ->where('filterGroups.0.key', 'jenis')
                ->where('filterGroups.0.title', 'Jenis')
                ->has('filterGroups.0.options', 2)
                ->where('filterGroups.1.key', 'kategori')
                ->where('filterGroups.1.title', 'Kategori')
                ->has('filterGroups.1.options', 1)
                ->where('filterGroups.0.options.0.label', 'Alat'));
    }

    public function test_jumlah_barang_total_tidak_ikut_filter(): void
    {
        foreach (range(1, 8) as $i) {
            $this->buatBarang("Alat {$i}", $this->jenisA);
        }
        foreach (range(1, 6) as $i) {
            $this->buatBarang("Bahan {$i}", $this->jenisB);
        }

        $this->get("/mahasiswa/alat-bahan?jenis[]={$this->jenisA->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/AlatBahan/Main/index')
                ->has('barangs', 8)
                ->where('barangMeta.total', 8)
                ->where('jumlahBarang', 14));
    }

    public function test_riwayat_dipaginasi_10_per_halaman(): void
    {
        foreach (range(1, 12) as $i) {
            Peminjaman::create([
                'user_type' => 'mahasiswa',
                'user_id' => $this->mahasiswa->id,
                'tujuan' => 'praktikum',
                'tanggal_pinjam' => '2026-03-01',
                'tanggal_rencana_kembali' => '2026-03-02',
                'status' => 'menunggu',
            ]);
        }

        $this->get('/mahasiswa/riwayat-pinjaman')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/RiwayatPinjaman/Main/index')
                ->has('peminjamans', 10)
                ->where('riwayatMeta.current_page', 1)
                ->where('riwayatMeta.last_page', 2)
                ->where('riwayatMeta.total', 12)
                ->where('riwayatMeta.per_page', 10));

        $this->get('/mahasiswa/riwayat-pinjaman?page=2')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/RiwayatPinjaman/Main/index')
                ->has('peminjamans', 2));
    }

    public function test_riwayat_hanya_menampilkan_data_sendiri(): void
    {
        $lain = $this->buatUser('70000003', 'User Lain');

        foreach (range(1, 3) as $i) {
            Peminjaman::create([
                'user_type' => 'mahasiswa',
                'user_id' => $this->mahasiswa->id,
                'tujuan' => 'praktikum',
                'tanggal_pinjam' => '2026-03-01',
                'tanggal_rencana_kembali' => '2026-03-02',
                'status' => 'selesai',
            ]);
        }
        foreach (range(1, 5) as $i) {
            Peminjaman::create([
                'user_type' => 'mahasiswa',
                'user_id' => $lain->id,
                'tujuan' => 'praktikum',
                'tanggal_pinjam' => '2026-03-01',
                'tanggal_rencana_kembali' => '2026-03-02',
                'status' => 'selesai',
            ]);
        }

        $this->get('/mahasiswa/riwayat-pinjaman')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/RiwayatPinjaman/Main/index')
                ->has('peminjamans', 3)
                ->where('riwayatMeta.total', 3));
    }

    public function test_alat_bahan_mengirim_flag_surat_bebas_lab(): void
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
                'nama_lengkap' => 'User Lengkap',
                'identifier' => '70000001',
                'alamat' => 'Jalan Contoh No. 1',
                'no_hp' => '081234567890',
            ],
        ]);

        $this->get('/mahasiswa/alat-bahan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/AlatBahan/Main/index')
                ->where('hasSurat', true));
    }
}
