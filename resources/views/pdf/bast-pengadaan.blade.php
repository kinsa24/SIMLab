<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page {
            margin-top: 155pt;
            margin-left: 2.3cm;
            margin-right: 2cm;
            margin-bottom: 2cm;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 12pt;
            line-height: 1.2;
            margin: 0;
        }
        /* Kop surat diulang dompdf di setiap halaman (position: fixed di-copy tiap page).
           top negatif = tinggi margin atas, sehingga kop berada di area margin,
           di atas blok konten yang mengalir (judul, info, tabel, TTD). */
        .kop-fixed {
            position: fixed;
            top: -132pt;
            left: 0;
            right: 0;
            width: 100%;
        }
        .bold { font-weight: bold; }
        .judul {
            text-align: center;
            font-weight: bold;
            font-size: 12pt;
            line-height: 1.2;
            margin: 0 0 10pt 0;
            text-decoration: underline;
        }
        /* Jarak antara kalimat pembuka ("Pada hari ini ...") dan blok I. */
        .pembuka {
            margin: 0 0 12pt 0;
            text-align: justify;
        }
        .pihak {
            width: 100%;
            border-collapse: collapse;
            margin: 0 0 4pt 0;
        }
        /* Jarak antara blok I (Pihak Pertama) dan blok II (Pihak Kedua). */
        .pihak.pihak-pertama {
            margin-bottom: 14pt;
        }
        .pihak > tbody > tr > td {
            border: none;
            padding: 0;
            vertical-align: top;
        }
        .pihak .romawi {
            width: 22pt;
        }
        table.info {
            border-collapse: collapse;
            width: 100%;
        }
        table.info td {
            border: none;
            padding: 0;
            vertical-align: top;
            line-height: 1.15;
        }
        /* Lebar kolom label dilebarkan agar "Selanjutnya Disebut" muat satu baris
           dan titik dua semua baris sejajar. */
        table.info td.lbl {
            width: 108pt;
            white-space: nowrap;
        }
        table.info td.titik { width: 9pt; }
        table.info tr.sebutan td { padding-top: 1pt; }
        .sebutan-nama {
            font-weight: bold;
            text-decoration: underline;
        }
        .pernyataan {
            margin: 0 0 6pt 0;
            text-align: justify;
        }
        /* Jarak antara "Selanjutnya Disebut : PIHAK KEDUA" dan "Dengan ini menyatakan bahwa" */
        .pernyataan-intro {
            margin: 14pt 0 0 0;
            text-align: justify;
        }
        table.pernyataan-list {
            width: 100%;
            border-collapse: collapse;
            margin: 0 0 6pt 0;
        }
        table.pernyataan-list td {
            border: none;
            padding: 0;
            vertical-align: top;
            text-align: justify;
            line-height: 1.2;
        }
        table.pernyataan-list td.num { width: 18pt; }

        /* ===== Blok tanda tangan (mengikuti BAST asli) =====
           Label pihak dan jabatan tidak bold, nama dan NIP bold.
           Satu tabel dengan baris yang sejajar kiri-kanan, jadi kalau nama kiri
           turun dua baris, NIP kiri dan kanan tetap sejajar.
           Blok yang sama dipakai dua kali: di akhir halaman 1 dan di akhir lampiran. */
        table.ttd {
            width: 100%;
            border-collapse: collapse;
            margin-top: 30pt; /* jarak dari "untuk dipergunakan sebagaimana mestinya." ke "PIHAK KEDUA" */
            page-break-inside: avoid;
        }
        /* Jarak antara tabel barang dan blok TTD di akhir lampiran. */
        table.ttd.ttd-lampiran {
            margin-top: 24pt;
        }
        table.ttd td {
            border: none;
            padding: 0;
            vertical-align: top;
            line-height: 1.2;
            text-align: left;
        }
        table.ttd td.kiri  { width: 62%; padding-right: 10pt; }
        table.ttd td.kanan { width: 38%; }
        table.ttd td.ttd-ruang { height: 46pt; }
        table.ttd td.ttd-nama,
        table.ttd td.ttd-nip {
            font-weight: bold;
        }
        table.ttd td.mengetahui-awal {
            padding-top: 12pt;
            text-align: center;
        }
        table.ttd td.mengetahui {
            text-align: center;
        }
        table.ttd td.mengetahui-nama,
        table.ttd td.mengetahui-nip {
            text-align: center;
            font-weight: bold;
        }

        /* ===== Header halaman lampiran =====
           Label miring di kiri atas ("Lampiran Bahan Praktikum Periode ..."),
           lalu judul dua baris di tengah (bold). */
        .label-lampiran {
            text-align: left;
            font-style: italic;
            margin: 0 0 14pt 0;
        }
        .judul-lampiran {
            text-align: center;
            font-weight: bold;
            font-size: 12pt;
            line-height: 1.2;
            margin: 0 0 14pt 0;
        }
        .page-break { page-break-before: always; margin: 0; }

        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12pt;
            font-size: 10.5pt;
            table-layout: fixed;
        }
        table.data thead { display: table-header-group; }
        table.data tr { page-break-inside: avoid; }
        table.data th, table.data td {
            border: 1px solid #000;
            padding: 4pt 5pt;
            vertical-align: top;
            word-wrap: break-word;
        }
        table.data thead th {
            font-weight: bold;
            text-align: center;
        }
        /* Header No dan Volume tidak boleh pecah ke baris baru. */
        table.data th.no,
        table.data th.vol {
            white-space: nowrap;
        }
        /* Total lebar kolom = 100%.
           No dilebarkan (7%) agar nomor ratusan tidak turun baris,
           Volume dilebarkan (12%) agar header "Volume" muat satu baris. */
        table.data th.no, table.data td.no { width: 7%; text-align: center; }
        table.data th.nama, table.data td.nama { width: 19%; }
        table.data th.spesifikasi, table.data td.spesifikasi { width: 32%; }
        table.data th.vol, table.data td.vol { width: 12%; text-align: center; }
        table.data th.sat, table.data td.sat { width: 10%; text-align: center; }
        table.data th.ket, table.data td.ket { width: 20%; }
    </style>
