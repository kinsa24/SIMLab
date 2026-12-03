<?php

namespace App\Services;

use App\Models\Admin\FeedbackJawaban;
use App\Models\Admin\FeedbackKategori;
use App\Models\Admin\Peminjaman;
use App\Models\Admin\PeminjamanDetail;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use Illuminate\Support\Carbon;

class DashboardService
{
    /**
     * Data ringkas untuk dashboard admin: tren pengajuan bulanan + pengajuan
     * menunggu + peminjaman berjalan + ringkasan pengguna + panel aktivitas.
     *
     * Method ini tetap tersedia untuk pemakaian sekali jalan. Controller dashboard
     * memanggil method bagian satu per satu supaya prop berat bisa di-defer Inertia
     * tanpa ikut menghitung bagian lain.
     *
     * @return array{pengajuan: array<string, mixed>, pengajuan_menunggu: array<string, mixed>, pinjaman_aktif: array<string, mixed>, pengguna: array<string, mixed>, aktivitas: array<int, array<string, mixed>>, loans: array<int, array<string, mixed>>, grafik: array{bulan: array<int, array<string, int>>, tahun: array<int, int>}, grafik_feedback: array{tahun: array<int, int>, kategori: array<int, array{id: int, nama: string}>, sel: array<int, array{tahun: int, kategori_id: int, rating: int, jumlah: int}>}}
     */
    public function ringkas(): array
    {
        return [
            'pengajuan' => $this->pengajuanBulanIni(),
            'pengajuan_menunggu' => $this->pengajuanMenunggu(),
            'pinjaman_aktif' => $this->pinjamanAktif(),
            'pengguna' => $this->ringkasanPengguna(),
            'aktivitas' => $this->aktivitasPeminjaman(),
            'loans' => $this->peminjamanPerluTindakLanjut(),
            'grafik' => $this->grafikPeminjaman(),
            'grafik_feedback' => $this->grafikFeedback(),
        ];
    }

    /**
     * Kartu "Peminjaman Bulan Ini": jumlah pengajuan bulan berjalan, pembanding
     * bulan lalu, persentase perubahan, dan tren 6 bulan untuk sparkline.
     *
     * @return array{jumlah: int, bulan_lalu: int, persen: int|null, tren: int[]}
     */
    public function pengajuanBulanIni(): array
    {
        // Pengajuan bulan penuh ini vs bulan penuh lalu (4 status lolos —
        // ditolak/menunggu tidak dihitung; patokan tanggal_pinjam). Batas murni 'Y-m-d'
        // dengan interval setengah terbuka (>= awal, < awal periode berikutnya):
        // tanggal_pinjam di-cast 'date' tapi di SQLite disimpan sebagai Y-m-d 00:00:00,
        // sehingga batas atas inklusif tanggal murni ('<= 2026-03-31') justru membuang
        // hari terakhir jendela ('2026-03-31 00:00:00' > '2026-03-31' secara leksikografis).
        $awalBulanIni = now()->startOfMonth();
        $awalBulanLalu = $awalBulanIni->copy()->subMonthNoOverflow();
        $awalBulanDepan = $awalBulanIni->copy()->addMonthNoOverflow();

        $status = ['disetujui', 'dipinjam', 'menunggu_pengembalian', 'selesai'];

        $jumlahPengajuan = Peminjaman::query()
            ->whereIn('status', $status)
            ->where('tanggal_pinjam', '>=', $awalBulanIni->toDateString())
            ->where('tanggal_pinjam', '<', $awalBulanDepan->toDateString())
            ->count();

        $bulanLalu = Peminjaman::query()
            ->whereIn('status', $status)
            ->where('tanggal_pinjam', '>=', $awalBulanLalu->toDateString())
            ->where('tanggal_pinjam', '<', $awalBulanIni->toDateString())
            ->count();

        $persenPengajuan = $bulanLalu > 0 ? (int) round(($jumlahPengajuan - $bulanLalu) / $bulanLalu * 100) : null;

        // Tren pengajuan 6 bulan (dari yang terlama ke bulan ini) untuk
        // background sparkline kartu "Peminjaman Bulan Ini".
        $trenPengajuan = collect(range(5, 0))
            ->map(function (int $mundur) use ($awalBulanIni, $status): int {
                $awal = $awalBulanIni->copy()->subMonthsNoOverflow($mundur);
                $depan = $awal->copy()->addMonthNoOverflow();

                return Peminjaman::query()
                    ->whereIn('status', $status)
                    ->where('tanggal_pinjam', '>=', $awal->toDateString())
                    ->where('tanggal_pinjam', '<', $depan->toDateString())
                    ->count();
            })
            ->values()
            ->all();

        return [
            'jumlah' => $jumlahPengajuan,
            'bulan_lalu' => $bulanLalu,
            'persen' => $persenPengajuan,
            'tren' => $trenPengajuan,
        ];
    }

