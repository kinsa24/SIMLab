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
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardAktivitasTest extends TestCase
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

        Carbon::setTestNow(Carbon::parse('2026-03-15 12:00:00'));

        $this->admin = Admin::create([
            'nip' => '55555555',
            'nama_lengkap' => 'Test Admin',
            'email' => 'adminaktivitas@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->mahasiswa = Mahasiswa::create([
            'identifier' => '88888888',
            'nama_lengkap' => 'Budi Santoso',
            'prodi' => 'TI',
            'email' => 'aktivitas@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->jenis = JenisBarang::create(['nama_jenis' => 'Alat']);
        $this->kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $this->satuan = Satuan::create(['nama_satuan' => 'pcs']);
        $this->laboratorium = Laboratorium::create(['nama_lab' => 'Embedded System']);

        $this->actingAs($this->admin, 'admin');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buatBarang(string $nama): Barang
    {
        $this->kodeSeq++;

        return Barang::create([
            'kode_barang' => sprintf('BRG-%05d', $this->kodeSeq),
            'nama_barang' => $nama,
            'stok' => 10,
            'jenis_id' => $this->jenis->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $this->laboratorium->id,
        ]);
    }

    private function buatPeminjaman(array $barangNama, string $status = 'menunggu', ?Carbon $updatedAt = null, string $tujuan = 'praktikum'): Peminjaman
    {
        $peminjaman = Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $this->mahasiswa->id,
            'tujuan' => $tujuan,
            'tanggal_pinjam' => '2026-03-10',
            'tanggal_rencana_kembali' => '2026-03-12',
            'status' => $status,
        ]);

        foreach ($barangNama as $nama) {
            PeminjamanDetail::create([
                'peminjaman_id' => $peminjaman->id,
                'barang_id' => $this->buatBarang($nama)->id,
                'jumlah' => 1,
                'status' => $status,
            ]);
        }

        if ($updatedAt !== null) {
            $peminjaman->timestamps = false;
            $peminjaman->updated_at = $updatedAt;
            $peminjaman->save();
            $peminjaman->timestamps = true;
        }

        return $peminjaman;
    }

    /**
     * `aktivitas` adalah deferred prop: halaman awal tidak memuatnya. Tes
     * meminta prop itu lewat partial reload, persis seperti yang dilakukan
     * `<Deferred>` di browser.
     */
    private function dashboardDenganAktivitas()
    {
        return $this->get('/admin/dashboard');
    }

    public function test_satu_pengajuan_muncul_sekali_dengan_tahap_terkininya(): void
    {
        $this->buatPeminjaman(['Oscilloscope'], 'dipinjam');

        $this->dashboardDenganAktivitas()
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->loadDeferredProps(fn ($deferred) => $deferred
                    ->count('aktivitas', 1)
                    ->where('aktivitas.0.tahap', 'meminjam')
                    ->where('aktivitas.0.nama', 'Budi Santoso')
                    ->where('aktivitas.0.identifier', '88888888')
                    ->where('aktivitas.0.tujuan', 'praktikum')));
    }

    public function test_pemetaan_tahap_dari_status(): void
    {
        $this->buatPeminjaman(['A'], 'menunggu', Carbon::parse('2026-03-15 11:00:00'));
        $this->buatPeminjaman(['B'], 'disetujui', Carbon::parse('2026-03-15 10:00:00'));
        $this->buatPeminjaman(['C'], 'menunggu_pengembalian', Carbon::parse('2026-03-15 09:00:00'));
        $this->buatPeminjaman(['D'], 'selesai', Carbon::parse('2026-03-15 08:00:00'));

        $this->dashboardDenganAktivitas()
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->loadDeferredProps(fn ($deferred) => $deferred
                    ->where('aktivitas.0.tahap', 'mengajukan')
                    ->where('aktivitas.1.tahap', 'mengajukan')
                    ->where('aktivitas.2.tahap', 'pengembalian')
                    ->where('aktivitas.3.tahap', 'selesai')));
    }

    public function test_urutan_terbaru_di_atas(): void
    {
        $lama = $this->buatPeminjaman(['Lama'], 'selesai', Carbon::parse('2026-03-10 08:00:00'));
        $baru = $this->buatPeminjaman(['Baru'], 'dipinjam', Carbon::parse('2026-03-15 11:30:00'));

        $this->dashboardDenganAktivitas()
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->loadDeferredProps(fn ($deferred) => $deferred
                    ->where('aktivitas.0.id', $baru->id)
                    ->where('aktivitas.1.id', $lama->id)));
    }

    public function test_maksimal_enam_item(): void
    {
        foreach (range(1, 7) as $i) {
            $this->buatPeminjaman(["Barang {$i}"], 'selesai', Carbon::parse('2026-03-15 10:00:00')->subMinutes($i));
        }

        $this->dashboardDenganAktivitas()
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->loadDeferredProps(fn ($deferred) => $deferred
                    ->count('aktivitas', 6)
                    // yang paling baru (paling sedikit mundur) tetap di posisi 0
                    ->where('aktivitas.0.barang_pertama', 'Barang 1')));
    }

    public function test_ditolak_dan_dibatalkan_tidak_muncul(): void
    {
        $this->buatPeminjaman(['Ditolak'], 'ditolak', Carbon::parse('2026-03-15 11:59:00'));
        $this->buatPeminjaman(['Dibatalkan'], 'dibatalkan', Carbon::parse('2026-03-15 11:58:00'));
        $this->buatPeminjaman(['Menunggu'], 'menunggu', Carbon::parse('2026-03-15 11:00:00'));

        $this->dashboardDenganAktivitas()
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->loadDeferredProps(fn ($deferred) => $deferred
                    ->count('aktivitas', 1)
                    ->where('aktivitas.0.barang_pertama', 'Menunggu')));
    }

    public function test_barang_pertama_dan_barang_lain_benar(): void
    {
        $this->buatPeminjaman(['Oscilloscope', 'Multimeter', 'Solder'], 'dipinjam');

        $this->dashboardDenganAktivitas()
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->loadDeferredProps(fn ($deferred) => $deferred
                    ->where('aktivitas.0.barang_pertama', 'Oscilloscope')
                    ->where('aktivitas.0.barang_lain', 2)
                    ->where('aktivitas.0.semua_barang', ['Oscilloscope', 'Multimeter', 'Solder'])));
    }

    public function test_barang_lain_nol_bila_satu_barang(): void
    {
        $this->buatPeminjaman(['Solder'], 'menunggu');

        $this->dashboardDenganAktivitas()
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->loadDeferredProps(fn ($deferred) => $deferred
                    ->where('aktivitas.0.barang_pertama', 'Solder')
                    ->where('aktivitas.0.barang_lain', 0)
                    ->where('aktivitas.0.semua_barang', ['Solder'])));
    }

    public function test_waktu_relatif_bahasa_indonesia(): void
    {
        $this->buatPeminjaman(['A'], 'menunggu', Carbon::parse('2026-03-15 11:55:00')); // 5 menit lalu
        $this->buatPeminjaman(['B'], 'selesai', Carbon::parse('2026-03-14 08:00:00'));  // Kemarin

        $this->dashboardDenganAktivitas()
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/index')
                ->loadDeferredProps(fn ($deferred) => $deferred
                    ->where('aktivitas.0.waktu', '5 menit lalu')
                    ->where('aktivitas.1.waktu', 'Kemarin')));
    }
}
