<?php

namespace App\Http\Requests\Admin;

use App\Support\EmailAkun;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class StoreMahasiswaUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'identifier' => trim((string) $this->input('identifier')),
            'nama_lengkap' => trim((string) $this->input('nama_lengkap')),
            'email' => mb_strtolower(trim((string) $this->input('email'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'identifier' => [
                'required',
                'string',
                'regex:/^[0-9]{6,20}$/',
                'unique:mahasiswas,identifier',
            ],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'prodi' => ['required', 'string', Rule::in(array_values(config('prodi.prodi')))],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:mahasiswas,email',
                // Email dipakai untuk login (OTP lupa password); jaga tetap unik
                // terhadap admin & dosen juga agar pencarian akun tidak ambigu.
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (EmailAkun::dipakaiAkunLain((string) $value)) {
                        $fail('Email sudah terdaftar.');
                    }
                },
            ],
            // max:72 karena bcrypt hanya memakai 72 karakter pertama
            'password' => [
                'required',
                'confirmed',
                'max:72',
                Rules\Password::min(8)->mixedCase()->numbers(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'identifier.required' => 'NIM wajib diisi.',
            'identifier.unique' => 'NIM sudah terdaftar.',
            'identifier.regex' => 'NIM harus berupa angka (6-20 digit).',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'prodi.required' => 'Prodi wajib dipilih.',
            'prodi.in' => 'Prodi tidak valid.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Password harus mengandung minimal 1 angka.',
        ];
    }
}
