<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInventarisRequest;
use App\Http\Requests\Admin\UpdateInventarisRequest;
use App\Models\Admin\Inventaris;
use App\Models\Admin\Laboratorium;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class InventarisController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $laboratoriumId = (int) $request->query('laboratorium', 0);
        $kondisi = (string) $request->query('kondisi', '');

        $inventaris = Inventaris::with('laboratorium')
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('nama_barang', 'like', $like)
                        ->orWhere('kode_barang', 'like', $like)
                        ->orWhere('nup', 'like', $like)
                        ->orWhere('merk_tipe', 'like', $like);
                });
            })
            ->when($laboratoriumId > 0, fn ($query) => $query->where('laboratorium_id', $laboratoriumId))
            ->when(
                in_array($kondisi, array_keys(Inventaris::KONDISI), true),
                fn ($query) => $query->where('kondisi', $kondisi)
            )
            ->orderBy('nama_barang')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/Inventaris/index', [
            'inventaris' => $inventaris->items(),
            'inventarisMeta' => $this->paginatorMeta($inventaris),
            'laboratoriums' => Laboratorium::orderBy('nama_lab')->get(['id', 'nama_lab']),
            'kondisiOptions' => Inventaris::kondisiOptions(),
        ]);
    }

    public function store(StoreInventarisRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated = $this->simpanFoto($request, $validated);

        $inventaris = Inventaris::create($validated);

        return back()->with(
            'success',
            "Inventaris \"{$inventaris->nama_barang}\" berhasil ditambahkan."
        );
    }

    public function update(UpdateInventarisRequest $request, Inventaris $inventaris): RedirectResponse
    {
        $validated = $request->validated();
        $validated = $this->simpanFoto($request, $validated);

        $inventaris->update($validated);

        return back()->with(
            'success',
            "Inventaris \"{$inventaris->nama_barang}\" berhasil diperbarui."
        );
    }

    public function destroy(Inventaris $inventaris): RedirectResponse
    {
        $nama = $inventaris->nama_barang;

        if ($inventaris->foto) {
            Storage::disk('public')->delete($inventaris->foto);
        }
        $inventaris->delete();

        return back()->with(
            'success',
            "Inventaris \"{$nama}\" berhasil dihapus."
        );
    }

    /**
     * Simpan foto baru (bila diunggah) dan hapus foto lama.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function simpanFoto(Request $request, array $validated): array
    {
        unset($validated['hapus_foto']);

        $lama = $request->route('inventaris')?->foto;

        // Tombol "Hapus foto" di modal edit: buang file lama dan kosongkan
        // kolom foto. Bila sekaligus mengunggah file baru, file baru menang.
        if ($request->boolean('hapus_foto') && $lama) {
            Storage::disk('public')->delete($lama);
            $validated['foto'] = null;
        }

        if (! $request->hasFile('foto')) {
            if (! $request->boolean('hapus_foto')) {
                unset($validated['foto']);
            }

            return $validated;
        }

        if ($lama) {
            Storage::disk('public')->delete($lama);
        }

        $validated['foto'] = $request->file('foto')->store('inventaris', 'public');

        return $validated;
    }
}
