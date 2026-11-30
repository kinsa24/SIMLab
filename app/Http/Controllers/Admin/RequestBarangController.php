<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveRequestBarangRequest;
use App\Http\Requests\Admin\RejectRequestBarangRequest;
use App\Http\Requests\Admin\TersediaRequestBarangRequest;
use App\Models\Admin\RequestBarang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Penilaian Request Barang sisi admin: melihat semua request, menyetujui,
 * menandai tersedia, atau menolak. Request untuk barang yang stoknya habis
 * tidak masuk ke sini (hanya barang yang belum ada sama sekali), dan fitur
 * ini tidak mengubah stok barang.
 */
class RequestBarangController extends Controller
{
    public function index(Request $request): Response
    {
        $requests = RequestBarang::with(['user', 'jenis', 'pemutus'])
            ->when(
                $request->query('q'),
                fn ($q, $search) => $q->where('nama_barang', 'like', "%{$search}%")
            )
            ->when(
                $request->query('status'),
                fn ($q, $status) => $q->where('status', $status)
            )
            ->when(
                $request->query('kebutuhan'),
                fn ($q, $kebutuhan) => $q->where('kebutuhan', $kebutuhan)
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/RequestBarang/Main/index', [
            'requests' => $requests->getCollection()->values(),
            'requestMeta' => $this->paginatorMeta($requests),
            'statusOptions' => RequestBarang::statusOptions(),
            'kebutuhanOptions' => RequestBarang::kebutuhanOptions(),
            'jumlahMenunggu' => RequestBarang::where('status', RequestBarang::STATUS_MENUNGGU)->count(),
        ]);
    }

    /**
     * Detail satu request untuk modal, termasuk hasil cek ketersediaan di
     * katalog (daftar barang yang mirip). Stok sisa/bekas belum ada di sini.
     */
    public function show(RequestBarang $requestBarang): JsonResponse
    {
        $requestBarang->load(['user', 'jenis', 'pemutus']);

        return response()->json([
            'request' => $requestBarang,
            'serupa' => RequestBarang::katalogSerupa($requestBarang->nama_barang),
        ]);
    }

    public function approve(ApproveRequestBarangRequest $request, RequestBarang $requestBarang): RedirectResponse
    {
        $catatan = $this->normalisasiCatatan($request->validated()['catatan_admin'] ?? null);

        $this->putuskan($requestBarang, RequestBarang::STATUS_DISETUJUI, $catatan);

        return back();
    }

    public function reject(RejectRequestBarangRequest $request, RequestBarang $requestBarang): RedirectResponse
    {
        $catatan = $this->normalisasiCatatan($request->validated()['catatan_admin']);

        $this->putuskan($requestBarang, RequestBarang::STATUS_DITOLAK, $catatan);

        return back();
    }

    /**
     * Tandai request sebagai "tersedia": barang yang diajukan ternyata sudah
     * ada di katalog, jadi tidak perlu diadakan. Hanya dari status "menunggu",
     * sama seperti setujui/tolak.
     */
    public function tersedia(TersediaRequestBarangRequest $request, RequestBarang $requestBarang): RedirectResponse
    {
        $catatan = $this->normalisasiCatatan($request->validated()['catatan_admin'] ?? null);

        $this->putuskan($requestBarang, RequestBarang::STATUS_TERSEDIA, $catatan);

        return back();
    }

    /**
     * Foto request (disk privat). Admin boleh melihat foto siapa pun.
     */
    public function foto(RequestBarang $requestBarang)
    {
        if (! $requestBarang->foto || ! Storage::disk('local')->exists($requestBarang->foto)) {
            abort(404);
        }

        return Storage::disk('local')->response($requestBarang->foto);
    }

    /**
     * Klaim atomik: hanya request berstatus "menunggu" yang boleh diputuskan,
     * agar dua admin yang menekan bersamaan tidak saling menimpa.
     */
    private function putuskan(RequestBarang $requestBarang, string $status, ?string $catatan): void
    {
        $berubah = RequestBarang::whereKey($requestBarang->id)
            ->where('status', RequestBarang::STATUS_MENUNGGU)
            ->update([
                'status' => $status,
                'catatan_admin' => $catatan,
                'diputuskan_oleh' => Auth::guard('admin')->id(),
                'diputuskan_pada' => now(),
                'updated_at' => now(),
            ]);

        if ($berubah === 0) {
            // Toast gagal ditampilkan Vue lewat onError (bukan flash backend).
            throw ValidationException::withMessages([
                'status' => 'Request sudah diputuskan sebelumnya.',
            ]);
        }

        // Jejak audit "Diverifikasi oleh ..." (aksi query-builder tidak memicu
        // observer model). Kolom `diputuskan_oleh` hanya menampung admin,
        // sehingga laboran yang memutuskan tercatat di sini.
        catatAudit('request_barangs', $requestBarang->id, 'verifikasi', $status);

        // Umumkan perubahan status ke admin lain lewat channel
        // `admin.transactions` (RequestBarang tidak memakai BroadcastObserver).
        safeBroadcastTransactions('RequestBarang', 'updated');
    }

    private function normalisasiCatatan(?string $catatan): ?string
    {
        $bersih = trim((string) $catatan);

        return $bersih === '' ? null : $bersih;
    }
}