</head>
<body>

<div class="kop-fixed">@include('pdf.partials.kop-surat')</div>

@php
    $tampil = fn ($value) => $value !== null && trim((string) $value) !== ''
        ? $value
        : '........................................';
@endphp

<p class="judul">BERITA ACARA SERAH TERIMA BARANG</p>

<p class="pembuka">
    Pada hari <span class="bold">{{ $hari }}</span>, tanggal <span class="bold">{{ $tanggal_angka }}</span>, bulan <span class="bold">{{ $bulan }}</span>, tahun <span class="bold">{{ $tahun_huruf }}</span>,
    kami yang bertanda tangan di bawah ini masing-masing:
</p>

<table class="pihak pihak-pertama">
    <tr>
        <td class="romawi">I.</td>
        <td>
            <table class="info">
                <tr>
                    <td class="lbl">Nama</td>
                    <td class="titik">:</td>
                    <td>{{ $tampil($pihakPertama['nama']) }}</td>
                </tr>
                <tr>
                    <td class="lbl">NIP</td>
                    <td class="titik">:</td>
                    <td>{{ $tampil($pihakPertama['nip']) }}</td>
                </tr>
                <tr>
                    <td class="lbl">Jabatan</td>
                    <td class="titik">:</td>
                    <td>{{ $tampil($pihakPertama['jabatan']) }}</td>
                </tr>
                <tr>
                    <td class="lbl">Alamat</td>
                    <td class="titik">:</td>
                    <td>{{ $tampil($pihakPertama['alamat']) }}</td>
                </tr>
                <tr class="sebutan">
                    <td class="lbl">Selanjutnya Disebut</td>
                    <td class="titik">:</td>
                    <td><span class="sebutan-nama">PIHAK PERTAMA</span></td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<table class="pihak">
    <tr>
        <td class="romawi">II.</td>
        <td>
            <table class="info">
                <tr>
                    <td class="lbl">Nama</td>
                    <td class="titik">:</td>
                    <td>{{ $tampil($pihakKedua['nama']) }}</td>
                </tr>
                <tr>
                    <td class="lbl">NIP</td>
                    <td class="titik">:</td>
                    <td>{{ $tampil($pihakKedua['nip']) }}</td>
                </tr>
                <tr>
                    <td class="lbl">Jabatan</td>
                    <td class="titik">:</td>
                    <td>{{ $tampil($pihakKedua['jabatan']) }}</td>
                </tr>
                <tr>
                    <td class="lbl">Alamat</td>
                    <td class="titik">:</td>
                    <td>{{ $tampil($pihakKedua['alamat']) }}</td>
                </tr>
                <tr class="sebutan">
                    <td class="lbl">Selanjutnya Disebut</td>
                    <td class="titik">:</td>
                    <td><span class="sebutan-nama">PIHAK KEDUA</span></td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<p class="pernyataan-intro">Dengan ini menyatakan bahwa</p>

<table class="pernyataan-list">
    <tr>
        <td class="num">1.</td>
        <td>PIHAK PERTAMA menyerahkan Bahan Praktikum sesuai lampiran</td>
    </tr>
    <tr>
        <td class="num">2.</td>
        <td>PIHAK KEDUA telah menerima Bahan Praktikum dari PIHAK PERTAMA.</td>
    </tr>
