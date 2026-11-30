<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FeedbackKategoriRequest;
use App\Models\Admin\FeedbackKategori;
use Illuminate\Http\RedirectResponse;

/**
 * Kategori layanan feedback (CRUD). Dihapus hanya bila belum dipakai feedback
 * mana pun, supaya konteks kategori pada feedback lama tidak hilang.
 */
class FeedbackKategoriController extends Controller
{
    public function store(FeedbackKategoriRequest $request): RedirectResponse
    {
        FeedbackKategori::create($request->validated());

        return redirect()->back()->with('success', 'Kategori feedback berhasil ditambahkan.');
    }

    public function update(FeedbackKategoriRequest $request, FeedbackKategori $feedbackKategori): RedirectResponse
    {
        $feedbackKategori->update($request->validated());

        return redirect()->back()->with('success', 'Kategori feedback berhasil diperbarui.');
    }

    public function destroy(FeedbackKategori $feedbackKategori): RedirectResponse
    {
        if ($feedbackKategori->feedbacks()->exists()) {
            return redirect()->back()->with('error', 'Kategori tidak dapat dihapus karena sudah dipakai feedback.');
        }

        $feedbackKategori->delete();

        return redirect()->back()->with('success', 'Kategori feedback berhasil dihapus.');
    }
}
