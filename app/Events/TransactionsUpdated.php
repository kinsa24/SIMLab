<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TransactionsUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $model;

    public string $action;

    public function __construct(string $model, string $action)
    {
        $this->model = $model;
        $this->action = $action;
    }

    public function shouldBroadcastNow(): bool
    {
        return config('broadcasting.queued', true) === false;
    }

    public function broadcastOn(): array
    {
        // Khusus admin: halaman mahasiswa/dosen memakai channel privat
        // `user.{id}` untuk perubahan data akunnya sendiri.
        return [new PrivateChannel('admin.transactions')];
    }

    public function broadcastAs(): string
    {
        return 'transactions.updated';
    }
}
