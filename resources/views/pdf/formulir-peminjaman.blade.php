<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page {
            margin-top: 4.7cm;
            margin-left: 2.3cm;
            margin-right: 2.3cm;
            margin-bottom: 2cm;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 12pt;
            line-height: 1.5;
            margin: 0;
        }
        .page-header {
            position: fixed;
            top: -4.35cm;
            left: 0;
            right: 0;
        }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .underline { text-decoration: underline; }
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        table.data thead {
            display: table-header-group;
        }
        table.data tr {
            page-break-inside: avoid;
        }
        table.data th,
        table.data td {
            border: 1px solid #000000;
            padding: 6px 8px;
            vertical-align: top;
        }
        table.data th {
            text-align: center;
            font-weight: bold;
        }
        table.signature {
            width: 100%;
            border: none;
            border-collapse: collapse;
            margin-top: 28px;
            page-break-inside: avoid;
        }
        table.signature td {
            border: none;
            vertical-align: top;
            text-align: center;
        }
        table.signature td.signature-left {
            text-align: left;
        }
        table.signature td.signature-right {
            text-align: right;
            padding-right: 12px;
        }
        .ttd-ruang { height: 70px; }
    </style>
</head>
<body>

    <div class="page-header">
        @include('pdf.partials.kop-surat')
    </div>

    <p class="center bold underline" style="font-size: 12pt; line-height: 1.2; margin-top: 10px; margin-bottom: 20px;">
        FORMULIR PEMINJAMAN BARANG LABORATORIUM
    </p>

    <p style="margin: 0 0 6px;">Yang bertanda tangan di bawah ini:</p>

    <table style="width: 100%; border: none; border-collapse: collapse;">
        <tr>
            <td style="width: 150px; border: none; vertical-align: top; padding: 2px 0;">Nama</td>
            <td style="border: none; vertical-align: top; padding: 2px 0;">: {{ $detail['nama_lengkap'] }}</td>
        </tr>
        <tr>
            <td style="border: none; vertical-align: top; padding: 2px 0;">{{ $detail['label_identitas'] }}</td>
            <td style="border: none; vertical-align: top; padding: 2px 0;">: {{ $detail['identifier'] }}</td>
        </tr>
        <tr>
            <td style="border: none; vertical-align: top; padding: 2px 0;">Tujuan</td>
            <td style="border: none; vertical-align: top; padding: 2px 0;">: {{ $tujuan }}</td>
        </tr>
        <tr>
            <td style="border: none; vertical-align: top; padding: 2px 0;">Tanggal Pinjam</td>
            <td style="border: none; vertical-align: top; padding: 2px 0;">: {{ $tanggal_pinjam }}</td>
        </tr>
        <tr>
            <td style="border: none; vertical-align: top; padding: 2px 0;">Tanggal Kembali</td>
            <td style="border: none; vertical-align: top; padding: 2px 0;">: {{ $tanggal_kembali }}</td>
        </tr>
    </table>

    <p style="margin: 18px 0 8px;">Dengan ini meminjam barang laboratorium dengan rincian sebagai berikut:</p>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 30px;">No</th>
                <th>Nama Barang</th>
                <th style="width: 70px;">Jenis</th>
                <th style="width: 70px;">Satuan</th>
                <th style="width: 70px;">Volume</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $index => $item)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $item['barang'] }}</td>
                    <td class="center">{{ $item['jenis'] }}</td>
                    <td class="center">{{ $item['satuan'] }}</td>
                    <td class="center">{{ $item['jumlah'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="center">-</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="signature">
        <tr>
            <td class="signature-left" style="width: 50%; vertical-align: top;">
                <div style="display: inline-block; vertical-align: top; text-align: left;">
                    <div>&nbsp;</div>
                    <div>{{ $penandatangan['jabatan'] }}</div>
                    <div class="ttd-ruang"></div>
                    <div style="font-size: 12pt; line-height: 1.2;">{{ $penandatangan['nama'] }}</div>
                    @if($penandatangan['nip'])
                        <div style="font-size: 12pt; line-height: 1.2;">NIP. {{ $penandatangan['nip'] }}</div>
                    @endif
                </div>
            </td>

            {{-- Kanan: Peminjam. Tanggal ada di dalam blok ini, tepat di atas label
                 "Peminjam", dan semua baris rata kiri (tepi kiri yang sama). --}}
            <td class="signature-right" style="width: 50%; vertical-align: top;">
                <div style="display: inline-block; vertical-align: top; text-align: left;">
                    <div>{{ $kota }}, {{ $tanggal_cetak }}</div>
                    <div>Peminjam</div>
                    <div class="ttd-ruang"></div>
                    <div style="font-size: 12pt; line-height: 1.2;">{{ $detail['nama_lengkap'] }}</div>
                    <div style="font-size: 12pt; line-height: 1.2;">{{ $detail['identifier'] }}</div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
