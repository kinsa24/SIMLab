<?php

namespace Tests\Feature\User;

use App\Models\Admin\Faq;
use App\Models\Admin\FaqKategori;
use App\Models\Admin\PengaturanLanding;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FaqPublikOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_faq_dan_kategori_publik_diurutkan_terbaru_di_atas(): void
    {
        $mahasiswa = Mahasiswa::create([
            'identifier' => '70000088',
            'nama_lengkap' => 'Test FAQ Publik',
            'email' => 'faq-publik@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($mahasiswa, 'mahasiswa');

        $kategoriLama = FaqKategori::create(['nama' => 'Kategori Lama']);
        $kategoriBaru = FaqKategori::create(['nama' => 'Kategori Baru']);

        $faqLama = $this->buatFaq($kategoriBaru, 'FAQ Lama');
        $faqBaru = $this->buatFaq($kategoriBaru, 'FAQ Baru');
        $faqKategoriLama = $this->buatFaq($kategoriLama, 'FAQ Kategori Lama');

        $this->aturWaktu($kategoriLama, '2026-01-01 08:00:00');
        $this->aturWaktu($kategoriBaru, '2026-02-01 08:00:00');
        $this->aturWaktu($faqLama, '2026-01-01 08:00:00');
        $this->aturWaktu($faqBaru, '2026-02-01 08:00:00');
        $this->aturWaktu($faqKategoriLama, '2026-01-01 08:00:00');

        $this->get('/mahasiswa/faq')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('FAQ/index')
                ->where('kategori.0.id', $kategoriBaru->id)
                ->where('kategori.0.faqs.0.id', $faqBaru->id)
                ->where('kategori.0.faqs.1.id', $faqLama->id)
                ->where('kategori.1.id', $kategoriLama->id)
                ->where('kategori.1.faqs.0.id', $faqKategoriLama->id)
                ->where('kontakAdmin', null));
    }

    public function test_kontak_whatsapp_faq_diambil_dari_pengaturan(): void
    {
        $mahasiswa = Mahasiswa::create([
            'identifier' => '70000089',
            'nama_lengkap' => 'Test Kontak FAQ',
            'email' => 'faq-kontak@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($mahasiswa, 'mahasiswa');

        PengaturanLanding::query()->create([
            'id' => 1,
            'faq_wa_nomor' => '0812-3456-7890',
        ]);

        $this->get('/mahasiswa/faq')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('FAQ/index')
                ->where('kontakAdmin.nomor', '0812-3456-7890')
                ->where('kontakAdmin.href', 'https://wa.me/6281234567890'));

        // Nomor dengan awalan +62 juga dinormalisasi ke format wa.me.
        PengaturanLanding::query()->findOrFail(1)->update([
            'faq_wa_nomor' => '+62 812 3456 7890',
        ]);

        $this->get('/mahasiswa/faq')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('kontakAdmin.href', 'https://wa.me/6281234567890'));

        // Nomor kosong menyembunyikan bagian kontak.
        PengaturanLanding::query()->findOrFail(1)->update([
            'faq_wa_nomor' => null,
        ]);

        $this->get('/mahasiswa/faq')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('kontakAdmin', null));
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
}
