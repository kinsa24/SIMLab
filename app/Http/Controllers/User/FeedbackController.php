<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreFeedbackRequest;
use App\Models\Admin\Feedback;
use App\Models\Admin\FeedbackKategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Feedback kepuasan layanan laboratorium sisi dosen & mahasiswa. Bersifat
 * privat: pengirim hanya melihat feedback miliknya sendiri, dan hanya bisa
 * mengirim (tanpa mengubah/menghapus).
 */
class FeedbackController extends Controller
{
    public function index(): Response
    {
        $user = Auth::user();

        $feedbacks = Feedback::with('kategori')
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('User/Feedback/Main/index', [
            'feedbacks' => $feedbacks,
            'kategoriOptions' => FeedbackKategori::orderBy('nama')
                ->get(['id', 'nama', 'pesan'])
                ->map(fn (FeedbackKategori $kategori) => [
                    'value' => $kategori->id,
                    'label' => $kategori->nama,
                    'pesan' => $kategori->pesan,
                ])
                ->values(),
            'ratingOptions' => Feedback::ratingOptions(),
        ]);
    }

    public function store(StoreFeedbackRequest $request): RedirectResponse
    {
        $user = Auth::user();

        Feedback::create([
            'user_type' => $user->getMorphClass(),
            'user_id' => $user->id,
            'feedback_kategori_id' => $request->validated('feedback_kategori_id'),
            'rating' => $request->validated('rating'),
            'masukan' => $request->validated('masukan'),
        ]);

        // Toast sukses ditampilkan Vue lewat onSuccess useForm (pola Request Barang).
        return back();
    }
}
