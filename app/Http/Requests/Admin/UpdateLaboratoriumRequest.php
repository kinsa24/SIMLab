<?php

namespace App\Http\Requests\Admin;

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
        ];
    }
}