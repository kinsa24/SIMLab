<?php

namespace App\Http\Controllers\Landing;

use App\Http\Controllers\Controller;
use App\Models\Admin\Panduan;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PanduanController extends Controller
{
    public function show(Panduan $panduan): StreamedResponse
    {
        // File kosong atau hilang di storage → tidak bisa diunduh.
        if (! $panduan->file || ! Storage::disk('public')->exists($panduan->file)) {
            abort(404);
        }

        return Storage::disk('public')->download($panduan->file, $panduan->judul.'.pdf');
    }
}
