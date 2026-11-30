<?php

namespace App\Http\Controllers\Admin\InformasiPublik;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BeritaRequest;
use App\Models\Admin\Berita;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class BeritaController extends Controller
{
    public function store(BeritaRequest $request): RedirectResponse
    {
        $data = $this->data($request);

        $berita = Berita::create($data);

        return back()->with('success', "Berita \"{$berita->judul}\" berhasil ditambahkan.");
    }

    public function update(BeritaRequest $request, Berita $berita): RedirectResponse
    {
        $data = $this->data($request, $berita);
        $berita->update($data);

        return back()->with('success', "Berita \"{$berita->judul}\" berhasil diperbarui.");
    }

    public function destroy(Berita $berita): RedirectResponse
    {
        $this->hapusSampul($berita);

        $judul = $berita->judul;
        $berita->delete();

        return back()->with('success', "Berita \"{$judul}\" berhasil dihapus.");
    }

    /**
     * Data tervalidasi + slug otomatis + tanggal terbit default + gambar baru.
     *
     * @return array<string, mixed>
     */
    private function data(BeritaRequest $request, ?Berita $berita = null): array
    {
        $validated = $request->validated();
        $validated['admin_id'] = Auth::guard('admin')->id();

        if (($validated['status'] ?? '') === 'terbit' && empty($validated['tanggal_terbit'])) {
            $validated['tanggal_terbit'] = now();
        }

        if ($request->hasFile('gambar_sampul')) {
            $validated['gambar_sampul'] = $request->file('gambar_sampul')->store('berita', 'public');
            $this->hapusSampul($berita);
        } elseif ($berita) {
            unset($validated['gambar_sampul']);
        }

        return $validated;
    }

    private function hapusSampul(?Berita $berita): void
    {
        if ($berita && $berita->gambar_sampul) {
            Storage::disk('public')->delete($berita->gambar_sampul);
            $berita->gambar_sampul = null;
        }
    }
}
