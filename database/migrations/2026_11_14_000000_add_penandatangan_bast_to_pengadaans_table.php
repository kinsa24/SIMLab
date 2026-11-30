<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengadaans', function (Blueprint $table) {
            // Snapshot penandatangan BAST diambil saat pengadaan difinalkan,
            // sehingga dokumen lama tidak berubah saat data penandatangan diedit.
            $table->json('penandatangan_bast')->nullable()->after('status');
        });

        // Pengadaan selesai yang sudah ada dibekukan dengan data penandatangan
        // saat ini — mendekati perilaku snapshot sedekat mungkin.
        $snapshot = $this->snapshotDariMaster();

        if ($snapshot !== []) {
            DB::table('pengadaans')
                ->where('status', 'selesai')
                ->whereNull('penandatangan_bast')
                ->update(['penandatangan_bast' => json_encode($snapshot)]);
        }
    }

    public function down(): void
    {
        Schema::table('pengadaans', function (Blueprint $table) {
            $table->dropColumn('penandatangan_bast');
        });
    }

    /**
     * @return array<string, array{nama: string|null, nip: string|null, jabatan: string|null, alamat: string|null}>
     */
    private function snapshotDariMaster(): array
    {
        $kepalaLab = config('surat.kepala_lab', []);

        $rows = DB::table('penandatangans')
            ->where('jenis_surat', 'bast_pengadaan')
            ->get()
            ->keyBy('tipe');

        $snapshot = [];

        foreach (['pihak_pertama', 'pihak_kedua', 'mengetahui'] as $tipe) {
            $row = $rows->get($tipe);
            $fallback = $tipe === 'pihak_kedua' ? $kepalaLab : [];

            $snapshot[$tipe] = [
                'nama' => $row->nama ?? ($fallback['nama'] ?? null),
                'nip' => $row->nip ?? ($fallback['nip'] ?? null),
                'jabatan' => $row->jabatan ?? ($fallback['jabatan'] ?? null),
                'alamat' => $row->alamat ?? ($fallback['alamat'] ?? null),
            ];
        }

        return $snapshot;
    }
};
