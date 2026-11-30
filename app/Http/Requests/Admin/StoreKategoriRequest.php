<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreKategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_kategori' => ['required', 'string', 'max:255', 'unique:kategoris,nama_kategori'],
            'kode_prefix' => ['required', 'string', 'max:5', 'regex:/^[A-Za-z0-9]+$/', 'unique:kategoris,kode_prefix'],
        ];
    }
}
