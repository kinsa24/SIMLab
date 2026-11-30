<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDosenUserRequest extends FormRequest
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
        $userId = $this->route('dosen')->id;

        return [
            'identifier' => [
                'required',
                'string',
                'regex:/^[0-9]{6,20}$/',
                'unique:dosens,identifier,'.$userId,
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:dosens,email,'.$userId,
            ],
            'nama_lengkap' => ['required', 'string', 'max:255'],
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
        ];
    }
}
