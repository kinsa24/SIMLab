<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

/**
 * Mengambil gambar yang DITEMPEL di dalam sel Excel (bukan tautan/nama file)
 * dan menyimpannya sementara agar bisa dipratinjau lalu dipindahkan saat impor.
 *
 * Gambar hanya terbaca dari format .xlsx/.xlsm; format .xls lama tidak dibaca.
 */
class ExcelGambarExtractor
{
    public const MAKS_BYTE = 5 * 1024 * 1024;

    public const FOLDER_TEMP = 'import-tmp';

    private const UMUR_TEMP_JAM = 24;

    /**
     * @param  int  $kolomGambar  indeks kolom gambar (0-based)
     * @param  int  $barisDataPertama  nomor baris Excel (1-based) tempat data dimulai
     * @return array<int, array{temp: string, url: string, terlalu_besar: bool, ekstensi: string}>
     */
    public function extract(UploadedFile $file, int $kolomGambar, int $barisDataPertama): array
    {
        $this->bersihkanTempLama();

        $reader = IOFactory::createReaderForFile($file->getRealPath());

        if (! $reader instanceof XlsxReader) {
            return [];
        }

        $reader->setReadDataOnly(false);
        $spreadsheet = $reader->load($file->getRealPath());

        try {
            $sheet = $spreadsheet->getSheet(0);
            $token = (string) Str::uuid();
            $hurufKolom = Coordinate::stringFromColumnIndex($kolomGambar + 1);
            $hasil = [];

            foreach ($sheet->getDrawingCollection() as $drawing) {
                if (! $drawing instanceof Drawing) {
                    continue;
                }

                [$huruf, $baris] = Coordinate::coordinateFromString($drawing->getCoordinates());

                if (strcasecmp($huruf, $hurufKolom) !== 0 || $baris < $barisDataPertama) {
                    continue;
                }

                // Satu gambar per baris; gambar pertama yang dipakai.
                if (isset($hasil[$baris])) {
                    continue;
                }

                $isi = @file_get_contents($drawing->getPath());

                if ($isi === false) {
                    continue;
                }

                // Ekstensi ditentukan dari isi berkas, bukan nama — berkas
                // unggahan sementara bisa saja bernama "*.tmp".
                $ekstensi = $this->ekstensiGambar($isi);

                if ($ekstensi === null) {
                    continue;
                }

                $temp = self::FOLDER_TEMP.'/'.$token.'/'.$baris.'.'.$ekstensi;
                Storage::disk('public')->put($temp, $isi);

                $hasil[$baris] = [
                    'temp' => $temp,
                    'url' => Storage::disk('public')->url($temp),
                    'terlalu_besar' => strlen($isi) > self::MAKS_BYTE,
                    'ekstensi' => $ekstensi,
                ];
            }

            return $hasil;
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    /** Ekstensi berdasarkan tipe MIME isi gambar; null bila bukan gambar didukung. */
    private function ekstensiGambar(string $isi): ?string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($isi);

        return match ($mime) {
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'image/bmp' => 'bmp',
            default => null,
        };
    }

    /**
     * Pindahkan gambar sementara ke folder permanen barang.
     * Mengembalikan path baru, atau null bila berkas sementara tidak ada.
     */
    public function pindahkan(string $temp): ?string
    {
        $disk = Storage::disk('public');

        if (! str_starts_with($temp, self::FOLDER_TEMP.'/') || ! $disk->exists($temp)) {
            return null;
        }

        $tujuan = 'barang/'.Str::after($temp, self::FOLDER_TEMP.'/');

        $disk->move($temp, $tujuan);

        return $tujuan;
    }

    /** Hapus folder sementara yang sudah kedaluwarsa. */
    public function bersihkanTempLama(): void
    {
        $disk = Storage::disk('public');
        $batas = now()->subHours(self::UMUR_TEMP_JAM)->getTimestamp();

        foreach ($disk->directories(self::FOLDER_TEMP) as $folder) {
            if ($disk->lastModified($folder) < $batas) {
                $disk->deleteDirectory($folder);
            }
        }
    }
}
