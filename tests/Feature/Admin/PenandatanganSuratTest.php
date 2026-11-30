<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Penandatangan;
use App\Models\SuratSignature;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PenandatanganSuratTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nip' => '90000051',
            'nama_lengkap' => 'Test Admin Penandatangan Surat',
            'email' => 'penandatangan-surat@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->actingAs($this->admin, 'admin');
    }

    public function test_index_menampilkan_semua_jenis_surat_dan_slot_penandatangan(): void
    {
        $this->get(route('penandatangan-surat.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/PenandatanganSurat/index')
                ->has('jenisSurat', 3)
                ->where('jenisSurat.0.value', Penandatangan::JENIS_BAST_PENGADAAN)
                ->where('jenisSurat.0.label', 'BAST Pengadaan')
                ->has('jenisSurat.0.slots', 3)
                ->where('jenisSurat.0.slots.0.tipe', Penandatangan::PIHAK_PERTAMA)
                ->where('jenisSurat.0.slots.0.memakai_alamat', true)
                ->where('jenisSurat.0.slots.1.tipe', Penandatangan::PIHAK_KEDUA)
                ->where('jenisSurat.0.slots.1.memakai_alamat', true)
                ->where('jenisSurat.0.slots.2.tipe', Penandatangan::MENGETAHUI)
                ->where('jenisSurat.0.slots.2.memakai_alamat', false)
                ->where('jenisSurat.1.value', Penandatangan::JENIS_SURAT_BEBAS_LAB)
                ->where('jenisSurat.1.label', 'Surat Bebas Lab')
                ->has('jenisSurat.1.slots', 1)
                ->where('jenisSurat.1.slots.0.tipe', Penandatangan::KEPALA_LABORATORIUM)
                ->where('jenisSurat.1.slots.0.label', 'Kepala Laboratorium')
                ->where('jenisSurat.1.slots.0.nama', config('surat.kepala_lab.nama'))
                ->where('jenisSurat.1.slots.0.nip', config('surat.kepala_lab.nip'))
                ->where('jenisSurat.1.slots.0.jabatan', config('surat.kepala_lab.jabatan'))
                ->where('jenisSurat.2.value', Penandatangan::JENIS_FORMULIR_PEMINJAMAN)
                ->where('jenisSurat.2.label', 'Formulir Peminjaman')
                ->where('jenisSurat.2.catatan', '*Bagian Peminjam otomatis dari data user, tidak diatur di sini.')
                ->has('jenisSurat.2.slots', 1)
                ->where('jenisSurat.2.slots.0.tipe', Penandatangan::ADMIN_LABORATORIUM)
                ->where('jenisSurat.2.slots.0.label', 'Admin Laboratorium')
                ->where('jenisSurat.2.slots.0.memakai_alamat', false)
                ->where('jenisSurat.2.slots.0.nama', 'M. Sukron Kurniawan S.Pd.'));
    }

    public function test_data_penandatangan_bast_dapat_diperbarui(): void
    {
        $this->put(route('penandatangan-surat.update'), [
            'jenis_surat' => Penandatangan::JENIS_BAST_PENGADAAN,
            'slots' => [
                [
                    'tipe' => Penandatangan::PIHAK_PERTAMA,
                    'nama' => 'Pihak Pertama Baru',
                    'nip' => '1987000001',
                    'jabatan' => 'Staf Umum',
                    'alamat' => 'Jl. Alamat Pertama',
                ],
                [
                    'tipe' => Penandatangan::PIHAK_KEDUA,
                    'nama' => 'Pihak Kedua Baru',
                    'nip' => '1987000002',
                    'jabatan' => 'Kepala Laboratorium TIK',
                    'alamat' => 'Jl. Alamat Kedua',
                ],
                [
                    'tipe' => Penandatangan::MENGETAHUI,
                    'nama' => 'Dekan Baru',
                    'nip' => '',
                    'jabatan' => 'Wakil Dekan II',
                ],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('penandatangans', [
            'jenis_surat' => Penandatangan::JENIS_BAST_PENGADAAN,
            'tipe' => Penandatangan::PIHAK_PERTAMA,
            'nama' => 'Pihak Pertama Baru',
            'alamat' => 'Jl. Alamat Pertama',
        ]);
        $this->assertDatabaseHas('penandatangans', [
            'jenis_surat' => Penandatangan::JENIS_BAST_PENGADAAN,
            'tipe' => Penandatangan::MENGETAHUI,
            'nip' => null,
        ]);
    }

    public function test_data_penandatangan_formulir_peminjaman_dapat_diperbarui(): void
    {
        $this->put(route('penandatangan-surat.update'), [
            'jenis_surat' => Penandatangan::JENIS_FORMULIR_PEMINJAMAN,
            'slots' => [
                [
                    'tipe' => Penandatangan::ADMIN_LABORATORIUM,
                    'nama' => 'Admin Laboratorium Baru',
                    'nip' => '',
                    'jabatan' => 'Admin Laboratorium TIK',
                ],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('penandatangans', [
            'jenis_surat' => Penandatangan::JENIS_FORMULIR_PEMINJAMAN,
            'tipe' => Penandatangan::ADMIN_LABORATORIUM,
            'nama' => 'Admin Laboratorium Baru',
            'nip' => null,
            'jabatan' => 'Admin Laboratorium TIK',
        ]);
    }

    public function test_data_penandatangan_bebas_lab_dapat_diperbarui(): void
    {
        $this->put(route('penandatangan-surat.update'), [
            'jenis_surat' => Penandatangan::JENIS_SURAT_BEBAS_LAB,
            'slots' => [
                [
                    'tipe' => Penandatangan::KEPALA_LABORATORIUM,
                    'nama' => 'Kepala Lab Baru',
                    'nip' => '1999000001',
                    'jabatan' => 'Kepala Laboratorium TIK',
                ],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('penandatangans', [
            'jenis_surat' => Penandatangan::JENIS_SURAT_BEBAS_LAB,
            'tipe' => Penandatangan::KEPALA_LABORATORIUM,
            'nama' => 'Kepala Lab Baru',
            'nip' => '1999000001',
            'jabatan' => 'Kepala Laboratorium TIK',
        ]);
    }

    public function test_nip_boleh_kosong(): void
    {
        $this->put(route('penandatangan-surat.update'), [
            'jenis_surat' => Penandatangan::JENIS_SURAT_BEBAS_LAB,
            'slots' => [
                [
                    'tipe' => Penandatangan::KEPALA_LABORATORIUM,
                    'nama' => 'Kepala Lab Tanpa NIP',
                    'nip' => '',
                    'jabatan' => 'Kepala Laboratorium',
                ],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('penandatangans', [
            'jenis_surat' => Penandatangan::JENIS_SURAT_BEBAS_LAB,
            'tipe' => Penandatangan::KEPALA_LABORATORIUM,
            'nama' => 'Kepala Lab Tanpa NIP',
            'nip' => null,
        ]);
    }

    public function test_nama_dan_jabatan_wajib_diisi(): void
    {
        $this->put(route('penandatangan-surat.update'), [
            'jenis_surat' => Penandatangan::JENIS_SURAT_BEBAS_LAB,
            'slots' => [
                [
                    'tipe' => Penandatangan::KEPALA_LABORATORIUM,
                    'nama' => '',
                    'nip' => '',
                    'jabatan' => '',
                ],
            ],
        ])->assertSessionHasErrors(['slots.0.nama', 'slots.0.jabatan']);
    }

    public function test_preview_mengembalikan_pdf(): void
    {
        $response = $this->post(route('penandatangan-surat.preview'), [
            'jenis_surat' => Penandatangan::JENIS_SURAT_BEBAS_LAB,
            'slots' => [
                [
                    'tipe' => Penandatangan::KEPALA_LABORATORIUM,
                    'nama' => 'Kepala Lab Preview',
                    'nip' => '1999000002',
                    'jabatan' => 'Kepala Laboratorium',
                ],
            ],
        ]);

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }

    public function test_preview_bast_mengembalikan_pdf(): void
    {
        $response = $this->post(route('penandatangan-surat.preview'), [
            'jenis_surat' => Penandatangan::JENIS_BAST_PENGADAAN,
            'slots' => [
                [
                    'tipe' => Penandatangan::PIHAK_PERTAMA,
                    'nama' => 'Pihak Pertama Preview',
                    'nip' => '1987000011',
                    'jabatan' => 'Staf Umum',
                    'alamat' => 'Jl. Preview Pertama',
                ],
                [
                    'tipe' => Penandatangan::PIHAK_KEDUA,
                    'nama' => 'Pihak Kedua Preview',
                    'nip' => '1987000012',
                    'jabatan' => 'Kepala Laboratorium',
                    'alamat' => 'Jl. Preview Kedua',
                ],
                [
                    'tipe' => Penandatangan::MENGETAHUI,
                    'nama' => 'Mengetahui Preview',
                    'nip' => '',
                    'jabatan' => 'Wakil Dekan',
                    'alamat' => '',
                ],
            ],
        ]);

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }

    public function test_preview_formulir_peminjaman_mengembalikan_pdf(): void
    {
        $response = $this->post(route('penandatangan-surat.preview'), [
            'jenis_surat' => Penandatangan::JENIS_FORMULIR_PEMINJAMAN,
            'slots' => [
                [
                    'tipe' => Penandatangan::ADMIN_LABORATORIUM,
                    'nama' => 'Admin Preview',
                    'nip' => '1999000003',
                    'jabatan' => 'Admin Laboratorium',
                ],
            ],
        ]);

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }

    public function test_surat_bebas_lab_memakai_data_terbaru_dan_snapshot_tidak_berubah(): void
    {
        $this->perbaruiPenandatangan('Kepala Lab Baru', '1999000001');

        $user = $this->buatMahasiswa();
        $this->actingAs($user, 'mahasiswa');

        $this->post(route('mahasiswa.bebas-lab.generate'), [
            'alamat' => 'Jl. Contoh 1',
            'no_hp' => '081200000000',
        ])->assertRedirect();

        $surat = SuratSignature::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('Kepala Lab Baru', $surat->penandatangan_nama);
        $this->assertSame('1999000001', $surat->penandatangan_nip);

        // Penandatangan diedit setelah surat terbit: snapshot lama tidak berubah.
        $this->perbaruiPenandatangan('Kepala Lab Lain', '1999000009');

        $this->assertSame('Kepala Lab Baru', $surat->fresh()->penandatangan_nama);
        $this->get(route('mahasiswa.bebas-lab.unduh', $surat->token))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_data_kosong_memakai_bawaan_config(): void
    {
        $this->perbaruiPenandatangan(null, null, null);

        $user = $this->buatMahasiswa();
        $this->actingAs($user, 'mahasiswa');

        $this->post(route('mahasiswa.bebas-lab.generate'), [
            'alamat' => 'Jl. Contoh 1',
            'no_hp' => '081200000000',
        ])->assertRedirect();

        $surat = SuratSignature::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(config('surat.kepala_lab.nama'), $surat->penandatangan_nama);
        $this->assertSame(config('surat.kepala_lab.jabatan'), $surat->penandatangan_jabatan);
        $this->assertSame(config('surat.kepala_lab.nip'), $surat->penandatangan_nip);
    }

    public function test_halaman_penandatangan_surat_mewajibkan_admin(): void
    {
        $this->app['auth']->guard('admin')->logout();

        $this->get(route('penandatangan-surat.index'))->assertRedirect(route('login'));
    }

    private function perbaruiPenandatangan(?string $nama, ?string $nip, ?string $jabatan = 'Kepala Laboratorium'): void
    {
        Penandatangan::query()
            ->where('jenis_surat', Penandatangan::JENIS_SURAT_BEBAS_LAB)
            ->where('tipe', Penandatangan::KEPALA_LABORATORIUM)
            ->update([
                'nama' => $nama,
                'nip' => $nip,
                'jabatan' => $jabatan,
            ]);
    }

    private function buatMahasiswa(): Mahasiswa
    {
        return Mahasiswa::create([
            'identifier' => '99999998',
            'nama_lengkap' => 'Test Mhs Penandatangan',
            'prodi' => 'TI',
            'email' => 'mhs.penandatangan@example.com',
            'password' => Hash::make('password'),
        ]);
    }
}
