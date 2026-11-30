<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\SuratSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VerifikasiPublikTest extends TestCase
{
    use RefreshDatabase;

    private function surat(): SuratSignature
    {
        $mahasiswa = Mahasiswa::create([
            'identifier' => '4123456789',
            'nama_lengkap' => 'Ahmad Fauzi',
            'prodi' => 'TI',
            'email' => 'ahmad@example.com',
            'password' => Hash::make('password'),
        ]);

        return SuratSignature::create([
            'user_type' => 'mahasiswa',
            'user_id' => $mahasiswa->id,
            'jenis_surat' => 'surat_bebas_laboratorium',
            'penandatangan_nama' => 'Kepala Lab',
            'penandatangan_jabatan' => 'Kepala Laboratorium',
            'penandatangan_nip' => '1999000001',
            'tanggal_terbit' => now()->toDateString(),
            'perihal' => 'Surat Keterangan Bebas Laboratorium',
            'detail' => [
                'nama_lengkap' => 'Ahmad Fauzi',
                'identifier' => '4123456789',
                'alamat' => 'Jl. Rahasia 123 Makassar',
                'no_hp' => '081299998888',
            ],
        ]);
    }

    public function test_verifikasi_publik_tidak_menampilkan_alamat_dan_no_hp(): void
    {
        $surat = $this->surat();

        $this->get(route('verifikasi.show', $surat->token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Verifikasi/Show')
                ->where('surat.perihal_lengkap', 'Ahmad Fauzi, 4123456789')
                ->missing('surat.alamat')
                ->missing('surat.no_hp'));

        $response = $this->get(route('verifikasi.show', $surat->token));
        $this->assertStringNotContainsString('Jl. Rahasia 123', $response->getContent());
        $this->assertStringNotContainsString('081299998888', $response->getContent());
    }

    public function test_verifikasi_publik_token_tidak_valid_ditolak(): void
    {
        $this->get(route('verifikasi.show', 'token-tidak-ada'))->assertNotFound();
    }

    public function test_verifikasi_publik_surat_dibatalkan_ditolak(): void
    {
        $surat = $this->surat();
        $surat->update(['status' => 'dibatalkan']);

        $this->get(route('verifikasi.show', $surat->token))->assertNotFound();
    }
}
