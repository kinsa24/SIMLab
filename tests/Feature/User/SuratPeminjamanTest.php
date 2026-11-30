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
use App\Services\FormulirPeminjamanPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuratPeminjamanTest extends TestCase
{
    use RefreshDatabase;

    private ?Barang $barang = null;

    private function makeUser(string $identifier = '99999999'): Mahasiswa
    {
        return Mahasiswa::create([
            'identifier' => $identifier,
            'nama_lengkap' => 'Test Mhs',
            'prodi' => 'TI',
            'email' => $identifier.'@example.com',
            'password' => Hash::make('password'),
        ]);
    }

    private function makePeminjaman(Mahasiswa $user): Peminjaman
    {
        if ($this->barang === null) {
            $lab = Laboratorium::create(['nama_lab' => 'Embedded System']);
            $jenis = JenisBarang::create(['nama_jenis' => 'Alat', 'wajib_dikembalikan' => true]);
            $kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
            $satuan = Satuan::create(['nama_satuan' => 'pcs']);

            $this->barang = Barang::create([
                'kode_barang' => 'BRG-0001',
                'nama_barang' => 'Multimeter',
                'stok' => 3,
                'jenis_id' => $jenis->id,
                'kategori_id' => $kategori->id,
                'satuan_id' => $satuan->id,
                'laboratorium_id' => $lab->id,
            ]);
        }

        $peminjaman = Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $user->id,
            'tujuan' => 'penelitian',
            'tanggal_pinjam' => '2026-03-01',
            'tanggal_rencana_kembali' => '2026-03-02',
            'status' => 'disetujui',
        ]);

        PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $this->barang->id,
            'jumlah' => 1,
            'status' => 'menunggu',
        ]);

        return $peminjaman;
    }

    public function test_user_tidak_lagi_bisa_mengunduh_formulir_dari_halaman_riwayat(): void
    {
        $user = $this->makeUser();
        $peminjaman = $this->makePeminjaman($user);

        // Route unduhan user sudah dihapus; formulir hanya untuk admin.
        $this->actingAs($user, 'mahasiswa')
            ->get("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/surat")
            ->assertNotFound();
    }

    public function test_formulir_banyak_barang_menjadi_beberapa_halaman(): void
    {
        $user = $this->makeUser();
        $peminjaman = $this->makePeminjaman($user);

        for ($i = 0; $i < 40; $i++) {
            PeminjamanDetail::create([
                'peminjaman_id' => $peminjaman->id,
                'barang_id' => $this->barang->id,
                'jumlah' => 1,
                'status' => 'menunggu',
            ]);
        }

        $pdf = app(FormulirPeminjamanPdf::class)->make($peminjaman->fresh('details'));
        $content = $pdf->output();

        $pages = substr_count($content, '/Type /Page') - substr_count($content, '/Type /Pages');

        $this->assertGreaterThan(1, $pages);
    }
}
