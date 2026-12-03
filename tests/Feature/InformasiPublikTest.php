<?php

namespace Tests\Feature;

use App\Models\Admin\Admin;
use App\Models\Admin\Berita;
use App\Models\Admin\HeroFoto;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\LaboratoriumLanding;
use App\Models\Admin\Panduan;
use App\Models\Admin\PengaturanLanding;
use App\Models\Admin\StrukturOrganisasi;
use App\Models\AuditTrail;
use App\Models\Laboran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InformasiPublikTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_menampilkan_hanya_berita_terbit_yang_sudah_lewat(): void
    {
        $terbit = $this->buatBerita('Berita Terbit', 'terbit', now()->subDay());
        $this->buatBerita('Berita Draf', 'draf', now()->subDay());
        $this->buatBerita('Berita Terjadwal', 'terbit', now()->addWeek());

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Landing/Home/Index')
                ->has('beritaTerbaru', 1)
                ->where('beritaTerbaru.0.id', $terbit->id)
                ->missing('katalog')
                ->missing('katalogOptions')
                ->where('footer.deskripsi', 'SIM Lab — Sistem Informasi Manajemen Laboratorium Jurusan Teknologi Informasi dan Komputer, Universitas Negeri Makassar.')
                ->where('pengaturan.layanan_peminjaman', PengaturanLanding::DEFAULTS['layanan_peminjaman']));
    }

    public function test_detail_berita_draf_tidak_bisa_diakses_publik(): void
    {
        $draf = $this->buatBerita('Rencana Kegiatan', 'draf', now());

        $this->get('/berita/'.$draf->slug)->assertNotFound();
    }

    public function test_detail_berita_membatasi_daftar_berita_terkait_terbaru(): void
    {
        $utama = $this->buatBerita('Berita Utama', 'terbit', now()->subDay());
        $terkait = [];

        for ($i = 1; $i <= 8; $i++) {
            $terkait[] = $this->buatBerita("Berita Terkait {$i}", 'terbit', now()->subDays($i + 1));
        }

        $this->get('/berita/'.$utama->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Landing/Berita/Show')
                ->has('terkait', 6)
                ->where('terkait.0.id', $terkait[0]->id)
                ->where('terkait.5.id', $terkait[5]->id)
                ->missing('terkait.6'));
    }

    public function test_detail_berita_menambah_penghitung_dilihat(): void
    {
        $berita = $this->buatBerita('Berita Dilihat', 'terbit', now()->subDay());

        $this->assertSame(0, $berita->fresh()->dilihat);

        $this->get('/berita/'.$berita->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Landing/Berita/Show')
                ->where('berita.dilihat', 1));

        $this->get('/berita/'.$berita->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Landing/Berita/Show')
                ->where('berita.dilihat', 2));

        $this->assertSame(2, $berita->fresh()->dilihat);
    }

    public function test_detail_berita_menampilkan_pengunggah_admin_dan_laboran(): void
    {
        $admin = Admin::create([
            'nip' => '90000201',
            'nama_lengkap' => 'Admin Pengunggah',
            'email' => 'admin-pengunggah@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'admin')->post('/admin/informasi-publik/berita', [
            'judul' => 'Berita Dari Admin',
            'kategori' => 'berita',
            'isi' => 'Isi berita.',
            'status' => 'terbit',
        ])->assertRedirect();

        $dariAdmin = Berita::where('judul', 'Berita Dari Admin')->firstOrFail();

        $this->get('/berita/'.$dariAdmin->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Landing/Berita/Show')
                ->where('berita.pengunggah.nama', 'Admin Pengunggah')
                ->where('berita.pengunggah.role', 'Admin'));

        // Laboran tidak punya admin_id; pengunggah diambil dari jejak audit.
        auth('admin')->logout();

        $laboran = Laboran::create([
            'username' => 'laboran.pengunggah',
            'nama_lengkap' => 'Laboran Pengunggah',
            'email' => 'laboran-pengunggah@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);

        $this->actingAs($laboran, 'laboran')->post('/laboran/informasi-publik/berita', [
            'judul' => 'Berita Dari Laboran',
            'kategori' => 'berita',
            'isi' => 'Isi berita.',
            'status' => 'terbit',
        ])->assertRedirect();

        $dariLaboran = Berita::where('judul', 'Berita Dari Laboran')->firstOrFail();

        $this->assertNull($dariLaboran->admin_id);

        $this->get('/berita/'.$dariLaboran->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Landing/Berita/Show')
                ->where('berita.pengunggah.nama', 'Laboran Pengunggah')
                ->where('berita.pengunggah.role', 'Laboran'));
    }

    public function test_daftar_berita_mengirim_semua_terbit_dengan_filter_awal(): void
    {
        $this->buatBerita('Workshop Robotik', 'terbit', now()->subDay(), 'informasi');
        $this->buatBerita('Pengumuman Libur', 'terbit', now()->subDay(), 'berita');

        // Penyaringan kategori/pencarian dilakukan di browser, jadi server
        // selalu mengirim semua berita terbit (2) dan hanya meneruskan pilihan
        // awal dari URL lewat filterAktif.
        $this->get('/berita?kategori=informasi')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Landing/Berita/Index')
                ->has('beritas', 2)
                ->where('filterAktif.kategori', 'informasi')
                ->where('filterAktif.q', ''));

        $this->get('/berita?q=Libur')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Landing/Berita/Index')
                ->has('beritas', 2)
                ->where('filterAktif.q', 'Libur'));
    }

    public function test_panduan_tanpa_file_404_dan_yang_ada_bisa_diunduh(): void
    {
        Storage::fake('public');

        $kosong = Panduan::create(['judul' => 'Panduan Kosong', 'urutan' => 1]);
        $this->get('/panduan/'.$kosong->id)->assertNotFound();

        Storage::disk('public')->put('panduan/contoh.pdf', '%PDF-1.4 contoh');
        $ada = Panduan::create(['judul' => 'Panduan Ada', 'file' => 'panduan/contoh.pdf', 'urutan' => 2]);

        $this->get('/panduan/'.$ada->id)->assertOk();
    }

    public function test_tamu_tidak_boleh_masuk_admin_informasi_publik(): void
    {
        $this->get('/admin/informasi-publik/berita')->assertRedirect('/login');
    }

    public function test_admin_bisa_menyimpan_berita_dan_slug_dibuat_otomatis(): void
    {
        $admin = Admin::create([
            'nip' => '90000099',
            'nama_lengkap' => 'Admin Informasi Publik',
            'email' => 'admin-informasi@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'admin')->post('/admin/informasi-publik/berita', [
            'judul' => 'Kegiatan Praktikum Baru',
            'kategori' => 'informasi',
            'ringkasan' => 'Ringkasan singkat.',
            'isi' => 'Isi berita praktikum.',
            'status' => 'terbit',
        ])->assertRedirect();

        $berita = Berita::firstOrFail();

        $this->assertSame('kegiatan-praktikum-baru', $berita->slug);
        $this->assertNotNull($berita->tanggal_terbit);
        $this->assertSame($admin->id, $berita->admin_id);
    }

    public function test_foto_sampul_berita_tetap_tersimpan_saat_diedit_tanpa_foto_baru(): void
    {
        Storage::fake('public');

        $admin = Admin::create([
            'nip' => '90000105',
            'nama_lengkap' => 'Admin Berita Foto',
            'email' => 'admin-berita-foto@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'admin')->post('/admin/informasi-publik/berita', [
            'judul' => 'Berita Dengan Sampul',
            'kategori' => 'berita',
            'isi' => 'Isi berita.',
            'status' => 'draf',
            'gambar_sampul' => UploadedFile::fake()->image('sampul.jpg'),
        ])->assertRedirect();

        $berita = Berita::firstOrFail();
        $pathSampul = $berita->gambar_sampul;
        $this->assertNotEmpty($pathSampul);
        Storage::disk('public')->assertExists($pathSampul);

        $urlUpdate = '/admin/informasi-publik/berita/'.$berita->id;
        $this->post($urlUpdate, [
            '_method' => 'put',
            'judul' => 'Berita Dengan Sampul Diperbarui',
            'kategori' => 'berita',
            'isi' => 'Isi berita diperbarui.',
            'status' => 'draf',
        ])->assertRedirect();

        $this->assertSame($pathSampul, $berita->fresh()->gambar_sampul);
        Storage::disk('public')->assertExists($pathSampul);

        $this->get('/admin/informasi-publik/berita')
            ->assertInertia(fn ($page) => $page
                ->where('beritas.0.url_sampul', $berita->fresh()->url_sampul));
    }

    public function test_pengaturan_landing_admin_dapat_dikelola(): void
    {
        $admin = Admin::create([
            'nip' => '90000104',
            'nama_lengkap' => 'Admin Pengaturan Landing',
            'email' => 'admin-pengaturan-landing@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'admin')
            ->get('/admin/informasi-publik/pengaturan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/InformasiPublik/Index')
                ->where('tabAwal', 'pengaturan')
                ->where('pengaturan.footer_instagram', null));

        $this->assertTrue(Schema::hasTable('pengaturan_landings'));
        $this->assertFalse(Schema::hasColumn('pengaturan_landings', 'hero_judul'));
        $this->assertFalse(Schema::hasColumn('pengaturan_landings', 'hero_deskripsi'));
        $this->assertFalse(Schema::hasColumn('laboratoriums', 'fungsi'));
        Storage::fake('public');

        $this->post('/admin/informasi-publik/pengaturan', [
            'hero_foto_baru' => [UploadedFile::fake()->image('hero.jpg')],
            'hero_foto_urutan' => ['baru:0'],
            'layanan_peminjaman' => 'Peminjaman diatur admin.',
            'layanan_pengembalian' => 'Pengembalian diatur admin.',
            'layanan_bebas_lab' => 'Surat bebas lab diatur admin.',
            'footer_deskripsi' => 'Footer diatur admin.',
            'footer_alamat' => 'Makassar',
            'footer_kontak' => 'simlab@example.com',
            'footer_link_jtik' => 'https://tik.unm.ac.id',
            'footer_link_ft' => 'https://ft.unm.ac.id',
            'footer_link_unm' => 'https://unm.ac.id',
            'footer_instagram' => 'https://instagram.com/simlab',
            'footer_facebook' => null,
            'footer_youtube' => null,
        ])->assertRedirect();

        $settings = PengaturanLanding::query()->findOrFail(1);
        $this->assertSame('Peminjaman diatur admin.', $settings->layanan_peminjaman);
        $this->assertSame('https://instagram.com/simlab', $settings->footer_instagram);

        $foto = HeroFoto::query()->firstOrFail();
        $this->assertSame(1, $foto->urutan);
        Storage::disk('public')->assertExists($foto->path);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('heroFotos', 1)
                ->where('heroFotos.0.id', $foto->id)
                ->where('pengaturan.layanan_peminjaman', 'Peminjaman diatur admin.')
                ->where('footer.instagram', 'https://instagram.com/simlab')
                ->where('footer.deskripsi', 'Footer diatur admin.'));

        $isiForm = [
            'layanan_peminjaman' => 'Peminjaman diatur admin.',
            'layanan_pengembalian' => 'Pengembalian diatur admin.',
            'layanan_bebas_lab' => 'Surat bebas lab diatur admin.',
            'footer_deskripsi' => 'Footer diatur admin.',
            'footer_alamat' => 'Makassar',
            'footer_kontak' => 'simlab@example.com',
        ];

        // Dua foto baru, lalu salah satu foto lama dipindah di antara keduanya.
        $this->post('/admin/informasi-publik/pengaturan', [
            ...$isiForm,
            'hero_foto_baru' => [
                UploadedFile::fake()->image('kedua.jpg'),
                UploadedFile::fake()->image('ketiga.jpg'),
            ],
            'hero_foto_urutan' => ['baru:0', 'id:'.$foto->id, 'baru:1'],
        ])->assertRedirect();

        $this->assertSame(
            [2, $foto->id, 3],
            HeroFoto::query()->orderBy('urutan')->pluck('id')->all(),
        );

        // Hapus foto pertama beserta berkasnya, lalu urutkan ulang sisanya.
        $this->post('/admin/informasi-publik/pengaturan', [
            ...$isiForm,
            'hero_foto_urutan' => ['id:3', 'id:2'],
            'hero_foto_hapus' => [$foto->id],
        ])->assertRedirect();

        $this->assertDatabaseMissing('hero_fotos', ['id' => $foto->id]);
        Storage::disk('public')->assertMissing($foto->path);
        $this->assertSame([3, 2], HeroFoto::query()->orderBy('urutan')->pluck('id')->all());
    }

    public function test_tab_laboratorium_landing_menampilkan_data(): void
    {
        $admin = Admin::create([
            'nip' => '90000102',
            'nama_lengkap' => 'Admin Laboratorium',
            'email' => 'admin-lab@example.com',
            'password' => Hash::make('password'),
        ]);

        LaboratoriumLanding::create([
            'nama_lab' => 'Lab Landing',
            'deskripsi' => 'Deskripsi landing.',
            'urutan' => 2,
        ]);

        $this->actingAs($admin, 'admin')
            ->get('/admin/informasi-publik/laboratorium')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/InformasiPublik/Index')
                ->where('tabAwal', 'laboratorium')
                ->has('laboratoriumLandings', 1));
    }

    public function test_deskripsi_laboratorium_landing_dibatasi_120_karakter_tanpa_menghitung_spasi(): void
    {
        $admin = Admin::create([
            'nip' => '90000102',
            'nama_lengkap' => 'Admin Laboratorium',
            'email' => 'admin-lab@example.com',
            'password' => Hash::make('password'),
        ]);
        $lab = LaboratoriumLanding::create(['nama_lab' => 'Lab Uji']);

        // 120 karakter isi + banyak spasi tetap lolos.
        $this->actingAs($admin, 'admin')
            ->post('/admin/informasi-publik/laboratorium', [
                'nama_lab' => 'Lab Baru',
                'deskripsi' => str_repeat('kata ', 30),
            ])
            ->assertSessionHasNoErrors();

        // 121 karakter tanpa spasi ditolak.
        $this->actingAs($admin, 'admin')
            ->post('/admin/informasi-publik/laboratorium', [
                'nama_lab' => 'Lab Baru 2',
                'deskripsi' => str_repeat('a', 121),
            ])
            ->assertSessionHasErrors('deskripsi');

        $this->put('/admin/informasi-publik/laboratorium/'.$lab->id, [
            'nama_lab' => 'Lab Uji',
            'deskripsi' => str_repeat('a', 121),
        ])->assertSessionHasErrors('deskripsi');
    }

    public function test_admin_dapat_mengelola_struktur_dan_mengunggah_foto(): void
    {
        Storage::fake('public');

        $admin = Admin::create([
            'nip' => '90000101',
            'nama_lengkap' => 'Admin Struktur',
            'email' => 'admin-struktur@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'admin')
            ->get('/admin/informasi-publik/struktur-organisasi')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/InformasiPublik/Index')
                ->where('tabAwal', 'struktur'));

        $this->post('/admin/informasi-publik/struktur-organisasi', [
            'nama' => 'Anggota Uji',
            'jabatan' => 'Ketua',
            'urutan' => 1,
            'foto' => UploadedFile::fake()->image('anggota.jpg'),
        ])->assertRedirect();

        $anggota = StrukturOrganisasi::firstOrFail();
        $fotoLama = $anggota->foto;
        $this->assertNotEmpty($fotoLama);
        Storage::disk('public')->assertExists($fotoLama);

        $urlUpdate = '/admin/informasi-publik/struktur-organisasi/'.$anggota->id;
        $this->post($urlUpdate, [
            '_method' => 'put',
            'nama' => 'Anggota Diperbarui',
            'jabatan' => 'Ketua',
            'urutan' => 1,
            'foto' => UploadedFile::fake()->image('anggota-baru.jpg'),
        ])->assertRedirect();

        $anggota->refresh();
        $fotoBaru = $anggota->foto;
        $this->assertNotSame($fotoLama, $fotoBaru);
        Storage::disk('public')->assertMissing($fotoLama);
        Storage::disk('public')->assertExists($fotoBaru);

        $this->post($urlUpdate, [
            '_method' => 'put',
            'nama' => 'Anggota Diperbarui',
            'jabatan' => 'Ketua',
            'urutan' => 1,
        ])->assertRedirect();

        $this->assertSame($fotoBaru, $anggota->fresh()->foto);
        Storage::disk('public')->assertExists($fotoBaru);

        $this->get('/admin/informasi-publik/struktur-organisasi')
            ->assertInertia(fn ($page) => $page
                ->where('strukturOrganisasis.0.url_foto', $anggota->fresh()->url_foto));

        $this->post($urlUpdate, [
            '_method' => 'put',
            'nama' => '',
            'jabatan' => 'Ketua',
            'urutan' => 1,
        ])->assertSessionHasErrors('nama');
    }

    public function test_admin_dapat_mengelola_section_tentang(): void
    {
        Storage::fake('public');

        $admin = Admin::create([
            'nip' => '90000105',
            'nama_lengkap' => 'Admin Tentang',
            'email' => 'admin-tentang@example.com',
            'password' => Hash::make('password'),
        ]);

        $isiForm = [
            'layanan_peminjaman' => 'Peminjaman diatur admin.',
            'layanan_pengembalian' => 'Pengembalian diatur admin.',
            'layanan_bebas_lab' => 'Surat bebas lab diatur admin.',
            'footer_deskripsi' => 'Footer diatur admin.',
            'footer_alamat' => 'Makassar',
            'footer_kontak' => 'simlab@example.com',
        ];

        $this->actingAs($admin, 'admin')->post('/admin/informasi-publik/pengaturan', [
            ...$isiForm,
            'tentang_judul' => 'Tentang SIM Lab',
            'tentang_deskripsi' => "Paragraf satu.\n\nParagraf dua.",
            'tentang_gambar' => UploadedFile::fake()->image('tentang.jpg'),
        ])->assertRedirect();

        $settings = PengaturanLanding::query()->findOrFail(1);
        $gambarLama = $settings->tentang_gambar;

        $this->assertNotEmpty($gambarLama);
        Storage::disk('public')->assertExists($gambarLama);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('tentang.judul', 'Tentang SIM Lab')
                ->where('tentang.deskripsi', "Paragraf satu.\n\nParagraf dua.")
                ->where('tentang.url_gambar', asset('storage/'.$gambarLama)));

        // Ganti gambar: berkas lama dihapus.
        $this->post('/admin/informasi-publik/pengaturan', [
            ...$isiForm,
            'tentang_judul' => 'Tentang SIM Lab',
            'tentang_deskripsi' => 'Deskripsi baru.',
            'tentang_gambar' => UploadedFile::fake()->image('tentang-baru.jpg'),
        ])->assertRedirect();

        $gambarBaru = $settings->fresh()->tentang_gambar;
        $this->assertNotSame($gambarLama, $gambarBaru);
        Storage::disk('public')->assertMissing($gambarLama);
        Storage::disk('public')->assertExists($gambarBaru);

        // Hapus gambar tanpa menggantinya.
        $this->post('/admin/informasi-publik/pengaturan', [
            ...$isiForm,
            'tentang_judul' => 'Tentang SIM Lab',
            'tentang_deskripsi' => 'Deskripsi baru.',
            'hapus_tentang_gambar' => true,
        ])->assertRedirect();

        $settings->refresh();
        $this->assertNull($settings->tentang_gambar);
        Storage::disk('public')->assertMissing($gambarBaru);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('tentang.url_gambar', null));
    }

    public function test_halaman_informasi_publik_mengarah_ke_hero_footer(): void
    {
        $admin = Admin::create([
            'nip' => '90000107',
            'nama_lengkap' => 'Admin Informasi Publik',
            'email' => 'admin-informasi-publik@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'admin')
            ->get('/admin/informasi-publik')
            ->assertRedirect('/admin/informasi-publik/pengaturan');
    }

    public function test_kelola_landing_memuat_semua_data_tab_sekaligus(): void
    {
        $admin = Admin::create([
            'nip' => '90000109',
            'nama_lengkap' => 'Admin Semua Tab',
            'email' => 'admin-semua-tab@example.com',
            'password' => Hash::make('password'),
        ]);

        $berita = $this->buatBerita('Berita Semua Tab', 'terbit', now()->subDay());
        StrukturOrganisasi::create(['nama' => 'Anggota Uji', 'jabatan' => 'Ketua', 'urutan' => 1]);
        Panduan::create(['judul' => 'Panduan Uji', 'urutan' => 1]);

        // Satu halaman memuat data semua tab sekaligus.
        $this->actingAs($admin, 'admin')
            ->get('/admin/informasi-publik/pengaturan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/InformasiPublik/Index')
                ->where('tabAwal', 'pengaturan')
                ->has('pengaturan')
                ->has('heroFotos')
                ->has('beritas', 1)
                ->where('beritas.0.id', $berita->id)
                ->has('strukturOrganisasis', 1)
                ->has('panduans', 1));

        // Tiap path tab tetap membuka halaman yang sama dengan tab awal sesuai path.
        foreach (['berita' => 'berita', 'struktur-organisasi' => 'struktur', 'panduan' => 'panduan', 'tentang' => 'tentang'] as $path => $tab) {
            $this->actingAs($admin, 'admin')
                ->get('/admin/informasi-publik/'.$path)
                ->assertOk()
                ->assertInertia(fn ($page) => $page
                    ->component('Admin/InformasiPublik/Index')
                    ->where('tabAwal', $tab));
        }
    }

    public function test_section_tentang_dapat_dikelola_dari_halaman_terpisah(): void
    {
        Storage::fake('public');

        $admin = Admin::create([
            'nip' => '90000108',
            'nama_lengkap' => 'Admin Tentang Terpisah',
            'email' => 'admin-tentang-terpisah@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'admin')
            ->get('/admin/informasi-publik/tentang')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/InformasiPublik/Index')
                ->where('tabAwal', 'tentang')
                ->where('tentangGambarUrl', null));

        $this->post('/admin/informasi-publik/tentang', [
            'tentang_judul' => 'Tentang SIM Lab',
            'tentang_deskripsi' => "Paragraf satu.\n\nParagraf dua.",
            'tentang_gambar' => UploadedFile::fake()->image('tentang.jpg'),
        ])->assertRedirect();

        $settings = PengaturanLanding::query()->findOrFail(1);

        $this->assertSame('Tentang SIM Lab', $settings->tentang_judul);
        $this->assertNotEmpty($settings->tentang_gambar);
        Storage::disk('public')->assertExists($settings->tentang_gambar);
        // Layanan/footer tidak boleh kosong saat baris pengaturan baru dibuat.
        $this->assertSame(
            PengaturanLanding::DEFAULTS['layanan_peminjaman'],
            $settings->layanan_peminjaman,
        );

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('tentang.judul', 'Tentang SIM Lab')
                ->where('tentang.deskripsi', "Paragraf satu.\n\nParagraf dua."));
    }

    public function test_section_tentang_kosong_saat_belum_diisi(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('tentang.judul', null)
                ->where('tentang.deskripsi', null)
                ->where('tentang.url_gambar', null));
    }

    public function test_gambar_tentang_harus_berupa_gambar(): void
    {
        Storage::fake('public');

        $admin = Admin::create([
            'nip' => '90000106',
            'nama_lengkap' => 'Admin Tentang Validasi',
            'email' => 'admin-tentang-validasi@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'admin')->post('/admin/informasi-publik/pengaturan', [
            'layanan_peminjaman' => 'Peminjaman diatur admin.',
            'layanan_pengembalian' => 'Pengembalian diatur admin.',
            'layanan_bebas_lab' => 'Surat bebas lab diatur admin.',
            'footer_deskripsi' => 'Footer diatur admin.',
            'footer_alamat' => 'Makassar',
            'footer_kontak' => 'simlab@example.com',
            'tentang_gambar' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('tentang_gambar');
    }

    public function test_ubah_layanan_saja_mencatat_audit_pengaturan_layanan(): void
    {
        Storage::fake('public');

        $admin = Admin::create([
            'nip' => '90000110',
            'nama_lengkap' => 'Admin Audit Layanan',
            'email' => 'admin-audit-layanan@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'admin')
            ->post('/admin/informasi-publik/pengaturan', $this->payloadPengaturan())
            ->assertRedirect();

        // Simpan pertama menandai bagian sebagai "dibuat".
        $this->assertDatabaseHas('audit_trails', [
            'subject_tipe' => 'pengaturan_layanan',
            'subject_id' => 1,
            'aksi' => 'ubah',
            'keterangan' => 'dibuat',
            'actor_role' => 'admin',
        ]);

        $footerSebelum = AuditTrail::query()->where('subject_tipe', 'pengaturan_footer')->count();

        // Hanya kotak Layanan yang diubah.
        $this->actingAs($admin, 'admin')
            ->post('/admin/informasi-publik/pengaturan', $this->payloadPengaturan([
                'layanan_peminjaman' => 'Peminjaman versi baru.',
            ]))
            ->assertRedirect();

        $terakhir = AuditTrail::query()
            ->where('subject_tipe', 'pengaturan_layanan')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('diubah', $terakhir->keterangan);

        // Kotak Footer tidak bertambah karena tidak disentuh.
        $this->assertSame(
            $footerSebelum,
            AuditTrail::query()->where('subject_tipe', 'pengaturan_footer')->count(),
        );
    }

    public function test_ubah_footer_saja_mencatat_audit_pengaturan_footer(): void
    {
        Storage::fake('public');

        $admin = Admin::create([
            'nip' => '90000111',
            'nama_lengkap' => 'Admin Audit Footer',
            'email' => 'admin-audit-footer@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'admin')
            ->post('/admin/informasi-publik/pengaturan', $this->payloadPengaturan())
            ->assertRedirect();

        $layananSebelum = AuditTrail::query()->where('subject_tipe', 'pengaturan_layanan')->count();

        $this->actingAs($admin, 'admin')
            ->post('/admin/informasi-publik/pengaturan', $this->payloadPengaturan([
                'footer_kontak' => 'kontak-baru@example.com',
            ]))
            ->assertRedirect();

        $this->assertDatabaseHas('audit_trails', [
            'subject_tipe' => 'pengaturan_footer',
            'subject_id' => 1,
            'keterangan' => 'diubah',
        ]);

        $this->assertSame(
            $layananSebelum,
            AuditTrail::query()->where('subject_tipe', 'pengaturan_layanan')->count(),
        );
    }

    public function test_simpan_pengaturan_tanpa_perubahan_tidak_menambah_jejak(): void
    {
        Storage::fake('public');

        $admin = Admin::create([
            'nip' => '90000112',
            'nama_lengkap' => 'Admin Audit Tetap',
            'email' => 'admin-audit-tetap@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'admin')
            ->post('/admin/informasi-publik/pengaturan', $this->payloadPengaturan())
            ->assertRedirect();

        $awal = AuditTrail::query()->count();

        $this->actingAs($admin, 'admin')
            ->post('/admin/informasi-publik/pengaturan', $this->payloadPengaturan())
            ->assertRedirect();

        $this->assertSame($awal, AuditTrail::query()->count());
    }

    public function test_unggah_hero_mencatat_audit_pengaturan_hero(): void
    {
        Storage::fake('public');

        $admin = Admin::create([
            'nip' => '90000113',
            'nama_lengkap' => 'Admin Audit Hero',
            'email' => 'admin-audit-hero@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'admin')
            ->post('/admin/informasi-publik/pengaturan', $this->payloadPengaturan([
                'hero_foto_baru' => [UploadedFile::fake()->image('hero.jpg')],
                'hero_foto_urutan' => ['baru:0'],
            ]))
            ->assertRedirect();

        $this->assertDatabaseHas('audit_trails', [
            'subject_tipe' => 'pengaturan_hero',
            'subject_id' => 1,
            'keterangan' => 'dibuat',
        ]);

        $foto = HeroFoto::query()->firstOrFail();

        // Tambah satu foto lagi → perubahan berikutnya "diubah".
        $this->actingAs($admin, 'admin')
            ->post('/admin/informasi-publik/pengaturan', $this->payloadPengaturan([
                'hero_foto_baru' => [UploadedFile::fake()->image('hero2.jpg')],
                'hero_foto_urutan' => ['id:'.$foto->id, 'baru:0'],
            ]))
            ->assertRedirect();

        $terakhir = AuditTrail::query()
            ->where('subject_tipe', 'pengaturan_hero')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('diubah', $terakhir->keterangan);
    }

    public function test_simpan_tentang_mencatat_audit_pengaturan_tentang(): void
    {
        Storage::fake('public');

        $admin = Admin::create([
            'nip' => '90000114',
            'nama_lengkap' => 'Admin Audit Tentang',
            'email' => 'admin-audit-tentang@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'admin')
            ->post('/admin/informasi-publik/tentang', [
                'tentang_judul' => 'Tentang Pertama',
                'tentang_deskripsi' => 'Deskripsi pertama.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('audit_trails', [
            'subject_tipe' => 'pengaturan_tentang',
            'subject_id' => 1,
            'keterangan' => 'dibuat',
        ]);

        $this->actingAs($admin, 'admin')
            ->post('/admin/informasi-publik/tentang', [
                'tentang_judul' => 'Tentang Diperbarui',
                'tentang_deskripsi' => 'Deskripsi pertama.',
            ])
            ->assertRedirect();

        $terakhir = AuditTrail::query()
            ->where('subject_tipe', 'pengaturan_tentang')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('diubah', $terakhir->keterangan);
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function payloadPengaturan(array $override = []): array
    {
        return array_merge([
            'layanan_peminjaman' => 'Peminjaman bawaan.',
            'layanan_pengembalian' => 'Pengembalian bawaan.',
            'layanan_bebas_lab' => 'Bebas lab bawaan.',
            'footer_deskripsi' => 'Footer bawaan.',
            'footer_alamat' => 'Makassar',
            'footer_kontak' => 'simlab@example.com',
        ], $override);
    }

    private function buatBerita(string $judul, string $status, \DateTimeInterface $terbit, string $kategori = 'berita'): Berita
    {
        return Berita::create([
            'judul' => $judul,
            'kategori' => $kategori,
            'isi' => 'Isi '.$judul,
            'status' => $status,
            'tanggal_terbit' => $terbit,
        ]);
    }
}
