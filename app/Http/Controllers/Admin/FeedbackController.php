<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Feedback;
use App\Models\Admin\FeedbackKategori;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Feedback kepuasan layanan laboratorium sisi staf (admin & laboran).
 *
 * Dua tab dalam satu halaman: daftar feedback (read-only, dengan 4 kartu
 * ringkasan + rekap per kategori) dan CRUD kategori. Tidak ada aksi apa pun
 * pada feedback itu sendiri — sistem hanya mengumpulkan dan menampilkan.
 */
class FeedbackController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $kategoriId = (int) $request->query('kategori', 0);
        $kategoriQ = trim((string) $request->query('kategori_q', ''));

        $feedbacks = Feedback::with(['user', 'kategori'])
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('masukan', 'like', $like)
                        ->orWhereHasMorph('user', [Mahasiswa::class, Dosen::class], function ($user) use ($like) {
                            $user->where('nama_lengkap', 'like', $like)
                                ->orWhere('identifier', 'like', $like);
                        })
                        ->orWhereHas('kategori', fn ($kategori) => $kategori->where('nama', 'like', $like));
                });
            })
            ->when($kategoriId > 0, fn ($query) => $query->where('feedback_kategori_id', $kategoriId))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        // Tab kategori: paginator sendiri (param kategori_page) agar tidak bentrok.
        $kategoriRows = FeedbackKategori::withCount('feedbacks')
            ->when($kategoriQ !== '', fn ($query) => $query->where('nama', 'like', '%'.$kategoriQ.'%'))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'kategori_page')
            ->withQueryString();

        return Inertia::render('Admin/Feedback/Main/index', [
            'feedbacks' => $feedbacks->items(),
            'feedbackMeta' => $this->paginatorMeta($feedbacks),
            'kategoriList' => $kategoriRows->items(),
            'kategoriMeta' => $this->paginatorMeta($kategoriRows),
            'kategoriAll' => FeedbackKategori::orderBy('nama')->get(['id', 'nama']),
            'statistik' => $this->statistik(),
            'rekap' => $this->rekapPerKategori(),
            'ratingOptions' => Feedback::ratingOptions(),
        ]);
    }

    /**
     * Angka 4 kartu: total feedback, rata-rata kepuasan, jumlah puas (rating
     * 4–5) + persennya, dan kategori dengan rata-rata terendah.
     *
     * @return array<string, mixed>
     */
    private function statistik(): array
    {
        $agregat = Feedback::query()
            ->selectRaw('COUNT(*) as total, AVG(rating) as rata')
            ->first();

        $total = (int) ($agregat->total ?? 0);
        $rata = $agregat->rata !== null ? round((float) $agregat->rata, 1) : null;

        $puas = Feedback::where('rating', '>=', Feedback::RATING_PUAS_MIN)->count();
        $puasPersen = $total > 0 ? (int) round($puas / $total * 100) : 0;

        $terendah = FeedbackKategori::query()
            ->join('feedbacks', 'feedbacks.feedback_kategori_id', '=', 'feedback_kategoris.id')
            ->selectRaw('feedback_kategoris.nama as nama, AVG(feedbacks.rating) as rata')
            ->groupBy('feedback_kategoris.id', 'feedback_kategoris.nama')
            ->orderBy('rata')
            ->first();

        return [
            'total' => $total,
            'rata' => $rata,
            'puas' => $puas,
            'puas_persen' => $puasPersen,
            'kategori_terendah' => $terendah
                ? ['nama' => $terendah->nama, 'rata' => round((float) $terendah->rata, 1)]
                : null,
        ];
    }

    /**
     * Rekap kepuasan per kategori (rata-rata + jumlah), diurutkan dari yang
     * terendah agar kategori bermasalah muncul lebih dulu. Hanya kategori yang
     * sudah punya feedback yang tampil. Murni tampilan statistik.
     *
     * @return array<int, array{id: int, nama: string, rata: float, jumlah: int}>
     */
    private function rekapPerKategori(): array
    {
        return FeedbackKategori::query()
            ->join('feedbacks', 'feedbacks.feedback_kategori_id', '=', 'feedback_kategoris.id')
            ->selectRaw('feedback_kategoris.id as id, feedback_kategoris.nama as nama, AVG(feedbacks.rating) as rata, COUNT(feedbacks.id) as jumlah')
            ->groupBy('feedback_kategoris.id', 'feedback_kategoris.nama')
            ->orderBy('rata')
            ->orderBy('feedback_kategoris.nama')
            ->get()
            ->map(fn ($baris) => [
                'id' => (int) $baris->id,
                'nama' => $baris->nama,
                'rata' => round((float) $baris->rata, 1),
                'jumlah' => (int) $baris->jumlah,
            ])
            ->all();
    }
}
