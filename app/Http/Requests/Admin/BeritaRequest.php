<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin\Berita;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BeritaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'in:'.implode(',', Berita::KATEGORI)],
            'ringkasan' => ['nullable', 'string', 'max:500'],
            'isi' => ['required', 'string', 'max:50000'],
            'status' => ['required', 'in:'.implode(',', Berita::STATUS)],
            'tanggal_terbit' => ['nullable', 'date'],
            'gambar_sampul' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Judul wajib diisi.',
            'kategori.in' => 'Kategori tidak valid.',
            'isi.required' => 'Isi berita wajib diisi.',
            'isi.max' => 'Isi berita maksimal 50.000 karakter.',
            'status.in' => 'Status tidak valid.',
            'gambar_sampul.image' => 'Gambar sampul harus berupa gambar.',
            'gambar_sampul.mimes' => 'Gambar sampul harus berformat JPG, PNG, atau WEBP.',
            'gambar_sampul.max' => 'Ukuran gambar sampul maksimal 5 MB.',
            'gambar_sampul.uploaded' => 'Gambar sampul gagal diunggah. Kemungkinan ukuran melebihi batas server; coba perkecil gambarnya.',
        ];
    }
}
