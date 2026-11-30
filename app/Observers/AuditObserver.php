<?php

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;

/**
 * Mencatat jejak audit "ubah" saat model modul admin dibuat/diubah/dihapus.
 *
 * Hanya mencatat bila ada aktor staf (admin/laboran) yang login; aksi
 * mahasiswa/dosen, seeder, dan perintah artisan tidak ikut tercatat.
 * Aksi khusus (mis. verifikasi peminjaman) dicatat eksplisit lewat
 * `catatAudit()` di controller.
 */
class AuditObserver
{
    public function created(Model $model): void
    {
        $this->catat($model, 'dibuat');
    }

    public function updated(Model $model): void
    {
        $this->catat($model, 'diubah');
    }

    public function deleted(Model $model): void
    {
        $this->catat($model, 'dihapus');
    }

    protected function catat(Model $model, string $keterangan): void
    {
        catatAudit($model->getTable(), $model->getKey(), 'ubah', $keterangan);
    }
}
