<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RejectRequestBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'catatan_admin' => ['required', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'catatan_admin' => 'catatan admin',
        ];
    }

    public function messages(): array
    {
        return [
            'catatan_admin.required' => 'Catatan admin wajib diisi saat menolak request.',
            'catatan_admin.string' => 'Catatan admin harus berupa teks.',
            'catatan_admin.max' => 'Catatan admin maksimal 1000 karakter.',
        ];
    }
}
