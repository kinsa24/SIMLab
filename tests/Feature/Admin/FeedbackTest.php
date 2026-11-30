<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Feedback;
use App\Models\Admin\FeedbackKategori;
use App\Models\Laboran;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Menu Feedback area staf: 4 kartu ringkasan + rekap per kategori (tab
 * Feedback) dan CRUD kategori (tab Kategori). Dapat diakses admin & laboran.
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
        int $rating,
        string $masukan = 'Masukan',
        ?Mahasiswa $oleh = null,
    ): Feedback {
        return Feedback::create([
            'user_type' => 'mahasiswa',
            'user_id' => ($oleh ?? $this->mahasiswa)->id,
            'feedback_kategori_id' => $kategori->id,
            'rating' => $rating,
            'masukan' => $masukan,
        ]);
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
                ->where('kategoriList.0.feedbacks_count', 2));
    }

    public function test_admin_dapat_membuat_mengubah_dan_menghapus_kategori(): void
    {
        $this->post(route('feedback.kategori.store'), [
            'nama' => 'Kebersihan',
            'pesan' => 'Nilai kebersihan ruang lab.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('feedback_kategoris', [
            'nama' => 'Kebersihan',
            'pesan' => 'Nilai kebersihan ruang lab.',
        ]);

        $kategori = FeedbackKategori::where('nama', 'Kebersihan')->firstOrFail();

        $this->put(route('feedback.kategori.update', $kategori->id), [
            'nama' => 'Kebersihan Ruang',
            'pesan' => '',
        ])->assertRedirect()->assertSessionHasNoErrors();

        // Pesan kosong disimpan sebagai null.
        $this->assertDatabaseHas('feedback_kategoris', [
            'id' => $kategori->id,
            'nama' => 'Kebersihan Ruang',
            'pesan' => null,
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

    public function test_kategori_yang_dipakai_feedback_tidak_bisa_dihapus(): void
    {
        $this->buatFeedback($this->kategoriBaik, 5);

        $this->delete(route('feedback.kategori.destroy', $this->kategoriBaik->id))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('feedback_kategoris', ['id' => $this->kategoriBaik->id]);
    }

    public function test_laboran_dapat_mengakses_dan_mengelola_kategori(): void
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
    }

    public function test_mahasiswa_tidak_dapat_mengakses_menu_admin(): void
    {
        auth('admin')->logout();
        $this->actingAs($this->mahasiswa, 'mahasiswa');

        $this->get(route('feedback'))->assertRedirect(route('login'));
    }
}