</table>

<p class="pernyataan">
    Demikian Berita Acara ini ditandatangani oleh kedua belah pihak pada hari dan tanggal tersebut di atas,
    untuk dipergunakan sebagaimana mestinya.
</p>

{{-- Blok TTD halaman 1 --}}
<table class="ttd">
    <tr>
        <td class="kiri">PIHAK KEDUA</td>
        <td class="kanan">PIHAK PERTAMA</td>
    </tr>
    <tr>
        <td class="kiri">{{ $tampil($pihakKedua['jabatan']) }}</td>
        <td class="kanan">{{ $tampil($pihakPertama['jabatan']) }}</td>
    </tr>
    <tr>
        <td class="kiri ttd-ruang"></td>
        <td class="kanan ttd-ruang"></td>
    </tr>
    <tr>
        <td class="kiri ttd-nama">{{ $tampil($pihakKedua['nama']) }}</td>
        <td class="kanan ttd-nama">{{ $tampil($pihakPertama['nama']) }}</td>
    </tr>
    <tr>
        <td class="kiri ttd-nip">NIP. {{ $tampil($pihakKedua['nip']) }}</td>
        <td class="kanan ttd-nip">NIP. {{ $tampil($pihakPertama['nip']) }}</td>
    </tr>

    <tr>
        <td colspan="2" class="mengetahui-awal">Mengetahui,</td>
    </tr>
    <tr>
        <td colspan="2" class="mengetahui">{{ $tampil($mengetahui['jabatan']) }}</td>
    </tr>
    <tr>
        <td colspan="2" class="ttd-ruang"></td>
    </tr>
    <tr>
        <td colspan="2" class="mengetahui-nama">{{ $tampil($mengetahui['nama']) }}</td>
    </tr>
    <tr>
        <td colspan="2" class="mengetahui-nip">NIP. {{ $tampil($mengetahui['nip']) }}</td>
    </tr>
</table>

<p class="page-break"></p>

<p class="label-lampiran">Lampiran Bahan Praktikum Periode <span>{{ $periode }}</span></p>

<p class="judul-lampiran">
    LABORATORIUM TIK<br>
    FAKULTAS TEKNIK UNM
</p>

<table class="data">
    <thead>
        <tr>
            <th class="no">No</th>
            <th class="nama">Nama Barang</th>
            <th class="spesifikasi">Spesifikasi</th>
            <th class="vol">Volume</th>
            <th class="sat">Satuan</th>
            <th class="ket">Keterangan</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($items as $i => $item)
        <tr>
            <td class="no">{{ $i + 1 }}</td>
            <td class="nama">{{ $item['barang'] }}</td>
            <td class="spesifikasi">{{ $item['spesifikasi'] !== '' ? $item['spesifikasi'] : '-' }}</td>
            <td class="vol">{{ $item['volume'] }}</td>
            <td class="sat">{{ $item['satuan'] }}</td>
            <td class="ket">{{ $item['keterangan'] }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

{{-- Blok TTD akhir lampiran (sama dengan halaman 1, seperti BAST asli) --}}
<table class="ttd ttd-lampiran">
    <tr>
        <td class="kiri">PIHAK KEDUA</td>
        <td class="kanan">PIHAK PERTAMA</td>
    </tr>
    <tr>
        <td class="kiri">{{ $tampil($pihakKedua['jabatan']) }}</td>
        <td class="kanan">{{ $tampil($pihakPertama['jabatan']) }}</td>
    </tr>
    <tr>
        <td class="kiri ttd-ruang"></td>
        <td class="kanan ttd-ruang"></td>
    </tr>
    <tr>
        <td class="kiri ttd-nama">{{ $tampil($pihakKedua['nama']) }}</td>
        <td class="kanan ttd-nama">{{ $tampil($pihakPertama['nama']) }}</td>
    </tr>
    <tr>
        <td class="kiri ttd-nip">NIP. {{ $tampil($pihakKedua['nip']) }}</td>
        <td class="kanan ttd-nip">NIP. {{ $tampil($pihakPertama['nip']) }}</td>
    </tr>

    <tr>
        <td colspan="2" class="mengetahui-awal">Mengetahui,</td>
    </tr>
    <tr>
        <td colspan="2" class="mengetahui">{{ $tampil($mengetahui['jabatan']) }}</td>
    </tr>
    <tr>
        <td colspan="2" class="ttd-ruang"></td>
    </tr>
    <tr>
        <td colspan="2" class="mengetahui-nama">{{ $tampil($mengetahui['nama']) }}</td>
    </tr>
    <tr>
        <td colspan="2" class="mengetahui-nip">NIP. {{ $tampil($mengetahui['nip']) }}</td>
    </tr>
</table>

</body>
</html>
