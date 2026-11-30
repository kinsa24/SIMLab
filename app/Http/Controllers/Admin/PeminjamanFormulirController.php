<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Peminjaman;
use App\Services\FormulirPeminjamanPdf;

class PeminjamanFormulirController extends Controller
{
    public function __construct(private readonly FormulirPeminjamanPdf $formulir) {}

    public function download(Peminjaman $peminjaman)
    {
        return $this->formulir->download($peminjaman);
    }

    public function print(Peminjaman $peminjaman)
    {
        return $this->formulir->stream($peminjaman);
    }
}
