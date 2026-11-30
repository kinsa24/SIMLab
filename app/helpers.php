<?php

use App\Events\PeminjamanStatusUpdated;
use App\Events\StokUpdated;
use App\Events\TransactionsUpdated;
use App\Events\UserDataChanged;
use App\Models\Admin\Barang;
use App\Models\Admin\PeminjamanDetail;
use App\Models\AuditTrail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

if (! function_exists('safeBroadcastTransactions')) {
    function safeBroadcastTransactions(string $model, string $action): void
    {
        // DB::afterCommit(): callback dijalankan setelah transaksi terluar commit
        // (atau langsung bila tidak sedang dalam transaksi), sehingga penerima
        // tidak reload sebelum data benar-benar tersimpan. Bila transaksi gagal
        // (rollback), callback dibuang dan broadcast tidak terkirim.
        DB::afterCommit(function () use ($model, $action) {
            try {
                // toOthers(): browser yang melakukan aksi tidak menerima broadcast sendiri,
                // sehingga tidak reload ulang (mencegah toast ganda).
                broadcast(new TransactionsUpdated($model, $action))->toOthers();
            } catch (Throwable $e) {
                Log::warning("broadcast-transactions: {$model}:{$action} - {$e->getMessage()}");
            }
        });
    }
}

if (! function_exists('safeBroadcastUserChanged')) {
    function safeBroadcastUserChanged(string $action, ?string $userType = null, ?int $userId = null): void
    {
        // Pola yang sama dengan safeBroadcastTransactions. Channel privat di
        // UserDataChanged membatasi penerima: admin + user terkait saja,
        // sehingga reload hanya terjadi pada layar yang relevan.
        DB::afterCommit(function () use ($action, $userType, $userId) {
            try {
                broadcast(new UserDataChanged($action, $userType, $userId))->toOthers();
            } catch (Throwable $e) {
                Log::warning("broadcast-user: {$action}:{$userType}:{$userId} - {$e->getMessage()}");
            }
        });
    }
}

if (! function_exists('safeBroadcastStok')) {
    /**
     * Kirim stok terbaru untuk barang yang berubah setelah transaksi commit.
     *
     * Payload dibangun ulang dari database (bukan dari angka di memori) agar
     * `terpinjam` selalu konsisten dengan status detail peminjaman terbaru.
     *
     * @param  array<int, int|string>  $barangIds
     */
    function safeBroadcastStok(array $barangIds): void
    {
        $ids = collect($barangIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($ids === []) {
            return;
        }

        DB::afterCommit(function () use ($ids) {
            try {
                $terpinjam = PeminjamanDetail::query()
                    ->whereIn('barang_id', $ids)
                    ->whereIn('status', ['dipinjam', 'menunggu_pengembalian'])
                    ->select('barang_id', DB::raw('SUM(jumlah) as total'))
                    ->groupBy('barang_id')
                    ->pluck('total', 'barang_id');

                $dipesan = app(\App\Services\StokKetersediaan::class)->dipesanMap($ids);
                $dipesanBekas = app(\App\Services\StokKetersediaan::class)->dipesanBekasMap($ids);
                $stokBekas = app(\App\Services\StokBekasService::class)->mapJumlah($ids);

                $items = Barang::query()
                    ->whereIn('id', $ids)
                    ->get(['id', 'stok'])
                    ->map(fn (Barang $barang): array => [
                        'id' => (int) $barang->id,
                        'stok_tersedia' => (int) $barang->stok,
                        'terpinjam' => (int) ($terpinjam[$barang->id] ?? 0),
                        'dipesan' => (int) ($dipesan[$barang->id] ?? 0),
                        'stok_bekas' => (int) ($stokBekas[$barang->id] ?? 0),
                        'dipesan_bekas' => (int) ($dipesanBekas[$barang->id] ?? 0),
                    ])
                    ->values()
                    ->all();

                if ($items !== []) {
                    broadcast(new StokUpdated($items))->toOthers();
                }
            } catch (Throwable $e) {
                Log::warning('broadcast-stok: '.$e->getMessage());
            }
        });
    }
}

if (! function_exists('safeBroadcastStatusPeminjaman')) {
    /**
     * Kirim perubahan status header peminjaman hanya ke channel privat
     * peminjam (`user.{type}.{id}`). Peminjam lain tidak menerima event ini.
     */
    function safeBroadcastStatusPeminjaman(int $peminjamanId, string $userType, int $userId, string $status): void
    {
        DB::afterCommit(function () use ($peminjamanId, $userType, $userId, $status) {
            try {
                broadcast(new PeminjamanStatusUpdated($peminjamanId, $userType, $userId, $status))->toOthers();
            } catch (Throwable $e) {
                Log::warning("broadcast-status-peminjaman: {$peminjamanId}:{$status} - {$e->getMessage()}");
            }
        });
    }
}

if (! function_exists('aktorStaf')) {
    /**
     * Aktor staf yang sedang login (admin diprioritaskan), atau null bila
     * tidak ada staf (mis. aksi mahasiswa, seeder, perintah artisan).
     *
     * @return array{type: string, id: int, nama: string, role: string}|null
     */
    function aktorStaf(): ?array
    {
        if ($admin = auth('admin')->user()) {
            return [
                'type' => 'admin',
                'id' => (int) $admin->getKey(),
                'nama' => (string) $admin->nama_lengkap,
                'role' => 'admin',
            ];
        }

        if ($laboran = auth('laboran')->user()) {
            return [
                'type' => 'laboran',
                'id' => (int) $laboran->getKey(),
                'nama' => (string) $laboran->nama_lengkap,
                'role' => 'laboran',
            ];
        }

        return null;
    }
}

if (! function_exists('staf_nama')) {
    /**
     * Nama route area staf yang sedang login. Admin memakai nama apa adanya
     * (mis. "dashboard"), laboran memakai varian ber-prefix ("laboran.dashboard")
     * karena area laboran dipasang sebagai mount terpisah.
     */
    function staf_nama(string $nama): string
    {
        return auth('laboran')->check() ? 'laboran.'.$nama : $nama;
    }
}

if (! function_exists('staf_route')) {
    /**
     * URL rute area staf sesuai peran yang login, agar redirect dari halaman
     * bersama mengembalikan admin ke /admin dan laboran ke /laboran.
     */
    function staf_route(string $nama, mixed $params = [], bool $absolute = true): string
    {
        return route(staf_nama($nama), $params, $absolute);
    }
}

if (! function_exists('catatAudit')) {
    /**
     * Catat satu jejak audit. Dilewati bila tidak ada aktor staf. Kegagalan
     * pencatatan tidak boleh menggagalkan aksi utama.
     */
    function catatAudit(
        string $subjectTipe,
        int|string $subjectId,
        string $aksi = 'ubah',
        ?string $keterangan = null,
        ?array $aktor = null,
    ): void {
        $aktor ??= aktorStaf();

        if ($aktor === null) {
            return;
        }

        try {
            AuditTrail::create([
                'actor_type' => $aktor['type'],
                'actor_id' => $aktor['id'],
                'actor_nama' => $aktor['nama'],
                'actor_role' => $aktor['role'],
                'subject_tipe' => $subjectTipe,
                'subject_id' => (int) $subjectId,
                'aksi' => $aksi,
                'keterangan' => $keterangan,
            ]);
        } catch (Throwable $e) {
            Log::warning("catat-audit: {$subjectTipe}:{$subjectId}:{$aksi} - {$e->getMessage()}");
        }
    }
}
