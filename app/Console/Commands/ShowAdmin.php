<?php

namespace App\Console\Commands;

use App\Models\Admin\Admin;
use Illuminate\Console\Command;

class ShowAdmin extends Command
{
    protected $signature = 'admin:show';

    protected $description = 'Melihat detail akun admin';

    public function handle(): int
    {
        $nip = $this->ask('Username admin');

        $admin = Admin::where('nip', $nip)->first();

        if (! $admin) {
            $this->error("Admin dengan username {$nip} tidak ditemukan.");

            return self::FAILURE;
        }

        $this->table(
            ['Field', 'Nilai'],
            [
                ['ID', $admin->id],
                ['Username', $admin->nip],
                ['Nama Lengkap', $admin->nama_lengkap],
                ['Email', $admin->email ?: '-'],
                ['Dibuat', $admin->created_at?->format('d-m-Y H:i:s')],
                ['Diperbarui', $admin->updated_at?->format('d-m-Y H:i:s')],
            ]
        );

        return self::SUCCESS;
    }
}
