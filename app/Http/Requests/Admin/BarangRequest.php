<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin\Barang;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class BarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_barang' => ['required', 'string', 'max:255'],
            'jenis_id' => ['required', 'exists:jenis_barangs,id'],
            'kategori_id' => ['required', 'exists:kategoris,id'],
            'satuan_id' => ['required', 'exists:satuans,id'],
            'laboratorium_id' => ['required', 'exists:laboratoriums,id'],
            'spesifikasi' => ['nullable', 'string', 'max:5000'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'hapus_gambar' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'gambar.uploaded' => 'Gambar gagal diunggah. Kemungkinan ukuran melebihi batas server; coba perkecil gambarnya.',
            'gambar.image' => 'Gambar harus berupa gambar.',
            'gambar.mimes' => 'Gambar harus berformat JPG, PNG, atau WEBP.',
            'gambar.max' => 'Ukuran gambar maksimal 5 MB.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->hasAny(['nama_barang', 'jenis_id'])) {
                return;
            }

            // Saat edit, barang yang sedang diedit tidak dihitung sebagai duplikat
            $route = $this->route('barang');
            $ignoreId = $route instanceof Barang ? $route->id : $route;

            $ada = Barang::where('jenis_id', $this->input('jenis_id'))
                ->where('nama_normal', Barang::normalisasiNama((string) $this->input('nama_barang')))
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->first(['nama_barang', 'kode_barang']);

            if ($ada) {
                $v->errors()->add(
                    'nama_barang',
                    "Barang ini sudah terdaftar: {$ada->nama_barang} ({$ada->kode_barang})."
                );
            }
        });
    }
}
