<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\PeminjamanDetail;
use App\Models\Admin\Satuan;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class PeminjamanConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Mahasiswa $mahasiswa;

    private JenisBarang $jenis;

    private Kategori $kategori;

    private Satuan $satuan;

    private Laboratorium $laboratorium;

    private int $kodeSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '90000005',
            'nama_lengkap' => 'Test Admin Concurrency',
            'email' => 'adminconcurrency@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->mahasiswa = Mahasiswa::create([
            'identifier' => '80000010',
            'nama_lengkap' => 'User Concurrency',
            'prodi' => 'TI',
            'email' => '80000010@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->jenis = JenisBarang::create(['nama_jenis' => 'Alat']);
        $this->kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $this->satuan = Satuan::create(['nama_satuan' => 'pcs']);
        $this->laboratorium = Laboratorium::create(['nama_lab' => 'Test Lab']);

        // Bersihkan kuota throttle agar tidak mencemari tes lain.
        RateLimiter::clear('transaksi-peminjaman:admin:'.$this->admin->getKey());

        $this->actingAs($this->admin, 'admin');
    }

    private function adminKedua(): Admin
    {
        return Admin::create([
            'nip' => '90000006',
            'nama_lengkap' => 'Test Admin Kedua',
            'email' => 'adminconcurrency2@example.com',
            'password' => Hash::make('password'),
        ]);
    }

    private function buatBarang(string $nama, int $stok): Barang
    {
        $this->kodeSeq++;

        return Barang::create([
            'kode_barang' => sprintf('BRG-C%04d', $this->kodeSeq),
            'nama_barang' => $nama,
            'stok' => $stok,
            'jenis_id' => $this->jenis->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $this->laboratorium->id,
        ]);
    }

    private function buatPeminjaman(string $status = 'menunggu'): Peminjaman
    {
        return Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $this->mahasiswa->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => today()->toDateString(),
            'tanggal_rencana_kembali' => today()->toDateString(),
            'status' => $status,
        ]);
    }

    public function test_approve_ditolak_kedua_kali_dan_admin_pertama_menang(): void
    {
        $peminjaman = $this->buatPeminjaman('menunggu');

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        $peminjaman->refresh();
        $this->assertSame('disetujui', $peminjaman->status);
        $this->assertSame($this->admin->id, $peminjaman->admin_id);

        // Admin kedua mencoba approve ulang — klaim gagal (0 baris).
        $this->actingAs($this->adminKedua(), 'admin');

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('error', 'Pengajuan sudah diproses sebelumnya.');

        $peminjaman->refresh();
        $this->assertSame('disetujui', $peminjaman->status);
        $this->assertSame($this->admin->id, $peminjaman->admin_id);
    }

    public function test_reject_ditolak_kedua_kali_dan_catatan_pertama_menang(): void
    {
        $peminjaman = $this->buatPeminjaman('menunggu');

        $this->post("/admin/peminjaman/{$peminjaman->id}/reject", [
            'catatan_penolakan' => 'Berkas pertama belum lengkap.',
        ])->assertSessionHas('success');

        $peminjaman->refresh();
        $this->assertSame('ditolak', $peminjaman->status);
        $this->assertSame('Berkas pertama belum lengkap.', $peminjaman->catatan_penolakan);

        $this->actingAs($this->adminKedua(), 'admin');

        $this->post("/admin/peminjaman/{$peminjaman->id}/reject", [
            'catatan_penolakan' => 'Alasan kedua.',
        ])->assertSessionHas('error', 'Pengajuan sudah diproses sebelumnya.');

        $peminjaman->refresh();
        $this->assertSame('ditolak', $peminjaman->status);
        $this->assertSame('Berkas pertama belum lengkap.', $peminjaman->catatan_penolakan);
        $this->assertSame($this->admin->id, $peminjaman->admin_id);
    }

    public function test_reject_setelah_approve_ditolak_dan_status_tidak_berubah(): void
    {
        $peminjaman = $this->buatPeminjaman('menunggu');

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        $this->post("/admin/peminjaman/{$peminjaman->id}/reject", [
            'catatan_penolakan' => 'Terlambat.',
        ])->assertSessionHas('error', 'Pengajuan sudah diproses sebelumnya.');

        $peminjaman->refresh();
        $this->assertSame('disetujui', $peminjaman->status);
        $this->assertNull($peminjaman->catatan_penolakan);
    }

    public function test_updated_at_berubah_setelah_approve(): void
    {
        $peminjaman = $this->buatPeminjaman('menunggu');
        $lama = now()->subHour();

        DB::table('peminjamans')->where('id', $peminjaman->id)
            ->update(['updated_at' => $lama]);

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        $peminjaman->refresh();
        $this->assertTrue($peminjaman->updated_at->greaterThan($lama));
    }

    public function test_updated_at_berubah_setelah_reject(): void
    {
        $peminjaman = $this->buatPeminjaman('menunggu');
        $lama = now()->subHour();

        DB::table('peminjamans')->where('id', $peminjaman->id)
            ->update(['updated_at' => $lama]);

        $this->post("/admin/peminjaman/{$peminjaman->id}/reject", [
            'catatan_penolakan' => 'Ditolak.',
        ])->assertSessionHas('success');

        $peminjaman->refresh();
        $this->assertTrue($peminjaman->updated_at->greaterThan($lama));
    }

    public function test_serahkan_ditolak_kedua_kali_dan_stok_berkurang_satu_kali(): void
    {
        $barang = $this->buatBarang('Oscilloscope', 10);
        $peminjaman = $this->buatPeminjaman('disetujui');

        PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $barang->id,
            'jumlah' => 3,
            'status' => 'menunggu',
        ]);

        // Serahkan pertama — sukses, stok 10 → 7.
        $this->post("/admin/peminjaman/{$peminjaman->id}/serahkan")
            ->assertSessionHas('success');

        $this->assertSame(7, $barang->refresh()->stok);

        // Serahkan kedua — tidak ada item menunggu, stok tetap 7.
        $this->post("/admin/peminjaman/{$peminjaman->id}/serahkan")
            ->assertSessionHas('error', 'Tidak ada item yang menunggu untuk diserahkan.');

        $this->assertSame(7, $barang->refresh()->stok);
    }

    public function test_serahkan_stok_tidak_mencukupi_error_dan_stok_tidak_berubah(): void
    {
        $barang = $this->buatBarang('Oscilloscope', 2);
        $peminjaman = $this->buatPeminjaman('disetujui');

        PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $barang->id,
            'jumlah' => 5,
            'status' => 'menunggu',
        ]);

        $this->post("/admin/peminjaman/{$peminjaman->id}/serahkan")
            ->assertSessionHas('error', 'Stok Oscilloscope tidak mencukupi (tersedia 2, dibutuhkan 5).');

        // Stok tidak berubah dan tidak pernah negatif; detail tetap menunggu.
        $this->assertSame(2, $barang->refresh()->stok);
        $this->assertSame(
            'menunggu',
            PeminjamanDetail::where('peminjaman_id', $peminjaman->id)->first()->status
        );
    }

    public function test_kembalikan_ditolak_kedua_kali_dan_stok_bekas_naik_satu_kali(): void
    {
        $barang = $this->buatBarang('Oscilloscope', 5);
        $peminjaman = $this->buatPeminjaman('dipinjam');

        $detail = PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $barang->id,
            'jumlah' => 3,
            'status' => 'menunggu_pengembalian',
            'tanggal_serah' => '2026-03-05',
        ]);

        $payload = [
            'items' => [[
                'detail_id' => $detail->id,
                'jumlah_baik' => 3,
                'jumlah_rusak' => 0,
            ]],
        ];

        // Kembalikan pertama — sukses, unit baik masuk stok bekas 0 → 3.
        $this->post("/admin/pengembalian/{$peminjaman->id}/kembalikan", $payload)
            ->assertSessionHas('success');

        $this->assertSame(5, $barang->refresh()->stok);
        $this->assertSame(3, (int) $barang->fresh()->stokBekas()->sum('jumlah'));

        // Kembalikan kedua — ditolak validasi PengembalianRequest (status sudah
        // berubah), stok bekas tetap 3. (Pada skenario bersamaan, klaim atomik
        // di dalam transaksi yang menjamin stok hanya naik satu kali.)
        $this->post("/admin/pengembalian/{$peminjaman->id}/kembalikan", $payload)
            ->assertSessionHasErrors('items');

        $this->assertSame(5, $barang->refresh()->stok);
        $this->assertSame(3, (int) $barang->fresh()->stokBekas()->sum('jumlah'));
    }

    public function test_ajukan_pengembalian_ditolak_kedua_kali_dan_status_tidak_berubah(): void
    {
        $barang = $this->buatBarang('Oscilloscope', 10);
        $peminjaman = $this->buatPeminjaman('dipinjam');

        PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $barang->id,
            'jumlah' => 3,
            'status' => 'dipinjam',
            'tanggal_serah' => '2026-03-05',
        ]);

        $this->actingAs($this->mahasiswa, 'mahasiswa');

        // Ajukan pertama — sukses.
        $this->post("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/ajukan-pengembalian")
            ->assertSessionHas('success');

        $this->assertSame('menunggu_pengembalian', $peminjaman->refresh()->status);

        // Ajukan kedua — klaim header gagal (status sudah berubah).
        $this->post("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/ajukan-pengembalian")
            ->assertSessionHasErrors('items');

        $this->assertSame('menunggu_pengembalian', $peminjaman->refresh()->status);
        $this->assertSame(
            'menunggu_pengembalian',
            PeminjamanDetail::where('peminjaman_id', $peminjaman->id)->first()->status
        );
    }

    public function test_ajukan_pengembalian_updated_at_header_berubah(): void
    {
        $barang = $this->buatBarang('Oscilloscope', 10);
        $peminjaman = $this->buatPeminjaman('dipinjam');
        $lama = now()->subHour();

        PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $barang->id,
            'jumlah' => 3,
            'status' => 'dipinjam',
            'tanggal_serah' => '2026-03-05',
        ]);

        DB::table('peminjamans')->where('id', $peminjaman->id)
            ->update(['updated_at' => $lama]);

        $this->actingAs($this->mahasiswa, 'mahasiswa');

        $this->post("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/ajukan-pengembalian")
            ->assertSessionHas('success');

        $peminjaman->refresh();
        $this->assertTrue($peminjaman->updated_at->greaterThan($lama));
    }

    public function test_ajukan_pengembalian_status_tidak_berubah_bila_klaim_gagal(): void
    {
        // Status "menunggu" tidak lolos klaim header (whereIn disetujui/dipinjam).
        $barang = $this->buatBarang('Oscilloscope', 10);
        $peminjaman = $this->buatPeminjaman('menunggu');

        PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $barang->id,
            'jumlah' => 3,
            'status' => 'dipinjam',
            'tanggal_serah' => '2026-03-05',
        ]);

        $this->actingAs($this->mahasiswa, 'mahasiswa');

        $this->post("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/ajukan-pengembalian")
            ->assertSessionHasErrors('items');

        $this->assertSame('menunggu', $peminjaman->refresh()->status);
        $this->assertSame(
            'dipinjam',
            PeminjamanDetail::where('peminjaman_id', $peminjaman->id)->first()->status
        );
    }

    public function test_batal_setelah_approve_ditolak_dan_status_tetap_disetujui(): void
    {
        $peminjaman = $this->buatPeminjaman('menunggu');

        // Admin menyetujui lebih dulu.
        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        // Peminjam mencoba membatalkan — klaim header gagal.
        $this->actingAs($this->mahasiswa, 'mahasiswa')
            ->post("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/batalkan")
            ->assertSessionHasErrors('pembatalan');

        $this->assertSame('disetujui', $peminjaman->refresh()->status);
    }

    public function test_approve_setelah_batal_ditolak_dan_status_tetap_dibatalkan(): void
    {
        $peminjaman = $this->buatPeminjaman('menunggu');

        // Peminjam membatalkan lebih dulu.
        $this->actingAs($this->mahasiswa, 'mahasiswa')
            ->post("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/batalkan")
            ->assertSessionHas('success');

        // Admin mencoba menyetujui — klaim header gagal.
        $this->actingAs($this->admin, 'admin')
            ->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('error', 'Pengajuan sudah diproses sebelumnya.');

        $this->assertSame('dibatalkan', $peminjaman->refresh()->status);
    }

    public function test_transaksi_peminjaman_dibatasi_30_per_menit(): void
    {
        $peminjaman = $this->buatPeminjaman('menunggu');

        // 30 request pertama diterima middleware (302 — boleh sukses atau
        // flash error, yang penting lolos throttle).
        for ($i = 0; $i < 30; $i++) {
            $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
                ->assertStatus(302);
        }

        // Request ke-31 diblokir throttle.
        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertStatus(429);
    }
}
