<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeedbackPertanyaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Trim pertanyaan. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'pertanyaan' => is_string($this->input('pertanyaan')) ? trim($this->input('pertanyaan')) : $this->input('pertanyaan'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $pertanyaan = $this->route('feedbackPertanyaan');
        $kategori = $this->route('feedbackKategori');

        $kategoriId = $pertanyaan?->feedback_kategori_id ?? $kategori?->id;

        return [
            'pertanyaan' => [
                'required',
                'string',
                'max:255',
                Rule::unique('feedback_pertanyaans', 'pertanyaan')
                    ->where(fn ($query) => $query->where('feedback_kategori_id', $kategoriId))
                    ->ignore($pertanyaan?->id),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'pertanyaan' => 'pertanyaan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pertanyaan.required' => 'Pertanyaan wajib diisi.',
            'pertanyaan.max' => 'Pertanyaan maksimal 255 karakter.',
            'pertanyaan.unique' => 'Pertanyaan ini sudah ada di kategori yang sama.',
        ];
    }
}
