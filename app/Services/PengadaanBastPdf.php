<?php

namespace App\Services;

use App\Models\Admin\BarangMasuk;
use App\Models\Admin\Penandatangan;
use App\Models\Admin\Pengadaan;
use Barryvdh\DomPDF\Facade\Pdf as DomPdfFacade;
use Barryvdh\DomPDF\PDF;
use Illuminate\Support\Carbon;

class PengadaanBastPdf
{
    public function make(Pengadaan $pengadaan): PDF
    {
        $items = $pengadaan->barangMasuks()
            ->with(['barang.satuan:id,nama_satuan'])
            ->get()
            ->map(fn (BarangMasuk $barangMasuk) => [
                'barang' => $barangMasuk->barang->nama_barang,
                'spesifikasi' => $barangMasuk->barang->spesifikasi ?? '',
                'volume' => $barangMasuk->jumlah,
                'satuan' => $barangMasuk->barang->satuan?->nama_satuan ?? '-',
                'keterangan' => $barangMasuk->keterangan ?? '',
            ])
            ->values()
            ->all();

        return $this->render(
            $pengadaan->tanggal->locale('id'),
            $pengadaan->periode ?: '-',
            $items,
            $this->penandatanganBast($pengadaan),
        );
    }

    /**
     * Preview BAST memakai data penandatangan yang sedang diisi di form,
     * tanpa membaca pengadaan tertentu.
     *
     * @param  array<string, array{nama?: string|null, nip?: string|null, jabatan?: string|null, alamat?: string|null}>  $penandatangan
     */
    public function makePreview(array $penandatangan): PDF
    {
        $tanggal = now()->locale('id');

        return $this->render(
            $tanggal,
            'TA '.$tanggal->year.'/'.($tanggal->year + 1),
            [[
                'barang' => 'Contoh Barang',
                'spesifikasi' => 'Contoh spesifikasi barang',
                'volume' => 1,
                'satuan' => 'Unit',
                'keterangan' => '-',
            ]],
            $this->lengkapiSlot($penandatangan),
        );
    }

    public function filename(Pengadaan $pengadaan): string
    {
        // Pola: "BAST BP TIK <SUMBER> <TAHUN MASUK>.pdf"
        $sumber = trim((string) $pengadaan->sumber);
        $labelSumber = $sumber !== '' ? mb_strtoupper($sumber) : 'TANPA SUMBER';
        $tahun = $pengadaan->tanggal?->year ?? now()->year;

        return $this->namaFileAman("BAST BP TIK {$labelSumber} {$tahun}").'.pdf';
    }

    /** Buang karakter yang tidak boleh ada di nama file, rapikan spasi. */
    private function namaFileAman(string $nama): string
    {
        $bersih = preg_replace('/[\\\\\/:*?"<>|]+/', '-', $nama) ?? $nama;

        return trim(preg_replace('/\s+/', ' ', $bersih) ?? $bersih);
    }

    /**
     * @param  array<int, array{barang: string, spesifikasi: string, volume: int|string, satuan: string, keterangan: string}>  $items
     * @param  array<string, array{nama: string|null, nip: string|null, jabatan: string|null, alamat: string|null}>  $penandatangan
     */
    private function render(Carbon $tanggal, string $periode, array $items, array $penandatangan): PDF
    {
        return DomPdfFacade::loadView('pdf.bast-pengadaan', [
            'items' => $items,
            'periode' => $periode,
            'hari' => $tanggal->translatedFormat('l'),
            'tanggal_angka' => $tanggal->translatedFormat('j'),
            'bulan' => $tanggal->translatedFormat('F'),
            'tahun' => $tanggal->year,
            'tahun_huruf' => $this->terbilangTahun($tanggal->year),
            'pihakPertama' => $penandatangan[Penandatangan::PIHAK_PERTAMA] ?? $this->kosong(),
            'pihakKedua' => $penandatangan[Penandatangan::PIHAK_KEDUA] ?? $this->kosong(),
            'mengetahui' => $penandatangan[Penandatangan::MENGETAHUI] ?? $this->kosong(),
        ]);
    }

    /**
     * Snapshot dipakai bila pengadaan sudah difinalkan; selain itu ambil data
     * penandatangan terbaru dari model (fallback config ada di satu tempat).
     *
     * @return array<string, array{nama: string|null, nip: string|null, jabatan: string|null, alamat: string|null}>
     */
    private function penandatanganBast(Pengadaan $pengadaan): array
    {
        $snapshot = $pengadaan->penandatangan_bast;

        if (is_array($snapshot) && $snapshot !== []) {
            return $this->lengkapiSlot($snapshot);
        }

        return Penandatangan::snapshotBast();
    }

    /**
     * @param  array<string, array<string, mixed>>  $penandatangan
     * @return array<string, array{nama: string|null, nip: string|null, jabatan: string|null, alamat: string|null}>
     */
    private function lengkapiSlot(array $penandatangan): array
    {
        $slot = config('penandatangan.jenis_surat.'.Penandatangan::JENIS_BAST_PENGADAAN.'.slots', []);
        $hasil = [];

        foreach ($slot as $tipe => $definisi) {
            $data = $penandatangan[$tipe] ?? [];
            $default = $definisi['default'] ?? [];

            $hasil[$tipe] = [
                'nama' => $data['nama'] ?? ($default['nama'] ?? null),
                'nip' => $data['nip'] ?? ($default['nip'] ?? null),
                'jabatan' => $data['jabatan'] ?? ($default['jabatan'] ?? null),
                'alamat' => $data['alamat'] ?? ($default['alamat'] ?? null),
            ];
        }

        return $hasil;
    }

    /**
     * @return array{nama: null, nip: null, jabatan: null, alamat: null}
     */
    private function kosong(): array
    {
        return ['nama' => null, 'nip' => null, 'jabatan' => null, 'alamat' => null];
    }

    /** Tahun dalam huruf, misalnya 2026 menjadi "Dua Ribu Dua Puluh Enam". */
    private function terbilangTahun(int $tahun): string
    {
        return trim($this->terbilang($tahun));
    }

    private function terbilang(int $angka): string
    {
        $angka = abs($angka);
        $huruf = [
            '', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan',
            'Sepuluh', 'Sebelas',
        ];

        if ($angka < 12) {
            return $huruf[$angka];
        }

        if ($angka < 20) {
            return $this->terbilang($angka - 10).' Belas';
        }

        if ($angka < 100) {
            $sisa = $angka % 10;

            return $this->terbilang(intdiv($angka, 10)).' Puluh'.($sisa > 0 ? ' '.$this->terbilang($sisa) : '');
        }

        if ($angka < 200) {
            $sisa = $angka % 100;

            return 'Seratus'.($sisa > 0 ? ' '.$this->terbilang($sisa) : '');
        }

        if ($angka < 1000) {
            $sisa = $angka % 100;

            return $this->terbilang(intdiv($angka, 100)).' Ratus'.($sisa > 0 ? ' '.$this->terbilang($sisa) : '');
        }

        if ($angka < 2000) {
            $sisa = $angka % 1000;

            return 'Seribu'.($sisa > 0 ? ' '.$this->terbilang($sisa) : '');
        }

        if ($angka < 1000000) {
            $sisa = $angka % 1000;

            return $this->terbilang(intdiv($angka, 1000)).' Ribu'.($sisa > 0 ? ' '.$this->terbilang($sisa) : '');
        }

        return (string) $angka;
    }
}
