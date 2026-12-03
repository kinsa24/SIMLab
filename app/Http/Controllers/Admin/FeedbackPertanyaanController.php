<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FeedbackPertanyaanRequest;
use App\Models\Admin\FeedbackKategori;
use App\Models\Admin\FeedbackPertanyaan;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kelola pertanyaan penilaian per kategori layanan feedback. Satu halaman
 * khusus untuk satu kategori (dibuka dari aksi "Kelola Pertanyaan" di tab
 * Kategori). Bisa diakses admin & laboran.
 */
class FeedbackPertanyaanController extends Controller
{
    public function index(FeedbackKategori $feedbackKategori): Response
    {
        return Inertia::render('Admin/Feedback/Pertanyaan/index', [
            'kategori' => [
                'id' => $feedbackKategori->id,
                'nama' => $feedbackKategori->nama,
            ],
            'pertanyaans' => $feedbackKategori->pertanyaans()
                ->withCount('jawaban')
                ->get()
                ->map(fn (FeedbackPertanyaan $pertanyaan) => [
                    'id' => $pertanyaan->id,
                    'feedback_kategori_id' => $pertanyaan->feedback_kategori_id,
                    'pertanyaan' => $pertanyaan->pertanyaan,
                    'jawaban_count' => $pertanyaan->jawaban_count,
                ]),
        ]);
    }

    public function store(FeedbackPertanyaanRequest $request, FeedbackKategori $feedbackKategori): RedirectResponse
    {
        $feedbackKategori->pertanyaans()->create($request->validated());

        return back()->with('success', 'Pertanyaan ditambahkan.');
    }

    public function update(FeedbackPertanyaanRequest $request, FeedbackPertanyaan $feedbackPertanyaan): RedirectResponse
    {
        $feedbackPertanyaan->update($request->validated());

        return back()->with('success', 'Pertanyaan diperbarui.');
    }

    public function destroy(FeedbackPertanyaan $feedbackPertanyaan): RedirectResponse
    {
        $feedbackPertanyaan->delete();

        return back()->with('success', 'Pertanyaan dihapus.');
    }
}
