<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Admin\Peminjaman;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('User/Dashboard/Dashboard', [
            'pengajuan' => $this->pengajuan(),
        ]);
    }

    /**
     * Kartu progress dashboard user: peminjaman terbaru milik user.
     * Status "selesai" hanya tampil maksimal 1 hari sejak tanggal pengembalian
     * (fallback updated_at); pengajuan baru otomatis menggantikannya.
     */
    private function pengajuan(): ?array
    {
        $user = Auth::user();

        if (! $user) {
            return null;
        }

        $p = Peminjaman::withCount('details as jumlah_barang')
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        if (! $p) {
            return null;
        }

        if ($p->status === 'selesai') {
            $basis = $p->tanggal_pengembalian
                ? Carbon::parse($p->tanggal_pengembalian)
                : Carbon::parse($p->updated_at);

            if (Carbon::now()->greaterThan($basis->addDay())) {
                return null;
            }
        }

        return [
            'id' => $p->id,
            'status' => $p->status,
            'jumlah_barang' => (int) $p->jumlah_barang,
        ];
    }
}
