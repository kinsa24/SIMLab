<?php

namespace Database\Factories;

use App\Models\Mahasiswa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mahasiswa>
 */
class MahasiswaFactory extends Factory
{
    protected $model = Mahasiswa::class;

    public function definition(): array
    {
        return [
            'identifier' => fake()->unique()->numerify('##########'),
            'nama_lengkap' => fake()->name(),
            'prodi' => 'Teknik Informatika',
            'email' => fake()->unique()->safeEmail(),
            'no_hp' => fake()->numerify('08##########'),
            'alamat' => fake()->address(),
            'password' => 'password',
            'is_active' => true,
            // Akun buatan factory dianggap sudah terverifikasi.
            'email_verified_at' => now(),
        ];
    }
}
