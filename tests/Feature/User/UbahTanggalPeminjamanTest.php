<?php

namespace Tests\Feature\User;

use App\Models\Admin\Peminjaman;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UbahTanggalPeminjamanTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(
        string $identifier = '71000001',
        string $role = Mahasiswa::ROLE,
    ): Mahasiswa|Dosen {
        $data = [
            'identifier' => $identifier,
            'nama_lengkap' => 'User Tanggal '.$identifier,
            'email' => $identifier.'@example.com',
            'password' => Hash::make('password'),
        ];

        return $role === Dosen::ROLE
            ? Dosen::create($data)
            : Mahasiswa::create($data + ['prodi' => 'TI']);
    }

    private function makePeminjaman(
        Pengguna $user,
        string $tujuan = 'praktikum',
        string $status = 'menunggu',
        ?string $tanggalPinjam = null,
    ): Peminjaman {
        $pinjam = $tanggalPinjam ?? today()->toDateString();

        return Peminjaman::create([
            'user_type' => $user->getMorphClass(),
            'user_id' => $user->id,
            'tujuan' => $tujuan,
            'tanggal_pinjam' => $pinjam,
            'tanggal_rencana_kembali' => $tujuan === 'praktikum' ? $pinjam : today()->addMonth()->toDateString(),
            'status' => $status,
        ]);
    }

    public function test_pemilik_bisa_mengubah_tanggal_saat_menunggu(): void
    {
        $user = $this->makeUser();
        $peminjaman = $this->makePeminjaman($user, 'penelitian');

        $pinjamBaru = today()->addDays(3)->toDateString();
        $kembaliBaru = today()->addMonths(2)->toDateString();

        $this->actingAs($user, 'mahasiswa')
            ->post("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/ubah-tanggal", [
                'tanggal_pinjam' => $pinjamBaru,
                'tanggal_rencana_kembali' => $kembaliBaru,
            ])
            ->assertSessionHas('success', 'Tanggal peminjaman berhasil diperbarui.');

        $peminjaman->refresh();

        $this->assertSame($pinjamBaru, $peminjaman->tanggal_pinjam->toDateString());
        $this->assertSame($kembaliBaru, $peminjaman->tanggal_rencana_kembali->toDateString());
    }

    public function test_praktikum_tanggal_kembali_dipaksa_sama_dengan_tanggal_pinjam(): void
    {
        $user = $this->makeUser();
        $peminjaman = $this->makePeminjaman($user);

        $pinjamBaru = today()->addDays(2)->toDateString();

        $this->actingAs($user, 'mahasiswa')
            ->post("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/ubah-tanggal", [
                'tanggal_pinjam' => $pinjamBaru,
                'tanggal_rencana_kembali' => today()->addDays(9)->toDateString(),
            ])
            ->assertSessionHas('success');

        $peminjaman->refresh();

        $this->assertSame($pinjamBaru, $peminjaman->tanggal_pinjam->toDateString());
        $this->assertSame($pinjamBaru, $peminjaman->tanggal_rencana_kembali->toDateString());
    }

    public function test_workshop_bisa_mengubah_tanggal_kembali_multi_hari(): void
    {
        $user = $this->makeUser();
        $peminjaman = $this->makePeminjaman($user, 'workshop');

        $pinjamBaru = today()->addDays(2)->toDateString();
        $kembaliBaru = today()->addMonths(2)->toDateString();

        $this->actingAs($user, 'mahasiswa')
            ->post("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/ubah-tanggal", [
                'tanggal_pinjam' => $pinjamBaru,
                'tanggal_rencana_kembali' => $kembaliBaru,
            ])
            ->assertSessionHas('success');

        $peminjaman->refresh();

        $this->assertSame($pinjamBaru, $peminjaman->tanggal_pinjam->toDateString());
        $this->assertSame($kembaliBaru, $peminjaman->tanggal_rencana_kembali->toDateString());
    }

    public function test_dosen_bisa_mengubah_tanggal_saat_menunggu(): void
    {
        $dosen = $this->makeUser('71000002', Dosen::ROLE);
        $peminjaman = $this->makePeminjaman($dosen);

        $pinjamBaru = today()->addDay()->toDateString();

        $this->actingAs($dosen, 'dosen')
            ->post("/dosen/riwayat-pinjaman/{$peminjaman->id}/ubah-tanggal", [
                'tanggal_pinjam' => $pinjamBaru,
                'tanggal_rencana_kembali' => $pinjamBaru,
            ])
            ->assertSessionHas('success');

        $this->assertSame($pinjamBaru, $peminjaman->refresh()->tanggal_pinjam->toDateString());
    }

    public function test_tidak_bisa_mengubah_setelah_disetujui(): void
    {
        $user = $this->makeUser();
        $peminjaman = $this->makePeminjaman($user, 'praktikum', 'disetujui');
        $tanggalLama = $peminjaman->tanggal_pinjam->toDateString();

        $this->actingAs($user, 'mahasiswa')
            ->post("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/ubah-tanggal", [
                'tanggal_pinjam' => today()->addDays(2)->toDateString(),
                'tanggal_rencana_kembali' => today()->addDays(2)->toDateString(),
            ])
            ->assertSessionHas('error', 'Pengajuan sudah diproses admin dan tidak bisa diubah.');

        $this->assertSame($tanggalLama, $peminjaman->refresh()->tanggal_pinjam->toDateString());
    }

    public function test_user_lain_tidak_bisa_mengubah_tanggal(): void
    {
        $pemilik = $this->makeUser('71000003');
        $lain = $this->makeUser('71000004');
        $peminjaman = $this->makePeminjaman($pemilik);
        $tanggalLama = $peminjaman->tanggal_pinjam->toDateString();

        $this->actingAs($lain, 'mahasiswa')
            ->post("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/ubah-tanggal", [
                'tanggal_pinjam' => today()->addDays(2)->toDateString(),
                'tanggal_rencana_kembali' => today()->addDays(2)->toDateString(),
            ])
            ->assertNotFound();

        $this->assertSame($tanggalLama, $peminjaman->refresh()->tanggal_pinjam->toDateString());
    }

    public function test_tanggal_pinjam_lampau_ditolak(): void
    {
        $user = $this->makeUser();
        $peminjaman = $this->makePeminjaman($user);
        $tanggalLama = $peminjaman->tanggal_pinjam->toDateString();

        $this->actingAs($user, 'mahasiswa')
            ->post("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/ubah-tanggal", [
                'tanggal_pinjam' => today()->subDay()->toDateString(),
                'tanggal_rencana_kembali' => today()->subDay()->toDateString(),
            ])
            ->assertSessionHasErrors('tanggal_pinjam');

        $this->assertSame($tanggalLama, $peminjaman->refresh()->tanggal_pinjam->toDateString());
    }

    public function test_penelitian_melebihi_tiga_bulan_ditolak(): void
    {
        $user = $this->makeUser();
        $peminjaman = $this->makePeminjaman($user, 'penelitian');
        $tanggalLama = $peminjaman->tanggal_pinjam->toDateString();

        $this->actingAs($user, 'mahasiswa')
            ->post("/mahasiswa/riwayat-pinjaman/{$peminjaman->id}/ubah-tanggal", [
                'tanggal_pinjam' => today()->toDateString(),
                'tanggal_rencana_kembali' => today()->addMonths(4)->toDateString(),
            ])
            ->assertSessionHasErrors('tanggal_rencana_kembali');

        $this->assertSame($tanggalLama, $peminjaman->refresh()->tanggal_pinjam->toDateString());
    }

    public function test_pengajuan_baru_menolak_tanggal_pinjam_lampau(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user, 'mahasiswa')
            ->post('/mahasiswa/keranjang/ajukan', [
                'tujuan' => 'praktikum',
                'tanggal_pinjam' => today()->subDay()->toDateString(),
                'tanggal_rencana_kembali' => today()->subDay()->toDateString(),
                'items' => [],
            ])
            ->assertSessionHasErrors('tanggal_pinjam');

        $this->assertDatabaseCount('peminjamans', 0);
    }
}
