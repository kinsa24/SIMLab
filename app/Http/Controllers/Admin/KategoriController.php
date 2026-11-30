<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreKategoriRequest;
use App\Http\Requests\Admin\UpdateKategoriRequest;
use App\Models\Admin\Kategori;
use Illuminate\Http\Request;
use Inertia\Inertia;

class KategoriController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $kategoris = Kategori::query()
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('nama_kategori', 'like', $like)
                        ->orWhere('kode_prefix', 'like', $like);
                });
            })
            ->withCount('barangs')
            ->orderBy('nama_kategori')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/Kategori/index', [
            'kategoris' => $kategoris->items(),
            'kategoriMeta' => $this->paginatorMeta($kategoris),
        ]);
    }

    public function store(StoreKategoriRequest $request)
    {
        $validated = $request->validated();

        $validated['kode_prefix'] = strtoupper($validated['kode_prefix']);

        $kategori = Kategori::create($validated);

        return redirect()->back()->with(
            'success',
            "Kategori \"{$kategori->nama_kategori}\" berhasil ditambahkan."
        );
    }

    public function update(UpdateKategoriRequest $request, Kategori $kategori)
    {
        $validated = $request->validated();

        $validated['kode_prefix'] = strtoupper($validated['kode_prefix']);

        $kategori->update($validated);

        return redirect()->back()->with(
            'success',
            "Kategori \"{$kategori->nama_kategori}\" berhasil diperbarui."
        );
    }

    public function destroy(Kategori $kategori)
    {
        $jumlahBarang = $kategori->barangs()->count();

        if ($jumlahBarang > 0) {
            return redirect()->back()->with(
                'error',
                "Kategori \"{$kategori->nama_kategori}\" tidak dapat dihapus karena masih dipakai oleh {$jumlahBarang} barang."
            );
        }

        $nama = $kategori->nama_kategori;
        $kategori->delete();

        return redirect()->back()->with(
            'success',
            "Kategori \"{$nama}\" berhasil dihapus."
        );
    }
}
