<?php

namespace App\Http\Controllers\Admin\InformasiPublik;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PanduanRequest;
use App\Models\Admin\Panduan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class PanduanController extends Controller
{
    public function store(PanduanRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('file')) {
            $validated['file'] = $request->file('file')->store('panduan', 'public');
        }

        $panduan = Panduan::create($validated);

        return back()->with('success', "Panduan \"{$panduan->judul}\" berhasil ditambahkan.");
    }

    public function update(PanduanRequest $request, Panduan $panduan): RedirectResponse
    {
        $validated = $request->validated();

        if ($request->boolean('hapus_file') && $panduan->file) {
            Storage::disk('public')->delete($panduan->file);
            $validated['file'] = null;
        } elseif ($request->hasFile('file')) {
            if ($panduan->file) {
                Storage::disk('public')->delete($panduan->file);
            }
            $validated['file'] = $request->file('file')->store('panduan', 'public');
        }

        $panduan->update($validated);

        return back()->with('success', "Panduan \"{$panduan->judul}\" berhasil diperbarui.");
    }

    public function destroy(Panduan $panduan): RedirectResponse
    {
        $judul = $panduan->judul;
        if ($panduan->file) {
            Storage::disk('public')->delete($panduan->file);
        }
        $panduan->delete();

        return back()->with('success', "Panduan \"{$judul}\" berhasil dihapus.");
    }
}