    /**
     * Peminjaman yang menunggu konfirmasi pengembalian atau sudah terlambat.
     *
     * @return array<int, array{id: int, nama: string, identifier: string, barang: array<int, string>, tanggal_pinjam: string, tanggal_rencana_kembali: string, status: string, terlambat_hari: int, aksi_url: string, aksi_label: string}>
     */
    public function peminjamanPerluTindakLanjut(): array
    {
        $hariIni = today();
        $hariIniString = $hariIni->toDateString();

        return Peminjaman::query()
            ->whereIn('status', ['dipinjam', 'menunggu_pengembalian'])
            ->where(function ($query) use ($hariIniString) {
                $query->whereHas('details', fn ($details) => $details->where('status', 'menunggu_pengembalian'))
                    ->orWhere(fn ($overdue) => $overdue
                        ->whereDate('tanggal_rencana_kembali', '<', $hariIniString)
                        ->whereHas('details', fn ($details) => $details->where('status', 'dipinjam')));
            })
            ->with([
                'user:id,identifier,nama_lengkap',
                'details' => fn ($details) => $details
                    ->where('status', 'menunggu_pengembalian')
                    ->orWhere(fn ($borrowed) => $borrowed
                        ->where('status', 'dipinjam')
                        ->whereHas('peminjaman', fn ($peminjaman) => $peminjaman
                            ->whereDate('tanggal_rencana_kembali', '<', $hariIniString))),
                'details.barang:id,nama_barang',
            ])
            ->orderBy('tanggal_rencana_kembali')
            ->orderBy('id')
            ->limit(10)
            ->get()
            ->map(function (Peminjaman $peminjaman) use ($hariIni): array {
                $menungguPengembalian = $peminjaman->details
                    ->contains(fn (PeminjamanDetail $detail) => $detail->status === 'menunggu_pengembalian');
                $terlambatHari = $peminjaman->tanggal_rencana_kembali->lt($hariIni)
                    ? (int) abs($peminjaman->tanggal_rencana_kembali->diffInDays($hariIni))
                    : 0;

                return [
                    'id' => $peminjaman->id,
                    'nama' => $peminjaman->user->nama_lengkap,
                    'identifier' => $peminjaman->user->identifier,
                    'status' => $peminjaman->status,
                    'barang' => $peminjaman->details
                        ->map(fn (PeminjamanDetail $detail) => $detail->barang->nama_barang)
                        ->values()
                        ->all(),
                    'tanggal_pinjam' => $peminjaman->tanggal_pinjam->toDateString(),
                    'tanggal_rencana_kembali' => $peminjaman->tanggal_rencana_kembali->toDateString(),
                    'terlambat_hari' => $terlambatHari,
                    'aksi_url' => $menungguPengembalian ? staf_route('pengembalian.index') : staf_route('peminjaman.index'),
                    'aksi_label' => $menungguPengembalian ? 'Menu Pengembalian' : 'Menu Peminjaman',
                ];
            })
            ->all();
    }

    /**
     * Kartu "Pengajuan Peminjaman": jumlah pengajuan yang masih menunggu
     * persetujuan admin.
     *
     * @return array{menunggu: int}
     */
    public function pengajuanMenunggu(): array
    {
        return [
            'menunggu' => Peminjaman::query()
                ->where('status', 'menunggu')
                ->count(),
        ];
    }

    /**
     * Kartu "Pinjaman aktif": jumlah pengajuan peminjaman yang barangnya
     * masih di luar. Detail berstatus "menunggu_pengembalian" ikut dihitung
     * karena fisik barangnya belum diterima kembali.
     *
     * @return array{pengajuan: int}
     */
    public function pinjamanAktif(): array
    {
        return [
            'pengajuan' => (int) PeminjamanDetail::query()
                ->whereIn('status', ['dipinjam', 'menunggu_pengembalian'])
                ->distinct()
                ->count('peminjaman_id'),
        ];
    }

