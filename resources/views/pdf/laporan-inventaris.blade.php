<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Data Alat &amp; Bahan</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 6mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #111;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            line-height: 1.25;
        }

        .halaman {
            page-break-after: always;
        }

        .halaman.terakhir {
            page-break-after: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        th,
        td {
            border: 1px solid #555;
            padding: 3pt 4pt;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        th {
            background: #d9e8ea;
            font-weight: bold;
            text-align: center;
        }

        tbody td {
            height: 120pt;
        }

        td.center {
            text-align: center;
        }

        td.justify {
            text-align: justify;
        }

        td.foto {
            padding: 1.5pt;
            height: 123pt;
            text-align: center;
        }

        td.foto img {
            display: block;
            width: 100%;
            height: 123pt;
            margin: 0;
        }

        .cek {
            color: #1f9d55;
            font-weight: bold;
            font-size: 9pt;
        }

        .kosong {
            color: #9ca3af;
        }
    </style>
</head>
<body>
    @forelse (collect($rows)->chunk(4) as $chunk)
        <div class="halaman {{ $loop->last ? 'terakhir' : '' }}">
            <table>
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 3%;">No</th>
                        <th rowspan="2" style="width: 8%;">Kode Barang</th>
                        <th rowspan="2" style="width: 5%;">NUP</th>
                        <th rowspan="2" style="width: 15%;">Nama Barang</th>
                        <th rowspan="2" style="width: 8%;">Merk/Tipe</th>
                        <th rowspan="2" style="width: 7%;">Tahun Perolehan</th>
                        <th rowspan="2" style="width: 6%;">Jumlah (Unit)</th>
                        <th rowspan="2" style="width: 10%;">Lokasi</th>
                        <th colspan="3" style="width: 9%;">Kondisi</th>
                        <th rowspan="2" style="width: 22%;">Foto</th>
                        <th rowspan="2" style="width: 7%;">Ket</th>
                    </tr>
                    <tr>
                        <th style="width: 3%;">B</th>
                        <th style="width: 3%;">RR</th>
                        <th style="width: 3%;">RB</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($chunk as $index => $row)
                        <tr>
                            <td class="center">{{ $index + 1 }}</td>
                            <td>{{ $row['kode_barang'] ?? '' }}</td>
                            <td>{{ $row['nup'] ?? '' }}</td>
                            <td class="center">{{ $row['nama_barang'] }}</td>
                            <td class="center">{{ $row['merk_tipe'] ?? '' }}</td>
                            <td class="center">{{ $row['tahun_perolehan'] }}</td>
                            <td class="center">{{ $row['jumlah'] }}</td>
                            <td class="left">{{ $row['lokasi'] }}</td>
                            <td class="center">@if ($row['kondisi'] === 'B')<span class="cek">&#10003;</span>@endif</td>
                            <td class="center">@if ($row['kondisi'] === 'RR')<span class="cek">&#10003;</span>@endif</td>
                            <td class="center">@if ($row['kondisi'] === 'RB')<span class="cek">&#10003;</span>@endif</td>
                            <td class="foto">
                                @if ($row['foto_data'])
                                    <img src="{{ $row['foto_data'] }}" alt="">
                                @else
                                    <span class="kosong">-</span>
                                @endif
                            </td>
                            <td>{{ $row['keterangan'] ?: '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <table>
            <tbody>
                <tr>
                    <td class="center" colspan="13">
                        Tidak ada data alat &amp; bahan pada filter ini.
                    </td>
                </tr>
            </tbody>
        </table>
    @endforelse
</body>
</html>
