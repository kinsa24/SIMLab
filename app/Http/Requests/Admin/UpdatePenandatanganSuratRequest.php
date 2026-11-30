<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePenandatanganSuratRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $jenisSurat = (string) $this->input('jenis_surat');
        $slotValid = array_keys(config("penandatangan.jenis_surat.{$jenisSurat}.slots", []));

        return [
            'jenis_surat' => [
                'required',
                'string',
                Rule::in(array_keys(config('penandatangan.jenis_surat', []))),
            ],
            'slots' => ['required', 'array', 'min:1'],
            'slots.*.tipe' => ['required', 'string', Rule::in($slotValid)],
            'slots.*.nama' => ['required', 'string', 'max:255'],
            'slots.*.nip' => ['nullable', 'string', 'max:30'],
            'slots.*.jabatan' => ['required', 'string', 'max:255'],
            'slots.*.alamat' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis_surat.required' => 'Jenis surat wajib dipilih.',
            'jenis_surat.in' => 'Jenis surat tidak dikenali.',
            'slots.required' => 'Data penandatangan wajib diisi.',
            'slots.min' => 'Data penandatangan wajib diisi.',
            'slots.*.tipe.in' => 'Slot penandatangan tidak sesuai dengan jenis surat.',
            'slots.*.nama.required' => 'Nama penandatangan wajib diisi.',
            'slots.*.jabatan.required' => 'Jabatan wajib diisi.',
            'slots.*.nip.max' => 'NIP maksimal 30 karakter.',
            'slots.*.alamat.max' => 'Alamat maksimal 255 karakter.',
        ];
    }
}
