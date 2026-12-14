<?php

use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\BarangController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\FaqKategoriController;
use App\Http\Controllers\Admin\FeedbackController as FeedbackAdminController;
use App\Http\Controllers\Admin\FeedbackKategoriController;
use App\Http\Controllers\Admin\FeedbackPertanyaanController;
use App\Http\Controllers\Admin\InformasiPublik\BeritaController as BeritaAdminController;
use App\Http\Controllers\Admin\InformasiPublik\InformasiPublikController;
use App\Http\Controllers\Admin\InformasiPublik\LaboratoriumLandingController;
use App\Http\Controllers\Admin\InformasiPublik\PanduanController as PanduanAdminController;
use App\Http\Controllers\Admin\InformasiPublik\PengaturanLandingController;
use App\Http\Controllers\Admin\InformasiPublik\StrukturOrganisasiController;
use App\Http\Controllers\Admin\InventarisController;
use App\Http\Controllers\Admin\JenisBarangController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\LaboratoriumController;
use App\Http\Controllers\Admin\Laporan\InventarisReportController;
use App\Http\Controllers\Admin\Laporan\PengadaanReportController;
use App\Http\Controllers\Admin\Laporan\StokOpnameReportController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\PeminjamanController;
use App\Http\Controllers\Admin\PeminjamanFormulirController;
use App\Http\Controllers\Admin\PenandatanganSuratController;
use App\Http\Controllers\Admin\PengadaanController;
use App\Http\Controllers\Admin\PengembalianController;
use App\Http\Controllers\Admin\ProfilController;
use App\Http\Controllers\Admin\RequestBarangController as RequestBarangAdminController;
use App\Http\Controllers\Admin\SatuanController;
use App\Http\Controllers\Admin\StokOpname\PageController as StokOpnamePageController;
use App\Http\Controllers\Admin\StokOpnameController;
use App\Http\Controllers\Admin\UserController as UserAdminController;
use App\Http\Controllers\FaqPublikController;
use App\Http\Controllers\Landing\BeritaController as BeritaPublikController;
use App\Http\Controllers\Landing\LandingController;
use App\Http\Controllers\Landing\PanduanController as PanduanPublikController;
use App\Http\Controllers\User\BebasLabController;
use App\Http\Controllers\User\DashboardController as UserDashboardController;
use App\Http\Controllers\User\FeedbackController as FeedbackUserController;
use App\Http\Controllers\User\LegacyUserRedirectController;
use App\Http\Controllers\User\RequestBarangController as RequestBarangUserController;
use App\Http\Controllers\User\UserController;
use App\Http\Controllers\VerifikasiController;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->middleware('throttle:120,1')->name('landing');

