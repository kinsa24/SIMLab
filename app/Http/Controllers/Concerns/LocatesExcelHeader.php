<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Str;

trait LocatesExcelHeader
{
    /**
     * Cari baris header di 20 baris pertama: baris pertama yang memuat semua
     * kolom wajib. Sel dinormalkan dulu (huruf kecil, tanpa spasi tepi), jadi
     * header boleh berada di bawah baris judul sekalipun.
     *
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<string, array<int, string>>  $columns  key => daftar alias kolom
     * @param  array<int, string>  $required  key yang wajib ada semua
     * @return array{row: int, columns: array<string, int>}|null
     */
    protected function locateExcelHeader(array $rows, array $columns, array $required): ?array
    {
        $limit = min(count($rows), 20);

        for ($r = 0; $r < $limit; $r++) {
            $cells = array_map(
                fn ($cell) => Str::of((string) $cell)->lower()->trim()->toString(),
                (array) $rows[$r],
            );

            $map = [];

            foreach ($columns as $key => $aliases) {
                foreach ($cells as $index => $value) {
                    if (in_array($value, $aliases, true)) {
                        $map[$key] = $index;
                        break;
                    }
                }
            }

            if (count(array_intersect_key($map, array_flip($required))) === count($required)) {
                return ['row' => $r, 'columns' => $map];
            }
        }

        return null;
    }
}
