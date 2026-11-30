<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FaqKategoriRequest;
use App\Models\Admin\FaqKategori;
use Illuminate\Http\RedirectResponse;

class FaqKategoriController extends Controller
{
    public function store(FaqKategoriRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        FaqKategori::create($validated);

        return redirect()->back()->with('success', 'Kategori FAQ berhasil ditambahkan.');
    }

    public function update(FaqKategoriRequest $request, FaqKategori $faqKategori): RedirectResponse
    {
        $validated = $request->validated();

        $faqKategori->update($validated);

        return redirect()->back()->with('success', 'Kategori FAQ berhasil diperbarui.');
    }

    public function destroy(FaqKategori $faqKategori): RedirectResponse
    {
        if ($faqKategori->faqs()->exists()) {
            return redirect()->back()->with('error', 'Kategori masih memiliki FAQ.');
        }

        $faqKategori->delete();

        return redirect()->back()->with('success', 'Kategori FAQ berhasil dihapus.');
    }
}
