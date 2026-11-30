<?php

namespace App\Services;

use App\Models\Admin\Barang;
use Barryvdh\DomPDF\Facade\Pdf as DomPdfFacade;
use Barryvdh\DomPDF\PDF;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * Label fisik barang: kertas 60 × 35 mm berisi QR token, dengan nama barang
 * lengkap (tanpa dipotong) dalam teks kecil di bawahnya.
 *
 * Ukuran mengikuti stiker label yang umum dipakai (60 × 35 mm). QR berisi
 * token saja; halaman tujuan scan belum ditentukan.
 */
class LabelBarangPdf
{
    /** 1 mm = 2.8346 pt. */
    private const LEBAR_PT = 170.08;

    private const TINGGI_PT = 99.21;

    public function stream(Barang $barang)
    {
        return $this->make($barang)->stream($this->filename($barang));
    }

    public function make(Barang $barang): PDF
    {
        $qrSvg = QrCode::format('svg')
            ->size(160)
            ->margin(0)
            ->generate($barang->token);

        return DomPdfFacade::loadView('pdf.label-barang', [
            'nama' => $barang->nama_barang,
            'kode' => $barang->kode_barang,
            'qr' => 'data:image/svg+xml;base64,'.base64_encode($qrSvg),
        ])
            ->setPaper([0, 0, self::LEBAR_PT, self::TINGGI_PT], 'portrait');
    }

    public function filename(Barang $barang): string
    {
        return 'label-'.$barang->kode_barang.'.pdf';
    }
}
