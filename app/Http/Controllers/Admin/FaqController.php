<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FaqKontakRequest;
use App\Http\Requests\Admin\FaqRequest;
use App\Models\Admin\Faq;
use App\Models\Admin\FaqKategori;
use App\Models\Admin\PengaturanLanding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FaqController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $kategoriId = (int) $request->query('kategori', 0);
        $kategoriQ = trim((string) $request->query('kategori_q', ''));

        $faqs = Faq::with('kategori')
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('pertanyaan', 'like', $like)
                        ->orWhere('jawaban', 'like', $like)
                        ->orWhereHas('kategori', fn ($k) => $k->where('nama', 'like', $like));
                });
            })
            ->when($kategoriId > 0, fn ($query) => $query->where('faq_kategori_id', $kategoriId))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        // Tab kategori: paginator sendiri (param kategori_page) agar tidak bentrok dengan tab FAQ
        $kategoriRows = FaqKategori::withCount('faqs')
            ->when($kategoriQ !== '', fn ($query) => $query->where('nama', 'like', '%'.$kategoriQ.'%'))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'kategori_page')
            ->withQueryString();

        return Inertia::render('Admin/FAQ/Main/index', [
            'faqs' => $faqs->items(),
            'faqMeta' => $this->paginatorMeta($faqs),
            'kategoriList' => $kategoriRows->items(),
            'kategoriMeta' => $this->paginatorMeta($kategoriRows),
            'kategoriAll' => FaqKategori::orderByDesc('created_at')->orderByDesc('id')->get(),
            'faqWaNomor' => PengaturanLanding::nilaiPublik()['faq_wa_nomor'],
        ]);
    }

    public function updateKontak(FaqKontakRequest $request): RedirectResponse
    {
        $pengaturan = PengaturanLanding::query()->firstOrNew(['id' => 1]);

        // Bila baris pengaturan belum ada, isi dulu dengan nilai bawaan agar
        // menyimpan kontak FAQ tidak mengosongkan layanan/footer.
        if (! $pengaturan->exists) {
            $pengaturan->fill(PengaturanLanding::DEFAULTS);
        }

        $pengaturan->faq_wa_nomor = $request->validated('faq_wa_nomor');
        $pengaturan->save();

        return redirect()->back()->with('success', 'Nomor WhatsApp FAQ berhasil disimpan.');
    }

    public function store(FaqRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_aktif'] = $validated['is_aktif'] ?? true;

        Faq::create($validated);

        return redirect()->back()->with('success', 'FAQ berhasil ditambahkan.');
    }

    public function update(FaqRequest $request, Faq $faq): RedirectResponse
    {
        $validated = $request->validated();

        $faq->update($validated);

        return redirect()->back()->with('success', 'FAQ berhasil diperbarui.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return redirect()->back()->with('success', 'FAQ berhasil dihapus.');
    }

    public function toggle(Faq $faq): RedirectResponse
    {
        $faq->update(['is_aktif' => ! $faq->is_aktif]);

        return redirect()->back()->with(
            'success',
            $faq->is_aktif
            ? 'FAQ berhasil diaktifkan.'
            : 'FAQ berhasil dinonaktifkan.'
        );
    }
}
