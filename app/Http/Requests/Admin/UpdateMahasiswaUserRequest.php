<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMahasiswaUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->route('mahasiswa')->id;

        return [
            'identifier' => [
                'required',
                'string',
                'regex:/^[0-9]{6,20}$/',
                'unique:mahasiswas,identifier,'.$userId,
            ],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'email' => [
                'nullable',
                'string',
                'email',
                'max:255',
                Rule::unique('mahasiswas', 'email')->ignore($userId),
            ],
            'prodi' => ['required', 'string', Rule::in(array_values(config('prodi.prodi')))],
            // no_hp & alamat diisi mahasiswa saat finalisasi surat bebas lab.
            // Admin baru boleh mengoreksinya setelah surat terbit (dijaga di
            // controller, bukan di sini, agar pesannya jelas).
            'no_hp' => ['nullable', 'string', 'regex:/^[0-9]{9,15}$/'],
            'alamat' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'identifier.required' => 'NIM wajib diisi.',
            'identifier.unique' => 'NIM sudah terdaftar.',
            'identifier.regex' => 'NIM harus berupa angka (6-20 digit).',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.unique' => 'Email sudah terdaftar.',
            'prodi.required' => 'Prodi wajib dipilih.',
            'prodi.in' => 'Prodi tidak valid.',
            'no_hp.regex' => 'No. HP harus berupa 9-15 digit angka.',
            'alamat.max' => 'Alamat maksimal 100 karakter.',
        ];
    }
}
