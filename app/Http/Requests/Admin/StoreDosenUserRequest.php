<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules;

class StoreDosenUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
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
                'unique:dosens,identifier',
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:dosens,email',
            ],
            'nama_lengkap' => ['required', 'string', 'max:255'],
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
            'identifier.required' => 'NIP wajib diisi.',
            'identifier.unique' => 'NIP sudah terdaftar.',
            'identifier.regex' => 'NIP harus berupa angka (6-20 digit).',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Password harus mengandung minimal 1 angka.',
        ];
    }
}
