<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Label {{ $kode }}</title>
    <style>
        @page {
            margin: 0;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            color: #1f2937;
        }

        .label {
            width: 170.08pt;
            padding: 5pt 6pt;
            text-align: center;
        }

        .qr {
            display: block;
            width: 42pt;
            height: 42pt;
            margin: 0 auto;
        }

        /* Nama barang lengkap, tanpa dipotong. Ukuran & ketebalan sama
           seperti teks kecil lain di label (bukan bold). */
        .nama {
            margin-top: 4pt;
            font-size: 5.2pt;
            font-weight: normal;
            line-height: 1.25;
            color: #1f2937;
        }
    </style>
</head>
<body>
    <div class="label">
        <img class="qr" src="{{ $qr }}" alt="QR {{ $kode }}">

        <div class="nama">{{ $nama }}</div>
    </div>
</body>
</html>
