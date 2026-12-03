<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Feedback;
use App\Models\Admin\FeedbackKategori;
use App\Models\Mahasiswa;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardFeedbackGrafikTest extends TestCase
{
    use RefreshDatabase;

    private Mahasiswa $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mahasiswa = Mahasiswa::create([
            'identifier' => '80000030',
            'nama_lengkap' => 'User Feedback Grafik',
            'prodi' => 'TI',
            'email' => '80000030@example.com',
            'password' => Hash::make('password'),
        ]);
    }

    /** @return array{tahun: array<int, int>, kategori: array<int, array{id: int, nama: string}>, sel: array<int, array{tahun: int, kategori_id: int, rating: int, jumlah: int}>} */
    private function grafik(): array
    {
        return $this->app->make(DashboardService::class)->grafikFeedback();
    }

    private function buatFeedback(FeedbackKategori $kategori, int $nilai, string $createdAt): Feedback
    {
        $feedback = new Feedback([
            'user_type' => 'mahasiswa',
            'user_id' => $this->mahasiswa->id,
            'feedback_kategori_id' => $kategori->id,
            'masukan' => 'Masukan uji',
        ]);

        // Set eksplisit agar tidak ditimpa timestamp otomatis Eloquent.
        $feedback->created_at = $createdAt;
        $feedback->save();

        // Setiap jawaban dihitung satu data pada grafik.
        $feedback->jawaban()->create([
            'feedback_pertanyaan_id' => null,
            'pertanyaan' => 'Pertanyaan uji',
            'nilai' => $nilai,
        ]);

        return $feedback;
    }

    public function test_distribusi_dikelompokkan_per_tahun_kategori_dan_nilai(): void
    {
        $sarana = FeedbackKategori::create(['nama' => 'Sarana Lab']);
        $pelayanan = FeedbackKategori::create(['nama' => 'Pelayanan']);

        $this->buatFeedback($sarana, 1, '2026-02-10 09:00:00');
        $this->buatFeedback($sarana, 1, '2026-03-11 09:00:00');
        $this->buatFeedback($pelayanan, 5, '2025-12-01 09:00:00');

        $grafik = $this->grafik();

        // Tahun terbaru lebih dulu.
        $this->assertSame([2026, 2025], $grafik['tahun']);

        $this->assertContains(
            ['tahun' => 2026, 'kategori_id' => $sarana->id, 'rating' => 1, 'jumlah' => 2],
            $grafik['sel'],
        );
        $this->assertContains(
            ['tahun' => 2025, 'kategori_id' => $pelayanan->id, 'rating' => 5, 'jumlah' => 1],
            $grafik['sel'],
        );
        $this->assertCount(2, $grafik['sel']);
    }

    public function test_kombinasi_sama_dijumlahkan_menjadi_satu_sel(): void
    {
        $kategori = FeedbackKategori::create(['nama' => 'Kebersihan']);

        $this->buatFeedback($kategori, 3, '2026-05-01 08:00:00');
        $this->buatFeedback($kategori, 3, '2026-05-20 08:00:00');

        $grafik = $this->grafik();

        $this->assertCount(1, $grafik['sel']);
        $this->assertSame(2, $grafik['sel'][0]['jumlah']);
        $this->assertSame(3, $grafik['sel'][0]['rating']);
    }

    public function test_kategori_daftar_seluruh_kategori_urut_nama(): void
    {
        FeedbackKategori::create(['nama' => 'Zona']);
        FeedbackKategori::create(['nama' => 'Administrasi']);

        $grafik = $this->grafik();

        $this->assertSame(['Administrasi', 'Zona'], array_column($grafik['kategori'], 'nama'));
        $this->assertSame([], $grafik['sel']);
        $this->assertSame([], $grafik['tahun']);
    }

    public function test_tanpa_data_sama_sekali_menghasilkan_array_kosong(): void
    {
        $grafik = $this->grafik();

        $this->assertSame([], $grafik['tahun']);
        $this->assertSame([], $grafik['kategori']);
        $this->assertSame([], $grafik['sel']);
    }
}
