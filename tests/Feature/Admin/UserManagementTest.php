<?php

namespace Tests\Feature\Admin;

use App\Models\Admin\Admin;
use App\Models\Admin\Feedback;
use App\Models\Admin\FeedbackKategori;
use App\Models\Admin\FeedbackPertanyaan;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\RequestBarang;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\PasswordOtp;
use App\Models\SuratSignature;
use App\Support\LoginThrottle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(Admin::create([
            'nip' => '90000003',
            'nama_lengkap' => 'Test Admin User',
            'email' => 'adminuser@example.com',
            'password' => Hash::make('password'),
        ]), 'admin');
    }

    private function buatUser(string $role, string $identifier, string $nama, ?string $email = null): Mahasiswa|Dosen
    {
        $data = [
            'identifier' => $identifier,
            'nama_lengkap' => $nama,
            'email' => $email,
            'password' => Hash::make('password'),
            'is_active' => true,
        ];

        return $role === Dosen::ROLE
            ? Dosen::create($data)
            : Mahasiswa::create($data + ['prodi' => 'Teknik Komputer']);
    }

    private function buatMahasiswa(string $identifier, string $nama, ?string $email = null): Mahasiswa
    {
        return $this->buatUser(Mahasiswa::ROLE, $identifier, $nama, $email);
    }

    private function buatDosen(string $identifier, string $nama, ?string $email = null): Dosen
    {
        return $this->buatUser(Dosen::ROLE, $identifier, $nama, $email);
    }

    private function terbitkanBebasLab(Mahasiswa $mahasiswa): SuratSignature
    {
        return SuratSignature::create([
            'user_type' => 'mahasiswa',
            'user_id' => $mahasiswa->id,
            'jenis_surat' => 'surat_bebas_laboratorium',
            'penandatangan_nama' => config('surat.kepala_lab.nama'),
            'penandatangan_jabatan' => config('surat.kepala_lab.jabatan'),
            'penandatangan_nip' => config('surat.kepala_lab.nip'),
            'tanggal_terbit' => now()->toDateString(),
            'perihal' => 'Surat Keterangan Bebas Laboratorium',
            'detail' => [
                'nama_lengkap' => $mahasiswa->nama_lengkap,
                'identifier' => $mahasiswa->identifier,
            ],
        ]);
    }

    private function buatPeminjaman(
        Mahasiswa $mahasiswa,
        string $status,
        ?string $filePendukung = null,
    ): Peminjaman {
        return Peminjaman::create([
            'user_type' => 'mahasiswa',
            'user_id' => $mahasiswa->id,
            'tujuan' => 'praktikum',
            'tanggal_pinjam' => today()->toDateString(),
            'tanggal_rencana_kembali' => today()->toDateString(),
            'file_pendukung' => $filePendukung,
            'status' => $status,
        ]);
    }

    /* ------------------------------------------------------------------
     | Halaman Mahasiswa (read/update)
     * ------------------------------------------------------------------ */

    public function test_halaman_mahasiswa_menampilkan_daftar_mahasiswa(): void
    {
        $mahasiswa = $this->buatMahasiswa('123456789012', 'Budi');

        $this->get('/admin/users/mahasiswa')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/User/Mahasiswa/index')
                ->where('users.0.id', $mahasiswa->id)
                ->where('users.0.identifier', '123456789012')
                ->where('userMeta.total', 1)
                ->has('prodis'));
    }

    public function test_mahasiswa_dapat_diperbarui(): void
    {
        $mahasiswa = $this->buatMahasiswa('123456789012', 'Budi');
        $mahasiswa->update(['no_hp' => '081234567890', 'alamat' => 'Jalan Contoh No. 1']);

        $this->put("/admin/users/mahasiswa/{$mahasiswa->id}", [
            'identifier' => '220209502167',
            'nama_lengkap' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'prodi' => 'Teknik Komputer',
        ])->assertRedirect();

        $diperbarui = $mahasiswa->fresh();

        $this->assertDatabaseHas('mahasiswas', [
            'id' => $mahasiswa->id,
            'identifier' => '220209502167',
            'nama_lengkap' => 'Budi Santoso',
            'email' => 'budi@example.com',
        ]);

        // no_hp & alamat tidak boleh berubah dari UI admin selama surat
        // bebas lab belum terbit (data milik mahasiswa).
        $this->assertSame('081234567890', $diperbarui->no_hp);
        $this->assertSame('Jalan Contoh No. 1', $diperbarui->alamat);
    }

    public function test_update_mahasiswa_menyinkronkan_snapshot_surat_bebas_lab(): void
    {
        $mahasiswa = $this->buatMahasiswa('123456789012', 'Budi');
        $mahasiswa->update(['no_hp' => '081234567890', 'alamat' => 'Jalan Contoh No. 1']);

        $surat = $this->terbitkanBebasLab($mahasiswa);
        $surat->update([
            'detail' => [
                ...$surat->detail,
                'alamat' => $mahasiswa->alamat,
                'no_hp' => $mahasiswa->no_hp,
            ],
        ]);

        $this->put("/admin/users/mahasiswa/{$mahasiswa->id}", [
            'identifier' => '220209502167',
            'nama_lengkap' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'prodi' => 'Teknik Komputer',
        ])->assertRedirect();

        $diperbarui = $surat->fresh();
        $detail = $diperbarui->detail;

        // Nama & NIM salah ketik di surat lama ikut diperbaiki admin.
        $this->assertSame('Budi Santoso', $detail['nama_lengkap']);
        $this->assertSame('220209502167', $detail['identifier']);

        // Data milik mahasiswa (input saat finalisasi) tidak berubah.
        $this->assertSame('Jalan Contoh No. 1', $detail['alamat']);
        $this->assertSame('081234567890', $detail['no_hp']);

        // Token & status surat tetap, jadi QR verifikasi lama tetap sah.
        $this->assertSame('valid', $diperbarui->status);
        $this->assertSame($surat->token, $diperbarui->token);
    }

    public function test_input_no_hp_dan_alamat_admin_diabaikan_saat_belum_bebas_lab(): void
    {
        $mahasiswa = $this->buatMahasiswa('123456789012', 'Budi');

        $this->put("/admin/users/mahasiswa/{$mahasiswa->id}", [
            'identifier' => $mahasiswa->identifier,
            'nama_lengkap' => 'Budi Santoso',
            'prodi' => 'Teknik Komputer',
            'no_hp' => '089999999999',
            'alamat' => 'Alamat Admin',
        ])->assertRedirect();

        $diperbarui = $mahasiswa->fresh();
        $this->assertNull($diperbarui->no_hp);
        $this->assertNull($diperbarui->alamat);
    }

    public function test_no_hp_dan_alamat_bisa_diedit_admin_setelah_bebas_lab(): void
    {
        $mahasiswa = $this->buatMahasiswa('123456789012', 'Budi');
        $mahasiswa->update(['no_hp' => '081234567890', 'alamat' => 'Jalan Lama No. 1']);

        $surat = $this->terbitkanBebasLab($mahasiswa);
        $surat->update([
            'detail' => [
                ...$surat->detail,
                'alamat' => $mahasiswa->alamat,
                'no_hp' => $mahasiswa->no_hp,
            ],
        ]);

        $this->put("/admin/users/mahasiswa/{$mahasiswa->id}", [
            'identifier' => $mahasiswa->identifier,
            'nama_lengkap' => 'Budi Santoso',
            'prodi' => 'Teknik Komputer',
            'no_hp' => '089876543210',
            'alamat' => 'Jalan Baru No. 2',
        ])->assertRedirect();

        $diperbarui = $mahasiswa->fresh();
        $this->assertSame('089876543210', $diperbarui->no_hp);
        $this->assertSame('Jalan Baru No. 2', $diperbarui->alamat);

        // Surat yang sudah terbit ikut memakai data terbaru (snapshot).
        $detail = $surat->fresh()->detail;
        $this->assertSame('Budi Santoso', $detail['nama_lengkap']);
        $this->assertSame('089876543210', $detail['no_hp']);
        $this->assertSame('Jalan Baru No. 2', $detail['alamat']);

        // Token & status tetap: QR verifikasi lama tetap sah.
        $this->assertSame('valid', $surat->fresh()->status);
        $this->assertSame($surat->token, $surat->fresh()->token);
    }

    public function test_validasi_no_hp_dan_alamat_setelah_bebas_lab(): void
    {
        $mahasiswa = $this->buatMahasiswa('123456789012', 'Budi');
        $this->terbitkanBebasLab($mahasiswa);

        $this->put("/admin/users/mahasiswa/{$mahasiswa->id}", [
            'identifier' => $mahasiswa->identifier,
            'nama_lengkap' => 'Budi Santoso',
            'prodi' => 'Teknik Komputer',
            'no_hp' => 'bukan-nomor',
            'alamat' => str_repeat('a', 101),
        ])->assertSessionHasErrors(['no_hp', 'alamat']);

        $diperbarui = $mahasiswa->fresh();
        $this->assertNull($diperbarui->no_hp);
        $this->assertNull($diperbarui->alamat);
    }

    public function test_update_mahasiswa_wajib_prodi_valid(): void
    {
        $mahasiswa = $this->buatMahasiswa('123456789012', 'Budi');

        $this->put("/admin/users/mahasiswa/{$mahasiswa->id}", [
            'identifier' => $mahasiswa->identifier,
            'nama_lengkap' => 'Budi Santoso',
        ])
            ->assertSessionHasErrors('prodi');
    }

    public function test_email_mahasiswa_harus_unik(): void
    {
        $budi = $this->buatMahasiswa('123456789012', 'Budi', 'budi@example.com');
        $this->buatMahasiswa('220209502167', 'Sinta', 'sinta@example.com');

        $this->put("/admin/users/mahasiswa/{$budi->id}", [
            'identifier' => $budi->identifier,
            'nama_lengkap' => 'Budi Santoso',
            'email' => 'sinta@example.com',
            'prodi' => 'Teknik Komputer',
        ])
            ->assertSessionHasErrors('email');
    }

    public function test_update_mahasiswa_tidak_bisa_mengubah_password(): void
    {
        $mahasiswa = $this->buatMahasiswa('123456789012', 'Budi');

        $this->put("/admin/users/mahasiswa/{$mahasiswa->id}", [
            'identifier' => $mahasiswa->identifier,
            'nama_lengkap' => 'Budi Santoso',
            'prodi' => 'Teknik Komputer',
            'password' => 'PasswordBaru99',
            'password_confirmation' => 'PasswordBaru99',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('password', $mahasiswa->fresh()->password));
    }

    public function test_status_bebas_lab_terpantau_di_halaman_mahasiswa(): void
    {
        $aktif = $this->buatMahasiswa('123456789012', 'Budi');
        $aktif->forceFill(['created_at' => now()->subDay()])->save();

        $bebasLab = $this->buatMahasiswa('220209502167', 'Sinta');
        $this->terbitkanBebasLab($bebasLab);

        // Urutan tabel: terbaru di atas, terlepas dari status Bebas Lab.
        $this->get('/admin/users/mahasiswa')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('users.0.id', $bebasLab->id)
                ->where('users.0.surat_bebas_lab_exists', true)
                ->where('users.1.id', $aktif->id)
                ->where('users.1.surat_bebas_lab_exists', false));
    }

    public function test_daftar_mahasiswa_terbaru_di_atas(): void
    {
        $lama = $this->buatMahasiswa('123456789012', 'Ahmad');
        $lama->forceFill(['created_at' => now()->subDay()])->save();

        $baru = $this->buatMahasiswa('220209502167', 'Zulkifli');

        // Bukan urutan abjad: yang paling baru regis tampil paling atas.
        $this->get('/admin/users/mahasiswa')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('users.0.id', $baru->id)
                ->where('users.1.id', $lama->id));
    }

    public function test_filter_status_mahasiswa(): void
    {
        $aktif = $this->buatMahasiswa('123456789012', 'Budi');
        $bebasLab = $this->buatMahasiswa('220209502167', 'Sinta');
        $this->terbitkanBebasLab($bebasLab);

        $this->get('/admin/users/mahasiswa?status=aktif')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('userMeta.total', 1)
                ->where('users.0.id', $aktif->id)
                ->etc());

        $this->get('/admin/users/mahasiswa?status=bebas_lab')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('userMeta.total', 1)
                ->where('users.0.id', $bebasLab->id)
                ->etc());
    }

    public function test_admin_dapat_membuat_akun_mahasiswa(): void
    {
        $this->post('/admin/users/mahasiswa', [
            'identifier' => '220209502200',
            'email' => 'mhs.baru@example.com',
            'nama_lengkap' => 'Mahasiswa Baru',
            'prodi' => 'Teknik Komputer',
            'password' => 'Rahasia12',
            'password_confirmation' => 'Rahasia12',
        ])->assertRedirect();

        $this->assertDatabaseHas('mahasiswas', [
            'identifier' => '220209502200',
            'email' => 'mhs.baru@example.com',
            'nama_lengkap' => 'Mahasiswa Baru',
            'prodi' => 'Teknik Komputer',
            'is_active' => true,
        ]);

        $mahasiswa = Mahasiswa::where('identifier', '220209502200')->first();
        $this->assertNotNull($mahasiswa);
        $this->assertTrue(Hash::check('Rahasia12', $mahasiswa->password));
    }

    public function test_nim_mahasiswa_baru_harus_unik(): void
    {
        $this->buatMahasiswa('220209502200', 'Budi');

        $this->post('/admin/users/mahasiswa', [
            'identifier' => '220209502200',
            'email' => 'mhs.lain@example.com',
            'nama_lengkap' => 'Mahasiswa Lain',
            'prodi' => 'Teknik Komputer',
            'password' => 'Rahasia12',
            'password_confirmation' => 'Rahasia12',
        ])->assertSessionHasErrors('identifier');
    }

    public function test_prodi_mahasiswa_baru_wajib_valid(): void
    {
        $this->post('/admin/users/mahasiswa', [
            'identifier' => '220209502201',
            'email' => 'mhs.prodi@example.com',
            'nama_lengkap' => 'Mahasiswa Tanpa Prodi',
            'password' => 'Rahasia12',
            'password_confirmation' => 'Rahasia12',
        ])->assertSessionHasErrors('prodi');
    }

    public function test_password_mahasiswa_baru_wajib_kuat(): void
    {
        $this->post('/admin/users/mahasiswa', [
            'identifier' => '220209502202',
            'email' => 'mhs.lemah@example.com',
            'nama_lengkap' => 'Mahasiswa Password Lemah',
            'prodi' => 'Teknik Komputer',
            'password' => 'lemah123',
            'password_confirmation' => 'lemah123',
        ])->assertSessionHasErrors('password');
    }

    public function test_email_mahasiswa_baru_wajib_dan_unik_lintas_akun(): void
    {
        // Email wajib diisi.
        $this->post('/admin/users/mahasiswa', [
            'identifier' => '220209502203',
            'nama_lengkap' => 'Mahasiswa Tanpa Email',
            'prodi' => 'Teknik Komputer',
            'password' => 'Rahasia12',
            'password_confirmation' => 'Rahasia12',
        ])->assertSessionHasErrors('email');

        // Email yang sudah dipakai dosen tidak boleh dipakai mahasiswa.
        $this->buatDosen('198203012011011003', 'Pak Guru', 'dipakai@example.com');

        $this->post('/admin/users/mahasiswa', [
            'identifier' => '220209502204',
            'email' => 'dipakai@example.com',
            'nama_lengkap' => 'Mahasiswa Email Ganda',
            'prodi' => 'Teknik Komputer',
            'password' => 'Rahasia12',
            'password_confirmation' => 'Rahasia12',
        ])->assertSessionHasErrors('email');
    }

    /* ------------------------------------------------------------------
     | Halaman Dosen (create/update)
     * ------------------------------------------------------------------ */

    public function test_halaman_dosen_menampilkan_daftar_dosen(): void
    {
        $dosen = $this->buatDosen('198203012011011003', 'Pak Guru');

        $this->get('/admin/users/dosen')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/User/Dosen/index')
                ->where('users.0.id', $dosen->id)
                ->where('users.0.identifier', '198203012011011003')
                ->where('userMeta.total', 1));
    }

    public function test_admin_dapat_membuat_akun_dosen(): void
    {
        $this->post('/admin/users/dosen', [
            'identifier' => '197012312005011001',
            'email' => 'bu.dosen@example.com',
            'nama_lengkap' => 'Bu Dosen',
            'password' => 'Rahasia12',
            'password_confirmation' => 'Rahasia12',
        ])->assertRedirect();

        $this->assertDatabaseHas('dosens', [
            'identifier' => '197012312005011001',
            'email' => 'bu.dosen@example.com',
            'nama_lengkap' => 'Bu Dosen',
            'is_active' => true,
        ]);

        $dosen = Dosen::where('identifier', '197012312005011001')->first();
        $this->assertTrue(Hash::check('Rahasia12', $dosen->password));
    }

    public function test_nip_dosen_harus_unik(): void
    {
        $this->buatDosen('197012312005011001', 'Bu Dosen');

        $this->post('/admin/users/dosen', [
            'identifier' => '197012312005011001',
            'email' => 'dosen.lain@example.com',
            'nama_lengkap' => 'Dosen Lain',
            'password' => 'Rahasia12',
            'password_confirmation' => 'Rahasia12',
        ])
            ->assertSessionHasErrors('identifier');
    }

    public function test_email_dosen_wajib_dan_unik(): void
    {
        $this->buatDosen('197012312005011001', 'Bu Dosen', 'bu.dosen@example.com');

        // Email wajib diisi.
        $this->post('/admin/users/dosen', [
            'identifier' => '197012312005011009',
            'nama_lengkap' => 'Dosen Tanpa Email',
            'password' => 'Rahasia12',
            'password_confirmation' => 'Rahasia12',
        ])->assertSessionHasErrors('email');

        // Email yang sama tidak boleh dipakai akun lain.
        $this->post('/admin/users/dosen', [
            'identifier' => '197012312005011010',
            'email' => 'bu.dosen@example.com',
            'nama_lengkap' => 'Dosen Email Ganda',
            'password' => 'Rahasia12',
            'password_confirmation' => 'Rahasia12',
        ])->assertSessionHasErrors('email');
    }

    public function test_password_dosen_wajib_kuat(): void
    {
        $this->post('/admin/users/dosen', [
            'identifier' => '197012312005011002',
            'email' => 'password.lemah@example.com',
            'nama_lengkap' => 'Bu Dosen',
            'password' => 'lemah123',
            'password_confirmation' => 'lemah123',
        ])
            ->assertSessionHasErrors('password');
    }

    public function test_dosen_dapat_diperbarui_tanpa_mengubah_password(): void
    {
        $dosen = $this->buatDosen('198203012011011003', 'Pak Guru');

        $this->put("/admin/users/dosen/{$dosen->id}", [
            'identifier' => '198203012011011004',
            'email' => 'pak.guru@example.com',
            'nama_lengkap' => 'Pak Guru S.',
            'password' => 'PasswordBaru99',
        ])->assertRedirect();

        $this->assertDatabaseHas('dosens', [
            'id' => $dosen->id,
            'identifier' => '198203012011011004',
            'email' => 'pak.guru@example.com',
            'nama_lengkap' => 'Pak Guru S.',
        ]);
        $this->assertTrue(Hash::check('password', $dosen->fresh()->password));
    }

    /* ------------------------------------------------------------------
     | Reset password (mahasiswa & dosen)
     * ------------------------------------------------------------------ */

    public function test_admin_dapat_reset_password_mahasiswa(): void
    {
        $mahasiswa = $this->buatMahasiswa('123456789012', 'Mahasiswa Contoh');

        $response = $this->postJson("/admin/users/mahasiswa/{$mahasiswa->id}/reset-password")
            ->assertOk()
            ->assertJsonStructure(['message', 'password']);

        $password = $response->json('password');

        $this->assertIsString($password);
        $this->assertSame(12, strlen($password));

        // Tanpa karakter ambigu (0/O, 1/l/I) dan memuat besar, kecil, angka.
        $this->assertMatchesRegularExpression(
            '/^(?=.*[A-Z])(?=.*[a-z])(?=.*[2-9])[A-HJ-NP-Za-km-z2-9]{12}$/',
            $password,
        );

        $this->assertTrue(Hash::check($password, $mahasiswa->fresh()->password));
        $this->assertFalse(Hash::check('password', $mahasiswa->fresh()->password));
    }

    public function test_admin_dapat_reset_password_dosen(): void
    {
        $dosen = $this->buatDosen('198203012011011003', 'Pak Guru', 'pak.guru@example.com');

        $response = $this->postJson("/admin/users/dosen/{$dosen->id}/reset-password")
            ->assertOk()
            ->assertJsonStructure(['message', 'password']);

        $password = $response->json('password');

        $this->assertIsString($password);
        $this->assertTrue(Hash::check($password, $dosen->fresh()->password));
        $this->assertFalse(Hash::check('password', $dosen->fresh()->password));
    }

    public function test_reset_password_mahasiswa_tidak_menyentuh_dosen_dengan_id_sama(): void
    {
        $mahasiswa = $this->buatMahasiswa('123456789012', 'Budi');
        $dosen = $this->buatDosen('198203012011011003', 'Pak Guru', 'pak.guru@example.com');

        // Id bisa sama karena tabel terpisah; route mahasiswa hanya menyentuh
        // tabel mahasiswas, bukan dosens.
        $this->postJson("/admin/users/mahasiswa/{$mahasiswa->id}/reset-password")
            ->assertOk();

        $this->assertFalse(Hash::check('password', $mahasiswa->fresh()->password));
        $this->assertTrue(Hash::check('password', $dosen->fresh()->password));
    }

    public function test_reset_password_membersihkan_lockout_login(): void
    {
        $mahasiswa = $this->buatMahasiswa('123456789012', 'Budi');
        $identifier = $mahasiswa->identifier;

        Cache::put(LoginThrottle::failKey($identifier), 5, 900);
        Cache::put(LoginThrottle::levelKey($identifier), 2, 3600);
        Cache::put(LoginThrottle::lockKey($identifier), now()->addMinutes(30)->timestamp, 1800);

        $this->postJson("/admin/users/mahasiswa/{$mahasiswa->id}/reset-password")
            ->assertOk();

        $this->assertNull(Cache::get(LoginThrottle::failKey($identifier)));
        $this->assertNull(Cache::get(LoginThrottle::levelKey($identifier)));
        $this->assertNull(Cache::get(LoginThrottle::lockKey($identifier)));
    }

    public function test_tamu_tidak_bisa_reset_password(): void
    {
        $mahasiswa = $this->buatMahasiswa('123456789012', 'Budi');

        auth('admin')->logout();

        $this->postJson("/admin/users/mahasiswa/{$mahasiswa->id}/reset-password")
            ->assertRedirect(route('login'));
    }

    /* ------------------------------------------------------------------
     | Hapus mahasiswa (hard delete seluruh data)
     * ------------------------------------------------------------------ */

    public function test_hapus_mahasiswa_menghapus_akun_dan_seluruh_datanya(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $mahasiswa = $this->buatMahasiswa('123456789012', 'Budi');
        $mahasiswa->update([
            'email' => 'budi@example.com',
            'foto_profil' => '/storage/foto-profil/'.$mahasiswa->id.'.jpg',
        ]);

        $fotoPath = 'foto-profil/'.$mahasiswa->id.'.jpg';
        Storage::disk('public')->put($fotoPath, 'foto');
        Storage::disk('local')->put('peminjaman-pendukung/budi.pdf', 'pdf');
        Storage::disk('local')->put('request-barang/budi.jpg', 'jpg');

        $surat = $this->terbitkanBebasLab($mahasiswa);
        $peminjaman = $this->buatPeminjaman($mahasiswa, 'selesai', 'peminjaman-pendukung/budi.pdf');

        $jenis = JenisBarang::create([
            'nama_jenis' => 'Sensor',
            'wajib_dikembalikan' => true,
        ]);

        $request = RequestBarang::create([
            'user_type' => 'mahasiswa',
            'user_id' => $mahasiswa->id,
            'jenis_id' => $jenis->id,
            'nama_barang' => 'Sensor Suhu DHT22',
            'jumlah' => 1,
            'kebutuhan' => 'penelitian',
            'foto' => 'request-barang/budi.jpg',
            'status' => 'menunggu',
        ]);

        $otp = PasswordOtp::create([
            'user_type' => 'mahasiswa',
            'user_id' => $mahasiswa->id,
            'email' => $mahasiswa->email,
            'purpose' => PasswordOtp::PURPOSE_RESET_PASSWORD,
            'otp_hash' => Hash::make('123456'),
            'expires_at' => now()->addMinutes(10),
            'last_sent_at' => now(),
        ]);

        $kategori = FeedbackKategori::create(['nama' => 'Sarana Lab']);
        $pertanyaan = FeedbackPertanyaan::create([
            'feedback_kategori_id' => $kategori->id,
            'pertanyaan' => 'Bagaimana sarana laboratorium?',
        ]);
        $feedback = Feedback::create([
            'user_type' => 'mahasiswa',
            'user_id' => $mahasiswa->id,
            'feedback_kategori_id' => $kategori->id,
            'masukan' => 'Mantap',
        ]);

        $feedback->jawaban()->create([
            'feedback_pertanyaan_id' => $pertanyaan->id,
            'pertanyaan' => $pertanyaan->pertanyaan,
            'nilai' => 5,
        ]);

        $this->delete("/admin/users/mahasiswa/{$mahasiswa->id}")
            ->assertRedirect()
            ->assertSessionHas('success');

        // Semua baris milik mahasiswa hilang permanen.
        $this->assertDatabaseMissing('mahasiswas', ['id' => $mahasiswa->id]);
        $this->assertDatabaseMissing('surat_signatures', ['id' => $surat->id]);
        $this->assertDatabaseMissing('peminjamans', ['id' => $peminjaman->id]);
        $this->assertDatabaseMissing('request_barangs', ['id' => $request->id]);
        $this->assertDatabaseMissing('password_otps', ['id' => $otp->id]);
        $this->assertDatabaseMissing('feedbacks', ['id' => $feedback->id]);
        $this->assertDatabaseMissing('feedback_jawabans', ['feedback_id' => $feedback->id]);

        // File ikut dibersihkan dari storage.
        Storage::disk('public')->assertMissing($fotoPath);
        Storage::disk('local')->assertMissing('peminjaman-pendukung/budi.pdf');
        Storage::disk('local')->assertMissing('request-barang/budi.jpg');
    }

    public function test_hapus_mahasiswa_diblokir_saat_pinjaman_belum_selesai(): void
    {
        $mahasiswa = $this->buatMahasiswa('123456789012', 'Budi');
        $surat = $this->terbitkanBebasLab($mahasiswa);
        $peminjaman = $this->buatPeminjaman($mahasiswa, 'dipinjam');

        $this->delete("/admin/users/mahasiswa/{$mahasiswa->id}")
            ->assertRedirect()
            ->assertSessionHas('error');

        // Tidak ada yang terhapus, termasuk surat bebas lab.
        $this->assertDatabaseHas('mahasiswas', ['id' => $mahasiswa->id]);
        $this->assertDatabaseHas('surat_signatures', ['id' => $surat->id]);
        $this->assertDatabaseHas('peminjamans', ['id' => $peminjaman->id]);
    }

    public function test_tamu_tidak_bisa_menghapus_mahasiswa(): void
    {
        $mahasiswa = $this->buatMahasiswa('123456789012', 'Budi');

        auth('admin')->logout();

        $this->delete("/admin/users/mahasiswa/{$mahasiswa->id}")
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('mahasiswas', ['id' => $mahasiswa->id]);
    }

    /* ------------------------------------------------------------------
     | Jalan pagar per role & akses
     * ------------------------------------------------------------------ */

    public function test_route_mahasiswa_menolak_akun_dosen(): void
    {
        $dosen = $this->buatDosen('198203012011011003', 'Pak Guru');

        $this->put("/admin/users/mahasiswa/{$dosen->id}", [
            'identifier' => $dosen->identifier,
            'nama_lengkap' => 'Nama Baru',
            'prodi' => 'Teknik Komputer',
        ])->assertNotFound();
    }

    public function test_route_dosen_menolak_akun_mahasiswa(): void
    {
        $mahasiswa = $this->buatMahasiswa('123456789012', 'Budi');

        $this->put("/admin/users/dosen/{$mahasiswa->id}", [
            'identifier' => $mahasiswa->identifier,
            'email' => 'mahasiswa.tetap@example.com',
            'nama_lengkap' => 'Nama Baru',
        ])->assertNotFound();
    }

    public function test_pengguna_tamu_diarahkan_ke_login(): void
    {
        auth('admin')->logout();

        $this->get('/admin/users/mahasiswa')->assertRedirect();
        $this->get('/admin/users/dosen')->assertRedirect();
    }
}
