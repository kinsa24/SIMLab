<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Faq;
use App\Models\Admin\FaqKategori;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FaqPaginationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(Admin::create([
            'nip' => '90000003',
            'nama_lengkap' => 'Test Admin FAQ',
            'email' => 'adminfaq@example.com',
            'password' => Hash::make('password'),
        ]), 'admin');
    }

    private function buatFaq(FaqKategori $kategori, string $pertanyaan): Faq
    {
        return Faq::create([
            'faq_kategori_id' => $kategori->id,
            'pertanyaan' => $pertanyaan,
            'jawaban' => 'Jawaban untuk '.$pertanyaan,
            'is_aktif' => true,
        ]);
    }

    private function aturWaktu(Faq|FaqKategori $model, string $waktu): void
    {
        $model->timestamps = false;
        $model->created_at = Carbon::parse($waktu);
        $model->save();
    }

    public function test_faq_dipaginasi_10_per_halaman(): void
    {
        $kategori = FaqKategori::create(['nama' => 'Umum']);
        foreach (range(1, 12) as $i) {
            $this->buatFaq($kategori, "Pertanyaan {$i}");
        }

        $this->get('/admin/faq')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/FAQ/Main/index')
                ->has('faqs', 10)
                ->where('faqMeta.current_page', 1)
                ->where('faqMeta.last_page', 2)
                ->where('faqMeta.total', 12)
                ->where('faqMeta.per_page', 10));

        $this->get('/admin/faq?page=2')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/FAQ/Main/index')
                ->has('faqs', 2)
                ->where('faqMeta.current_page', 2));
    }

    public function test_faq_q_pertanyaan_jawaban_atau_nama_kategori(): void
    {
        $umum = FaqKategori::create(['nama' => 'Umum']);
        $covid = FaqKategori::create(['nama' => 'Covid']);

        $this->buatFaq($umum, 'Bagaimana cara meminjam alat?');
        $this->buatFaq($umum, 'Berapa lama durasi peminjaman?');
        $this->buatFaq($covid, 'Apakah laboratorium buka saat pandemi?');

        // Cocok di judul
        $this->get('/admin/faq?q=meminjam')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/FAQ/Main/index')
                ->where('faqMeta.total', 1));

        // Cocok di jawaban (kata "Jawaban untuk ...")
        $this->get('/admin/faq?q=durasi')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/FAQ/Main/index')
                ->where('faqMeta.total', 1));

        // Cocok di nama kategori via relasi
        $this->get('/admin/faq?q=Covid')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/FAQ/Main/index')
                ->where('faqMeta.total', 1));
    }

    public function test_faq_filter_kategori(): void
    {
        $umum = FaqKategori::create(['nama' => 'Umum']);
        $covid = FaqKategori::create(['nama' => 'Covid']);

        $this->buatFaq($umum, 'Pertanyaan Umum 1');
        $this->buatFaq($umum, 'Pertanyaan Umum 2');
        $this->buatFaq($covid, 'Pertanyaan Covid 1');

        $this->get("/admin/faq?kategori={$covid->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/FAQ/Main/index')
                ->has('faqs', 1)
                ->where('faqMeta.total', 1)
                ->where('faqs.0.pertanyaan', 'Pertanyaan Covid 1'));
    }

    public function test_tab_kategori_dipaginasi_param_terpisah(): void
    {
        $kategori = FaqKategori::create(['nama' => 'Umum']);
        $this->buatFaq($kategori, 'FAQ Satu');

        foreach (range(1, 12) as $i) {
            FaqKategori::create(['nama' => "Kategori {$i}"]);
        }

        // Param kategori_page menggerakkan tab kategori, tab FAQ tetap halaman 1
        $this->get('/admin/faq?kategori_page=2')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/FAQ/Main/index')
                // 13 kategori (1 default + 12) → halaman 2 berisi 3
                ->has('kategoriList', 3)
                ->where('kategoriMeta.current_page', 2)
                ->where('kategoriMeta.last_page', 2)
                ->where('kategoriMeta.total', 13)
                ->where('faqMeta.current_page', 1));

        // Param page menggerakkan tab FAQ saja
        $this->get('/admin/faq?page=2&kategori_page=1')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/FAQ/Main/index')
                ->where('faqMeta.current_page', 2)
                ->where('kategoriMeta.current_page', 1));
    }

    public function test_tab_kategori_q_dan_faqs_count(): void
    {
        $target = FaqKategori::create(['nama' => 'Elektronika']);
        $this->buatFaq($target, 'FAQ Elektronika 1');
        $this->buatFaq($target, 'FAQ Elektronika 2');
        FaqKategori::create(['nama' => 'Mekatronika']);
        FaqKategori::create(['nama' => 'Listrik']);

        $this->get('/admin/faq?kategori_q=tronik')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/FAQ/Main/index')
                ->has('kategoriList', 2)
                ->where('kategoriMeta.total', 2)
                ->where('kategoriList.0.nama', 'Mekatronika')
                ->where('kategoriList.0.faqs_count', 0)
                ->where('kategoriList.1.nama', 'Elektronika')
                ->where('kategoriList.1.faqs_count', 2));
    }

    public function test_kategori_all_tetap_penuh_untuk_opsi_filter(): void
    {
        $kategori = FaqKategori::create(['nama' => 'Umum']);
        foreach (range(1, 12) as $i) {
            FaqKategori::create(['nama' => "Kategori {$i}"]);
        }
        foreach (range(1, 11) as $i) {
            $this->buatFaq($kategori, "Pertanyaan {$i}");
        }

        $this->get('/admin/faq?page=2')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/FAQ/Main/index')
                // Tabel faq terpaginasi...
                ->has('faqs', 1)
                // ...tapi daftar opsi kategori penuh (untuk dropdown filter & form)
                ->has('kategoriAll', 13));
    }

    public function test_faq_diurutkan_terbaru_di_atas(): void
    {
        $kategori = FaqKategori::create(['nama' => 'Umum']);
        $lama = $this->buatFaq($kategori, 'FAQ Lama');
        $baru = $this->buatFaq($kategori, 'FAQ Baru');

        $this->aturWaktu($lama, '2026-01-01 08:00:00');
        $this->aturWaktu($baru, '2026-02-01 08:00:00');

        $this->get('/admin/faq')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/FAQ/Main/index')
                ->where('faqs.0.id', $baru->id)
                ->where('faqs.1.id', $lama->id));
    }

    public function test_kategori_diurutkan_terbaru_di_atas(): void
    {
        $lama = FaqKategori::create(['nama' => 'Kategori Lama']);
        $baru = FaqKategori::create(['nama' => 'Kategori Baru']);

        $this->aturWaktu($lama, '2026-01-01 08:00:00');
        $this->aturWaktu($baru, '2026-02-01 08:00:00');

        $this->get('/admin/faq')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/FAQ/Main/index')
                ->where('kategoriList.0.id', $baru->id)
                ->where('kategoriList.1.id', $lama->id)
                ->where('kategoriAll.0.id', $baru->id)
                ->where('kategoriAll.1.id', $lama->id));
    }

    public function test_admin_dapat_mengatur_nomor_whatsapp_faq(): void
    {
        $this->get('/admin/faq')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/FAQ/Main/index')
                ->where('faqWaNomor', null));

        $this->post('/admin/faq/kontak', [
            'faq_wa_nomor' => '0812-3456-7890',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pengaturan_landings', [
            'id' => 1,
            'faq_wa_nomor' => '0812-3456-7890',
        ]);

        $this->get('/admin/faq')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('faqWaNomor', '0812-3456-7890'));

        $this->post('/admin/faq/kontak', [
            'faq_wa_nomor' => '',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pengaturan_landings', [
            'id' => 1,
            'faq_wa_nomor' => null,
        ]);
    }
}
