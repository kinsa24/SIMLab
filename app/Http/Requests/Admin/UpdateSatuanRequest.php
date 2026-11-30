<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSatuanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_satuan' => ['required', 'string', 'max:255', 'unique:satuans,nama_satuan,'.$this->route('satuan')->id],
        ];
    }
}
