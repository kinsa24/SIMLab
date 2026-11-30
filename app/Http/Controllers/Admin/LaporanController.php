<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class LaporanController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route(staf_nama('laporan.stok-opname'));
    }
}
