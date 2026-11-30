<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PeminjamanStatusUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly int $peminjamanId,
        public readonly string $userType,
        public readonly int $userId,
        public readonly string $status,
    ) {}

    public function shouldBroadcastNow(): bool
    {
        return config('broadcasting.queued', true) === false;
    }

    public function broadcastOn(): array
    {
        // Hanya channel privat peminjam. Admin tidak perlu menerima event ini
        // karena daftar transaksi admin memakai channel `admin.transactions`.
        return [new PrivateChannel("user.{$this->userType}.{$this->userId}")];
    }

    public function broadcastAs(): string
    {
        return 'peminjaman.status.updated';
    }

    /**
     * Payload persis tanpa userId:
     * { peminjaman_id, status }
     *
     * @return array{peminjaman_id: int, status: string}
     */
    public function broadcastWith(): array
    {
        return [
            'peminjaman_id' => $this->peminjamanId,
            'status' => $this->status,
        ];
    }
}
