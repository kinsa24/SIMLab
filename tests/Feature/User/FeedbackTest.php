<?php

namespace Tests\Feature\User;

use App\Models\Admin\Feedback;
use App\Models\Admin\FeedbackKategori;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Feedback kepuasan sisi mahasiswa & dosen: form pengiriman (kategori, rating
 * 1–5, masukan wajib), validasi, dan riwayat privat per pengirim.
 */
class FeedbackTest extends TestCase
{
    use RefreshDatabase;

    private Mahasiswa $mahasiswa;

    private FeedbackKategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kategori = FeedbackKategori::create([
            'nama' => 'Pelayanan Admin',
            'pesan' => 'Nilai keramahan dan kecepatan pelayanan admin.',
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

    /** @param array<string, mixed> $override */
    private function payload(array $override = []): array
    {
        return array_merge([
            'feedback_kategori_id' => $this->kategori->id,
            'rating' => 5,
            'masukan' => 'Pelayanan sudah bagus.',
        ], $override);
    }

    public function test_halaman_menampilkan_opsi_dan_riwayat(): void
    {
        Feedback::create([
            'user_type' => 'mahasiswa',
            'user_id' => $this->mahasiswa->id,
            'feedback_kategori_id' => $this->kategori->id,
            'rating' => 4,
            'masukan' => 'Cukup baik.',
        ]);

        $this->get(route('mahasiswa.feedback'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/Feedback/Main/index')
                ->has('feedbacks', 1)
                ->has('kategoriOptions', 1)
                ->where('kategoriOptions.0.label', 'Pelayanan Admin')
                ->where('kategoriOptions.0.pesan', 'Nilai keramahan dan kecepatan pelayanan admin.')
                ->has('ratingOptions', 5)
                ->where('ratingOptions.0.value', 1)
                ->where('ratingOptions.0.label', 'Sangat Tidak Puas')
                ->where('ratingOptions.4.label', 'Sangat Puas'));
    }

    public function test_feedback_tersimpan_dengan_pemilik_dan_rating(): void
    {
        $this->post(route('mahasiswa.feedback.store'), $this->payload())
            ->assertRedirect();

        $this->assertDatabaseHas('feedbacks', [
            'user_type' => 'mahasiswa',
            'user_id' => $this->mahasiswa->id,
            'feedback_kategori_id' => $this->kategori->id,
            'rating' => 5,
            'masukan' => 'Pelayanan sudah bagus.',
        ]);
    }

    public function test_kategori_rating_dan_masukan_wajib(): void
    {
        $this->post(route('mahasiswa.feedback.store'), [
            'feedback_kategori_id' => '',
            'rating' => '',
            'masukan' => '',
        ])->assertSessionHasErrors(['feedback_kategori_id', 'rating', 'masukan']);
    }

    public function test_rating_di_luar_1_sampai_5_ditolak(): void
    {
        $this->post(route('mahasiswa.feedback.store'), $this->payload(['rating' => 6]))
            ->assertSessionHasErrors('rating');

        $this->post(route('mahasiswa.feedback.store'), $this->payload(['rating' => 0]))
            ->assertSessionHasErrors('rating');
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
            'rating' => 2,
            'masukan' => 'Punya orang lain.',
        ]);

        Feedback::create([
            'user_type' => 'mahasiswa',
            'user_id' => $this->mahasiswa->id,
            'feedback_kategori_id' => $this->kategori->id,
            'rating' => 4,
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
            'rating' => 5,
        ]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        auth('mahasiswa')->logout();

        $this->get(route('mahasiswa.feedback'))->assertRedirect(route('login'));
        $this->post(route('mahasiswa.feedback.store'), $this->payload())->assertRedirect(route('login'));
    }
}
