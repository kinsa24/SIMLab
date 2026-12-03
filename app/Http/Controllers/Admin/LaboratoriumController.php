<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLaboratoriumRequest;
use App\Http\Requests\Admin\UpdateLaboratoriumRequest;
use App\Models\Admin\Laboratorium;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class LaboratoriumController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));

        $laboratoriums = Laboratorium::query()
            ->when($q !== '', fn ($query) => $query->where('nama_lab', 'like', '%'.$q.'%'))
            ->orderBy('nama_lab')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/Laboratorium/index', [
            'laboratoriums' => $laboratoriums->items(),
            'laboratoriumMeta' => $this->paginatorMeta($laboratoriums),
        ]);
    }

    public function store(StoreLaboratoriumRequest $request): RedirectResponse
    {
        $laboratorium = Laboratorium::create($request->validated());

        return back()->with(
            'success',
            "Laboratorium \"{$laboratorium->nama_lab}\" berhasil ditambahkan."
        );
    }

    public function update(UpdateLaboratoriumRequest $request, Laboratorium $laboratorium): RedirectResponse
    {
        $laboratorium->update($request->validated());

        return back()->with(
            'success',
            "Laboratorium \"{$laboratorium->nama_lab}\" berhasil diperbarui."
        );
    }

    public function destroy(Laboratorium $laboratorium): RedirectResponse
    {
        $jumlahBarang = $laboratorium->barangs()->count();

        if ($jumlahBarang > 0) {
            return back()->with(
                'error',
                "Laboratorium \"{$laboratorium->nama_lab}\" tidak dapat dihapus karena masih memiliki {$jumlahBarang} barang."
            );
        }

        $jumlahInventaris = $laboratorium->inventaris()->count();

        if ($jumlahInventaris > 0) {
            return back()->with(
                'error',
                "Laboratorium \"{$laboratorium->nama_lab}\" tidak dapat dihapus karena masih memiliki {$jumlahInventaris} inventaris."
            );
        }

        $nama = $laboratorium->nama_lab;
        if ($laboratorium->foto) {
            Storage::disk('public')->delete($laboratorium->foto);
        }
        $laboratorium->delete();

        return back()->with(
            'success',
            "Laboratorium \"{$nama}\" berhasil dihapus."
        );
    }
}