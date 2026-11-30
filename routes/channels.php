<?php

use App\Models\Admin\Admin;
use App\Models\Laboran;
use App\Models\Pengguna;
use Illuminate\Support\Facades\Broadcast;

// Channel privat peminjam. Sertakan tipe akun (mahasiswa/dosen) agar id yang
// sama pada dua tabel berbeda tidak bisa saling menyadap.
Broadcast::channel('user.{type}.{id}', function ($user, string $type, string $id) {
    return $user instanceof Pengguna
        && $user->getMorphClass() === $type
        && (int) $user->id === (int) $id;
}, ['guards' => ['mahasiswa', 'dosen']]);

Broadcast::channel('admin.users', function ($admin) {
    return $admin instanceof Admin;
}, ['guards' => ['admin', 'web']]);

Broadcast::channel('admin.transactions', function ($admin) {
    return $admin instanceof Admin || $admin instanceof Laboran;
}, ['guards' => ['admin', 'laboran', 'web']]);

Broadcast::channel('stok', function ($user) {
    return $user instanceof Admin || $user instanceof Pengguna || $user instanceof Laboran;
}, ['guards' => ['admin', 'laboran', 'web', 'mahasiswa', 'dosen']]);
