<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RejectPeminjamanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'catatan_penolakan' => ['required', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'catatan_penolakan' => 'catatan penolakan',
        ];
    }

    public function messages(): array
    {
        return [
            'catatan_penolakan.required' => 'Catatan penolakan wajib diisi.',
            'catatan_penolakan.string' => 'Catatan penolakan harus berupa teks.',
            'catatan_penolakan.max' => 'Catatan penolakan maksimal 1000 karakter.',
        ];
    }
}
