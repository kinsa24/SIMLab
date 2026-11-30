<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StorePengadaanItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        abort_unless($this->route('pengadaan')->tanggal->toDateString() === $this->route('tanggal'), 404);

        return true;
    }

    public function rules(): array
    {
        return [
            'barang_id' => ['required', 'exists:barangs,id'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }
}
