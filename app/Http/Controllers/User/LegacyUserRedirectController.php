<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LegacyUserRedirectController extends Controller
{
    /**
     * Tautan lama /user/... diarahkan ke prefix URL sesuai role user
     * (mahasiswa/dosen), dengan query string tetap dipertahankan.
     */
    public function __invoke(Request $request, ?string $any = null): RedirectResponse
    {
        $role = auth()->user()->routePrefix();
        $path = trim((string) $any, '/');
        $target = '/'.$role.($path === '' ? '/dashboard' : '/'.$path);
        $query = $request->getQueryString();

        return redirect($target.($query ? '?'.$query : ''));
    }
}
