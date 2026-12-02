<?php

namespace App\Http\Requests\Admin;

use App\Rules\BebasKontrolKarakter;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTentangLandingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tentang_judul' => ['nullable', 'string', 'max:255', new BebasKontrolKarakter],
            'tentang_deskripsi' => ['nullable', 'string', 'max:5000', new BebasKontrolKarakter],
            'tentang_gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'hapus_tentang_gambar' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(array_map(
            fn ($value) => is_string($value) ? trim($value) : $value,
            $this->except(['tentang_gambar']),
        ));
    }

    public function messages(): array
    {
        return [
            'tentang_gambar.image' => 'Gambar section Tentang harus berupa gambar.',
            'tentang_gambar.mimes' => 'Gambar section Tentang harus berformat JPG, PNG, atau WEBP.',
            'tentang_gambar.max' => 'Ukuran gambar section Tentang maksimal 5 MB.',
            'tentang_gambar.uploaded' => 'Gambar section Tentang gagal diunggah. Kemungkinan ukuran melebihi batas server; coba perkecil gambarnya.',
        ];
    }
}
