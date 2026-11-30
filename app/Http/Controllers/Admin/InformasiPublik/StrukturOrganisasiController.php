<?php

namespace App\Http\Controllers\Admin\InformasiPublik;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StrukturOrganisasiRequest;
use App\Models\Admin\StrukturOrganisasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class StrukturOrganisasiController extends Controller
{
    public function store(StrukturOrganisasiRequest $request): RedirectResponse
    {
        $data = $this->data($request);

        $item = StrukturOrganisasi::create($data);

        return back()->with('success', "\"{$item->nama}\" berhasil ditambahkan ke struktur organisasi.");
    }

    public function update(StrukturOrganisasiRequest $request, StrukturOrganisasi $strukturOrganisasi): RedirectResponse
    {
        $data = $this->data($request, $strukturOrganisasi);

        $strukturOrganisasi->update($data);

        return back()->with('success', "\"{$strukturOrganisasi->nama}\" berhasil diperbarui.");
    }

    public function destroy(StrukturOrganisasi $strukturOrganisasi): RedirectResponse
    {
        $this->hapusFoto($strukturOrganisasi);
        $nama = $strukturOrganisasi->nama;
        $strukturOrganisasi->delete();

        return back()->with('success', "\"{$nama}\" berhasil dihapus dari struktur organisasi.");
    }

    /**
     * @return array<string, mixed>
     */
    private function data(
        StrukturOrganisasiRequest $request,
        ?StrukturOrganisasi $strukturOrganisasi = null,
    ): array {
        $validated = $request->validated();

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('struktur-organisasi', 'public');
            $this->hapusFoto($strukturOrganisasi);
        } else {
            unset($validated['foto']);
        }

        return $validated;
    }

    private function hapusFoto(?StrukturOrganisasi $item): void
    {
        if ($item && $item->foto) {
            Storage::disk('public')->delete($item->foto);
            $item->foto = null;
        }
    }
}
