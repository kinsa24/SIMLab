<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreFeedbackRequest;
use App\Models\Admin\Feedback;
use App\Models\Admin\FeedbackKategori;
use App\Models\Admin\FeedbackPertanyaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Feedback kepuasan layanan laboratorium sisi dosen & mahasiswa. Bersifat
 * privat: pengirim hanya melihat feedback miliknya sendiri, dan hanya bisa
 * mengirim (tanpa mengubah/menghapus).
 *
 * Satu kiriman = satu kategori + jawaban tiap pertanyaan kategori (skala 1–5)
 * + komentar umum opsional.
 */
class FeedbackController extends Controller
{
    public function index(): Response
    {
        $user = Auth::user();

        $feedbacks = Feedback::with(['kategori', 'jawaban'])
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('User/Feedback/Main/index', [
            'feedbacks' => $feedbacks,
            'kategoriOptions' => FeedbackKategori::with('pertanyaans')
                ->orderBy('nama')
                ->get(['id', 'nama'])
                ->map(fn (FeedbackKategori $kategori) => [
                    'value' => $kategori->id,
                    'label' => $kategori->nama,
                    'pertanyaan' => $kategori->pertanyaans
                        ->map(fn (FeedbackPertanyaan $pertanyaan) => [
                            'id' => $pertanyaan->id,
                            'pertanyaan' => $pertanyaan->pertanyaan,
                        ])
                        ->values(),
                ])
                ->values(),
            'ratingOptions' => Feedback::ratingOptions(),
        ]);
    }

    public function store(StoreFeedbackRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validated();

        DB::transaction(function () use ($user, $validated) {
            $feedback = Feedback::create([
                'user_type' => $user->getMorphClass(),
                'user_id' => $user->id,
                'feedback_kategori_id' => $validated['feedback_kategori_id'],
                'masukan' => $validated['masukan'] ?? null,
            ]);

            $jawaban = collect($validated['jawaban'] ?? []);

            if ($jawaban->isEmpty()) {
                return;
            }

            // Salinan teks pertanyaan disimpan agar riwayat tetap utuh walau
            // pertanyaan aslinya kemudian diubah/dihapus admin.
            $teksPertanyaan = FeedbackPertanyaan::whereIn('id', $jawaban->pluck('feedback_pertanyaan_id'))
                ->pluck('pertanyaan', 'id');

            $feedback->jawaban()->createMany(
                $jawaban->map(fn (array $item) => [
                    'feedback_pertanyaan_id' => $item['feedback_pertanyaan_id'],
                    'pertanyaan' => $teksPertanyaan[$item['feedback_pertanyaan_id']] ?? '',
                    'nilai' => $item['nilai'],
                ])->all()
            );
        });

        // Toast sukses ditampilkan Vue lewat onSuccess useForm (pola Request Barang).
        return back();
    }
}
