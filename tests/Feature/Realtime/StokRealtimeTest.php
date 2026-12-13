<?php

namespace Tests\Feature\Realtime;

use App\Events\StokUpdated;
use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\PeminjamanDetail;
use App\Models\Admin\Pengadaan;
use App\Models\Admin\Satuan;
use App\Models\Admin\StokOpnameKegiatan;
use App\Models\Mahasiswa;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * StokUpdated dikirim lewat DB::afterCommit, sehingga test ini memakai
 * DatabaseMigrations: tanpa transaksi pembungkus test, callback afterCommit
 * langsung tereksekusi dan Event::fake bisa mengklaimnya.
 */
class StokRealtimeTest extends TestCase
{
    use DatabaseMigrations;

    /**
     * Migrasi ulang tiap test tanpa rollback di akhir.
     *
     * `migrate:fresh` sudah dijalankan di setiap setUp, jadi rollback tidak
     * diperlukan. Rollback justru gagal di SQLite karena migration
     * `drop_nomor_pengadaan` menambahkan kolom NOT NULL tanpa default saat
     * dibalik. Karena tidak ada transaksi pembungkus test, callback
     * DB::afterCommit tetap benar-benar dieksekusi.
     */
    public function runDatabaseMigrations()
    {
        $this->artisan('migrate:fresh', $this->migrateFreshUsing());
        $this->app[Kernel::class]->setArtisan(null);

        $this->beforeApplicationDestroyed(function () {
            RefreshDatabaseState::$migrated = false;
        });
    }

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
            'nip' => '90000021',
            'nama_lengkap' => 'Admin Stok Realtime',
            'email' => 'adminstok@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->mahasiswa = Mahasiswa::create([
            'identifier' => '220209502170',
            'nama_lengkap' => 'Peminjam Stok',
            'prodi' => 'Teknik Komputer',
            'email' => 'peminjamstok@example.com',
            'password' => Hash::make('password'),
            'is_active' => true,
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
        $this->laboratorium = Laboratorium::create(['nama_lab' => 'Test Lab Stok']);

