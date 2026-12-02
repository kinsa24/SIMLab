<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin\HeroFoto;
use App\Rules\BebasKontrolKarakter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdatePengaturanLandingRequest extends FormRequest
{
    private const KUNCI_URL = [
        'footer_link_jtik',
        'footer_link_ft',
        'footer_link_unm',
        'footer_instagram',
        'footer_facebook',
        'footer_youtube',
        'footer_website',
        'footer_maps',
    ];

    private const MAKS_FOTO_HERO = 5;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            // Foto hero dikelola sebagai daftar berurutan. Token pada
            // hero_foto_urutan berupa "id:<id>" untuk foto lama atau
            // "baru:<n>" untuk berkas pada hero_foto_baru.
            'hero_foto_baru' => ['nullable', 'array', 'max:'.self::MAKS_FOTO_HERO],
            'hero_foto_baru.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'hero_foto_urutan' => ['nullable', 'array', 'max:'.self::MAKS_FOTO_HERO],
            'hero_foto_urutan.*' => ['string', 'max:50'],
            'hero_foto_hapus' => ['nullable', 'array'],
            'hero_foto_hapus.*' => ['integer', 'exists:hero_fotos,id'],

            'tentang_judul' => ['nullable', 'string', 'max:255', new BebasKontrolKarakter],
            'tentang_deskripsi' => ['nullable', 'string', 'max:5000', new BebasKontrolKarakter],
            'tentang_gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'hapus_tentang_gambar' => ['nullable', 'boolean'],

            'layanan_peminjaman' => ['required', 'string', 'max:2000', new BebasKontrolKarakter],
            'layanan_pengembalian' => ['required', 'string', 'max:2000', new BebasKontrolKarakter],
            'layanan_bebas_lab' => ['required', 'string', 'max:2000', new BebasKontrolKarakter],
            'footer_deskripsi' => ['required', 'string', 'max:2000', new BebasKontrolKarakter],
            'footer_subjudul' => ['nullable', 'string', 'max:255', new BebasKontrolKarakter],
            'footer_alamat' => ['required', 'string', 'max:1000', new BebasKontrolKarakter],
            'footer_kontak' => ['required', 'string', 'max:255', new BebasKontrolKarakter],
            'footer_telepon' => ['nullable', 'string', 'max:50', new BebasKontrolKarakter],
        ];

        foreach (self::KUNCI_URL as $key) {
            $rules[$key] = ['nullable', 'string', 'url', 'max:2048', new BebasKontrolKarakter];
        }

        return $rules;
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $hapus = array_map('intval', (array) $this->input('hero_foto_hapus', []));
                $tersisa = HeroFoto::query()
                    ->when($hapus !== [], fn ($query) => $query->whereNotIn('id', $hapus))
                    ->count();
                $baru = count((array) $this->file('hero_foto_baru', []));

                if ($tersisa + $baru > self::MAKS_FOTO_HERO) {
                    $validator->errors()->add(
                        'hero_foto_baru',
                        'Maksimal '.self::MAKS_FOTO_HERO.' foto hero. Hapus beberapa foto terlebih dahulu.',
                    );
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(array_map(
            fn ($value) => is_string($value) ? trim($value) : $value,
            $this->except(['hero_foto_baru', 'tentang_gambar']),
        ));
    }

    public function messages(): array
    {
        return [
            'hero_foto_baru.max' => 'Maksimal '.self::MAKS_FOTO_HERO.' foto hero dalam satu unggahan.',
            'hero_foto_baru.*.image' => 'Setiap foto hero harus berupa gambar.',
            'hero_foto_baru.*.mimes' => 'Foto hero harus berformat JPG, PNG, atau WEBP.',
            'hero_foto_baru.*.max' => 'Ukuran setiap foto hero maksimal 5 MB.',
            'hero_foto_baru.*.uploaded' => 'Salah satu foto hero gagal diunggah. Kemungkinan ukurannya melebihi batas server; coba perkecil fotonya.',
            'tentang_gambar.image' => 'Gambar section Tentang harus berupa gambar.',
            'tentang_gambar.mimes' => 'Gambar section Tentang harus berformat JPG, PNG, atau WEBP.',
            'tentang_gambar.max' => 'Ukuran gambar section Tentang maksimal 5 MB.',
            'tentang_gambar.uploaded' => 'Gambar section Tentang gagal diunggah. Kemungkinan ukuran melebihi batas server; coba perkecil gambarnya.',
        ];
    }
}
