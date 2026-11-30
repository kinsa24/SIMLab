<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Samakan label identitas lama dengan format baru:
     * - "Stock Opname PNPB Ganjil 2026/2027" -> "PNPB Ganjil 2026/2027"
     * - "Tanpa sumber pengadaan" -> "Opname 14/11/2026"
     */
    public function up(): void
    {
        $kegiatans = DB::table('stok_opname_kegiatans')
            ->get(['id', 'sumber', 'periode', 'tanggal', 'nama']);

        foreach ($kegiatans as $kegiatan) {
            $bagian = trim(implode(' ', array_filter([
                trim((string) $kegiatan->sumber),
                trim((string) $kegiatan->periode),
            ])));

            $nama = $bagian !== ''
                ? $bagian
                : 'Opname '.Carbon::parse($kegiatan->tanggal)->format('d/m/Y');

            if ($nama === $kegiatan->nama) {
                continue;
            }

            DB::table('stok_opname_kegiatans')
                ->where('id', $kegiatan->id)
                ->update(['nama' => $nama, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Label lama tidak dikembalikan: format "Stock Opname ..." tidak dipakai lagi.
    }
};