    /**
     * Kartu "Total Users": total akun aktif (mahasiswa + dosen). Laboran dan
     * admin tidak dihitung. Angka bersifat keseluruhan, bukan per bulan.
     *
     * @return array{total: int}
     */
    public function ringkasanPengguna(): array
    {
        return [
            'total' => Mahasiswa::query()->where('is_active', true)->count()
                + Dosen::query()->where('is_active', true)->count(),
        ];
    }

    /**
     * Grafik peminjaman bulanan: jumlah PENGAJUAN unik yang punya item
     * diserahkan (tanggal_serah) per bulan = "pinjam", dan yang punya item
     * dikembalikan (tanggal_kembali) per bulan = "kembali". Satu pengajuan
     * berisi banyak barang tetap dihitung 1. Pengajuan menunggu / disetujui
     * belum diserahkan / ditolak tidak punya tanggal serah — tidak terhitung.
     *
     * Kolom minimal diambil dari database lalu dikelompokkan per bulan di
     * PHP (aman untuk MySQL production dan SQLite tes).
     *
     * @return array{bulan: array<int, array{tahun: int, bulan: int, pinjam: int, kembali: int}>, tahun: array<int, int>}
     */
    public function grafikPeminjaman(): array
    {
        $details = PeminjamanDetail::query()
            ->select('peminjaman_id', 'tanggal_serah', 'tanggal_kembali')
            ->where(fn ($q) => $q->whereNotNull('tanggal_serah')->orWhereNotNull('tanggal_kembali'))
            ->get();

        /** @var array<int, array<int, true>> $pinjam */
        $pinjam = [];
        /** @var array<int, array<int, true>> $kembali */
        $kembali = [];

        foreach ($details as $detail) {
            if ($detail->tanggal_serah !== null) {
                $key = ((int) $detail->tanggal_serah->year) * 100 + (int) $detail->tanggal_serah->month;
                $pinjam[$key][(int) $detail->peminjaman_id] = true;
            }

            if ($detail->tanggal_kembali !== null) {
                $key = ((int) $detail->tanggal_kembali->year) * 100 + (int) $detail->tanggal_kembali->month;
                $kembali[$key][(int) $detail->peminjaman_id] = true;
            }
        }

        $keys = collect(array_unique(array_merge(array_keys($pinjam), array_keys($kembali))))
            ->sort()
            ->values();

        $bulan = $keys->map(fn (int $key) => [
            'tahun' => intdiv($key, 100),
            'bulan' => $key % 100,
            'pinjam' => count($pinjam[$key] ?? []),
            'kembali' => count($kembali[$key] ?? []),
        ])->all();

        $tahun = $keys
            ->map(fn (int $key) => intdiv($key, 100))
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        return [
            'bulan' => $bulan,
            'tahun' => $tahun,
        ];
    }

    /**
     * Grafik feedback: distribusi kepuasan (nilai jawaban 1–5) yang bisa
     * dipotong per tahun dan per kategori. Setiap jawaban pertanyaan dihitung
     * satu data. Dikirim sebagai kubus renggang (sparse cube) `sel` agar
     * frontend bisa menjumlahkan sendiri sesuai filter tahun + kategori tanpa
     * request ulang.
     *
     * Kolom minimal diambil dari database lalu dikelompokkan di PHP (aman untuk
     * MySQL production dan SQLite tes), sama seperti grafikPeminjaman().
     *
     * @return array{tahun: array<int, int>, kategori: array<int, array{id: int, nama: string}>, sel: array<int, array{tahun: int, kategori_id: int, rating: int, jumlah: int}>}
     */
    public function grafikFeedback(): array
    {
        $jawabans = FeedbackJawaban::query()
            ->join('feedbacks', 'feedbacks.id', '=', 'feedback_jawabans.feedback_id')
            ->select('feedbacks.feedback_kategori_id', 'feedbacks.created_at', 'feedback_jawabans.nilai')
            ->get();

        /** @var array<int, true> $tahun */
        $tahun = [];

        /** @var array<string, int> $sel */
        $sel = [];

        foreach ($jawabans as $jawaban) {
            $y = (int) $jawaban->created_at->year;
            $tahun[$y] = true;

            $key = $y.'|'.$jawaban->feedback_kategori_id.'|'.$jawaban->nilai;
            $sel[$key] = ($sel[$key] ?? 0) + 1;
        }

        $selList = collect($sel)
            ->map(function (int $jumlah, string $key): array {
                [$y, $kategoriId, $rating] = explode('|', $key);

                return [
                    'tahun' => (int) $y,
                    'kategori_id' => (int) $kategoriId,
                    'rating' => (int) $rating,
                    'jumlah' => $jumlah,
                ];
            })
            ->values()
            ->all();

        return [
            'tahun' => collect(array_keys($tahun))->sortDesc()->values()->all(),
            'kategori' => FeedbackKategori::orderBy('nama')
                ->get(['id', 'nama'])
                ->map(fn (FeedbackKategori $kategori) => [
                    'id' => $kategori->id,
                    'nama' => $kategori->nama,
                ])
                ->all(),
            'sel' => $selList,
        ];
    }

