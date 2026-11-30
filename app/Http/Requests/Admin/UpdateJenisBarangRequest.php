<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateJenisBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_jenis' => [
                'required',
                'string',
                'max:255',
                'unique:jenis_barangs,nama_jenis,'.$this->route('jenisBarang')->id,
            ],
            'wajib_dikembalikan' => ['sometimes', 'boolean'],
        ];
    }
}
