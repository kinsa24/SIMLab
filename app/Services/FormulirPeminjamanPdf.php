<?php

namespace App\Services;

use App\Models\Admin\Peminjaman;
use App\Models\Admin\PeminjamanDetail;
use App\Models\Admin\Penandatangan;
use App\Models\Dosen;
use Barryvdh\DomPDF\Facade\Pdf as DomPdfFacade;
use Barryvdh\DomPDF\PDF;

class FormulirPeminjamanPdf
{
    public function download(Peminjaman $peminjaman)
    {
        return $this->make($peminjaman)->download($this->filename($peminjaman));
    }

    public function stream(Peminjaman $peminjaman)
    {
        return $this->make($peminjaman)->stream($this->filename($peminjaman));
    }

    /**
     * Preview formulir dengan data contoh dan penandatangan dari form,
     * tanpa membaca peminjaman tertentu.
     *
     * @param  array{nama?: string|null, nip?: string|null, jabatan?: string|null}  $penandatangan
     */
    public function makePreview(array $penandatangan): PDF
    {
        return $this->render(
            [
                'nama_lengkap' => 'Nama Peminjam',
                'label_identitas' => 'NIM',
                'identifier' => '00000000',
                'prodi' => 'Program Studi',
            ],
            'Penelitian',
            now()->locale('id')->translatedFormat('j M Y'),
            now()->locale('id')->addDay()->translatedFormat('j M Y'),
            [[
                'barang' => 'Contoh Barang',
                'jenis' => 'Alat',
                'satuan' => 'Unit',
                'jumlah' => 1,
            ]],
            $this->lengkapiPenandatangan($penandatangan),
        );
    }

    public function make(Peminjaman $peminjaman): PDF
    {
        // Formulir tersedia untuk semua tujuan (praktikum, penelitian, workshop)
        // serta semua status; akses tetap dibatasi ke admin di level route.
        $peminjaman->loadMissing(['user', 'details.barang.jenis', 'details.barang.satuan']);
        $user = $peminjaman->user;

        return $this->render(
            [
                'nama_lengkap' => $user->nama_lengkap,
                'label_identitas' => $user->role === Dosen::ROLE ? 'NIP' : 'NIM',
                'identifier' => $user->identifier,
                'prodi' => $user->prodi ?: '-',
            ],
            match ($peminjaman->tujuan) {
                'praktikum' => 'Praktikum',
                'workshop' => 'Workshop',
                default => 'Penelitian',
            },
            $peminjaman->tanggal_pinjam
                ?->locale('id')
                ->translatedFormat('j M Y') ?? '-',
            $peminjaman->tanggal_rencana_kembali
                ?->locale('id')
                ->translatedFormat('j M Y') ?? '-',
            $peminjaman->details->map(fn (PeminjamanDetail $item) => [
                'barang' => $item->barang?->nama_barang ?? '-',
                'jenis' => $item->barang?->jenis?->nama_jenis ?? '-',
                'satuan' => $item->barang?->satuan?->nama_satuan ?? '-',
                'jumlah' => $item->jumlah,
            ])->all(),
            $this->penandatangan(),
        );
    }

    /**
     * @param  array{nama_lengkap: string, label_identitas: string, identifier: string, prodi: string}  $detail
     * @param  array<int, array{barang: string, jenis: string, satuan: string, jumlah: int|string}>  $items
     * @param  array{nama: string|null, nip: string|null, jabatan: string|null}  $penandatangan
     */
    private function render(array $detail, string $tujuan, string $tanggalPinjam, string $tanggalKembali, array $items, array $penandatangan): PDF
    {
        return DomPdfFacade::loadView('pdf.formulir-peminjaman', [
            'detail' => $detail,
            'tujuan' => $tujuan,
            'tanggal_pinjam' => $tanggalPinjam,
            'tanggal_kembali' => $tanggalKembali,
            'kota' => 'Makassar',
            'tanggal_cetak' => now()->locale('id')->translatedFormat('j M Y'),
            'items' => $items,
            'penandatangan' => $penandatangan,
        ]);
    }

    /**
     * Formulir Peminjaman selalu memakai data penandatangan terbaru
     * (tanpa snapshot).
     *
     * @return array{nama: string|null, nip: string|null, jabatan: string|null}
     */
    private function penandatangan(): array
    {
        $data = Penandatangan::resolve(
            Penandatangan::JENIS_FORMULIR_PEMINJAMAN,
            Penandatangan::ADMIN_LABORATORIUM,
        );

        return [
            'nama' => $data['nama'],
            'nip' => $data['nip'],
            'jabatan' => $data['jabatan'],
        ];
    }

    /**
     * @param  array<string, mixed>  $penandatangan
     * @return array{nama: string|null, nip: string|null, jabatan: string|null}
     */
    private function lengkapiPenandatangan(array $penandatangan): array
    {
        $default = config(
            'penandatangan.jenis_surat.'
            .Penandatangan::JENIS_FORMULIR_PEMINJAMAN
            .'.slots.'.Penandatangan::ADMIN_LABORATORIUM.'.default',
            [],
        );

        return [
            'nama' => $penandatangan['nama'] ?? ($default['nama'] ?? null),
            'nip' => $penandatangan['nip'] ?? ($default['nip'] ?? null),
            'jabatan' => $penandatangan['jabatan'] ?? ($default['jabatan'] ?? null),
        ];
    }

    private function filename(Peminjaman $peminjaman): string
    {
        $peminjaman->loadMissing('user');
        $user = $peminjaman->user;
        $namaFile = trim(preg_replace('/[^A-Za-z0-9]+/', '-', $user->nama_lengkap) ?? '', '-');

        return 'Formulir-Peminjaman-'.($namaFile ?: 'Peminjam').'-'.$user->identifier.'.pdf';
    }
}
