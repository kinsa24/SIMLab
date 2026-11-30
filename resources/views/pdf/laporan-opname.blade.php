<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Stock Opname Laboratorium TIK</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 4.7cm 2cm 2cm;
        }
        body {
            color: #000;
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
            line-height: 1.3;
            margin: 0;
        }
        .page-header {
            left: 0;
            position: fixed;
            right: 0;
            top: -4.35cm;
        }
        .judul {
            text-align: center;
            font-weight: bold;
            font-size: 12pt;
            line-height: 1.25;
            margin: 6pt 0 0;
        }
        .sumber {
            margin: 0;
            text-align: right;
            font-weight: bold;
            font-size: 11pt;
        }
        .meta {
            margin: 2pt 0 10pt;
            text-align: right;
        }
        .status {
            margin: 1pt 0 0;
            font-size: 9pt;
        }
        table.items {
            border-collapse: collapse;
            width: 100%;
        }
        .items thead {
            display: table-header-group;
        }
        .items tr {
            page-break-inside: avoid;
        }
        .items th,
        .items td {
            border: 1px solid #000;
            padding: 4pt 5pt;
            vertical-align: top;
        }
        .items th {
            font-weight: bold;
            text-align: center;
        }
        .center {
            text-align: center;
        }
        .catatan {
            margin: 6pt 0 0;
            font-size: 9pt;
            line-height: 1.3;
        }
    </style>
</head>
<body>
    <div class="page-header">
        @include('pdf.partials.kop-surat')
    </div>

    <p class="judul">
        STOCK OPNAME LABORATORIUM TIK<br>
        FAKULTAS TEKNIK UNM
    </p>

    <div class="meta">
        <p class="sumber">{{ $sumberLabel }}</p>
        @if (!empty($statusLocked))
            <p class="status">{{ $statusLabel }}</p>
        @endif
    </div>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 16%;">Nama Bahan</th>
                <th style="width: 38%;">Spesifikasi</th>
                <th style="width: 7%;">Volume</th>
                <th style="width: 8%;">Satuan</th>
                <th style="width: 6%;">Sisa</th>
                <th style="width: 20%;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $row)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $row['nama_barang'] }}</td>
                    <td>{!! nl2br(e($row['spesifikasi'] ?: '-')) !!}</td>
                    <td class="center">{{ $row['volume'] }}</td>
                    <td class="center">{{ $row['satuan'] }}</td>
                    <td class="center">{{ $row['sisa'] }}</td>
                    <td>{!! nl2br(e($row['keterangan'])) !!}</td>
                </tr>
            @empty
                <tr>
                    <td class="center" colspan="7">Tidak ada barang pada sumber dan periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
