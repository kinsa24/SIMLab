<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Feedback;
use App\Services\DashboardService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Dashboard/index', [
            'pengajuan' => $this->dashboardService->pengajuanBulanIni(),
            'pengajuanMenunggu' => $this->dashboardService->pengajuanMenunggu(),
            'pinjamanAktif' => $this->dashboardService->pinjamanAktif(),
            'pengguna' => $this->dashboardService->ringkasanPengguna(),
            'feedbackRatingOptions' => Feedback::ratingOptions(),

            // Prop berat dikirim sebagai deferred props: halaman langsung tampil
            // dengan skeleton, data menyusul lewat request kedua.
            'aktivitas' => Inertia::defer(fn () => $this->dashboardService->aktivitasPeminjaman()),
            'loans' => Inertia::defer(fn () => $this->dashboardService->peminjamanPerluTindakLanjut()),
            'grafik' => Inertia::defer(fn () => $this->dashboardService->grafikPeminjaman()),
            'grafikFeedback' => Inertia::defer(fn () => $this->dashboardService->grafikFeedback()),
        ]);
    }
}
