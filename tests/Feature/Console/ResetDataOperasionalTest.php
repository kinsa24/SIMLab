<?php

namespace Tests\Feature\Console;

use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\Pengadaan;
use App\Models\Admin\Satuan;
use App\Models\Admin\StokOpname;
use App\Models\Admin\StokOpnameKegiatan;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResetDataOperasionalTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private JenisBarang $jenis;

    private Kategori $kategori;

    private Satuan $satuan;

    private Laboratorium $lab;

    private Barang $barang;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->admin = Admin::create([
            'nip' => '90000901',
            'nama_lengkap' => 'Admin Reset Data',
            'email' => 'admin-reset@example.com',
            'password' => Hash::make('password'),
        ]);

        Mahasiswa::create([
            'identifier' => '1234567890',
            'nama_lengkap' => 'Mahasiswa Uji',
            'email' => 'mahasiswa-uji@example.com',
            'password' => 'password',
        ]);

        $this->jenis = JenisBarang::create([
            'nama_jenis' => 'Alat',
            'wajib_dikembalikan' => true,
        ]);
        $this->kategori = Kategori::create([
            'nama_kategori' => 'Umum',
            'kode_prefix' => 'UM',
        ]);
        $this->satuan = Satuan::create(['nama_satuan' => 'pcs']);
        $this->lab = Laboratorium::create(['nama_lab' => 'Embedded System']);

        $this->barang = Barang::create([
            'kode_barang' => 'BRG-RESET-01',
            'nama_barang' => 'Arduino Uno',
            'stok' => 5,
            'jenis_id' => $this->jenis->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $this->lab->id,
            'gambar' => 'barang/arduino.jpg',
        ]);

        Storage::disk('public')->put('barang/arduino.jpg', 'isi-gambar');

        $pengadaan = Pengadaan::create([
            'tanggal' => now(),
            'periode' => '2026-11',
            'sumber' => 'Hibah',
            'admin_id' => $this->admin->id,
        ]);

        DB::table('barang_masuks')->insert([
            'pengadaan_id' => $pengadaan->id,
            'barang_id' => $this->barang->id,
            'jumlah' => 5,
            'keterangan' => 'Contoh',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $kegiatan = StokOpnameKegiatan::create([
            'nama' => 'Hibah 2026-11',
            'sumber' => 'Hibah',
            'periode' => '2026-11',
            'tanggal' => now(),
            'admin_id' => $this->admin->id,
        ]);

        $opname = StokOpname::create([
            'kegiatan_id' => $kegiatan->id,
            'tanggal_opname' => now(),
            'status' => 'berjalan',
            'laboratorium_id' => $this->lab->id,
            'admin_id' => $this->admin->id,
        ]);

        DB::table('stok_opname_items')->insert([
            'stok_opname_id' => $opname->id,
            'barang_id' => $this->barang->id,
            'stok_sistem' => 5,
            'terpinjam' => 0,
            'stok_fisik' => 5,
            'keterangan' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $peminjaman = Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => Mahasiswa::query()->value('id'),
            'tujuan' => 'Praktikum',
            'tanggal_pinjam' => '2026-11-14',
            'tanggal_rencana_kembali' => '2026-11-21',
            'status' => 'dipinjam',
            'admin_id' => $this->admin->id,
        ]);

        DB::table('peminjaman_details')->insert([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $this->barang->id,
            'jumlah' => 1,
            'status' => 'dipinjam',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Permintaan barang ikut dihapus karena termasuk data operasional.
        DB::table('request_barangs')->insert([
            'user_type' => 'mahasiswa',
            'user_id' => Mahasiswa::query()->value('id'),
            'jenis_id' => $this->jenis->id,
            'nama_barang' => 'Sensor Uji',
            'nama_normal' => 'sensor uji',
            'jumlah' => 2,
            'kebutuhan' => 'Praktikum',
            'status' => 'menunggu',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Register aset tetap harus tetap utuh setelah reset.
        DB::table('inventaris')->insert([
            'nama_barang' => 'Osiloskop',
            'tahun_perolehan' => 2024,
            'jumlah' => 1,
            'laboratorium_id' => $this->lab->id,
            'kondisi' => 'B',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Surat yang sudah terbit tidak ikut dihapus oleh command ini.
        DB::table('surat_signatures')->insert([
            'token' => 'token-uji-reset',
            'jenis_surat' => 'surat_bebas_laboratorium',
            'penandatangan_nama' => 'Kepala Lab',
            'penandatangan_jabatan' => 'Kepala',
            'penandatangan_nip' => '1987654321',
            'tanggal_terbit' => '2026-11-14',
            'perihal' => 'Surat uji',
            'detail' => json_encode(['keterangan' => 'uji']),
            'status' => 'valid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_perintah_menghapus_data_operasional_dan_gambar_barang(): void
    {
        $this->artisan('simlab:reset-data', ['--force' => true])
            ->assertSuccessful();

        foreach ([
            'peminjaman_details',
            'peminjamans',
            'stok_opname_items',
            'stok_opnames',
            'stok_opname_kegiatans',
            'stok_bekas',
            'barang_masuks',
            'pengadaans',
            'request_barangs',
            'barangs',
        ] as $tabel) {
            $this->assertDatabaseCount($tabel, 0);
        }

        // Master data dan akun tetap utuh.
        $this->assertDatabaseHas('admins', ['id' => $this->admin->id]);
        $this->assertDatabaseCount('mahasiswas', 1);
        $this->assertDatabaseHas('jenis_barangs', ['id' => $this->jenis->id]);
        $this->assertDatabaseHas('kategoris', ['id' => $this->kategori->id]);
        $this->assertDatabaseHas('satuans', ['id' => $this->satuan->id]);
        $this->assertDatabaseHas('laboratoriums', ['id' => $this->lab->id]);
        $this->assertDatabaseHas('surat_signatures', ['token' => 'token-uji-reset']);
        $this->assertDatabaseCount('inventaris', 1);

        Storage::disk('public')->assertMissing('barang/arduino.jpg');
        Storage::disk('public')->assertDirectoryEmpty('barang');
    }

    public function test_opsi_keep_gambar_mempertahankan_file_gambar(): void
    {
        $this->artisan('simlab:reset-data', ['--force' => true, '--keep-gambar' => true])
            ->assertSuccessful();

        $this->assertDatabaseCount('barangs', 0);
        Storage::disk('public')->assertExists('barang/arduino.jpg');
    }

    public function test_konfirmasi_salah_membatalkan_penghapusan(): void
    {
        $this->artisan('simlab:reset-data')
            ->expectsQuestion('Ketik HAPUS untuk melanjutkan', 'tidak')
            ->assertSuccessful();

        $this->assertDatabaseCount('barangs', 1);
        $this->assertDatabaseCount('peminjamans', 1);
    }
}
