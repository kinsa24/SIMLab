<?php

namespace App\Http\Requests\Admin;

use App\Http\Controllers\Admin\BarangController;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\Satuan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BarangImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rows' => ['required', 'array', 'min:1', 'max:'.BarangController::IMPORT_MAX_ROWS],
            'rows.*.nama_barang' => ['required', 'string', 'max:255'],
            'rows.*.jenis_id' => ['required', Rule::in(JenisBarang::pluck('id')->all())],
            'rows.*.kategori_id' => ['required', Rule::in(Kategori::pluck('id')->all())],
            'rows.*.satuan_id' => ['required', Rule::in(Satuan::pluck('id')->all())],
            'rows.*.laboratorium_id' => ['required', Rule::in(Laboratorium::pluck('id')->all())],
            'rows.*.spesifikasi' => ['nullable', 'string', 'max:5000'],
            'rows.*.gambar_temp' => ['nullable', 'string', 'max:255'],
        ];
    }
}
