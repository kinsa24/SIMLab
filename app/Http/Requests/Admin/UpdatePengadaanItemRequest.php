<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin\BarangMasuk;
use App\Models\Admin\Pengadaan;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePengadaanItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Pengadaan $pengadaan */
        $pengadaan = $this->route('pengadaan');

        abort_unless($pengadaan->tanggal->toDateString() === $this->route('tanggal'), 404);

        /** @var BarangMasuk $barangMasuk */
        $barangMasuk = $this->route('barangMasuk');

        if ($barangMasuk->pengadaan_id !== $pengadaan->id) {
            abort(404);
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'jumlah' => ['required', 'integer', 'min:1'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }
}
