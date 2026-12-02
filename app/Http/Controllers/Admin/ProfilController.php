<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Admin;
use App\Models\Laboran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Profil akun staf (admin & laboran) di area /admin dan /laboran.
 *
 * Halaman ini dipasang pada rute bersama ($ruteStaf) sehingga model aktor
 * ditentukan dari guard yang sedang login. Nama dan email terkunci; yang
 * dapat diubah adalah foto profil, password, dan identitas login
 * (username pada kolom `username` laboran / `nip` admin).
 */
class ProfilController extends Controller
{
    public function edit(): Response
    {
        $aktor = $this->aktor();

        if ($aktor instanceof Admin) {
            $role = 'admin';
            $identifier = $aktor->nip;
        } else {
            $role = 'laboran';
            $identifier = $aktor->username;
        }

        return Inertia::render('Admin/Profil/Profil', [
            'user' => [
                'id' => $aktor->getKey(),
                'role' => $role,
                'identifier' => $identifier,
                'nama_lengkap' => $aktor->nama_lengkap,
                'email' => $aktor->email,
                'foto_profil' => $aktor->foto_profil,
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $aktor = $this->aktor();
        $guard = $aktor instanceof Admin ? 'admin' : 'laboran';

        // Identitas login (username) disimpan lowercase & tanpa spasi.
        // Kosong di-merge sebagai null agar aturan `nullable` melewatinya.
        $identitas = mb_strtolower(trim((string) $request->input('identitas')));
        $request->merge(['identitas' => $identitas === '' ? null : $identitas]);

        $rules = [
            'foto_profil' => ['nullable', 'image', 'mimes:jpeg,jpg,png', 'max:5120'],
            'current_password' => ['nullable', 'required_with:password', "current_password:{$guard}"],
            'password' => [
                'nullable',
                'string',
                'confirmed',
                'max:72',
                Password::min(8)->mixedCase()->numbers(),
            ],
        ];

        // Identitas login dapat diubah: laboran pada kolom username, admin pada kolom nip.
        if ($aktor instanceof Laboran) {
            $rules['identitas'] = [
                'nullable',
                'string',
                'min:4',
                'max:50',
                'regex:/^[a-z0-9._]+$/',
                'unique:laborans,username,'.$aktor->getKey(),
            ];
        } else {
            $rules['identitas'] = [
                'nullable',
                'string',
                'min:4',
                'max:50',
                'regex:/^[a-z0-9._]+$/',
                'unique:admins,nip,'.$aktor->getKey(),
            ];
        }

        $validated = $request->validate($rules, [
            'foto_profil.image' => 'File harus berupa gambar.',
            'foto_profil.mimes' => 'Format foto harus JPG dan PNG.',
            'foto_profil.max' => 'Ukuran foto maksimal 5 MB.',
            'foto_profil.uploaded' => 'Foto gagal diunggah. Kemungkinan ukuran melebihi batas server; coba perkecil fotonya.',
            'identitas.min' => 'Username minimal 4 karakter.',
            'identitas.max' => 'Username maksimal 50 karakter.',
            'identitas.regex' => 'Username hanya boleh berisi huruf kecil, angka, titik, dan garis bawah.',
            'identitas.unique' => 'Username sudah dipakai akun lain.',
            'current_password.required_with' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Password harus mengandung minimal 1 angka.',
        ]);

        // Identitas login hanya diterapkan bila diisi.
        if (! empty($validated['identitas'])) {
            if ($aktor instanceof Laboran) {
                $aktor->username = $validated['identitas'];
            } else {
                $aktor->nip = $validated['identitas'];
            }
        }

        if ($request->hasFile('foto_profil')) {
            if ($aktor->foto_profil) {
                Storage::disk('public')->delete(str_replace('storage/', '', $aktor->foto_profil));
            }

            // Subfolder per peran agar id admin & laboran tidak saling menimpa.
            $path = $request->file('foto_profil')->storeAs(
                'profil/'.$guard,
                $aktor->getKey().'.'.$request->file('foto_profil')->extension(),
                'public',
            );

            $aktor->foto_profil = '/storage/'.$path;
        } elseif ($request->boolean('hapus_foto') && $aktor->foto_profil) {
            Storage::disk('public')->delete(str_replace('storage/', '', $aktor->foto_profil));
            $aktor->foto_profil = null;
        }

        if (! empty($validated['password'])) {
            $aktor->password = Hash::make($validated['password']);
        }

        $aktor->save();

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Aktor staf yang sedang login. Admin diprioritaskan, lalu laboran.
     */
    private function aktor(): Admin|Laboran
    {
        if ($admin = auth('admin')->user()) {
            return $admin;
        }

        if ($laboran = auth('laboran')->user()) {
            return $laboran;
        }

        abort(403);
    }
}