        $this->actingAs($this->admin, 'admin');
    }

    private function buatBarang(string $nama, int $stok): Barang
    {
        $this->kodeSeq++;

        return Barang::create([
            'kode_barang' => sprintf('BRG-S%04d', $this->kodeSeq),
            'nama_barang' => $nama,
            'stok' => $stok,
            'jenis_id' => $this->jenis->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $this->laboratorium->id,
        ]);
    }

    private function buatPeminjaman(string $status): Peminjaman
    {
        return Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $this->mahasiswa->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => '2026-03-01',
            'tanggal_rencana_kembali' => '2026-03-02',
            'status' => $status,
        ]);
    }

    private function namaChannel(object $event): array
    {
        return collect($event->broadcastOn())
            ->map(fn ($channel): string => $channel->name)
            ->values()
            ->all();
    }

    public function test_serahkan_mengirim_stok_updated_setelah_commit(): void
    {
        $barang = $this->buatBarang('Oscilloscope', 10);
        $peminjaman = $this->buatPeminjaman('disetujui');

        PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $barang->id,
            'jumlah' => 3,
            'status' => 'menunggu',
        ]);

        Event::fake([StokUpdated::class]);

        $this->post("/admin/peminjaman/{$peminjaman->id}/serahkan")
            ->assertSessionHas('success');

        // Stok sudah tersimpan sebelum event diklaim (afterCommit).
        $this->assertSame(7, $barang->refresh()->stok);

        Event::assertDispatched(StokUpdated::class, function (StokUpdated $event) use ($barang): bool {
            return $this->namaChannel($event) === ['private-stok']
                && $event->broadcastAs() === 'stok.updated'
                && $event->broadcastWith() === [[
                    'id' => (int) $barang->id,
                    'stok_tersedia' => 7,
                    'terpinjam' => 3,
                    'dipesan' => 0,
                    'stok_bekas' => 0,
                    'dipesan_bekas' => 0,
                ]];
        });
    }

    public function test_stok_updated_tidak_dikirim_saat_transaksi_rollback(): void
    {
        $barang = $this->buatBarang('Oscilloscope', 2);
        $peminjaman = $this->buatPeminjaman('disetujui');

        PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $barang->id,
            'jumlah' => 5,
            'status' => 'menunggu',
        ]);

        Event::fake([StokUpdated::class]);

        $this->post("/admin/peminjaman/{$peminjaman->id}/serahkan")
            ->assertSessionHas('error');

        $this->assertSame(2, $barang->refresh()->stok);

        Event::assertNotDispatched(StokUpdated::class);
    }

    public function test_pengembalian_mengirim_stok_updated_dengan_terpinjam_terbaru(): void
    {
        $barang = $this->buatBarang('Oscilloscope', 5);
        $peminjaman = $this->buatPeminjaman('dipinjam');

        $detail = PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $barang->id,
            'jumlah' => 2,
            'status' => 'menunggu_pengembalian',
            'tanggal_serah' => '2026-03-05',
        ]);

        Event::fake([StokUpdated::class]);

        $this->post("/admin/pengembalian/{$peminjaman->id}/kembalikan", [
            'items' => [[
                'detail_id' => $detail->id,
                'jumlah_baik' => 2,
                'jumlah_rusak' => 0,
            ]],
        ])->assertSessionHas('success');

        // Pengembalian alat tidak menambah stok baru; unit baik masuk bekas.
        $this->assertSame(5, $barang->refresh()->stok);

        Event::assertDispatched(StokUpdated::class, function (StokUpdated $event) use ($barang): bool {
            return $this->namaChannel($event) === ['private-stok']
                && $event->broadcastWith() === [[
                    'id' => (int) $barang->id,
                    'stok_tersedia' => 5,
                    'terpinjam' => 0,
                    'dipesan' => 0,
                    'stok_bekas' => 2,
                    'dipesan_bekas' => 0,
                ]];
        });
    }

    public function test_pengadaan_selesai_mengirim_stok_updated_setelah_commit(): void
    {
        $barang = $this->buatBarang('Sensor', 5);

        Event::fake([StokUpdated::class]);

        $this->post(route('pengadaan.store'), [
            'tanggal' => '2026-03-10',
            'periode' => 'Maret 2026',
            'sumber' => 'PNBP',
            'status' => 'selesai',
            'items' => [
                ['barang_id' => $barang->id, 'jumlah' => 3],
            ],
        ])->assertRedirect(route('pengadaan.index'));

        $this->assertSame(8, $barang->refresh()->stok);

        Event::assertDispatched(StokUpdated::class, function (StokUpdated $event) use ($barang): bool {
            return $this->namaChannel($event) === ['private-stok']
                && $event->broadcastWith() === [[
                    'id' => (int) $barang->id,
                    'stok_tersedia' => 8,
                    'terpinjam' => 0,
                    'dipesan' => 0,
                    'stok_bekas' => 0,
                    'dipesan_bekas' => 0,
                ]];
        });
    }

    public function test_stok_opname_finalisasi_mengirim_stok_updated_setelah_commit(): void
    {
        $barang = $this->buatBarang('Sketchbook', 10);

        Pengadaan::create([
            'tanggal' => '2026-03-01',
            'periode' => 'Ganjil 2026/2027',
            'sumber' => 'PNPB',
            'status' => Pengadaan::STATUS_SELESAI,
            'admin_id' => $this->admin->id,
        ]);

        Event::fake([StokUpdated::class]);

        $response = $this->post('/admin/stok-opname', [
            'sumber' => 'PNPB',
            'periode' => 'Ganjil 2026/2027',
            'tanggal_opname' => '2026-03-11',
            'laboratorium_id' => $this->laboratorium->id,
            'finalize' => true,
            'items' => [[
                'barang_id' => $barang->id,
                'stok_fisik' => 7,
                'keterangan' => 'Selisih pemeriksaan',
            ]],
        ]);

        $response->assertRedirect(route('stok-opname.kegiatan', StokOpnameKegiatan::query()->latest('id')->firstOrFail()));

        $this->assertSame(7, $barang->refresh()->stok);

        Event::assertDispatched(StokUpdated::class, function (StokUpdated $event) use ($barang): bool {
            return $this->namaChannel($event) === ['private-stok']
                && $event->broadcastWith() === [[
                    'id' => (int) $barang->id,
                    'stok_tersedia' => 7,
                    'terpinjam' => 0,
                    'dipesan' => 0,
                    'stok_bekas' => 0,
                    'dipesan_bekas' => 0,
                ]];
        });
    }
}
