<?php

namespace App\Http\Controllers\Admin\InformasiPublik;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LaboratoriumLandingRequest;
use App\Models\Admin\LaboratoriumLanding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class LaboratoriumLandingController extends Controller
{
    public function store(LaboratoriumLandingRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        unset($validated['hapus_foto']);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('laboratorium-landing', 'public');
        }

        $lab = LaboratoriumLanding::create($validated);

        return back()->with('success', "Laboratorium \"{$lab->nama_lab}\" berhasil ditambahkan ke landing page.");
    }

    public function update(LaboratoriumLandingRequest $request, LaboratoriumLanding $laboratoriumLanding): RedirectResponse
    {
        $validated = $request->validated();
        unset($validated['hapus_foto']);

        if ($request->boolean('hapus_foto') && $laboratoriumLanding->foto) {
            Storage::disk('public')->delete($laboratoriumLanding->foto);
            $validated['foto'] = null;
        } elseif ($request->hasFile('foto')) {
            if ($laboratoriumLanding->foto) {
                Storage::disk('public')->delete($laboratoriumLanding->foto);
            }

            $validated['foto'] = $request->file('foto')->store('laboratorium-landing', 'public');
        } else {
            unset($validated['foto']);
        }

        $laboratoriumLanding->update($validated);

        return back()->with('success', "Laboratorium \"{$laboratoriumLanding->nama_lab}\" berhasil diperbarui.");
    }

    public function destroy(LaboratoriumLanding $laboratoriumLanding): RedirectResponse
    {
        $nama = $laboratoriumLanding->nama_lab;

        if ($laboratoriumLanding->foto) {
            Storage::disk('public')->delete($laboratoriumLanding->foto);
        }

        $laboratoriumLanding->delete();

        return back()->with('success', "Laboratorium \"{$nama}\" berhasil dihapus dari landing page.");
    }
}