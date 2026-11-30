<?php

namespace Tests\Feature;

use App\Models\Admin\Peminjaman;
use App\Services\PeminjamanService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PeminjamanTanggalTest extends TestCase
{
    private PeminjamanService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = $this->app->make(PeminjamanService::class);
    }

    private function validasi(string $tujuan, string $tanggalPinjam, string $tanggalKembali): void
    {
        $this->service->cekBatasTanggal([
            'tujuan' => $tujuan,
            'tanggal_pinjam' => $tanggalPinjam,
            'tanggal_rencana_kembali' => $tanggalKembali,
        ]);
    }

    public function test_praktikum_boleh_dikembalikan_pada_hari_yang_sama(): void
    {
        $this->validasi('praktikum', '2026-10-27', '2026-10-27');

        $this->addToAssertionCount(1);
    }

    public function test_praktikum_tidak_boleh_lebih_dari_satu_hari(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Praktikum maksimal 1 hari');

        $this->validasi('praktikum', '2026-10-27', '2026-10-28');
    }

    public function test_tugas_akhir_boleh_tepat_tiga_bulan(): void
    {
        $this->validasi('penelitian', '2026-10-27', '2027-01-27');

        $this->addToAssertionCount(1);
    }

    public function test_tugas_akhir_tidak_boleh_lebih_dari_tiga_bulan(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Penelitian maksimal 3 bulan');

        $this->validasi('penelitian', '2026-10-27', '2027-01-28');
    }

    public function test_workshop_tanpa_batas_maksimal(): void
    {
        $this->validasi('workshop', '2026-10-27', '2027-10-27');

        $this->addToAssertionCount(1);
    }

    public function test_workshop_tanggal_kembali_tidak_boleh_sebelum_tanggal_pinjam(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('tidak boleh sebelum tanggal pinjam');

        $this->validasi('workshop', '2026-10-27', '2026-10-26');
    }

    public function test_tanggal_kembali_tidak_boleh_sebelum_tanggal_pinjam(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('tidak boleh sebelum tanggal pinjam');

        $this->validasi('praktikum', '2026-10-27', '2026-10-26');
    }

    public function test_tanggal_diserialisasi_tanpa_konversi_zona_waktu(): void
    {
        $peminjaman = new Peminjaman([
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => '2026-10-31',
            'tanggal_rencana_kembali' => '2026-10-31',
        ]);

        $data = $peminjaman->toArray();

        $this->assertSame('2026-10-31', $data['tanggal_pinjam']);
        $this->assertSame('2026-10-31', $data['tanggal_rencana_kembali']);
    }
}
