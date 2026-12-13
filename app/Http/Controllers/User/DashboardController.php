<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Admin\Peminjaman;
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
     * Pengajuan ditolak/dibatalkan tidak ditampilkan. Status "selesai" tampil
     * selama sesi login tempat pertama kali dilihat, lalu hilang saat login
     * berikutnya.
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

        // Pengajuan final yang gagal tidak perlu mengisi dashboard.
        if (in_array($p->status, ['ditolak', 'dibatalkan'], true)) {
            return null;
        }

        if ($p->status === 'selesai') {
            $key = 'dashboard_selesai_id';
            $tampilDiSesiIni = session($key) === $p->id;

            // Sudah pernah dilihat pada sesi sebelumnya: login baru = hilang.
            if ($p->selesai_dilihat_at !== null && ! $tampilDiSesiIni) {
                return null;
            }

            // Tandai sekali, lalu biarkan tetap tampil sampai sesi berakhir.
            // Pakai query dasar agar updated_at tidak ikut berubah (panel
            // aktivitas admin memakai updated_at sebagai urutan/waktu).
            if ($p->selesai_dilihat_at === null) {
                Peminjaman::whereKey($p->getKey())->toBase()->update([
                    'selesai_dilihat_at' => now(),
                ]);
            }

            session([$key => $p->id]);
        }

        return [
            'id' => $p->id,
            'status' => $p->status,
            'jumlah_barang' => (int) $p->jumlah_barang,
        ];
    }
}
