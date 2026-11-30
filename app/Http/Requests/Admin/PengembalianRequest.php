<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin\Peminjaman;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class PengembalianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.detail_id' => ['required', 'distinct', 'exists:peminjaman_details,id'],
            'items.*.jumlah_baik' => ['required', 'integer', 'min:0'],
            'items.*.jumlah_rusak' => ['required', 'integer', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return [
            'items' => 'daftar barang',
            'items.*.detail_id' => 'item peminjaman',
            'items.*.jumlah_baik' => 'jumlah baik',
            'items.*.jumlah_rusak' => 'jumlah rusak',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Minimal satu barang harus diisi.',
            'items.min' => 'Minimal satu barang harus diisi.',
            'items.*.detail_id.distinct' => 'Terdapat item yang dikirim lebih dari satu kali.',
            'items.*.jumlah_baik.integer' => 'Jumlah baik harus berupa angka bulat.',
            'items.*.jumlah_baik.min' => 'Jumlah baik tidak boleh kurang dari 0.',
            'items.*.jumlah_rusak.integer' => 'Jumlah rusak harus berupa angka bulat.',
            'items.*.jumlah_rusak.min' => 'Jumlah rusak tidak boleh kurang dari 0.',
        ];
    }

    /**
     * Aturan bisnis: dijalankan hanya jika aturan dasar di rules() sudah lolos.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var Peminjaman $peminjaman */
            $peminjaman = $this->route('peminjaman');

            $details = $peminjaman->details()
                ->with('barang')
                ->get()
                ->keyBy('id');

            $errors = [];

            foreach ($this->input('items', []) as $item) {
                $detail = $details->get($item['detail_id']);

                if (! $detail || $detail->status !== 'menunggu_pengembalian') {
                    $errors[] = 'Salah satu item tidak sedang dalam pengajuan pengembalian.';

                    continue;
                }

                $baik = (int) $item['jumlah_baik'];
                $rusak = (int) $item['jumlah_rusak'];

                if ($baik + $rusak !== (int) $detail->jumlah) {
                    $errors[] = "Jumlah baik+rusak untuk \"{$detail->barang?->nama_barang}\" harus sama dengan jumlah dipinjam ({$detail->jumlah}).";
                }
            }

            if (! empty($errors)) {
                // Digabung jadi satu pesan agar sama seperti perilaku sebelumnya (errors.items).
                $validator->errors()->add('items', implode(' ', array_unique($errors)));
            }
        });
    }
}
