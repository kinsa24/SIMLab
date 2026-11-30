<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ImportPengadaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        abort_unless($this->route('pengadaan')->tanggal->toDateString() === $this->route('tanggal'), 404);

        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:5120', 'mimes:xlsx,xls,csv'],
        ];
    }
}
