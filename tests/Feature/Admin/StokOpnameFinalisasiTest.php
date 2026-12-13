<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\BarangMasuk;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\PeminjamanDetail;
use App\Models\Admin\Pengadaan;
use App\Models\Admin\Satuan;
use App\Models\Admin\StokBekas;
use App\Models\Admin\StokOpname;
use App\Models\Admin\StokOpnameItem;
use App\Models\Admin\StokOpnameKegiatan;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StokOpnameFinalisasiTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Barang $barang;

    private JenisBarang $jenisAlat;

    private Kategori $kategori;

    private Satuan $satuan;

    private int $laboratoriumId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '90000013',
            'nama_lengkap' => 'Test Admin Finalisasi Opname',
            'email' => 'adminfinalisasiopname@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->actingAs($this->admin, 'admin');

        $lab = Laboratorium::create(['nama_lab' => 'Embedded System']);
        $this->laboratoriumId = $lab->id;
        $jenis = JenisBarang::create(['nama_jenis' => 'Bahan', 'wajib_dikembalikan' => false]);
        $this->jenisAlat = JenisBarang::create(['nama_jenis' => 'Alat', 'wajib_dikembalikan' => true]);
        $this->kategori = Kategori::create(['nama_kategori' => 'Umum', 'kode_prefix' => 'UM']);
        $this->satuan = Satuan::create(['nama_satuan' => 'pcs']);

        $this->barang = Barang::create([
            'kode_barang' => 'BRG-0001',
            'nama_barang' => 'Sketchbook A3',
            'stok' => 10,
            'jenis_id' => $jenis->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $lab->id,
        ]);

        // Opname hanya boleh dibuat setelah pengadaan periode ini selesai.
        Pengadaan::create([
            'tanggal' => '2026-01-02',
            'periode' => 'Ganjil 2026/2027',
            'sumber' => 'PNPB',
            'status' => Pengadaan::STATUS_SELESAI,
            'admin_id' => $this->admin->id,
        ]);
    }

    private function buatOpname(int $stokSistem, int $stokFisik): StokOpname
    {
        $opname = StokOpname::create([
            'tanggal_opname' => '2026-01-05',
            'status' => 'berjalan',
            'admin_id' => $this->admin->id,
        ]);

        StokOpnameItem::create([
            'stok_opname_id' => $opname->id,
            'barang_id' => $this->barang->id,
            'stok_sistem' => $stokSistem,
            'terpinjam' => 0,
            'stok_fisik' => $stokFisik,
        ]);

        return $opname;
    }

    private function buatBarangAlat(int $stok): Barang
    {
        return Barang::create([
            'kode_barang' => 'BRG-ALAT-01',
            'nama_barang' => 'Multimeter',
            'stok' => $stok,
            'jenis_id' => $this->jenisAlat->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $this->laboratoriumId,
        ]);
    }

    private function isiStokBekas(Barang $barang, int $jumlah): StokBekas
    {
        return StokBekas::create([
            'barang_id' => $barang->id,
            'laboratorium_id' => $barang->laboratorium_id,
            'jumlah' => $jumlah,
        ]);
    }

    private function buatOpnameAlat(
        Barang $barang,
        int $stokSistem,
        int $stokFisik,
        int $bekasSistem,
        int $bekasFisik,
    ): StokOpname {
        $opname = StokOpname::create([
            'tanggal_opname' => '2026-01-05',
            'status' => 'berjalan',
            'admin_id' => $this->admin->id,
        ]);

        StokOpnameItem::create([
            'stok_opname_id' => $opname->id,
            'barang_id' => $barang->id,
            'stok_sistem' => $stokSistem,
            'terpinjam' => 0,
            'stok_fisik' => $stokFisik,
            'stok_bekas_sistem' => $bekasSistem,
            'stok_bekas_fisik' => $bekasFisik,
            'selisih_bekas' => $bekasFisik - $bekasSistem,
        ]);

        return $opname;
    }

    public function test_finalisasi_berhasil_jika_stok_tidak_berubah(): void
    {
        $opname = $this->buatOpname(10, 8);

        $this->post("/admin/stok-opname/2026-01-05/{$opname->id}/selesai")
            ->assertRedirect(route('stok-opname.show', ['2026-01-05', $opname->id]))
            ->assertSessionHas('success');

        $this->assertSame('selesai', $opname->fresh()->status);
        $this->assertSame(8, $this->barang->fresh()->stok);
    }

    /**
     * Pengadaan selesai untuk barang bawaan setUp, dipakai tes laporan opname.
     */
    private function buatPengadaanUntukLaporan(): Pengadaan
    {
        $pengadaan = Pengadaan::create([
            'tanggal' => '2026-01-02',
            'periode' => 'Ganjil 2026/2027',
            'sumber' => 'PNPB',
            'status' => Pengadaan::STATUS_SELESAI,
            'admin_id' => $this->admin->id,
        ]);

        BarangMasuk::create([
            'pengadaan_id' => $pengadaan->id,
            'barang_id' => $this->barang->id,
            'jumlah' => 5,
        ]);

        return $pengadaan;
    }

    public function test_create_and_update_menyimpan_keterangan_item(): void
    {
        $response = $this->post('/admin/stok-opname', [
            'sumber' => 'PNPB',
            'periode' => 'Ganjil 2026/2027',
            'tanggal_opname' => '2026-01-05',
            'laboratorium_id' => $this->laboratoriumId,
            'finalize' => false,
            'items' => [[
                'barang_id' => $this->barang->id,
                'stok_fisik' => 10,
                'keterangan' => 'Stok sesuai',
            ]],
        ]);

        $opname = StokOpname::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('stok-opname.kegiatan', $opname->kegiatan_id));

        $item = $opname->items()->firstOrFail();
        $this->assertSame('Stok sesuai', $item->keterangan);

        $this->put("/admin/stok-opname/2026-01-05/{$opname->id}", [
            'items' => [[
                'id' => $item->id,
                'stok_fisik' => 9,
                'keterangan' => 'Kemasan rusak',
            ]],
        ])->assertRedirect(route('stok-opname.show', ['2026-01-05', $opname->id]));

        $this->assertDatabaseHas('stok_opname_items', [
            'id' => $item->id,
            'stok_fisik' => 9,
            'keterangan' => 'Kemasan rusak',
        ]);
    }

    public function test_keterangan_baru_dan_bekas_tersimpan_terpisah(): void
    {
        $alat = $this->buatBarangAlat(5);
        $this->isiStokBekas($alat, 3);

        $response = $this->post('/admin/stok-opname', [
            'sumber' => 'PNPB',
            'periode' => 'Ganjil 2026/2027',
            'tanggal_opname' => '2026-01-05',
            'laboratorium_id' => $this->laboratoriumId,
            'finalize' => false,
            'items' => [[
                'barang_id' => $alat->id,
                'stok_fisik' => 4,
                'stok_bekas_fisik' => 2,
                'keterangan' => 'Barang baru kurang satu',
                'keterangan_bekas' => 'Sisa pakai kurang satu',
            ]],
        ]);

        $opname = StokOpname::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('stok-opname.kegiatan', $opname->kegiatan_id));

        $item = $opname->items()->firstOrFail();
        $this->assertSame('Barang baru kurang satu', $item->keterangan);
        $this->assertSame('Sisa pakai kurang satu', $item->keterangan_bekas);

        // Update: keterangan barang baru dan barang sisa tetap terpisah.
        $this->put("/admin/stok-opname/2026-01-05/{$opname->id}", [
            'items' => [[
                'id' => $item->id,
                'stok_fisik' => 4,
                'stok_bekas_fisik' => 1,
                'keterangan' => 'Catatan baru diperbarui',
                'keterangan_bekas' => 'Catatan sisa diperbarui',
            ]],
        ])->assertRedirect(route('stok-opname.show', ['2026-01-05', $opname->id]));

        $this->assertDatabaseHas('stok_opname_items', [
            'id' => $item->id,
            'keterangan' => 'Catatan baru diperbarui',
            'keterangan_bekas' => 'Catatan sisa diperbarui',
        ]);
    }

    public function test_create_finalisasi_menyimpan_keterangan_dan_memperbarui_stok(): void
    {
        $response = $this->post('/admin/stok-opname', [
            'sumber' => 'PNPB',
            'periode' => 'Ganjil 2026/2027',
            'tanggal_opname' => '2026-01-05',
            'laboratorium_id' => $this->laboratoriumId,
            'finalize' => true,
            'items' => [[
                'barang_id' => $this->barang->id,
                'stok_fisik' => 7,
                'keterangan' => 'Selisih saat pemeriksaan',
            ]],
        ]);

        $opname = StokOpname::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('stok-opname.kegiatan', $opname->kegiatan_id));

        $this->assertSame('selesai', $opname->status);
        $this->assertSame(7, $this->barang->fresh()->stok);
        $this->assertDatabaseHas('stok_opname_items', [
            'stok_opname_id' => $opname->id,
            'keterangan' => 'Selisih saat pemeriksaan',
        ]);
    }

    public function test_keterangan_tidak_dapat_diubah_setelah_opname_selesai(): void
    {
        $opname = $this->buatOpname(10, 10);
        $item = $opname->items()->firstOrFail();
        $item->update(['keterangan' => 'Sudah diverifikasi']);
        $opname->update(['status' => 'selesai']);

        $this->put("/admin/stok-opname/2026-01-05/{$opname->id}", [
            'items' => [[
                'id' => $item->id,
                'stok_fisik' => 10,
                'keterangan' => 'Ubah setelah selesai',
            ]],
        ])->assertForbidden();

        $this->assertDatabaseHas('stok_opname_items', [
            'id' => $item->id,
            'keterangan' => 'Sudah diverifikasi',
        ]);
    }

    public function test_tanggal_opname_draft_dapat_diubah(): void
    {
        $opname = $this->buatOpname(10, 8);
        $item = $opname->items()->firstOrFail();

        $this->put("/admin/stok-opname/2026-01-05/{$opname->id}", [
            'tanggal_opname' => '2026-02-10',
            'items' => [[
                'id' => $item->id,
                'stok_fisik' => 8,
                'keterangan' => 'Tanggal dikoreksi',
            ]],
        ])->assertRedirect(route('stok-opname.show', ['2026-02-10', $opname->id]));

        $this->assertSame('2026-02-10', $opname->fresh()->tanggal_opname->toDateString());
        $this->get("/admin/stok-opname/2026-02-10/{$opname->id}")->assertOk();
    }

    public function test_finalisasi_ditolak_jika_stok_berubah_sejak_opname_dibuat(): void
    {
        $opname = $this->buatOpname(10, 8);

        // Simulasi barang masuk setelah opname dibuat.
        $this->barang->update(['stok' => 15]);

        $this->from(route('stok-opname.show', ['2026-01-05', $opname->id]))
            ->post("/admin/stok-opname/2026-01-05/{$opname->id}/selesai")
            ->assertRedirect(route('stok-opname.show', ['2026-01-05', $opname->id]))
            ->assertSessionHas('error', fn ($message) => str_contains((string) $message, 'Stok berubah sejak opname dibuat'));

        $this->assertSame('berjalan', $opname->fresh()->status);
        $this->assertSame(15, $this->barang->fresh()->stok);
    }

    public function test_finalisasi_ditolak_jika_stok_fisik_lebih_kecil_dari_alokasi(): void
    {
        // 9 unit sudah dialokasikan ke peminjaman yang disetujui tetapi belum
        // diserahkan; stok fisik hasil hitung hanya 8.
        $user = Mahasiswa::create([
            'identifier' => '80000030',
            'nama_lengkap' => 'User Alokasi',
            'prodi' => 'TI',
            'email' => '80000030@example.com',
            'password' => Hash::make('password'),
        ]);

        $peminjaman = Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $user->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => '2026-01-05',
            'tanggal_rencana_kembali' => '2026-01-05',
            'status' => 'disetujui',
        ]);

        PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $this->barang->id,
            'jumlah' => 9,
            'status' => 'menunggu',
        ]);

        $opname = $this->buatOpname(10, 8);

        $this->from(route('stok-opname.show', ['2026-01-05', $opname->id]))
            ->post("/admin/stok-opname/2026-01-05/{$opname->id}/selesai")
            ->assertRedirect(route('stok-opname.show', ['2026-01-05', $opname->id]))
            ->assertSessionHas('error', fn ($message) => str_contains((string) $message, 'dialokasikan ke peminjaman disetujui'));

        $this->assertSame('berjalan', $opname->fresh()->status);
        $this->assertSame(10, $this->barang->fresh()->stok);
    }

    public function test_opname_dengan_sumber_dan_tanggal_sama_berbagi_satu_identitas(): void
    {
        $labKedua = Laboratorium::create(['nama_lab' => 'Jaringan Komputer']);

        $payload = [
            'sumber' => 'PNPB',
            'periode' => 'Ganjil 2026/2027',
            'tanggal_opname' => '2026-01-05 09:30',
            'finalize' => false,
            'items' => [[
                'barang_id' => $this->barang->id,
                'stok_fisik' => 10,
            ]],
        ];

        foreach ([$this->laboratoriumId, $labKedua->id] as $labId) {
            $this->post('/admin/stok-opname', $payload + ['laboratorium_id' => $labId])
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(1, StokOpnameKegiatan::count());

        $kegiatan = StokOpnameKegiatan::firstOrFail();
        $this->assertSame('PNPB Ganjil 2026/2027', $kegiatan->nama);
        $this->assertSame('PNPB', $kegiatan->sumber);
        $this->assertSame(2, $kegiatan->opnames()->count());

        // Lab yang sama tidak boleh punya dua opname dalam satu identitas.
        $this->post('/admin/stok-opname', $payload + ['laboratorium_id' => $this->laboratoriumId])
            ->assertSessionHasErrors('laboratorium_id');

        $this->assertSame(2, $kegiatan->opnames()->count());

        $this->get(route('stok-opname.kegiatan', $kegiatan))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/StokOpname/Kegiatan/index')
                ->has('opnames', 2)
                ->where('kegiatan.nama', 'PNPB Ganjil 2026/2027'));
    }

    public function test_tiap_lab_boleh_punya_tanggal_jam_opname_berbeda_dalam_satu_identitas(): void
    {
        $labKedua = Laboratorium::create(['nama_lab' => 'Jaringan Komputer']);

        // Lab pertama membentuk identitas dengan jam opname sendiri.
        $this->post('/admin/stok-opname', [
            'sumber' => 'PNPB',
            'periode' => 'Ganjil 2026/2027',
            'tanggal_opname' => '2026-01-05 09:30',
            'laboratorium_id' => $this->laboratoriumId,
            'finalize' => false,
            'items' => [[
                'barang_id' => $this->barang->id,
                'stok_fisik' => 10,
            ]],
        ])->assertSessionHasNoErrors();

        $kegiatan = StokOpnameKegiatan::firstOrFail();

        // Lab kedua ditambahkan ke identitas yang sama walau jamnya berbeda.
        $this->post('/admin/stok-opname', [
            'kegiatan_id' => $kegiatan->id,
            'tanggal_opname' => '2026-01-07 14:15',
            'laboratorium_id' => $labKedua->id,
            'finalize' => false,
            'items' => [[
                'barang_id' => $this->barang->id,
                'stok_fisik' => 10,
            ]],
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, StokOpnameKegiatan::count());
        $this->assertSame(2, $kegiatan->opnames()->count());
        $this->assertSame(
            ['2026-01-05 09:30', '2026-01-07 14:15'],
            $kegiatan->opnames()
                ->orderBy('tanggal_opname')
                ->pluck('tanggal_opname')
                ->map(fn ($tanggal) => $tanggal->format('Y-m-d H:i'))
                ->all(),
        );
    }

    public function test_pilihan_sumber_menempel_ke_identitas_yang_sudah_ada(): void
    {
        Pengadaan::create([
            'tanggal' => '2026-01-02',
            'periode' => 'Ganjil 2026/2027',
            'sumber' => 'PNPB',
            'status' => 'selesai',
            'admin_id' => $this->admin->id,
        ]);

        $this->post('/admin/stok-opname', [
            'sumber' => 'PNPB',
            'periode' => 'Ganjil 2026/2027',
            'tanggal_opname' => '2026-01-05 09:30',
            'laboratorium_id' => $this->laboratoriumId,
            'finalize' => false,
            'items' => [[
                'barang_id' => $this->barang->id,
                'stok_fisik' => 10,
            ]],
        ])->assertSessionHasNoErrors();

        $kegiatan = StokOpnameKegiatan::firstOrFail();

        // Form Create menawarkan identitas yang sudah ada, jadi memilih sumber
        // tidak membuat identitas baru walau jam opname berbeda.
        $this->get('/admin/stok-opname/create')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('sumberPengadaans.0.kegiatan_id', $kegiatan->id));
    }

    public function test_status_kegiatan_berjalan_saat_belum_semua_lab_final(): void
    {
        // Lab kedua punya barang, jadi ikut menjadi sasaran opname.
        $labKedua = Laboratorium::create(['nama_lab' => 'Jaringan Komputer']);
        Barang::create([
            'kode_barang' => 'BRG-0002',
            'nama_barang' => 'Router',
            'stok' => 3,
            'jenis_id' => $this->jenisAlat->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $labKedua->id,
        ]);

        // Baru satu dari dua laboratorium sasaran yang difinalisasi.
        $this->post('/admin/stok-opname', [
            'sumber' => 'PNPB',
            'periode' => 'Ganjil 2026/2027',
            'tanggal_opname' => '2026-01-05 09:30',
            'laboratorium_id' => $this->laboratoriumId,
            'finalize' => true,
            'items' => [[
                'barang_id' => $this->barang->id,
                'stok_fisik' => 10,
            ]],
        ])->assertSessionHasNoErrors();

        $this->get('/admin/stok-opname')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('kegiatans.0.status', 'berjalan')
                ->where('kegiatans.0.jumlah_selesai', 1)
                ->where('kegiatans.0.total_lab', 2));
    }

    public function test_status_kegiatan_berjalan_saat_opname_masih_draft(): void
    {
        $this->post('/admin/stok-opname', [
            'sumber' => 'PNPB',
            'periode' => 'Ganjil 2026/2027',
            'tanggal_opname' => '2026-01-05 09:30',
            'laboratorium_id' => $this->laboratoriumId,
            'finalize' => false,
            'items' => [[
                'barang_id' => $this->barang->id,
                'stok_fisik' => 10,
            ]],
        ])->assertSessionHasNoErrors();

        $this->get('/admin/stok-opname')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('kegiatans.0.status', 'berjalan')
                ->where('kegiatans.0.total_lab', 1));
    }

    public function test_status_kegiatan_selesai_saat_semua_lab_final(): void
    {
        $labKedua = Laboratorium::create(['nama_lab' => 'Jaringan Komputer']);
        $barangKedua = Barang::create([
            'kode_barang' => 'BRG-0002',
            'nama_barang' => 'Router',
            'stok' => 3,
            'jenis_id' => $this->jenisAlat->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $labKedua->id,
        ]);

        $this->post('/admin/stok-opname', [
            'sumber' => 'PNPB',
            'periode' => 'Ganjil 2026/2027',
            'tanggal_opname' => '2026-01-05 09:30',
            'laboratorium_id' => $this->laboratoriumId,
            'finalize' => true,
            'items' => [[
                'barang_id' => $this->barang->id,
                'stok_fisik' => 10,
            ]],
        ])->assertSessionHasNoErrors();

        $kegiatan = StokOpnameKegiatan::firstOrFail();

        $this->post('/admin/stok-opname', [
            'kegiatan_id' => $kegiatan->id,
            'tanggal_opname' => '2026-01-06 10:00',
            'laboratorium_id' => $labKedua->id,
            'finalize' => true,
            'items' => [[
                'barang_id' => $barangKedua->id,
                'stok_fisik' => 3,
            ]],
        ])->assertSessionHasNoErrors();

        $this->get('/admin/stok-opname')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('kegiatans.0.status', 'selesai')
                ->where('kegiatans.0.jumlah_selesai', 2)
                ->where('kegiatans.0.total_lab', 2));
    }

    /**
     * Satu laboratorium yang masih draft wajib menahan kunci laporan.
     */
    public function test_laporan_tidak_terkunci_saat_masih_ada_lab_draft(): void
    {
        $pengadaan = $this->buatPengadaanUntukLaporan();

        $labKedua = Laboratorium::create(['nama_lab' => 'Jaringan Komputer']);
        $barangKedua = Barang::create([
            'kode_barang' => 'BRG-0002',
            'nama_barang' => 'Router',
            'stok' => 3,
            'jenis_id' => $this->jenisAlat->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $labKedua->id,
        ]);

        BarangMasuk::create([
            'pengadaan_id' => $pengadaan->id,
            'barang_id' => $barangKedua->id,
            'jumlah' => 3,
        ]);

        // Lab pertama final.
        $this->post('/admin/stok-opname', [
            'sumber' => 'PNPB',
            'periode' => 'Ganjil 2026/2027',
            'tanggal_opname' => '2026-01-05 09:30',
            'laboratorium_id' => $this->laboratoriumId,
            'finalize' => true,
            'items' => [[
                'barang_id' => $this->barang->id,
                'stok_fisik' => 5,
            ]],
        ])->assertSessionHasNoErrors();

        $kegiatan = StokOpnameKegiatan::firstOrFail();

        // Lab kedua baru disimpan sebagai draft.
        $this->post('/admin/stok-opname', [
            'kegiatan_id' => $kegiatan->id,
            'tanggal_opname' => '2026-01-06 10:00',
            'laboratorium_id' => $labKedua->id,
            'finalize' => false,
            'items' => [[
                'barang_id' => $barangKedua->id,
                'stok_fisik' => 3,
            ]],
        ])->assertSessionHasNoErrors();

        $kegiatan->refresh();

        $this->assertSame('berjalan', $kegiatan->status);
        $this->assertNull($kegiatan->finalized_at);
        $this->assertNull($kegiatan->laporan_snapshot);

        // Laporan belum ditampilkan selama opname belum final.
        $this->get('/admin/laporan/stok-opname')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('reports', 0));

        $this->get('/admin/laporan/stok-opname/detail?sumber=PNPB&periode=Ganjil%202026%2F2027')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('status', 'berjalan')
                ->where('finalized_at', null)
                ->where('meta.total', 0)
                ->has('rows', 0));

        $this->get('/admin/laporan/stok-opname/pdf?sumber=PNPB&periode=Ganjil%202026%2F2027')
            ->assertForbidden();
    }

    /**
     * Setelah lab terakhir final, kegiatan selesai dan snapshot laporan dibekukan.
     */
    public function test_laporan_terkunci_setelah_lab_terakhir_final(): void
    {
        $pengadaan = $this->buatPengadaanUntukLaporan();

        $labKedua = Laboratorium::create(['nama_lab' => 'Jaringan Komputer']);
        $barangKedua = Barang::create([
            'kode_barang' => 'BRG-0002',
            'nama_barang' => 'Router',
            'stok' => 3,
            'jenis_id' => $this->jenisAlat->id,
            'kategori_id' => $this->kategori->id,
            'satuan_id' => $this->satuan->id,
            'laboratorium_id' => $labKedua->id,
        ]);

        BarangMasuk::create([
            'pengadaan_id' => $pengadaan->id,
            'barang_id' => $barangKedua->id,
            'jumlah' => 3,
        ]);

        $this->post('/admin/stok-opname', [
            'sumber' => 'PNPB',
            'periode' => 'Ganjil 2026/2027',
            'tanggal_opname' => '2026-01-05 09:30',
            'laboratorium_id' => $this->laboratoriumId,
            'finalize' => true,
            'items' => [[
                'barang_id' => $this->barang->id,
                'stok_fisik' => 5,
            ]],
        ])->assertSessionHasNoErrors();

        $kegiatan = StokOpnameKegiatan::firstOrFail();

        $this->post('/admin/stok-opname', [
            'kegiatan_id' => $kegiatan->id,
            'tanggal_opname' => '2026-01-06 10:00',
            'laboratorium_id' => $labKedua->id,
            'finalize' => true,
            'items' => [[
                'barang_id' => $barangKedua->id,
                'stok_fisik' => 3,
            ]],
        ])->assertSessionHasNoErrors();

        $kegiatan->refresh();

        $this->assertSame('selesai', $kegiatan->status);
        $this->assertNotNull($kegiatan->finalized_at);
        $this->assertNotNull($kegiatan->laporan_snapshot);

        $this->get('/admin/stok-opname')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('kegiatans.0.status', 'selesai')
                ->where('kegiatans.0.jumlah_selesai', 2)
                ->where('kegiatans.0.total_lab', 2));

        $this->get('/admin/laporan/stok-opname')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('reports', 1)
                ->where('reports.0.status', 'final'));

        $this->get('/admin/laporan/stok-opname/detail?sumber=PNPB&periode=Ganjil%202026%2F2027')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('status', 'final')
                ->where('meta.total', 2));

        // Stok berubah setelah kunci tidak mengubah Sisa di laporan.
        $this->barang->update(['stok' => 1]);
        $barangKedua->update(['stok' => 0]);

        $this->get('/admin/laporan/stok-opname/detail?sumber=PNPB&periode=Ganjil%202026%2F2027')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('status', 'final')
                ->where('rows.0.volume', 5)
                ->where('rows.0.sisa', 5)
                ->where('rows.1.volume', 3)
                ->where('rows.1.sisa', 3));
    }

    public function test_sumber_pengadaan_berbeda_membuat_identitas_berbeda(): void
    {
        $labKedua = Laboratorium::create(['nama_lab' => 'Jaringan Komputer']);

        Pengadaan::create([
            'tanggal' => '2026-01-02',
            'periode' => 'Ganjil 2026/2027',
            'sumber' => 'BOPTN',
            'status' => Pengadaan::STATUS_SELESAI,
            'admin_id' => $this->admin->id,
        ]);

        $dasar = [
            'periode' => 'Ganjil 2026/2027',
            'tanggal_opname' => '2026-01-05 09:30',
            'finalize' => false,
            'items' => [[
                'barang_id' => $this->barang->id,
                'stok_fisik' => 10,
            ]],
        ];

        $this->post('/admin/stok-opname', $dasar + [
            'sumber' => 'PNPB',
            'laboratorium_id' => $this->laboratoriumId,
        ])->assertSessionHasNoErrors();

        $this->post('/admin/stok-opname', $dasar + [
            'sumber' => 'BOPTN',
            'laboratorium_id' => $labKedua->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, StokOpnameKegiatan::count());
        $this->assertSame(
            ['BOPTN Ganjil 2026/2027', 'PNPB Ganjil 2026/2027'],
            StokOpnameKegiatan::orderBy('nama')->pluck('nama')->all(),
        );

        $this->get('/admin/stok-opname')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/StokOpname/Main/index')
                ->has('kegiatans', 2)
                ->where('kegiatanMeta.total', 2));
    }

    public function test_halaman_create_menampilkan_pilihan_sumber_pengadaan(): void
    {
        Pengadaan::create([
            'tanggal' => '2026-01-02',
            'periode' => 'Ganjil 2026/2027',
            'sumber' => 'PNPB',
            'status' => 'selesai',
            'admin_id' => $this->admin->id,
        ]);

        $this->get('/admin/stok-opname/create')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/StokOpname/Create/index')
                ->has('sumberPengadaans', 1)
                ->where('sumberPengadaans.0.nama', 'PNPB Ganjil 2026/2027')
                ->where('sumberPengadaans.0.kegiatan_id', null));
    }

    public function test_create_opname_tanpa_sumber_pengadaan_ditolak(): void
    {
        $this->post('/admin/stok-opname', [
            'tanggal_opname' => '2026-01-05',
            'laboratorium_id' => $this->laboratoriumId,
            'finalize' => false,
            'items' => [[
                'barang_id' => $this->barang->id,
                'stok_fisik' => 10,
            ]],
        ])->assertSessionHasErrors([
            'sumber' => 'Sumber pengadaan wajib dipilih.',
        ]);

        $this->assertSame(0, StokOpnameKegiatan::count());
        $this->assertSame(0, StokOpname::count());
    }

    public function test_tambah_lab_ke_identitas_lama_tanpa_sumber_tetap_boleh(): void
    {
        // Identitas lama (sebelum sumber wajib) tetap bisa ditambah laboratorium
        // baru tanpa mengisi sumber lagi.
        $kegiatan = StokOpnameKegiatan::create([
            'nama' => 'Opname 05/01/2026',
            'sumber' => null,
            'periode' => null,
            'tanggal' => '2026-01-05 00:00:00',
            'admin_id' => $this->admin->id,
        ]);

        $labKedua = Laboratorium::create(['nama_lab' => 'Jaringan Komputer']);

        $this->post('/admin/stok-opname', [
            'kegiatan_id' => $kegiatan->id,
            'tanggal_opname' => '2026-01-05',
            'laboratorium_id' => $labKedua->id,
            'finalize' => false,
            'items' => [[
                'barang_id' => $this->barang->id,
                'stok_fisik' => 10,
            ]],
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, StokOpnameKegiatan::count());
        $this->assertSame(1, $kegiatan->opnames()->count());
    }

    public function test_label_identitas_tanpa_sumber_memakai_tanggal(): void
    {
        $this->assertSame(
            'Opname 05/01/2026',
            StokOpnameKegiatan::namaUntuk(null, null, Carbon::parse('2026-01-05')),
        );
    }

    public function test_create_menyimpan_snapshot_dan_selisih_stok_bekas(): void
    {
        $alat = $this->buatBarangAlat(5);
        $this->isiStokBekas($alat, 3);

        $this->post('/admin/stok-opname', [
            'sumber' => 'PNPB',
            'periode' => 'Ganjil 2026/2027',
            'tanggal_opname' => '2026-01-05',
            'laboratorium_id' => $this->laboratoriumId,
            'finalize' => false,
            'items' => [
                [
                    'barang_id' => $alat->id,
                    'stok_fisik' => 4,
                    'stok_bekas_fisik' => 2,
                ],
                [
                    'barang_id' => $this->barang->id,
                    'stok_fisik' => 10,
                    'stok_bekas_fisik' => 9,
                ],
            ],
        ])->assertSessionHasNoErrors();

        $opname = StokOpname::query()->latest('id')->firstOrFail();

        $itemAlat = $opname->items()->where('barang_id', $alat->id)->firstOrFail();
        $this->assertSame(3, (int) $itemAlat->stok_bekas_sistem);
        $this->assertSame(2, (int) $itemAlat->stok_bekas_fisik);
        $this->assertSame(-1, (int) $itemAlat->selisih_bekas);

        // Bahan tetap tidak punya snapshot bekas walau form mengirim angkanya.
        $itemBahan = $opname->items()->where('barang_id', $this->barang->id)->firstOrFail();
        $this->assertNull($itemBahan->stok_bekas_sistem);
        $this->assertNull($itemBahan->stok_bekas_fisik);
        $this->assertNull($itemBahan->selisih_bekas);
    }

    public function test_update_draft_menyimpan_fisik_bekas(): void
    {
        $alat = $this->buatBarangAlat(5);
        $this->isiStokBekas($alat, 3);

        $opname = $this->buatOpnameAlat($alat, 5, 5, 3, 3);
        $item = $opname->items()->firstOrFail();

        $this->put("/admin/stok-opname/2026-01-05/{$opname->id}", [
            'items' => [[
                'id' => $item->id,
                'stok_fisik' => 4,
                'stok_bekas_fisik' => 2,
            ]],
        ])->assertRedirect(route('stok-opname.show', ['2026-01-05', $opname->id]));

        $item->refresh();

        $this->assertSame(3, (int) $item->stok_bekas_sistem);
        $this->assertSame(2, (int) $item->stok_bekas_fisik);
        $this->assertSame(-1, (int) $item->selisih_bekas);

        // Menyimpan draft tidak mengubah stok fisik maupun saldo bekas.
        $this->assertSame(5, $alat->fresh()->stok);
        $this->assertSame(3, (int) $alat->fresh()->stokBekas()->sum('jumlah'));
    }

    public function test_update_draft_lama_melengkapi_snapshot_stok_bekas(): void
    {
        $alat = $this->buatBarangAlat(5);
        $this->isiStokBekas($alat, 3);

        // Draft sebelum fitur bekas: snapshot bekas masih null.
        $opname = StokOpname::create([
            'tanggal_opname' => '2026-01-05',
            'status' => 'berjalan',
            'admin_id' => $this->admin->id,
        ]);
        $item = StokOpnameItem::create([
            'stok_opname_id' => $opname->id,
            'barang_id' => $alat->id,
            'stok_sistem' => 5,
            'terpinjam' => 0,
            'stok_fisik' => 5,
        ]);

        $this->put("/admin/stok-opname/2026-01-05/{$opname->id}", [
            'items' => [[
                'id' => $item->id,
                'stok_fisik' => 5,
                'stok_bekas_fisik' => 2,
            ]],
        ])->assertSessionHasNoErrors();

        $item->refresh();

        $this->assertSame(3, (int) $item->stok_bekas_sistem);
        $this->assertSame(2, (int) $item->stok_bekas_fisik);
        $this->assertSame(-1, (int) $item->selisih_bekas);
    }

    public function test_finalisasi_menyesuaikan_stok_bekas_alat(): void
    {
        $alat = $this->buatBarangAlat(5);
        $this->isiStokBekas($alat, 3);

        $opname = $this->buatOpnameAlat($alat, 5, 4, 3, 1);

        $this->post("/admin/stok-opname/2026-01-05/{$opname->id}/selesai")
            ->assertSessionHas('success');

        $this->assertSame('selesai', $opname->fresh()->status);
        $this->assertSame(4, $alat->fresh()->stok);
        $this->assertSame(1, (int) $alat->fresh()->stokBekas()->sum('jumlah'));
    }

    public function test_finalisasi_ditolak_jika_stok_bekas_berubah_sejak_opname_dibuat(): void
    {
        $alat = $this->buatBarangAlat(5);
        $stokBekas = $this->isiStokBekas($alat, 3);

        $opname = $this->buatOpnameAlat($alat, 5, 4, 3, 3);

        // Saldo bekas berubah setelah snapshot opname dibuat.
        $stokBekas->update(['jumlah' => 4]);

        $this->from(route('stok-opname.show', ['2026-01-05', $opname->id]))
            ->post("/admin/stok-opname/2026-01-05/{$opname->id}/selesai")
            ->assertRedirect(route('stok-opname.show', ['2026-01-05', $opname->id]))
            ->assertSessionHas('error', fn ($message) => str_contains((string) $message, 'Stok bekas berubah sejak opname dibuat'));

        $this->assertSame('berjalan', $opname->fresh()->status);
        $this->assertSame(5, $alat->fresh()->stok);
        $this->assertSame(4, (int) $stokBekas->refresh()->jumlah);
    }

    public function test_finalisasi_ditolak_jika_fisik_bekas_lebih_kecil_dari_alokasi(): void
    {
        $alat = $this->buatBarangAlat(5);
        $this->isiStokBekas($alat, 3);

        $user = Mahasiswa::create([
            'identifier' => '80000031',
            'nama_lengkap' => 'User Alokasi Bekas',
            'prodi' => 'TI',
            'email' => '80000031@example.com',
            'password' => Hash::make('password'),
        ]);

        $peminjaman = Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $user->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => '2026-01-05',
            'tanggal_rencana_kembali' => '2026-01-05',
            'status' => 'disetujui',
        ]);

        // Dua unit sudah dijanjikan dari stok bekas, tetapi hasil hitung fisik
        // bekas hanya satu.
        PeminjamanDetail::create([
            'peminjaman_id' => $peminjaman->id,
            'barang_id' => $alat->id,
            'jumlah' => 2,
            'jumlah_dari_stok_sistem' => 0,
            'jumlah_dari_stok_bekas' => 2,
            'status' => 'menunggu',
        ]);

        $opname = $this->buatOpnameAlat($alat, 5, 5, 3, 1);

        $this->from(route('stok-opname.show', ['2026-01-05', $opname->id]))
            ->post("/admin/stok-opname/2026-01-05/{$opname->id}/selesai")
            ->assertRedirect(route('stok-opname.show', ['2026-01-05', $opname->id]))
            ->assertSessionHas('error', fn ($message) => str_contains((string) $message, 'Stok fisik bekas lebih kecil dari yang sudah dialokasikan'));

        $this->assertSame('berjalan', $opname->fresh()->status);
        $this->assertSame(5, $alat->fresh()->stok);
        $this->assertSame(3, (int) $alat->fresh()->stokBekas()->sum('jumlah'));
    }

    public function test_kegiatan_final_tidak_muncul_dan_tidak_bisa_diopname_lagi(): void
    {
        $payload = [
            'sumber' => 'PNPB',
            'periode' => 'Ganjil 2026/2027',
            'tanggal_opname' => '2026-01-05 09:30',
            'laboratorium_id' => $this->laboratoriumId,
            'finalize' => true,
            'items' => [[
                'barang_id' => $this->barang->id,
                'stok_fisik' => 10,
            ]],
        ];

        $this->post('/admin/stok-opname', $payload)->assertSessionHasNoErrors();

        $kegiatan = StokOpnameKegiatan::firstOrFail();
        $this->assertTrue($kegiatan->fresh()->laporanTerkunci());

        // Pengadaan yang opname-nya sudah final hilang dari pilihan sumber.
        $this->get('/admin/stok-opname/create')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('sumberPengadaans', 0));

        // Request langsung tanpa kegiatan_id tetap ditolak.
        $this->post('/admin/stok-opname', $payload)->assertSessionHasErrors('kegiatan_id');
        $this->assertSame(1, StokOpname::count());

        // Membuka form lewat kegiatan final juga ditolak.
        $this->get('/admin/stok-opname/create?kegiatan='.$kegiatan->id)
            ->assertRedirect(route('stok-opname.kegiatan', $kegiatan))
            ->assertSessionHas('error');
    }

    public function test_pilihan_sumber_memuat_lab_yang_sudah_diopname(): void
    {
        $this->post('/admin/stok-opname', [
            'sumber' => 'PNPB',
            'periode' => 'Ganjil 2026/2027',
            'tanggal_opname' => '2026-01-05 09:30',
            'laboratorium_id' => $this->laboratoriumId,
            'finalize' => false,
            'items' => [[
                'barang_id' => $this->barang->id,
                'stok_fisik' => 10,
            ]],
        ])->assertSessionHasNoErrors();

        $this->get('/admin/stok-opname/create')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('sumberPengadaans.0.lab_terpakai', [$this->laboratoriumId]));
    }

    public function test_opname_ditolak_jika_pengadaan_masih_draft(): void
    {
        Pengadaan::create([
            'tanggal' => '2026-02-01',
            'periode' => 'Genap 2026/2027',
            'sumber' => 'PNPB',
            'status' => Pengadaan::STATUS_DRAFT,
            'admin_id' => $this->admin->id,
        ]);

        $this->post('/admin/stok-opname', [
            'sumber' => 'PNPB',
            'periode' => 'Genap 2026/2027',
            'tanggal_opname' => '2026-02-02 09:00',
            'laboratorium_id' => $this->laboratoriumId,
            'finalize' => false,
            'items' => [[
                'barang_id' => $this->barang->id,
                'stok_fisik' => 10,
            ]],
        ])->assertSessionHasErrors('sumber');

        $this->assertSame(
            0,
            StokOpnameKegiatan::where('periode', 'Genap 2026/2027')->count(),
        );
    }
}
