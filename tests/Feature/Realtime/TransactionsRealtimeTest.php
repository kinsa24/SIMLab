<?php

namespace Tests\Feature\Realtime;

use App\Events\TransactionsUpdated;
use Tests\TestCase;

/**
 * Event transaksi/inventaris hanya boleh dikirim ke channel privat admin.
 * Halaman mahasiswa/dosen memakai channel privat `user.{id}` untuk data
 * akunnya sendiri, sehingga tidak ikut ter-reload oleh transaksi global.
 */
class TransactionsRealtimeTest extends TestCase
{
    public function test_event_transaksi_dikirim_ke_channel_privat_admin(): void
    {
        $event = new TransactionsUpdated('Peminjaman', 'updated');

        $channels = collect($event->broadcastOn())
            ->map(fn ($channel): string => $channel->name)
            ->values()
            ->all();

        $this->assertSame(['private-admin.transactions'], $channels);
        $this->assertSame('transactions.updated', $event->broadcastAs());
    }
}
