<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_kategori' => ['required', 'string', 'max:255', 'unique:kategoris,nama_kategori,'.$this->route('kategori')->id],
            'kode_prefix' => [
                'required',
                'string',
                'max:5',
                'regex:/^[A-Za-z0-9]+$/',
                Rule::unique('kategoris', 'kode_prefix')->ignore($this->route('kategori')->id),
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (! is_string($value) || $value === '') {
                        return;
                    }

                    $kategori = $this->route('kategori');

                    if (strtoupper($value) !== strtoupper($kategori->kode_prefix) && $kategori->barangs()->exists()) {
                        $fail('Kode prefix tidak dapat diubah karena kategori ini sudah dipakai oleh barang.');
                    }
                },
            ],
        ];
    }
}
