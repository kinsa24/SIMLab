<?php

namespace App\Http\Requests\Admin;

use App\Rules\BebasKontrolKarakter;
use Illuminate\Foundation\Http\FormRequest;

class FaqKontakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'faq_wa_nomor' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-(). ]+$/', new BebasKontrolKarakter],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'faq_wa_nomor.regex' => 'Nomor WhatsApp hanya boleh berisi angka, spasi, tanda +, -, titik, atau kurung.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('faq_wa_nomor'))) {
            $this->merge([
                'faq_wa_nomor' => trim($this->input('faq_wa_nomor')),
            ]);
        }
    }
}