    /**
     * Panel "Aktivitas Peminjaman": satu baris per pengajuan (header),
     * menampilkan tahap terakhirnya, diurut dari yang paling baru berubah
     * (updated_at), maksimal 6. Pengajuan ditolak/dibatalkan tidak ditampilkan.
     * Tabel peminjaman tidak punya kolom waktu per tahap, jadi waktu
     * aktivitas memakai updated_at header.
     *
     * @return array<int, array{id: int, nama: string, identifier: string, tahap: string, barang_pertama: string, barang_lain: int, semua_barang: array<int, string>, waktu: string, tujuan: string|null}>
     */
    public function aktivitasPeminjaman(): array
    {
        $peminjamans = Peminjaman::query()
            ->with(['user:id,identifier,nama_lengkap', 'details.barang:id,nama_barang'])
            ->whereNotIn('status', ['ditolak', 'dibatalkan'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return $peminjamans->map(function (Peminjaman $peminjaman): array {
            $namaBarang = $peminjaman->details
                ->sortBy('id')
                ->pluck('barang.nama_barang')
                ->filter()
                ->values();

            return [
                'id' => $peminjaman->id,
                'nama' => $peminjaman->user->nama_lengkap,
                'identifier' => $peminjaman->user->identifier,
                'tahap' => $this->tahapPeminjaman($peminjaman->status),
                'barang_pertama' => $namaBarang->first() ?? '',
                'barang_lain' => max(0, $namaBarang->count() - 1),
                'semua_barang' => $namaBarang->all(),
                'waktu' => $this->waktuRelatif($peminjaman->updated_at),
                'tujuan' => $peminjaman->tujuan,
            ];
        })->all();
    }

    /**
     * Pemetaan status header ke tahap aktivitas. "disetujui" (belum
     * diserahkan) digolongkan "mengajukan" — sama seperti asumsi pemilik.
     */
    private function tahapPeminjaman(string $status): string
    {
        return match ($status) {
            'menunggu', 'disetujui' => 'mengajukan',
            'dipinjam' => 'meminjam',
            'menunggu_pengembalian' => 'pengembalian',
            'selesai' => 'selesai',
            default => 'mengajukan',
        };
    }

    /**
     * Teks waktu relatif Bahasa Indonesia dari waktu aktivitas ke sekarang.
     * Contoh: "Baru saja", "5 menit lalu", "3 jam lalu", "Kemarin", "2 hari lalu".
     */
    private function waktuRelatif(Carbon $waktu): string
    {
        // Carbon 3: diffInSeconds signed (negatif bila masa lalu) → pakai absolute.
        $detik = (int) round(now()->diffInSeconds($waktu, true));

        if ($detik < 60) {
            return 'Baru saja';
        }

        if ($detik < 3600) {
            return (int) floor($detik / 60).' menit lalu';
        }

        if ($waktu->isToday()) {
            return (int) floor($detik / 3600).' jam lalu';
        }

        if ($waktu->isYesterday()) {
            return 'Kemarin';
        }

        $hari = (int) $waktu->startOfDay()->diffInDays(now()->startOfDay());

        if ($hari < 7) {
            return $hari.' hari lalu';
        }

        if ($hari < 30) {
            return (int) floor($hari / 7).' minggu lalu';
        }

        if ($hari < 365) {
            return (int) floor($hari / 30).' bulan lalu';
        }

        return (int) floor($hari / 365).' tahun lalu';
    }
}
