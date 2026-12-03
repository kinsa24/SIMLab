<?php

namespace App\Providers;

use App\Models\Admin\Admin;
use App\Models\Admin\Barang;
use App\Models\Admin\BarangMasuk;
use App\Models\Admin\Berita;
use App\Models\Admin\Faq;
use App\Models\Admin\FaqKategori;
use App\Models\Admin\FeedbackKategori;
use App\Models\Admin\FeedbackPertanyaan;
use App\Models\Admin\Inventaris;
use App\Models\Admin\JenisBarang;
use App\Models\Admin\Kategori;
use App\Models\Admin\Laboratorium;
use App\Models\Admin\LaboratoriumLanding;
use App\Models\Admin\Panduan;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\PeminjamanDetail;
use App\Models\Admin\Penandatangan;
use App\Models\Admin\Pengadaan;
use App\Models\Admin\RequestBarang;
use App\Models\Admin\Satuan;
use App\Models\Admin\StokOpname;
use App\Models\Admin\StokOpnameItem;
use App\Models\Admin\StrukturOrganisasi;
use App\Models\Dosen;
use App\Models\Laboran;
use App\Models\Mahasiswa;
use App\Observers\AuditObserver;
use App\Observers\BroadcastObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        config(['inertia.ssr.enabled' => false]);

        // Alias tipe pemilik relasi polymorphic. Disimpan sebagai
        // "mahasiswa"/"dosen" (bukan nama kelas) agar kolom `user_type`
        // stabil walau namespace model berubah.
        Relation::morphMap([
            Mahasiswa::ROLE => Mahasiswa::class,
            Dosen::ROLE => Dosen::class,
            'admin' => Admin::class,
            Laboran::ROLE => Laboran::class,
        ]);

        Vite::prefetch(concurrency: 3);

        Barang::observe(BroadcastObserver::class);
        BarangMasuk::observe(BroadcastObserver::class);
        JenisBarang::observe(BroadcastObserver::class);
        Kategori::observe(BroadcastObserver::class);
        Laboratorium::observe(BroadcastObserver::class);
        Pengadaan::observe(BroadcastObserver::class);
        Peminjaman::observe(BroadcastObserver::class);
        PeminjamanDetail::observe(BroadcastObserver::class);
        Satuan::observe(BroadcastObserver::class);
        StokOpname::observe(BroadcastObserver::class);
        StokOpnameItem::observe(BroadcastObserver::class);

        // Jejak audit modul admin: label "Terakhir diubah oleh ..." di modal.
        foreach ([
            Barang::class,
            JenisBarang::class,
            Kategori::class,
            Satuan::class,
            Laboratorium::class,
            Inventaris::class,
            Penandatangan::class,
            Pengadaan::class,
            Peminjaman::class,
            StokOpname::class,
            Faq::class,
            FaqKategori::class,
            FeedbackKategori::class,
            FeedbackPertanyaan::class,
            Berita::class,
            Panduan::class,
            LaboratoriumLanding::class,
            StrukturOrganisasi::class,
            RequestBarang::class,
        ] as $model) {
            $model::observe(AuditObserver::class);
        }

        // Throttle untuk semua aksi transaksi peminjaman/pengembalian.
        // Kunci per-pengguna ("admin:{id}" / "mahasiswa:{id}") agar banyak
        // pengguna normal tidak saling membatasi; fallback ke IP bila tamu.
        // Reset password akun user oleh admin (per admin, bukan per IP).
        RateLimiter::for('reset-password', function (Request $request) {
            $key = Auth::guard('admin')->id();

            return Limit::perMinute(30)->by($key ? "admin:{$key}" : 'ip:'.$request->ip());
        });

        RateLimiter::for('transaksi-peminjaman', function (Request $request) {
            if ($admin = Auth::guard('admin')->user()) {
                $key = 'admin:'.$admin->getKey();
            } elseif ($laboran = Auth::guard('laboran')->user()) {
                $key = 'laboran:'.$laboran->getKey();
            } elseif ($mahasiswa = Auth::guard('mahasiswa')->user()) {
                $key = 'mahasiswa:'.$mahasiswa->getKey();
            } elseif ($dosen = Auth::guard('dosen')->user()) {
                $key = 'dosen:'.$dosen->getKey();
            } else {
                $key = 'ip:'.$request->ip();
            }

            return Limit::perMinute(30)->by($key);
        });

        // Cek barang serupa saat mengetik nama di form Request Barang
        // (per pengguna, bukan per IP).
        RateLimiter::for('cek-barang-serupa', function (Request $request) {
            $key = Auth::guard('mahasiswa')->id() ?? Auth::guard('dosen')->id();

            return Limit::perMinute(60)->by($key ? "user:{$key}" : 'ip:'.$request->ip());
        });

        // Keputusan staf atas Request Barang (approve/reject).
        RateLimiter::for('transaksi-request-barang', function (Request $request) {
            if ($admin = Auth::guard('admin')->user()) {
                $key = 'admin:'.$admin->getKey();
            } elseif ($laboran = Auth::guard('laboran')->user()) {
                $key = 'laboran:'.$laboran->getKey();
            } else {
                $key = 'ip:'.$request->ip();
            }

            return Limit::perMinute(30)->by($key);
        });

        // Pengiriman feedback kepuasan oleh mahasiswa/dosen (per pengguna,
        // bukan per IP) agar banyak pengguna normal tidak saling membatasi.
        RateLimiter::for('transaksi-feedback', function (Request $request) {
            if ($mahasiswa = Auth::guard('mahasiswa')->user()) {
                $key = 'mahasiswa:'.$mahasiswa->getKey();
            } elseif ($dosen = Auth::guard('dosen')->user()) {
                $key = 'dosen:'.$dosen->getKey();
            } else {
                $key = 'ip:'.$request->ip();
            }

            return Limit::perMinute(10)->by($key);
        });
    }
}
