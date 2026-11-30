<?php

namespace Tests\Feature\User;

use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\PeminjamanDetail;
use App\Models\Admin\Satuan;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PembatalanPeminjamanTest extends TestCase
{
    use RefreshDatabase;

    private Barang $barang;

    protected function setUp(): void
    {
        parent::setUp();

        $lab = Laboratorium::create(['nama_lab' => 'Embedded System']);
        $jenis = JenisBarang::create(['nama_jenis' => 'Alat', 'wajib_dikembalikan' => true]);
        $kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $satuan = Satuan::create(['nama_satuan' => 'pcs']);

        $this->barang = Barang::create([
            'kode_barang' => 'BRG-BATAL-01',
            'nama_barang' => 'Multimeter',
            'stok' => 5,
            'jenis_id' => $jenis->id,
            'kategori_id' => $kategori->id,
            'satuan_id' => $satuan->id,
            'laboratorium_id' => $lab->id,
        ]);
    }

    private function makeUser(
        string $identifier = '70000001',
        string $role = Mahasiswa::ROLE,
    ): Mahasiswa|Dosen {
        $data = [
            'identifier' => $identifier,
            'nama_lengkap' => 'User Batal '.$identifier,
            'email' => $identifier.'@example.com',
            'password' => Hash::make('password'),
        ];

        return $role === Dosen::ROLE
            ? Dosen::create($data)
            : Mahasiswa::create($data + ['prodi' => 'TI']);
    }

    private function makePeminjaman(Pengguna $user, string $status = 'menunggu'): Peminjaman
    {
        $peminjaman = Peminjaman::create([
            'user_type' => $user->getMorphClass(),
            'user_id' => $user->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => '2026-03-01',
            'tanggal_rencana_kembali' => '2026-03-02',
            'status' => $status,
        ]);

        PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $this->barang->id,
            'jumlah' => 2,
            'status' => 'menunggu',
        ]);

        return $peminjaman;
    }

    public function test_pemilik_bisa_membatalkan_pengajuan_menunggu(): void
    {
        $user = $this->makeUser();
        $peminjaman = $this->makePeminjaman($user);

        $this->actingAs($user, 'mahasiswa')
            ->post("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/batalkan")
            ->assertSessionHas('success', 'Pengajuan peminjaman dibatalkan.');

        $this->assertSame('dibatalkan', $peminjaman->refresh()->status);
        $this->assertSame(
            'dibatalkan',
            PeminjamanDetail::where('peminjaman_id', $peminjaman->id)->first()->status
        );
    }

    public function test_tidak_bisa_membatalkan_setelah_diverifikasi_atau_diproses(): void
    {
        $user = $this->makeUser();

        foreach (['disetujui', 'dipinjam', 'menunggu_pengembalian', 'selesai', 'ditolak'] as $status) {
            $peminjaman = $this->makePeminjaman($user, $status);

            $this->actingAs($user, 'mahasiswa')
                ->post("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/batalkan")
                ->assertSessionHasErrors('pembatalan');

            $this->assertSame($status, $peminjaman->refresh()->status);
        }
    }

    public function test_user_lain_tidak_bisa_membatalkan_pengajuan(): void
    {
        $pemilik = $this->makeUser('70000002');
        $lain = $this->makeUser('70000003');
        $peminjaman = $this->makePeminjaman($pemilik);

        $this->actingAs($lain, 'mahasiswa')
            ->post("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/batalkan")
            ->assertNotFound();

        $this->assertSame('menunggu', $peminjaman->refresh()->status);
    }

    public function test_dosen_bisa_membatalkan_pengajuan(): void
    {
        $dosen = $this->makeUser('70000004', Dosen::ROLE);
        $peminjaman = $this->makePeminjaman($dosen);

        $this->actingAs($dosen, 'dosen')
            ->post("/dosen/riwayat-pinjaman/{$peminjaman->id}/batalkan")
            ->assertSessionHas('success');

        $this->assertSame('dibatalkan', $peminjaman->refresh()->status);
    }

    public function test_pembatalan_kedua_kali_ditolak_dan_status_tetap(): void
    {
        $user = $this->makeUser();
        $peminjaman = $this->makePeminjaman($user);

        $this->actingAs($user, 'mahasiswa')
            ->post("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/batalkan")
            ->assertSessionHas('success');

        $this->actingAs($user, 'mahasiswa')
            ->post("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/batalkan")
            ->assertSessionHasErrors('pembatalan');

        $this->assertSame('dibatalkan', $peminjaman->refresh()->status);
    }

    public function test_stok_tidak_berubah_setelah_pembatalan(): void
    {
        $user = $this->makeUser();
        $peminjaman = $this->makePeminjaman($user);

        $stokAwal = $this->barang->stok;

        $this->actingAs($user, 'mahasiswa')
            ->post("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/batalkan")
            ->assertSessionHas('success');

        $this->assertSame($stokAwal, $this->barang->refresh()->stok);
    }
}
