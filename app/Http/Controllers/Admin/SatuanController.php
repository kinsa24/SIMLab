<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSatuanRequest;
use App\Http\Requests\Admin\UpdateSatuanRequest;
use App\Models\Admin\Satuan;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SatuanController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $satuans = Satuan::query()
            ->when($q !== '', fn ($query) => $query->where('nama_satuan', 'like', '%'.$q.'%'))
            ->orderBy('nama_satuan')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/Satuan/index', [
            'satuans' => $satuans->items(),
            'satuanMeta' => $this->paginatorMeta($satuans),
        ]);
    }

    public function store(StoreSatuanRequest $request)
    {
        $validated = $request->validated();

        $satuan = Satuan::create($validated);

        return redirect()->back()->with(
            'success',
            "Satuan \"{$satuan->nama_satuan}\" berhasil ditambahkan."
        );
    }

    public function update(UpdateSatuanRequest $request, Satuan $satuan)
    {
        $validated = $request->validated();

        $satuan->update($validated);

        return redirect()->back()->with(
            'success',
            "Satuan \"{$satuan->nama_satuan}\" berhasil diperbarui."
        );
    }

    public function destroy(Satuan $satuan)
    {
        $jumlahBarang = $satuan->barangs()->count();

        if ($jumlahBarang > 0) {
            return redirect()->back()->with(
                'error',
                "Satuan \"{$satuan->nama_satuan}\" tidak dapat dihapus karena masih dipakai oleh {$jumlahBarang} barang."
            );
        }

        $nama = $satuan->nama_satuan;
        $satuan->delete();

        return redirect()->back()->with(
            'success',
            "Satuan \"{$nama}\" berhasil dihapus."
        );
    }
}
