<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;

/**
 * Data penandatangan dokumen, dikelompokkan per jenis surat.
 *
 * @property int $id
 * @property string $jenis_surat
 * @property string $tipe
 * @property string|null $nama
 * @property string|null $nip
 * @property string|null $jabatan
 * @property string|null $alamat
 */
class Penandatangan extends Model
{
    public const PIHAK_PERTAMA = 'pihak_pertama';

    public const PIHAK_KEDUA = 'pihak_kedua';

    public const MENGETAHUI = 'mengetahui';

    public const KEPALA_LABORATORIUM = 'kepala_laboratorium';

    public const ADMIN_LABORATORIUM = 'admin_laboratorium';

    public const JENIS_BAST_PENGADAAN = 'bast_pengadaan';

    public const JENIS_SURAT_BEBAS_LAB = 'surat_bebas_laboratorium';

    public const JENIS_FORMULIR_PEMINJAMAN = 'formulir_peminjaman';

    protected $table = 'penandatangans';

    protected $fillable = [
        'jenis_surat',
        'tipe',
        'nama',
        'nip',
        'jabatan',
        'alamat',
    ];

    /** Label jenis surat dari config. */
    public static function labelJenis(string $jenisSurat): string
    {
        return config("penandatangan.jenis_surat.{$jenisSurat}.label", $jenisSurat);
    }

    /**
     * Data penandatangan siap pakai untuk PDF: baris database, lalu data
     * bawaan config bila kolomnya masih kosong.
     *
     * @return array{nama: string|null, nip: string|null, jabatan: string|null, alamat: string|null}
     */
    public static function resolve(string $jenisSurat, string $tipe): array
    {
        $item = self::query()
            ->where('jenis_surat', $jenisSurat)
            ->where('tipe', $tipe)
            ->first();

        $default = config("penandatangan.jenis_surat.{$jenisSurat}.slots.{$tipe}.default", []);

        return [
            'nama' => $item?->nama ?: ($default['nama'] ?? null),
            'nip' => $item?->nip ?: ($default['nip'] ?? null),
            'jabatan' => $item?->jabatan ?: ($default['jabatan'] ?? null),
            'alamat' => $item?->alamat,
        ];
    }

    /**
     * Snapshot seluruh slot BAST Pengadaan untuk dibekukan saat pengadaan
     * difinalkan, sehingga dokumen lama tidak berubah saat data diedit.
     *
     * @return array<string, array{nama: string|null, nip: string|null, jabatan: string|null, alamat: string|null}>
     */
    public static function snapshotBast(): array
    {
        $slots = config('penandatangan.jenis_surat.'.self::JENIS_BAST_PENGADAAN.'.slots', []);

        return collect($slots)
            ->mapWithKeys(fn (array $slot, string $tipe) => [
                $tipe => self::resolve(self::JENIS_BAST_PENGADAAN, $tipe),
            ])
            ->all();
    }
}
