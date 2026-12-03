<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Feedback;
use App\Models\Admin\FeedbackKategori;
use App\Models\Admin\FeedbackPertanyaan;
use App\Models\Laboran;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Menu Feedback area staf: 4 kartu ringkasan + rekap per kategori (tab
 * Feedback), CRUD kategori, dan CRUD pertanyaan per kategori. Dapat diakses
 * admin & laboran.
 */
class FeedbackTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private FeedbackKategori $kategoriBaik;

    private FeedbackKategori $kategoriBuruk;

    private Mahasiswa $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '90000009',
            'nama_lengkap' => 'Admin Feedback',
            'email' => 'adminfeedback@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->kategoriBaik = FeedbackKategori::create(['nama' => 'Sarana Lab']);
        $this->kategoriBuruk = FeedbackKategori::create(['nama' => 'Pelayanan Admin']);

        FeedbackPertanyaan::create([
            'feedback_kategori_id' => $this->kategoriBaik->id,
            'pertanyaan' => 'Bagaimana sarana laboratorium?',
        ]);
        FeedbackPertanyaan::create([
            'feedback_kategori_id' => $this->kategoriBuruk->id,
            'pertanyaan' => 'Bagaimana pelayanan admin?',
        ]);

        $this->mahasiswa = Mahasiswa::create([
            'identifier' => '71000001',
            'nama_lengkap' => 'Pengirim Satu',
            'prodi' => 'TI',
            'email' => 'pengirim1@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($this->admin, 'admin');
    }

    /** @return array<string, mixed> */
    private function props(string $url): array
    {
        return $this->get($url)->assertOk()->viewData('page')['props'];
    }

    private function buatFeedback(
        FeedbackKategori $kategori,
        int $nilai,
        string $masukan = 'Masukan',
        ?Mahasiswa $oleh = null,
    ): Feedback {
        $feedback = Feedback::create([
            'user_type' => 'mahasiswa',
            'user_id' => ($oleh ?? $this->mahasiswa)->id,
            'feedback_kategori_id' => $kategori->id,
            'masukan' => $masukan,
        ]);

        $pertanyaan = $kategori->pertanyaans()->firstOrFail();

        $feedback->jawaban()->create([
            'feedback_pertanyaan_id' => $pertanyaan->id,
            'pertanyaan' => $pertanyaan->pertanyaan,
            'nilai' => $nilai,
        ]);

        return $feedback;
    }

    public function test_statistik_dan_rekap_terendah_dulu(): void
    {
        // Sarana Lab: 5, 5 (rata 5,0) — Pelayanan Admin: 2, 2 (rata 2,0)
        $this->buatFeedback($this->kategoriBaik, 5);
        $this->buatFeedback($this->kategoriBaik, 5);
        $this->buatFeedback($this->kategoriBuruk, 2);
        $this->buatFeedback($this->kategoriBuruk, 2);

        $props = $this->props(route('feedback'));

        $this->assertSame(4, $props['statistik']['total']);
        $this->assertEqualsWithDelta(3.5, $props['statistik']['rata'], 0.0001);
        $this->assertSame(2, $props['statistik']['puas']);
        $this->assertSame(50, $props['statistik']['puas_persen']);
        $this->assertSame('Pelayanan Admin', $props['statistik']['kategori_terendah']['nama']);
        $this->assertEqualsWithDelta(2.0, $props['statistik']['kategori_terendah']['rata'], 0.0001);

        // Rekap diurutkan dari rata-rata terendah.
        $this->assertCount(2, $props['rekap']);
        $this->assertSame('Pelayanan Admin', $props['rekap'][0]['nama']);
        $this->assertEqualsWithDelta(2.0, $props['rekap'][0]['rata'], 0.0001);
        $this->assertSame(2, $props['rekap'][0]['jumlah']);
        $this->assertSame('Sarana Lab', $props['rekap'][1]['nama']);
        $this->assertEqualsWithDelta(5.0, $props['rekap'][1]['rata'], 0.0001);
    }

    public function test_statistik_kosong_saat_belum_ada_feedback(): void
    {
        $this->get(route('feedback'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Feedback/Main/index')
                ->has('feedbacks', 0)
                ->has('rekap', 0)
                ->where('statistik.total', 0)
                ->where('statistik.rata', null)
                ->where('statistik.puas', 0)
                ->where('statistik.puas_persen', 0)
                ->where('statistik.kategori_terendah', null));
    }

    public function test_rekap_hanya_kategori_yang_punya_feedback(): void
    {
        FeedbackKategori::create(['nama' => 'Tanpa Feedback']);
        $this->buatFeedback($this->kategoriBaik, 4);

        $props = $this->props(route('feedback'));

        $this->assertCount(1, $props['rekap']);
        $this->assertSame('Sarana Lab', $props['rekap'][0]['nama']);
    }

    public function test_pencarian_masukan_nama_identifier_dan_kategori(): void
    {
        $lain = Mahasiswa::create([
            'identifier' => '71000042',
            'nama_lengkap' => 'Budi Santoso',
            'prodi' => 'TI',
            'email' => 'budi@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->buatFeedback($this->kategoriBaik, 5, 'Kursi praktikum banyak yang rusak', $lain);
        $this->buatFeedback($this->kategoriBuruk, 3, 'Pelayanan lambat');

        $jumlah = fn (string $q): int => $this->props(route('feedback', ['q' => $q]))['feedbackMeta']['total'];

        $this->assertSame(1, $jumlah('Kursi'));
        $this->assertSame(1, $jumlah('Budi'));
        $this->assertSame(1, $jumlah('71000042'));
        $this->assertSame(1, $jumlah('Sarana Lab'));
        $this->assertSame(1, $jumlah('sarana laboratorium'));
    }

    public function test_filter_kategori(): void
    {
        $this->buatFeedback($this->kategoriBaik, 5);
        $this->buatFeedback($this->kategoriBuruk, 2);

        $this->get(route('feedback', ['kategori' => $this->kategoriBuruk->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('feedbacks', 1)
                ->where('feedbackMeta.total', 1)
                ->where('feedbacks.0.feedback_kategori_id', $this->kategoriBuruk->id));
    }

    public function test_dua_paginator_terpisah(): void
    {
        foreach (range(1, 11) as $i) {
            $this->buatFeedback($this->kategoriBaik, 5, "Masukan {$i}");
        }

        foreach (range(1, 10) as $i) {
            FeedbackKategori::create(['nama' => "Kategori {$i}"]);
        }

        // 12 kategori (2 default + 10) → halaman 2 berisi 2.
        $this->get(route('feedback', ['page' => 2, 'kategori_page' => 2]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('feedbacks', 1)
                ->where('feedbackMeta.current_page', 2)
                ->has('kategoriList', 2)
                ->where('kategoriMeta.current_page', 2)
                ->where('kategoriMeta.total', 12)
                // Daftar opsi filter tetap penuh.
                ->has('kategoriAll', 12));
    }

    public function test_kategori_q_mencari_dan_menghitung_jumlah_feedback(): void
    {
        $this->buatFeedback($this->kategoriBaik, 5);
        $this->buatFeedback($this->kategoriBaik, 4);
        FeedbackKategori::create(['nama' => 'Kebersihan']);

        $this->get(route('feedback', ['kategori_q' => 'Sarana']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('kategoriList', 1)
                ->where('kategoriMeta.total', 1)
                ->where('kategoriList.0.nama', 'Sarana Lab')
                ->where('kategoriList.0.feedbacks_count', 2)
                ->where('kategoriList.0.pertanyaans_count', 1));
    }

    public function test_admin_dapat_membuat_mengubah_dan_menghapus_kategori(): void
    {
        $this->post(route('feedback.kategori.store'), [
            'nama' => 'Kebersihan',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('feedback_kategoris', [
            'nama' => 'Kebersihan',
        ]);

        $kategori = FeedbackKategori::where('nama', 'Kebersihan')->firstOrFail();

        $this->put(route('feedback.kategori.update', $kategori->id), [
            'nama' => 'Kebersihan Ruang',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('feedback_kategoris', [
            'id' => $kategori->id,
            'nama' => 'Kebersihan Ruang',
        ]);

        $this->delete(route('feedback.kategori.destroy', $kategori->id))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('feedback_kategoris', ['id' => $kategori->id]);
    }

    public function test_nama_kategori_harus_unik(): void
    {
        $this->post(route('feedback.kategori.store'), ['nama' => 'Sarana Lab'])
            ->assertSessionHasErrors('nama');

        $this->post(route('feedback.kategori.store'), ['nama' => ''])
            ->assertSessionHasErrors('nama');
    }

    public function test_kategori_yang_punya_feedback_tetap_bisa_dihapus_beserta_feedbacknya(): void
    {
        $feedback = $this->buatFeedback($this->kategoriBaik, 5);

        $this->delete(route('feedback.kategori.destroy', $this->kategoriBaik->id))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('feedback_kategoris', ['id' => $this->kategoriBaik->id]);
        $this->assertDatabaseMissing('feedbacks', ['id' => $feedback->id]);
        $this->assertDatabaseMissing('feedback_jawabans', ['feedback_id' => $feedback->id]);
        // Pertanyaan kategori ikut terhapus lewat cascade.
        $this->assertDatabaseMissing('feedback_pertanyaans', ['feedback_kategori_id' => $this->kategoriBaik->id]);
    }

    public function test_halaman_kelola_pertanyaan_menampilkan_daftar(): void
    {
        $this->get(route('feedback.kategori.pertanyaan', $this->kategoriBaik->id))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Feedback/Pertanyaan/index')
                ->where('kategori.id', $this->kategoriBaik->id)
                ->where('kategori.nama', 'Sarana Lab')
                ->has('pertanyaans', 1)
                ->where('pertanyaans.0.pertanyaan', 'Bagaimana sarana laboratorium?'));
    }

    public function test_admin_dapat_membuat_mengubah_dan_menghapus_pertanyaan(): void
    {
        $this->post(route('feedback.kategori.pertanyaan.store', $this->kategoriBaik->id), [
            'pertanyaan' => 'Bagaimana kebersihan ruang?',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('feedback_pertanyaans', [
            'feedback_kategori_id' => $this->kategoriBaik->id,
            'pertanyaan' => 'Bagaimana kebersihan ruang?',
        ]);

        $pertanyaan = FeedbackPertanyaan::where('pertanyaan', 'Bagaimana kebersihan ruang?')->firstOrFail();

        $this->put(route('feedback.pertanyaan.update', $pertanyaan->id), [
            'pertanyaan' => 'Bagaimana kebersihan laboratorium?',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('feedback_pertanyaans', [
            'id' => $pertanyaan->id,
            'pertanyaan' => 'Bagaimana kebersihan laboratorium?',
        ]);

        $this->delete(route('feedback.pertanyaan.destroy', $pertanyaan->id))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('feedback_pertanyaans', ['id' => $pertanyaan->id]);
    }

    public function test_pertanyaan_harus_unik_dalam_satu_kategori(): void
    {
        $this->post(route('feedback.kategori.pertanyaan.store', $this->kategoriBaik->id), [
            'pertanyaan' => 'Bagaimana sarana laboratorium?',
        ])->assertSessionHasErrors('pertanyaan');

        $this->post(route('feedback.kategori.pertanyaan.store', $this->kategoriBaik->id), [
            'pertanyaan' => '',
        ])->assertSessionHasErrors('pertanyaan');

        // Pertanyaan yang sama boleh dipakai di kategori lain.
        $this->post(route('feedback.kategori.pertanyaan.store', $this->kategoriBuruk->id), [
            'pertanyaan' => 'Bagaimana sarana laboratorium?',
        ])->assertSessionHasNoErrors();
    }

    public function test_menghapus_pertanyaan_tidak_menghapus_riwayat_jawaban(): void
    {
        $feedback = $this->buatFeedback($this->kategoriBaik, 5);
        $pertanyaan = $this->kategoriBaik->pertanyaans()->firstOrFail();

        $this->delete(route('feedback.pertanyaan.destroy', $pertanyaan->id))->assertRedirect();

        $this->assertDatabaseMissing('feedback_pertanyaans', ['id' => $pertanyaan->id]);

        // Jawaban tetap tersimpan dengan salinan teks pertanyaan.
        $this->assertDatabaseHas('feedback_jawabans', [
            'feedback_id' => $feedback->id,
            'feedback_pertanyaan_id' => null,
            'pertanyaan' => 'Bagaimana sarana laboratorium?',
            'nilai' => 5,
        ]);
    }

    public function test_laboran_dapat_mengakses_dan_mengelola_kategori_dan_pertanyaan(): void
    {
        $laboran = Laboran::create([
            'username' => 'rina.lab',
            'nama_lengkap' => 'Rina Laboran',
            'email' => 'rina.lab@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);

        auth('admin')->logout();
        $this->actingAs($laboran, 'laboran');

        $this->get(route('laboran.feedback'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/Feedback/Main/index'));

        $this->post(route('laboran.feedback.kategori.store'), ['nama' => 'Kebersihan'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('feedback_kategoris', ['nama' => 'Kebersihan']);

        $this->get(route('laboran.feedback.kategori.pertanyaan', $this->kategoriBaik->id))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/Feedback/Pertanyaan/index'));

        $this->post(route('laboran.feedback.kategori.pertanyaan.store', $this->kategoriBaik->id), [
            'pertanyaan' => 'Bagaimana kenyamanan ruang?',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('feedback_pertanyaans', [
            'feedback_kategori_id' => $this->kategoriBaik->id,
            'pertanyaan' => 'Bagaimana kenyamanan ruang?',
        ]);
    }

    public function test_mahasiswa_tidak_dapat_mengakses_menu_admin(): void
    {
        auth('admin')->logout();
        $this->actingAs($this->mahasiswa, 'mahasiswa');

        $this->get(route('feedback'))->assertRedirect(route('login'));
    }
}
