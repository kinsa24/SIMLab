<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\Penandatangan;
use App\Models\Mahasiswa;
use App\Services\FormulirPeminjamanPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PeminjamanFormulirTest extends TestCase
{
    use RefreshDatabase;

    private Peminjaman $peminjaman;

    private Mahasiswa $user;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = Admin::create([
            'nip' => '90000007',
            'nama_lengkap' => 'Admin Formulir',
            'email' => 'adminformulir@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->actingAs($admin, 'admin');

        $this->user = Mahasiswa::create([
            'identifier' => '80000011',
            'nama_lengkap' => 'Peminjam Formulir',
            'prodi' => 'Teknik Informatika',
            'email' => 'peminjamformulir@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->peminjaman = Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $this->user->id,
            'tujuan' => 'penelitian',
            'tanggal_pinjam' => '2026-03-01',
            'tanggal_rencana_kembali' => '2026-03-02',
            'status' => 'disetujui',
        ]);
    }

    public function test_admin_dapat_mengunduh_formulir_untuk_semua_status_dan_tujuan(): void
    {
        $statuses = [
            'menunggu',
            'disetujui',
            'dipinjam',
            'menunggu_pengembalian',
            'selesai',
            'ditolak',
            'dibatalkan',
        ];

        foreach (['penelitian', 'praktikum', 'workshop'] as $tujuan) {
            foreach ($statuses as $status) {
                $this->peminjaman->update([
                    'tujuan' => $tujuan,
                    'status' => $status,
                ]);

                $this->get("/admin/peminjaman/{$this->peminjaman->id}/formulir/pdf")
                    ->assertOk()
                    ->assertHeader('content-type', 'application/pdf')
                    ->assertDownload('Formulir-Peminjaman-Peminjam-Formulir-80000011.pdf');
            }
        }
    }

    public function test_admin_dapat_mencetak_formulir_sebagai_pdf_inline(): void
    {
        $print = $this->get("/admin/peminjaman/{$this->peminjaman->id}/formulir/print")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition');

        $this->assertStringContainsString('inline', (string) $print->headers->get('content-disposition'));
    }

    public function test_formulir_praktikum_menampilkan_tujuan_praktikum(): void
    {
        $this->peminjaman->update(['tujuan' => 'praktikum']);

        $html = app(FormulirPeminjamanPdf::class)->make($this->peminjaman)->getDomPDF()->outputHtml();

        $this->assertStringContainsString('Praktikum', $html);
    }

    public function test_formulir_workshop_menampilkan_tujuan_workshop(): void
    {
        $this->peminjaman->update(['tujuan' => 'workshop']);

        $html = app(FormulirPeminjamanPdf::class)->make($this->peminjaman)->getDomPDF()->outputHtml();

        $this->assertStringContainsString('Workshop', $html);
    }

    public function test_user_tidak_dapat_mengakses_formulir_admin(): void
    {
        auth('admin')->logout();
        $this->actingAs($this->user, 'mahasiswa');

        $this->get("/admin/peminjaman/{$this->peminjaman->id}/formulir/pdf")
            ->assertRedirect(route('login'));

        $this->get("/admin/peminjaman/{$this->peminjaman->id}/formulir/print")
            ->assertRedirect(route('login'));
    }

    public function test_formulir_memakai_data_penandatangan_terbaru(): void
    {
        $this->tulisPenandatangan('Admin Satu', '1999000001');

        $html = app(FormulirPeminjamanPdf::class)->make($this->peminjaman)->getDomPDF()->outputHtml();
        $this->assertStringContainsString('Admin Satu', $html);
        $this->assertStringContainsString('NIP. 1999000001', $html);
        $this->assertStringNotContainsString('M. Sukron Kurniawan S.Pd.', $html);

        $this->tulisPenandatangan('Admin Dua', null);

        $html = app(FormulirPeminjamanPdf::class)->make($this->peminjaman->fresh())->getDomPDF()->outputHtml();
        $this->assertStringContainsString('Admin Dua', $html);
        $this->assertStringNotContainsString('Admin Satu', $html);
    }

    public function test_formulir_memakai_data_bawaan_bila_belum_diisi(): void
    {
        $this->tulisPenandatangan(null, null);

        $html = app(FormulirPeminjamanPdf::class)->make($this->peminjaman)->getDomPDF()->outputHtml();

        $this->assertStringContainsString('M. Sukron Kurniawan S.Pd.', $html);
        $this->assertStringContainsString('Admin Laboratorium', $html);
    }

    private function tulisPenandatangan(?string $nama, ?string $nip): void
    {
        Penandatangan::query()->updateOrCreate(
            [
                'jenis_surat' => Penandatangan::JENIS_FORMULIR_PEMINJAMAN,
                'tipe' => Penandatangan::ADMIN_LABORATORIUM,
            ],
            [
                'nama' => $nama,
                'nip' => $nip,
                'jabatan' => 'Admin Laboratorium',
            ],
        );
    }
}
