<?php

namespace App\Console\Commands\User;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Support\AkunPengguna;
use Illuminate\Console\Command;

class ShowUser extends Command
{
    protected $signature = 'user:show';

    protected $description = 'Melihat detail akun pengguna';

    public function handle(): int
    {
        $identifier = $this->ask('NIM/NIP pengguna');

        $user = AkunPengguna::cari($identifier);

        if (! $user) {
            $this->error("Pengguna dengan NIM/NIP {$identifier} tidak ditemukan.");

            return self::FAILURE;
        }

        $mahasiswa = $user instanceof Mahasiswa;

        $baris = [
            ['ID', $user->id],
            ['Role', $user->role],
            [$user->role === Dosen::ROLE ? 'NIP' : 'NIM', $user->identifier],
            ['Nama Lengkap', $user->nama_lengkap],
        ];

        // Prodi/no HP/alamat hanya dimiliki akun mahasiswa.
        if ($mahasiswa) {
            $baris[] = ['Program Studi', $user->prodi ?? '-'];
        }

        $baris[] = ['Email', $user->email ?? '-'];

        if ($mahasiswa) {
            $baris[] = ['No. HP', $user->no_hp ?? '-'];
            $baris[] = ['Alamat', $user->alamat ?? '-'];
        }

        $baris[] = ['Aktif', $user->is_active ? 'Ya' : 'Tidak'];
        $baris[] = ['Dibuat', $user->created_at?->format('d-m-Y H:i:s')];
        $baris[] = ['Diperbarui', $user->updated_at?->format('d-m-Y H:i:s')];

        $this->table(['Field', 'Nilai'], $baris);

        return self::SUCCESS;
    }
}
