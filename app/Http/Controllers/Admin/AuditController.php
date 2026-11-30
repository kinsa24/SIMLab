<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditTrail;
use Illuminate\Http\JsonResponse;

/**
 * Data jejak audit sebuah baris modul admin, dipakai label kecil di modal:
 * "Terakhir diubah oleh ..." dan "Diverifikasi oleh ...".
 *
 * Hanya dapat diakses admin (laboran menerima 403 sehingga label tidak
 * pernah muncul di layarnya).
 */
class AuditController extends Controller
{
    public function show(string $tipe, int $id): JsonResponse
    {
        $ubah = AuditTrail::query()
            ->untuk($tipe, $id)
            ->where('aksi', AuditTrail::AKSI_UBAH)
            ->latest('id')
            ->first();

        $verifikasi = AuditTrail::query()
            ->untuk($tipe, $id)
            ->where('aksi', AuditTrail::AKSI_VERIFIKASI)
            ->latest('id')
            ->first();

        return response()->json([
            'ubah' => $ubah ? $this->payload($ubah) : null,
            'verifikasi' => $verifikasi ? $this->payload($verifikasi) : null,
        ]);
    }

    /**
     * @return array<string, string|null>
     */
    private function payload(AuditTrail $trail): array
    {
        return [
            'nama' => $trail->actor_nama,
            'role' => $trail->actor_role,
            'role_label' => $trail->labelPeran(),
            'keterangan' => $trail->keterangan,
            'waktu' => $trail->created_at?->toIso8601String(),
        ];
    }
}
