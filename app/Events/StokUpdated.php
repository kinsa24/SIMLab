<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StokUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  array<int, array{id: int, stok_tersedia: int, terpinjam: int, dipesan: int, stok_bekas: int, dipesan_bekas: int}>  $items
     */
    public function __construct(public readonly array $items) {}

    public function shouldBroadcastNow(): bool
    {
        return config('broadcasting.queued', true) === false;
    }

    public function broadcastOn(): array
    {
        // Admin, mahasiswa, dan dosen yang sudah login boleh berlangganan.
        // Tamu tidak punya sesi pada guard mana pun sehingga ditolak.
        return [new PrivateChannel('stok')];
    }

    public function broadcastAs(): string
    {
        return 'stok.updated';
    }

    /**
     * Payload persis hanya barang yang berubah:
     * [{ id, stok_tersedia, terpinjam, dipesan, stok_bekas, dipesan_bekas }, ...]
     *
     * @return array<int, array{id: int, stok_tersedia: int, terpinjam: int, dipesan: int, stok_bekas: int, dipesan_bekas: int}>
     */
    public function broadcastWith(): array
    {
        return $this->items;
    }
}
