<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin\StokOpname;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStokOpnameRequest extends FormRequest
{
    /**
     * Opname yang sudah selesai tidak boleh diubah lagi.
     */
    public function authorize(): bool
    {
        /** @var StokOpname $stokOpname */
        $stokOpname = $this->route('stokOpname');

        return $stokOpname->status !== 'selesai';
    }

    protected function failedAuthorization(): void
    {
        throw new AuthorizationException('Opname sudah selesai, tidak dapat diubah.');
    }

    public function rules(): array
    {
        return [
            'tanggal_opname' => ['sometimes', 'required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'exists:stok_opname_items,id'],
            'items.*.stok_fisik' => ['required', 'integer', 'min:0'],
            'items.*.stok_bekas_fisik' => ['nullable', 'integer', 'min:0'],
            'items.*.keterangan' => ['nullable', 'string', 'max:120'],
            'items.*.keterangan_bekas' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tanggal_opname' => 'tanggal opname',
            'items' => 'daftar barang',
            'items.*.id' => 'item opname',
            'items.*.stok_fisik' => 'stok fisik',
            'items.*.stok_bekas_fisik' => 'stok fisik bekas',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Minimal satu barang harus diisi.',
            'items.min' => 'Minimal satu barang harus diisi.',
            'items.*.stok_fisik.min' => 'Stok fisik tidak boleh kurang dari 0.',
            'items.*.stok_fisik.integer' => 'Stok fisik harus berupa angka bulat.',
            'items.*.stok_bekas_fisik.min' => 'Stok fisik bekas tidak boleh kurang dari 0.',
            'items.*.stok_bekas_fisik.integer' => 'Stok fisik bekas harus berupa angka bulat.',
        ];
    }
}
