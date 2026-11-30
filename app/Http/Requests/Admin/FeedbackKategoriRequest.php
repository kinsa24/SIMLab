<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeedbackKategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Trim input; pesan kosong disimpan sebagai null. */
    protected function prepareForValidation(): void
    {
        $pesan = $this->input('pesan');

        $this->merge([
            'nama' => is_string($this->input('nama')) ? trim($this->input('nama')) : $this->input('nama'),
            'pesan' => is_string($pesan) && trim($pesan) !== '' ? trim($pesan) : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $feedbackKategori = $this->route('feedbackKategori');

        return [
            'nama' => [
                'required',
                'string',
                'max:255',
                Rule::unique('feedback_kategoris', 'nama')->ignore($feedbackKategori?->id ?? $feedbackKategori),
            ],
            'pesan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama kategori',
            'pesan' => 'pesan panduan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.unique' => 'Nama kategori sudah digunakan.',
            'pesan.max' => 'Pesan panduan maksimal 500 karakter.',
        ];
    }
}
