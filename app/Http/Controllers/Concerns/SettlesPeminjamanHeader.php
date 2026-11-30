<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Admin\Peminjaman;

trait SettlesPeminjamanHeader
{
    /**
     * Jika semua item sudah selesai, header pengajuan otomatis menjadi "selesai".
     */
    protected function settleHeaderIfComplete(Peminjaman $peminjaman): void
    {
        $total = $peminjaman->details()->count();

        if ($total === 0) {
            return;
        }

        $selesai = $peminjaman->details()->where('status', 'selesai')->count();

        if ($selesai === $total) {
            $peminjaman->update(['status' => 'selesai']);
        }
    }
}
