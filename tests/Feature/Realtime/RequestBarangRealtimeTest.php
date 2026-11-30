<?php

namespace Tests\Feature\Realtime;

use App\Events\TransactionsUpdated;
use App\Models\Admin\Admin;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\RequestBarang;
use App\Models\Mahasiswa;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Perubahan status Request Barang dikirim lewat DB::afterCommit, sehingga test
 * ini memakai DatabaseMigrations: tanpa transaksi pembungkus test, callback
 * afterCommit langsung tereksekusi dan Event::fake bisa mengklaimnya.
 */
class RequestBarangRealtimeTest extends TestCase
{
    use DatabaseMigrations;

    /**
     * Migrasi ulang tiap test tanpa rollback di akhir. `migrate:fresh` sudah
     * dijalankan di setiap setUp, jadi rollback tidak diperlukan dan justru
     * bisa gagal di SQLite untuk sebagian migration proyek ini. Karena tidak
     * ada transaksi pembungkus test, callback DB::afterCommit tetap dieksekusi.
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

    private Mahasiswa $pengaju;

    private JenisBarang $jenis;

    protected function setUp(): void
    {
        parent::setUp();

        $this->jenis = JenisBarang::create([
            'nama_jenis' => 'Sensor',
            'wajib_dikembalikan' => true,
        ]);

        $this->admin = Admin::create([
            'nip' => '90000101',
            'nama_lengkap' => 'Admin Request Realtime',
            'email' => 'adminreqrealtime@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->pengaju = Mahasiswa::create([
            'identifier' => '71000101',
            'nama_lengkap' => 'Pengaju Realtime',
            'prodi' => 'TI',
            'email' => 'pengajurealtime@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($this->admin, 'admin');
    }

    private function buatRequest(): RequestBarang
    {
        return RequestBarang::create([
            'user_type' => 'mahasiswa',
            'user_id' => $this->pengaju->id,
            'jenis_id' => $this->jenis->id,
            'nama_barang' => 'Sensor Suhu DHT22',
            'jumlah' => 1,
            'kebutuhan' => 'penelitian',
            'status' => 'menunggu',
        ]);
    }

    public function test_tandai_tersedia_memancarkan_transaksi_updated(): void
    {
        $request = $this->buatRequest();

        Event::fake([TransactionsUpdated::class]);

        $this->post(route('request-barang.tersedia', $request->id), ['catatan_admin' => 'Sudah ada'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        Event::assertDispatched(TransactionsUpdated::class, function (TransactionsUpdated $event): bool {
            $channels = collect($event->broadcastOn())
                ->map(fn ($channel): string => $channel->name)
                ->values()
                ->all();

            return $event->model === 'RequestBarang'
                && $event->action === 'updated'
                && $channels === ['private-admin.transactions'];
        });
    }
}
