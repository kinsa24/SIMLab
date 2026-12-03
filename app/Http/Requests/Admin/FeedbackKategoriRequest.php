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

    /** Trim input. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama' => is_string($this->input('nama')) ? trim($this->input('nama')) : $this->input('nama'),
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
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama kategori',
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
        ];
    }
}
