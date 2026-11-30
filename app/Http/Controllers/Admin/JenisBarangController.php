<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreJenisBarangRequest;
use App\Http\Requests\Admin\UpdateJenisBarangRequest;
use App\Models\Admin\JenisBarang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JenisBarangController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));

        $jenisBarangs = JenisBarang::query()
            ->when($q !== '', fn ($query) => $query->where('nama_jenis', 'like', '%'.$q.'%'))
            ->orderBy('nama_jenis')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/Jenis/index', [
            'jenisBarangs' => $jenisBarangs->items(),
            'jenisBarangMeta' => $this->paginatorMeta($jenisBarangs),
        ]);
    }

    public function store(StoreJenisBarangRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // Logika di code, bukan UI: nama mengandung "bahan" → tidak wajib
        // dikembalikan (false), selain itu wajib (true).
        $validated['wajib_dikembalikan'] = ! str_contains(strtolower($validated['nama_jenis']), 'bahan');

        $jenisBarang = JenisBarang::create($validated);

        return back()->with(
            'success',
            "Jenis barang \"{$jenisBarang->nama_jenis}\" berhasil ditambahkan."
        );
    }

    public function update(UpdateJenisBarangRequest $request, JenisBarang $jenisBarang): RedirectResponse
    {
        $validated = $request->validated();

        // Sama dengan store: flag diturunkan dari nama jenis (rename ikut menyesuaikan).
        $validated['wajib_dikembalikan'] = ! str_contains(strtolower($validated['nama_jenis']), 'bahan');

        $jenisBarang->update($validated);

        return back()->with(
            'success',
            "Jenis barang \"{$jenisBarang->nama_jenis}\" berhasil diperbarui."
        );
    }

    public function destroy(JenisBarang $jenisBarang): RedirectResponse
    {
        $jumlahBarang = $jenisBarang->barangs()->count();

        if ($jumlahBarang > 0) {
            return back()->with(
                'error',
                "Jenis barang \"{$jenisBarang->nama_jenis}\" tidak dapat dihapus karena masih dipakai oleh {$jumlahBarang} barang."
            );
        }

        $nama = $jenisBarang->nama_jenis;
        $jenisBarang->delete();

        return back()->with(
            'success',
            "Jenis barang \"{$nama}\" berhasil dihapus."
        );
    }
}
