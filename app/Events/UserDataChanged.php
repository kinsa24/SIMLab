<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserDataChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Channel privat:
     * - `admin.users`          → selalu, agar daftar di admin (Kelola User) ikut segar.
     * - `user.{type}.{id}`     → bila user diisi, agar layar user terkait ikut segar
     *   (mis. admin mengubah nama/NIP dosen saat dosen sedang membuka info profil).
     */
    public function __construct(
        public readonly string $action,
        public readonly ?string $userType,
        public readonly ?int $userId,
    ) {}

    public function shouldBroadcastNow(): bool
    {
        return config('broadcasting.queued', true) === false;
    }

    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('admin.users')];

        if ($this->userId !== null && $this->userType !== null) {
            $channels[] = new PrivateChannel("user.{$this->userType}.{$this->userId}");
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'user.updated';
    }
}
