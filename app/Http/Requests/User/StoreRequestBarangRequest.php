<?php

namespace App\Http\Requests\User;

use App\Models\Admin\Barang;
use App\Models\Admin\RequestBarang;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRequestBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Rapikan input sebelum validasi: trim, kosong → null, dan mata_kuliah
     * dipaksa null bila kebutuhan bukan praktikum.
     */
    protected function prepareForValidation(): void
    {
        $bersih = fn (?string $value): ?string => $value === null ? null : (trim($value) === '' ? null : trim($value));

        $kebutuhan = $this->input('kebutuhan');

        $this->merge([
            'nama_barang' => is_string($this->input('nama_barang')) ? trim($this->input('nama_barang')) : $this->input('nama_barang'),
            'spesifikasi' => $bersih($this->input('spesifikasi')),
            'mata_kuliah' => $kebutuhan === RequestBarang::KEBUTUHAN_PRAKTIKUM ? $bersih($this->input('mata_kuliah')) : null,
            'keterangan' => $bersih($this->input('keterangan')),
        ]);
    }

    public function rules(): array
    {
        return [
            'nama_barang' => [
                'required',
                'string',
                'min:3',
                'max:150',
                // Tidak boleh hanya angka atau simbol: harus ada minimal satu huruf.
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (! preg_match('/\p{L}/u', (string) $value)) {
                        $fail('Nama barang harus memuat huruf, tidak boleh hanya angka atau simbol.');
                    }
                },
            ],
            'spesifikasi' => ['required', 'string', 'max:255'],
            'jenis_id' => ['required', 'exists:jenis_barangs,id'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'kebutuhan' => ['required', Rule::in(array_keys(RequestBarang::KEBUTUHAN))],
            'mata_kuliah' => [
                'nullable',
                'string',
                'max:100',
                Rule::requiredIf(fn () => $this->input('kebutuhan') === RequestBarang::KEBUTUHAN_PRAKTIKUM),
            ],
            'keterangan' => ['required', 'string', 'max:2000'],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_barang' => 'nama barang',
            'jenis_id' => 'jenis',
            'kebutuhan' => 'kebutuhan',
            'mata_kuliah' => 'mata kuliah',
            'foto' => 'foto barang',
        ];
    }

    public function messages(): array
    {
        return [
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'nama_barang.min' => 'Nama barang minimal 3 karakter.',
            'nama_barang.max' => 'Nama barang maksimal 150 karakter.',
            'spesifikasi.required' => 'Spesifikasi wajib diisi.',
            'spesifikasi.max' => 'Spesifikasi maksimal 255 karakter.',
            'jenis_id.required' => 'Jenis wajib dipilih.',
            'jenis_id.exists' => 'Jenis yang dipilih tidak valid.',
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.integer' => 'Jumlah harus berupa angka.',
            'jumlah.min' => 'Jumlah minimal 1.',
            'kebutuhan.required' => 'Kebutuhan wajib dipilih.',
            'kebutuhan.in' => 'Kebutuhan yang dipilih tidak valid.',
            'mata_kuliah.required' => 'Mata kuliah wajib diisi untuk kebutuhan praktikum.',
            'mata_kuliah.max' => 'Mata kuliah maksimal 100 karakter.',
            'keterangan.required' => 'Keterangan wajib diisi.',
            'keterangan.max' => 'Keterangan maksimal 2000 karakter.',
            'foto.required' => 'Gambar barang wajib diunggah.',
            'foto.image' => 'Foto barang harus berupa gambar.',
            'foto.mimes' => 'Foto barang harus berformat JPG atau PNG.',
            'foto.max' => 'Ukuran foto barang maksimal 2 MB.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if (! $v->errors()->has('nama_barang')) {
                $this->cekNamaSudahAdaDiKatalog($v);
                $this->cekDuplikatRequest($v);
            }
        });
    }

    /**
     * Request untuk barang yang sudah ada di katalog tidak perlu (hanya barang
     * yang belum ada sama sekali). Pesannya menyebut nama barang yang cocok.
     */
    private function cekNamaSudahAdaDiKatalog(Validator $v): void
    {
        $normal = Barang::normalisasiNama((string) $this->input('nama_barang'));

        $ada = Barang::where('nama_normal', $normal)->first(['nama_barang', 'kode_barang']);

        if ($ada) {
            $v->errors()->add(
                'nama_barang',
                "Barang ini sudah ada di katalog: {$ada->nama_barang} ({$ada->kode_barang})."
            );
        }
    }

    private function cekDuplikatRequest(Validator $v): void
    {
        $normal = Barang::normalisasiNama((string) $this->input('nama_barang'));

        $user = Auth::user();

        $duplikat = RequestBarang::where('user_type', $user?->getMorphClass())
            ->where('user_id', $user?->id)
            ->where('nama_normal', $normal)
            ->where('status', RequestBarang::STATUS_MENUNGGU)
            ->exists();

        if ($duplikat) {
            $v->errors()->add(
                'nama_barang',
                'Anda sudah mengajukan barang ini dan masih menunggu keputusan admin.'
            );
        }
    }
}
