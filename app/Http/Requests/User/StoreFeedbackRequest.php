<?php

namespace App\Http\Requests\User;

use App\Models\Admin\Feedback;
use App\Models\Admin\FeedbackPertanyaan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Rapikan input: kategori/nilai jadi angka, masukan di-trim. */
    protected function prepareForValidation(): void
    {
        $jawaban = $this->input('jawaban');

        if (is_array($jawaban)) {
            $jawaban = array_values(array_map(function ($item) {
                if (! is_array($item)) {
                    return $item;
                }

                return [
                    'feedback_pertanyaan_id' => filled($item['feedback_pertanyaan_id'] ?? null)
                        ? (int) $item['feedback_pertanyaan_id']
                        : null,
                    'nilai' => filled($item['nilai'] ?? null) ? (int) $item['nilai'] : null,
                ];
            }, $jawaban));
        }

        $masukan = $this->input('masukan');
        $masukan = is_string($masukan) ? trim($masukan) : $masukan;

        $this->merge([
            'feedback_kategori_id' => $this->filled('feedback_kategori_id')
                ? (int) $this->input('feedback_kategori_id')
                : null,
            'masukan' => $masukan === '' ? null : $masukan,
            'jawaban' => $jawaban,
        ]);
    }

    public function rules(): array
    {
        return [
            'feedback_kategori_id' => ['required', 'integer', 'exists:feedback_kategoris,id'],
            'masukan' => ['nullable', 'string', 'max:2000'],
            'jawaban' => ['present', 'array'],
            'jawaban.*.feedback_pertanyaan_id' => ['required', 'integer'],
            'jawaban.*.nilai' => ['required', 'integer', Rule::in(array_keys(Feedback::RATING))],
        ];
    }

    /**
     * Pastikan seluruh pertanyaan kategori terpilih dijawab tepat sekali dan
     * tidak ada jawaban untuk pertanyaan di luar kategori tersebut.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('feedback_kategori_id')) {
                    return;
                }

                $kategoriId = $this->input('feedback_kategori_id');

                if (! $kategoriId) {
                    return;
                }

                $pertanyaanIds = FeedbackPertanyaan::where('feedback_kategori_id', $kategoriId)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $jawaban = $this->input('jawaban');
                $dijawab = collect(is_array($jawaban) ? $jawaban : [])
                    ->pluck('feedback_pertanyaan_id')
                    ->filter()
                    ->map(fn ($id) => (int) $id)
                    ->values();

                if ($pertanyaanIds !== [] && array_diff($pertanyaanIds, $dijawab->all()) !== []) {
                    $validator->errors()->add('jawaban', 'Semua pertanyaan wajib dijawab.');
                }

                if (array_diff($dijawab->all(), $pertanyaanIds) !== []) {
                    $validator->errors()->add('jawaban', 'Terdapat jawaban yang tidak sesuai kategori layanan.');
                }

                if ($dijawab->count() !== $dijawab->unique()->count()) {
                    $validator->errors()->add('jawaban', 'Terdapat jawaban ganda untuk pertanyaan yang sama.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'feedback_kategori_id' => 'kategori layanan',
            'masukan' => 'masukan & saran',
            'jawaban' => 'jawaban',
            'jawaban.*.nilai' => 'nilai kepuasan',
        ];
    }

    public function messages(): array
    {
        return [
            'feedback_kategori_id.required' => 'Kategori layanan wajib dipilih.',
            'feedback_kategori_id.exists' => 'Kategori layanan yang dipilih tidak valid.',
            'masukan.max' => 'Masukan & saran maksimal 2000 karakter.',
            'jawaban.required' => 'Semua pertanyaan wajib dijawab.',
            'jawaban.*.nilai.required' => 'Tingkat kepuasan wajib dipilih.',
            'jawaban.*.nilai.in' => 'Tingkat kepuasan yang dipilih tidak valid.',
        ];
    }
}
