<?php

namespace Tests\Feature\User;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\SuratSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DosenBebasLabBlokirTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $role, string $identifier, string $nama): Mahasiswa|Dosen
    {
        $data = [
            'identifier' => $identifier,
            'nama_lengkap' => $nama,
            'password' => Hash::make('password'),
            'is_active' => true,
        ];

        return $role === Dosen::ROLE
            ? Dosen::create($data)
            : Mahasiswa::create($data + ['prodi' => 'TI']);
    }

    public function test_route_bebas_lab_menolak_dosen(): void
    {
        $dosen = $this->buatUser(Dosen::ROLE, '198203012011011003', 'Pak Guru');
        $this->actingAs($dosen, 'dosen');

        $this->get('/mahasiswa/bebas-lab')->assertNotFound();

        $this->post(route('mahasiswa.bebas-lab.generate'), [
            'alamat' => 'Jalan Contoh No. 1',
            'no_hp' => '081234567890',
        ])->assertNotFound();
    }

    public function test_unduh_surat_menolak_dosen(): void
    {
        $dosen = $this->buatUser(Dosen::ROLE, '198203012011011003', 'Pak Guru');

        $surat = SuratSignature::create([
            'user_type' => 'dosen',
            'user_id' => $dosen->id,
            'jenis_surat' => 'surat_bebas_laboratorium',
            'penandatangan_nama' => config('surat.kepala_lab.nama'),
            'penandatangan_jabatan' => config('surat.kepala_lab.jabatan'),
            'penandatangan_nip' => config('surat.kepala_lab.nip'),
            'tanggal_terbit' => now()->toDateString(),
            'perihal' => 'Surat Keterangan Bebas Laboratorium',
            'detail' => [
                'nama_lengkap' => $dosen->nama_lengkap,
                'identifier' => $dosen->identifier,
            ],
        ]);

        $this->actingAs($dosen, 'dosen')
            ->get(route('mahasiswa.bebas-lab.unduh', $surat->token))
            ->assertNotFound();
    }

    public function test_mahasiswa_tetap_dapat_mengakses_bebas_lab(): void
    {
        $mahasiswa = $this->buatUser(Mahasiswa::ROLE, '123456789012', 'Budi');

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->get('/mahasiswa/bebas-lab')
            ->assertOk();
    }
}
