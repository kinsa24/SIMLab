<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin\Inventaris;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInventarisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kode_barang' => ['nullable', 'string', 'max:255'],
            'nup' => ['nullable', 'string', 'max:255'],
            'nama_barang' => ['required', 'string', 'max:255'],
            'merk_tipe' => ['nullable', 'string', 'max:255'],
            'tahun_perolehan' => ['required', 'integer', 'digits:4', 'min:1900', 'max:'.date('Y')],
            'jumlah' => ['required', 'integer', 'min:1'],
            'laboratorium_id' => ['required', 'exists:laboratoriums,id'],
            'kondisi' => ['required', 'string', Rule::in(array_keys(Inventaris::KONDISI))],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'hapus_foto' => ['nullable', 'boolean'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'foto.uploaded' => 'Foto gagal diunggah. Kemungkinan ukuran melebihi batas server; coba perkecil fotonya.',
            'foto.image' => 'Foto harus berupa gambar.',
            'foto.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 5 MB.',
        ];
    }
}
