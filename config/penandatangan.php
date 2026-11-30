<?php

$surat = require __DIR__.'/surat.php';
$kepalaLab = $surat['kepala_lab'] ?? [];

return [

    /*
    |--------------------------------------------------------------------------
    | Jenis Surat dan Slot Penandatangan
    |--------------------------------------------------------------------------
    |
    | Setiap jenis surat punya daftar slot (peran) yang tampil sebagai kartu
    | di menu Master Data > Penandatangan Surat. Tambahkan jenis surat baru
    | di sini; tidak perlu mengubah controller atau halaman Vue.
    |
    | - label          : nama jenis surat pada dropdown.
    | - catatan        : teks tambahan di bawah kartu (opsional).
    | - slots.{tipe}   : label kartu, pemakaian alamat, dan data bawaan yang
    |                    dipakai bila baris database belum diisi.
    |
    */

    'jenis_surat' => [

        'bast_pengadaan' => [
            'label' => 'BAST Pengadaan',
            'catatan' => null,
            'slots' => [
                'pihak_pertama' => [
                    'label' => 'Pihak Pertama',
                    'memakai_alamat' => true,
                    'default' => [],
                ],
                'pihak_kedua' => [
                    'label' => 'Pihak Kedua / Kepala Lab',
                    'memakai_alamat' => true,
                    'default' => [
                        'nama' => $kepalaLab['nama'] ?? null,
                        'nip' => $kepalaLab['nip'] ?? null,
                        'jabatan' => $kepalaLab['jabatan'] ?? null,
                    ],
                ],
                'mengetahui' => [
                    'label' => 'Mengetahui',
                    'memakai_alamat' => false,
                    'default' => [],
                ],
            ],
        ],

        'surat_bebas_laboratorium' => [
            'label' => 'Surat Bebas Lab',
            'catatan' => null,
            'slots' => [
                'kepala_laboratorium' => [
                    'label' => 'Kepala Laboratorium',
                    'memakai_alamat' => false,
                    'default' => [
                        'nama' => $kepalaLab['nama'] ?? null,
                        'nip' => $kepalaLab['nip'] ?? null,
                        'jabatan' => $kepalaLab['jabatan'] ?? null,
                    ],
                ],
            ],
        ],

        'formulir_peminjaman' => [
            'label' => 'Formulir Peminjaman',
            'catatan' => '*Bagian Peminjam otomatis dari data user, tidak diatur di sini.',
            'slots' => [
                'admin_laboratorium' => [
                    'label' => 'Admin Laboratorium',
                    'memakai_alamat' => false,
                    'default' => [
                        'nama' => 'M. Sukron Kurniawan S.Pd.',
                        'nip' => null,
                        'jabatan' => 'Admin Laboratorium',
                    ],
                ],
            ],
        ],

    ],

];
