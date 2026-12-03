<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Feedback;
use App\Models\Admin\FeedbackJawaban;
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
 * ringkasan + rekap per kategori) dan CRUD kategori. Penilaian berasal dari
 * jawaban tiap pertanyaan (skala 1–5); tiap baris menampilkan rata-ratanya.
 */
class FeedbackController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $kategoriId = (int) $request->query('kategori', 0);
        $kategoriQ = trim((string) $request->query('kategori_q', ''));

        $feedbacks = Feedback::with(['user', 'kategori', 'jawaban'])
            ->withAvg('jawaban', 'nilai')
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('masukan', 'like', $like)
                        ->orWhereHas('jawaban', fn ($jawaban) => $jawaban->where('pertanyaan', 'like', $like))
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
        $kategoriRows = FeedbackKategori::withCount(['feedbacks', 'pertanyaans'])
            ->when($kategoriQ !== '', fn ($query) => $query->where('nama', 'like', '%'.$kategoriQ.'%'))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'kategori_page')
            ->withQueryString();

        return Inertia::render('Admin/Feedback/Main/index', [
            'feedbacks' => collect($feedbacks->items())->map(fn (Feedback $feedback) => [
                'id' => $feedback->id,
                'user_id' => $feedback->user_id,
                'feedback_kategori_id' => $feedback->feedback_kategori_id,
                'masukan' => $feedback->masukan,
                'created_at' => $feedback->created_at,
                'rata' => $feedback->jawaban_avg_nilai !== null
                    ? round((float) $feedback->jawaban_avg_nilai, 1)
                    : null,
                'kategori' => $feedback->kategori,
                'user' => $feedback->user,
                'jawaban' => $feedback->jawaban
                    ->map(fn (FeedbackJawaban $jawaban) => [
                        'id' => $jawaban->id,
                        'pertanyaan' => $jawaban->pertanyaan,
                        'nilai' => $jawaban->nilai,
                    ])
                    ->values(),
            ])->all(),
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
     * Angka 4 kartu: total kiriman, rata-rata kepuasan (semua jawaban), jumlah
     * kiriman "puas" (rata-rata jawabannya ≥ 4) + persennya, dan kategori
     * dengan rata-rata terendah.
     *
     * @return array<string, mixed>
     */
    private function statistik(): array
    {
        $agregat = FeedbackJawaban::query()
            ->selectRaw('AVG(nilai) as rata')
            ->first();

        $rata = $agregat?->rata !== null ? round((float) $agregat->rata, 1) : null;

        $total = Feedback::count();

        // Kiriman "puas": rata-rata seluruh jawabannya mencapai ambang.
        $puas = FeedbackJawaban::query()
            ->selectRaw('feedback_id, AVG(nilai) as rata')
            ->groupBy('feedback_id')
            ->havingRaw('AVG(nilai) >= ?', [Feedback::RATING_PUAS_MIN])
            ->get()
            ->count();

        $puasPersen = $total > 0 ? (int) round($puas / $total * 100) : 0;

        $terendah = FeedbackKategori::query()
            ->join('feedbacks', 'feedbacks.feedback_kategori_id', '=', 'feedback_kategoris.id')
            ->join('feedback_jawabans', 'feedback_jawabans.feedback_id', '=', 'feedbacks.id')
            ->selectRaw('feedback_kategoris.nama as nama, AVG(feedback_jawabans.nilai) as rata')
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
     * Rekap kepuasan per kategori (rata-rata seluruh jawaban + jumlah kiriman),
     * diurutkan dari yang terendah agar kategori bermasalah muncul lebih dulu.
     * Hanya kategori yang sudah punya feedback yang tampil.
     *
     * @return array<int, array{id: int, nama: string, rata: float, jumlah: int}>
     */
    private function rekapPerKategori(): array
    {
        return FeedbackKategori::query()
            ->join('feedbacks', 'feedbacks.feedback_kategori_id', '=', 'feedback_kategoris.id')
            ->join('feedback_jawabans', 'feedback_jawabans.feedback_id', '=', 'feedbacks.id')
            ->selectRaw('feedback_kategoris.id as id, feedback_kategoris.nama as nama, AVG(feedback_jawabans.nilai) as rata, COUNT(DISTINCT feedbacks.id) as jumlah')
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
