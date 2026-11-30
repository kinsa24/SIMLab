<?php

namespace App\Http\Controllers;

use App\Models\SuratSignature;
use Inertia\Inertia;

class VerifikasiController extends Controller
{
    public function show(string $token)
    {
        $surat = SuratSignature::where('token', $token)
            ->where('status', 'valid')
            ->first();

        if (! $surat) {
            abort(404, 'Surat tidak valid.');
        }

        return Inertia::render('Verifikasi/Show', [
            'surat' => [
                'penandatangan_nama' => $surat->penandatangan_nama,
                'penandatangan_jabatan' => $surat->penandatangan_jabatan,
                'penandatangan_nip' => $surat->penandatangan_nip,
                'penandatangan_foto' => config('surat.kepala_lab.foto'),
                'tanggal_terbit' => $surat->tanggal_terbit->locale('id')->translatedFormat('j M Y'),
                'perihal_lengkap' => ($surat->detail['nama_lengkap'] ?? '-').', '.($surat->detail['nim'] ?? $surat->detail['identifier'] ?? '-'),
                'tujuan' => 'Bebas Laboratorium',
            ],
        ]);
    }
}
