<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $nama_kategori
 * @property string $kode_prefix
 * @property-read Collection<int, Barang> $barangs
 */
class Kategori extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_kategori',
        'kode_prefix',
    ];

    public function barangs()
    {
        return $this->hasMany(Barang::class);
    }
}
