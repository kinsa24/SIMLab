<?php

namespace App\Http\Requests\Admin;

use App\Rules\MaksKarakterTanpaSpasi;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLaboratoriumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_lab' => [
                'required',
                'string',
                'max:255',
                'unique:laboratoriums,nama_lab,'.$this->route('laboratorium')->id,
            ],
            'deskripsi' => ['nullable', 'string', new MaksKarakterTanpaSpasi(120)],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_foto' => ['nullable', 'boolean'],
        ];
    }
}
