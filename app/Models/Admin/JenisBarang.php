<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $nama_jenis
 * @property bool $wajib_dikembalikan
 * @property-read Collection<int, Barang> $barangs
 */
class JenisBarang extends Model
{
    use HasFactory;

    protected $table = 'jenis_barangs';

    protected $fillable = [
        'nama_jenis',
        'wajib_dikembalikan',
    ];

    protected function casts(): array
    {
        return [
            'wajib_dikembalikan' => 'boolean',
        ];
    }

    public function barangs()
    {
        return $this->hasMany(Barang::class, 'jenis_id');
    }
}
