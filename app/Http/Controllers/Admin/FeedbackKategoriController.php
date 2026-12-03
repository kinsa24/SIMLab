<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FeedbackKategoriRequest;
use App\Models\Admin\FeedbackKategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Kategori layanan feedback (CRUD). Kategori boleh dihapus walau sudah punya
 * feedback; seluruh feedback pada kategori itu ikut dihapus agar tidak ada
 * data yatim. Pertanyaan kategori terhapus otomatis lewat foreign key.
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
        DB::transaction(function () use ($feedbackKategori) {
            // Hapus feedback kategori ini lebih dulu (jawaban ikut terhapus
            // lewat cascade), lalu kategorinya.
            $feedbackKategori->feedbacks()->delete();
            $feedbackKategori->delete();
        });

        return redirect()->back()->with('success', 'Kategori feedback berhasil dihapus.');
    }
}
