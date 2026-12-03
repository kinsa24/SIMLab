<?php

namespace Tests\Feature\User;

use App\Models\Admin\Feedback;
use App\Models\Admin\FeedbackKategori;
use App\Models\Admin\FeedbackPertanyaan;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Feedback kepuasan sisi mahasiswa & dosen: form per pertanyaan (skala 1–5),
 * validasi kelengkapan jawaban, masukan opsional, dan riwayat privat.
 */
class FeedbackTest extends TestCase
{
    use RefreshDatabase;

    private Mahasiswa $mahasiswa;

    private FeedbackKategori $kategori;

    /** @var Collection<int, FeedbackPertanyaan> */
    private $pertanyaans;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kategori = FeedbackKategori::create([
            'nama' => 'Pelayanan Admin',
        ]);

        $this->pertanyaans = collect([
            FeedbackPertanyaan::create([
                'feedback_kategori_id' => $this->kategori->id,
                'pertanyaan' => 'Bagaimana keramahan petugas?',
            ]),
            FeedbackPertanyaan::create([
                'feedback_kategori_id' => $this->kategori->id,
                'pertanyaan' => 'Bagaimana kecepatan pelayanan?',
            ]),
        ]);

        $this->mahasiswa = Mahasiswa::create([
            'identifier' => '71000001',
            'nama_lengkap' => 'Pengirim Satu',
            'prodi' => 'TI',
            'email' => 'pengirim1@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($this->mahasiswa, 'mahasiswa');
    }

    /** @return array<int, array{feedback_pertanyaan_id: int, nilai: int}> */
    private function jawabanLengkap(int $nilai): array
    {
        return $this->pertanyaans
            ->map(fn (FeedbackPertanyaan $pertanyaan) => [
                'feedback_pertanyaan_id' => $pertanyaan->id,
                'nilai' => $nilai,
            ])
            ->all();
    }

    /** @param array<string, mixed> $override */
    private function payload(array $override = []): array
    {
        return array_merge([
            'feedback_kategori_id' => $this->kategori->id,
            'masukan' => 'Pelayanan sudah bagus.',
            'jawaban' => $this->jawabanLengkap(5),
        ], $override);
    }

    public function test_halaman_menampilkan_pertanyaan_dan_skala(): void
    {
        $this->get(route('mahasiswa.feedback'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/Feedback/Main/index')
                ->has('kategoriOptions', 1)
                ->where('kategoriOptions.0.label', 'Pelayanan Admin')
                ->has('kategoriOptions.0.pertanyaan', 2)
                ->where('kategoriOptions.0.pertanyaan.0.pertanyaan', 'Bagaimana keramahan petugas?')
                ->where('kategoriOptions.0.pertanyaan.1.pertanyaan', 'Bagaimana kecepatan pelayanan?')
                ->has('ratingOptions', 5)
                ->where('ratingOptions.0.value', 1)
                ->where('ratingOptions.0.label', 'Sangat Tidak Puas')
                ->where('ratingOptions.4.label', 'Sangat Puas'));
    }

    public function test_feedback_dan_jawaban_tersimpan(): void
    {
        $this->post(route('mahasiswa.feedback.store'), $this->payload())
            ->assertRedirect();

        $feedback = Feedback::where('user_id', $this->mahasiswa->id)->firstOrFail();

        $this->assertSame($this->kategori->id, $feedback->feedback_kategori_id);
        $this->assertSame('Pelayanan sudah bagus.', $feedback->masukan);
        $this->assertSame('mahasiswa', $feedback->user_type);
        $this->assertCount(2, $feedback->jawaban);

        foreach ($this->pertanyaans as $pertanyaan) {
            $this->assertDatabaseHas('feedback_jawabans', [
                'feedback_id' => $feedback->id,
                'feedback_pertanyaan_id' => $pertanyaan->id,
                'pertanyaan' => $pertanyaan->pertanyaan,
                'nilai' => 5,
            ]);
        }
    }

    public function test_kategori_dan_seluruh_pertanyaan_wajib_dijawab(): void
    {
        // Tanpa kategori, pertanyaan belum bisa ditentukan.
        $this->post(route('mahasiswa.feedback.store'), [
            'feedback_kategori_id' => '',
            'masukan' => '',
            'jawaban' => [],
        ])->assertSessionHasErrors('feedback_kategori_id');

        // Kategori valid tetapi tidak ada jawaban.
        $this->post(route('mahasiswa.feedback.store'), $this->payload(['jawaban' => []]))
            ->assertSessionHasErrors('jawaban');
    }

    public function test_jawaban_kurang_lengkap_ditolak(): void
    {
        $kurang = [$this->jawabanLengkap(4)[0]];

        $this->post(route('mahasiswa.feedback.store'), $this->payload(['jawaban' => $kurang]))
            ->assertSessionHasErrors('jawaban');

        $this->assertDatabaseCount('feedbacks', 0);
    }

    public function test_jawaban_dari_pertanyaan_kategori_lain_ditolak(): void
    {
        $kategoriLain = FeedbackKategori::create(['nama' => 'Sarana Lab']);
        $pertanyaanLain = FeedbackPertanyaan::create([
            'feedback_kategori_id' => $kategoriLain->id,
            'pertanyaan' => 'Bagaimana kebersihan lab?',
        ]);

        $jawaban = $this->jawabanLengkap(5);
        $jawaban[] = ['feedback_pertanyaan_id' => $pertanyaanLain->id, 'nilai' => 5];

        $this->post(route('mahasiswa.feedback.store'), $this->payload(['jawaban' => $jawaban]))
            ->assertSessionHasErrors('jawaban');
    }

    public function test_nilai_di_luar_1_sampai_5_ditolak(): void
    {
        $jawaban = $this->jawabanLengkap(5);
        $jawaban[0]['nilai'] = 6;

        $this->post(route('mahasiswa.feedback.store'), $this->payload(['jawaban' => $jawaban]))
            ->assertSessionHasErrors('jawaban.0.nilai');

        $jawaban[0]['nilai'] = 0;

        $this->post(route('mahasiswa.feedback.store'), $this->payload(['jawaban' => $jawaban]))
            ->assertSessionHasErrors('jawaban.0.nilai');
    }

    public function test_masukan_opsional(): void
    {
        $this->post(route('mahasiswa.feedback.store'), $this->payload(['masukan' => '']))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('feedbacks', [
            'user_id' => $this->mahasiswa->id,
            'masukan' => null,
        ]);
    }

    public function test_kategori_tidak_dikenal_ditolak(): void
    {
        $this->post(route('mahasiswa.feedback.store'), $this->payload(['feedback_kategori_id' => 9999]))
            ->assertSessionHasErrors('feedback_kategori_id');
    }

    public function test_masukan_di_trim(): void
    {
        $this->post(route('mahasiswa.feedback.store'), $this->payload(['masukan' => '   Ada saran   ']))
            ->assertRedirect();

        $this->assertDatabaseHas('feedbacks', ['masukan' => 'Ada saran']);
    }

    public function test_riwayat_hanya_menampilkan_feedback_miliknya(): void
    {
        $lain = Mahasiswa::create([
            'identifier' => '71000002',
            'nama_lengkap' => 'Pengirim Lain',
            'prodi' => 'TI',
            'email' => 'pengirim2@example.com',
            'password' => Hash::make('password'),
        ]);

        Feedback::create([
            'user_type' => 'mahasiswa',
            'user_id' => $lain->id,
            'feedback_kategori_id' => $this->kategori->id,
            'masukan' => 'Punya orang lain.',
        ]);

        Feedback::create([
            'user_type' => 'mahasiswa',
            'user_id' => $this->mahasiswa->id,
            'feedback_kategori_id' => $this->kategori->id,
            'masukan' => 'Punya saya.',
        ]);

        $this->get(route('mahasiswa.feedback'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('feedbacks', 1)
                ->where('feedbacks.0.masukan', 'Punya saya.'));
    }

    public function test_dosen_dapat_mengirim_feedback(): void
    {
        $dosen = Dosen::create([
            'identifier' => '198001012000011001',
            'nama_lengkap' => 'Dosen Pengirim',
            'email' => 'dosen@example.com',
            'password' => Hash::make('password'),
        ]);

        auth('mahasiswa')->logout();
        $this->actingAs($dosen, 'dosen');

        $this->post(route('dosen.feedback.store'), $this->payload())
            ->assertRedirect();

        $this->assertDatabaseHas('feedbacks', [
            'user_type' => 'dosen',
            'user_id' => $dosen->id,
        ]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        auth('mahasiswa')->logout();

        $this->get(route('mahasiswa.feedback'))->assertRedirect(route('login'));
        $this->post(route('mahasiswa.feedback.store'), $this->payload())->assertRedirect(route('login'));
    }
}
