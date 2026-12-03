<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin\LaboratoriumLanding;
use App\Rules\MaksKarakterTanpaSpasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LaboratoriumLandingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var LaboratoriumLanding|null $lab */
        $lab = $this->route('laboratoriumLanding');

        return [
            'nama_lab' => [
                'required',
                'string',
                'max:255',
                Rule::unique('laboratorium_landings', 'nama_lab')->ignore($lab?->id),
            ],
            'deskripsi' => ['nullable', 'string', new MaksKarakterTanpaSpasi(120)],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'hapus_foto' => ['nullable', 'boolean'],
            'urutan' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_lab.required' => 'Nama laboratorium wajib diisi.',
            'nama_lab.unique' => 'Nama laboratorium sudah ada.',
            'foto.uploaded' => 'Foto gagal diunggah. Kemungkinan ukuran melebihi batas server; coba perkecil fotonya.',
            'foto.image' => 'Foto harus berupa gambar.',
            'foto.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 5 MB.',
        ];
    }
}