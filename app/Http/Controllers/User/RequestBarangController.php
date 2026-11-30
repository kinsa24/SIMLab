<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreRequestBarangRequest;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\RequestBarang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Request barang sisi dosen & mahasiswa. Bersifat privat: pengaju hanya
 * melihat request miliknya sendiri.
 */
class RequestBarangController extends Controller
{
    public function index(): Response
    {
        $user = Auth::user();

        $requests = RequestBarang::with('jenis')
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('User/RequestBarang/Main/index', [
            'requests' => $requests,
            'jenisOptions' => JenisBarang::orderBy('nama_jenis')
                ->get(['id', 'nama_jenis'])
                ->map(fn (JenisBarang $jenis) => [
                    'value' => $jenis->id,
                    'label' => $jenis->nama_jenis,
                ])
                ->values(),
            'kebutuhanOptions' => RequestBarang::kebutuhanOptions(),
        ]);
    }

    public function store(StoreRequestBarangRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = Auth::user();

        // Foto disimpan di disk privat dengan nama acak dari store(), bukan nama asli.
        $foto = $request->file('foto')?->store('request-barang', 'local');

        RequestBarang::create([
            'user_type' => $user->getMorphClass(),
            'user_id' => $user->id,
            'jenis_id' => $validated['jenis_id'],
            'nama_barang' => $validated['nama_barang'],
            'spesifikasi' => $validated['spesifikasi'] ?? null,
            'jumlah' => $validated['jumlah'],
            'kebutuhan' => $validated['kebutuhan'],
            'mata_kuliah' => $validated['mata_kuliah'] ?? null,
            'keterangan' => $validated['keterangan'] ?? null,
            'foto' => $foto,
            'status' => RequestBarang::STATUS_MENUNGGU,
        ]);

        // Toast sukses ditampilkan Vue lewat onSuccess useForm (tanpa flash backend).
        return back();
    }

    /**
     * Cek barang katalog yang mirip saat pengguna mengetik nama barang.
     * Dipanggil dengan debounce dari form; dibatasi throttle cek-barang-serupa.
     */
    public function cekSerupa(Request $request): JsonResponse
    {
        return response()->json([
            'items' => RequestBarang::katalogSerupa((string) $request->query('nama', '')),
        ]);
    }

    /**
     * Foto request milik pengguna yang login saja (disk privat).
     */
    public function foto(RequestBarang $requestBarang)
    {
        if (! Auth::user()->milik($requestBarang->user_type, $requestBarang->user_id)) {
            abort(404);
        }

        if (! $requestBarang->foto || ! Storage::disk('local')->exists($requestBarang->foto)) {
            abort(404);
        }

        return Storage::disk('local')->response($requestBarang->foto);
    }
}
