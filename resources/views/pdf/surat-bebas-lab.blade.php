<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page {
            margin-top: 0.8cm;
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
        .justify { text-align: justify; }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .underline { text-decoration: underline; }
        .signature-block { margin-top: 30px; }
        .signature-block table { border: none; }
        .signature-block td { border: none; vertical-align: top; padding: 0; }
    </style>
</head>
<body>

    @include('pdf.partials.kop-surat')

<p class="center bold underline" style="font-size: 12pt; line-height: 1.2; margin-top: 10px; margin-bottom: 12pt;">
    SURAT KETERANGAN<br>
    BEBAS LABORATORIUM
</p>

    <p class="justify" style="margin-top: 25px;">
        Yang bertanda tangan dibawah ini menerangkan dengan sesungguhnya bahwa mahasiswa
    </p>

    {{-- <table style="width: 100%; border: none; margin-top: 5px;">
        <tr>
            <td style="width: 170px; border: none; vertical-align: top;">Nama</td>
            <td style="border: none; vertical-align: top;">: {{ $penandatangan_nama }}</td>
        </tr>
        <tr>
            <td style="border: none; vertical-align: top;">NIP</td>
            <td style="border: none; vertical-align: top;">: {{ $penandatangan_nip ?? '-' }}</td>
        </tr>
        <tr>
            <td style="border: none; vertical-align: top;">Jabatan</td>
            <td style="border: none; vertical-align: top;">: {{ $penandatangan_jabatan }}</td>
        </tr>
    </table>

    <p class="justify" style="margin-top: 15px;">
        Dengan ini menerangkan bahwa:
    </p> --}}

    <table style="width: 100%; border: none; margin-top: 5px;">
        <tr>
            <td class="bold" style="width: 170px; border: none; vertical-align: top; padding-bottom: 10px;">Nama</td>
            <td class="bold" style="border: none; vertical-align: top; padding-bottom: 10px;">: {{ $detail['nama_lengkap'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="bold" style="border: none; vertical-align: top; padding-bottom: 10px;">NIM</td>
            <td class="bold" style="border: none; vertical-align: top; padding-bottom: 10px;">: {{ $detail['identifier'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="bold" style="border: none; vertical-align: top; padding-bottom: 10px;">Alamat</td>
            <td class="bold" style="border: none; vertical-align: top; padding-bottom: 10px;">: {{ $detail['alamat'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="bold" style="border: none; vertical-align: top;">Kontak</td>
            <td class="bold" style="border: none; vertical-align: top;">: {{ $detail['no_hp'] ?? '-' }}</td>
        </tr>
    </table>

    <p class="justify" style="margin-top: 15px;">
        Benar tidak mempunyai pinjaman alat/bahan di Laboratorium Jurusan Teknik Informatika dan Komputer, Fakultas Teknik, Universitas Negeri Makassar.
    </p>

    <p class="justify" style="margin-top: 15px;">
        Demikian surat keterangan ini kami berikan untuk dipergunakan seperlunya.
    </p>

<div style="width: 205pt; margin-left: auto; margin-top: 40px; text-align: left; line-height: 1.2;">
<p style="margin: 0;">
    Makassar, {{ $tanggal_terbit }}
</p>
<p style="margin: 15px 0 0 0;">
    {{ $penandatangan_jabatan }}
</p>
    <p style="margin: 0; white-space: nowrap;">
        Jurusan Teknik Informatika dan Komputer
    </p>
    <p style="margin: 0;">
        Universitas Negeri Makassar
    </p>
    <div style="margin-top: 5px;">
        <img src="{{ $qr_code }}" style="width: 52.5pt; height: 52.5pt;" />
    </div>
<p class="bold" style="margin-top: 5px; margin-bottom: 0;">
    {{ $penandatangan_nama }}
</p>
@if($penandatangan_nip)
<p class="bold" style="font-size: 12pt; margin-top: 0; margin-bottom: 0;">
    NIP. {{ $penandatangan_nip }}
</p>
@endif
</div>

</body>
</html>