// Tautan publik PDF panduan (unduhan langsung).
Route::get('/panduan/{panduan}', [PanduanPublikController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('panduan.show')
    ->whereNumber('panduan');

Route::prefix('berita')->group(function () {
    Route::get('/', [BeritaPublikController::class, 'index'])
        ->middleware('throttle:60,1')
        ->name('berita.index');
    Route::get('/{slug}', [BeritaPublikController::class, 'show'])
        ->middleware('throttle:60,1')
        ->name('berita.show')
        ->where('slug', '[a-z0-9-]+');
});

/**
 * Rute bersama admin & laboran (area staf). Nama rute sengaja tanpa prefix
 * pada mount admin agar tautan lama tetap valid; mount laboran memakai
 * prefix nama `laboran.` dan URL /laboran.
 */
$ruteStaf = function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profil akun staf (admin & laboran) pada area masing-masing.
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil');
    Route::post('/profil', [ProfilController::class, 'update'])->name('profil.update');

    Route::get('/laboratorium', [LaboratoriumController::class, 'index'])->name('laboratorium');
    Route::post('/laboratorium', [LaboratoriumController::class, 'store'])->name('laboratorium.store');
    Route::put('/laboratorium/{laboratorium}', [LaboratoriumController::class, 'update'])->name('laboratorium.update');
    Route::delete('/laboratorium/{laboratorium}', [LaboratoriumController::class, 'destroy'])->name('laboratorium.destroy');

    Route::get('/inventaris', [InventarisController::class, 'index'])->name('inventaris.index');
    Route::post('/inventaris', [InventarisController::class, 'store'])->name('inventaris.store');
    Route::put('/inventaris/{inventaris}', [InventarisController::class, 'update'])->name('inventaris.update');
    Route::delete('/inventaris/{inventaris}', [InventarisController::class, 'destroy'])->name('inventaris.destroy');

    Route::get('/penandatangan-surat', [PenandatanganSuratController::class, 'index'])->name('penandatangan-surat.index');
    Route::put('/penandatangan-surat', [PenandatanganSuratController::class, 'update'])->name('penandatangan-surat.update');
    Route::post('/penandatangan-surat/preview', [PenandatanganSuratController::class, 'preview'])->name('penandatangan-surat.preview');

    Route::get('/jenis', [JenisBarangController::class, 'index'])->name('jenis');
    Route::post('/jenis', [JenisBarangController::class, 'store'])->name('jenis.store');
    Route::put('/jenis/{jenisBarang}', [JenisBarangController::class, 'update'])->name('jenis.update');
    Route::delete('/jenis/{jenisBarang}', [JenisBarangController::class, 'destroy'])->name('jenis.destroy');

    Route::get('/kategori', [KategoriController::class, 'index'])->name('kategori.index');
    Route::post('/kategori', [KategoriController::class, 'store'])->name('kategori.store');
    Route::put('/kategori/{kategori}', [KategoriController::class, 'update'])->name('kategori.update');
    Route::delete('/kategori/{kategori}', [KategoriController::class, 'destroy'])->name('kategori.destroy');

    Route::get('/satuan', [SatuanController::class, 'index'])->name('satuan.index');
    Route::post('/satuan', [SatuanController::class, 'store'])->name('satuan.store');
    Route::put('/satuan/{satuan}', [SatuanController::class, 'update'])->name('satuan.update');
    Route::delete('/satuan/{satuan}', [SatuanController::class, 'destroy'])->name('satuan.destroy');

    Route::get('/data-alat-bahan', [BarangController::class, 'index'])->name('dataAlatBahan.index');
    Route::post('/data-alat-bahan', [BarangController::class, 'store'])->name('dataAlatBahan.store');
    Route::put('/data-alat-bahan/{barang}', [BarangController::class, 'update'])->name('dataAlatBahan.update');
    Route::delete('/data-alat-bahan/{barang}', [BarangController::class, 'destroy'])->name('dataAlatBahan.destroy');

    Route::post('/data-alat-bahan/import/preview', [BarangController::class, 'previewImport'])->middleware('throttle:10,1')->name('dataAlatBahan.import.preview');
    Route::post('/data-alat-bahan/import', [BarangController::class, 'import'])->middleware('throttle:10,1')->name('dataAlatBahan.import');

    Route::get('/data-alat-bahan/{barang}/label', [BarangController::class, 'label'])->name('dataAlatBahan.label');

    Route::get('/pengadaan', [PengadaanController::class, 'index'])->name('pengadaan.index');
    Route::get('/pengadaan/create', [PengadaanController::class, 'create'])->name('pengadaan.create');
    Route::post('/pengadaan', [PengadaanController::class, 'store'])->name('pengadaan.store');
    Route::get('/pengadaan/{tanggal}/{pengadaan}', [PengadaanController::class, 'show'])->name('pengadaan.show');
    Route::delete('/pengadaan/{tanggal}/{pengadaan}', [PengadaanController::class, 'destroy'])->name('pengadaan.destroy');
    Route::post('/pengadaan/{tanggal}/{pengadaan}/selesai', [PengadaanController::class, 'selesai'])->name('pengadaan.selesai');
    Route::put('/pengadaan/{tanggal}/{pengadaan}/simpan-draft', [PengadaanController::class, 'simpanDraft'])->name('pengadaan.simpan-draft');
    Route::put('/pengadaan/{tanggal}/{pengadaan}/simpan-selesai', [PengadaanController::class, 'simpanSelesai'])->name('pengadaan.simpan-selesai');

    Route::get('/pengadaan/{tanggal}/{pengadaan}/bast/preview', [PengadaanController::class, 'bastPreview'])->name('pengadaan.bast.preview');
    Route::post('/pengadaan/{tanggal}/{pengadaan}/bast', [PengadaanController::class, 'bast'])->name('pengadaan.bast');

    Route::post('/pengadaan/{tanggal}/{pengadaan}/items', [PengadaanController::class, 'storeItem'])->name('pengadaan.items.store');
    Route::put('/pengadaan/{tanggal}/{pengadaan}/items/{barangMasuk}', [PengadaanController::class, 'updateItem'])->name('pengadaan.items.update');
    Route::delete('/pengadaan/{tanggal}/{pengadaan}/items/{barangMasuk}', [PengadaanController::class, 'destroyItem'])->name('pengadaan.items.destroy');

    Route::post('/pengadaan/parse-excel', [PengadaanController::class, 'parseExcel'])->middleware('throttle:10,1')->name('pengadaan.parse-excel');
    Route::post('/pengadaan/{tanggal}/{pengadaan}/import', [PengadaanController::class, 'importExcel'])->middleware('throttle:10,1')->name('pengadaan.import');

    Route::get('/request-barang', [RequestBarangAdminController::class, 'index'])->name('request-barang.index');
    Route::get('/request-barang/{requestBarang}', [RequestBarangAdminController::class, 'show'])->whereNumber('requestBarang')->name('request-barang.show');
    Route::get('/request-barang/{requestBarang}/foto', [RequestBarangAdminController::class, 'foto'])->whereNumber('requestBarang')->name('request-barang.foto');
    Route::post('/request-barang/{requestBarang}/approve', [RequestBarangAdminController::class, 'approve'])->middleware('throttle:transaksi-request-barang')->name('request-barang.approve');
    Route::post('/request-barang/{requestBarang}/reject', [RequestBarangAdminController::class, 'reject'])->middleware('throttle:transaksi-request-barang')->name('request-barang.reject');
    Route::post('/request-barang/{requestBarang}/tersedia', [RequestBarangAdminController::class, 'tersedia'])->middleware('throttle:transaksi-request-barang')->name('request-barang.tersedia');

    Route::get('/peminjaman', [PeminjamanController::class, 'index'])->name('peminjaman.index');
    Route::get('/peminjaman/riwayat', [PeminjamanController::class, 'riwayat'])->name('peminjaman.riwayat');
    Route::delete('/peminjaman/riwayat/{peminjaman}', [PeminjamanController::class, 'destroy'])->name('peminjaman.riwayat.destroy');
    Route::get('/peminjaman/{peminjaman}/formulir/pdf', [PeminjamanFormulirController::class, 'download'])->name('peminjaman.formulir.pdf');
    Route::get('/peminjaman/{peminjaman}/formulir/print', [PeminjamanFormulirController::class, 'print'])->name('peminjaman.formulir.print');
    Route::get('/peminjaman/{peminjaman}/file-pendukung', [PeminjamanController::class, 'filePendukung'])->name('peminjaman.file-pendukung');
    Route::post('/peminjaman/{peminjaman}/approve', [PeminjamanController::class, 'approve'])->middleware('throttle:transaksi-peminjaman')->name('peminjaman.approve');
    Route::post('/peminjaman/{peminjaman}/batalkan-persetujuan', [PeminjamanController::class, 'batalkanPersetujuan'])->middleware('throttle:transaksi-peminjaman')->name('peminjaman.batalkan-persetujuan');
    Route::post('/peminjaman/{peminjaman}/batalkan', [PeminjamanController::class, 'batalkan'])->middleware('throttle:transaksi-peminjaman')->name('peminjaman.batalkan');
    Route::post('/peminjaman/{peminjaman}/reject', [PeminjamanController::class, 'reject'])->middleware('throttle:transaksi-peminjaman')->name('peminjaman.reject');
    Route::post('/peminjaman/{peminjaman}/serahkan', [PeminjamanController::class, 'serahkan'])->middleware('throttle:transaksi-peminjaman')->name('peminjaman.serahkan');

    Route::get('/pengembalian', [PengembalianController::class, 'index'])->name('pengembalian.index');
    Route::post('/pengembalian/{peminjaman}/kembalikan', [PengembalianController::class, 'kembalikan'])->middleware('throttle:transaksi-peminjaman')->name('pengembalian.kembalikan');

    Route::get('/stok-opname', [StokOpnamePageController::class, 'index'])->name('stok-opname.index');
    Route::get('/stok-opname/create', [StokOpnamePageController::class, 'create'])->name('stok-opname.create');
    Route::post('/stok-opname', [StokOpnameController::class, 'store'])->name('stok-opname.store');
    Route::get('/stok-opname/kegiatan/{kegiatan}', [StokOpnamePageController::class, 'showKegiatan'])
        ->whereNumber('kegiatan')
        ->name('stok-opname.kegiatan');
    Route::get('/stok-opname/{tanggal}/{stokOpname}', [StokOpnamePageController::class, 'show'])->name('stok-opname.show');
    Route::put('/stok-opname/{tanggal}/{stokOpname}', [StokOpnameController::class, 'update'])->name('stok-opname.update');
    Route::post('/stok-opname/{tanggal}/{stokOpname}/selesai', [StokOpnameController::class, 'selesai'])->name('stok-opname.selesai');
    Route::delete('/stok-opname/{tanggal}/{stokOpname}', [StokOpnameController::class, 'destroy'])->name('stok-opname.destroy');

    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/stok-opname', [StokOpnameReportController::class, 'index'])->name('laporan.stok-opname');
    Route::get('/laporan/stok-opname/detail', [StokOpnameReportController::class, 'show'])->name('laporan.stok-opname.show');
    Route::get('/laporan/stok-opname/pdf', [StokOpnameReportController::class, 'exportPdf'])->name('laporan.stok-opname.pdf');
    Route::get('/laporan/stok-opname/print', [StokOpnameReportController::class, 'print'])->name('laporan.stok-opname.print');
    Route::get('/laporan/inventaris', [InventarisReportController::class, 'index'])->name('laporan.inventaris');
    Route::get('/laporan/inventaris/pdf', [InventarisReportController::class, 'exportPdf'])->name('laporan.inventaris.pdf');
    Route::get('/laporan/inventaris/print', [InventarisReportController::class, 'print'])->name('laporan.inventaris.print');
    Route::get('/laporan/pengadaan', [PengadaanReportController::class, 'index'])->name('laporan.pengadaan');
    Route::get('/laporan/pengadaan/{pengadaan}/pdf', [PengadaanReportController::class, 'exportPdf'])->name('laporan.pengadaan.pdf');
    Route::get('/laporan/pengadaan/{pengadaan}/print', [PengadaanReportController::class, 'print'])->name('laporan.pengadaan.print');

    Route::get('/faq', [FaqController::class, 'index'])->name('faq');
    Route::post('/faq', [FaqController::class, 'store'])->name('faq.store');
    Route::post('/faq/kontak', [FaqController::class, 'updateKontak'])->name('faq.kontak.update');
    Route::post('/faq/kategori', [FaqKategoriController::class, 'store'])->name('faq.kategori.store');
    Route::put('/faq/kategori/{faqKategori}', [FaqKategoriController::class, 'update'])->name('faq.kategori.update');
    Route::delete('/faq/kategori/{faqKategori}', [FaqKategoriController::class, 'destroy'])->name('faq.kategori.destroy');

    Route::put('/faq/{faq}', [FaqController::class, 'update'])->name('faq.update');
    Route::delete('/faq/{faq}', [FaqController::class, 'destroy'])->name('faq.destroy');
    Route::post('/faq/{faq}/toggle', [FaqController::class, 'toggle'])->name('faq.toggle');

    Route::get('/feedback', [FeedbackAdminController::class, 'index'])->name('feedback');
    Route::post('/feedback/kategori', [FeedbackKategoriController::class, 'store'])->name('feedback.kategori.store');
    Route::put('/feedback/kategori/{feedbackKategori}', [FeedbackKategoriController::class, 'update'])->name('feedback.kategori.update');
    Route::delete('/feedback/kategori/{feedbackKategori}', [FeedbackKategoriController::class, 'destroy'])->name('feedback.kategori.destroy');

    // Kelola pertanyaan per kategori layanan (halaman terpisah per kategori).
    Route::get('/feedback/kategori/{feedbackKategori}/pertanyaan', [FeedbackPertanyaanController::class, 'index'])
        ->name('feedback.kategori.pertanyaan');
    Route::post('/feedback/kategori/{feedbackKategori}/pertanyaan', [FeedbackPertanyaanController::class, 'store'])
        ->name('feedback.kategori.pertanyaan.store');
    Route::put('/feedback/pertanyaan/{feedbackPertanyaan}', [FeedbackPertanyaanController::class, 'update'])
        ->name('feedback.pertanyaan.update');
    Route::delete('/feedback/pertanyaan/{feedbackPertanyaan}', [FeedbackPertanyaanController::class, 'destroy'])
        ->name('feedback.pertanyaan.destroy');

    Route::prefix('informasi-publik')->group(function () {
        Route::get('/', fn () => redirect(staf_route('informasi-publik.pengaturan')))->name('informasi-publik');

        // Semua tab GET menampilkan satu halaman yang sama (data dimuat sekali);
        // tab awal ditentukan dari path agar bookmark/refresh tetap tepat.
        Route::get('/pengaturan', [InformasiPublikController::class, 'index'])
            ->defaults('tab', 'pengaturan')->name('informasi-publik.pengaturan');
        Route::post('/pengaturan', [PengaturanLandingController::class, 'update'])->name('informasi-publik.pengaturan.update');

        Route::get('/tentang', [InformasiPublikController::class, 'index'])
            ->defaults('tab', 'tentang')->name('informasi-publik.tentang');
        Route::post('/tentang', [PengaturanLandingController::class, 'tentangUpdate'])->name('informasi-publik.tentang.update');

        Route::get('/berita', [InformasiPublikController::class, 'index'])
            ->defaults('tab', 'berita')->name('informasi-publik.berita');
        Route::post('/berita', [BeritaAdminController::class, 'store'])->name('informasi-publik.berita.store');
        Route::put('/berita/{berita}', [BeritaAdminController::class, 'update'])->name('informasi-publik.berita.update');
        Route::delete('/berita/{berita}', [BeritaAdminController::class, 'destroy'])->name('informasi-publik.berita.destroy');

        Route::get('/laboratorium', [InformasiPublikController::class, 'index'])
            ->defaults('tab', 'laboratorium')->name('informasi-publik.laboratorium');
        Route::post('/laboratorium', [LaboratoriumLandingController::class, 'store'])->name('informasi-publik.laboratorium.store');
        Route::put('/laboratorium/{laboratoriumLanding}', [LaboratoriumLandingController::class, 'update'])->name('informasi-publik.laboratorium.update');
        Route::delete('/laboratorium/{laboratoriumLanding}', [LaboratoriumLandingController::class, 'destroy'])->name('informasi-publik.laboratorium.destroy');

        Route::get('/struktur-organisasi', [InformasiPublikController::class, 'index'])
            ->defaults('tab', 'struktur')->name('informasi-publik.struktur');
        Route::post('/struktur-organisasi', [StrukturOrganisasiController::class, 'store'])->name('informasi-publik.struktur.store');
        Route::put('/struktur-organisasi/{strukturOrganisasi}', [StrukturOrganisasiController::class, 'update'])->name('informasi-publik.struktur.update');
        Route::delete('/struktur-organisasi/{strukturOrganisasi}', [StrukturOrganisasiController::class, 'destroy'])->name('informasi-publik.struktur.destroy');

        Route::get('/panduan', [InformasiPublikController::class, 'index'])
            ->defaults('tab', 'panduan')->name('informasi-publik.panduan');
        Route::post('/panduan', [PanduanAdminController::class, 'store'])->name('informasi-publik.panduan.store');
        Route::put('/panduan/{panduan}', [PanduanAdminController::class, 'update'])->name('informasi-publik.panduan.update');
        Route::delete('/panduan/{panduan}', [PanduanAdminController::class, 'destroy'])->name('informasi-publik.panduan.destroy');

    });
};

// Area admin: URL /admin, akses khusus admin, nama rute lama (tanpa prefix).
Route::prefix('admin')->middleware('admin')->group(function () use ($ruteStaf) {
    $ruteStaf();

    // Kelola User: hanya admin (laboran tidak punya akses menu ini).
    Route::get('/users/mahasiswa', [UserAdminController::class, 'mahasiswaIndex'])->name('admin.users.mahasiswa.index');
    Route::post('/users/mahasiswa', [UserAdminController::class, 'mahasiswaStore'])->name('admin.users.mahasiswa.store');
    Route::put('/users/mahasiswa/{mahasiswa}', [UserAdminController::class, 'mahasiswaUpdate'])->name('admin.users.mahasiswa.update');
    Route::delete('/users/mahasiswa/{mahasiswa}', [UserAdminController::class, 'mahasiswaDestroy'])->name('admin.users.mahasiswa.destroy');
    Route::post('/users/mahasiswa/{mahasiswa}/reset-password', [UserAdminController::class, 'mahasiswaResetPassword'])
        ->middleware('throttle:reset-password')
        ->name('admin.users.mahasiswa.reset-password');

    Route::get('/users/dosen', [UserAdminController::class, 'dosenIndex'])->name('admin.users.dosen.index');
    Route::post('/users/dosen', [UserAdminController::class, 'dosenStore'])->name('admin.users.dosen.store');
    Route::put('/users/dosen/{dosen}', [UserAdminController::class, 'dosenUpdate'])->name('admin.users.dosen.update');
    Route::post('/users/dosen/{dosen}/reset-password', [UserAdminController::class, 'dosenResetPassword'])
        ->middleware('throttle:reset-password')
        ->name('admin.users.dosen.reset-password');

    Route::get('/users/laboran', [UserAdminController::class, 'laboranIndex'])->name('admin.users.laboran.index');
    Route::post('/users/laboran', [UserAdminController::class, 'laboranStore'])->name('admin.users.laboran.store');
    Route::put('/users/laboran/{laboran}', [UserAdminController::class, 'laboranUpdate'])->name('admin.users.laboran.update');
    Route::post('/users/laboran/{laboran}/reset-password', [UserAdminController::class, 'laboranResetPassword'])
        ->middleware('throttle:reset-password')
        ->name('admin.users.laboran.reset-password');

    // Jejak audit (label kecil di modal) hanya untuk admin.
    Route::get('/audit/{tipe}/{id}', [AuditController::class, 'show'])
        ->whereNumber('id')
        ->name('admin.audit.show');
});

// Area laboran: URL /laboran, akses khusus laboran, nama rute ber-prefix.
Route::prefix('laboran')->name('laboran.')->middleware('laboran')->group($ruteStaf);

$ruteUser = function (): void {
    Route::get('/dashboard', [UserDashboardController::class, 'index'])->name('dashboard');
    Route::get('/faq', [FaqPublikController::class, 'index'])->name('faq');

    Route::get('/alat-bahan', [UserController::class, 'alatBahan'])->name('alat-bahan');
    Route::get('/alat-bahan/ajukan', [UserController::class, 'ajukanPeminjaman'])->name('peminjaman.create');
    Route::post('/keranjang/ajukan', [UserController::class, 'storePeminjaman'])->middleware('throttle:transaksi-peminjaman')->name('peminjaman.store');

    Route::get('/riwayat-pinjaman', [UserController::class, 'riwayat'])->name('riwayat');
    Route::get('/riwayat-pinjaman/{peminjaman}', [UserController::class, 'riwayatShow'])->name('riwayat.show');
    Route::get('/riwayat-pinjaman/{peminjaman}/file-pendukung', [UserController::class, 'filePendukung'])->name('file-pendukung');
    Route::post('/riwayat-pinjaman/{peminjaman}/ubah-tanggal', [UserController::class, 'ubahTanggal'])->middleware('throttle:transaksi-peminjaman')->name('ubah-tanggal');
    Route::post('/riwayat-pinjaman/{peminjaman}/ajukan-pengembalian', [UserController::class, 'ajukanPengembalian'])->middleware('throttle:transaksi-peminjaman')->name('ajukan-pengembalian');
    Route::post('/riwayat-pinjaman/{peminjaman}/batalkan', [UserController::class, 'batalkanPeminjaman'])->middleware('throttle:transaksi-peminjaman')->name('batalkan');

    Route::get('/request-barang', [RequestBarangUserController::class, 'index'])->name('request-barang');
    Route::post('/request-barang', [RequestBarangUserController::class, 'store'])->name('request-barang.store');
    Route::get('/request-barang/cek-serupa', [RequestBarangUserController::class, 'cekSerupa'])
        ->middleware('throttle:cek-barang-serupa')
        ->name('request-barang.cek-serupa');
    Route::get('/request-barang/{requestBarang}/foto', [RequestBarangUserController::class, 'foto'])
        ->whereNumber('requestBarang')
        ->name('request-barang.foto');

    Route::get('/feedback', [FeedbackUserController::class, 'index'])->name('feedback');
    Route::post('/feedback', [FeedbackUserController::class, 'store'])
        ->middleware('throttle:transaksi-feedback')
        ->name('feedback.store');

    Route::get('/profil', [UserController::class, 'profil'])->name('profil');
    Route::post('/profil', [UserController::class, 'updateProfil'])->name('profil.update');
};

Route::prefix('mahasiswa')
    ->name('mahasiswa.')
    ->middleware(['user', 'mahasiswa', AuthenticateSession::class])
    ->group(function () use ($ruteUser) {
        $ruteUser();

        Route::get('/bebas-lab', [BebasLabController::class, 'index'])->name('bebas-lab');
        Route::post('/bebas-lab/generate', [BebasLabController::class, 'generate'])->name('bebas-lab.generate');
        Route::get('/bebas-lab/unduh/{token}', [BebasLabController::class, 'unduh'])->name('bebas-lab.unduh');
    });

Route::prefix('dosen')
    ->name('dosen.')
    ->middleware(['user', 'dosen', AuthenticateSession::class])
    ->group($ruteUser);

// Kompatibilitas tautan lama: /user/... diarahkan ke prefix sesuai role.
Route::middleware('user')
    ->get('/user/{any?}', LegacyUserRedirectController::class)
    ->where('any', '.*')
    ->name('user.legacy');

Route::get('/verifikasi/{token}', [VerifikasiController::class, 'show'])->middleware('throttle:30,1')->name('verifikasi.show');

require __DIR__.'/auth.php';
