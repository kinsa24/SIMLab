<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Mahasiswa;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Register/index', [
            'prodis' => config('prodi.prodi'),
            'jurusan' => config('prodi.jurusan'),
        ]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Mahasiswa::create([
            'identifier' => $validated['identifier'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'email' => $validated['email'],
            'prodi' => config('prodi.prodi')[$validated['prodi']],
            'password' => $validated['password'],
            'is_active' => true,
        ]);

        // Daftar Kelola User di sisi admin ikut segar tanpa reload manual.
        safeBroadcastUserChanged('created');

        return redirect()
            ->route('login')
            ->with('success', 'Registrasi berhasil! Silakan login dengan NIM dan password');
    }
}
