<?php

namespace App\Http\Controllers;

use App\Models\Admin\FaqKategori;
use App\Models\Admin\PengaturanLanding;
use Inertia\Inertia;
use Inertia\Response;

class FaqPublikController extends Controller
{
    public function index(): Response
    {
        $kategori = FaqKategori::query()
            ->whereHas('faqs', fn ($query) => $query->where('is_aktif', true))
            ->with(['faqs' => fn ($query) => $query->where('is_aktif', true)->orderByDesc('created_at')->orderByDesc('id')])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($item) => [
                'id' => $item->id,
                'nama' => $item->nama,
                'faqs' => $item->faqs->map(fn ($faq) => [
                    'id' => $faq->id,
                    'pertanyaan' => $faq->pertanyaan,
                    'jawaban' => $faq->jawaban,
                ])->values(),
            ])
            ->values();

        return Inertia::render('FAQ/index', [
            'kategori' => $kategori,
            'kontakAdmin' => $this->kontakAdmin(),
        ]);
    }

    /**
     * Nomor WhatsApp admin dari pengaturan. Null bila belum diatur.
     *
     * @return array{nomor: string, href: string}|null
     */
    private function kontakAdmin(): ?array
    {
        $nomor = trim((string) (PengaturanLanding::nilaiPublik()['faq_wa_nomor'] ?? ''));

        if ($nomor === '') {
            return null;
        }

        $digit = preg_replace('/\D+/', '', $nomor);

        if (! is_string($digit) || $digit === '') {
            return null;
        }

        if (str_starts_with($digit, '0')) {
            $digit = '62'.substr($digit, 1);
        } elseif (! str_starts_with($digit, '62')) {
            $digit = '62'.$digit;
        }

        return [
            'nomor' => $nomor,
            'href' => 'https://wa.me/'.$digit,
        ];
    }
}
