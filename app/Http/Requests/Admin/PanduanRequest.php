<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PanduanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:255'],
            'urutan' => ['required', 'integer', 'min:0', 'max:9999'],
            'file' => [
                'nullable',
                'file',
                // application/pdf sering dilaporkan browser sebagai berbeda.
                'mimes:pdf',
                'mimetypes:application/pdf,application/x-pdf',
                'max:10240',
            ],
            'hapus_file' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Judul wajib diisi.',
            'urutan.max' => 'Urutan maksimal 9999.',
            'file.mimes' => 'File harus berupa PDF.',
            'file.mimetypes' => 'File harus berupa PDF.',
            'file.max' => 'Ukuran PDF maksimal 10 MB.',
        ];
    }
}
