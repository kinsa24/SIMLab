<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStokOpnameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kegiatan_id' => ['nullable', 'exists:stok_opname_kegiatans,id'],
            // Sumber wajib dipilih saat membuat identitas baru. Saat menambah
            // laboratorium ke identitas yang sudah ada, sumber ikut identitas.
            'sumber' => [
                Rule::requiredIf(fn (): bool => blank($this->input('kegiatan_id'))),
                'nullable',
                'string',
                'max:255',
            ],
            'periode' => ['nullable', 'string', 'max:255'],
            'tanggal_opname' => ['required', 'date'],
            'laboratorium_id' => ['nullable', 'exists:laboratoriums,id'],
            'finalize' => ['required', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.barang_id' => ['required', 'exists:barangs,id'],
            'items.*.stok_fisik' => ['required', 'integer', 'min:0'],
            'items.*.stok_bekas_fisik' => ['nullable', 'integer', 'min:0'],
            'items.*.keterangan' => ['nullable', 'string', 'max:120'],
            'items.*.keterangan_bekas' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function attributes(): array
    {
        return [
            'kegiatan_id' => 'kegiatan stok opname',
            'sumber' => 'sumber pengadaan',
            'periode' => 'periode pengadaan',
            'tanggal_opname' => 'tanggal opname',
            'laboratorium_id' => 'laboratorium',
            'items' => 'daftar barang',
            'items.*.barang_id' => 'barang',
            'items.*.stok_fisik' => 'stok fisik',
            'items.*.stok_bekas_fisik' => 'stok fisik bekas',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Minimal satu barang harus diisi.',
            'items.min' => 'Minimal satu barang harus diisi.',
            'sumber.required' => 'Sumber pengadaan wajib dipilih.',
            'items.*.stok_fisik.min' => 'Stok fisik tidak boleh kurang dari 0.',
            'items.*.stok_fisik.integer' => 'Stok fisik harus berupa angka bulat.',
            'items.*.stok_bekas_fisik.min' => 'Stok fisik bekas tidak boleh kurang dari 0.',
            'items.*.stok_bekas_fisik.integer' => 'Stok fisik bekas harus berupa angka bulat.',
        ];
    }
}
