<?php

namespace Tests\Feature\Realtime;

use App\Events\PeminjamanStatusUpdated;
use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\PeminjamanDetail;
use App\Models\Admin\Satuan;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Event status peminjaman harus terarah ke channel privat peminjam saja.
 * Memakai DatabaseMigrations agar callback DB::afterCommit langsung berjalan.
 */
class PeminjamanStatusRealtimeTest extends TestCase
{
    use DatabaseMigrations;

    private Admin $admin;

    private Mahasiswa $peminjam;

    private JenisBarang $jenis;

    private Kategori $kategori;

    private Satuan $satuan;

    private Laboratorium $laboratorium;

    private int $kodeSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '90000022',
            'nama_lengkap' => 'Admin Status Realtime',
            'email' => 'adminstatus@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->peminjam = Mahasiswa::create([
            'identifier' => '220209502171',
            'nama_lengkap' => 'Peminjam Utama',
            'prodi' => 'Teknik Komputer',
            'email' => 'peminjamutama@example.com',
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
        $this->laboratorium = Laboratorium::create(['nama_lab' => 'Test Lab Status']);

        $this->actingAs($this->admin, 'admin');
    }

    private function buatBarang(int $stok = 10): Barang
    {
        $this->kodeSeq++;

        return Barang::create([
            'kode_barang' => sprintf('BRG-T%04d', $this->kodeSeq),
            'nama_barang' => 'Oscilloscope',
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
            'user_id' => $this->peminjam->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => today()->toDateString(),
            'tanggal_rencana_kembali' => today()->toDateString(),
            'status' => $status,
        ]);
    }

    private function namaChannel(PeminjamanStatusUpdated $event): array
    {
        return collect($event->broadcastOn())
            ->map(fn ($channel): string => $channel->name)
            ->values()
            ->all();
    }

    public function test_approve_hanya_mengirim_status_ke_channel_peminjam(): void
    {
        $peminjaman = $this->buatPeminjaman('menunggu');

        Event::fake([PeminjamanStatusUpdated::class]);

        $this->post("/admin/peminjaman/{$peminjaman->id}/approve")
            ->assertSessionHas('success');

        Event::assertDispatchedTimes(PeminjamanStatusUpdated::class, 1);

        Event::assertDispatched(
            PeminjamanStatusUpdated::class,
            function (PeminjamanStatusUpdated $event) use ($peminjaman): bool {
                return $this->namaChannel($event) === ['private-user.mahasiswa.'.$this->peminjam->id]
                    && $event->broadcastAs() === 'peminjaman.status.updated'
                    && $event->broadcastWith() === [
                        'peminjaman_id' => (int) $peminjaman->id,
                        'status' => 'disetujui',
                    ];
            },
        );
    }

    public function test_pengembalian_selesai_mengirim_status_ke_channel_peminjam(): void
    {
        $barang = $this->buatBarang(5);
        $peminjaman = $this->buatPeminjaman('dipinjam');

        $detail = PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $barang->id,
            'jumlah' => 2,
            'status' => 'menunggu_pengembalian',
            'tanggal_serah' => '2026-03-05',
        ]);

        Event::fake([PeminjamanStatusUpdated::class]);

        $this->post("/admin/pengembalian/{$peminjaman->id}/kembalikan", [
            'items' => [[
                'detail_id' => $detail->id,
                'jumlah_baik' => 2,
                'jumlah_rusak' => 0,
            ]],
        ])->assertSessionHas('success');

        Event::assertDispatched(
            PeminjamanStatusUpdated::class,
            function (PeminjamanStatusUpdated $event) use ($peminjaman): bool {
                return $this->namaChannel($event) === ['private-user.mahasiswa.'.$this->peminjam->id]
                    && $event->broadcastWith() === [
                        'peminjaman_id' => (int) $peminjaman->id,
                        'status' => 'selesai',
                    ];
            },
        );
    }
}
