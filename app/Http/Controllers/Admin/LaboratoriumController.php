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
        $validated = $request->validated();
        $validated = $this->simpanFoto($request, $validated);

        $laboratorium = Laboratorium::create($validated);

        return back()->with(
            'success',
            "Laboratorium \"{$laboratorium->nama_lab}\" berhasil ditambahkan."
        );
    }

    public function update(UpdateLaboratoriumRequest $request, Laboratorium $laboratorium): RedirectResponse
    {
        $validated = $request->validated();
        $validated = $this->simpanFoto($request, $validated);

        $laboratorium->update($validated);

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

    /**
     * Simpan foto baru (bila diunggah) dan hapus foto lama.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function simpanFoto(Request $request, array $validated): array
    {
        unset($validated['hapus_foto']);

        $lama = $request->route('laboratorium')?->foto;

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

        $validated['foto'] = $request->file('foto')->store('laboratorium', 'public');

        return $validated;
    }
}
