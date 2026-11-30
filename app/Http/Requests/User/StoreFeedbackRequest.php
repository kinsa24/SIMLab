<?php

namespace App\Http\Requests\User;

use App\Models\Admin\Feedback;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Rapikan input: kategori/rating jadi angka, masukan di-trim. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'feedback_kategori_id' => $this->filled('feedback_kategori_id')
                ? (int) $this->input('feedback_kategori_id')
                : null,
            'rating' => $this->filled('rating') ? (int) $this->input('rating') : null,
            'masukan' => is_string($this->input('masukan')) ? trim($this->input('masukan')) : $this->input('masukan'),
        ]);
    }

    public function rules(): array
    {
        return [
            'feedback_kategori_id' => ['required', 'integer', 'exists:feedback_kategoris,id'],
            'rating' => ['required', 'integer', Rule::in(array_keys(Feedback::RATING))],
            'masukan' => ['required', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'feedback_kategori_id' => 'kategori layanan',
            'rating' => 'tingkat kepuasan',
            'masukan' => 'masukan & saran',
        ];
    }

    public function messages(): array
    {
        return [
            'feedback_kategori_id.required' => 'Kategori layanan wajib dipilih.',
            'feedback_kategori_id.exists' => 'Kategori layanan yang dipilih tidak valid.',
            'rating.required' => 'Tingkat kepuasan wajib dipilih.',
            'rating.in' => 'Tingkat kepuasan yang dipilih tidak valid.',
            'masukan.required' => 'Masukan & saran wajib diisi.',
            'masukan.max' => 'Masukan & saran maksimal 2000 karakter.',
        ];
    }
}
